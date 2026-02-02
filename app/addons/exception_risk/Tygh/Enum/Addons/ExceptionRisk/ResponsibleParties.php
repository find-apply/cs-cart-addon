<?php
/*****************************************************************************
 *                                                                           *
 *  Exception & Risk — ResponsibleParties Enum                               *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                              *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Enum\Addons\ExceptionRisk;

/**
 * Constants identifying the party responsible for an exception cost.
 */
class ResponsibleParties
{
    const PLATFORM    = 'platform';
    const FACTORY     = 'factory';
    const DISTRIBUTOR = 'distributor';
    const CARRIER     = 'carrier';
    const CUSTOMER    = 'customer';
}
