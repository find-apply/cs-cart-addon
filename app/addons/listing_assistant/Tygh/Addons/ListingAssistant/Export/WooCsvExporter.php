<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - WooCsvExporter                                    *
 *  Exports listing drafts in WooCommerce product import CSV format.      *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Export;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class WooCsvExporter
{
    /**
     * WooCommerce product import CSV headers.
     *
     * @var array
     */
    protected $headers = [
        'ID',
        'Type',
        'SKU',
        'Name',
        'Published',
        'Is featured?',
        'Visibility in catalog',
        'Short description',
        'Description',
        'Sale price',
        'Regular price',
        'Categories',
        'Tags',
        'Images',
        'Weight (kg)',
        'Length (cm)',
        'Width (cm)',
        'Height (cm)',
        'Attribute 1 name',
        'Attribute 1 value(s)',
        'Attribute 1 visible',
        'Attribute 1 global',
        'Attribute 2 name',
        'Attribute 2 value(s)',
        'Attribute 2 visible',
        'Attribute 2 global',
        'Meta: _seo_title',
        'Meta: _seo_description',
    ];

    /**
     * Export drafts to WooCommerce product import CSV format.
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
            $rows = $this->buildRows($draft);
            foreach ($rows as $row) {
                fputcsv($output, $row);
            }
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    /**
     * Build CSV rows for a single draft.
     *
     * @param array $draft Draft data.
     *
     * @return array Array of row arrays.
     */
    protected function buildRows(array $draft)
    {
        $rows = [];
        $has_variants = !empty($draft['options_variants']['variants']);
        $product_type = $has_variants ? 'variable' : 'simple';

        // Main product row
        $row = $this->createEmptyRow();
        $row[0]  = '';                                                    // ID (empty for new)
        $row[1]  = $product_type;                                         // Type
        $row[2]  = '';                                                    // SKU
        $row[3]  = !empty($draft['selected_title'])
            ? mb_substr($draft['selected_title'], 0, 200) : '';           // Name
        $row[4]  = 1;                                                     // Published
        $row[5]  = 0;                                                     // Is featured
        $row[6]  = 'visible';                                             // Visibility
        $row[7]  = $this->buildShortDescription($draft);                  // Short description
        $row[8]  = $draft['description'] ?? '';                           // Description (HTML)
        $row[9]  = '';                                                    // Sale price
        $row[10] = '';                                                    // Regular price
        $row[11] = '';                                                    // Categories
        $row[12] = $this->formatTags($draft);                            // Tags
        $row[13] = $this->formatImages($draft);                          // Images

        // Dimensions (weight, length, width, height)
        $row[14] = '';
        $row[15] = '';
        $row[16] = '';
        $row[17] = '';

        // Attributes from options
        $attributes = $this->extractAttributes($draft);
        if (!empty($attributes[0])) {
            $row[18] = $attributes[0]['name'];
            $row[19] = $attributes[0]['values'];
            $row[20] = 1;
            $row[21] = 1;
        }
        if (!empty($attributes[1])) {
            $row[22] = $attributes[1]['name'];
            $row[23] = $attributes[1]['values'];
            $row[24] = 1;
            $row[25] = 1;
        }

        // SEO meta
        $row[26] = !empty($draft['selected_title'])
            ? mb_substr($draft['selected_title'], 0, 70) : '';
        $row[27] = !empty($draft['description'])
            ? mb_substr(strip_tags($draft['description']), 0, 320) : '';

        $rows[] = $row;

        // Variant rows for variable products
        if ($has_variants && !empty($draft['options_variants']['variants'])) {
            foreach ($draft['options_variants']['variants'] as $variant) {
                $var_row = $this->createEmptyRow();
                $var_row[0]  = '';
                $var_row[1]  = 'variation';
                $var_row[2]  = !empty($variant['sku_suffix']) ? $variant['sku_suffix'] : '';
                $var_row[3]  = '';
                $var_row[4]  = 1;
                $var_row[6]  = 'visible';

                // Map variant attributes
                if (isset($variant['combination']) && is_array($variant['combination'])) {
                    $attr_index = 0;
                    foreach ($variant['combination'] as $attr_name => $attr_value) {
                        if ($attr_index >= 2) break;
                        $name_col = 18 + ($attr_index * 4);
                        $value_col = 19 + ($attr_index * 4);
                        $var_row[$name_col] = $attr_name;
                        $var_row[$value_col] = $attr_value;
                        $attr_index++;
                    }
                }

                $rows[] = $var_row;
            }
        }

        return $rows;
    }

    /**
     * Create an empty row.
     *
     * @return array
     */
    protected function createEmptyRow()
    {
        return array_fill(0, count($this->headers), '');
    }

    /**
     * Build a short description from bullet points or description.
     *
     * @param array $draft Draft data.
     *
     * @return string
     */
    protected function buildShortDescription(array $draft)
    {
        if (!empty($draft['bullet_points']) && is_array($draft['bullet_points'])) {
            $html = '<ul>';
            foreach (array_slice($draft['bullet_points'], 0, 5) as $point) {
                $html .= '<li>' . htmlspecialchars($point) . '</li>';
            }
            $html .= '</ul>';
            return $html;
        }

        if (!empty($draft['description'])) {
            $plain = strip_tags($draft['description']);
            return mb_substr($plain, 0, 400);
        }

        return '';
    }

    /**
     * Format tags as comma-separated string for WooCommerce.
     *
     * @param array $draft Draft data.
     *
     * @return string
     */
    protected function formatTags(array $draft)
    {
        if (!empty($draft['tags']) && is_array($draft['tags'])) {
            return implode(', ', $draft['tags']);
        }

        return '';
    }

    /**
     * Format images as comma-separated URLs.
     *
     * WooCommerce expects image URLs separated by commas.
     *
     * @param array $draft Draft data.
     *
     * @return string
     */
    protected function formatImages(array $draft)
    {
        $urls = [];

        if (!empty($draft['image_assets']) && is_array($draft['image_assets'])) {
            foreach ($draft['image_assets'] as $img) {
                $url = is_array($img) ? (isset($img['url']) ? $img['url'] : '') : $img;
                if (!empty($url)) {
                    $urls[] = $url;
                }
            }
        }

        return implode(', ', $urls);
    }

    /**
     * Extract product attributes from options for WooCommerce format.
     *
     * @param array $draft Draft data.
     *
     * @return array
     */
    protected function extractAttributes(array $draft)
    {
        $attributes = [];

        if (!empty($draft['options_variants']['options']) && is_array($draft['options_variants']['options'])) {
            foreach (array_slice($draft['options_variants']['options'], 0, 2) as $option) {
                $attributes[] = [
                    'name'   => $option['name'] ?? '',
                    'values' => implode(', ', $option['values'] ?? []),
                ];
            }
        }

        return $attributes;
    }
}
