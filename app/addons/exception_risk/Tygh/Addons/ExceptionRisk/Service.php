<?php
/*****************************************************************************
 *                                                                           *
 *  Exception & Risk — Service (Main Orchestrator)                           *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                              *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\ExceptionRisk;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Main orchestrator for the Exception & Risk addon.
 *
 * Coordinates exception reporting, classification, cost allocation,
 * resolution workflows, and pool aggregation.
 */
class Service
{
    /** @var Repository */
    protected $repository;

    /** @var ExceptionClassifier */
    protected $classifier;

    /** @var CostAllocator */
    protected $allocator;

    /**
     * @param Repository          $repository
     * @param ExceptionClassifier $classifier
     * @param CostAllocator       $allocator
     */
    public function __construct(
        Repository $repository,
        ExceptionClassifier $classifier,
        CostAllocator $allocator
    ) {
        $this->repository = $repository;
        $this->classifier = $classifier;
        $this->allocator  = $allocator;
    }

    /**
     * Report a new exception for an order.
     *
     * Classifies the exception code, creates the database record, and
     * allocates the cost to the appropriate pool and responsible party.
     *
     * @param int    $order_id  The order that triggered the exception.
     * @param string $category  Optional explicit category override (auto-classified if empty).
     * @param string $code      The exception code (e.g. 'render_failed', 'print_defect').
     * @param array  $context   Additional context data:
     *                          - cost_amount (float)
     *                          - currency_code (string)
     *                          - fulfillment_id (int)
     *                          - company_id (int)
     *                          - description (string)
     *
     * @return int The new exception_id.
     */
    public function reportException($order_id, $category, $code, array $context = [])
    {
        $order_id = (int) $order_id;

        // Classify the exception code.
        $classification = $this->classifier->classify($code);

        // Allow explicit category override.
        $resolved_category = !empty($category) ? $category : $classification['category'];
        $cost_pool         = $classification['cost_pool'];
        $responsible_party = $classification['responsible_party'];

        $cost_amount  = isset($context['cost_amount']) ? (float) $context['cost_amount'] : 0.00;
        $currency     = !empty($context['currency_code']) ? $context['currency_code'] : 'USD';
        $company_id   = !empty($context['company_id']) ? (int) $context['company_id'] : 0;
        $fulfillment  = !empty($context['fulfillment_id']) ? (int) $context['fulfillment_id'] : 0;
        $description  = !empty($context['description']) ? $context['description'] : '';

        // Create the exception record.
        $exception_id = $this->repository->create([
            'order_id'               => $order_id,
            'fulfillment_id'         => $fulfillment,
            'exception_category'     => $resolved_category,
            'exception_code'         => $code,
            'description'            => $description,
            'cost_amount'            => $cost_amount,
            'currency_code'          => $currency,
            'cost_pool'              => $cost_pool,
            'responsible_party'      => $responsible_party,
            'responsible_company_id' => $company_id,
            'resolution_status'      => 'open',
        ]);

        // Allocate the cost to the pool if there is a cost amount.
        if ($cost_amount > 0 && $exception_id > 0) {
            $this->allocator->allocate(
                $exception_id,
                $cost_amount,
                $cost_pool,
                $responsible_party,
                $company_id
            );
        }

        return $exception_id;
    }

    /**
     * Get a paginated, filtered list of exceptions.
     *
     * @param array $params Filter and pagination parameters.
     *                      Supported keys: category, cost_pool, resolution_status,
     *                      responsible_party, responsible_company_id, order_id,
     *                      page, items_per_page.
     *
     * @return array ['exceptions' => [...], 'total' => int]
     */
    public function getExceptions(array $params = [])
    {
        return $this->repository->getList($params);
    }

    /**
     * Get all exceptions for a specific order.
     *
     * @param int $order_id
     *
     * @return array List of exception rows.
     */
    public function getExceptionsByOrder($order_id)
    {
        return $this->repository->findByOrderId((int) $order_id);
    }

    /**
     * Get a single exception by ID.
     *
     * @param int $exception_id
     *
     * @return array Exception row or empty array.
     */
    public function getException($exception_id)
    {
        return $this->repository->findById((int) $exception_id);
    }

    /**
     * Resolve an exception with resolution notes.
     *
     * Marks the exception as resolved, records the resolution timestamp,
     * and stores the resolution notes.
     *
     * @param int    $exception_id
     * @param string $notes        Resolution notes explaining the outcome.
     *
     * @return bool True on success, false if exception not found.
     */
    public function resolveException($exception_id, $notes)
    {
        $exception_id = (int) $exception_id;
        $exception = $this->repository->findById($exception_id);

        if (empty($exception)) {
            return false;
        }

        $now = defined('TIME') ? TIME : time();

        $this->repository->update($exception_id, [
            'resolution_status' => 'resolved',
            'resolution_notes'  => $notes,
            'resolved_at'       => $now,
        ]);

        return true;
    }

    /**
     * Get cost pool summary with aggregated costs per pool.
     *
     * @return array Rows with keys: cost_pool, total_cost, exception_count.
     */
    public function getPoolSummary()
    {
        return $this->repository->getPoolSummary();
    }

    /**
     * Get the classifier instance.
     *
     * @return ExceptionClassifier
     */
    public function getClassifier()
    {
        return $this->classifier;
    }

    /**
     * Get the allocator instance.
     *
     * @return CostAllocator
     */
    public function getAllocator()
    {
        return $this->allocator;
    }
}
