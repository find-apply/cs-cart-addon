<?php
/**
 * Backend controller: vc_sync — Sync operations (system role only)
 *
 * Dispatch routes:
 *   vc_sync.pull_orders       — POST: Poll external orders via Api2Cart cursor
 *   vc_sync.pull_products     — POST: Poll external SKUs
 *   vc_sync.replay            — POST: Idempotent time-window replay
 *   vc_sync.status            — GET: View sync status per store
 */

use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// ----------------------------------------------------------------
// POST requests
// ----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $suffix = '.status';

    if ($mode === 'pull_orders') {
        $store_id = !empty($_REQUEST['store_id']) ? (int) $_REQUEST['store_id'] : 0;

        if ($store_id <= 0) {
            fn_set_notification('E', __('error'), __('vendor_capability.store_id_required'));
            return [CONTROLLER_STATUS_OK, 'vc_sync' . $suffix];
        }

        // Verify store is active
        $store = db_get_row('SELECT * FROM ?:vc_store_connection WHERE store_id = ?i', $store_id);
        if (empty($store) || $store['status'] !== 'active') {
            fn_set_notification('E', __('error'), __('vendor_capability.store_not_active'));
            return [CONTROLLER_STATUS_OK, 'vc_sync' . $suffix];
        }

        // Acquire import lock
        $lock_key = 'sync_orders_' . $store_id;
        $locked = fn_vc_acquire_import_lock($lock_key);
        if (!$locked) {
            fn_set_notification('W', __('warning'), __('vendor_capability.sync_already_running'));
            return [CONTROLLER_STATUS_OK, 'vc_sync' . $suffix];
        }

        $now = date('Y-m-d H:i:s');

        // Get cursor
        $cursor = db_get_row(
            'SELECT * FROM ?:vc_store_sync_cursor WHERE store_id = ?i AND entity_type = ?s',
            $store_id, 'order'
        );
        $cursor_value = !empty($cursor['cursor_value']) ? $cursor['cursor_value'] : '';

        // Start sync run log
        $run_id = db_query(
            'INSERT INTO ?:vc_sync_run_log SET store_id = ?i, entity_type = ?s, '
            . 'cursor_before = ?s, started_at = ?s',
            $store_id, 'order', $cursor_value, $now
        );

        // TODO: Call Api2Cart API to fetch orders since cursor
        // For Phase-1 this is a placeholder for the actual API integration
        $fetched = 0;
        $imported = 0;
        $failed = 0;
        $new_cursor = $cursor_value;

        // Update cursor (only on success)
        if ($fetched > 0) {
            db_query(
                'INSERT INTO ?:vc_store_sync_cursor SET store_id = ?i, entity_type = ?s, '
                . 'cursor_value = ?s, last_sync_at = ?s '
                . 'ON DUPLICATE KEY UPDATE cursor_value = ?s, last_sync_at = ?s',
                $store_id, 'order', $new_cursor, $now, $new_cursor, $now
            );
        }

        // Complete sync run log
        db_query(
            'UPDATE ?:vc_sync_run_log SET records_fetched = ?i, records_imported = ?i, '
            . 'records_failed = ?i, cursor_after = ?s, finished_at = ?s WHERE id = ?i',
            $fetched, $imported, $failed, $new_cursor, date('Y-m-d H:i:s'), $run_id
        );

        // Release lock
        fn_vc_release_import_lock($lock_key);

        fn_set_notification('N', __('notice'), sprintf(
            'Sync complete: %d fetched, %d imported, %d failed',
            $fetched, $imported, $failed
        ));

    } elseif ($mode === 'pull_products') {
        $store_id = !empty($_REQUEST['store_id']) ? (int) $_REQUEST['store_id'] : 0;

        if ($store_id <= 0) {
            fn_set_notification('E', __('error'), __('vendor_capability.store_id_required'));
            return [CONTROLLER_STATUS_OK, 'vc_sync' . $suffix];
        }

        // TODO: Api2Cart product sync implementation
        fn_set_notification('N', __('notice'), 'Product sync placeholder — Api2Cart integration pending.');

    } elseif ($mode === 'replay') {
        $store_id = !empty($_REQUEST['store_id']) ? (int) $_REQUEST['store_id'] : 0;
        $from_date = !empty($_REQUEST['from_date']) ? $_REQUEST['from_date'] : '';
        $to_date = !empty($_REQUEST['to_date']) ? $_REQUEST['to_date'] : '';

        if ($store_id <= 0 || empty($from_date)) {
            fn_set_notification('E', __('error'), __('vendor_capability.replay_params_required'));
            return [CONTROLLER_STATUS_OK, 'vc_sync' . $suffix];
        }

        // TODO: Idempotent replay — re-fetch and re-import orders in date range
        fn_set_notification('N', __('notice'), 'Replay placeholder — Api2Cart integration pending.');
    }

    return [CONTROLLER_STATUS_OK, 'vc_sync' . $suffix];
}

