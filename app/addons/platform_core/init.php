<?php
/**
 * POD Platform Core — hook registration
 *
 * Registers hooks that the HookDispatcher will mediate to downstream addons.
 */

if (!defined('BOOTSTRAP')) { die('Access denied'); }

fn_register_hooks(
    'change_order_status_post',
    'place_order_post',
    'delete_order'
);
