<?php
/*****************************************************************************
 *                                                                           *
 *  IdempotencyChecker — Prevents duplicate webhook processing               *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\MarketplaceGateway\Webhook;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\MarketplaceGateway\Repository;
use Tygh\Registry;

class IdempotencyChecker
{
    /** @var Repository */
    protected $repository;

    /**
     * @param Repository $repository
     */
    public function __construct(Repository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Generate a composite idempotency key from platform, order ID, and event type.
     *
     * @param string $platform  Platform identifier
     * @param array  $payload   Parsed webhook payload (must contain order_id and event type)
     * @return string
     */
    public function generateKey($platform, array $payload)
    {
        $order_id = !empty($payload['order_id']) ? $payload['order_id'] : '';
        $event = !empty($payload['event_type']) ? $payload['event_type'] : '';

        return hash('sha256', $platform . ':' . $order_id . ':' . $event);
    }

    /**
     * Check whether a webhook with this idempotency key has already been processed.
     *
     * @param string $key The idempotency key
     * @return bool True if the key already exists in cache (duplicate)
     */
    public function isDuplicate($key)
    {
        $entry = $this->repository->getIdempotencyEntry($key);

        return !empty($entry);
    }

    /**
     * Get the cached result for a duplicate key.
     *
     * @param string $key
     * @return array|null The previously stored result, or null if not found
     */
    public function getCachedResult($key)
    {
        $entry = $this->repository->getIdempotencyEntry($key);

        if (!empty($entry) && !empty($entry['result_data'])) {
            $decoded = json_decode($entry['result_data'], true);
            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    /**
     * Record a processed webhook in the idempotency cache.
     *
     * @param string $key      The idempotency key
     * @param string $platform Platform identifier
     * @param array  $result   The processing result to cache
     * @return void
     */
    public function record($key, $platform, array $result)
    {
        $ttl = (int) Registry::get('addons.marketplace_gateway.idempotency_ttl');
        if ($ttl <= 0) {
            $ttl = 86400; // Default: 24 hours
        }

        $this->repository->storeIdempotencyEntry($key, $platform, $result, $ttl);
    }

    /**
     * Delete expired idempotency cache entries.
     *
     * @return void
     */
    public function cleanup()
    {
        $this->repository->cleanupExpiredIdempotency();
    }
}
