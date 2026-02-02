<?php
/*****************************************************************************
 *                                                                           *
 *  exception_risk :: schemas/menu/menu.post.php                             *
 *  Add "Exception & Risk" under the POD Platform menu group.                *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Exception & Risk management under POD Platform top-level menu.
$schema['top']['pod_platform']['items']['exception_risk'] = [
    'attrs' => [
        'class' => 'is-addon',
    ],
    'href'     => 'exception_risk.manage',
    'position' => 900,
    'title'    => __('exception_risk.exception_and_risk'),
    'items'    => [
        'exception_risk_manage' => [
            'href'     => 'exception_risk.manage',
            'position' => 100,
            'title'    => __('exception_risk.all_exceptions'),
        ],
        'exception_risk_pool_summary' => [
            'href'     => 'exception_risk.pool_summary',
            'position' => 200,
            'title'    => __('exception_risk.pool_summary'),
        ],
    ],
];

return $schema;
