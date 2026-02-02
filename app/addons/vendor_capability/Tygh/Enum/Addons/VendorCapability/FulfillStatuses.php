<?php

namespace Tygh\Enum\Addons\VendorCapability;

/**
 * Fulfillment status constants for dual-actor orders and factory jobs.
 */
class FulfillStatuses
{
    const WAITING       = 'WAITING';
    const PENDING       = 'pending';
    const IN_PRODUCTION = 'in_production';
    const QUALITY_CHECK = 'quality_check';
    const SHIPPED       = 'shipped';
    const DELIVERED     = 'delivered';
    const CANCELLED     = 'cancelled';
}
