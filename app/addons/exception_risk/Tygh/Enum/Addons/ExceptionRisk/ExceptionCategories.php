<?php
/*****************************************************************************
 *                                                                           *
 *  Exception & Risk — ExceptionCategories Enum                              *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                              *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Enum\Addons\ExceptionRisk;

/**
 * Constants for exception category classification.
 */
class ExceptionCategories
{
    const PRODUCTION  = 'production';
    const FULFILLMENT = 'fulfillment';
    const LOGISTICS   = 'logistics';
    const DESIGN      = 'design';
    const FINANCIAL   = 'financial';
}
