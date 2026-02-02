<?php
/**
 * Frontend controller: vc — Hybrid vendor console switch
 *
 * Dispatch routes:
 *   vc.console_switch   — Toggle between merchant and factory views for hybrid vendors
 */

use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

if ($mode === 'console_switch') {
    $auth = Tygh::$app['session']['auth'];

    if (empty($auth['company_id'])) {
        return [CONTROLLER_STATUS_DENIED];
    }

    $company_id = (int) $auth['company_id'];

    /** @var \Tygh\Addons\VendorCapability\CapabilityService $service */
    $service = Tygh::$app['addons.vendor_capability.service'];
    $role = $service->getRole($company_id);

    if ($role !== 'hybrid') {
        fn_set_notification('W', __('warning'), __('vendor_capability.not_hybrid'));
        return [CONTROLLER_STATUS_OK, 'index.index'];
    }

    // Toggle the active console view
    $current_view = !empty(Tygh::$app['session']['vc_console_view'])
        ? Tygh::$app['session']['vc_console_view']
        : 'merchant';

    $new_view = ($current_view === 'merchant') ? 'factory' : 'merchant';
    Tygh::$app['session']['vc_console_view'] = $new_view;

    fn_set_notification('N', __('notice'), __('vendor_capability.switched_to_' . $new_view));

    $redirect = !empty($_REQUEST['return_url']) ? $_REQUEST['return_url'] : 'index.index';

    return [CONTROLLER_STATUS_OK, $redirect];
}
