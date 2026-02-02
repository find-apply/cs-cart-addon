<?php
/*****************************************************************************
 *                                                                           *
 *  order_pipeline :: ServiceProvider                                        *
 *  Registers addon services in the Tygh application container.              *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\OrderPipeline;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\OrderPipeline\StateMachine\PipelineStateMachine;
use Tygh\Registry;

class ServiceProvider
{
    /** @var bool */
    private static $registered = false;

    /**
     * Register all services provided by the addon.
     *
     * @return void
     */
    public static function register()
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

        $app = \Tygh::$app;

        // Repository — raw DB access for pipeline tables
        $app['addons.order_pipeline.repository'] = function () {
            return new Repository();
        };

        // State Machine
        $app['addons.order_pipeline.state_machine'] = function () {
            return new PipelineStateMachine();
        };

        // Fulfillment Service
        $app['addons.order_pipeline.fulfillment'] = function ($app) {
            return new FulfillmentService(
                $app['addons.order_pipeline.repository']
            );
        };

        // Snapshot Service
        $app['addons.order_pipeline.snapshot'] = function ($app) {
            return new SnapshotService(
                $app['addons.order_pipeline.repository']
            );
        };

        // Main Service (orchestrator)
        $app['addons.order_pipeline.service'] = function ($app) {
            return new Service(
                $app['addons.order_pipeline.repository'],
                $app['addons.order_pipeline.state_machine'],
                $app['addons.order_pipeline.fulfillment'],
                $app['addons.order_pipeline.snapshot']
            );
        };
    }

    /**
     * @return \Tygh\Addons\OrderPipeline\Service
     */
    public static function getService()
    {
        return \Tygh::$app['addons.order_pipeline.service'];
    }

    /**
     * @return \Tygh\Addons\OrderPipeline\StateMachine\PipelineStateMachine
     */
    public static function getStateMachine()
    {
        return \Tygh::$app['addons.order_pipeline.state_machine'];
    }

    /**
     * @return \Tygh\Addons\OrderPipeline\FulfillmentService
     */
    public static function getFulfillmentService()
    {
        return \Tygh::$app['addons.order_pipeline.fulfillment'];
    }

    /**
     * @return \Tygh\Addons\OrderPipeline\SnapshotService
     */
    public static function getSnapshotService()
    {
        return \Tygh::$app['addons.order_pipeline.snapshot'];
    }

    /**
     * @return \Tygh\Addons\OrderPipeline\Repository
     */
    public static function getRepository()
    {
        return \Tygh::$app['addons.order_pipeline.repository'];
    }
}
