<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — WalletDeductor                                   *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\DistributorWallet;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Enum\Addons\DistributorWallet\TransactionTypes;
use Tygh\Enum\Addons\DistributorWallet\WalletErrorCodes;

/**
 * Atomic wallet deduction with row-level locking.
 *
 * Workflow:
 *   BEGIN TRANSACTION
 *     SELECT balance FROM wallets WHERE wallet_id = ? FOR UPDATE
 *     CHECK balance >= amount
 *     CHECK no duplicate deduction for order_id
 *     UPDATE balance = balance - amount
 *     INSERT transaction (before_balance, amount, after_balance, type='deduction')
 *   COMMIT
 *   On failure: ROLLBACK + INSERT failed transaction record (status='failed')
 */
class WalletDeductor
{
    /** @var Repository */
    protected $repository;

    /** @var TransactionRecorder */
    protected $recorder;

    /**
     * @param Repository          $repository
     * @param TransactionRecorder $recorder
     */
    public function __construct(Repository $repository, TransactionRecorder $recorder)
    {
        $this->repository = $repository;
        $this->recorder   = $recorder;
    }

    /**
     * Perform an atomic deduction.
     *
     * @param int    $wallet_id   Wallet to deduct from.
     * @param int    $order_id    Associated order.
     * @param float  $amount      Positive amount to deduct.
     * @param string $description Human-readable description.
     *
     * @return array Transaction record on success, or array with 'error' key on failure.
     */
    public function deduct($wallet_id, $order_id, $amount, $description = '')
    {
        $wallet_id = (int) $wallet_id;
        $order_id  = (int) $order_id;
        $amount    = (float) $amount;

        if ($amount <= 0) {
            return array('error' => 'Deduction amount must be positive.', 'error_code' => WalletErrorCodes::TRANSACTION_FAILED);
        }

        // --- Begin atomic operation ---
        db_query('START TRANSACTION');

        try {
            // Acquire row-level lock.
            $balance = db_get_field(
                'SELECT balance FROM ?:pod_distributor_wallets WHERE wallet_id = ?i FOR UPDATE',
                $wallet_id
            );

            if ($balance === false || $balance === null) {
                db_query('ROLLBACK');
                $this->recordFailure($wallet_id, $order_id, $amount, 'Wallet not found.', $description);
                return array('error' => 'Wallet not found.', 'error_code' => WalletErrorCodes::WALLET_NOT_FOUND);
            }

            $balance = (float) $balance;

            // Sufficient balance check.
            if ($balance < $amount) {
                db_query('ROLLBACK');
                $this->recordFailure($wallet_id, $order_id, $amount, 'Insufficient balance.', $description);
                return array('error' => 'Insufficient balance.', 'error_code' => WalletErrorCodes::INSUFFICIENT_BALANCE);
            }

            // Duplicate deduction guard.
            $existing = $this->repository->findTransaction($wallet_id, $order_id, TransactionTypes::DEDUCTION);

            if (!empty($existing) && $existing['status'] === 'completed') {
                db_query('ROLLBACK');
                return array('error' => 'Duplicate deduction for this order.', 'error_code' => WalletErrorCodes::DUPLICATE_DEDUCTION);
            }

            // Perform deduction.
            $before_balance = $balance;
            $after_balance  = $balance - $amount;

            db_query(
                'UPDATE ?:pod_distributor_wallets SET balance = ?d, updated_at = ?i WHERE wallet_id = ?i',
                $after_balance,
                TIME,
                $wallet_id
            );

            // Record the transaction inside the same transaction scope.
            $transaction_id = $this->recorder->record(array(
                'wallet_id'        => $wallet_id,
                'order_id'         => $order_id,
                'transaction_type' => TransactionTypes::DEDUCTION,
                'amount'           => $amount,
                'before_balance'   => $before_balance,
                'after_balance'    => $after_balance,
                'currency_code'    => $this->getWalletCurrency($wallet_id),
                'reference_id'     => 'order_' . $order_id,
                'description'      => $description,
                'status'           => 'completed',
            ));

            db_query('COMMIT');

            return array(
                'transaction_id' => $transaction_id,
                'wallet_id'      => $wallet_id,
                'order_id'       => $order_id,
                'amount'         => $amount,
                'before_balance' => $before_balance,
                'after_balance'  => $after_balance,
                'status'         => 'completed',
            );

        } catch (\Exception $e) {
            db_query('ROLLBACK');
            $this->recordFailure($wallet_id, $order_id, $amount, $e->getMessage(), $description);
            return array('error' => 'Transaction failed: ' . $e->getMessage(), 'error_code' => WalletErrorCodes::TRANSACTION_FAILED);
        }
    }

    /**
     * Record a failed transaction for audit purposes.
     *
     * @param int    $wallet_id
     * @param int    $order_id
     * @param float  $amount
     * @param string $error_message
     * @param string $description
     *
     * @return void
     */
    protected function recordFailure($wallet_id, $order_id, $amount, $error_message, $description = '')
    {
        try {
            $this->recorder->record(array(
                'wallet_id'        => $wallet_id,
                'order_id'         => $order_id,
                'transaction_type' => TransactionTypes::DEDUCTION,
                'amount'           => $amount,
                'before_balance'   => 0,
                'after_balance'    => 0,
                'currency_code'    => 'USD',
                'reference_id'     => 'order_' . $order_id,
                'description'      => $description . ' | ERROR: ' . $error_message,
                'status'           => 'failed',
            ));
        } catch (\Exception $e) {
            // Silently fail — we must never break the main flow.
        }
    }

    /**
     * Helper to get wallet currency.
     *
     * @param int $wallet_id
     *
     * @return string
     */
    protected function getWalletCurrency($wallet_id)
    {
        $currency = db_get_field(
            'SELECT currency_code FROM ?:pod_distributor_wallets WHERE wallet_id = ?i',
            $wallet_id
        );

        return !empty($currency) ? $currency : 'USD';
    }
}
