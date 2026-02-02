<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — ServiceProvider                                  *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\DistributorWallet;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Pimple\Container;

/**
 * Registers all wallet-related services into CS-Cart's Pimple container.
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
        // Repository — raw database access layer.
        $app['addons.distributor_wallet.repository'] = function ($app) {
            return new Repository();
        };

        // Transaction recorder.
        $app['addons.distributor_wallet.recorder'] = function ($app) {
            return new TransactionRecorder(
                $app['addons.distributor_wallet.repository']
            );
        };

        // Guard — pre-flight balance check.
        $app['addons.distributor_wallet.guard'] = function ($app) {
            return new WalletGuard(
                $app['addons.distributor_wallet.repository']
            );
        };

        // Deductor — atomic deduction with row-level locking.
        $app['addons.distributor_wallet.deductor'] = function ($app) {
            return new WalletDeductor(
                $app['addons.distributor_wallet.repository'],
                $app['addons.distributor_wallet.recorder']
            );
        };

        // Refunder — atomic reversal.
        $app['addons.distributor_wallet.refunder'] = function ($app) {
            return new WalletRefunder(
                $app['addons.distributor_wallet.repository'],
                $app['addons.distributor_wallet.recorder']
            );
        };

        // Main service / orchestrator.
        $app['addons.distributor_wallet.service'] = function ($app) {
            return new Service(
                $app['addons.distributor_wallet.repository'],
                $app['addons.distributor_wallet.guard'],
                $app['addons.distributor_wallet.deductor'],
                $app['addons.distributor_wallet.refunder'],
                $app['addons.distributor_wallet.recorder']
            );
        };
    }

    /**
     * Retrieve the main wallet service from the container.
     *
     * @return \Tygh\Addons\DistributorWallet\Service
     */
    public static function getService()
    {
        return \Tygh\Tygh::$app['addons.distributor_wallet.service'];
    }

    /**
     * Retrieve the repository from the container.
     *
     * @return \Tygh\Addons\DistributorWallet\Repository
     */
    public static function getRepository()
    {
        return \Tygh\Tygh::$app['addons.distributor_wallet.repository'];
    }

    /**
     * Retrieve the guard from the container.
     *
     * @return \Tygh\Addons\DistributorWallet\WalletGuard
     */
    public static function getGuard()
    {
        return \Tygh\Tygh::$app['addons.distributor_wallet.guard'];
    }

    /**
     * Retrieve the deductor from the container.
     *
     * @return \Tygh\Addons\DistributorWallet\WalletDeductor
     */
    public static function getDeductor()
    {
        return \Tygh\Tygh::$app['addons.distributor_wallet.deductor'];
    }

    /**
     * Retrieve the refunder from the container.
     *
     * @return \Tygh\Addons\DistributorWallet\WalletRefunder
     */
    public static function getRefunder()
    {
        return \Tygh\Tygh::$app['addons.distributor_wallet.refunder'];
    }

    /**
     * Retrieve the transaction recorder from the container.
     *
     * @return \Tygh\Addons\DistributorWallet\TransactionRecorder
     */
    public static function getRecorder()
    {
        return \Tygh\Tygh::$app['addons.distributor_wallet.recorder'];
    }
}
