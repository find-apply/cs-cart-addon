<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant Addon - init.php                                    *
 *  Registers hooks and bootstraps the addon.                             *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

fn_register_hooks(
    'get_products_post',
    'delete_product_post'
);
