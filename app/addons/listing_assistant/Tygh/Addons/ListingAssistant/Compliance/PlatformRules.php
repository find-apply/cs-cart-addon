<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - PlatformRules                                     *
 *  Static compliance rules per sales platform.                           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Compliance;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class PlatformRules
{
    /**
     * Get rules for a specific platform channel.
     *
     * @param string $channel Platform channel identifier.
     *
     * @return array
     */
    public function getRules($channel)
    {
        $rules = $this->getAllRules();

        return isset($rules[$channel]) ? $rules[$channel] : $this->getDefaultRules();
    }

    /**
     * Get all platform rules.
     *
     * @return array
     */
    public function getAllRules()
    {
        return [
            'shopify' => [
                'title_max_length'       => 255,
                'title_required'         => true,
                'description_required'   => true,
                'description_min_length' => 10,
                'min_images'             => 1,
                'max_images'             => 250,
                'max_tags'               => 50,
                'max_variants'           => 100,
                'prohibited_words'       => $this->getShopifyProhibitedWords(),
                'source'                 => 'shopify_product_guidelines',
            ],
            'etsy' => [
                'title_max_length'       => 140,
                'title_required'         => true,
                'description_required'   => true,
                'description_min_length' => 10,
                'min_images'             => 1,
                'max_images'             => 10,
                'max_tags'               => 13,
                'tag_max_length'         => 20,
                'max_variants'           => 70,
                'prohibited_words'       => $this->getEtsyProhibitedWords(),
                'source'                 => 'etsy_seller_policy',
            ],
            'woocommerce' => [
                'title_max_length'       => 200,
                'title_required'         => true,
                'description_required'   => false,
                'description_min_length' => 0,
                'min_images'             => 0,
                'max_images'             => 100,
                'max_tags'               => 50,
                'prohibited_words'       => $this->getWooCommerceProhibitedWords(),
                'source'                 => 'woocommerce_product_guidelines',
            ],
        ];
    }

    /**
     * Get default rules for unknown platforms.
     *
     * @return array
     */
    public function getDefaultRules()
    {
        return [
            'title_max_length'       => 255,
            'title_required'         => true,
            'description_required'   => true,
            'description_min_length' => 10,
            'min_images'             => 1,
            'max_images'             => 50,
            'max_tags'               => 30,
            'prohibited_words'       => $this->getCommonProhibitedWords(),
            'source'                 => 'general_marketplace_guidelines',
        ];
    }

    /**
     * Shopify prohibited words and phrases.
     *
     * @return array
     */
    protected function getShopifyProhibitedWords()
    {
        return array_merge($this->getCommonProhibitedWords(), [
            'buy now',
            'limited time only',
            'act now',
            'free shipping guaranteed',
            'best price anywhere',
            'lowest price',
        ]);
    }

    /**
     * Etsy prohibited words and phrases.
     *
     * @return array
     */
    protected function getEtsyProhibitedWords()
    {
        return array_merge($this->getCommonProhibitedWords(), [
            'wholesale',
            'bulk order',
            'mass produced',
            'factory made',
            'dropship',
            'retail arbitrage',
            'resale',
            'brand name knockoff',
            'replica',
            'counterfeit',
            'fake',
            'inspired by',
        ]);
    }

    /**
     * WooCommerce prohibited words and phrases.
     *
     * @return array
     */
    protected function getWooCommerceProhibitedWords()
    {
        return $this->getCommonProhibitedWords();
    }

    /**
     * Common prohibited words across all platforms.
     *
     * @return array
     */
    protected function getCommonProhibitedWords()
    {
        return [
            'guaranteed cure',
            'miracle',
            'fda approved',
            'clinically proven',
            'pharmaceutical grade',
            'prescription strength',
            '#1 best',
            'number one',
            'counterfeit',
            'knockoff',
            'replica',
            'pirated',
            'unauthorized',
            'stolen',
        ];
    }
}
