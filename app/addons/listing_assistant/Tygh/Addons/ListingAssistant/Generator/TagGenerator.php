<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - TagGenerator                                      *
 *  Generates platform-specific taxonomy tags for product listings.       *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Generator;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\ListingAssistant\Ai\LlmClient;
use Tygh\Addons\ListingAssistant\Ai\PromptBuilder;
use Tygh\Addons\ListingAssistant\Ai\ResponseParser;

class TagGenerator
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
     * Generate platform-specific taxonomy tags.
     *
     * @param array  $product_data Product data array.
     * @param string $channel      Target sales channel.
     *
     * @return array List of tag strings.
     */
    public function generate(array $product_data, $channel)
    {
        $api_key = fn_listing_assistant_get_setting('llm_api_key');

        if (empty($api_key)) {
            return $this->generateFallbackTags($product_data, $channel);
        }

        $prompt = $this->prompt_builder->buildTagPrompt($product_data, $channel);

        try {
            $response = $this->llm_client->complete($prompt, [
                'max_tokens'  => 300,
                'temperature' => 0.6,
            ]);

            $tags = $this->response_parser->parseTags($response);

            if (!empty($tags)) {
                return $this->enforceChannelLimits($tags, $channel);
            }
        } catch (\Exception $e) {
            fn_log_event('general', 'runtime', [
                'message' => 'Listing Assistant: Tag generation failed - ' . $e->getMessage(),
            ]);
        }

        return $this->generateFallbackTags($product_data, $channel);
    }

    /**
     * Generate template-based fallback tags.
     *
     * @param array  $product_data Product data.
     * @param string $channel      Target channel.
     *
     * @return array
     */
    protected function generateFallbackTags(array $product_data, $channel)
    {
        $tags = [];
        $name = !empty($product_data['product']) ? $product_data['product'] : '';

        // Extract words from product name
        $words = array_filter(explode(' ', strtolower($name)));
        foreach ($words as $word) {
            $word = trim($word, '.,!?-');
            if (strlen($word) > 2) {
                $tags[] = $word;
            }
        }

        // Add category-based tags
        if (!empty($product_data['category'])) {
            $cat_words = array_filter(explode(' ', strtolower($product_data['category'])));
            foreach ($cat_words as $word) {
                $word = trim($word, '.,!?-/');
                if (strlen($word) > 2 && !in_array($word, $tags)) {
                    $tags[] = $word;
                }
            }
        }

        // Add generic tags
        $generic = ['custom', 'handmade', 'gift', 'unique', 'quality', 'shop'];
        foreach ($generic as $g) {
            if (!in_array($g, $tags)) {
                $tags[] = $g;
            }
        }

        return $this->enforceChannelLimits($tags, $channel);
    }

    /**
     * Enforce platform-specific tag limits.
     *
     * @param array  $tags    Tag list.
     * @param string $channel Platform channel.
     *
     * @return array
     */
    protected function enforceChannelLimits(array $tags, $channel)
    {
        $limits = [
            'etsy'        => 13,
            'shopify'     => 50,
            'woocommerce' => 50,
        ];

        $max = isset($limits[$channel]) ? $limits[$channel] : 30;

        return array_slice(array_values(array_unique($tags)), 0, $max);
    }
}
