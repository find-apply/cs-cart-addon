<?php
/*****************************************************************************
 *                                                                           *
 *  Exception & Risk — CostAllocator                                         *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                              *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\ExceptionRisk;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Allocates costs to the appropriate pool and responsible party.
 *
 * Updates the exception record with cost, pool, and party information
 * and provides aggregation queries for pool balances and company exposure.
 */
class CostAllocator
{
    /** @var Repository */
    protected $repository;

    /**
     * @param Repository $repository
     */
    public function __construct(Repository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Allocate a cost to an exception record.
     *
     * Updates the exception with the cost amount, pool assignment,
     * responsible party, and company ID.
     *
     * @param int    $exception_id The exception to allocate costs to.
     * @param float  $amount       The cost amount to allocate.
     * @param string $pool         The cost pool identifier.
     * @param string $party        The responsible party identifier.
     * @param int    $company_id   The responsible company ID.
     *
     * @return void
     */
    public function allocate($exception_id, $amount, $pool, $party, $company_id)
    {
        $this->repository->update((int) $exception_id, [
            'cost_amount'            => (float) $amount,
            'cost_pool'              => $pool,
            'responsible_party'      => $party,
            'responsible_company_id' => (int) $company_id,
        ]);
    }

    /**
     * Get the total balance (sum of costs) for a given pool.
     *
     * @param string $pool Cost pool identifier.
     *
     * @return float Total cost in the pool.
     */
    public function getPoolBalance($pool)
    {
        return $this->repository->getPoolTotal($pool);
    }

    /**
     * Get the total unresolved cost exposure for a company.
     *
     * @param int $company_id
     *
     * @return float Total unresolved cost attributed to the company.
     */
    public function getCompanyExposure($company_id)
    {
        return $this->repository->getCompanyExposure((int) $company_id);
    }
}
