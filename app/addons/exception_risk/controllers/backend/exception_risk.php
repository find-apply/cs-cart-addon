<?php
/*****************************************************************************
 *                                                                           *
 *  exception_risk :: controllers/backend/exception_risk.php                 *
 *  Backend controller for Exception & Risk management.                      *
 *                                                                           *
 *  Dispatch routes:                                                         *
 *    exception_risk.manage       — List all exceptions with filters         *
 *    exception_risk.view         — Exception detail                         *
 *    exception_risk.report       — POST: Report a new exception             *
 *    exception_risk.resolve      — POST: Resolve an exception               *
 *    exception_risk.pool_summary — View cost pool aggregations              *
 *                                                                           *
 *****************************************************************************/

use Tygh\Addons\ExceptionRisk\ServiceProvider;
use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/** @var \Tygh\Addons\ExceptionRisk\Service $service */
$service = ServiceProvider::getService();

// ----------------------------------------------------------------
// POST requests
// ----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $redirect_suffix = '.manage';

    if ($mode === 'report') {
        $order_id       = !empty($_REQUEST['order_id']) ? (int) $_REQUEST['order_id'] : 0;
        $exception_code = !empty($_REQUEST['exception_code']) ? trim($_REQUEST['exception_code']) : '';
        $category       = !empty($_REQUEST['exception_category']) ? trim($_REQUEST['exception_category']) : '';
        $cost_amount    = isset($_REQUEST['cost_amount']) ? (float) $_REQUEST['cost_amount'] : 0.00;
        $currency_code  = !empty($_REQUEST['currency_code']) ? trim($_REQUEST['currency_code']) : 'USD';
        $description    = !empty($_REQUEST['description']) ? trim($_REQUEST['description']) : '';
        $company_id     = !empty($_REQUEST['company_id']) ? (int) $_REQUEST['company_id'] : 0;
        $fulfillment_id = !empty($_REQUEST['fulfillment_id']) ? (int) $_REQUEST['fulfillment_id'] : 0;

        if ($order_id <= 0 || empty($exception_code)) {
            fn_set_notification('E', __('error'), 'Order ID and exception code are required.');
            return [CONTROLLER_STATUS_OK, 'exception_risk.manage'];
        }

        $context = [
            'cost_amount'    => $cost_amount,
            'currency_code'  => $currency_code,
            'company_id'     => $company_id,
            'fulfillment_id' => $fulfillment_id,
            'description'    => $description,
        ];

        $exception_id = $service->reportException($order_id, $category, $exception_code, $context);

        if ($exception_id > 0) {
            fn_set_notification('N', __('notice'), 'Exception #' . $exception_id . ' reported successfully.');
            $redirect_suffix = '.view&exception_id=' . $exception_id;
        } else {
            fn_set_notification('E', __('error'), 'Failed to report exception.');
        }

    } elseif ($mode === 'resolve') {
        $exception_id    = !empty($_REQUEST['exception_id']) ? (int) $_REQUEST['exception_id'] : 0;
        $resolution_notes = !empty($_REQUEST['resolution_notes']) ? trim($_REQUEST['resolution_notes']) : '';

        if ($exception_id <= 0) {
            fn_set_notification('E', __('error'), 'Exception ID is required.');
            return [CONTROLLER_STATUS_OK, 'exception_risk.manage'];
        }

        $result = $service->resolveException($exception_id, $resolution_notes);

        if ($result) {
            fn_set_notification('N', __('notice'), 'Exception #' . $exception_id . ' resolved successfully.');
            $redirect_suffix = '.view&exception_id=' . $exception_id;
        } else {
            fn_set_notification('E', __('error'), 'Failed to resolve exception. Record not found.');
        }
    }

    return [CONTROLLER_STATUS_OK, 'exception_risk' . $redirect_suffix];
}

// ----------------------------------------------------------------
// GET requests
// ----------------------------------------------------------------

if ($mode === 'manage') {
    $params = $_REQUEST;
    $params['items_per_page'] = !empty($params['items_per_page'])
        ? (int) $params['items_per_page']
        : (int) Registry::get('settings.Appearance.admin_elements_per_page');
    $params['page'] = !empty($params['page']) ? (int) $params['page'] : 1;

    $result = $service->getExceptions($params);

    Tygh::$app['view']->assign('exceptions', $result['exceptions']);
    Tygh::$app['view']->assign('search', array_merge($params, [
        'total_items' => $result['total'],
        'page'        => $params['page'],
    ]));

    // Provide known exception codes and categories for filter dropdowns.
    $classifier = $service->getClassifier();
    Tygh::$app['view']->assign('known_exception_codes', $classifier->getKnownCodes());

} elseif ($mode === 'view') {
    $exception_id = !empty($_REQUEST['exception_id']) ? (int) $_REQUEST['exception_id'] : 0;

    if ($exception_id <= 0) {
        return [CONTROLLER_STATUS_OK, 'exception_risk.manage'];
    }

    $exception = $service->getException($exception_id);

    if (empty($exception)) {
        fn_set_notification('E', __('error'), 'Exception not found.');
        return [CONTROLLER_STATUS_OK, 'exception_risk.manage'];
    }

    // Also load related exceptions for the same order.
    $related_exceptions = [];
    if (!empty($exception['order_id'])) {
        $related_exceptions = $service->getExceptionsByOrder((int) $exception['order_id']);
    }

    Tygh::$app['view']->assign('exception', $exception);
    Tygh::$app['view']->assign('related_exceptions', $related_exceptions);

} elseif ($mode === 'pool_summary') {
    $pool_summary = $service->getPoolSummary();

    // Also compute per-pool balances via the allocator.
    $allocator = $service->getAllocator();
    foreach ($pool_summary as &$pool_row) {
        $pool_row['pool_balance'] = $allocator->getPoolBalance($pool_row['cost_pool']);
    }
    unset($pool_row);

    Tygh::$app['view']->assign('pool_summary', $pool_summary);
}
