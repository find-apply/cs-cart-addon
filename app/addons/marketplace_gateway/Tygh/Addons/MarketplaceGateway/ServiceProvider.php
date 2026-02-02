<?php
/*****************************************************************************
 *                                                                           *
 *  ServiceProvider — Registers all MarketplaceGateway services into the     *
 *  application container.                                                   *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\MarketplaceGateway;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\MarketplaceGateway\Webhook\WebhookValidator;
use Tygh\Addons\MarketplaceGateway\Webhook\IdempotencyChecker;
use Tygh\Addons\MarketplaceGateway\Webhook\SkuMapper;
use Tygh\Addons\MarketplaceGateway\Webhook\AddressNormalizer;
use Tygh\Tygh;

class ServiceProvider
{
    /**
     * Register all services into the Tygh application container.
     *
     * @return void
     */
    public static function register()
    {
        $app = Tygh::$app;

        // Repository — DB access for webhook_logs and idempotency_cache
        $app['addons.marketplace_gateway.repository'] = static function () {
            return new Repository();
        };

        // Webhook HMAC Validator
        $app['addons.marketplace_gateway.validator'] = static function () {
            return new WebhookValidator();
        };

        // Idempotency Checker
        $app['addons.marketplace_gateway.idempotency'] = static function () use ($app) {
            return new IdempotencyChecker(
                $app['addons.marketplace_gateway.repository']
            );
        };

        // SKU Mapper — maps external platform SKUs to internal product_ids
        $app['addons.marketplace_gateway.sku_mapper'] = static function () {
            return new SkuMapper();
        };

        // Address Normalizer — converts platform-specific addresses to CS-Cart format
        $app['addons.marketplace_gateway.address_normalizer'] = static function () {
            return new AddressNormalizer();
        };

        // Main Service — orchestrates the full webhook handling flow
        $app['addons.marketplace_gateway.service'] = static function () use ($app) {
            return new Service(
                $app['addons.marketplace_gateway.repository'],
                $app['addons.marketplace_gateway.validator'],
                $app['addons.marketplace_gateway.idempotency'],
                $app['addons.marketplace_gateway.sku_mapper'],
                $app['addons.marketplace_gateway.address_normalizer']
            );
        };
    }

    /**
     * Retrieve the main service from the container.
     *
     * @return Service
     */
    public static function getService()
    {
        return Tygh::$app['addons.marketplace_gateway.service'];
    }

    /**
     * Retrieve the repository from the container.
     *
     * @return Repository
     */
    public static function getRepository()
    {
        return Tygh::$app['addons.marketplace_gateway.repository'];
    }

    /**
     * Retrieve the validator from the container.
     *
     * @return WebhookValidator
     */
    public static function getValidator()
    {
        return Tygh::$app['addons.marketplace_gateway.validator'];
    }

    /**
     * Retrieve the idempotency checker from the container.
     *
     * @return IdempotencyChecker
     */
    public static function getIdempotency()
    {
        return Tygh::$app['addons.marketplace_gateway.idempotency'];
    }
}
