<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — WalletGuard                                      *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\DistributorWallet;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Non-locking pre-flight checks for wallet operations.
 *
 * This guard is used before entering the locked deduction path to
 * provide fast feedback when the balance is clearly insufficient.
 * It does NOT guarantee the balance will still be available at
 * transaction time — the deductor handles that atomically.
 */
class WalletGuard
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
     * Check whether the distributor can afford the requested amount.
     *
     * This is a non-locking read. The actual enforcement happens inside
     * WalletDeductor with SELECT ... FOR UPDATE.
     *
     * @param int   $distributor_id
     * @param float $amount
     *
     * @return bool True if the current balance >= $amount.
     */
    public function canAfford($distributor_id, $amount)
    {
        $distributor_id = (int) $distributor_id;
        $amount         = (float) $amount;

        if ($amount <= 0) {
            return true;
        }

        $wallet = $this->repository->findWallet($distributor_id);

        if (empty($wallet)) {
            return false;
        }

        if ($wallet['status'] !== 'active') {
            return false;
        }

        return ((float) $wallet['balance'] >= $amount);
    }
}
