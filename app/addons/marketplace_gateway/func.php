<?php
/*****************************************************************************
 *                                                                           *
 *  marketplace_gateway :: func.php                                          *
 *  Class-loader bootstrap, ServiceProvider registration, and                *
 *  install/uninstall callbacks.                                             *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\MarketplaceGateway\ServiceProvider;
use Tygh\Registry;

/*--------------------------------------------------------------------------
 | Class-loader registration
 |--------------------------------------------------------------------------
 | Register the addon's PSR-4-style autoloading root so that classes under
 | app/addons/marketplace_gateway/Tygh/ are resolved automatically.
 */
$addon_dir = Registry::get('config.dir.addons') . 'marketplace_gateway/';
if (class_exists('\Tygh\ClassLoader')) {
    \Tygh\ClassLoader::instance()->add(
        'Tygh\\Addons\\MarketplaceGateway\\',
        $addon_dir . 'Tygh/Addons/MarketplaceGateway/'
    );
    \Tygh\ClassLoader::instance()->add(
        'Tygh\\Enum\\Addons\\MarketplaceGateway\\',
        $addon_dir . 'Tygh/Enum/Addons/MarketplaceGateway/'
    );
}

/*--------------------------------------------------------------------------
 | Service Provider bootstrap
 |--------------------------------------------------------------------------*/
ServiceProvider::register();

/*--------------------------------------------------------------------------
 | Install / Uninstall callbacks
 |--------------------------------------------------------------------------*/

/**
 * Called when the addon is installed.
 *
 * @return void
 */
function fn_marketplace_gateway_install()
{
    // Additional install logic (seed data, etc.) can go here.
}

/**
 * Called when the addon is uninstalled.
 *
 * @return void
 */
function fn_marketplace_gateway_uninstall()
{
    // Cleanup logic beyond the DROP TABLE statements in addon.xml.
    // For example, clearing any cached data or temporary files.
}
