<?php
/*****************************************************************************
 *                                                                           *
 *  Exception & Risk — ExceptionClassifier                                   *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                              *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\ExceptionRisk;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Enum\Addons\ExceptionRisk\ExceptionCategories;
use Tygh\Enum\Addons\ExceptionRisk\CostPools;
use Tygh\Enum\Addons\ExceptionRisk\ResponsibleParties;

/**
 * Classifies exception codes into categories and determines the cost pool
 * and responsible party for each exception type.
 */
class ExceptionClassifier
{
    /**
     * Exception code mapping rules.
     *
     * Each key is an exception code; the value defines the category,
     * cost pool, and responsible party.
     *
     * @var array
     */
    protected $rules = [];

    public function __construct()
    {
        $this->rules = [
            'render_failed' => [
                'category'          => ExceptionCategories::PRODUCTION,
                'cost_pool'         => CostPools::PLATFORM_RISK_POOL,
                'responsible_party' => ResponsibleParties::PLATFORM,
            ],
            'print_defect' => [
                'category'          => ExceptionCategories::PRODUCTION,
                'cost_pool'         => CostPools::FACTORY_LOSS_POOL,
                'responsible_party' => ResponsibleParties::FACTORY,
            ],
            'customer_rework' => [
                'category'          => ExceptionCategories::FULFILLMENT,
                'cost_pool'         => CostPools::DISTRIBUTOR_REWORK_POOL,
                'responsible_party' => ResponsibleParties::DISTRIBUTOR,
            ],
            'shipping_damage' => [
                'category'          => ExceptionCategories::LOGISTICS,
                'cost_pool'         => CostPools::LOGISTICS_POOL,
                'responsible_party' => ResponsibleParties::CARRIER,
            ],
            'wrong_item' => [
                'category'          => ExceptionCategories::FULFILLMENT,
                'cost_pool'         => CostPools::FACTORY_LOSS_POOL,
                'responsible_party' => ResponsibleParties::FACTORY,
            ],
            'design_error' => [
                'category'          => ExceptionCategories::DESIGN,
                'cost_pool'         => CostPools::PLATFORM_RISK_POOL,
                'responsible_party' => ResponsibleParties::PLATFORM,
            ],
            'payment_failed' => [
                'category'          => ExceptionCategories::FINANCIAL,
                'cost_pool'         => CostPools::PLATFORM_RISK_POOL,
                'responsible_party' => ResponsibleParties::PLATFORM,
            ],
            'address_invalid' => [
                'category'          => ExceptionCategories::FULFILLMENT,
                'cost_pool'         => CostPools::DISTRIBUTOR_REWORK_POOL,
                'responsible_party' => ResponsibleParties::DISTRIBUTOR,
            ],
        ];
    }

    /**
     * Classify an exception code into its category, cost pool, and responsible party.
     *
     * If the code is unknown, falls back to production / platform_risk_pool / platform.
     *
     * @param string $code The exception code (e.g. 'render_failed', 'print_defect').
     *
     * @return array ['category' => string, 'cost_pool' => string, 'responsible_party' => string]
     */
    public function classify($code)
    {
        if (isset($this->rules[$code])) {
            return $this->rules[$code];
        }

        // Default fallback for unknown exception codes.
        return [
            'category'          => ExceptionCategories::PRODUCTION,
            'cost_pool'         => CostPools::PLATFORM_RISK_POOL,
            'responsible_party' => ResponsibleParties::PLATFORM,
        ];
    }

    /**
     * Get all known exception codes.
     *
     * @return array List of valid exception code strings.
     */
    public function getKnownCodes()
    {
        return array_keys($this->rules);
    }

    /**
     * Check if a given code is a known exception code.
     *
     * @param string $code
     *
     * @return bool
     */
    public function isKnownCode($code)
    {
        return isset($this->rules[$code]);
    }
}
