<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - Channels Enum                                     *
 *  Constants for supported sales channels.                               *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Enum\Addons\ListingAssistant;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class Channels
{
    const SHOPIFY     = 'shopify';
    const ETSY        = 'etsy';
    const WOOCOMMERCE = 'woocommerce';

    /**
     * Get all supported channel identifiers.
     *
     * @return array
     */
    public static function getAll()
    {
        return [
            self::SHOPIFY,
            self::ETSY,
            self::WOOCOMMERCE,
        ];
    }

    /**
     * Get channel display names.
     *
     * @return array Keyed by channel constant.
     */
    public static function getNames()
    {
        return [
            self::SHOPIFY     => 'Shopify',
            self::ETSY        => 'Etsy',
            self::WOOCOMMERCE => 'WooCommerce',
        ];
    }

    /**
     * Check if a channel identifier is valid.
     *
     * @param string $channel Channel to check.
     *
     * @return bool
     */
    public static function isValid($channel)
    {
        return in_array($channel, self::getAll(), true);
    }
}
