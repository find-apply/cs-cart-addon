<?php
/*****************************************************************************
 *                                                                           *
 *  PlatformHandlerInterface — Contract for platform-specific webhook        *
 *  payload parsers.                                                         *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\MarketplaceGateway\Webhook;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

interface PlatformHandlerInterface
{
    /**
     * Parse the raw webhook body into a structured array.
     *
     * @param string $raw_body The raw JSON request body
     * @return array Parsed payload
     */
    public function parsePayload($raw_body);

    /**
     * Extract the external order ID from the parsed payload.
     *
     * @param array $payload Parsed webhook payload
     * @return string The external order identifier
     */
    public function getOrderId(array $payload);

    /**
     * Extract the event type from the parsed payload.
     *
     * @param array $payload Parsed webhook payload
     * @return string The event type (e.g., "orders/create", "order_status_change")
     */
    public function getEventType(array $payload);

    /**
     * Extract line items (products/SKUs with quantities) from the payload.
     *
     * @param array $payload Parsed webhook payload
     * @return array Array of line items, each with: sku, quantity, price, title
     */
    public function extractLineItems(array $payload);

    /**
     * Extract the shipping address from the payload.
     *
     * @param array $payload Parsed webhook payload
     * @return array Platform-specific address data
     */
    public function extractShippingAddress(array $payload);

    /**
     * Extract customer information from the payload.
     *
     * @param array $payload Parsed webhook payload
     * @return array Customer data with: email, firstname, lastname, phone
     */
    public function extractCustomer(array $payload);
}
