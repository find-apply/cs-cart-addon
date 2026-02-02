<?php

namespace Tygh\Addons\VendorCapability;

/**
 * BackfillService — CLI batch tool for resolving fulfiller on historical orders.
 *
 * Processes orders in batches, using checkpoints for resumable execution.
 * Resolves V-SKU → P-SKU → Factory linkage for each order.
 */
class BackfillService
{
    const BATCH_SIZE = 1000;
    const JOB_KEY = 'backfill_fulfiller';

    /** @var CapabilityService */
    protected $service;

    /** @var bool */
    protected $dryRun = false;

    /** @var int */
    protected $processed = 0;

    /** @var int */
    protected $updated = 0;

    /** @var int */
    protected $skipped = 0;

    /** @var int */
    protected $errors = 0;

    public function __construct(CapabilityService $service)
    {
        $this->service = $service;
    }

    /**
     * Set dry-run mode.
     *
     * @param bool $dryRun
     * @return $this
     */
    public function setDryRun(bool $dryRun): self
    {
        $this->dryRun = $dryRun;
        return $this;
    }

    /**
     * Run the backfill process.
     *
     * @return array Summary of the backfill run
     */
    public function run(): array
    {
        $this->processed = 0;
        $this->updated = 0;
        $this->skipped = 0;
        $this->errors = 0;

        $last_id = $this->getCheckpoint();

        while (true) {
            $orders = db_get_array(
                'SELECT oe.order_id, oe.seller_vendor_id, oe.fulfiller_vendor_id '
                . 'FROM ?:vc_order_ext AS oe '
                . 'WHERE oe.order_id > ?i '
                . 'ORDER BY oe.order_id ASC '
                . 'LIMIT ?i',
                $last_id,
                self::BATCH_SIZE
            );

            if (empty($orders)) {
                break;
            }

            foreach ($orders as $order) {
                $this->processed++;
                $order_id = (int) $order['order_id'];
                $last_id = $order_id;

                // Skip orders that already have a different fulfiller
                if ((int) $order['seller_vendor_id'] !== (int) $order['fulfiller_vendor_id']) {
                    $this->skipped++;
                    continue;
                }

                $fulfiller_id = $this->resolveFulfiller($order_id);

                if ($fulfiller_id === null) {
                    $this->skipped++;
                    continue; // No P-SKU linkage found
                }

                if ($fulfiller_id === (int) $order['fulfiller_vendor_id']) {
                    $this->skipped++;
                    continue; // Already correct
                }

                if ($fulfiller_id === -1) {
                    // Multi-factory conflict — log for Phase-2
                    $this->logError($order_id, 'MULTI_FACTORY', 'Order has items from multiple factories');
                    $this->errors++;
                    continue;
                }

                if (!$this->dryRun) {
                    db_query(
                        'UPDATE ?:vc_order_ext SET fulfiller_vendor_id = ?i, updated_at = ?i '
                        . 'WHERE order_id = ?i',
                        $fulfiller_id, time(), $order_id
                    );
                }
                $this->updated++;
            }

            // Save checkpoint after each batch
            if (!$this->dryRun) {
                $this->saveCheckpoint($last_id);
            }
        }

        return [
            'processed' => $this->processed,
            'updated'   => $this->updated,
            'skipped'   => $this->skipped,
            'errors'    => $this->errors,
            'dry_run'   => $this->dryRun,
            'last_id'   => $last_id,
        ];
    }

    /**
     * Resolve the fulfiller for an order by tracing V-SKU → P-SKU → Factory.
     *
     * @param int $order_id
     * @return int|null  Factory company_id, -1 for multi-factory conflict, null if no linkage
     */
    protected function resolveFulfiller(int $order_id): ?int
    {
        $items = db_get_array(
            'SELECT oi.product_id FROM ?:order_details AS oi WHERE oi.order_id = ?i',
            $order_id
        );

        if (empty($items)) {
            return null;
        }

        $factory_ids = [];

        foreach ($items as $item) {
            $product_id = (int) $item['product_id'];

            $ext = db_get_row(
                'SELECT product_type, base_product_id FROM ?:vc_product_ext WHERE product_id = ?i',
                $product_id
            );

            if (empty($ext) || $ext['product_type'] !== 'V' || empty($ext['base_product_id'])) {
                continue;
            }

            $base_ext = db_get_row(
                'SELECT owner_factory_id FROM ?:vc_product_ext WHERE product_id = ?i AND product_type = ?s',
                $ext['base_product_id'], 'P'
            );

            if (!empty($base_ext) && (int) $base_ext['owner_factory_id'] > 0) {
                $factory_ids[(int) $base_ext['owner_factory_id']] = true;
            }
        }

        if (empty($factory_ids)) {
            return null;
        }

        if (count($factory_ids) > 1) {
            return -1; // Multi-factory conflict
        }

        return (int) key($factory_ids);
    }

    /**
     * Get the last processed order_id from checkpoint.
     *
     * @return int
     */
    protected function getCheckpoint(): int
    {
        return (int) db_get_field(
            'SELECT last_id FROM ?:vc_backfill_checkpoint WHERE job_key = ?s',
            self::JOB_KEY
        );
    }

    /**
     * Save checkpoint for resumable execution.
     *
     * @param int $last_id
     */
    protected function saveCheckpoint(int $last_id): void
    {
        db_query(
            'INSERT INTO ?:vc_backfill_checkpoint SET job_key = ?s, last_id = ?i, updated_at = ?i '
            . 'ON DUPLICATE KEY UPDATE last_id = ?i, updated_at = ?i',
            self::JOB_KEY, $last_id, time(), $last_id, time()
        );
    }

    /**
     * Log a backfill error for review.
     *
     * @param int    $entity_id
     * @param string $err_code
     * @param string $err_msg
     */
    protected function logError(int $entity_id, string $err_code, string $err_msg): void
    {
        if ($this->dryRun) {
            return;
        }

        db_query(
            'INSERT INTO ?:vc_backfill_errors SET job_key = ?s, entity_id = ?i, '
            . 'err_code = ?s, err_msg = ?s, created_at = ?i',
            self::JOB_KEY, $entity_id, $err_code, $err_msg, time()
        );
    }

    /**
     * Reset checkpoint to reprocess from the beginning.
     */
    public function resetCheckpoint(): void
    {
        db_query('DELETE FROM ?:vc_backfill_checkpoint WHERE job_key = ?s', self::JOB_KEY);
        db_query('DELETE FROM ?:vc_backfill_errors WHERE job_key = ?s', self::JOB_KEY);
    }
}
