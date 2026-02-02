<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: PipelineStateMachine                                   *
 *  Defines valid states, events and transitions for the order pipeline.     *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\OrderPipeline\StateMachine;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Enum\Addons\OrderPipeline\PipelineStates;

class PipelineStateMachine
{
    /**
     * Transition map:  from_state => [ event => to_state, ... ]
     *
     * @var array
     */
    protected $transitions = [];

    /**
     * Events that can fire from ANY state (wildcard).
     *
     * @var array
     */
    protected $global_transitions = [];

    public function __construct()
    {
        $this->transitions = [
            PipelineStates::CREATED => [
                'inventory_ok' => PipelineStates::INVENTORY_CONFIRMED,
            ],
            PipelineStates::INVENTORY_CONFIRMED => [
                'request_payment' => PipelineStates::PAYMENT_PENDING,
            ],
            PipelineStates::PAYMENT_PENDING => [
                'payment_confirmed' => PipelineStates::ORDER_READY,
                'payment_failed'    => PipelineStates::FAILED,
            ],
            PipelineStates::ORDER_READY => [
                'production_started' => PipelineStates::IN_PRODUCTION,
            ],
            PipelineStates::IN_PRODUCTION => [
                'production_done' => PipelineStates::QUALITY_CHECK,
            ],
            PipelineStates::QUALITY_CHECK => [
                'quality_passed' => PipelineStates::SHIPPING,
                'quality_failed' => PipelineStates::IN_PRODUCTION,
            ],
            PipelineStates::SHIPPING => [
                'delivery_confirmed' => PipelineStates::DELIVERED,
            ],
        ];

        // Global events that can be triggered from any non-terminal state
        $this->global_transitions = [
            'system_failure'   => PipelineStates::FAILED,
            'cancel_requested' => PipelineStates::CANCELLED,
        ];
    }

    /**
     * Can the given event fire from the current state?
     *
     * @param string $current_state
     * @param string $event
     *
     * @return bool
     */
    public function canTransition($current_state, $event)
    {
        // Terminal states do not allow any further transitions
        if ($this->isTerminal($current_state)) {
            return false;
        }

        // Check state-specific transitions
        if (isset($this->transitions[$current_state][$event])) {
            return true;
        }

        // Check global (wildcard) transitions
        if (isset($this->global_transitions[$event])) {
            return true;
        }

        return false;
    }

    /**
     * Determine the next state for a given current state + event.
     *
     * @param string $current_state
     * @param string $event
     *
     * @return string|null  Next state or null if transition is not allowed.
     */
    public function getNextState($current_state, $event)
    {
        if (!$this->canTransition($current_state, $event)) {
            return null;
        }

        if (isset($this->transitions[$current_state][$event])) {
            return $this->transitions[$current_state][$event];
        }

        if (isset($this->global_transitions[$event])) {
            return $this->global_transitions[$event];
        }

        return null;
    }

    /**
     * Return the list of events that are valid for the given state.
     *
     * @param string $current_state
     *
     * @return array
     */
    public function getAllowedEvents($current_state)
    {
        if ($this->isTerminal($current_state)) {
            return [];
        }

        $events = [];

        if (isset($this->transitions[$current_state])) {
            $events = array_keys($this->transitions[$current_state]);
        }

        // Global events are always allowed for non-terminal states
        $events = array_merge($events, array_keys($this->global_transitions));

        return array_unique($events);
    }

    /**
     * Get the full transition map (useful for rendering diagrams).
     *
     * @return array
     */
    public function getTransitionMap()
    {
        return $this->transitions;
    }

    /**
     * Get global transitions.
     *
     * @return array
     */
    public function getGlobalTransitions()
    {
        return $this->global_transitions;
    }

    /*----------------------------------------------------------------------
     | Private helpers
     |----------------------------------------------------------------------*/

    /**
     * Check whether a state is terminal (no outgoing transitions).
     *
     * @param string $state
     *
     * @return bool
     */
    protected function isTerminal($state)
    {
        return in_array($state, [
            PipelineStates::DELIVERED,
            PipelineStates::FAILED,
            PipelineStates::CANCELLED,
        ], true);
    }
}
