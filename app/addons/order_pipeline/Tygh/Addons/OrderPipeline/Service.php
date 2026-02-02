<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: Service                                                *
 *  Main orchestrator for the order pipeline workflow.                       *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\OrderPipeline;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\OrderPipeline\StateMachine\PipelineStateMachine;
use Tygh\Enum\Addons\OrderPipeline\PipelineStates;

class Service
{
    /** @var Repository */
    protected $repository;

    /** @var PipelineStateMachine */
    protected $state_machine;

    /** @var FulfillmentService */
    protected $fulfillment;

    /** @var SnapshotService */
    protected $snapshot;

    /**
     * @param Repository           $repository
     * @param PipelineStateMachine $state_machine
     * @param FulfillmentService   $fulfillment
     * @param SnapshotService      $snapshot
     */
    public function __construct(
        Repository $repository,
        PipelineStateMachine $state_machine,
        FulfillmentService $fulfillment,
        SnapshotService $snapshot
    ) {
        $this->repository    = $repository;
        $this->state_machine = $state_machine;
        $this->fulfillment   = $fulfillment;
        $this->snapshot      = $snapshot;
    }

    /**
     * Create a new pipeline record for an order.
     *
     * @param int $order_id
     * @param int $company_id
     *
     * @return int  pipeline_id
     */
    public function createPipeline($order_id, $company_id)
    {
        $order_id   = (int) $order_id;
        $company_id = (int) $company_id;

        // Avoid duplicates
        $existing = $this->repository->getPipelineByOrder($order_id);
        if (!empty($existing)) {
            return (int) $existing['pipeline_id'];
        }

        $pipeline_id = $this->repository->insertPipeline([
            'order_id'       => $order_id,
            'company_id'     => $company_id,
            'current_state'  => PipelineStates::CREATED,
            'previous_state' => '',
            'error_message'  => '',
            'created_at'     => TIME,
            'updated_at'     => TIME,
        ]);

        // Log the initial state
        $this->repository->insertStateLog([
            'pipeline_id'   => $pipeline_id,
            'from_state'    => '',
            'to_state'      => PipelineStates::CREATED,
            'trigger_event' => 'order_placed',
            'actor_id'      => 0,
            'metadata_json' => json_encode(['company_id' => $company_id]),
            'created_at'    => TIME,
        ]);

        return $pipeline_id;
    }

    /**
     * Retrieve the pipeline record for a given order.
     *
     * @param int $order_id
     *
     * @return array|null
     */
    public function getPipeline($order_id)
    {
        return $this->repository->getPipelineByOrder((int) $order_id);
    }

    /**
     * Attempt a state transition driven by an event.
     *
     * @param int    $order_id
     * @param string $event
     * @param array  $context  Optional metadata (actor_id, reason, etc.)
     *
     * @return bool  Whether the transition succeeded.
     */
    public function transitionState($order_id, $event, array $context = [])
    {
        $pipeline = $this->repository->getPipelineByOrder((int) $order_id);
        if (empty($pipeline)) {
            return false;
        }

        $current_state = $pipeline['current_state'];

        if (!$this->state_machine->canTransition($current_state, $event)) {
            fn_set_notification(
                'W',
                __('warning'),
                __('order_pipeline.transition_not_allowed', [
                    '[state]' => $current_state,
                    '[event]' => $event,
                ])
            );
            return false;
        }

        $next_state = $this->state_machine->getNextState($current_state, $event);
        if ($next_state === null) {
            return false;
        }

        // Update pipeline record
        $this->repository->updatePipeline((int) $pipeline['pipeline_id'], [
            'current_state'  => $next_state,
            'previous_state' => $current_state,
            'error_message'  => isset($context['error_message']) ? $context['error_message'] : '',
            'updated_at'     => TIME,
        ]);

        // Write state log entry
        $actor_id = isset($context['actor_id']) ? (int) $context['actor_id'] : 0;
        $this->repository->insertStateLog([
            'pipeline_id'   => (int) $pipeline['pipeline_id'],
            'from_state'    => $current_state,
            'to_state'      => $next_state,
            'trigger_event' => $event,
            'actor_id'      => $actor_id,
            'metadata_json' => json_encode($context),
            'created_at'    => TIME,
        ]);

        // Execute side-effects based on the new state
        $this->executeStateActions($order_id, $next_state, $pipeline, $context);

        return true;
    }

    /**
     * Create a CS-Cart order from external webhook data and initialise its
     * pipeline.
     *
     * @param array $webhook_data
     *
     * @return int  The new CS-Cart order_id (0 on failure).
     */
    public function createOrderFromWebhook(array $webhook_data)
    {
        $creator  = new OrderCreator();
        $order_id = $creator->createFromWebhook($webhook_data);

        if ($order_id <= 0) {
            return 0;
        }

        $company_id = isset($webhook_data['company_id']) ? (int) $webhook_data['company_id'] : 0;
        $this->createPipeline($order_id, $company_id);

        // Capture immutable snapshot immediately
        $this->snapshot->capture($order_id);

        return $order_id;
    }

    /**
     * Validate payment for an order and advance the pipeline.
     *
     * @param int $order_id
     *
     * @return bool
     */
    public function processPayment($order_id)
    {
        $pipeline = $this->repository->getPipelineByOrder((int) $order_id);
        if (empty($pipeline)) {
            return false;
        }

        if ($pipeline['current_state'] !== PipelineStates::PAYMENT_PENDING) {
            return false;
        }

        // Delegate to CS-Cart payment processing; the actual confirmation
        // event arrives via the change_order_status_post hook.
        $order_info = fn_get_order_info($order_id);
        if (empty($order_info)) {
            return false;
        }

        // If the order is already marked Processed, trigger directly
        if ($order_info['status'] === 'P') {
            return $this->transitionState($order_id, 'payment_confirmed', [
                'actor_id' => 0,
                'source'   => 'processPayment',
            ]);
        }

        return true;
    }

    /*----------------------------------------------------------------------
     | Private helpers
     |----------------------------------------------------------------------*/

    /**
     * Execute side-effects that should happen when a pipeline enters a
     * specific state.
     *
     * @param int    $order_id
     * @param string $new_state
     * @param array  $pipeline
     * @param array  $context
     *
     * @return void
     */
    protected function executeStateActions($order_id, $new_state, array $pipeline, array $context)
    {
        switch ($new_state) {

            case PipelineStates::INVENTORY_CONFIRMED:
                // Inventory OK -- request payment
                $this->transitionState($order_id, 'request_payment', [
                    'actor_id' => 0,
                    'source'   => 'auto_after_inventory',
                ]);
                break;

            case PipelineStates::ORDER_READY:
                // Payment confirmed -- capture snapshot & split into
                // fulfillment orders before entering production.
                $this->snapshot->capture($order_id);

                $splitter        = new OrderSplitter();
                $fulfillment_ids = $splitter->split($order_id);

                if (!empty($fulfillment_ids)) {
                    $this->transitionState($order_id, 'production_started', [
                        'actor_id'        => 0,
                        'fulfillment_ids' => $fulfillment_ids,
                        'source'          => 'auto_after_payment',
                    ]);
                }
                break;

            case PipelineStates::FAILED:
            case PipelineStates::CANCELLED:
                // Store error context when entering a terminal state
                $error = isset($context['error_message']) ? $context['error_message'] : '';
                if ($error) {
                    $this->repository->updatePipeline((int) $pipeline['pipeline_id'], [
                        'error_message' => $error,
                        'updated_at'    => TIME,
                    ]);
                }
                break;

            default:
                // No automatic side-effects for other states.
                break;
        }
    }
}
