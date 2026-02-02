<?php
/*****************************************************************************
 *                                                                           *
 *  exception_risk :: schemas/permissions/admin.post.php                     *
 *  Defines access control for the exception_risk controller.                *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

$schema['exception_risk'] = [
    'permissions' => ['GET' => 'view_orders', 'POST' => 'manage_orders'],
];

return $schema;