// ----------------------------------------------------------------
// GET requests
// ----------------------------------------------------------------

if ($mode === 'status') {
    $stores = db_get_array(
        'SELECT sc.store_id, sc.merchant_id, sc.platform_type, sc.store_url, sc.status, '
        . 'ssc.entity_type, ssc.cursor_value, ssc.last_sync_at, '
        . 'c.company AS merchant_name '
        . 'FROM ?:vc_store_connection AS sc '
        . 'LEFT JOIN ?:vc_store_sync_cursor AS ssc ON ssc.store_id = sc.store_id '
        . 'LEFT JOIN ?:companies AS c ON c.company_id = sc.merchant_id '
        . 'ORDER BY sc.store_id DESC'
    );

    // Get recent sync runs
    $recent_runs = db_get_array(
        'SELECT * FROM ?:vc_sync_run_log ORDER BY id DESC LIMIT 50'
    );

    // Get DLQ count
    $dlq_count = (int) db_get_field(
        'SELECT COUNT(*) FROM ?:vc_import_dlq WHERE resolved = 0'
    );

    Tygh::$app['view']->assign('stores', $stores);
    Tygh::$app['view']->assign('recent_runs', $recent_runs);
    Tygh::$app['view']->assign('dlq_count', $dlq_count);
}

// ----------------------------------------------------------------
// Import lock helpers
// ----------------------------------------------------------------

/**
 * Acquire an import lock (row-level with expiry).
 *
 * @param string $lock_key
 * @param int    $ttl_seconds
 * @return bool
 */
function fn_vc_acquire_import_lock(string $lock_key, int $ttl_seconds = 300): bool
{
    $now = date('Y-m-d H:i:s');
    $expires = date('Y-m-d H:i:s', time() + $ttl_seconds);
    $locker = gethostname() . ':' . getmypid();

    // Clean expired locks
    db_query('DELETE FROM ?:vc_import_lock WHERE expires_at < ?s', $now);

    // Try to acquire
    $existing = db_get_field(
        'SELECT lock_key FROM ?:vc_import_lock WHERE lock_key = ?s',
        $lock_key
    );

    if (!empty($existing)) {
        return false; // Already locked
    }

    db_query(
        'INSERT IGNORE INTO ?:vc_import_lock SET lock_key = ?s, locked_by = ?s, expires_at = ?s',
        $lock_key, $locker, $expires
    );

    // Verify we got the lock
    $locked_by = db_get_field(
        'SELECT locked_by FROM ?:vc_import_lock WHERE lock_key = ?s',
        $lock_key
    );

    return $locked_by === $locker;
}

/**
 * Release an import lock.
 *
 * @param string $lock_key
 */
function fn_vc_release_import_lock(string $lock_key): void
{
    db_query('DELETE FROM ?:vc_import_lock WHERE lock_key = ?s', $lock_key);
}
