<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: controllers/backend/order_pipeline.php                 *
 *  Admin-panel controller for managing the order pipeline.                  *
 *                                                                           *
 *  Modes:                                                                   *
 *    manage      - List pipeline orders with current state                  *
 *    view        - Pipeline detail with state log                           *
 *    transition  - POST - Trigger a state transition                        *
 *    fulfillments- List fulfillment orders for a pipeline order             *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\OrderPipeline\ServiceProvider;
use Tygh\Enum\Addons\OrderPipeline\PipelineStates;
use Tygh\Registry;

/** @var string $mode */

/*--------------------------------------------------------------------------
 | POST actions
 |--------------------------------------------------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- transition: Trigger a state transition on a pipeline order ------
    if ($mode === 'transition') {
        $order_id = isset($_REQUEST['order_id']) ? (int) $_REQUEST['order_id'] : 0;
        $event    = isset($_REQUEST['event'])    ? trim($_REQUEST['event'])    : '';

        if (empty($order_id) || empty($event)) {
            fn_set_notification('E', __('error'), __('order_pipeline.missing_transition_params'));
            return [CONTROLLER_STATUS_REDIRECT, 'order_pipeline.manage'];
        }

        $service = ServiceProvider::getService();
        $actor_id = !empty(\Tygh::$app['session']['auth']['user_id'])
            ? (int) \Tygh::$app['session']['auth']['user_id']
            : 0;

        $result = $service->transitionState($order_id, $event, [
            'actor_id' => $actor_id,
            'source'   => 'admin_panel',
        ]);

        if ($result) {
            fn_set_notification('N', __('notice'), __('order_pipeline.transition_success'));
        } else {
            fn_set_notification('E', __('error'), __('order_pipeline.transition_failed'));
        }

        return [CONTROLLER_STATUS_REDIRECT, 'order_pipeline.view?order_id=' . $order_id];
    }
}

/*--------------------------------------------------------------------------
 | GET modes
 |--------------------------------------------------------------------------*/

// --- manage: List all pipeline orders ------------------------------------
if ($mode === 'manage') {
    $repository = ServiceProvider::getRepository();

    $params = [
        'page'           => isset($_REQUEST['page']) ? (int) $_REQUEST['page'] : 1,
        'items_per_page' => Registry::get('settings.Appearance.admin_elements_per_page') ?: 20,
    ];

    if (!empty($_REQUEST['state'])) {
        $params['state'] = $_REQUEST['state'];
    }

    if (!empty($_REQUEST['company_id'])) {
        $params['company_id'] = (int) $_REQUEST['company_id'];
    }

    list($pipelines, $search) = $repository->listPipelines($params);

    \Tygh::$app['view']->assign('pipelines', $pipelines);
    \Tygh::$app['view']->assign('search', $search);
    \Tygh::$app['view']->assign('pipeline_states', PipelineStates::getAll());

// --- view: Pipeline detail with state log --------------------------------
} elseif ($mode === 'view') {
    $order_id = isset($_REQUEST['order_id']) ? (int) $_REQUEST['order_id'] : 0;

    if (empty($order_id)) {
        return [CONTROLLER_STATUS_NO_PAGE];
    }

    $service    = ServiceProvider::getService();
    $repository = ServiceProvider::getRepository();

    $pipeline = $service->getPipeline($order_id);
    if (empty($pipeline)) {
        fn_set_notification('E', __('error'), __('order_pipeline.pipeline_not_found'));
        return [CONTROLLER_STATUS_REDIRECT, 'order_pipeline.manage'];
    }

    $state_log = $repository->getStateLog((int) $pipeline['pipeline_id']);

    // Allowed events for the current state (for the transition form)
    $state_machine  = ServiceProvider::getStateMachine();
    $allowed_events = $state_machine->getAllowedEvents($pipeline['current_state']);

    // Order info
    $order_info = fn_get_order_info($order_id);

    \Tygh::$app['view']->assign('pipeline', $pipeline);
    \Tygh::$app['view']->assign('state_log', $state_log);
    \Tygh::$app['view']->assign('allowed_events', $allowed_events);
    \Tygh::$app['view']->assign('order_info', $order_info);

// --- fulfillments: List fulfillment orders for a pipeline order ----------
} elseif ($mode === 'fulfillments') {
    $order_id = isset($_REQUEST['order_id']) ? (int) $_REQUEST['order_id'] : 0;

    if (empty($order_id)) {
        return [CONTROLLER_STATUS_NO_PAGE];
    }

    $fulfillment_service = ServiceProvider::getFulfillmentService();
    $fulfillments        = $fulfillment_service->getByOrder($order_id);

    $pipeline = ServiceProvider::getService()->getPipeline($order_id);

    \Tygh::$app['view']->assign('fulfillments', $fulfillments);
    \Tygh::$app['view']->assign('pipeline', $pipeline);
    \Tygh::$app['view']->assign('order_id', $order_id);
}
