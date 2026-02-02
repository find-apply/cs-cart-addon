<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — Menu Schema                                      *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Add "Distributor Wallets" item under the Orders menu section.
 *
 * CS-Cart merges this array into the global $schema at runtime.
 */
$schema['central']['orders']['items']['distributor_wallets'] = array(
    'attrs' => array(
        'class' => 'is-addon',
    ),
    'href'  => 'distributor_wallet.manage',
    'position' => 900,
);

return $schema;
