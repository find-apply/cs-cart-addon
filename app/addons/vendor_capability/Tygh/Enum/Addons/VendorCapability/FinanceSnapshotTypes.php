<?php

namespace Tygh\Enum\Addons\VendorCapability;

/**
 * Finance snapshot event types (immutable, event-driven).
 */
class FinanceSnapshotTypes
{
    const CREATED   = 'created';
    const LOCKED    = 'locked';
    const SHIPPED   = 'shipped';
    const DELIVERED = 'delivered';
    const CANCELLED = 'cancelled';
    const DISPUTE   = 'dispute';
}
