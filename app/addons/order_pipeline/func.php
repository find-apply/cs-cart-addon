<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: func.php                                               *
 *  Hook handlers, install/uninstall callbacks and class-loader bootstrap.   *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\OrderPipeline\ServiceProvider;
use Tygh\Registry;

/*--------------------------------------------------------------------------
 | Class-loader registration
 |--------------------------------------------------------------------------
 | Register the addon's PSR-4-style autoloading root so that classes under
 | app/addons/order_pipeline/Tygh/ are resolved automatically.
 */
$addon_dir = Registry::get('config.dir.addons') . 'order_pipeline/';
if (class_exists('\Tygh\ClassLoader')) {
    \Tygh\ClassLoader::instance()->add('Tygh\\Addons\\OrderPipeline\\', $addon_dir . 'Tygh/Addons/OrderPipeline/');
    \Tygh\ClassLoader::instance()->add('Tygh\\Enum\\Addons\\OrderPipeline\\', $addon_dir . 'Tygh/Enum/Addons/OrderPipeline/');
}

/*--------------------------------------------------------------------------
 | Service Provider bootstrap
 |--------------------------------------------------------------------------*/
ServiceProvider::register();

/*--------------------------------------------------------------------------
 | Install / Uninstall callbacks
 |--------------------------------------------------------------------------*/

/**
 * Called when the addon is installed.
 *
 * @return void
 */
function fn_order_pipeline_install()
{
    // Additional install logic (seed data, etc.) can go here.
}

/**
 * Called when the addon is uninstalled.
 *
 * @return void
 */
function fn_order_pipeline_uninstall()
{
    // Cleanup logic beyond the DROP TABLE statements in addon.xml.
}

/*--------------------------------------------------------------------------
 | Hook: place_order_post
 |--------------------------------------------------------------------------
 | Fires after a new order is placed in CS-Cart.  We create a pipeline
 | record for the order so it enters the state-machine workflow.
 */

/**
 * @param int   $order_id
 * @param array $action
 * @param array $order_status
 * @param array $cart
 * @param array $auth
 */
function fn_order_pipeline_place_order_post($order_id, $action, $order_status, $cart, $auth)
{
    if (empty($order_id)) {
        return;
    }

    $service = ServiceProvider::getService();

    $company_id = 0;
    if (!empty($cart['company_id'])) {
        $company_id = (int) $cart['company_id'];
    } else {
        $company_id = (int) db_get_field(
            'SELECT company_id FROM ?:orders WHERE order_id = ?i',
            $order_id
        );
    }

    $service->createPipeline($order_id, $company_id);
}

/*--------------------------------------------------------------------------
 | Hook: change_order_status_post
 |--------------------------------------------------------------------------
 | Fires after an order status changes.  Depending on the new status we
 | may trigger the appropriate pipeline event.
 */

/**
 * @param int    $order_id
 * @param string $status_to
 * @param string $status_from
 * @param array  $force_notification
 * @param int    $place_order
 * @param array  $order_info
 */
function fn_order_pipeline_change_order_status_post(
    $order_id,
    $status_to,
    $status_from,
    $force_notification,
    $place_order,
    $order_info
) {
    if (empty($order_id)) {
        return;
    }

    $service = ServiceProvider::getService();
    $pipeline = $service->getPipeline($order_id);

    if (empty($pipeline)) {
        return;
    }

    // Map CS-Cart order statuses to pipeline events
    $status_event_map = [
        'P' => 'payment_confirmed',   // Processed -> payment confirmed
        'D' => 'payment_failed',       // Declined  -> payment failed
        'I' => 'cancel_requested',     // Cancelled / Incomplete
        'C' => 'delivery_confirmed',   // Complete  -> delivered
    ];

    if (isset($status_event_map[$status_to])) {
        $event = $status_event_map[$status_to];
        $context = [
            'status_from' => $status_from,
            'status_to'   => $status_to,
            'actor_id'    => !empty($order_info['issuer_id']) ? (int) $order_info['issuer_id'] : 0,
        ];

        $service->transitionState($order_id, $event, $context);
    }
}
