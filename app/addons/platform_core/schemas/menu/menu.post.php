<?php
/**
 * Menu schema — platform_core addon
 *
 * Creates the top-level "POD Platform" menu group visible to platform admins.
 */

if (!defined('BOOTSTRAP')) { die('Access denied'); }

$schema['top']['pod_platform'] = [
    'title'    => __('platform_core.pod_platform'),
    'position' => 1500,
    'href'     => 'vc_admin.vendor_caps',
    'items'    => [],
];

// Dashboard
$schema['top']['pod_platform']['items']['pod_dashboard'] = [
    'href'     => 'vc_admin.vendor_caps',
    'position' => 100,
    'title'    => __('platform_core.dashboard'),
];

return $schema;
