<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant Addon - func.php                                    *
 *  Core functions, class loader registration, and gate checks.           *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Registry;
use Tygh\Addons\ListingAssistant\ServiceProvider;

/**
 * Register class autoloader for the addon namespaces.
 */
spl_autoload_register(function ($class) {
    $prefixes = [
        'Tygh\\Addons\\ListingAssistant\\' => '/Tygh/Addons/ListingAssistant/',
        'Tygh\\Enum\\Addons\\ListingAssistant\\' => '/Tygh/Enum/Addons/ListingAssistant/',
    ];

    foreach ($prefixes as $prefix => $base_dir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }

        $relative_class = substr($class, $len);
        $file = __DIR__ . $base_dir . str_replace('\\', '/', $relative_class) . '.php';

        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

/**
 * Initialize the ServiceProvider when the addon loads.
 */
ServiceProvider::register();

/**
 * Install handler for the listing_assistant addon.
 *
 * @return void
 */
function fn_listing_assistant_install()
{
    // Installation is handled via install.sql in addon.xml.
    // Additional seeding or migration logic can be placed here.
}

/**
 * Uninstall handler for the listing_assistant addon.
 *
 * @return void
 */
function fn_listing_assistant_uninstall()
{
    // Table drops are handled via addon.xml uninstall queries.
    // Additional cleanup (files, caches) can be placed here.
}

/**
 * Gate check: determine if the current user is a can_sell merchant.
 *
 * Only merchants with the can_sell capability should access Listing Assistant
 * features. Returns false for admin users without a company_id or vendors
 * without the required capability.
 *
 * @param int|null $company_id Optional company ID override.
 *
 * @return bool
 */
function fn_listing_assistant_gate_check($company_id = null)
{
    if ($company_id === null) {
        $company_id = (int) Registry::get('runtime.company_id');
    }

    if (empty($company_id)) {
        // Root admins see everything; specific access is controller-gated.
        $auth = & Tygh::$app['session']['auth'];
        if (!empty($auth['user_type']) && $auth['user_type'] === 'A') {
            return true;
        }
        return false;
    }

    // Check vendor_capability for can_sell flag.
    $can_sell = db_get_field(
        "SELECT can_sell FROM ?:vendor_capabilities WHERE company_id = ?i",
        $company_id
    );

    return ($can_sell === 'Y' || $can_sell === '1');
}

/**
 * Hook: delete_product_post
 *
 * When a product is deleted, mark related listing drafts as abandoned.
 *
 * @param int $product_id The deleted product ID.
 */
function fn_listing_assistant_delete_product_post($product_id)
{
    db_query(
        "UPDATE ?:pod_listing_drafts SET status = 'abandoned', updated_at = ?i WHERE sellable_product_id = ?i",
        TIME,
        $product_id
    );
}

/**
 * Retrieve addon setting value with a convenient wrapper.
 *
 * @param string $setting_name Setting identifier (e.g. 'llm_provider').
 *
 * @return mixed
 */
function fn_listing_assistant_get_setting($setting_name)
{
    return Registry::get('addons.listing_assistant.' . $setting_name);
}
