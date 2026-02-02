<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: schemas/menu/menu.post.php                             *
 *  Adds the Order Pipeline menu item to the admin panel navigation.         *
 *                                                                           *
 *****************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

$schema['central']['orders']['items']['order_pipeline'] = [
    'attrs' => [
        'class' => 'is-accessible',
    ],
    'href'     => 'order_pipeline.manage',
    'position' => 350,
];

return $schema;
