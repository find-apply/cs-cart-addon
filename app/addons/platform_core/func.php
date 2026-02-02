<?php
/**
 * POD Platform Core — business logic
 *
 * Dispatches hooks to downstream POD addons via HookDispatcher.
 */

use Tygh\Addons\PlatformCore\HookDispatcher;
use Tygh\Addons\PlatformCore\ServiceProvider;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

Tygh::$app['class_loader']->add('', __DIR__);
Tygh::$app->register(new ServiceProvider());

// ----------------------------------------------------------------
// Hook handlers — delegate to HookDispatcher
// ----------------------------------------------------------------

function fn_platform_core_change_order_status_post($order_id, $status_to, $status_from, $force_notification, $order_info, $edp_data)
{
    /** @var HookDispatcher $dispatcher */
    $dispatcher = Tygh::$app['addons.platform_core.dispatcher'];

    $dispatcher->dispatch('order_status_changed', [
        'order_id'    => $order_id,
        'status_to'   => $status_to,
        'status_from' => $status_from,
        'order_info'  => $order_info,
    ]);
}

function fn_platform_core_place_order_post(&$order_id, &$action, &$order_status, &$cart, &$auth)
{
    if (empty($order_id)) {
        return;
    }

    /** @var HookDispatcher $dispatcher */
    $dispatcher = Tygh::$app['addons.platform_core.dispatcher'];

    $dispatcher->dispatch('order_placed', [
        'order_id'     => $order_id,
        'action'       => $action,
        'order_status' => $order_status,
        'cart'         => $cart,
    ]);
}

function fn_platform_core_delete_order($order_id)
{
    /** @var HookDispatcher $dispatcher */
    $dispatcher = Tygh::$app['addons.platform_core.dispatcher'];

    $dispatcher->dispatch('order_deleted', [
        'order_id' => $order_id,
    ]);
}
