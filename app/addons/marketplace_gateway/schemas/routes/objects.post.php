<?php
/*****************************************************************************
 *                                                                           *
 *  Routes schema — marketplace_gateway addon                                *
 *                                                                           *
 *  Registers clean URL route for the public webhook endpoint:               *
 *    pod/webhook/{platform} -> dispatch=pod_webhook&platform={platform}     *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

$schema['pod_webhook'] = [
    'dispatch' => 'pod_webhook',
    'is_seo'   => false,
];

return $schema;
