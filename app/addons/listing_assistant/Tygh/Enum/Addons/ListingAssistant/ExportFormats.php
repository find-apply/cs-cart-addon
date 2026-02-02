<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - ExportFormats Enum                                *
 *  Constants for supported export formats.                               *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Enum\Addons\ListingAssistant;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class ExportFormats
{
    const CLIPBOARD   = 'clipboard';
    const ZIP         = 'zip';
    const CSV_SHOPIFY = 'csv_shopify';
    const CSV_ETSY    = 'csv_etsy';
    const CSV_WOO     = 'csv_woo';

    /**
     * Get all supported export format identifiers.
     *
     * @return array
     */
    public static function getAll()
    {
        return [
            self::CLIPBOARD,
            self::ZIP,
            self::CSV_SHOPIFY,
            self::CSV_ETSY,
            self::CSV_WOO,
        ];
    }

    /**
     * Get export format display names.
     *
     * @return array Keyed by format constant.
     */
    public static function getNames()
    {
        return [
            self::CLIPBOARD   => 'Copy to Clipboard',
            self::ZIP         => 'ZIP Bundle',
            self::CSV_SHOPIFY => 'Shopify CSV',
            self::CSV_ETSY    => 'Etsy CSV',
            self::CSV_WOO     => 'WooCommerce CSV',
        ];
    }

    /**
     * Check if a format identifier is valid.
     *
     * @param string $format Format to check.
     *
     * @return bool
     */
    public static function isValid($format)
    {
        return in_array($format, self::getAll(), true);
    }

    /**
     * Get the file extension for a given export format.
     *
     * @param string $format Export format.
     *
     * @return string
     */
    public static function getExtension($format)
    {
        $extensions = [
            self::CLIPBOARD   => 'txt',
            self::ZIP         => 'zip',
            self::CSV_SHOPIFY => 'csv',
            self::CSV_ETSY    => 'csv',
            self::CSV_WOO     => 'csv',
        ];

        return isset($extensions[$format]) ? $extensions[$format] : 'txt';
    }
}
