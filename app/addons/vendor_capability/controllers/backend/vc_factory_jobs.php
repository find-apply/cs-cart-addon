<?php
/**
 * Backend controller: vc_factory_jobs — Factory console
 *
 * Dispatch routes:
 *   vc_factory_jobs.manage     — List factory jobs (factory sees own only)
 *   vc_factory_jobs.detail     — View factory job detail
 *   vc_factory_jobs.update     — POST: Update production status / shipped
 */

use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Gate: only factories can access this controller
if (!fn_vc_gate('can_fulfill', ['notify' => true, 'redirect' => true])) {
    return [CONTROLLER_STATUS_DENIED];
}

$company_id = (int) Registry::get('runtime.company_id');

// ----------------------------------------------------------------
// POST requests
// ----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $suffix = '.manage';

    if ($mode === 'update') {
        $job_id = !empty($_REQUEST['job_id']) ? (int) $_REQUEST['job_id'] : 0;
        $new_status = !empty($_REQUEST['status']) ? trim($_REQUEST['status']) : '';

        if ($job_id <= 0 || empty($new_status)) {
            fn_set_notification('E', __('error'), __('vendor_capability.job_update_fields_required'));
            return [CONTROLLER_STATUS_OK, 'vc_factory_jobs' . $suffix];
        }

        // Verify job belongs to this factory
        $job = db_get_row('SELECT * FROM ?:vc_factory_job WHERE id = ?i', $job_id);
        if (empty($job)) {
            fn_set_notification('E', __('error'), __('vendor_capability.job_not_found'));
            return [CONTROLLER_STATUS_OK, 'vc_factory_jobs' . $suffix];
        }

        if ($company_id > 0 && (int) $job['factory_id'] !== $company_id) {
            fn_set_notification('E', __('error'), __('access_denied'));
            return [CONTROLLER_STATUS_OK, 'vc_factory_jobs' . $suffix];
        }

        $allowed_statuses = ['pending', 'in_production', 'quality_check', 'shipped', 'delivered'];
        if (!in_array($new_status, $allowed_statuses, true)) {
            fn_set_notification('E', __('error'), __('vendor_capability.invalid_job_status'));
            return [CONTROLLER_STATUS_OK, 'vc_factory_jobs' . $suffix];
        }

        $update = [
            'status'     => $new_status,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($new_status === 'shipped') {
            $update['shipped_at'] = date('Y-m-d H:i:s');

            // Create shipped finance snapshot
            $now = date('Y-m-d H:i:s');
            $lines = db_get_array(
                'SELECT * FROM ?:vc_platform_order_line WHERE platform_order_id = ?i AND factory_id = ?i',
                $job['platform_order_id'], $job['factory_id']
            );

            $fulfill_cost = 0;
            foreach ($lines as $line) {
                $fulfill_cost += (float) $line['fulfill_cost'] * (int) $line['qty'];
            }

            db_query(
                'INSERT INTO ?:vc_finance_snapshot SET platform_order_id = ?i, snapshot_type = ?s, '
                . 'fulfill_cost = ?d, snapshot_data = ?s, created_at = ?s',
                $job['platform_order_id'], 'shipped', $fulfill_cost,
                json_encode(['factory_id' => $job['factory_id'], 'job_id' => $job_id]), $now
            );
        }

        db_query('UPDATE ?:vc_factory_job SET ?u WHERE id = ?i', $update, $job_id);

        if (!empty($_REQUEST['production_files'])) {
            db_query(
                'UPDATE ?:vc_factory_job SET production_files = ?s WHERE id = ?i',
                trim($_REQUEST['production_files']), $job_id
            );
        }

        fn_set_notification('N', __('notice'), __('vendor_capability.job_updated'));
        $suffix = '.detail&job_id=' . $job_id;
    }

    return [CONTROLLER_STATUS_OK, 'vc_factory_jobs' . $suffix];
}

// ----------------------------------------------------------------
// GET requests
// ----------------------------------------------------------------

