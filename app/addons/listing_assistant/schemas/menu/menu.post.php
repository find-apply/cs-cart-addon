<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - Menu Schema                                       *
 *  Adds "Listing Assistant" under the POD Platform menu.                 *
 *  Visible only to can_sell vendors.                                     *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Add Listing Assistant menu item under the POD Platform section.
// Only visible to vendors with can_sell capability.

$schema['central']['listing_assistant'] = [
    'items' => [
        'listing_assistant.manage' => [
            'attrs' => [
                'class' => 'is-addon',
            ],
            'href'  => 'listing_assistant.manage',
            'title' => __('listing_assistant.menu_title'),
        ],
        'listing_assistant.add' => [
            'attrs' => [
                'class' => 'is-addon',
            ],
            'href'  => 'listing_assistant.add',
            'title' => __('listing_assistant.create_draft'),
        ],
    ],
    'title'    => __('listing_assistant.menu_section'),
    'position' => 1900,
];

return $schema;
