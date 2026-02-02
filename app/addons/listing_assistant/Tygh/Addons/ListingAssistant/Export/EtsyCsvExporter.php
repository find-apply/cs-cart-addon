<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - EtsyCsvExporter                                   *
 *  Exports listing drafts in Etsy bulk upload CSV format.                *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Export;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class EtsyCsvExporter
{
    /**
     * Etsy CSV column headers (based on Etsy bulk listing format).
     *
     * @var array
     */
    protected $headers = [
        'title',
        'description',
        'price',
        'currency_code',
        'quantity',
        'tags',
        'materials',
        'image_url_1',
        'image_url_2',
        'image_url_3',
        'image_url_4',
        'image_url_5',
        'image_url_6',
        'image_url_7',
        'image_url_8',
        'image_url_9',
        'image_url_10',
        'variation_1_type',
        'variation_1_name',
        'variation_1_values',
        'variation_2_type',
        'variation_2_name',
        'variation_2_values',
        'sku',
        'section',
        'who_made',
        'is_supply',
        'when_made',
        'taxonomy_id',
    ];

    /**
     * Export drafts to Etsy bulk upload CSV format.
     *
     * @param array $drafts Array of draft data arrays.
     *
     * @return string CSV content.
     */
    public function export(array $drafts)
    {
        $output = fopen('php://temp', 'r+');

        // Write BOM for UTF-8
        fwrite($output, "\xEF\xBB\xBF");

        // Header row
        fputcsv($output, $this->headers);

        foreach ($drafts as $draft) {
            $row = $this->buildRow($draft);
            fputcsv($output, $row);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    /**
     * Build a CSV row for a single draft.
     *
     * @param array $draft Draft data.
     *
     * @return array Row array matching the header columns.
     */
    protected function buildRow(array $draft)
    {
        $row = array_fill(0, count($this->headers), '');

        // Title (max 140 chars for Etsy)
        $row[0] = !empty($draft['selected_title'])
            ? mb_substr($draft['selected_title'], 0, 140)
            : '';

        // Description (plain text for Etsy)
        $row[1] = !empty($draft['description'])
            ? $this->stripToPlainText($draft['description'])
            : '';

        // Price (placeholder)
        $row[2] = '';

        // Currency
        $row[3] = 'USD';

        // Quantity
        $row[4] = '999';

        // Tags (comma-separated, max 13 for Etsy)
        if (!empty($draft['tags']) && is_array($draft['tags'])) {
            $etsy_tags = array_slice($draft['tags'], 0, 13);
            // Each tag max 20 chars
            $etsy_tags = array_map(function ($tag) {
                return mb_substr($tag, 0, 20);
            }, $etsy_tags);
            $row[5] = implode(',', $etsy_tags);
        }

        // Materials
        $row[6] = '';

        // Images (up to 10 image slots)
        $images = $this->extractImages($draft);
        for ($i = 0; $i < 10; $i++) {
            $row[7 + $i] = isset($images[$i]) ? $images[$i] : '';
        }

        // Variations
        $variations = $this->extractVariations($draft);
        if (!empty($variations[0])) {
            $row[17] = $variations[0]['type'] ?? '';
            $row[18] = $variations[0]['name'] ?? '';
            $row[19] = $variations[0]['values'] ?? '';
        }
        if (!empty($variations[1])) {
            $row[20] = $variations[1]['type'] ?? '';
            $row[21] = $variations[1]['name'] ?? '';
            $row[22] = $variations[1]['values'] ?? '';
        }

        // SKU
        $row[23] = '';

        // Section
        $row[24] = '';

        // Etsy-specific fields
        $row[25] = 'i_did';       // who_made
        $row[26] = 'false';       // is_supply
        $row[27] = 'made_to_order'; // when_made
        $row[28] = '';            // taxonomy_id

        return $row;
    }

    /**
     * Strip HTML to plain text while preserving readability.
     *
     * @param string $html HTML content.
     *
     * @return string Plain text.
     */
    protected function stripToPlainText($html)
    {
        $text = preg_replace('/<br\s*\/?>/i', "\n", $html);
        $text = preg_replace('/<\/(p|div|h[1-6]|li)>/i', "\n", $text);
        $text = preg_replace('/<li[^>]*>/i', "- ", $text);
        $text = strip_tags($text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');

        return trim($text);
    }

    /**
     * Extract image URLs from draft.
     *
     * @param array $draft Draft data.
     *
     * @return array
     */
    protected function extractImages(array $draft)
    {
        $images = [];

        if (!empty($draft['image_assets']) && is_array($draft['image_assets'])) {
            foreach ($draft['image_assets'] as $img) {
                $url = is_array($img) ? (isset($img['url']) ? $img['url'] : '') : $img;
                if (!empty($url)) {
                    $images[] = $url;
                }
            }
        }

        return array_slice($images, 0, 10);
    }

    /**
     * Extract variation data formatted for Etsy CSV.
     *
     * @param array $draft Draft data.
     *
     * @return array Array of variation arrays.
     */
    protected function extractVariations(array $draft)
    {
        $variations = [];

        if (!empty($draft['options_variants']['options']) && is_array($draft['options_variants']['options'])) {
            foreach (array_slice($draft['options_variants']['options'], 0, 2) as $option) {
                $variations[] = [
                    'type' => $this->mapToEtsyVariationType($option['name']),
                    'name' => $option['name'],
                    'values' => implode(',', $option['values'] ?? []),
                ];
            }
        }

        return $variations;
    }

    /**
     * Map option name to Etsy variation type.
     *
     * @param string $option_name Option name.
     *
     * @return string Etsy variation type.
     */
    protected function mapToEtsyVariationType($option_name)
    {
        $name_lower = strtolower($option_name);

        $type_map = [
            'color'    => 'Color',
            'colour'   => 'Color',
            'size'     => 'Size',
            'material' => 'Material',
            'style'    => 'Style',
            'finish'   => 'Finish',
            'pattern'  => 'Pattern',
            'length'   => 'Length',
            'width'    => 'Width',
            'height'   => 'Height',
            'weight'   => 'Weight',
            'scent'    => 'Scent',
            'flavor'   => 'Flavor',
        ];

        foreach ($type_map as $key => $type) {
            if (strpos($name_lower, $key) !== false) {
                return $type;
            }
        }

        return 'Custom';
    }
}
