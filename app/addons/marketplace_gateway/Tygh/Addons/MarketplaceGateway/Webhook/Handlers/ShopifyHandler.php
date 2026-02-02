<?php
/*****************************************************************************
 *                                                                           *
 *  ShopifyHandler — Parses Shopify webhook payloads into a normalized       *
 *  structure for the MarketplaceGateway processing pipeline.                *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\MarketplaceGateway\Webhook\Handlers;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\MarketplaceGateway\Webhook\PlatformHandlerInterface;

class ShopifyHandler implements PlatformHandlerInterface
{
    /**
     * {@inheritdoc}
     *
     * Shopify sends JSON payloads for webhook events such as
     * orders/create, orders/updated, orders/cancelled, etc.
     */
    public function parsePayload($raw_body)
    {
        $data = json_decode($raw_body, true);

        if (!is_array($data)) {
            return [];
        }

        return $data;
    }

    /**
     * {@inheritdoc}
     *
     * Shopify order IDs are in the top-level "id" field.
     */
    public function getOrderId(array $payload)
    {
        return !empty($payload['id']) ? (string) $payload['id'] : '';
    }

    /**
     * {@inheritdoc}
     *
     * Shopify passes the event type via the X-Shopify-Topic header,
     * but it may also be embedded in the payload for some configurations.
     * Fallback to a generic "order" event if not found.
     */
    public function getEventType(array $payload)
    {
        // The event type is typically passed via headers, but some
        // integrations may include it in a wrapper
        if (!empty($payload['__webhook_topic'])) {
            return (string) $payload['__webhook_topic'];
        }

        // Infer from payload structure
        if (!empty($payload['cancelled_at'])) {
            return 'orders/cancelled';
        }

        if (!empty($payload['fulfillment_status']) && $payload['fulfillment_status'] === 'fulfilled') {
            return 'orders/fulfilled';
        }

        return 'orders/create';
    }

    /**
     * {@inheritdoc}
     *
     * Shopify line items are in payload.line_items[].
     */
    public function extractLineItems(array $payload)
    {
        $items = [];

        if (empty($payload['line_items']) || !is_array($payload['line_items'])) {
            return $items;
        }

        foreach ($payload['line_items'] as $item) {
            $items[] = [
                'sku'      => !empty($item['sku']) ? (string) $item['sku'] : '',
                'quantity' => !empty($item['quantity']) ? (int) $item['quantity'] : 1,
                'price'    => !empty($item['price']) ? (float) $item['price'] : 0.0,
                'title'    => !empty($item['title']) ? (string) $item['title'] : '',
                'variant_id'  => !empty($item['variant_id']) ? (string) $item['variant_id'] : '',
                'product_id'  => !empty($item['product_id']) ? (string) $item['product_id'] : '',
            ];
        }

        return $items;
    }

    /**
     * {@inheritdoc}
     *
     * Shopify shipping address is in payload.shipping_address.
     */
    public function extractShippingAddress(array $payload)
    {
        if (empty($payload['shipping_address']) || !is_array($payload['shipping_address'])) {
            return [];
        }

        return $payload['shipping_address'];
    }

    /**
     * {@inheritdoc}
     *
     * Shopify customer data is in payload.customer.
     */
    public function extractCustomer(array $payload)
    {
        $customer = !empty($payload['customer']) && is_array($payload['customer'])
            ? $payload['customer']
            : [];

        return [
            'email'     => !empty($customer['email']) ? (string) $customer['email'] : (!empty($payload['email']) ? (string) $payload['email'] : ''),
            'firstname' => !empty($customer['first_name']) ? (string) $customer['first_name'] : '',
            'lastname'  => !empty($customer['last_name']) ? (string) $customer['last_name'] : '',
            'phone'     => !empty($customer['phone']) ? (string) $customer['phone'] : '',
        ];
    }
}
