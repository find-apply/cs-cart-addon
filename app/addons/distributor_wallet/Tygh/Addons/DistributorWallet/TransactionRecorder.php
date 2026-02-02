<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — TransactionRecorder                              *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\DistributorWallet;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Logs every wallet transaction attempt (successful or failed)
 * into the pod_wallet_transactions table.
 */
class TransactionRecorder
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
     * Record a single transaction row.
     *
     * @param array $data {
     *     @type int    $wallet_id
     *     @type int    $order_id
     *     @type string $transaction_type  One of TransactionTypes constants.
     *     @type float  $amount
     *     @type float  $before_balance
     *     @type float  $after_balance
     *     @type string $currency_code
     *     @type string $reference_id
     *     @type string $description
     *     @type string $status           'completed' | 'failed' | 'pending'
     * }
     *
     * @return int Inserted transaction_id.
     */
    public function record(array $data)
    {
        $row = array(
            'wallet_id'        => isset($data['wallet_id'])        ? (int) $data['wallet_id']        : 0,
            'order_id'         => isset($data['order_id'])         ? (int) $data['order_id']          : 0,
            'transaction_type' => isset($data['transaction_type']) ? $data['transaction_type']         : '',
            'amount'           => isset($data['amount'])           ? (float) $data['amount']           : 0.00,
            'before_balance'   => isset($data['before_balance'])   ? (float) $data['before_balance']   : 0.00,
            'after_balance'    => isset($data['after_balance'])    ? (float) $data['after_balance']    : 0.00,
            'currency_code'    => isset($data['currency_code'])    ? $data['currency_code']            : 'USD',
            'reference_id'     => isset($data['reference_id'])     ? $data['reference_id']             : '',
            'description'      => isset($data['description'])      ? $data['description']              : '',
            'status'           => isset($data['status'])           ? $data['status']                   : 'completed',
            'created_at'       => TIME,
        );

        $transaction_id = db_query('INSERT INTO ?:pod_wallet_transactions ?e', $row);

        return (int) $transaction_id;
    }

    /**
     * Retrieve transactions for a wallet, with optional filters.
     *
     * @param int   $wallet_id
     * @param array $params {
     *     @type string $transaction_type  Filter by type.
     *     @type string $status            Filter by status.
     *     @type int    $order_id          Filter by order.
     *     @type int    $page              Pagination page (1-based).
     *     @type int    $items_per_page    Items per page.
     *     @type string $sort_by           Column to sort by.
     *     @type string $sort_order        'asc' or 'desc'.
     * }
     *
     * @return array List of transaction rows.
     */
    public function getTransactions($wallet_id, array $params = array())
    {
        $wallet_id = (int) $wallet_id;

        $condition = db_quote(' AND wallet_id = ?i', $wallet_id);

        if (!empty($params['transaction_type'])) {
            $condition .= db_quote(' AND transaction_type = ?s', $params['transaction_type']);
        }

        if (!empty($params['status'])) {
            $condition .= db_quote(' AND status = ?s', $params['status']);
        }

        if (!empty($params['order_id'])) {
            $condition .= db_quote(' AND order_id = ?i', (int) $params['order_id']);
        }

        $sort_by    = !empty($params['sort_by']) ? $params['sort_by'] : 'created_at';
        $sort_order = (!empty($params['sort_order']) && strtolower($params['sort_order']) === 'asc') ? 'ASC' : 'DESC';

        // Whitelist sortable columns.
        $allowed_sort = array('transaction_id', 'created_at', 'amount', 'transaction_type', 'status');
        if (!in_array($sort_by, $allowed_sort, true)) {
            $sort_by = 'created_at';
        }

        $items_per_page = !empty($params['items_per_page']) ? (int) $params['items_per_page'] : 20;
        $page           = !empty($params['page']) ? (int) $params['page'] : 1;
        $limit_from     = ($page - 1) * $items_per_page;

        $transactions = db_get_array(
            'SELECT * FROM ?:pod_wallet_transactions WHERE 1 ?p ORDER BY ' . $sort_by . ' ' . $sort_order . ' LIMIT ?i, ?i',
            $condition,
            $limit_from,
            $items_per_page
        );

        return $transactions;
    }

    /**
     * Get all transactions for a specific order across all wallets.
     *
     * @param int $order_id
     *
     * @return array
     */
    public function getTransactionsByOrder($order_id)
    {
        $order_id = (int) $order_id;

        return db_get_array(
            'SELECT * FROM ?:pod_wallet_transactions WHERE order_id = ?i ORDER BY created_at DESC',
            $order_id
        );
    }
}
