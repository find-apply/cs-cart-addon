<?php
/*****************************************************************************
 *                                                                           *
 *  TiktokHandler — Parses TikTok Shop webhook payloads into a normalized   *
 *  structure for the MarketplaceGateway processing pipeline.                *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\MarketplaceGateway\Webhook\Handlers;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\MarketplaceGateway\Webhook\PlatformHandlerInterface;

class TiktokHandler implements PlatformHandlerInterface
{
    /**
     * {@inheritdoc}
     *
     * TikTok Shop sends JSON payloads wrapped in a "data" envelope.
     * The event type is at the top level in the "type" field.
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
     * TikTok order IDs are in data.order_id or data.order_sn.
     */
    public function getOrderId(array $payload)
    {
        $data = $this->getDataEnvelope($payload);

        if (!empty($data['order_id'])) {
            return (string) $data['order_id'];
        }

        if (!empty($data['order_sn'])) {
            return (string) $data['order_sn'];
        }

        return '';
    }

    /**
     * {@inheritdoc}
     *
     * TikTok event type is in the top-level "type" field.
     * Common values: 1 (order creation), 2 (order cancellation),
     * 3 (order status change), etc.
     */
    public function getEventType(array $payload)
    {
        if (!empty($payload['type'])) {
            $type_map = [
                1 => 'order_created',
                2 => 'order_cancelled',
                3 => 'order_status_change',
                4 => 'order_shipment_update',
            ];

            $type_code = (int) $payload['type'];

            return isset($type_map[$type_code]) ? $type_map[$type_code] : 'unknown_' . $type_code;
        }

        return 'order_created';
    }

    /**
     * {@inheritdoc}
     *
     * TikTok line items are in data.item_list[] or data.order_line_list[].
     */
    public function extractLineItems(array $payload)
    {
        $items = [];
        $data = $this->getDataEnvelope($payload);

        // Try item_list first, then order_line_list
        $line_items = [];
        if (!empty($data['item_list']) && is_array($data['item_list'])) {
            $line_items = $data['item_list'];
        } elseif (!empty($data['order_line_list']) && is_array($data['order_line_list'])) {
            $line_items = $data['order_line_list'];
        }

        foreach ($line_items as $item) {
            $items[] = [
                'sku'      => !empty($item['seller_sku']) ? (string) $item['seller_sku'] : (!empty($item['sku_id']) ? (string) $item['sku_id'] : ''),
                'quantity' => !empty($item['quantity']) ? (int) $item['quantity'] : 1,
                'price'    => !empty($item['sale_price']) ? (float) $item['sale_price'] : (!empty($item['sku_sale_price']) ? (float) $item['sku_sale_price'] : 0.0),
                'title'    => !empty($item['product_name']) ? (string) $item['product_name'] : (!empty($item['sku_name']) ? (string) $item['sku_name'] : ''),
                'sku_id'   => !empty($item['sku_id']) ? (string) $item['sku_id'] : '',
            ];
        }

        return $items;
    }

    /**
     * {@inheritdoc}
     *
     * TikTok shipping address is in data.recipient_address.
     */
    public function extractShippingAddress(array $payload)
    {
        $data = $this->getDataEnvelope($payload);

        if (!empty($data['recipient_address']) && is_array($data['recipient_address'])) {
            return $data['recipient_address'];
        }

        return [];
    }

    /**
     * {@inheritdoc}
     *
     * TikTok customer data is typically in the recipient_address or buyer_message.
     */
    public function extractCustomer(array $payload)
    {
        $data = $this->getDataEnvelope($payload);
        $address = !empty($data['recipient_address']) && is_array($data['recipient_address'])
            ? $data['recipient_address']
            : [];

        $full_name = !empty($address['name']) ? (string) $address['name'] : '';
        $name_parts = $this->splitName($full_name);

        return [
            'email'     => !empty($data['buyer_email']) ? (string) $data['buyer_email'] : '',
            'firstname' => $name_parts['firstname'],
            'lastname'  => $name_parts['lastname'],
            'phone'     => !empty($address['phone_number']) ? (string) $address['phone_number'] : (!empty($address['phone']) ? (string) $address['phone'] : ''),
        ];
    }

    /**
     * Extract the data envelope from the TikTok payload.
     *
     * TikTok wraps order data inside a "data" key.
     *
     * @param array $payload
     * @return array
     */
    protected function getDataEnvelope(array $payload)
    {
        if (!empty($payload['data']) && is_array($payload['data'])) {
            return $payload['data'];
        }

        return $payload;
    }

    /**
     * Split a full name into firstname and lastname.
     *
     * @param string $full_name
     * @return array
     */
    protected function splitName($full_name)
    {
        $full_name = trim($full_name);

        if (empty($full_name)) {
            return ['firstname' => '', 'lastname' => ''];
        }

        $parts = preg_split('/\s+/', $full_name, 2);

        return [
            'firstname' => $parts[0],
            'lastname'  => isset($parts[1]) ? $parts[1] : '',
        ];
    }
}
