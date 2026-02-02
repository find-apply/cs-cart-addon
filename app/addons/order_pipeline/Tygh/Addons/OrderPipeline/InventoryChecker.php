<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: InventoryChecker                                       *
 *  Validates product availability for all items in an order.                *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\OrderPipeline;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class InventoryChecker
{
    /**
     * Check whether all products in the given order are available in
     * sufficient quantity.
     *
     * @param int $order_id
     *
     * @return bool  TRUE when every line item can be fulfilled.
     */
    public function check($order_id)
    {
        $order_info = fn_get_order_info((int) $order_id);
        if (empty($order_info) || empty($order_info['products'])) {
            return false;
        }

        foreach ($order_info['products'] as $item) {
            $product_id = (int) $item['product_id'];
            $required   = (int) $item['amount'];

            if ($required <= 0) {
                continue;
            }

            // Query current tracked inventory
            $tracking = db_get_field(
                'SELECT tracking FROM ?:products WHERE product_id = ?i',
                $product_id
            );

            // If inventory tracking is disabled for this product, skip
            if ($tracking === 'D') {
                continue;
            }

            $available = (int) db_get_field(
                'SELECT amount FROM ?:products WHERE product_id = ?i',
                $product_id
            );

            if ($available < $required) {
                fn_set_notification(
                    'W',
                    __('warning'),
                    __('order_pipeline.insufficient_stock', [
                        '[product]' => $product_id,
                        '[required]' => $required,
                        '[available]' => $available,
                    ])
                );
                return false;
            }
        }

        return true;
    }
}
