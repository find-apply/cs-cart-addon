<?php
/**
 * Vendor Capability addon — business logic functions
 *
 * Hook handlers, helpers, and install/uninstall functions.
 */

use Tygh\Addons\VendorCapability\CapabilityService;
use Tygh\Addons\VendorCapability\CapabilityGate;
use Tygh\Addons\VendorCapability\ServiceProvider;
use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Register class autoloader and service provider
Tygh::$app['class_loader']->add('', __DIR__);
Tygh::$app->register(new ServiceProvider());

// ----------------------------------------------------------------
// Install / Uninstall
// ----------------------------------------------------------------

function fn_vendor_capability_install()
{
    // Addon installed — safe defaults applied via install.sql
}

function fn_vendor_capability_uninstall()
{
    // Tables are dropped via addon.xml uninstall queries
}

// ----------------------------------------------------------------
// Shorthand gate helper
// ----------------------------------------------------------------

/**
 * Quick capability gate check.
 *
 * @param string $cap        Capability name: 'can_sell' or 'can_fulfill'
 * @param array  $options    Options: 'company_id', 'redirect', 'notify'
 * @return bool
 */
function fn_vc_gate($cap, array $options = [])
{
    /** @var CapabilityGate $gate */
    $gate = Tygh::$app['addons.vendor_capability.gate'];

    if (!empty($options['company_id'])) {
        return $gate->requireForCompany((int) $options['company_id'], $cap, $options);
    }

    return $gate->requireCurrent($cap, $options);
}

/**
 * Get CapabilityService instance.
 *
 * @return CapabilityService
 */
function fn_vc_service()
{
    return Tygh::$app['addons.vendor_capability.service'];
}

// ----------------------------------------------------------------
// Hook: update_company — Auto-create capability row for new vendors
// ----------------------------------------------------------------

function fn_vendor_capability_update_company(&$company_data, &$company_id, &$lang_code, &$can_update)
{
    if (empty($company_id)) {
        return;
    }

    $service = fn_vc_service();
    $existing = $service->getCapabilities($company_id);

    if (empty($existing)) {
        // New vendor — default to Merchant
        $service->setCapabilities($company_id, 1, 0);
    }
}

// ----------------------------------------------------------------
// Hook: update_company_pre — Validate capability changes
// ----------------------------------------------------------------

function fn_vendor_capability_update_company_pre(&$company_data, &$company_id, &$lang_code)
{
    // If admin is setting capability flags via company edit form
    if (isset($company_data['vc_can_sell']) || isset($company_data['vc_can_fulfill'])) {
        $service = fn_vc_service();
        $current = $service->getCapabilities($company_id);

        $can_sell = isset($company_data['vc_can_sell'])
            ? (int) $company_data['vc_can_sell']
            : ($current['can_sell'] ?? 1);

        $can_fulfill = isset($company_data['vc_can_fulfill'])
            ? (int) $company_data['vc_can_fulfill']
            : ($current['can_fulfill'] ?? 0);

        $service->setCapabilities($company_id, $can_sell, $can_fulfill);

        // Remove from company_data so CS-Cart doesn't try to save these
        unset($company_data['vc_can_sell'], $company_data['vc_can_fulfill']);
    }
}

// ----------------------------------------------------------------
// Hook: delete_company — Clean up capability data
// ----------------------------------------------------------------

function fn_vendor_capability_delete_company($company_id)
{
    db_query('DELETE FROM ?:vendor_capability WHERE company_id = ?i', $company_id);
    db_query('DELETE FROM ?:vc_product_ext WHERE owner_factory_id = ?i OR owner_merchant_id = ?i', $company_id, $company_id);
    $service = fn_vc_service();
    $service->clearCache($company_id);
}

// ----------------------------------------------------------------
// Hook: update_product_pre — Enforce P-SKU / V-SKU write rules
// ----------------------------------------------------------------

