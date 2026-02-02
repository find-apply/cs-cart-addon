<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: PipelineStates                                         *
 *  Constants for all pipeline states.                                       *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Enum\Addons\OrderPipeline;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class PipelineStates
{
    const CREATED              = 'created';
    const INVENTORY_CONFIRMED  = 'inventory_confirmed';
    const PAYMENT_PENDING      = 'payment_pending';
    const ORDER_READY          = 'order_ready';
    const IN_PRODUCTION        = 'in_production';
    const QUALITY_CHECK        = 'quality_check';
    const SHIPPING             = 'shipping';
    const DELIVERED            = 'delivered';
    const FAILED               = 'failed';
    const CANCELLED            = 'cancelled';

    /**
     * Return all valid states.
     *
     * @return array
     */
    public static function getAll()
    {
        return [
            self::CREATED,
            self::INVENTORY_CONFIRMED,
            self::PAYMENT_PENDING,
            self::ORDER_READY,
            self::IN_PRODUCTION,
            self::QUALITY_CHECK,
            self::SHIPPING,
            self::DELIVERED,
            self::FAILED,
            self::CANCELLED,
        ];
    }

    /**
     * Return terminal (final) states.
     *
     * @return array
     */
    public static function getTerminal()
    {
        return [
            self::DELIVERED,
            self::FAILED,
            self::CANCELLED,
        ];
    }

    /**
     * Check whether a state string is valid.
     *
     * @param string $state
     *
     * @return bool
     */
    public static function isValid($state)
    {
        return in_array($state, self::getAll(), true);
    }
}
