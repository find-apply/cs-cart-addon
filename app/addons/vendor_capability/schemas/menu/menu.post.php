<?php
/**
 * Menu schema — vendor_capability addon
 *
 * Adds Vendor Capability menu items under the platform admin panel.
 * Also conditionally shows/hides items based on vendor capability flags.
 */

use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Admin: Vendor Capability management
$schema['top']['vendors']['items']['vc_vendor_caps'] = [
    'attrs' => [
        'class' => 'is-addon',
    ],
    'href'     => 'vc_admin.vendor_caps',
    'position' => 2000,
    'title'    => __('vendor_capability.vendor_capabilities'),
];

// Api2Cart: Store connections (visible to merchants)
$company_id = (int) Registry::get('runtime.company_id');

if ($company_id > 0) {
    // Vendor panel menu items
    /** @var \Tygh\Addons\VendorCapability\CapabilityService $service */
    $service = null;
    if (isset(Tygh::$app['addons.vendor_capability.service'])) {
        $service = Tygh::$app['addons.vendor_capability.service'];
    }

    $can_sell = true;
    $can_fulfill = true;

    if ($service) {
        $can_sell = $service->has($company_id, 'can_sell');
        $can_fulfill = $service->has($company_id, 'can_fulfill');
    }

    // Merchant menu items
    if ($can_sell) {
        $schema['central']['orders']['items']['vc_store_connections'] = [
            'attrs' => ['class' => 'is-addon'],
            'href'     => 'vc_stores.manage',
            'position' => 1500,
            'title'    => __('vendor_capability.store_connections'),
        ];

        $schema['central']['orders']['items']['vc_platform_orders'] = [
            'attrs' => ['class' => 'is-addon'],
            'href'     => 'vc_orders.manage',
            'position' => 1510,
            'title'    => __('vendor_capability.platform_orders'),
        ];
    }

    // Factory menu items
    if ($can_fulfill) {
        $schema['central']['orders']['items']['vc_factory_jobs'] = [
            'attrs' => ['class' => 'is-addon'],
            'href'     => 'vc_factory_jobs.manage',
            'position' => 1520,
            'title'    => __('vendor_capability.factory_jobs'),
        ];
    }
} else {
    // Platform admin menu items
    $schema['central']['orders']['items']['vc_platform_orders'] = [
        'attrs' => ['class' => 'is-addon'],
        'href'     => 'vc_orders.manage',
        'position' => 1510,
        'title'    => __('vendor_capability.platform_orders'),
    ];

    $schema['central']['orders']['items']['vc_ops_holds'] = [
        'attrs' => ['class' => 'is-addon'],
        'href'     => 'vc_ops.manage',
        'position' => 1530,
        'title'    => __('vendor_capability.ops_exceptions'),
    ];

    $schema['central']['orders']['items']['vc_sync_status'] = [
        'attrs' => ['class' => 'is-addon'],
        'href'     => 'vc_sync.status',
        'position' => 1540,
        'title'    => __('vendor_capability.sync_status'),
    ];

    $schema['central']['orders']['items']['vc_dlq'] = [
        'attrs' => ['class' => 'is-addon'],
        'href'     => 'vc_ops.dlq',
        'position' => 1550,
        'title'    => __('vendor_capability.dead_letter_queue'),
    ];
}

return $schema;
