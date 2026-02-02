<?php
/*****************************************************************************
 *                                                                           *
 *  exception_risk :: func.php                                               *
 *  Hook handlers, install/uninstall callbacks and class-loader bootstrap.   *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\ExceptionRisk\ServiceProvider;
use Tygh\Registry;

/*--------------------------------------------------------------------------
 | Class-loader registration
 |--------------------------------------------------------------------------
 | Register the addon's PSR-4-style autoloading root so that classes under
 | app/addons/exception_risk/Tygh/ are resolved automatically.
 */
$addon_dir = Registry::get('config.dir.addons') . 'exception_risk/';

if (class_exists('\Tygh\Tygh')) {
    \Tygh\Tygh::$app['class_loader']->add('Tygh', $addon_dir);
}

/*--------------------------------------------------------------------------
 | Boot the service provider (lazy -- services created on first access)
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
function fn_exception_risk_install()
{
    // Tables are created via install.sql -- nothing extra needed.
}

/**
 * Called when the addon is uninstalled.
 *
 * @return void
 */
function fn_exception_risk_uninstall()
{
    // Tables are dropped via addon.xml <uninstall> queries.
}

/*--------------------------------------------------------------------------
 | Hook: change_order_status_post
 |--------------------------------------------------------------------------
 | Fires after an order status changes. We detect failure/exception states
 | and automatically create exception records with cost allocation.
 */

/**
 * @param int    $order_id
 * @param string $status_to
 * @param string $status_from
 * @param array  $force_notification
 * @param int    $place_order
 * @param array  $order_info
 */
function fn_exception_risk_change_order_status_post(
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

    // Map CS-Cart statuses to exception codes for failure states.
    $failure_status_map = [
        'D' => 'payment_failed',   // Declined
        'F' => 'render_failed',    // Failed (custom status for production failure)
    ];

    if (!isset($failure_status_map[$status_to])) {
        return;
    }

    // Avoid duplicate exception logging when moving between two failure statuses.
    if (isset($failure_status_map[$status_from])) {
        return;
    }

    if (empty($order_info)) {
        $order_info = fn_get_order_info((int) $order_id);
    }

    if (empty($order_info)) {
        return;
    }

    $exception_code = $failure_status_map[$status_to];
    $cost_amount = isset($order_info['total']) ? (float) $order_info['total'] : 0.00;

    $context = [
        'status_from'  => $status_from,
        'status_to'    => $status_to,
        'cost_amount'  => $cost_amount,
        'company_id'   => !empty($order_info['company_id']) ? (int) $order_info['company_id'] : 0,
        'description'  => 'Auto-detected from order status change: ' . $status_from . ' -> ' . $status_to,
    ];

    try {
        /** @var \Tygh\Addons\ExceptionRisk\Service $service */
        $service = ServiceProvider::getService();
        $service->reportException((int) $order_id, '', $exception_code, $context);
    } catch (\Exception $e) {
        fn_log_event('general', 'runtime', array(
            'message' => 'exception_risk: change_order_status_post failed -- ' . $e->getMessage(),
        ));
    }
}
