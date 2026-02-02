<?php

namespace Tygh\Addons\VendorCapability;

/**
 * CapabilityService — manages vendor capability flags.
 *
 * Provides CRUD for the vendor_capability table with an in-memory cache
 * to avoid repeated DB hits within a single request.
 */
class CapabilityService
{
    /**
     * @var array<int, array> In-memory cache keyed by company_id
     */
    protected $cache = [];

    /**
     * Get capability flags for a vendor.
     *
     * @param int $company_id
     * @return array{can_sell: int, can_fulfill: int, created_at: int, updated_at: int}|array{}
     */
    public function getCapabilities(int $company_id): array
    {
        if (isset($this->cache[$company_id])) {
            return $this->cache[$company_id];
        }

        $row = db_get_row(
            'SELECT * FROM ?:vendor_capability WHERE company_id = ?i',
            $company_id
        );

        if (!empty($row)) {
            $row['can_sell'] = (int) $row['can_sell'];
            $row['can_fulfill'] = (int) $row['can_fulfill'];
            $row['created_at'] = (int) $row['created_at'];
            $row['updated_at'] = (int) $row['updated_at'];
            $this->cache[$company_id] = $row;
        }

        return $row ?: [];
    }

    /**
     * Check if a vendor has a specific capability.
     *
     * @param int    $company_id
     * @param string $cap  'can_sell' or 'can_fulfill'
     * @return bool
     */
    public function has(int $company_id, string $cap): bool
    {
        $caps = $this->getCapabilities($company_id);

        if (empty($caps)) {
            return false;
        }

        return !empty($caps[$cap]);
    }

    /**
     * Set capability flags for a vendor (upsert).
     *
     * @param int $company_id
     * @param int $can_sell    1 or 0
     * @param int $can_fulfill 1 or 0
     */
    public function setCapabilities(int $company_id, int $can_sell, int $can_fulfill): void
    {
        $now = defined('TIME') ? TIME : time();

        $existing = db_get_row(
            'SELECT company_id FROM ?:vendor_capability WHERE company_id = ?i',
            $company_id
        );

        if (!empty($existing)) {
            db_query(
                'UPDATE ?:vendor_capability SET can_sell = ?i, can_fulfill = ?i, updated_at = ?i '
                . 'WHERE company_id = ?i',
                $can_sell, $can_fulfill, $now, $company_id
            );
        } else {
            db_query(
                'INSERT INTO ?:vendor_capability SET company_id = ?i, can_sell = ?i, '
                . 'can_fulfill = ?i, created_at = ?i, updated_at = ?i',
                $company_id, $can_sell, $can_fulfill, $now, $now
            );
        }

        // Invalidate cache
        $this->cache[$company_id] = [
            'company_id'  => $company_id,
            'can_sell'    => $can_sell,
            'can_fulfill' => $can_fulfill,
            'created_at'  => $existing ? ($this->cache[$company_id]['created_at'] ?? $now) : $now,
            'updated_at'  => $now,
        ];
    }

    /**
     * Clear capability cache.
     *
     * @param int $company_id  Specific vendor, or 0 to clear all
     */
    public function clearCache(int $company_id = 0): void
    {
        if ($company_id > 0) {
            unset($this->cache[$company_id]);
        } else {
            $this->cache = [];
        }
    }

    /**
     * Get all vendors with a given capability.
     *
     * @param string $cap  'can_sell' or 'can_fulfill'
     * @return array List of company_ids
     */
    public function getVendorsWithCapability(string $cap): array
    {
        if (!in_array($cap, ['can_sell', 'can_fulfill'], true)) {
            return [];
        }

        return db_get_fields(
            'SELECT company_id FROM ?:vendor_capability WHERE ' . $cap . ' = 1'
        );
    }

    /**
     * Determine the role label for a vendor.
     *
     * @param int $company_id
     * @return string 'merchant', 'factory', 'hybrid', or 'unknown'
     */
    public function getRole(int $company_id): string
    {
        $caps = $this->getCapabilities($company_id);

        if (empty($caps)) {
            return 'unknown';
        }

        $sell = !empty($caps['can_sell']);
        $fulfill = !empty($caps['can_fulfill']);

        if ($sell && $fulfill) {
            return 'hybrid';
        } elseif ($sell) {
            return 'merchant';
        } elseif ($fulfill) {
            return 'factory';
        }

        return 'unknown';
    }
}
