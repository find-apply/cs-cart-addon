<?php
/*****************************************************************************
 *                                                                           *
 *  Exception & Risk — Repository                                            *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                              *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\ExceptionRisk;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Database access layer for the pod_exception_costs table.
 */
class Repository
{
    /**
     * Insert a new exception record.
     *
     * @param array $data Exception data to insert.
     *
     * @return int The new exception_id.
     */
    public function create(array $data)
    {
        $now = defined('TIME') ? TIME : time();

        $data['created_at'] = !empty($data['created_at']) ? (int) $data['created_at'] : $now;
        $data['updated_at'] = !empty($data['updated_at']) ? (int) $data['updated_at'] : $now;

        if (empty($data['resolution_status'])) {
            $data['resolution_status'] = 'open';
        }

        $exception_id = db_query('INSERT INTO ?:pod_exception_costs ?e', $data);

        return (int) $exception_id;
    }

    /**
     * Find a single exception by ID.
     *
     * @param int $exception_id
     *
     * @return array Exception row or empty array.
     */
    public function findById($exception_id)
    {
        $row = db_get_row(
            'SELECT * FROM ?:pod_exception_costs WHERE exception_id = ?i',
            (int) $exception_id
        );

        return !empty($row) ? $row : [];
    }

    /**
     * Find all exceptions for a given order.
     *
     * @param int $order_id
     *
     * @return array List of exception rows.
     */
    public function findByOrderId($order_id)
    {
        return db_get_array(
            'SELECT * FROM ?:pod_exception_costs WHERE order_id = ?i ORDER BY created_at DESC',
            (int) $order_id
        );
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
    public function getList(array $params = [])
    {
        $conditions = [];

        if (!empty($params['category'])) {
            $conditions[] = db_quote('exception_category = ?s', $params['category']);
        }

        if (!empty($params['cost_pool'])) {
            $conditions[] = db_quote('cost_pool = ?s', $params['cost_pool']);
        }

        if (!empty($params['resolution_status'])) {
            $conditions[] = db_quote('resolution_status = ?s', $params['resolution_status']);
        }

        if (!empty($params['responsible_party'])) {
            $conditions[] = db_quote('responsible_party = ?s', $params['responsible_party']);
        }

        if (!empty($params['responsible_company_id'])) {
            $conditions[] = db_quote('responsible_company_id = ?i', (int) $params['responsible_company_id']);
        }

        if (!empty($params['order_id'])) {
            $conditions[] = db_quote('order_id = ?i', (int) $params['order_id']);
        }

        $where = '';
        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        $total = (int) db_get_field(
            'SELECT COUNT(*) FROM ?:pod_exception_costs ' . $where
        );

        $items_per_page = !empty($params['items_per_page']) ? (int) $params['items_per_page'] : 20;
        $page = !empty($params['page']) ? (int) $params['page'] : 1;
        $offset = ($page - 1) * $items_per_page;

        $exceptions = db_get_array(
            'SELECT * FROM ?:pod_exception_costs ' . $where
            . ' ORDER BY created_at DESC LIMIT ?i, ?i',
            $offset,
            $items_per_page
        );

        return [
            'exceptions' => $exceptions,
            'total'      => $total,
        ];
    }

    /**
     * Update an exception record.
     *
     * @param int   $exception_id
     * @param array $data Fields to update.
     *
     * @return bool True on success.
     */
    public function update($exception_id, array $data)
    {
        $now = defined('TIME') ? TIME : time();
        $data['updated_at'] = $now;

        db_query(
            'UPDATE ?:pod_exception_costs SET ?u WHERE exception_id = ?i',
            $data,
            (int) $exception_id
        );

        return true;
    }

    /**
     * Aggregate total costs grouped by cost_pool.
     *
     * @return array Rows with keys: cost_pool, total_cost, exception_count.
     */
    public function getPoolSummary()
    {
        return db_get_array(
            'SELECT cost_pool, '
            . 'SUM(cost_amount) AS total_cost, '
            . 'COUNT(*) AS exception_count '
            . 'FROM ?:pod_exception_costs '
            . 'GROUP BY cost_pool '
            . 'ORDER BY total_cost DESC'
        );
    }

    /**
     * Get the total cost amount for a given pool.
     *
     * @param string $pool Cost pool identifier.
     *
     * @return float Total cost.
     */
    public function getPoolTotal($pool)
    {
        $total = db_get_field(
            'SELECT IFNULL(SUM(cost_amount), 0) FROM ?:pod_exception_costs WHERE cost_pool = ?s',
            $pool
        );

        return (float) $total;
    }

    /**
     * Get the total cost exposure for a given company.
     *
     * @param int $company_id
     *
     * @return float Total cost attributed to the company.
     */
    public function getCompanyExposure($company_id)
    {
        $total = db_get_field(
            'SELECT IFNULL(SUM(cost_amount), 0) FROM ?:pod_exception_costs '
            . 'WHERE responsible_company_id = ?i AND resolution_status != ?s',
            (int) $company_id,
            'resolved'
        );

        return (float) $total;
    }
}
