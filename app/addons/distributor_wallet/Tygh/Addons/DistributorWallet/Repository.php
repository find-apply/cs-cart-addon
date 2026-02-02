<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — Repository                                       *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\DistributorWallet;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Database access layer for wallet and transaction tables.
 *
 * All raw SQL lives here so the rest of the addon only talks to
 * Repository or TransactionRecorder.
 */
class Repository
{
    /**
     * Find a wallet by distributor ID.
     *
     * @param int $distributor_id
     *
     * @return array Wallet row or empty array.
     */
    public function findWallet($distributor_id)
    {
        $distributor_id = (int) $distributor_id;

        $wallet = db_get_row(
            'SELECT * FROM ?:pod_distributor_wallets WHERE distributor_id = ?i',
            $distributor_id
        );

        return !empty($wallet) ? $wallet : array();
    }

    /**
     * Create a new wallet for a distributor.
     *
     * @param int    $distributor_id
     * @param string $currency ISO-4217 currency code.
     *
     * @return int Newly created wallet_id.
     */
    public function createWallet($distributor_id, $currency = 'USD')
    {
        $distributor_id = (int) $distributor_id;

        $wallet_id = db_query(
            'INSERT INTO ?:pod_distributor_wallets ?e',
            array(
                'distributor_id' => $distributor_id,
                'balance'        => 0.00,
                'currency_code'  => $currency,
                'status'         => 'active',
                'created_at'     => TIME,
                'updated_at'     => TIME,
            )
        );

        return (int) $wallet_id;
    }

    /**
     * Update the balance of a wallet.
     *
     * NOTE: For atomic operations use the deductor/refunder which employ
     * row-level locking. This method is for non-contended updates only
     * (e.g., admin top-up inside a known-safe flow).
     *
     * @param int   $wallet_id
     * @param float $new_balance
     *
     * @return void
     */
    public function updateBalance($wallet_id, $new_balance)
    {
        $wallet_id   = (int) $wallet_id;
        $new_balance = (float) $new_balance;

        db_query(
            'UPDATE ?:pod_distributor_wallets SET balance = ?d, updated_at = ?i WHERE wallet_id = ?i',
            $new_balance,
            TIME,
            $wallet_id
        );
    }

    /**
     * Find a specific transaction by wallet, order, and type.
     *
     * Useful for duplicate-detection (e.g., prevent double deduction
     * or double refund for the same order).
     *
     * @param int    $wallet_id
     * @param int    $order_id
     * @param string $type Transaction type constant.
     *
     * @return array Transaction row or empty array.
     */
    public function findTransaction($wallet_id, $order_id, $type)
    {
        $wallet_id = (int) $wallet_id;
        $order_id  = (int) $order_id;

        $transaction = db_get_row(
            'SELECT * FROM ?:pod_wallet_transactions '
            . 'WHERE wallet_id = ?i AND order_id = ?i AND transaction_type = ?s '
            . 'ORDER BY transaction_id DESC LIMIT 1',
            $wallet_id,
            $order_id,
            $type
        );

        return !empty($transaction) ? $transaction : array();
    }

    /**
     * Find a wallet by its wallet_id.
     *
     * @param int $wallet_id
     *
     * @return array Wallet row or empty array.
     */
    public function findWalletById($wallet_id)
    {
        $wallet_id = (int) $wallet_id;

        $wallet = db_get_row(
            'SELECT * FROM ?:pod_distributor_wallets WHERE wallet_id = ?i',
            $wallet_id
        );

        return !empty($wallet) ? $wallet : array();
    }

    /**
     * Update wallet status.
     *
     * @param int    $wallet_id
     * @param string $status 'active', 'frozen', 'disabled', etc.
     *
     * @return void
     */
    public function updateWalletStatus($wallet_id, $status)
    {
        $wallet_id = (int) $wallet_id;

        db_query(
            'UPDATE ?:pod_distributor_wallets SET status = ?s, updated_at = ?i WHERE wallet_id = ?i',
            $status,
            TIME,
            $wallet_id
        );
    }

    /**
     * Retrieve wallets with optional filtering and pagination.
     *
     * @param array $params {
     *     @type string $status         Filter by wallet status.
     *     @type int    $page           1-based page number.
     *     @type int    $items_per_page Items per page.
     * }
     *
     * @return array ['wallets' => [...], 'total' => int]
     */
    public function getWallets(array $params = array())
    {
        $condition = '';

        if (!empty($params['status'])) {
            $condition .= db_quote(' AND w.status = ?s', $params['status']);
        }

        if (!empty($params['distributor_id'])) {
            $condition .= db_quote(' AND w.distributor_id = ?i', (int) $params['distributor_id']);
        }

        $items_per_page = !empty($params['items_per_page']) ? (int) $params['items_per_page'] : 20;
        $page           = !empty($params['page']) ? (int) $params['page'] : 1;
        $limit_from     = ($page - 1) * $items_per_page;

        $total = (int) db_get_field(
            'SELECT COUNT(*) FROM ?:pod_distributor_wallets AS w WHERE 1 ?p',
            $condition
        );

        $wallets = db_get_array(
            'SELECT w.*, c.company AS distributor_name '
            . 'FROM ?:pod_distributor_wallets AS w '
            . 'LEFT JOIN ?:companies AS c ON c.company_id = w.distributor_id '
            . 'WHERE 1 ?p '
            . 'ORDER BY w.wallet_id DESC '
            . 'LIMIT ?i, ?i',
            $condition,
            $limit_from,
            $items_per_page
        );

        return array(
            'wallets' => $wallets,
            'total'   => $total,
        );
    }

    /**
     * Count transactions for a wallet.
     *
     * @param int   $wallet_id
     * @param array $params Optional filters (transaction_type, status).
     *
     * @return int
     */
    public function countTransactions($wallet_id, array $params = array())
    {
        $wallet_id = (int) $wallet_id;
        $condition = db_quote(' AND wallet_id = ?i', $wallet_id);

        if (!empty($params['transaction_type'])) {
            $condition .= db_quote(' AND transaction_type = ?s', $params['transaction_type']);
        }

        if (!empty($params['status'])) {
            $condition .= db_quote(' AND status = ?s', $params['status']);
        }

        return (int) db_get_field(
            'SELECT COUNT(*) FROM ?:pod_wallet_transactions WHERE 1 ?p',
            $condition
        );
    }
}
