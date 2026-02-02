<?php
/**
 * Backend controller: vc_ops — Operations: hold/dispute resolution
 *
 * Dispatch routes:
 *   vc_ops.manage             — List orders with exception statuses
 *   vc_ops.resolve            — POST: Triage: continue/cancel/hold
 *   vc_ops.dlq                — GET: View Dead Letter Queue
 *   vc_ops.dlq_retry          — POST: Retry DLQ entry
 *   vc_ops.dlq_resolve        — POST: Mark DLQ entry as resolved
 */

use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Ops is platform-admin only (company_id = 0)
$company_id = (int) Registry::get('runtime.company_id');
if ($company_id > 0) {
    return [CONTROLLER_STATUS_DENIED];
}

// ----------------------------------------------------------------
// POST requests
// ----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $suffix = '.manage';

    if ($mode === 'resolve') {
        $platform_order_id = !empty($_REQUEST['platform_order_id']) ? (int) $_REQUEST['platform_order_id'] : 0;
        $resolution = !empty($_REQUEST['resolution']) ? trim($_REQUEST['resolution']) : '';

        if ($platform_order_id <= 0 || empty($resolution)) {
            fn_set_notification('E', __('error'), __('vendor_capability.resolve_fields_required'));
            return [CONTROLLER_STATUS_OK, 'vc_ops' . $suffix];
        }

        $order = db_get_row('SELECT * FROM ?:vc_platform_order WHERE id = ?i', $platform_order_id);
        if (empty($order)) {
            fn_set_notification('E', __('error'), __('vendor_capability.order_not_found'));
            return [CONTROLLER_STATUS_OK, 'vc_ops' . $suffix];
        }

        $now = date('Y-m-d H:i:s');

        switch ($resolution) {
            case 'continue':
                // Resume processing
                db_query(
                    'UPDATE ?:vc_platform_order SET status = ?s, updated_at = ?s WHERE id = ?i',
                    'locked', $now, $platform_order_id
                );
                fn_set_notification('N', __('notice'), 'Order resumed.');
                break;

            case 'cancel':
                // Cancel order and factory jobs
                db_query(
                    'UPDATE ?:vc_platform_order SET status = ?s, updated_at = ?s WHERE id = ?i',
                    'cancelled', $now, $platform_order_id
                );
                db_query(
                    'UPDATE ?:vc_factory_job SET status = ?s, updated_at = ?s WHERE platform_order_id = ?i',
                    'cancelled', $now, $platform_order_id
                );
                db_query(
                    'UPDATE ?:vc_merchant_order SET status = ?s WHERE platform_order_id = ?i',
                    'cancelled', $platform_order_id
                );

                // Create cancelled finance snapshot
                db_query(
                    'INSERT INTO ?:vc_finance_snapshot SET platform_order_id = ?i, snapshot_type = ?s, '
                    . 'created_at = ?s',
                    $platform_order_id, 'cancelled', $now
                );

                fn_set_notification('N', __('notice'), 'Order cancelled.');
                break;

            case 'hold':
                db_query(
                    'UPDATE ?:vc_platform_order SET status = ?s, updated_at = ?s WHERE id = ?i',
                    'platform_hold', $now, $platform_order_id
                );
                fn_set_notification('N', __('notice'), 'Order placed on hold.');
                break;

            default:
                fn_set_notification('E', __('error'), 'Invalid resolution: ' . $resolution);
        }

        // Log the event
        if (!empty($order['external_order_ref_id'])) {
            db_query(
                'INSERT INTO ?:vc_external_event_log SET external_order_ref_id = ?i, '
                . 'event_type = ?s, event_data = ?s, processed = 1, created_at = ?s',
                $order['external_order_ref_id'],
                'ops_resolution',
                json_encode(['resolution' => $resolution, 'admin' => 'platform']),
                $now
            );
        }

    } elseif ($mode === 'dlq_retry') {
        $dlq_id = !empty($_REQUEST['dlq_id']) ? (int) $_REQUEST['dlq_id'] : 0;
        if ($dlq_id > 0) {
            db_query(
                'UPDATE ?:vc_import_dlq SET retries = retries + 1 WHERE id = ?i',
                $dlq_id
            );
            // TODO: Actual retry logic — re-process the raw_payload
            fn_set_notification('N', __('notice'), 'Retry queued for DLQ entry #' . $dlq_id);
        }
        $suffix = '.dlq';

    } elseif ($mode === 'dlq_resolve') {
        $dlq_id = !empty($_REQUEST['dlq_id']) ? (int) $_REQUEST['dlq_id'] : 0;
        if ($dlq_id > 0) {
            db_query(
                'UPDATE ?:vc_import_dlq SET resolved = 1 WHERE id = ?i',
                $dlq_id
            );
            fn_set_notification('N', __('notice'), 'DLQ entry #' . $dlq_id . ' resolved.');
        }
        $suffix = '.dlq';
    }

    return [CONTROLLER_STATUS_OK, 'vc_ops' . $suffix];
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

    $status_filter = !empty($params['status'])
        ? $params['status']
        : 'platform_hold';

    $hold_statuses = ['platform_hold', 'platform_dispute', 'cancelled'];

    $total = (int) db_get_field(
        'SELECT COUNT(*) FROM ?:vc_platform_order WHERE status IN (?a)',
        $hold_statuses
    );

    $orders = db_get_array(
        'SELECT po.*, eo.external_order_id, eo.external_status, '
        . 'sc.platform_type, c.company AS merchant_name '
        . 'FROM ?:vc_platform_order AS po '
        . 'LEFT JOIN ?:vc_external_order AS eo ON eo.id = po.external_order_ref_id '
        . 'LEFT JOIN ?:vc_store_connection AS sc ON sc.store_id = eo.store_id '
        . 'LEFT JOIN ?:companies AS c ON c.company_id = po.merchant_id '
        . 'WHERE po.status IN (?a) '
        . 'ORDER BY po.id DESC '
        . 'LIMIT ?i, ?i',
        $hold_statuses,
        ($page - 1) * $items_per_page,
        $items_per_page
    );

    // Get event logs for these orders
    $order_ids = array_column($orders, 'external_order_ref_id');
    $events = [];
    if (!empty($order_ids)) {
        $events = db_get_hash_multi_array(
            'SELECT * FROM ?:vc_external_event_log WHERE external_order_ref_id IN (?n) ORDER BY id DESC',
            ['external_order_ref_id'],
            $order_ids
        );
    }

    Tygh::$app['view']->assign('hold_orders', $orders);
    Tygh::$app['view']->assign('order_events', $events);
    Tygh::$app['view']->assign('search', [
        'total_items'    => $total,
        'page'           => $page,
        'items_per_page' => $items_per_page,
    ]);

} elseif ($mode === 'dlq') {
    $params = $_REQUEST;
    $items_per_page = !empty($params['items_per_page'])
        ? (int) $params['items_per_page']
        : (int) Registry::get('settings.Appearance.admin_elements_per_page');
    $page = !empty($params['page']) ? (int) $params['page'] : 1;

    $show_resolved = !empty($params['show_resolved']);

    $condition = $show_resolved ? '' : ' AND resolved = 0';

    $total = (int) db_get_field(
        'SELECT COUNT(*) FROM ?:vc_import_dlq WHERE 1 ?p',
        $condition
    );

    $dlq_entries = db_get_array(
        'SELECT d.*, sc.platform_type, sc.store_url '
        . 'FROM ?:vc_import_dlq AS d '
        . 'LEFT JOIN ?:vc_store_connection AS sc ON sc.store_id = d.store_id '
        . 'WHERE 1 ?p '
        . 'ORDER BY d.id DESC '
        . 'LIMIT ?i, ?i',
        $condition,
        ($page - 1) * $items_per_page,
        $items_per_page
    );

    Tygh::$app['view']->assign('dlq_entries', $dlq_entries);
    Tygh::$app['view']->assign('search', [
        'total_items'    => $total,
        'page'           => $page,
        'items_per_page' => $items_per_page,
    ]);
}
