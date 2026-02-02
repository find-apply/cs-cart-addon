<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - TitleGenerator                                    *
 *  Generates title variants using AI or template fallbacks.              *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Generator;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\ListingAssistant\Ai\LlmClient;
use Tygh\Addons\ListingAssistant\Ai\PromptBuilder;
use Tygh\Addons\ListingAssistant\Ai\ResponseParser;

class TitleGenerator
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
     * Generate 5 title variants for a product.
     *
     * Returns variants keyed by style:
     *   seo_optimized, conversion_focused, platform_native, short, long
     *
     * If no API key is configured, returns template-based fallbacks.
     *
     * @param array  $product_data Product data array.
     * @param string $channel      Target sales channel.
     * @param string $locale       Target locale.
     *
     * @return array Keyed array of title variants.
     */
    public function generate(array $product_data, $channel, $locale)
    {
        $api_key = fn_listing_assistant_get_setting('llm_api_key');

        if (empty($api_key)) {
            return $this->generateFallbackTitles($product_data, $channel);
        }

        $prompt = $this->prompt_builder->buildTitlePrompt($product_data, $channel);

        try {
            $response = $this->llm_client->complete($prompt, [
                'max_tokens'  => 500,
                'temperature' => 0.8,
            ]);

            $titles = $this->response_parser->parseTitles($response);

            if (!empty($titles) && count($titles) >= 5) {
                return $titles;
            }
        } catch (\Exception $e) {
            fn_log_event('general', 'runtime', [
                'message' => 'Listing Assistant: Title generation failed - ' . $e->getMessage(),
            ]);
        }

        // Fallback if AI fails or returns incomplete data
        return $this->generateFallbackTitles($product_data, $channel);
    }

    /**
     * Generate template-based fallback titles when AI is unavailable.
     *
     * @param array  $product_data Product data.
     * @param string $channel      Channel name.
     *
     * @return array
     */
    protected function generateFallbackTitles(array $product_data, $channel)
    {
        $name = !empty($product_data['product']) ? $product_data['product'] : 'Product';
        $category = !empty($product_data['category']) ? $product_data['category'] : '';
        $brand = !empty($product_data['company_name']) ? $product_data['company_name'] : '';

        $base = trim($name);
        $with_brand = $brand ? "{$brand} {$base}" : $base;
        $with_category = $category ? "{$base} - {$category}" : $base;

        return [
            'seo_optimized'     => $with_brand . ($category ? " | {$category}" : '') . ' - Shop Now',
            'conversion_focused'=> "Best " . $base . " - Premium Quality" . ($brand ? " by {$brand}" : ''),
            'platform_native'   => $this->formatForPlatform($base, $channel),
            'short'             => mb_substr($base, 0, 80),
            'long'              => $with_brand . ($category ? " - {$category}" : '') . " | High Quality | Fast Shipping",
        ];
    }

    /**
     * Format a title to match platform conventions.
     *
     * @param string $title   Base title.
     * @param string $channel Platform channel.
     *
     * @return string
     */
    protected function formatForPlatform($title, $channel)
    {
        switch ($channel) {
            case 'etsy':
                // Etsy titles often include descriptive keywords
                return mb_substr($title . " | Handmade | Custom | Gift Idea", 0, 140);

            case 'shopify':
                return mb_substr($title, 0, 255);

            case 'woocommerce':
                return mb_substr($title, 0, 200);

            default:
                return $title;
        }
    }
}
