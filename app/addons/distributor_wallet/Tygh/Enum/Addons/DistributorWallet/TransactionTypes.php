<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — TransactionTypes Enum                            *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Enum\Addons\DistributorWallet;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Constants for wallet transaction types.
 */
class TransactionTypes
{
    /** Manual or automated credit to the wallet. */
    const TOPUP = 'topup';

    /** Deduction when an order is placed. */
    const DEDUCTION = 'deduction';

    /** Reversal / refund when an order is cancelled. */
    const REFUND = 'refund';

    /** Temporary hold on funds (reserved for future use). */
    const FREEZE = 'freeze';

    /** Release of previously frozen funds (reserved for future use). */
    const UNFREEZE = 'unfreeze';

    /**
     * Return all valid types as an array.
     *
     * @return array
     */
    public static function getAll()
    {
        return array(
            self::TOPUP,
            self::DEDUCTION,
            self::REFUND,
            self::FREEZE,
            self::UNFREEZE,
        );
    }
}
