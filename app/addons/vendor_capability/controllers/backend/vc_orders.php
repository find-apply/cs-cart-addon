<?php
/**
 * Backend controller: vc_orders — Four-layer order management (Api2Cart)
 *
 * Dispatch routes:
 *   vc_orders.manage          — List platform orders
 *   vc_orders.detail          — Four-layer order detail view
 *   vc_orders.import          — POST: External → Platform (idempotency-key required)
 *   vc_orders.split           — POST: Bind four-tuple per line
 *   vc_orders.lock            — POST: Freeze SKU mappings
 */

use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

$company_id = (int) Registry::get('runtime.company_id');

// ----------------------------------------------------------------
// POST requests
// ----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $suffix = '.manage';

    if ($mode === 'import') {
        $idempotency_key = !empty($_REQUEST['idempotency_key']) ? trim($_REQUEST['idempotency_key']) : '';
        $store_id = !empty($_REQUEST['store_id']) ? (int) $_REQUEST['store_id'] : 0;
        $external_order_id = !empty($_REQUEST['external_order_id']) ? trim($_REQUEST['external_order_id']) : '';
        $raw_payload = !empty($_REQUEST['raw_payload']) ? $_REQUEST['raw_payload'] : '';

        if (empty($idempotency_key) || empty($store_id) || empty($external_order_id)) {
            fn_set_notification('E', __('error'), __('vendor_capability.import_fields_required'));
            return [CONTROLLER_STATUS_OK, 'vc_orders' . $suffix];
        }

        // Check idempotency — if external order already exists, skip
        $existing = db_get_field(
            'SELECT id FROM ?:vc_external_order WHERE store_id = ?i AND external_order_id = ?s',
            $store_id, $external_order_id
        );

        if (!empty($existing)) {
            fn_set_notification('N', __('notice'), __('vendor_capability.order_already_imported'));
            return [CONTROLLER_STATUS_OK, 'vc_orders' . $suffix];
        }

        // Get store to resolve merchant
        $store = db_get_row('SELECT * FROM ?:vc_store_connection WHERE store_id = ?i', $store_id);
        if (empty($store)) {
            fn_set_notification('E', __('error'), __('vendor_capability.store_not_found'));
            return [CONTROLLER_STATUS_OK, 'vc_orders' . $suffix];
        }

        $now = date('Y-m-d H:i:s');

        // Insert immutable external order
        $raw_json = is_string($raw_payload) ? $raw_payload : json_encode($raw_payload);
        $customer_json = !empty($_REQUEST['customer_json']) ? json_encode($_REQUEST['customer_json']) : null;
        $shipping_json = !empty($_REQUEST['shipping_json']) ? json_encode($_REQUEST['shipping_json']) : null;
        $external_status = !empty($_REQUEST['external_status']) ? trim($_REQUEST['external_status']) : 'new';

        $ext_id = db_query(
            'INSERT INTO ?:vc_external_order SET store_id = ?i, external_order_id = ?s, '
            . 'raw_payload = ?s, external_status = ?s, customer_json = ?s, shipping_json = ?s, '
            . 'imported_at = ?s',
            $store_id, $external_order_id, $raw_json, $external_status, $customer_json, $shipping_json, $now
        );

        // Derive platform order
        $platform_id = db_query(
            'INSERT INTO ?:vc_platform_order SET external_order_ref_id = ?i, merchant_id = ?i, '
            . 'status = ?s, created_at = ?s, updated_at = ?s',
            $ext_id, (int) $store['merchant_id'], 'imported', $now, $now
        );

        // Create merchant order view
        db_query(
            'INSERT INTO ?:vc_merchant_order SET platform_order_id = ?i, merchant_id = ?i, '
            . 'status = ?s, created_at = ?s',
            $platform_id, (int) $store['merchant_id'], 'pending', $now
        );

        fn_set_notification('N', __('notice'), sprintf(
            'Order imported: external=%s, platform_id=%d',
            $external_order_id, $platform_id
        ));

    } elseif ($mode === 'split') {
        $platform_order_id = !empty($_REQUEST['platform_order_id']) ? (int) $_REQUEST['platform_order_id'] : 0;
        $lines = !empty($_REQUEST['lines']) && is_array($_REQUEST['lines']) ? $_REQUEST['lines'] : [];

        if ($platform_order_id <= 0 || empty($lines)) {
            fn_set_notification('E', __('error'), __('vendor_capability.split_fields_required'));
            return [CONTROLLER_STATUS_OK, 'vc_orders' . $suffix];
        }

        // Verify order exists and is not locked
        $order = db_get_row(
            'SELECT * FROM ?:vc_platform_order WHERE id = ?i',
            $platform_order_id
        );

        if (empty($order)) {
            fn_set_notification('E', __('error'), __('vendor_capability.order_not_found'));
            return [CONTROLLER_STATUS_OK, 'vc_orders' . $suffix];
        }

        if (!empty($order['locked_at'])) {
            fn_set_notification('E', __('error'), __('vendor_capability.order_already_locked'));
            return [CONTROLLER_STATUS_OK, 'vc_orders' . $suffix];
        }

        // Insert/update order lines with four-tuple binding
        foreach ($lines as $line) {
            $external_line_id = !empty($line['external_line_id']) ? trim($line['external_line_id']) : '';
            $external_sku_id = !empty($line['external_sku_id']) ? (int) $line['external_sku_id'] : 0;
            $merchant_sku_id = !empty($line['merchant_sku_id']) ? (int) $line['merchant_sku_id'] : null;
            $pod_sku_id = !empty($line['pod_sku_id']) ? (int) $line['pod_sku_id'] : null;
            $design_id = !empty($line['design_id']) ? (int) $line['design_id'] : null;
            $factory_id = !empty($line['factory_id']) ? (int) $line['factory_id'] : null;
            $qty = !empty($line['qty']) ? (int) $line['qty'] : 1;
            $sell_price = !empty($line['sell_price']) ? (float) $line['sell_price'] : 0.00;
            $fulfill_cost = !empty($line['fulfill_cost']) ? (float) $line['fulfill_cost'] : 0.00;

            // Generate line hash if no external_line_id
            if (empty($external_line_id)) {
                $external_line_id = md5($external_sku_id . ':' . $sell_price . ':' . $qty);
            }

            $line_hash = md5(json_encode([
                $external_sku_id, $merchant_sku_id, $pod_sku_id, $sell_price, $qty
            ]));

            db_query(
                'INSERT INTO ?:vc_platform_order_line SET '
                . 'platform_order_id = ?i, external_line_id = ?s, external_sku_id = ?i, '
                . 'merchant_sku_id = ?i, pod_sku_id = ?i, design_id = ?i, factory_id = ?i, '
                . 'qty = ?i, sell_price = ?d, fulfill_cost = ?d, line_hash = ?s '
                . 'ON DUPLICATE KEY UPDATE merchant_sku_id = ?i, pod_sku_id = ?i, '
                . 'design_id = ?i, factory_id = ?i, fulfill_cost = ?d, line_hash = ?s',
                $platform_order_id, $external_line_id, $external_sku_id,
                $merchant_sku_id, $pod_sku_id, $design_id, $factory_id,
                $qty, $sell_price, $fulfill_cost, $line_hash,
                $merchant_sku_id, $pod_sku_id, $design_id, $factory_id, $fulfill_cost, $line_hash
            );
        }

        db_query(
            'UPDATE ?:vc_platform_order SET status = ?s, updated_at = ?s WHERE id = ?i',
            'split', date('Y-m-d H:i:s'), $platform_order_id
        );

        fn_set_notification('N', __('notice'), __('vendor_capability.order_split_complete'));

    } elseif ($mode === 'lock') {
        $platform_order_id = !empty($_REQUEST['platform_order_id']) ? (int) $_REQUEST['platform_order_id'] : 0;

        if ($platform_order_id <= 0) {
            fn_set_notification('E', __('error'), __('vendor_capability.order_id_required'));
            return [CONTROLLER_STATUS_OK, 'vc_orders' . $suffix];
        }

        $order = db_get_row('SELECT * FROM ?:vc_platform_order WHERE id = ?i', $platform_order_id);

        if (empty($order)) {
            fn_set_notification('E', __('error'), __('vendor_capability.order_not_found'));
            return [CONTROLLER_STATUS_OK, 'vc_orders' . $suffix];
        }

        if (!empty($order['locked_at'])) {
            fn_set_notification('W', __('warning'), __('vendor_capability.order_already_locked'));
            return [CONTROLLER_STATUS_OK, 'vc_orders' . $suffix];
        }

        $now = date('Y-m-d H:i:s');

        // Lock the order — freeze SKU mappings
        db_query(
            'UPDATE ?:vc_platform_order SET status = ?s, locked_at = ?s, updated_at = ?s WHERE id = ?i',
            'locked', $now, $now, $platform_order_id
        );

        // Create finance snapshot at lock time
        $lines = db_get_array(
            'SELECT * FROM ?:vc_platform_order_line WHERE platform_order_id = ?i',
            $platform_order_id
        );

        $merchant_amount = 0;
        $fulfill_cost = 0;
        foreach ($lines as $line) {
            $merchant_amount += (float) $line['sell_price'] * (int) $line['qty'];
            $fulfill_cost += (float) $line['fulfill_cost'] * (int) $line['qty'];
        }

        $platform_fee = round($merchant_amount * 0.05, 2); // 5% platform fee placeholder

        db_query(
            'INSERT INTO ?:vc_finance_snapshot SET platform_order_id = ?i, snapshot_type = ?s, '
            . 'merchant_amount = ?d, fulfill_cost = ?d, platform_fee = ?d, '
            . 'snapshot_data = ?s, created_at = ?s',
            $platform_order_id, 'locked',
            $merchant_amount, $fulfill_cost, $platform_fee,
            json_encode(['lines' => $lines]), $now
        );

        // Create factory jobs per factory
        $factory_lines = [];
        foreach ($lines as $line) {
            $fid = (int) ($line['factory_id'] ?: 0);
            if ($fid > 0) {
                $factory_lines[$fid][] = $line;
            }
        }

        foreach ($factory_lines as $factory_id => $flines) {
            db_query(
                'INSERT INTO ?:vc_factory_job SET platform_order_id = ?i, factory_id = ?i, '
                . 'status = ?s, created_at = ?s, updated_at = ?s',
                $platform_order_id, $factory_id, 'pending', $now, $now
            );
        }

        fn_set_notification('N', __('notice'), __('vendor_capability.order_locked'));
    }

    return [CONTROLLER_STATUS_OK, 'vc_orders' . $suffix];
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
        $condition = db_quote(' AND po.merchant_id = ?i', $company_id);
    }
    if (!empty($params['status'])) {
        $condition .= db_quote(' AND po.status = ?s', $params['status']);
    }

    $total = (int) db_get_field(
        'SELECT COUNT(*) FROM ?:vc_platform_order AS po WHERE 1 ?p',
        $condition
    );

    $orders = db_get_array(
        'SELECT po.*, eo.external_order_id, eo.external_status, '
        . 'sc.platform_type, sc.store_url, c.company AS merchant_name '
        . 'FROM ?:vc_platform_order AS po '
        . 'LEFT JOIN ?:vc_external_order AS eo ON eo.id = po.external_order_ref_id '
        . 'LEFT JOIN ?:vc_store_connection AS sc ON sc.store_id = eo.store_id '
        . 'LEFT JOIN ?:companies AS c ON c.company_id = po.merchant_id '
        . 'WHERE 1 ?p '
        . 'ORDER BY po.id DESC '
        . 'LIMIT ?i, ?i',
        $condition,
        ($page - 1) * $items_per_page,
        $items_per_page
    );

    Tygh::$app['view']->assign('platform_orders', $orders);
    Tygh::$app['view']->assign('search', [
        'total_items'    => $total,
        'page'           => $page,
        'items_per_page' => $items_per_page,
    ]);

} elseif ($mode === 'detail') {
    $platform_order_id = !empty($_REQUEST['platform_order_id']) ? (int) $_REQUEST['platform_order_id'] : 0;

    if ($platform_order_id <= 0) {
        return [CONTROLLER_STATUS_NO_PAGE];
    }

    // Layer 1: External order
    $platform_order = db_get_row(
        'SELECT * FROM ?:vc_platform_order WHERE id = ?i', $platform_order_id
    );
    if (empty($platform_order)) {
        return [CONTROLLER_STATUS_NO_PAGE];
    }

    // Role-based field filtering
    $is_merchant = ($company_id > 0 && $company_id === (int) $platform_order['merchant_id']);
    $is_factory = false;

    $external_order = db_get_row(
        'SELECT * FROM ?:vc_external_order WHERE id = ?i',
        $platform_order['external_order_ref_id']
    );

    // Layer 2: Platform order lines
    $lines = db_get_array(
        'SELECT * FROM ?:vc_platform_order_line WHERE platform_order_id = ?i',
        $platform_order_id
    );

    // Layer 3: Merchant order
    $merchant_order = db_get_row(
        'SELECT * FROM ?:vc_merchant_order WHERE platform_order_id = ?i',
        $platform_order_id
    );

    // Layer 4: Factory jobs
    $factory_jobs = db_get_array(
        'SELECT * FROM ?:vc_factory_job WHERE platform_order_id = ?i',
        $platform_order_id
    );

    // Check if current vendor is a factory on this order
    foreach ($factory_jobs as $job) {
        if ($company_id > 0 && $company_id === (int) $job['factory_id']) {
            $is_factory = true;
            break;
        }
    }

    // Field-level gating
    if ($is_merchant) {
        // Merchant: sees sell_price, never sees fulfill_cost
        foreach ($lines as &$line) {
            unset($line['fulfill_cost']);
        }
        unset($line);
    } elseif ($is_factory) {
        // Factory: sees production specs, never sees sell_price
        foreach ($lines as &$line) {
            unset($line['sell_price']);
        }
        unset($line);
    }

    // Finance snapshots
    $snapshots = db_get_array(
        'SELECT * FROM ?:vc_finance_snapshot WHERE platform_order_id = ?i ORDER BY id ASC',
        $platform_order_id
    );

    // Strip finance data from non-platform users
    if ($company_id > 0) {
        $snapshots = []; // Only platform admin sees finance snapshots
    }

    Tygh::$app['view']->assign('platform_order', $platform_order);
    Tygh::$app['view']->assign('external_order', $external_order);
    Tygh::$app['view']->assign('order_lines', $lines);
    Tygh::$app['view']->assign('merchant_order', $merchant_order);
    Tygh::$app['view']->assign('factory_jobs', $factory_jobs);
    Tygh::$app['view']->assign('finance_snapshots', $snapshots);
}
