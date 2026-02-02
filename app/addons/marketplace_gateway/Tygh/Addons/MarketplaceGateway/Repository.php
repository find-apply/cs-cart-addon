<?php
/*****************************************************************************
 *                                                                           *
 *  Repository — Database access for webhook_logs and idempotency_cache      *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\MarketplaceGateway;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class Repository
{
    /*----------------------------------------------------------------------
     | Webhook Logs
     |----------------------------------------------------------------------*/

    /**
     * Insert a new webhook log entry.
     *
     * @param array $data Log entry data
     * @return int The inserted log_id
     */
    public function createLog(array $data)
    {
        $data['created_at'] = !empty($data['created_at']) ? $data['created_at'] : TIME;

        return db_query('INSERT INTO ?:pod_webhook_logs ?e', $data);
    }

    /**
     * Update an existing webhook log entry.
     *
     * @param int   $log_id
     * @param array $data Fields to update
     * @return void
     */
    public function updateLog($log_id, array $data)
    {
        db_query('UPDATE ?:pod_webhook_logs SET ?u WHERE log_id = ?i', $data, $log_id);
    }

    /**
     * Get a single webhook log by ID.
     *
     * @param int $log_id
     * @return array|null
     */
    public function getLog($log_id)
    {
        return db_get_row('SELECT * FROM ?:pod_webhook_logs WHERE log_id = ?i', $log_id);
    }

    /**
     * Get paginated webhook logs with optional filtering.
     *
     * @param array $params Filter/pagination params
     * @return array ['logs' => array, 'params' => array]
     */
    public function getLogs(array $params = [])
    {
        $condition = '';
        $limit = '';

        if (!empty($params['platform'])) {
            $condition .= db_quote(' AND platform = ?s', $params['platform']);
        }

        if (!empty($params['processing_result'])) {
            $condition .= db_quote(' AND processing_result = ?s', $params['processing_result']);
        }

        if (!empty($params['event_type'])) {
            $condition .= db_quote(' AND event_type = ?s', $params['event_type']);
        }

        if (!empty($params['period_from'])) {
            $condition .= db_quote(' AND created_at >= ?i', (int) $params['period_from']);
        }

        if (!empty($params['period_to'])) {
            $condition .= db_quote(' AND created_at <= ?i', (int) $params['period_to']);
        }

        $items_per_page = !empty($params['items_per_page']) ? (int) $params['items_per_page'] : 20;
        $page = !empty($params['page']) ? (int) $params['page'] : 1;
        $offset = ($page - 1) * $items_per_page;

        $total = (int) db_get_field(
            'SELECT COUNT(*) FROM ?:pod_webhook_logs WHERE 1 ?p',
            $condition
        );

        $logs = db_get_array(
            'SELECT * FROM ?:pod_webhook_logs WHERE 1 ?p ORDER BY log_id DESC LIMIT ?i, ?i',
            $condition,
            $offset,
            $items_per_page
        );

        $params['total_items'] = $total;
        $params['page'] = $page;
        $params['items_per_page'] = $items_per_page;

        return ['logs' => $logs, 'params' => $params];
    }

    /*----------------------------------------------------------------------
     | Idempotency Cache
     |----------------------------------------------------------------------*/

    /**
     * Find a cached idempotency entry by key.
     *
     * @param string $key
     * @return array|null
     */
    public function getIdempotencyEntry($key)
    {
        return db_get_row(
            'SELECT * FROM ?:pod_idempotency_cache WHERE idempotency_key = ?s AND expires_at > ?i',
            $key,
            TIME
        );
    }

    /**
     * Store an idempotency cache entry.
     *
     * @param string $key
     * @param string $platform
     * @param array  $result_data
     * @param int    $ttl Time-to-live in seconds
     * @return void
     */
    public function storeIdempotencyEntry($key, $platform, array $result_data, $ttl)
    {
        db_query(
            'REPLACE INTO ?:pod_idempotency_cache SET '
            . 'idempotency_key = ?s, platform = ?s, result_data = ?s, '
            . 'created_at = ?i, expires_at = ?i',
            $key,
            $platform,
            json_encode($result_data),
            TIME,
            TIME + (int) $ttl
        );
    }

    /**
     * Delete expired idempotency cache entries.
     *
     * @return int Number of deleted rows
     */
    public function cleanupExpiredIdempotency()
    {
        return db_query('DELETE FROM ?:pod_idempotency_cache WHERE expires_at <= ?i', TIME);
    }
}
