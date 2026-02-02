<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: ProductionStatuses                                     *
 *  Constants for production / fulfillment statuses.                         *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Enum\Addons\OrderPipeline;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class ProductionStatuses
{
    const PENDING       = 'pending';
    const IN_PRODUCTION = 'in_production';
    const QUALITY_CHECK = 'quality_check';
    const SHIPPED       = 'shipped';
    const DELIVERED     = 'delivered';

    /**
     * Return all valid production statuses.
     *
     * @return array
     */
    public static function getAll()
    {
        return [
            self::PENDING,
            self::IN_PRODUCTION,
            self::QUALITY_CHECK,
            self::SHIPPED,
            self::DELIVERED,
        ];
    }

    /**
     * Check whether a status string is valid.
     *
     * @param string $status
     *
     * @return bool
     */
    public static function isValid($status)
    {
        return in_array($status, self::getAll(), true);
    }
}
