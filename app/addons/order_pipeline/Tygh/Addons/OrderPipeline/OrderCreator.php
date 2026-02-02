<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: OrderCreator                                           *
 *  Creates a CS-Cart order from external webhook / API data.                *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\OrderPipeline;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class OrderCreator
{
    /**
     * Create a CS-Cart order from webhook payload.
     *
     * The webhook data is expected to contain the external platform's order
     * representation which is mapped to a CS-Cart cart structure and placed
     * through the standard fn_place_order() flow.
     *
     * Minimum expected webhook structure:
     * [
     *   'company_id'  => int,
     *   'customer'    => [ 'email', 'firstname', 'lastname', 'phone',
     *                      'address', 'city', 'state', 'country', 'zipcode' ],
     *   'products'    => [ [ 'product_id' => int, 'amount' => int, 'price' => float ], ... ],
     *   'payment_id'  => int,  (optional)
     *   'shipping_id' => int,  (optional)
     *   'notes'       => string, (optional)
     * ]
     *
     * @param array $data
     *
     * @return int  order_id (0 on failure)
     */
    public function createFromWebhook(array $data)
    {
        if (empty($data['products']) || empty($data['customer'])) {
            fn_set_notification('E', __('error'), 'Webhook data is missing required fields (products, customer).');
            return 0;
        }

        $cart = $this->buildCart($data);
        $auth = $this->buildAuth($data);

        // Use CS-Cart's native order placement
        list($order_id, ) = fn_place_order($cart, $auth);

        if (empty($order_id)) {
            fn_set_notification('E', __('error'), 'Failed to place order from webhook data.');
            return 0;
        }

        return (int) $order_id;
    }

    /*----------------------------------------------------------------------
     | Private helpers
     |----------------------------------------------------------------------*/

    /**
     * Map webhook data to a CS-Cart $cart array.
     *
     * @param array $data
     *
     * @return array
     */
    protected function buildCart(array $data)
    {
        $cart = fn_get_empty_cart($auth_stub);

        // Company (vendor) assignment
        if (!empty($data['company_id'])) {
            $cart['company_id'] = (int) $data['company_id'];
        }

        // Products
        foreach ($data['products'] as $idx => $product) {
            $product_id = (int) $product['product_id'];
            $amount     = max(1, (int) $product['amount']);
            $price      = isset($product['price']) ? (float) $product['price'] : 0;

            $cart_id = $product_id . '_' . $idx;
            $cart['products'][$cart_id] = [
                'product_id'    => $product_id,
                'amount'        => $amount,
                'price'         => $price,
                'stored_price'  => 'Y',
                'stored_discount' => 'Y',
            ];
        }

        // Customer / user info
        $customer = $data['customer'];
        $cart['user_data'] = [
            'email'      => isset($customer['email'])     ? $customer['email']     : '',
            'firstname'  => isset($customer['firstname']) ? $customer['firstname'] : '',
            'lastname'   => isset($customer['lastname'])  ? $customer['lastname']  : '',
            'phone'      => isset($customer['phone'])     ? $customer['phone']     : '',
            'b_address'  => isset($customer['address'])   ? $customer['address']   : '',
            'b_city'     => isset($customer['city'])      ? $customer['city']      : '',
            'b_state'    => isset($customer['state'])     ? $customer['state']     : '',
            'b_country'  => isset($customer['country'])   ? $customer['country']   : '',
            'b_zipcode'  => isset($customer['zipcode'])   ? $customer['zipcode']   : '',
            's_address'  => isset($customer['address'])   ? $customer['address']   : '',
            's_city'     => isset($customer['city'])      ? $customer['city']      : '',
            's_state'    => isset($customer['state'])     ? $customer['state']     : '',
            's_country'  => isset($customer['country'])   ? $customer['country']   : '',
            's_zipcode'  => isset($customer['zipcode'])   ? $customer['zipcode']   : '',
        ];

        // Payment
        if (!empty($data['payment_id'])) {
            $cart['payment_id'] = (int) $data['payment_id'];
        }

        // Shipping
        if (!empty($data['shipping_id'])) {
            $cart['shipping'] = [
                0 => (int) $data['shipping_id'],
            ];
        }

        // Notes
        if (!empty($data['notes'])) {
            $cart['notes'] = $data['notes'];
        }

        return $cart;
    }

    /**
     * Build a minimal auth array for order placement.
     *
     * @param array $data
     *
     * @return array
     */
    protected function buildAuth(array $data)
    {
        $auth = [
            'user_id'   => 0,
            'user_type' => 'C',
            'area'      => 'A',
        ];

        // Try to resolve existing customer by email
        if (!empty($data['customer']['email'])) {
            $user_id = db_get_field(
                'SELECT user_id FROM ?:users WHERE email = ?s LIMIT 1',
                $data['customer']['email']
            );
            if ($user_id) {
                $auth['user_id'] = (int) $user_id;
            }
        }

        return $auth;
    }
}
