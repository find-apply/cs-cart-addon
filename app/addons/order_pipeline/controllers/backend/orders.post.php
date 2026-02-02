<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: controllers/backend/orders.post.php                    *
 *  Post-hook on the CS-Cart orders controller to inject pipeline info       *
 *  into the order detail view.                                              *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\OrderPipeline\ServiceProvider;

/** @var string $mode */

if ($mode === 'details') {
    $order_id = isset($_REQUEST['order_id']) ? (int) $_REQUEST['order_id'] : 0;

    if (empty($order_id)) {
        return;
    }

    $service  = ServiceProvider::getService();
    $pipeline = $service->getPipeline($order_id);

    if (!empty($pipeline)) {
        $repository = ServiceProvider::getRepository();
        $state_log  = $repository->getStateLog((int) $pipeline['pipeline_id']);

        $fulfillment_service = ServiceProvider::getFulfillmentService();
        $fulfillments        = $fulfillment_service->getByOrder($order_id);

        $snapshot_service = ServiceProvider::getSnapshotService();
        $snapshot         = $snapshot_service->getSnapshot($order_id);

        $state_machine  = ServiceProvider::getStateMachine();
        $allowed_events = $state_machine->getAllowedEvents($pipeline['current_state']);

        \Tygh::$app['view']->assign('order_pipeline', $pipeline);
        \Tygh::$app['view']->assign('order_pipeline_log', $state_log);
        \Tygh::$app['view']->assign('order_fulfillments', $fulfillments);
        \Tygh::$app['view']->assign('order_snapshot', $snapshot);
        \Tygh::$app['view']->assign('order_pipeline_allowed_events', $allowed_events);
    }
}