function fn_vendor_capability_update_product_pre(&$product_data, &$product_id, &$lang_code)
{
    if (Registry::get('addons.vendor_capability.enable_pv_sku') !== 'Y') {
        return;
    }

    if (empty($product_id)) {
        return; // New product, handled in post hook
    }

    $ext = db_get_row('SELECT * FROM ?:vc_product_ext WHERE product_id = ?i', $product_id);
    if (empty($ext)) {
        return;
    }

    $gate = Tygh::$app['addons.vendor_capability.gate'];
    $company_id = !empty($product_data['company_id'])
        ? (int) $product_data['company_id']
        : (int) db_get_field('SELECT company_id FROM ?:products WHERE product_id = ?i', $product_id);

    if ($ext['product_type'] === 'P') {
        // P-SKU: only can_fulfill vendors may write
        $gate->requireForCompany($company_id, 'can_fulfill', ['notify' => true]);
    } else {
        // V-SKU: only can_sell vendors may write
        $gate->requireForCompany($company_id, 'can_sell', ['notify' => true]);
    }
}

// ----------------------------------------------------------------
// Hook: update_product_post — Create product extension row
// ----------------------------------------------------------------

function fn_vendor_capability_update_product_post(&$product_data, &$product_id, &$lang_code)
{
    if (empty($product_id)) {
        return;
    }

    $existing = db_get_row('SELECT * FROM ?:vc_product_ext WHERE product_id = ?i', $product_id);
    if (!empty($existing)) {
        // Update timestamp
        db_query(
            'UPDATE ?:vc_product_ext SET updated_at = ?i WHERE product_id = ?i',
            TIME, $product_id
        );
        return;
    }

    // New product — determine type from vendor capability
    $company_id = !empty($product_data['company_id'])
        ? (int) $product_data['company_id']
        : (int) db_get_field('SELECT company_id FROM ?:products WHERE product_id = ?i', $product_id);

    $service = fn_vc_service();
    $caps = $service->getCapabilities($company_id);

    if (!empty($caps['can_fulfill']) && empty($caps['can_sell'])) {
        // Pure factory → P-SKU
        $type = 'P';
        $factory_id = $company_id;
        $merchant_id = 0;
    } else {
        // Merchant or hybrid → V-SKU
        $type = 'V';
        $factory_id = 0;
        $merchant_id = $company_id;
    }

    $base_product_id = !empty($product_data['vc_base_product_id'])
        ? (int) $product_data['vc_base_product_id']
        : 0;

    db_query(
        'INSERT INTO ?:vc_product_ext SET product_id = ?i, product_type = ?s, '
        . 'owner_factory_id = ?i, owner_merchant_id = ?i, base_product_id = ?i, '
        . 'created_at = ?i, updated_at = ?i',
        $product_id, $type, $factory_id, $merchant_id, $base_product_id, TIME, TIME
    );
}

// ----------------------------------------------------------------
// Hook: delete_product_post — Clean up product extension
// ----------------------------------------------------------------

function fn_vendor_capability_delete_product_post($product_id)
{
    db_query('DELETE FROM ?:vc_product_ext WHERE product_id = ?i', $product_id);
}

// ----------------------------------------------------------------
// Hook: get_products — Extend product listing with P/V type
// ----------------------------------------------------------------

function fn_vendor_capability_get_products(&$params, &$fields, &$sortings, &$condition, &$join, &$sorting, &$group_by, &$lang_code, &$having)
{
    if (Registry::get('addons.vendor_capability.enable_pv_sku') !== 'Y') {
        return;
    }

    $join .= db_quote(
        ' LEFT JOIN ?:vc_product_ext AS vc_pe ON vc_pe.product_id = ?:products.product_id'
    );
    $fields[] = 'vc_pe.product_type AS vc_product_type';
    $fields[] = 'vc_pe.base_product_id AS vc_base_product_id';

    // Filter by product type if requested
    if (!empty($params['vc_product_type'])) {
        $condition .= db_quote(' AND vc_pe.product_type = ?s', $params['vc_product_type']);
    }
}

// ----------------------------------------------------------------
// Hook: get_product_data_post — Attach extension data
// ----------------------------------------------------------------

function fn_vendor_capability_get_product_data_post(&$product_data, &$auth, &$preview, &$lang_code)
{
    if (empty($product_data['product_id'])) {
        return;
    }

    $ext = db_get_row(
        'SELECT * FROM ?:vc_product_ext WHERE product_id = ?i',
        $product_data['product_id']
    );

    if (!empty($ext)) {
        $product_data['vc_product_type'] = $ext['product_type'];
        $product_data['vc_base_product_id'] = $ext['base_product_id'];
        $product_data['vc_owner_factory_id'] = $ext['owner_factory_id'];
        $product_data['vc_owner_merchant_id'] = $ext['owner_merchant_id'];
    }
}

