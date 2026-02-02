<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - ShopifyCsvExporter                                *
 *  Exports listing drafts in Shopify product import CSV format.          *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Export;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class ShopifyCsvExporter
{
    /**
     * Shopify CSV column headers.
     *
     * @var array
     */
    protected $headers = [
        'Handle',
        'Title',
        'Body (HTML)',
        'Vendor',
        'Type',
        'Tags',
        'Published',
        'Option1 Name',
        'Option1 Value',
        'Option2 Name',
        'Option2 Value',
        'Option3 Name',
        'Option3 Value',
        'Variant SKU',
        'Variant Grams',
        'Variant Inventory Qty',
        'Variant Price',
        'Variant Compare At Price',
        'Image Src',
        'Image Position',
        'Image Alt Text',
        'SEO Title',
        'SEO Description',
    ];

    /**
     * Export drafts to Shopify product import CSV content.
     *
     * @param array $drafts Array of draft data arrays.
     *
     * @return string CSV content.
     */
    public function export(array $drafts)
    {
        $output = fopen('php://temp', 'r+');

        // Write BOM for UTF-8 Excel compatibility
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
     * If the draft has variants, the first row includes all product data
     * and subsequent rows include only variant-specific data.
     *
     * @param array $draft Draft data.
     *
     * @return array Array of row arrays.
     */
    protected function buildRows(array $draft)
    {
        $rows = [];
        $handle = $this->generateHandle($draft);
        $tags = $this->formatTags($draft);
        $vendor = $this->getVendorName($draft);
        $seo_title = !empty($draft['selected_title']) ? mb_substr($draft['selected_title'], 0, 70) : '';
        $seo_desc = !empty($draft['description']) ? mb_substr(strip_tags($draft['description']), 0, 320) : '';

        // Extract variants
        $variants = $this->extractVariants($draft);
        $images = $this->extractImages($draft);

        if (empty($variants)) {
            // Single-variant product
            $row = $this->createEmptyRow();
            $row[0]  = $handle;                                    // Handle
            $row[1]  = $draft['selected_title'] ?? '';             // Title
            $row[2]  = $draft['description'] ?? '';                // Body (HTML)
            $row[3]  = $vendor;                                    // Vendor
            $row[4]  = '';                                         // Type
            $row[5]  = $tags;                                      // Tags
            $row[6]  = 'TRUE';                                     // Published
            $row[7]  = 'Title';                                    // Option1 Name
            $row[8]  = 'Default Title';                            // Option1 Value
            $row[13] = '';                                         // Variant SKU
            $row[16] = '';                                         // Variant Price
            $row[21] = $seo_title;                                 // SEO Title
            $row[22] = $seo_desc;                                  // SEO Description

            // First image
            if (!empty($images[0])) {
                $row[18] = $images[0];                             // Image Src
                $row[19] = 1;                                      // Image Position
                $row[20] = $draft['selected_title'] ?? '';         // Image Alt Text
            }

            $rows[] = $row;

            // Additional images
            for ($i = 1; $i < count($images); $i++) {
                $img_row = $this->createEmptyRow();
                $img_row[0]  = $handle;
                $img_row[18] = $images[$i];
                $img_row[19] = $i + 1;
                $img_row[20] = $draft['selected_title'] ?? '';
                $rows[] = $img_row;
            }
        } else {
            // Multi-variant product
            $first = true;
            foreach ($variants as $variant) {
                $row = $this->createEmptyRow();
                $row[0] = $handle;

                if ($first) {
                    $row[1]  = $draft['selected_title'] ?? '';
                    $row[2]  = $draft['description'] ?? '';
                    $row[3]  = $vendor;
                    $row[5]  = $tags;
                    $row[6]  = 'TRUE';
                    $row[21] = $seo_title;
                    $row[22] = $seo_desc;

                    if (!empty($images[0])) {
                        $row[18] = $images[0];
                        $row[19] = 1;
                        $row[20] = $draft['selected_title'] ?? '';
                    }
                }

                // Map up to 3 options
                $option_index = 0;
                if (isset($variant['combination']) && is_array($variant['combination'])) {
                    foreach ($variant['combination'] as $opt_name => $opt_value) {
                        if ($option_index >= 3) break;
                        $name_col = 7 + ($option_index * 2);
                        $value_col = 8 + ($option_index * 2);
                        $row[$name_col] = $opt_name;
                        $row[$value_col] = $opt_value;
                        $option_index++;
                    }
                }

                if (!empty($variant['sku_suffix'])) {
                    $row[13] = $variant['sku_suffix'];
                }

                $rows[] = $row;
                $first = false;
            }

            // Additional images as separate rows
            for ($i = 1; $i < count($images); $i++) {
                $img_row = $this->createEmptyRow();
                $img_row[0]  = $handle;
                $img_row[18] = $images[$i];
                $img_row[19] = $i + 1;
                $img_row[20] = $draft['selected_title'] ?? '';
                $rows[] = $img_row;
            }
        }

        return $rows;
    }

    /**
     * Create an empty row with the correct number of columns.
     *
     * @return array
     */
    protected function createEmptyRow()
    {
        return array_fill(0, count($this->headers), '');
    }

    /**
     * Generate a URL-friendly handle from the draft title.
     *
     * @param array $draft Draft data.
     *
     * @return string
     */
    protected function generateHandle(array $draft)
    {
        $title = !empty($draft['selected_title']) ? $draft['selected_title'] : 'product-' . $draft['listing_draft_id'];
        $handle = strtolower(trim($title));
        $handle = preg_replace('/[^a-z0-9]+/', '-', $handle);
        $handle = trim($handle, '-');

        return mb_substr($handle, 0, 150);
    }

    /**
     * Format tags as comma-separated string.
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
     * Get vendor name from draft.
     *
     * @param array $draft Draft data.
     *
     * @return string
     */
    protected function getVendorName(array $draft)
    {
        if (!empty($draft['merchant_id'])) {
            $company = db_get_field("SELECT company FROM ?:companies WHERE company_id = ?i", $draft['merchant_id']);
            return $company ?: '';
        }

        return '';
    }

    /**
     * Extract variant data from draft.
     *
     * @param array $draft Draft data.
     *
     * @return array
     */
    protected function extractVariants(array $draft)
    {
        if (!empty($draft['options_variants']['variants']) && is_array($draft['options_variants']['variants'])) {
            return $draft['options_variants']['variants'];
        }

        return [];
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

        return $images;
    }
}
