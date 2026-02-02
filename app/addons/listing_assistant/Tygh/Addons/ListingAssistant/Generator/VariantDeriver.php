<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - VariantDeriver                                    *
 *  Derives variant matrix from product options/features.                 *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Generator;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class VariantDeriver
{
    /**
     * Derive the variant matrix from product options and features.
     *
     * Returns a structured array representing all variant combinations
     * with their attributes and identifiers.
     *
     * @param array $product_data Product data including options.
     *
     * @return array Variant matrix: [
     *   'options' => [['name' => string, 'values' => array], ...],
     *   'variants' => [['combination' => array, 'sku_suffix' => string], ...],
     *   'total_combinations' => int
     * ]
     */
    public function derive(array $product_data)
    {
        $options = $this->extractOptions($product_data);

        if (empty($options)) {
            return [
                'options'            => [],
                'variants'           => [],
                'total_combinations' => 0,
            ];
        }

        $combinations = $this->buildCombinations($options);

        $variants = [];
        foreach ($combinations as $combo) {
            $sku_parts = [];
            foreach ($combo as $opt_name => $opt_value) {
                $sku_parts[] = $this->generateSkuPart($opt_value);
            }

            $variants[] = [
                'combination' => $combo,
                'sku_suffix'  => implode('-', $sku_parts),
            ];
        }

        return [
            'options'            => $options,
            'variants'           => $variants,
            'total_combinations' => count($variants),
        ];
    }

    /**
     * Extract options and their values from product data.
     *
     * @param array $product_data Product data.
     *
     * @return array Array of ['name' => string, 'values' => array].
     */
    protected function extractOptions(array $product_data)
    {
        $options = [];

        if (empty($product_data['options'])) {
            return $options;
        }

        foreach ($product_data['options'] as $option) {
            $option_name = !empty($option['option_name']) ? $option['option_name'] : '';
            if (empty($option_name)) {
                continue;
            }

            $option_id = !empty($option['option_id']) ? (int) $option['option_id'] : 0;

            // Fetch variants for this option
            $variants = db_get_array(
                "SELECT pov.variant_id, povd.variant_name FROM ?:product_option_variants AS pov LEFT JOIN ?:product_option_variants_descriptions AS povd ON pov.variant_id = povd.variant_id AND povd.lang_code = ?s WHERE pov.option_id = ?i ORDER BY pov.position",
                CART_LANGUAGE,
                $option_id
            );

            $values = [];
            foreach ($variants as $variant) {
                if (!empty($variant['variant_name'])) {
                    $values[] = $variant['variant_name'];
                }
            }

            if (!empty($values)) {
                $options[] = [
                    'name'   => $option_name,
                    'values' => $values,
                ];
            }
        }

        return $options;
    }

    /**
     * Build all combinations from the options matrix.
     *
     * @param array $options Array of option arrays with 'name' and 'values'.
     *
     * @return array Array of combination arrays.
     */
    protected function buildCombinations(array $options)
    {
        $result = [[]];

        foreach ($options as $option) {
            $new_result = [];
            foreach ($result as $existing) {
                foreach ($option['values'] as $value) {
                    $combo = $existing;
                    $combo[$option['name']] = $value;
                    $new_result[] = $combo;
                }
            }
            $result = $new_result;
        }

        // Remove the initial empty array if no combinations generated
        return array_filter($result, function ($item) {
            return !empty($item);
        });
    }

    /**
     * Generate a short SKU-friendly part from a variant value.
     *
     * @param string $value Variant value (e.g. "Red", "Extra Large").
     *
     * @return string Uppercase abbreviated SKU part.
     */
    protected function generateSkuPart($value)
    {
        $value = strtoupper(trim($value));

        // Common abbreviations
        $abbreviations = [
            'EXTRA SMALL' => 'XS',
            'SMALL'       => 'S',
            'MEDIUM'      => 'M',
            'LARGE'       => 'L',
            'EXTRA LARGE' => 'XL',
            'XX-LARGE'    => 'XXL',
            'XXX-LARGE'   => 'XXXL',
        ];

        if (isset($abbreviations[$value])) {
            return $abbreviations[$value];
        }

        // Take first 3 characters for short values
        $clean = preg_replace('/[^A-Z0-9]/', '', $value);
        return substr($clean, 0, 3);
    }
}
