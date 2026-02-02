<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: init.php                                               *
 *  Register hooks used by the Order Pipeline addon.                         *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

fn_register_hooks(
    'change_order_status_post',
    'place_order_post'
);