// ----------------------------------------------------------------
// Hook: place_order — Create dual-actor order extension
// ----------------------------------------------------------------

function fn_vendor_capability_place_order(&$cart, &$auth, &$action, &$issuer_id, &$parent_order_id)
{
    // Handled after order is placed via change_order_status_post
}

// ----------------------------------------------------------------
// Hook: change_order_status_post — Ensure order extension exists
// ----------------------------------------------------------------

function fn_vendor_capability_change_order_status_post($order_id, $status_to, $status_from, $force_notification, $order_info, $edp_data)
{
    if (Registry::get('addons.vendor_capability.enable_order_dual_actor') !== 'Y') {
        return;
    }

    $existing = db_get_row('SELECT * FROM ?:vc_order_ext WHERE order_id = ?i', $order_id);
    if (!empty($existing)) {
        return; // Already tracked
    }

    if (empty($order_info)) {
        $order_info = fn_get_order_info($order_id);
    }

    if (empty($order_info['company_id'])) {
        return;
    }

    $seller_id = (int) $order_info['company_id'];
    $fulfiller_id = $seller_id; // Default: same vendor

    // Resolve fulfiller from V-SKU → P-SKU linkage if available
    if (!empty($order_info['products'])) {
        $factory_ids = [];
        foreach ($order_info['products'] as $item) {
            $ext = db_get_row(
                'SELECT * FROM ?:vc_product_ext WHERE product_id = ?i',
                $item['product_id']
            );
            if (!empty($ext) && $ext['product_type'] === 'V' && $ext['base_product_id'] > 0) {
                $base_ext = db_get_row(
                    'SELECT * FROM ?:vc_product_ext WHERE product_id = ?i',
                    $ext['base_product_id']
                );
                if (!empty($base_ext) && $base_ext['product_type'] === 'P' && $base_ext['owner_factory_id'] > 0) {
                    $factory_ids[$base_ext['owner_factory_id']] = true;
                }
            }
        }

        if (count($factory_ids) === 1) {
            $fulfiller_id = (int) key($factory_ids);
        }
        // Multi-factory: leave as seller for now (Phase-1 limitation)
    }

    db_query(
        'INSERT IGNORE INTO ?:vc_order_ext SET order_id = ?i, seller_vendor_id = ?i, '
        . 'fulfiller_vendor_id = ?i, sales_status = ?s, fulfill_status = ?s, '
        . 'created_at = ?i, updated_at = ?i',
        $order_id, $seller_id, $fulfiller_id, $status_to, 'WAITING', TIME, TIME
    );
}

// ----------------------------------------------------------------
// Hook: get_orders_post — Extend order listing
// ----------------------------------------------------------------

function fn_vendor_capability_get_orders_post(&$params, &$orders)
{
    if (Registry::get('addons.vendor_capability.enable_order_dual_actor') !== 'Y') {
        return;
    }

    if (empty($orders)) {
        return;
    }

    $order_ids = array_column($orders, 'order_id');
    if (empty($order_ids)) {
        return;
    }

    $extensions = db_get_hash_array(
        'SELECT * FROM ?:vc_order_ext WHERE order_id IN (?n)',
        'order_id',
        $order_ids
    );

    foreach ($orders as &$order) {
        if (isset($extensions[$order['order_id']])) {
            $ext = $extensions[$order['order_id']];
            $order['vc_seller_vendor_id'] = $ext['seller_vendor_id'];
            $order['vc_fulfiller_vendor_id'] = $ext['fulfiller_vendor_id'];
            $order['vc_fulfill_status'] = $ext['fulfill_status'];
        }
    }
    unset($order);
}

// ----------------------------------------------------------------
// Hook: get_order_info — Attach dual-actor data to single order
// ----------------------------------------------------------------

function fn_vendor_capability_get_order_info(&$order, &$additional_data)
{
    if (empty($order['order_id'])) {
        return;
    }

    $ext = db_get_row('SELECT * FROM ?:vc_order_ext WHERE order_id = ?i', $order['order_id']);
    if (!empty($ext)) {
        $order['vc_seller_vendor_id'] = $ext['seller_vendor_id'];
        $order['vc_fulfiller_vendor_id'] = $ext['fulfiller_vendor_id'];
        $order['vc_fulfill_status'] = $ext['fulfill_status'];
        $order['vc_sales_status'] = $ext['sales_status'];
    }
}
