<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: schemas/permissions/admin.post.php                     *
 *  Defines admin permissions for the order pipeline controller.             *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

$schema['order_pipeline'] = [
    'permissions' => ['GET' => 'view_order_pipeline', 'POST' => 'manage_order_pipeline'],
    'modes' => [
        'manage' => [
            'permissions' => 'view_order_pipeline',
        ],
        'view' => [
            'permissions' => 'view_order_pipeline',
        ],
        'transition' => [
            'permissions' => 'manage_order_pipeline',
        ],
        'fulfillments' => [
            'permissions' => 'view_order_pipeline',
        ],
    ],
];

return $schema;
