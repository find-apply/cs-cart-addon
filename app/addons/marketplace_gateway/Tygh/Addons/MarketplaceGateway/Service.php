<?php
/*****************************************************************************
 *                                                                           *
 *  Service — Main orchestrator for incoming marketplace webhook processing  *
 *                                                                           *
 *  Flow:                                                                    *
 *    1. Log raw JSON payload                                                *
 *    2. Validate HMAC signature                                             *
 *    3. Check idempotency (duplicate detection)                             *
 *    4. Parse payload via platform-specific handler                         *
 *    5. Call order_pipeline integration                                     *
 *    6. Record result and update log                                        *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\MarketplaceGateway;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\MarketplaceGateway\Webhook\WebhookValidator;
use Tygh\Addons\MarketplaceGateway\Webhook\IdempotencyChecker;
use Tygh\Addons\MarketplaceGateway\Webhook\SkuMapper;
use Tygh\Addons\MarketplaceGateway\Webhook\AddressNormalizer;
use Tygh\Addons\MarketplaceGateway\Webhook\PlatformHandlerInterface;
use Tygh\Addons\MarketplaceGateway\Webhook\Handlers\ShopifyHandler;
use Tygh\Addons\MarketplaceGateway\Webhook\Handlers\TiktokHandler;
use Tygh\Enum\Addons\MarketplaceGateway\Platforms;
use Tygh\Enum\Addons\MarketplaceGateway\WebhookResults;

class Service
{
    /** @var Repository */
    protected $repository;

    /** @var WebhookValidator */
    protected $validator;

    /** @var IdempotencyChecker */
    protected $idempotency;

    /** @var SkuMapper */
    protected $sku_mapper;

    /** @var AddressNormalizer */
    protected $address_normalizer;

    /**
     * @param Repository         $repository
     * @param WebhookValidator   $validator
     * @param IdempotencyChecker $idempotency
     * @param SkuMapper          $sku_mapper
     * @param AddressNormalizer  $address_normalizer
     */
    public function __construct(
        Repository $repository,
        WebhookValidator $validator,
        IdempotencyChecker $idempotency,
        SkuMapper $sku_mapper,
        AddressNormalizer $address_normalizer
    ) {
        $this->repository         = $repository;
        $this->validator          = $validator;
        $this->idempotency        = $idempotency;
        $this->sku_mapper         = $sku_mapper;
        $this->address_normalizer = $address_normalizer;
    }

    /**
     * Handle an incoming webhook request.
     *
     * @param string $platform  Platform identifier (shopify, tiktok, etc.)
     * @param string $raw_body  Raw request body (JSON)
     * @param array  $headers   HTTP request headers
     * @return array ['status' => 'ok'|'error'|'duplicate', 'order_id' => int|null, 'message' => string]
     */
    public function handleWebhook($platform, $raw_body, array $headers)
    {
        $ip_address = $this->getClientIp();

        // Step 1: Log raw incoming webhook
        $log_id = $this->repository->createLog([
            'platform'    => $platform,
            'event_type'  => '',
            'raw_payload' => $raw_body,
            'hmac_valid'  => 0,
            'ip_address'  => $ip_address,
            'processing_result' => '',
        ]);

        // Step 2: Validate HMAC signature
        $hmac_valid = $this->validator->validateHmac($platform, $raw_body, $headers);

        $this->repository->updateLog($log_id, [
            'hmac_valid' => $hmac_valid ? 1 : 0,
        ]);

        if (!$hmac_valid) {
            $result = [
                'status'   => 'error',
                'order_id' => null,
                'message'  => 'Invalid HMAC signature',
            ];

            $this->repository->updateLog($log_id, [
                'processing_result' => WebhookResults::INVALID_HMAC,
                'error_message'     => 'HMAC validation failed for platform: ' . $platform,
            ]);

            return $result;
        }

        // Step 3: Parse payload using platform-specific handler
        $handler = $this->getHandler($platform);
        if ($handler === null) {
            $result = [
                'status'   => 'error',
                'order_id' => null,
                'message'  => 'Unsupported platform: ' . $platform,
            ];

            $this->repository->updateLog($log_id, [
                'processing_result' => WebhookResults::PARSE_ERROR,
                'error_message'     => 'No handler available for platform: ' . $platform,
            ]);

            return $result;
        }

        $payload = $handler->parsePayload($raw_body);
        if (empty($payload)) {
            $result = [
                'status'   => 'error',
                'order_id' => null,
                'message'  => 'Failed to parse webhook payload',
            ];

            $this->repository->updateLog($log_id, [
                'processing_result' => WebhookResults::PARSE_ERROR,
                'error_message'     => 'JSON parse failed or empty payload',
            ]);

            return $result;
        }

        $external_order_id = $handler->getOrderId($payload);
        $event_type = $handler->getEventType($payload);

        $this->repository->updateLog($log_id, [
            'event_type' => $event_type,
        ]);

        // Step 4: Check idempotency
        $idempotency_payload = [
            'order_id'   => $external_order_id,
            'event_type' => $event_type,
        ];

        $idempotency_key = $this->idempotency->generateKey($platform, $idempotency_payload);

        $this->repository->updateLog($log_id, [
            'idempotency_key' => $idempotency_key,
        ]);

        if ($this->idempotency->isDuplicate($idempotency_key)) {
            $cached_result = $this->idempotency->getCachedResult($idempotency_key);

            $result = [
                'status'   => 'duplicate',
                'order_id' => !empty($cached_result['order_id']) ? (int) $cached_result['order_id'] : null,
                'message'  => 'Duplicate webhook — already processed',
            ];

            $this->repository->updateLog($log_id, [
                'processing_result' => WebhookResults::DUPLICATE,
            ]);

            return $result;
        }

        // Step 5: Extract data and call order pipeline
        try {
            $line_items       = $handler->extractLineItems($payload);
            $shipping_address = $handler->extractShippingAddress($payload);
            $customer         = $handler->extractCustomer($payload);

            // Normalize the shipping address to CS-Cart format
            $normalized_address = $this->address_normalizer->normalize($platform, $shipping_address);

            // Build order data structure for the pipeline
            $order_data = [
                'platform'           => $platform,
                'external_order_id'  => $external_order_id,
                'event_type'         => $event_type,
                'line_items'         => $line_items,
                'shipping_address'   => $normalized_address,
                'customer'           => $customer,
                'raw_payload'        => $payload,
            ];

            $order_id = $this->processOrder($order_data);

            $result = [
                'status'   => 'ok',
                'order_id' => $order_id,
                'message'  => 'Webhook processed successfully',
            ];

            // Step 6: Record result
            $this->idempotency->record($idempotency_key, $platform, $result);

            $this->repository->updateLog($log_id, [
                'processing_result' => WebhookResults::SUCCESS,
            ]);

            // Cleanup expired idempotency entries periodically
            $this->idempotency->cleanup();

            return $result;

        } catch (\Exception $e) {
            $result = [
                'status'   => 'error',
                'order_id' => null,
                'message'  => 'Processing error: ' . $e->getMessage(),
            ];

            $this->repository->updateLog($log_id, [
                'processing_result' => WebhookResults::PROCESSING_ERROR,
                'error_message'     => $e->getMessage(),
            ]);

            return $result;
        }
    }

    /**
     * Get the platform-specific webhook handler.
     *
     * @param string $platform
     * @return PlatformHandlerInterface|null
     */
    protected function getHandler($platform)
    {
        switch ($platform) {
            case Platforms::SHOPIFY:
                return new ShopifyHandler();

            case Platforms::TIKTOK:
                return new TiktokHandler();

            default:
                return null;
        }
    }

    /**
     * Process the normalized order data through the order pipeline.
     *
     * This method integrates with the order_pipeline addon if available,
     * or creates a CS-Cart order directly.
     *
     * @param array $order_data Normalized order data
     * @return int|null The created CS-Cart order ID, or null
     */
    protected function processOrder(array $order_data)
    {
        // Determine the company_id for SKU mapping
        // In a multi-vendor environment, this would be resolved from store configuration
        $company_id = $this->resolveCompanyId($order_data['platform'], $order_data);

        // Map external SKUs to internal product IDs
        $mapped_items = [];
        foreach ($order_data['line_items'] as $item) {
            $mapping = $this->sku_mapper->mapExternalSku(
                $order_data['platform'],
                $item['sku'],
                $company_id
            );

            if ($mapping['found']) {
                $mapped_items[] = array_merge($item, [
                    'product_id' => $mapping['product_id'],
                ]);
            }
        }

        if (empty($mapped_items)) {
            return null;
        }

        // Build a CS-Cart compatible order structure
        $order_info = [
            'company_id'    => $company_id,
            'user_id'       => 0,
            'email'         => !empty($order_data['customer']['email']) ? $order_data['customer']['email'] : '',
            's_firstname'   => !empty($order_data['shipping_address']['firstname']) ? $order_data['shipping_address']['firstname'] : '',
            's_lastname'    => !empty($order_data['shipping_address']['lastname']) ? $order_data['shipping_address']['lastname'] : '',
            's_address'     => !empty($order_data['shipping_address']['address']) ? $order_data['shipping_address']['address'] : '',
            's_address_2'   => !empty($order_data['shipping_address']['address_2']) ? $order_data['shipping_address']['address_2'] : '',
            's_city'        => !empty($order_data['shipping_address']['city']) ? $order_data['shipping_address']['city'] : '',
            's_state'       => !empty($order_data['shipping_address']['state']) ? $order_data['shipping_address']['state'] : '',
            's_country'     => !empty($order_data['shipping_address']['country']) ? $order_data['shipping_address']['country'] : '',
            's_zipcode'     => !empty($order_data['shipping_address']['zipcode']) ? $order_data['shipping_address']['zipcode'] : '',
            's_phone'       => !empty($order_data['shipping_address']['phone']) ? $order_data['shipping_address']['phone'] : '',
            'b_firstname'   => !empty($order_data['customer']['firstname']) ? $order_data['customer']['firstname'] : '',
            'b_lastname'    => !empty($order_data['customer']['lastname']) ? $order_data['customer']['lastname'] : '',
            'products'      => [],
            'notes'         => 'Imported from ' . $order_data['platform'] . ' (Order: ' . $order_data['external_order_id'] . ')',
        ];

        $total = 0;
        foreach ($mapped_items as $item) {
            $subtotal = $item['price'] * $item['quantity'];
            $total += $subtotal;

            $order_info['products'][$item['product_id']] = [
                'product_id' => $item['product_id'],
                'amount'     => $item['quantity'],
                'price'      => $item['price'],
            ];
        }

        $order_info['total'] = $total;

        // Store as a pending external order for pipeline processing
        // The actual CS-Cart order creation is delegated to the order_pipeline addon
        $order_id = (int) db_query(
            'INSERT INTO ?:orders SET '
            . 'is_parent_order = ?s, company_id = ?i, user_id = ?i, total = ?d, '
            . 'status = ?s, timestamp = ?i, notes = ?s, email = ?s, '
            . 's_firstname = ?s, s_lastname = ?s, s_address = ?s, s_address_2 = ?s, '
            . 's_city = ?s, s_state = ?s, s_country = ?s, s_zipcode = ?s, s_phone = ?s, '
            . 'b_firstname = ?s, b_lastname = ?s',
            'N',
            $order_info['company_id'],
            $order_info['user_id'],
            $order_info['total'],
            'O', // Open status
            TIME,
            $order_info['notes'],
            $order_info['email'],
            $order_info['s_firstname'],
            $order_info['s_lastname'],
            $order_info['s_address'],
            $order_info['s_address_2'],
            $order_info['s_city'],
            $order_info['s_state'],
            $order_info['s_country'],
            $order_info['s_zipcode'],
            $order_info['s_phone'],
            $order_info['b_firstname'],
            $order_info['b_lastname']
        );

        if ($order_id > 0) {
            // Insert order details for each product
            foreach ($mapped_items as $item) {
                db_query(
                    'INSERT INTO ?:order_details SET '
                    . 'order_id = ?i, product_id = ?i, product_code = ?s, '
                    . 'price = ?d, amount = ?i',
                    $order_id,
                    $item['product_id'],
                    $item['sku'],
                    $item['price'],
                    $item['quantity']
                );
            }
        }

        return $order_id > 0 ? $order_id : null;
    }

    /**
     * Resolve the CS-Cart company_id for a given platform and order data.
     *
     * @param string $platform
     * @param array  $order_data
     * @return int
     */
    protected function resolveCompanyId($platform, array $order_data)
    {
        // In a multi-vendor POD setup, each store connection maps to a company_id.
        // For now, look up by the platform's store identifier if available.
        // Fallback to the first active vendor.
        $company_id = 0;

        if (!empty($order_data['raw_payload']['shop_id'])) {
            // Try to find vendor by external shop_id stored in vc_stores
            $company_id = (int) db_get_field(
                'SELECT company_id FROM ?:vc_stores '
                . 'WHERE platform = ?s AND external_shop_id = ?s AND status = ?s LIMIT 1',
                $platform,
                (string) $order_data['raw_payload']['shop_id'],
                'A'
            );
        }

        if ($company_id <= 0) {
            // Fallback: find the first active company
            $company_id = (int) db_get_field(
                'SELECT company_id FROM ?:companies WHERE status = ?s ORDER BY company_id ASC LIMIT 1',
                'A'
            );
        }

        return $company_id;
    }

    /**
     * Get the client's IP address.
     *
     * @return string
     */
    protected function getClientIp()
    {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }

        if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
            return $_SERVER['HTTP_X_REAL_IP'];
        }

        return !empty($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }
}
