<?php
/*****************************************************************************
 *                                                                           *
 *  Exception & Risk — ServiceProvider                                       *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                              *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\ExceptionRisk;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Pimple\Container;

/**
 * Registers all exception-risk-related services into CS-Cart's Pimple container.
 */
class ServiceProvider
{
    /**
     * Register services on the application container.
     *
     * @param \Pimple\Container $app CS-Cart application container (Tygh::$app).
     *
     * @return void
     */
    public static function register(Container $app)
    {
        // Repository -- raw database access layer.
        $app['addons.exception_risk.repository'] = function ($app) {
            return new Repository();
        };

        // Classifier -- exception code to category/pool/party mapping.
        $app['addons.exception_risk.classifier'] = function ($app) {
            return new ExceptionClassifier();
        };

        // Allocator -- cost allocation to pools and parties.
        $app['addons.exception_risk.allocator'] = function ($app) {
            return new CostAllocator(
                $app['addons.exception_risk.repository']
            );
        };

        // Main service / orchestrator.
        $app['addons.exception_risk.service'] = function ($app) {
            return new Service(
                $app['addons.exception_risk.repository'],
                $app['addons.exception_risk.classifier'],
                $app['addons.exception_risk.allocator']
            );
        };
    }

    /**
     * Retrieve the main exception risk service from the container.
     *
     * @return \Tygh\Addons\ExceptionRisk\Service
     */
    public static function getService()
    {
        return \Tygh\Tygh::$app['addons.exception_risk.service'];
    }

    /**
     * Retrieve the repository from the container.
     *
     * @return \Tygh\Addons\ExceptionRisk\Repository
     */
    public static function getRepository()
    {
        return \Tygh\Tygh::$app['addons.exception_risk.repository'];
    }

    /**
     * Retrieve the classifier from the container.
     *
     * @return \Tygh\Addons\ExceptionRisk\ExceptionClassifier
     */
    public static function getClassifier()
    {
        return \Tygh\Tygh::$app['addons.exception_risk.classifier'];
    }

    /**
     * Retrieve the cost allocator from the container.
     *
     * @return \Tygh\Addons\ExceptionRisk\CostAllocator
     */
    public static function getAllocator()
    {
        return \Tygh\Tygh::$app['addons.exception_risk.allocator'];
    }
}
