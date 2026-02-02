<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet Addon                                              *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

fn_register_hooks(
    'place_order',
    'change_order_status_post'
);
