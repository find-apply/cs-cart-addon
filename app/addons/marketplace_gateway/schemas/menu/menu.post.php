<?php
/*****************************************************************************
 *                                                                           *
 *  Menu schema — marketplace_gateway addon                                  *
 *                                                                           *
 *  Adds "Webhook Logs" under the POD Platform menu group.                   *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Add Webhook Logs under the POD Platform top-level menu
$schema['top']['pod_platform']['items']['marketplace_gateway_logs'] = [
    'attrs' => [
        'class' => 'is-addon',
    ],
    'href'     => 'marketplace_gateway.manage',
    'position' => 300,
    'title'    => __('marketplace_gateway.webhook_logs'),
];

return $schema;
