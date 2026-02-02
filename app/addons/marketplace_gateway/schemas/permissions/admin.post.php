<?php
/*****************************************************************************
 *                                                                           *
 *  Permissions schema — marketplace_gateway addon                           *
 *                                                                           *
 *  Defines access control for marketplace_gateway controllers.              *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Backend admin controller — view and manage webhook logs
$schema['marketplace_gateway'] = [
    'permissions' => ['GET' => 'view_orders', 'POST' => 'manage_orders'],
];

// Frontend webhook endpoint — no auth required (HMAC-validated)
$schema['pod_webhook'] = [
    'permissions' => 'allow',
];

return $schema;
