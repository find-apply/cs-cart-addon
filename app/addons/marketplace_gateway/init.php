<?php
/*****************************************************************************
 *                                                                           *
 *  marketplace_gateway :: init.php                                          *
 *  This addon handles incoming webhooks — no CS-Cart hooks are registered.  *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// No hooks registered — this addon processes inbound webhook requests only.
