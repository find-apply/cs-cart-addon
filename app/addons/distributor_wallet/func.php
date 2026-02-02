<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet Addon — Functions                                  *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\DistributorWallet\ServiceProvider;
use Tygh\Registry;

/*--------------------------------------------------------------------------
 | Class-loader registration
 |--------------------------------------------------------------------------
 | CS-Cart's autoloader follows PSR-0 under the addon directory.
 | We register the base path so that classes inside
 |   Tygh/Addons/DistributorWallet/  and
 |   Tygh/Enum/Addons/DistributorWallet/
 | are resolved automatically.
 |------------------------------------------------------------------------*/
$addon_dir = Registry::get('config.dir.addons') . 'distributor_wallet/';

if (class_exists('\Tygh\Tygh')) {
    \Tygh\Tygh::$app['class_loader']->add('Tygh', $addon_dir);
}

/*--------------------------------------------------------------------------
 | Boot the service provider (lazy — services created on first access)
 |------------------------------------------------------------------------*/
ServiceProvider::register(\Tygh\Tygh::$app);

/*--------------------------------------------------------------------------
 | Install / Uninstall callbacks
 |------------------------------------------------------------------------*/

/**
 * Called when the addon is installed.
 *
 * @return void
 */
function fn_distributor_wallet_install()
{
    // Tables are created via install.sql — nothing extra needed.
}

/**
 * Called when the addon is uninstalled.
 *
 * @return void
 */
function fn_distributor_wallet_uninstall()
{
    // Tables are dropped via addon.xml <uninstall> queries.
}

/*--------------------------------------------------------------------------
 | Hook handlers
 |------------------------------------------------------------------------*/

/**
 * Hook: place_order
 *
 * Fired after a new order is created. If the order is associated with a
 * distributor we attempt an automatic wallet deduction equal to the
 * order's total.
 *
 * @param int   $order_id   The newly created order ID.
 * @param array $action     Action type information.
 * @param array $order_info Full order data.
 * @param array $cart       Cart contents.
 *
 * @return void
 */
function fn_distributor_wallet_place_order($order_id, $action, $order_info, $cart)
{
    if (empty($order_id) || empty($order_info)) {
        return;
    }

    $distributor_id = 0;

    // Check for company_id (vendor/distributor) on the order.
    if (!empty($order_info['company_id'])) {
        $distributor_id = (int) $order_info['company_id'];
    }

    if ($distributor_id <= 0) {
        return;
    }

    $amount = isset($order_info['total']) ? (float) $order_info['total'] : 0.00;

    if ($amount <= 0) {
        return;
    }

    try {
        /** @var \Tygh\Addons\DistributorWallet\Service $service */
        $service = ServiceProvider::getService();
        $service->deductForOrder($distributor_id, (int) $order_id, $amount);
    } catch (\Exception $e) {
        // Log but never break the checkout flow.
        fn_log_event('general', 'runtime', array(
            'message' => 'distributor_wallet: place_order deduction failed — ' . $e->getMessage(),
        ));
    }
}

/**
 * Hook: change_order_status_post
 *
 * Fired after an order status change is persisted. Handles refund logic
 * when an order is cancelled or similar terminal status.
 *
 * @param int    $order_id   The order ID.
 * @param string $status_to  New status code.
 * @param string $status_from Previous status code.
 * @param array  $force_notification Notification flags.
 * @param bool   $place_order Whether the call originates from order placement.
 * @param array  $order_info  Full order data (may be empty — we reload if needed).
 *
 * @return void
 */
function fn_distributor_wallet_change_order_status_post($order_id, $status_to, $status_from, $force_notification, $place_order, $order_info)
{
    // Only act on cancellation / failure statuses.
    $refund_statuses = array('X', 'D', 'I'); // Cancelled, Declined, Incomplete — adjust as needed.

    if (!in_array($status_to, $refund_statuses, true)) {
        return;
    }

    // Avoid double-refund when moving between two refund-eligible statuses.
    if (in_array($status_from, $refund_statuses, true)) {
        return;
    }

    if (empty($order_info)) {
        $order_info = fn_get_order_info((int) $order_id);
    }

    if (empty($order_info)) {
        return;
    }

    $distributor_id = 0;

    if (!empty($order_info['company_id'])) {
        $distributor_id = (int) $order_info['company_id'];
    }

    if ($distributor_id <= 0) {
        return;
    }

    $amount = isset($order_info['total']) ? (float) $order_info['total'] : 0.00;

    if ($amount <= 0) {
        return;
    }

    try {
        /** @var \Tygh\Addons\DistributorWallet\Service $service */
        $service = ServiceProvider::getService();
        $service->refundForOrder($distributor_id, (int) $order_id, $amount);
    } catch (\Exception $e) {
        fn_log_event('general', 'runtime', array(
            'message' => 'distributor_wallet: change_order_status_post refund failed — ' . $e->getMessage(),
        ));
    }
}
