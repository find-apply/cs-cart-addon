<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — WalletErrorCodes Enum                            *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Enum\Addons\DistributorWallet;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Error code constants returned by wallet operations.
 */
class WalletErrorCodes
{
    /** The wallet does not have enough balance to cover the requested amount. */
    const INSUFFICIENT_BALANCE = 'insufficient_balance';

    /** A completed transaction of the same type already exists for this order. */
    const DUPLICATE_DEDUCTION = 'duplicate_deduction';

    /** No wallet record was found for the given distributor. */
    const WALLET_NOT_FOUND = 'wallet_not_found';

    /** The wallet is frozen and cannot process transactions. */
    const WALLET_FROZEN = 'wallet_frozen';

    /** A generic / unexpected failure during the transaction. */
    const TRANSACTION_FAILED = 'transaction_failed';

    /**
     * Return all error codes.
     *
     * @return array
     */
    public static function getAll()
    {
        return array(
            self::INSUFFICIENT_BALANCE,
            self::DUPLICATE_DEDUCTION,
            self::WALLET_NOT_FOUND,
            self::WALLET_FROZEN,
            self::TRANSACTION_FAILED,
        );
    }
}
