<?php
/*****************************************************************************
 *                                                                           *
 *  Platforms — Supported marketplace platform identifiers                   *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Enum\Addons\MarketplaceGateway;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class Platforms
{
    const SHOPIFY     = 'shopify';
    const TIKTOK      = 'tiktok';
    const ETSY        = 'etsy';
    const WOOCOMMERCE = 'woocommerce';

    /**
     * Returns all known platform identifiers.
     *
     * @return string[]
     */
    public static function getAll()
    {
        return [
            self::SHOPIFY,
            self::TIKTOK,
            self::ETSY,
            self::WOOCOMMERCE,
        ];
    }

    /**
     * Check if a platform identifier is valid.
     *
     * @param string $platform
     * @return bool
     */
    public static function isValid($platform)
    {
        return in_array($platform, self::getAll(), true);
    }
}
