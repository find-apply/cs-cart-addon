<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: OrderSplitter                                          *
 *  Splits a multi-factory order into separate fulfillment orders.           *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\OrderPipeline;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class OrderSplitter
{
    /**
     * Analyse the order's products, resolve each V-SKU to its factory
     * (P-SKU) via vc_product_ext, then group items by factory and create
     * one fulfillment order per factory.
     *
     * @param int $order_id
     *
     * @return array  List of created fulfillment_ids.
     */
    public function split($order_id)
    {
        $order_info = fn_get_order_info((int) $order_id);
        if (empty($order_info) || empty($order_info['products'])) {
            return [];
        }

        // Group products by factory_company_id
        $factory_groups = $this->groupByFactory($order_info['products']);

        if (empty($factory_groups)) {
            return [];
        }

        $fulfillment_service = ServiceProvider::getFulfillmentService();
        $fulfillment_ids     = [];

        foreach ($factory_groups as $factory_company_id => $items) {
            $fulfillment_id = $fulfillment_service->createFulfillment(
                $order_id,
                (int) $factory_company_id,
                $items
            );

            if ($fulfillment_id) {
                $fulfillment_ids[] = $fulfillment_id;
            }
        }

        return $fulfillment_ids;
    }

    /*----------------------------------------------------------------------
     | Private helpers
     |----------------------------------------------------------------------*/

    /**
     * Group order products by their factory company ID.
     *
     * Uses the vc_product_ext table to resolve which factory fulfils each
     * virtual-catalogue product (V-SKU -> P-SKU -> factory).
     *
     * @param array $products  CS-Cart order products array.
     *
     * @return array  [ factory_company_id => [ product_data, ... ], ... ]
     */
    protected function groupByFactory(array $products)
    {
        $groups = [];

        foreach ($products as $item) {
            $product_id = (int) $item['product_id'];
            $amount     = (int) $item['amount'];

            // Try to resolve factory via vc_product_ext (platform_core)
            $ext = db_get_row(
                'SELECT factory_company_id, factory_product_id '
                . 'FROM ?:vc_product_ext WHERE seller_product_id = ?i',
                $product_id
            );

            $factory_company_id = 0;
            $factory_product_id = 0;

            if (!empty($ext)) {
                $factory_company_id = (int) $ext['factory_company_id'];
                $factory_product_id = (int) $ext['factory_product_id'];
            } else {
                // Fallback: use the product's own company_id as factory
                $factory_company_id = (int) db_get_field(
                    'SELECT company_id FROM ?:products WHERE product_id = ?i',
                    $product_id
                );
            }

            $groups[$factory_company_id][] = [
                'product_id'         => $product_id,
                'amount'             => $amount,
                'factory_product_id' => $factory_product_id,
            ];
        }

        return $groups;
    }
}