if ($mode === 'manage') {
    $params = $_REQUEST;
    $items_per_page = !empty($params['items_per_page'])
        ? (int) $params['items_per_page']
        : (int) Registry::get('settings.Appearance.admin_elements_per_page');
    $page = !empty($params['page']) ? (int) $params['page'] : 1;

    $condition = '';
    if ($company_id > 0) {
        $condition = db_quote(' AND fj.factory_id = ?i', $company_id);
    }
    if (!empty($params['status'])) {
        $condition .= db_quote(' AND fj.status = ?s', $params['status']);
    }

    $total = (int) db_get_field(
        'SELECT COUNT(*) FROM ?:vc_factory_job AS fj WHERE 1 ?p',
        $condition
    );

    $jobs = db_get_array(
        'SELECT fj.*, po.merchant_id, po.status AS order_status, '
        . 'eo.external_order_id, sc.platform_type '
        . 'FROM ?:vc_factory_job AS fj '
        . 'LEFT JOIN ?:vc_platform_order AS po ON po.id = fj.platform_order_id '
        . 'LEFT JOIN ?:vc_external_order AS eo ON eo.id = po.external_order_ref_id '
        . 'LEFT JOIN ?:vc_store_connection AS sc ON sc.store_id = eo.store_id '
        . 'WHERE 1 ?p '
        . 'ORDER BY fj.id DESC '
        . 'LIMIT ?i, ?i',
        $condition,
        ($page - 1) * $items_per_page,
        $items_per_page
    );

    // Strip sell_price from lines — factory cannot see it
    foreach ($jobs as &$job) {
        $job['lines'] = db_get_array(
            'SELECT id, external_line_id, external_sku_id, pod_sku_id, design_id, qty, fulfill_cost '
            . 'FROM ?:vc_platform_order_line WHERE platform_order_id = ?i AND factory_id = ?i',
            $job['platform_order_id'], $job['factory_id']
        );
    }
    unset($job);

    Tygh::$app['view']->assign('factory_jobs', $jobs);
    Tygh::$app['view']->assign('search', [
        'total_items'    => $total,
        'page'           => $page,
        'items_per_page' => $items_per_page,
    ]);

} elseif ($mode === 'detail') {
    $job_id = !empty($_REQUEST['job_id']) ? (int) $_REQUEST['job_id'] : 0;

    if ($job_id <= 0) {
        return [CONTROLLER_STATUS_NO_PAGE];
    }

    $job = db_get_row('SELECT * FROM ?:vc_factory_job WHERE id = ?i', $job_id);
    if (empty($job)) {
        return [CONTROLLER_STATUS_NO_PAGE];
    }

    // Verify factory ownership
    if ($company_id > 0 && (int) $job['factory_id'] !== $company_id) {
        return [CONTROLLER_STATUS_DENIED];
    }

    // Get order lines for this factory (without sell_price)
    $lines = db_get_array(
        'SELECT id, external_line_id, external_sku_id, pod_sku_id, design_id, qty, fulfill_cost, line_hash '
        . 'FROM ?:vc_platform_order_line WHERE platform_order_id = ?i AND factory_id = ?i',
        $job['platform_order_id'], $job['factory_id']
    );

    // Get external order info (shipping only, no customer payment data)
    $platform_order = db_get_row(
        'SELECT id, external_order_ref_id, status, locked_at FROM ?:vc_platform_order WHERE id = ?i',
        $job['platform_order_id']
    );

    $shipping_json = null;
    if (!empty($platform_order['external_order_ref_id'])) {
        $shipping_json = db_get_field(
            'SELECT shipping_json FROM ?:vc_external_order WHERE id = ?i',
            $platform_order['external_order_ref_id']
        );
    }

    Tygh::$app['view']->assign('job', $job);
    Tygh::$app['view']->assign('order_lines', $lines);
    Tygh::$app['view']->assign('platform_order', $platform_order);
    Tygh::$app['view']->assign('shipping_info', $shipping_json ? json_decode($shipping_json, true) : []);
}
