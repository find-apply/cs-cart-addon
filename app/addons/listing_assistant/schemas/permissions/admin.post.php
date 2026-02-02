<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - Permissions Schema                                *
 *  Defines access permissions for the listing_assistant controller.      *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

$schema['listing_assistant'] = [
    'permissions' => ['view_orders', 'manage_orders'],
    'modes'       => [
        'manage'           => [
            'permissions' => 'view_orders',
        ],
        'add'              => [
            'permissions' => 'manage_orders',
        ],
        'edit'             => [
            'permissions' => 'view_orders',
        ],
        'create'           => [
            'permissions' => 'manage_orders',
        ],
        'generate'         => [
            'permissions' => 'manage_orders',
        ],
        'export'           => [
            'permissions' => 'manage_orders',
        ],
        'compliance_check' => [
            'permissions' => 'manage_orders',
        ],
        'delete'           => [
            'permissions' => 'manage_orders',
        ],
        'update_status'    => [
            'permissions' => 'manage_orders',
        ],
        'update'           => [
            'permissions' => 'manage_orders',
        ],
    ],
];

$schema['listing_api'] = [
    'permissions' => ['view_orders', 'manage_orders'],
    'modes'       => [
        'generate_titles'      => [
            'permissions' => 'manage_orders',
        ],
        'generate_description' => [
            'permissions' => 'manage_orders',
        ],
        'generate_tags'        => [
            'permissions' => 'manage_orders',
        ],
        'check_compliance'     => [
            'permissions' => 'manage_orders',
        ],
    ],
];

return $schema;
