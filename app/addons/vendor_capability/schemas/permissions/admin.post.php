<?php
/**
 * Permissions schema — vendor_capability addon
 *
 * Defines access control for all vendor_capability controllers.
 */

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Admin capability management — platform admin only
$schema['vc_admin'] = [
    'permissions' => ['GET' => 'view_vendors', 'POST' => 'manage_vendors'],
];

// CLI backfill tool — platform admin only
$schema['vc'] = [
    'permissions' => 'manage_vendors',
];

// Store connections — vendors with can_sell
$schema['vc_stores'] = [
    'permissions' => ['GET' => 'view_orders', 'POST' => 'manage_orders'],
];

// Sync — platform admin / system only
$schema['vc_sync'] = [
    'permissions' => 'manage_orders',
];

// Platform orders — admin + vendors with role-based filtering
$schema['vc_orders'] = [
    'permissions' => ['GET' => 'view_orders', 'POST' => 'manage_orders'],
];

// Factory jobs — vendors with can_fulfill
$schema['vc_factory_jobs'] = [
    'permissions' => ['GET' => 'view_orders', 'POST' => 'manage_orders'],
];

// Ops / exception resolution — platform admin only
$schema['vc_ops'] = [
    'permissions' => 'manage_orders',
];

return $schema;
