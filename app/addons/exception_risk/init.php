<?php
/*****************************************************************************
 *                                                                           *
 *  exception_risk :: init.php                                               *
 *  Register hooks used by the Exception & Risk addon.                       *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

fn_register_hooks(
    'change_order_status_post'
);
