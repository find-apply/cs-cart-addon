<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: SnapshotService                                        *
 *  Creates and retrieves immutable order snapshots.                         *
 *                                                                           *
 *  LAW: Snapshots are NEVER updated -- only inserted.                       *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\OrderPipeline;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class SnapshotService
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
     * Capture an immutable snapshot of the order at this moment in time.
     *
     * Collects: seller info, factory IDs, participant IDs, settlement rule
     * version, and a full JSON dump of the order data.
     *
     * If a snapshot already exists for this order, this method returns the
     * existing snapshot_id without modification (immutability law).
     *
     * @param int $order_id
     *
     * @return int  snapshot_id (0 on failure)
     */
    public function capture($order_id)
    {
        $order_id = (int) $order_id;

        // Enforce immutability -- never overwrite an existing snapshot
        $existing = $this->repository->getSnapshotByOrder($order_id);
        if (!empty($existing)) {
            return (int) $existing['snapshot_id'];
        }

        $order_info = fn_get_order_info($order_id);
        if (empty($order_info)) {
            return 0;
        }

        $seller_company_id = (int) $order_info['company_id'];

        // Collect factory IDs from fulfillment orders
        $factory_ids = $this->collectFactoryIds($order_id);

        // Collect all participant IDs (seller + factories + customer)
        $participant_ids = $this->collectParticipantIds($order_info, $factory_ids);

        // Settlement rule version (from platform_core settings if available)
        $settlement_rule_version = $this->getSettlementRuleVersion();

        // Build the full snapshot payload
        $snapshot_data = [
            'order_info'       => $order_info,
            'factory_ids'      => $factory_ids,
            'participant_ids'  => $participant_ids,
            'captured_at'      => TIME,
        ];

        $snapshot_id = $this->repository->insertSnapshot([
            'order_id'                => $order_id,
            'seller_company_id'       => $seller_company_id,
            'factory_ids_json'        => json_encode($factory_ids),
            'participant_ids_json'    => json_encode($participant_ids),
            'settlement_rule_version' => $settlement_rule_version,
            'snapshot_data_json'      => json_encode($snapshot_data),
            'created_at'              => TIME,
        ]);

        return $snapshot_id;
    }

    /**
     * Retrieve the snapshot for a given order.
     *
     * @param int $order_id
     *
     * @return array  Snapshot row with decoded JSON fields, or empty array.
     */
    public function getSnapshot($order_id)
    {
        $snapshot = $this->repository->getSnapshotByOrder((int) $order_id);

        if (empty($snapshot)) {
            return [];
        }

        // Decode JSON fields for convenience
        $snapshot['factory_ids']      = json_decode($snapshot['factory_ids_json'], true) ?: [];
        $snapshot['participant_ids']  = json_decode($snapshot['participant_ids_json'], true) ?: [];
        $snapshot['snapshot_data']    = json_decode($snapshot['snapshot_data_json'], true) ?: [];

        return $snapshot;
    }

    /*----------------------------------------------------------------------
     | Private helpers
     |----------------------------------------------------------------------*/

    /**
     * Collect unique factory company IDs from fulfillment orders.
     *
     * @param int $order_id
     *
     * @return array
     */
    protected function collectFactoryIds($order_id)
    {
        $rows = db_get_array(
            'SELECT DISTINCT factory_company_id FROM ?:pod_fulfillment_orders WHERE order_id = ?i',
            (int) $order_id
        );

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int) $row['factory_company_id'];
        }

        return $ids;
    }

    /**
     * Build the list of all participant IDs involved in this order.
     *
     * @param array $order_info
     * @param array $factory_ids
     *
     * @return array
     */
    protected function collectParticipantIds(array $order_info, array $factory_ids)
    {
        $participants = [];

        // Seller (vendor)
        if (!empty($order_info['company_id'])) {
            $participants[] = (int) $order_info['company_id'];
        }

        // Factories
        foreach ($factory_ids as $fid) {
            $participants[] = (int) $fid;
        }

        // Customer (user_id)
        if (!empty($order_info['user_id'])) {
            $participants[] = (int) $order_info['user_id'];
        }

        return array_unique($participants);
    }

    /**
     * Read the current settlement rule version from platform_core settings.
     *
     * @return int
     */
    protected function getSettlementRuleVersion()
    {
        $version = db_get_field(
            "SELECT value FROM ?:addon_settings "
            . "WHERE addon = 'platform_core' AND name = 'settlement_rule_version'"
        );

        return $version ? (int) $version : 0;
    }
}
