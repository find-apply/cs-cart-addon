<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - CategoryRecommender                               *
 *  Recommends platform-specific category paths for product listings.     *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Generator;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\ListingAssistant\Ai\LlmClient;
use Tygh\Addons\ListingAssistant\Ai\PromptBuilder;
use Tygh\Addons\ListingAssistant\Ai\ResponseParser;

class CategoryRecommender
{
    /** @var LlmClient */
    protected $llm_client;

    /** @var PromptBuilder */
    protected $prompt_builder;

    /** @var ResponseParser */
    protected $response_parser;

    /**
     * @param LlmClient      $llm_client
     * @param PromptBuilder   $prompt_builder
     * @param ResponseParser  $response_parser
     */
    public function __construct(LlmClient $llm_client, PromptBuilder $prompt_builder, ResponseParser $response_parser)
    {
        $this->llm_client = $llm_client;
        $this->prompt_builder = $prompt_builder;
        $this->response_parser = $response_parser;
    }

    /**
     * Recommend top 3 category path suggestions for a product.
     *
     * @param array  $product_data Product data array.
     * @param string $channel      Target sales channel.
     *
     * @return array Array of up to 3 category path strings.
     */
    public function recommend(array $product_data, $channel)
    {
        $api_key = fn_listing_assistant_get_setting('llm_api_key');

        if (empty($api_key)) {
            return $this->recommendFallback($product_data, $channel);
        }

        $prompt = $this->prompt_builder->buildCategoryPrompt($product_data, $channel);

        try {
            $response = $this->llm_client->complete($prompt, [
                'max_tokens'  => 300,
                'temperature' => 0.4,
            ]);

            $categories = $this->response_parser->parseCategories($response);

            if (!empty($categories)) {
                return array_slice($categories, 0, 3);
            }
        } catch (\Exception $e) {
            fn_log_event('general', 'runtime', [
                'message' => 'Listing Assistant: Category recommendation failed - ' . $e->getMessage(),
            ]);
        }

        return $this->recommendFallback($product_data, $channel);
    }

    /**
     * Provide fallback category recommendations based on product data.
     *
     * @param array  $product_data Product data.
     * @param string $channel      Target channel.
     *
     * @return array
     */
    protected function recommendFallback(array $product_data, $channel)
    {
        $name = !empty($product_data['product']) ? strtolower($product_data['product']) : '';
        $category = !empty($product_data['category']) ? $product_data['category'] : '';

        $suggestions = [];

        // Use existing CS-Cart category as primary suggestion
        if (!empty($category)) {
            $suggestions[] = $this->mapToChannelFormat($category, $channel);
        }

        // Add generic suggestions based on channel taxonomy
        switch ($channel) {
            case 'etsy':
                $suggestions[] = 'Art & Collectibles > Prints > Digital Prints';
                $suggestions[] = 'Clothing > Unisex Adult Clothing > Tops & Tees';
                $suggestions[] = 'Home & Living > Home Decor > Wall Decor';
                break;

            case 'shopify':
                $suggestions[] = 'Apparel & Accessories > Clothing';
                $suggestions[] = 'Home & Garden > Decor';
                $suggestions[] = 'Arts & Entertainment > Hobbies & Creative Arts';
                break;

            case 'woocommerce':
                $suggestions[] = 'Clothing > T-Shirts';
                $suggestions[] = 'Accessories > Bags';
                $suggestions[] = 'Home & Living > Wall Art';
                break;

            default:
                $suggestions[] = 'General > Products';
                break;
        }

        return array_slice(array_unique($suggestions), 0, 3);
    }

    /**
     * Map a CS-Cart category path to a channel-specific format.
     *
     * @param string $category CS-Cart category path.
     * @param string $channel  Target channel.
     *
     * @return string
     */
    protected function mapToChannelFormat($category, $channel)
    {
        // Simple mapping: replace CS-Cart separators with channel-appropriate ones
        $path = str_replace(['/', '::'], ' > ', $category);

        return trim($path, ' >');
    }
}
