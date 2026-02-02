<?php
/*****************************************************************************
 *                                                                           *
 *  SkuMapper — Maps external marketplace SKUs to internal CS-Cart           *
 *  product_ids using vc_product_ext and product codes.                      *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\MarketplaceGateway\Webhook;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class SkuMapper
{
    /**
     * Map an external SKU from a marketplace platform to an internal CS-Cart product.
     *
     * The lookup order is:
     *   1. Exact match on ?:products.product_code filtered by company_id
     *   2. Match via ?:vc_product_ext joined on product_code
     *   3. Partial / fallback match on product_code (prefix matching)
     *
     * @param string $platform     Platform identifier
     * @param string $external_sku The SKU from the external marketplace
     * @param int    $company_id   The vendor company ID
     * @return array ['product_id' => int, 'amount' => int, 'found' => bool]
     */
    public function mapExternalSku($platform, $external_sku, $company_id)
    {
        $result = [
            'product_id' => 0,
            'amount'     => 1,
            'found'      => false,
        ];

        if (empty($external_sku)) {
            return $result;
        }

        // Strategy 1: Direct match on product_code within the vendor's products
        $product_id = (int) db_get_field(
            'SELECT product_id FROM ?:products '
            . 'WHERE product_code = ?s AND company_id = ?i AND status = ?s',
            $external_sku,
            $company_id,
            'A'
        );

        if ($product_id > 0) {
            $result['product_id'] = $product_id;
            $result['found'] = true;
            return $result;
        }

        // Strategy 2: Match via vc_product_ext table (extended product mapping)
        $product_id = (int) db_get_field(
            'SELECT p.product_id FROM ?:products AS p '
            . 'INNER JOIN ?:vc_product_ext AS vpe ON vpe.product_id = p.product_id '
            . 'WHERE p.product_code = ?s AND p.company_id = ?i',
            $external_sku,
            $company_id
        );

        if ($product_id > 0) {
            $result['product_id'] = $product_id;
            $result['found'] = true;
            return $result;
        }

        // Strategy 3: Platform-specific prefix matching
        // Some platforms may prepend a prefix to SKUs (e.g., "SHOP_12345")
        $clean_sku = $this->stripPlatformPrefix($platform, $external_sku);
        if ($clean_sku !== $external_sku) {
            $product_id = (int) db_get_field(
                'SELECT product_id FROM ?:products '
                . 'WHERE product_code = ?s AND company_id = ?i AND status = ?s',
                $clean_sku,
                $company_id,
                'A'
            );

            if ($product_id > 0) {
                $result['product_id'] = $product_id;
                $result['found'] = true;
                return $result;
            }
        }

        return $result;
    }

    /**
     * Strip platform-specific prefixes from SKU strings.
     *
     * @param string $platform
     * @param string $sku
     * @return string
     */
    protected function stripPlatformPrefix($platform, $sku)
    {
        $prefixes = [
            'shopify'     => ['SHOP_', 'SHOPIFY_'],
            'tiktok'      => ['TT_', 'TIKTOK_'],
            'etsy'        => ['ETSY_'],
            'woocommerce' => ['WOO_', 'WC_'],
        ];

        if (!isset($prefixes[$platform])) {
            return $sku;
        }

        foreach ($prefixes[$platform] as $prefix) {
            if (stripos($sku, $prefix) === 0) {
                return substr($sku, strlen($prefix));
            }
        }

        return $sku;
    }
}
