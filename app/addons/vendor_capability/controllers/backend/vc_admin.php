<?php
/**
 * Backend controller: vc_admin — Admin manages vendor capabilities
 *
 * Dispatch routes:
 *   vc_admin.vendor_caps        — List all vendors with capability flags
 *   vc_admin.update             — Update a vendor's capabilities
 *   vc_admin.m_update           — Bulk update vendor capabilities
 */

use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/** @var \Tygh\Addons\VendorCapability\CapabilityService $service */
$service = Tygh::$app['addons.vendor_capability.service'];

// ----------------------------------------------------------------
// POST requests
// ----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $suffix = '.vendor_caps';

    if ($mode === 'update') {
        $company_id = !empty($_REQUEST['company_id']) ? (int) $_REQUEST['company_id'] : 0;
        $can_sell = isset($_REQUEST['can_sell']) ? (int) $_REQUEST['can_sell'] : 0;
        $can_fulfill = isset($_REQUEST['can_fulfill']) ? (int) $_REQUEST['can_fulfill'] : 0;

        if ($company_id > 0) {
            $service->setCapabilities($company_id, $can_sell, $can_fulfill);
            fn_set_notification('N', __('notice'), __('text_changes_saved'));
        }

        $suffix = '.vendor_caps';

    } elseif ($mode === 'm_update') {
        if (!empty($_REQUEST['vendor_caps']) && is_array($_REQUEST['vendor_caps'])) {
            foreach ($_REQUEST['vendor_caps'] as $company_id => $caps) {
                $company_id = (int) $company_id;
                if ($company_id <= 0) {
                    continue;
                }
                $can_sell = isset($caps['can_sell']) ? (int) $caps['can_sell'] : 0;
                $can_fulfill = isset($caps['can_fulfill']) ? (int) $caps['can_fulfill'] : 0;
                $service->setCapabilities($company_id, $can_sell, $can_fulfill);
            }
            fn_set_notification('N', __('notice'), __('text_changes_saved'));
        }

        $suffix = '.vendor_caps';
    }

    return [CONTROLLER_STATUS_OK, 'vc_admin' . $suffix];
}

// ----------------------------------------------------------------
// GET requests
// ----------------------------------------------------------------

if ($mode === 'vendor_caps') {
    $params = $_REQUEST;
    $params['items_per_page'] = !empty($params['items_per_page'])
        ? (int) $params['items_per_page']
        : (int) Registry::get('settings.Appearance.admin_elements_per_page');

    $page = !empty($params['page']) ? (int) $params['page'] : 1;

    // Fetch vendors with their capability flags
    $total = (int) db_get_field('SELECT COUNT(*) FROM ?:companies WHERE company_id > 0');

    $vendors = db_get_array(
        'SELECT c.company_id, c.company AS company_name, c.status, '
        . 'IFNULL(vc.can_sell, 1) AS can_sell, IFNULL(vc.can_fulfill, 0) AS can_fulfill '
        . 'FROM ?:companies AS c '
        . 'LEFT JOIN ?:vendor_capability AS vc ON vc.company_id = c.company_id '
        . 'WHERE c.company_id > 0 '
        . 'ORDER BY c.company_id ASC '
        . 'LIMIT ?i, ?i',
        ($page - 1) * $params['items_per_page'],
        $params['items_per_page']
    );

    // Determine role for each vendor
    foreach ($vendors as &$vendor) {
        $role = $service->getRole((int) $vendor['company_id']);
        $vendor['vc_role'] = $role;
    }
    unset($vendor);

    Tygh::$app['view']->assign('vendors', $vendors);
    Tygh::$app['view']->assign('search', array_merge($params, [
        'total_items' => $total,
        'page'        => $page,
    ]));
}
