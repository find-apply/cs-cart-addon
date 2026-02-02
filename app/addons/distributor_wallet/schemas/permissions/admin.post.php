<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — Permissions Schema                               *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Define admin permissions for the distributor_wallet controller.
 *
 * - 'manage' and 'view' modes require "view_orders" privilege.
 * - 'topup' and 'm_update' modes require "manage_orders" privilege.
 */
$schema['distributor_wallet'] = array(
    'permissions' => array('GET' => 'view_orders', 'POST' => 'manage_orders'),
    'modes' => array(
        'manage' => array(
            'permissions' => 'view_orders',
        ),
        'view' => array(
            'permissions' => 'view_orders',
        ),
        'topup' => array(
            'permissions' => 'manage_orders',
        ),
        'm_update' => array(
            'permissions' => 'manage_orders',
        ),
    ),
);

return $schema;
