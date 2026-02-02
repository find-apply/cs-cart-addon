<?php
/**
 * Backend controller: vc_stores — Store connection management (Api2Cart)
 *
 * Dispatch routes:
 *   vc_stores.manage           — List store connections
 *   vc_stores.connect          — POST: Create new store connection
 *   vc_stores.disconnect       — POST: Revoke store connection
 *   vc_stores.reauthorize      — POST: Refresh store token
 */

use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Gate: only merchants can manage store connections
if (!fn_vc_gate('can_sell', ['notify' => true, 'redirect' => true])) {
    return [CONTROLLER_STATUS_DENIED];
}

$company_id = (int) Registry::get('runtime.company_id');

// ----------------------------------------------------------------
// POST requests
// ----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $suffix = '.manage';

    if ($mode === 'connect') {
        $platform_type = !empty($_REQUEST['platform_type']) ? trim($_REQUEST['platform_type']) : '';
        $store_url = !empty($_REQUEST['store_url']) ? trim($_REQUEST['store_url']) : '';
        $api_key = !empty($_REQUEST['api2cart_store_key']) ? trim($_REQUEST['api2cart_store_key']) : '';

        if (empty($platform_type) || empty($store_url) || empty($api_key)) {
            fn_set_notification('E', __('error'), __('vendor_capability.store_fields_required'));
            return [CONTROLLER_STATUS_OK, 'vc_stores' . $suffix];
        }

        $now = date('Y-m-d H:i:s');
        $store_id = db_query(
            'INSERT INTO ?:vc_store_connection SET merchant_id = ?i, platform_type = ?s, '
            . 'api2cart_store_key = ?s, store_url = ?s, status = ?s, '
            . 'created_at = ?s, updated_at = ?s',
            $company_id, $platform_type, $api_key, $store_url, 'pending', $now, $now
        );

        fn_set_notification('N', __('notice'), __('vendor_capability.store_connected'));
        $suffix = '.manage';

    } elseif ($mode === 'disconnect') {
        $store_id = !empty($_REQUEST['store_id']) ? (int) $_REQUEST['store_id'] : 0;

        if ($store_id > 0) {
            // Verify ownership
            $owner = db_get_field(
                'SELECT merchant_id FROM ?:vc_store_connection WHERE store_id = ?i',
                $store_id
            );

            if ((int) $owner === $company_id || empty($company_id)) {
                db_query(
                    'UPDATE ?:vc_store_connection SET status = ?s, updated_at = ?s WHERE store_id = ?i',
                    'revoked', date('Y-m-d H:i:s'), $store_id
                );
                fn_set_notification('N', __('notice'), __('vendor_capability.store_disconnected'));
            } else {
                fn_set_notification('E', __('error'), __('access_denied'));
            }
        }

    } elseif ($mode === 'reauthorize') {
        $store_id = !empty($_REQUEST['store_id']) ? (int) $_REQUEST['store_id'] : 0;
        $new_key = !empty($_REQUEST['api2cart_store_key']) ? trim($_REQUEST['api2cart_store_key']) : '';

        if ($store_id > 0 && !empty($new_key)) {
            $owner = db_get_field(
                'SELECT merchant_id FROM ?:vc_store_connection WHERE store_id = ?i',
                $store_id
            );

            if ((int) $owner === $company_id || empty($company_id)) {
                db_query(
                    'UPDATE ?:vc_store_connection SET api2cart_store_key = ?s, status = ?s, '
                    . 'updated_at = ?s WHERE store_id = ?i',
                    $new_key, 'active', date('Y-m-d H:i:s'), $store_id
                );
                fn_set_notification('N', __('notice'), __('vendor_capability.store_reauthorized'));
            }
        }
    }

    return [CONTROLLER_STATUS_OK, 'vc_stores' . $suffix];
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
        $condition = db_quote(' AND sc.merchant_id = ?i', $company_id);
    }

    $total = (int) db_get_field(
        'SELECT COUNT(*) FROM ?:vc_store_connection AS sc WHERE 1 ?p',
        $condition
    );

    $stores = db_get_array(
        'SELECT sc.*, c.company AS merchant_name '
        . 'FROM ?:vc_store_connection AS sc '
        . 'LEFT JOIN ?:companies AS c ON c.company_id = sc.merchant_id '
        . 'WHERE 1 ?p '
        . 'ORDER BY sc.store_id DESC '
        . 'LIMIT ?i, ?i',
        $condition,
        ($page - 1) * $items_per_page,
        $items_per_page
    );

    Tygh::$app['view']->assign('stores', $stores);
    Tygh::$app['view']->assign('search', [
        'total_items'    => $total,
        'page'           => $page,
        'items_per_page' => $items_per_page,
    ]);
}
