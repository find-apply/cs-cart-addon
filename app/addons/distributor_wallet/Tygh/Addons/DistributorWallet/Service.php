<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — Service (Main Orchestrator)                      *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\DistributorWallet;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Enum\Addons\DistributorWallet\TransactionTypes;
use Tygh\Enum\Addons\DistributorWallet\WalletErrorCodes;

/**
 * High-level wallet operations. Delegates to specialised collaborators
 * for guarding, deducting, refunding, and recording.
 */
class Service
{
    /** @var Repository */
    protected $repository;

    /** @var WalletGuard */
    protected $guard;

    /** @var WalletDeductor */
    protected $deductor;

    /** @var WalletRefunder */
    protected $refunder;

    /** @var TransactionRecorder */
    protected $recorder;

    /**
     * @param Repository          $repository
     * @param WalletGuard         $guard
     * @param WalletDeductor      $deductor
     * @param WalletRefunder      $refunder
     * @param TransactionRecorder $recorder
     */
    public function __construct(
        Repository $repository,
        WalletGuard $guard,
        WalletDeductor $deductor,
        WalletRefunder $refunder,
        TransactionRecorder $recorder
    ) {
        $this->repository = $repository;
        $this->guard      = $guard;
        $this->deductor   = $deductor;
        $this->refunder   = $refunder;
        $this->recorder   = $recorder;
    }

    /**
     * Get full wallet record for a distributor.
     *
     * @param int $distributor_id
     *
     * @return array Wallet row or empty array.
     */
    public function getWallet($distributor_id)
    {
        return $this->repository->findWallet((int) $distributor_id);
    }

    /**
     * Ensure a wallet exists for the given distributor; create one if absent.
     *
     * @param int    $distributor_id
     * @param string $currency ISO-4217 currency code.
     *
     * @return int wallet_id
     */
    public function ensureWallet($distributor_id, $currency = 'USD')
    {
        $distributor_id = (int) $distributor_id;
        $wallet = $this->repository->findWallet($distributor_id);

        if (!empty($wallet['wallet_id'])) {
            return (int) $wallet['wallet_id'];
        }

        return $this->repository->createWallet($distributor_id, $currency);
    }

    /**
     * Get current balance for a distributor.
     *
     * @param int $distributor_id
     *
     * @return float Current balance (0.00 if wallet does not exist).
     */
    public function getBalance($distributor_id)
    {
        $wallet = $this->repository->findWallet((int) $distributor_id);

        if (empty($wallet)) {
            return 0.00;
        }

        return (float) $wallet['balance'];
    }

    /**
     * Add funds to a distributor's wallet (manual top-up).
     *
     * @param int    $distributor_id
     * @param float  $amount  Positive amount to credit.
     * @param string $reference External reference (e.g., invoice number).
     *
     * @return bool True on success, false on failure.
     */
    public function topUp($distributor_id, $amount, $reference = '')
    {
        $distributor_id = (int) $distributor_id;
        $amount         = (float) $amount;

        if ($amount <= 0) {
            return false;
        }

        $wallet_id = $this->ensureWallet($distributor_id);
        $wallet    = $this->repository->findWallet($distributor_id);

        if (empty($wallet)) {
            return false;
        }

        $before_balance = (float) $wallet['balance'];
        $after_balance  = $before_balance + $amount;

        $this->repository->updateBalance($wallet_id, $after_balance);

        $this->recorder->record(array(
            'wallet_id'      => $wallet_id,
            'order_id'       => 0,
            'transaction_type' => TransactionTypes::TOPUP,
            'amount'         => $amount,
            'before_balance' => $before_balance,
            'after_balance'  => $after_balance,
            'currency_code'  => !empty($wallet['currency_code']) ? $wallet['currency_code'] : 'USD',
            'reference_id'   => $reference,
            'description'    => 'Manual wallet top-up',
            'status'         => 'completed',
        ));

        return true;
    }

    /**
     * Deduct funds for an order.
     *
     * Performs a pre-flight balance check then delegates to the atomic
     * deductor for the actual row-locked operation.
     *
     * @param int   $distributor_id
     * @param int   $order_id
     * @param float $amount
     *
     * @return bool True on success, false on failure.
     */
    public function deductForOrder($distributor_id, $order_id, $amount)
    {
        $distributor_id = (int) $distributor_id;
        $order_id       = (int) $order_id;
        $amount         = (float) $amount;

        if ($amount <= 0 || $order_id <= 0) {
            return false;
        }

        $wallet_id = $this->ensureWallet($distributor_id);

        // Pre-flight guard (non-locking).
        if (!$this->guard->canAfford($distributor_id, $amount)) {
            fn_set_notification('W', __('warning'), __('distributor_wallet.insufficient_balance'));
            return false;
        }

        $result = $this->deductor->deduct($wallet_id, $order_id, $amount, 'Order #' . $order_id . ' deduction');

        if (!empty($result['error'])) {
            fn_set_notification('E', __('error'), $result['error']);
            return false;
        }

        return true;
    }

    /**
     * Refund funds for an order (e.g., after cancellation).
     *
     * @param int   $distributor_id
     * @param int   $order_id
     * @param float $amount
     *
     * @return bool True on success, false on failure.
     */
    public function refundForOrder($distributor_id, $order_id, $amount)
    {
        $distributor_id = (int) $distributor_id;
        $order_id       = (int) $order_id;
        $amount         = (float) $amount;

        if ($amount <= 0 || $order_id <= 0) {
            return false;
        }

        $wallet = $this->repository->findWallet($distributor_id);

        if (empty($wallet['wallet_id'])) {
            // No wallet — nothing to refund into.
            return false;
        }

        $wallet_id = (int) $wallet['wallet_id'];

        $result = $this->refunder->refund($wallet_id, $order_id, $amount, 'Order #' . $order_id . ' refund');

        if (!empty($result['error'])) {
            fn_set_notification('E', __('error'), $result['error']);
            return false;
        }

        return true;
    }
}
