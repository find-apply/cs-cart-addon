<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: FulfillmentService                                     *
 *  Manages the lifecycle of fulfillment orders and their line items.        *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\OrderPipeline;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class FulfillmentService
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
     * Create a new fulfillment order together with its line items.
     *
     * @param int   $order_id
     * @param int   $factory_company_id
     * @param array $items  [ [ 'product_id' => int, 'amount' => int,
     *                          'factory_product_id' => int ], ... ]
     *
     * @return int  fulfillment_id (0 on failure)
     */
    public function createFulfillment($order_id, $factory_company_id, array $items)
    {
        $fulfillment_id = $this->repository->insertFulfillment([
            'order_id'           => (int) $order_id,
            'factory_company_id' => (int) $factory_company_id,
            'status'             => 'pending',
            'shipped_at'         => 0,
            'tracking_number'    => '',
            'created_at'         => TIME,
            'updated_at'         => TIME,
        ]);

        if (empty($fulfillment_id)) {
            return 0;
        }

        foreach ($items as $item) {
            $this->repository->insertFulfillmentItem([
                'fulfillment_id'     => $fulfillment_id,
                'product_id'         => (int) $item['product_id'],
                'amount'             => max(1, (int) $item['amount']),
                'factory_product_id' => isset($item['factory_product_id']) ? (int) $item['factory_product_id'] : 0,
                'status'             => 'pending',
                'created_at'         => TIME,
            ]);
        }

        return $fulfillment_id;
    }

    /**
     * Update the status of a fulfillment order.
     *
     * @param int    $fulfillment_id
     * @param string $status
     * @param array  $extra  Optional extra fields (tracking_number, shipped_at).
     *
     * @return bool
     */
    public function updateStatus($fulfillment_id, $status, array $extra = [])
    {
        $update = [
            'status'     => $status,
            'updated_at' => TIME,
        ];

        if (isset($extra['tracking_number'])) {
            $update['tracking_number'] = $extra['tracking_number'];
        }

        if (isset($extra['shipped_at'])) {
            $update['shipped_at'] = (int) $extra['shipped_at'];
        } elseif ($status === 'shipped') {
            $update['shipped_at'] = TIME;
        }

        return $this->repository->updateFulfillment((int) $fulfillment_id, $update);
    }

    /**
     * Get all fulfillment orders for a given CS-Cart order.
     *
     * @param int $order_id
     *
     * @return array
     */
    public function getByOrder($order_id)
    {
        $fulfillments = $this->repository->getFulfillmentsByOrder((int) $order_id);

        foreach ($fulfillments as &$f) {
            $f['items'] = $this->repository->getFulfillmentItems((int) $f['fulfillment_id']);
        }
        unset($f);

        return $fulfillments;
    }

    /**
     * Get all fulfillment orders assigned to a specific factory.
     *
     * @param int    $factory_company_id
     * @param string $status  Optional status filter.
     *
     * @return array
     */
    public function getByFactory($factory_company_id, $status = '')
    {
        $condition = db_quote('factory_company_id = ?i', (int) $factory_company_id);

        if ($status !== '') {
            $condition .= db_quote(' AND status = ?s', $status);
        }

        $fulfillments = db_get_array(
            'SELECT * FROM ?:pod_fulfillment_orders WHERE ?p ORDER BY created_at DESC',
            $condition
        );

        foreach ($fulfillments as &$f) {
            $f['items'] = $this->repository->getFulfillmentItems((int) $f['fulfillment_id']);
        }
        unset($f);

        return $fulfillments;
    }
}
