<?php
/*****************************************************************************
 *                                                                           *
 *  Exception & Risk — CostPools Enum                                        *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                              *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Enum\Addons\ExceptionRisk;

/**
 * Constants for cost pool identifiers used in exception cost allocation.
 */
class CostPools
{
    const PLATFORM_RISK_POOL       = 'platform_risk_pool';
    const FACTORY_LOSS_POOL        = 'factory_loss_pool';
    const DISTRIBUTOR_REWORK_POOL  = 'distributor_rework_pool';
    const LOGISTICS_POOL           = 'logistics_pool';
}
