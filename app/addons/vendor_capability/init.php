<?php
/**
 * Vendor Capability addon — hook registration
 */

if (!defined('BOOTSTRAP')) { die('Access denied'); }

fn_register_hooks(
    'update_company',
    'update_company_pre',
    'delete_company',
    'update_product_pre',
    'update_product_post',
    'delete_product_post',
    'get_products',
    'get_product_data_post',
    'place_order',
    'change_order_status_post',
    'get_orders_post',
    'get_order_info'
);
