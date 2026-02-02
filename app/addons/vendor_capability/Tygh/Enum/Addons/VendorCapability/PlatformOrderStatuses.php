<?php

namespace Tygh\Enum\Addons\VendorCapability;

/**
 * Platform order lifecycle statuses (Api2Cart four-layer model).
 */
class PlatformOrderStatuses
{
    const IMPORTED        = 'imported';
    const SPLIT           = 'split';
    const LOCKED          = 'locked';
    const IN_PRODUCTION   = 'in_production';
    const SHIPPED         = 'shipped';
    const DELIVERED       = 'delivered';
    const CANCELLED       = 'cancelled';
    const PLATFORM_HOLD   = 'platform_hold';
    const PLATFORM_DISPUTE = 'platform_dispute';
}
