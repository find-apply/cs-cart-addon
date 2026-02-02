<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - DescriptionGenerator                              *
 *  Generates structured product descriptions using AI.                   *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Generator;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\ListingAssistant\Ai\LlmClient;
use Tygh\Addons\ListingAssistant\Ai\PromptBuilder;
use Tygh\Addons\ListingAssistant\Ai\ResponseParser;

class DescriptionGenerator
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
     * Generate a structured description for a product listing.
     *
     * Generates descriptions with sections: features, materials, care, dimensions, shipping.
     * Supports 3 formats: bullet, long_form, mobile_first.
     *
     * @param array  $product_data Product data array.
     * @param string $channel      Target sales channel.
     * @param string $locale       Target locale code.
     * @param string $format       Output format: bullet, long_form, mobile_first.
     *
     * @return string Generated description (HTML or plain text depending on format).
     */
    public function generate(array $product_data, $channel, $locale, $format = 'bullet')
    {
        $api_key = fn_listing_assistant_get_setting('llm_api_key');

        if (empty($api_key)) {
            return $this->generateFallbackDescription($product_data, $channel, $format);
        }

        $prompt = $this->prompt_builder->buildDescriptionPrompt($product_data, $channel, $format);

        try {
            $response = $this->llm_client->complete($prompt, [
                'max_tokens'  => 1500,
                'temperature' => 0.7,
            ]);

            $description = $this->response_parser->parseDescription($response);

            if (!empty($description)) {
                return $description;
            }
        } catch (\Exception $e) {
            fn_log_event('general', 'runtime', [
                'message' => 'Listing Assistant: Description generation failed - ' . $e->getMessage(),
            ]);
        }

        return $this->generateFallbackDescription($product_data, $channel, $format);
    }

    /**
     * Generate a template-based fallback description.
     *
     * @param array  $product_data Product data.
     * @param string $channel      Target channel.
     * @param string $format       Output format.
     *
     * @return string
     */
    protected function generateFallbackDescription(array $product_data, $channel, $format)
    {
        $name = !empty($product_data['product']) ? $product_data['product'] : 'Product';
        $full_desc = !empty($product_data['full_description']) ? strip_tags($product_data['full_description']) : '';
        $short_desc = !empty($product_data['short_description']) ? strip_tags($product_data['short_description']) : '';
        $base_desc = $full_desc ?: $short_desc ?: "High-quality {$name} designed to meet your needs.";

        $sections = $this->buildSections($product_data, $base_desc);

        switch ($format) {
            case 'bullet':
                return $this->formatBullet($name, $sections);

            case 'long_form':
                return $this->formatLongForm($name, $sections);

            case 'mobile_first':
                return $this->formatMobileFirst($name, $sections);

            default:
                return $this->formatBullet($name, $sections);
        }
    }

    /**
     * Build description sections from product data.
     *
     * @param array  $product_data Product data.
     * @param string $base_desc    Base description text.
     *
     * @return array
     */
    protected function buildSections(array $product_data, $base_desc)
    {
        $sections = [
            'features' => [],
            'materials' => [],
            'care' => [],
            'dimensions' => [],
            'shipping' => [],
        ];

        // Features from base description
        $sentences = preg_split('/[.!?]+/', $base_desc, -1, PREG_SPLIT_NO_EMPTY);
        foreach (array_slice($sentences, 0, 5) as $sentence) {
            $trimmed = trim($sentence);
            if (!empty($trimmed)) {
                $sections['features'][] = $trimmed;
            }
        }

        if (empty($sections['features'])) {
            $sections['features'][] = 'Premium quality construction';
            $sections['features'][] = 'Designed for everyday use';
        }

        // Extract weight/dimensions if available
        if (!empty($product_data['weight'])) {
            $sections['dimensions'][] = 'Weight: ' . $product_data['weight'] . ' ' . ($product_data['weight_unit'] ?? 'lbs');
        }
        if (!empty($product_data['shipping_params'])) {
            $params = is_string($product_data['shipping_params'])
                ? unserialize($product_data['shipping_params'])
                : $product_data['shipping_params'];
            if (!empty($params['box_length']) && !empty($params['box_width']) && !empty($params['box_height'])) {
                $sections['dimensions'][] = sprintf(
                    'Dimensions: %s x %s x %s',
                    $params['box_length'],
                    $params['box_width'],
                    $params['box_height']
                );
            }
        }

        // Default care and shipping
        $sections['care'][] = 'Please refer to the product label for specific care instructions';
        $sections['shipping'][] = 'Ships within standard processing time';
        $sections['shipping'][] = 'Carefully packaged to ensure safe delivery';

        return $sections;
    }

    /**
     * Format description as bullet points (HTML).
     *
     * @param string $name     Product name.
     * @param array  $sections Description sections.
     *
     * @return string
     */
    protected function formatBullet($name, array $sections)
    {
        $html = "<h3>{$name}</h3>\n";

        if (!empty($sections['features'])) {
            $html .= "<h4>Features</h4>\n<ul>\n";
            foreach ($sections['features'] as $feature) {
                $html .= "  <li>{$feature}</li>\n";
            }
            $html .= "</ul>\n";
        }

        if (!empty($sections['materials'])) {
            $html .= "<h4>Materials</h4>\n<ul>\n";
            foreach ($sections['materials'] as $material) {
                $html .= "  <li>{$material}</li>\n";
            }
            $html .= "</ul>\n";
        }

        if (!empty($sections['dimensions'])) {
            $html .= "<h4>Dimensions</h4>\n<ul>\n";
            foreach ($sections['dimensions'] as $dim) {
                $html .= "  <li>{$dim}</li>\n";
            }
            $html .= "</ul>\n";
        }

        if (!empty($sections['care'])) {
            $html .= "<h4>Care Instructions</h4>\n<ul>\n";
            foreach ($sections['care'] as $care) {
                $html .= "  <li>{$care}</li>\n";
            }
            $html .= "</ul>\n";
        }

        if (!empty($sections['shipping'])) {
            $html .= "<h4>Shipping</h4>\n<ul>\n";
            foreach ($sections['shipping'] as $ship) {
                $html .= "  <li>{$ship}</li>\n";
            }
            $html .= "</ul>\n";
        }

        return $html;
    }

    /**
     * Format description as long-form prose (HTML).
     *
     * @param string $name     Product name.
     * @param array  $sections Description sections.
     *
     * @return string
     */
    protected function formatLongForm($name, array $sections)
    {
        $html = "<h2>{$name}</h2>\n";

        if (!empty($sections['features'])) {
            $html .= "<p>" . implode('. ', $sections['features']) . ".</p>\n";
        }

        if (!empty($sections['materials'])) {
            $html .= "<h3>Materials & Quality</h3>\n";
            $html .= "<p>" . implode('. ', $sections['materials']) . ".</p>\n";
        }

        if (!empty($sections['dimensions'])) {
            $html .= "<h3>Specifications</h3>\n";
            $html .= "<p>" . implode('. ', $sections['dimensions']) . ".</p>\n";
        }

        if (!empty($sections['care'])) {
            $html .= "<h3>Care & Maintenance</h3>\n";
            $html .= "<p>" . implode('. ', $sections['care']) . ".</p>\n";
        }

        if (!empty($sections['shipping'])) {
            $html .= "<h3>Shipping Information</h3>\n";
            $html .= "<p>" . implode('. ', $sections['shipping']) . ".</p>\n";
        }

        return $html;
    }

    /**
     * Format description optimized for mobile viewing (concise HTML).
     *
     * @param string $name     Product name.
     * @param array  $sections Description sections.
     *
     * @return string
     */
    protected function formatMobileFirst($name, array $sections)
    {
        $html = "<p><strong>{$name}</strong></p>\n";

        // Keep features very short on mobile
        if (!empty($sections['features'])) {
            $top_features = array_slice($sections['features'], 0, 3);
            $html .= "<ul>\n";
            foreach ($top_features as $feature) {
                $short = mb_substr($feature, 0, 80);
                $html .= "  <li>{$short}</li>\n";
            }
            $html .= "</ul>\n";
        }

        if (!empty($sections['dimensions'])) {
            $html .= "<p><em>" . implode(' | ', $sections['dimensions']) . "</em></p>\n";
        }

        if (!empty($sections['shipping'])) {
            $html .= "<p>" . $sections['shipping'][0] . "</p>\n";
        }

        return $html;
    }
}
