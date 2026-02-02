<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: Repository                                             *
 *  Database access layer for all pipeline tables.                           *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\OrderPipeline;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class Repository
{
    /*======================================================================
     | pod_order_pipeline
     |=====================================================================*/

    /**
     * Insert a new pipeline record.
     *
     * @param array $data
     *
     * @return int  pipeline_id
     */
    public function insertPipeline(array $data)
    {
        return (int) db_query('INSERT INTO ?:pod_order_pipeline ?e', $data);
    }

    /**
     * Update an existing pipeline record.
     *
     * @param int   $pipeline_id
     * @param array $data
     *
     * @return bool
     */
    public function updatePipeline($pipeline_id, array $data)
    {
        db_query(
            'UPDATE ?:pod_order_pipeline SET ?u WHERE pipeline_id = ?i',
            $data,
            (int) $pipeline_id
        );

        return true;
    }

    /**
     * Get a pipeline record by its order_id.
     *
     * @param int $order_id
     *
     * @return array|null
     */
    public function getPipelineByOrder($order_id)
    {
        $row = db_get_row(
            'SELECT * FROM ?:pod_order_pipeline WHERE order_id = ?i',
            (int) $order_id
        );

        return !empty($row) ? $row : null;
    }

    /**
     * Get a pipeline record by pipeline_id.
     *
     * @param int $pipeline_id
     *
     * @return array|null
     */
    public function getPipelineById($pipeline_id)
    {
        $row = db_get_row(
            'SELECT * FROM ?:pod_order_pipeline WHERE pipeline_id = ?i',
            (int) $pipeline_id
        );

        return !empty($row) ? $row : null;
    }

    /**
     * List pipeline records with optional filtering.
     *
     * @param array $params  Supported keys: state, company_id, page, items_per_page
     *
     * @return array  [ pipelines, params ]
     */
    public function listPipelines(array $params = [])
    {
        $default_params = [
            'page'           => 1,
            'items_per_page' => 20,
            'state'          => '',
            'company_id'     => 0,
        ];
        $params = array_merge($default_params, $params);

        $condition = '';

        if (!empty($params['state'])) {
            $condition .= db_quote(' AND p.current_state = ?s', $params['state']);
        }

        if (!empty($params['company_id'])) {
            $condition .= db_quote(' AND p.company_id = ?i', (int) $params['company_id']);
        }

        $limit = '';
        if (!empty($params['items_per_page'])) {
            $total = (int) db_get_field(
                'SELECT COUNT(*) FROM ?:pod_order_pipeline AS p WHERE 1 ?p',
                $condition
            );

            $params['total_items'] = $total;
            $limit = db_paginate($params['page'], $params['items_per_page'], $total);
        }

        $pipelines = db_get_array(
            'SELECT p.*, o.total, o.status AS order_status '
            . 'FROM ?:pod_order_pipeline AS p '
            . 'LEFT JOIN ?:orders AS o ON o.order_id = p.order_id '
            . 'WHERE 1 ?p '
            . 'ORDER BY p.updated_at DESC ?p',
            $condition,
            $limit
        );

        return [$pipelines, $params];
    }

    /*======================================================================
     | pod_pipeline_state_log
     |=====================================================================*/

    /**
     * Insert a state-log entry.
     *
     * @param array $data
     *
     * @return int  log_id
     */
    public function insertStateLog(array $data)
    {
        return (int) db_query('INSERT INTO ?:pod_pipeline_state_log ?e', $data);
    }

    /**
     * Get the state log for a given pipeline.
     *
     * @param int $pipeline_id
     *
     * @return array
     */
    public function getStateLog($pipeline_id)
    {
        return db_get_array(
            'SELECT * FROM ?:pod_pipeline_state_log WHERE pipeline_id = ?i ORDER BY created_at ASC',
            (int) $pipeline_id
        );
    }

    /*======================================================================
     | pod_fulfillment_orders
     |=====================================================================*/

    /**
     * Insert a fulfillment order.
     *
     * @param array $data
     *
     * @return int  fulfillment_id
     */
    public function insertFulfillment(array $data)
    {
        return (int) db_query('INSERT INTO ?:pod_fulfillment_orders ?e', $data);
    }

    /**
     * Update a fulfillment order.
     *
     * @param int   $fulfillment_id
     * @param array $data
     *
     * @return bool
     */
    public function updateFulfillment($fulfillment_id, array $data)
    {
        db_query(
            'UPDATE ?:pod_fulfillment_orders SET ?u WHERE fulfillment_id = ?i',
            $data,
            (int) $fulfillment_id
        );

        return true;
    }

    /**
     * Get fulfillment orders for a CS-Cart order.
     *
     * @param int $order_id
     *
     * @return array
     */
    public function getFulfillmentsByOrder($order_id)
    {
        return db_get_array(
            'SELECT * FROM ?:pod_fulfillment_orders WHERE order_id = ?i ORDER BY created_at ASC',
            (int) $order_id
        );
    }

    /**
     * Get a single fulfillment order by ID.
     *
     * @param int $fulfillment_id
     *
     * @return array|null
     */
    public function getFulfillmentById($fulfillment_id)
    {
        $row = db_get_row(
            'SELECT * FROM ?:pod_fulfillment_orders WHERE fulfillment_id = ?i',
            (int) $fulfillment_id
        );

        return !empty($row) ? $row : null;
    }

    /*======================================================================
     | pod_fulfillment_items
     |=====================================================================*/

    /**
     * Insert a fulfillment item.
     *
     * @param array $data
     *
     * @return int  item_id
     */
    public function insertFulfillmentItem(array $data)
    {
        return (int) db_query('INSERT INTO ?:pod_fulfillment_items ?e', $data);
    }

    /**
     * Get items for a fulfillment order.
     *
     * @param int $fulfillment_id
     *
     * @return array
     */
    public function getFulfillmentItems($fulfillment_id)
    {
        return db_get_array(
            'SELECT * FROM ?:pod_fulfillment_items WHERE fulfillment_id = ?i ORDER BY item_id ASC',
            (int) $fulfillment_id
        );
    }

    /*======================================================================
     | pod_order_snapshots
     |=====================================================================*/

    /**
     * Insert a snapshot record.
     *
     * @param array $data
     *
     * @return int  snapshot_id
     */
    public function insertSnapshot(array $data)
    {
        return (int) db_query('INSERT INTO ?:pod_order_snapshots ?e', $data);
    }

    /**
     * Get the snapshot for an order.
     *
     * @param int $order_id
     *
     * @return array|null
     */
    public function getSnapshotByOrder($order_id)
    {
        $row = db_get_row(
            'SELECT * FROM ?:pod_order_snapshots WHERE order_id = ?i',
            (int) $order_id
        );

        return !empty($row) ? $row : null;
    }
}
