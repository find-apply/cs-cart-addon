<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - ServiceProvider                                   *
 *  Registers all addon services into the Pimple container.               *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Tygh;
use Tygh\Addons\ListingAssistant\Ai\LlmClient;
use Tygh\Addons\ListingAssistant\Ai\PromptBuilder;
use Tygh\Addons\ListingAssistant\Ai\ResponseParser;
use Tygh\Addons\ListingAssistant\Generator\TitleGenerator;
use Tygh\Addons\ListingAssistant\Generator\DescriptionGenerator;
use Tygh\Addons\ListingAssistant\Generator\TagGenerator;
use Tygh\Addons\ListingAssistant\Generator\VariantDeriver;
use Tygh\Addons\ListingAssistant\Generator\CategoryRecommender;
use Tygh\Addons\ListingAssistant\Compliance\ComplianceChecker;
use Tygh\Addons\ListingAssistant\Compliance\PlatformRules;
use Tygh\Addons\ListingAssistant\Export\ClipboardFormatter;
use Tygh\Addons\ListingAssistant\Export\ZipBundler;
use Tygh\Addons\ListingAssistant\Export\ShopifyCsvExporter;
use Tygh\Addons\ListingAssistant\Export\EtsyCsvExporter;
use Tygh\Addons\ListingAssistant\Export\WooCsvExporter;

class ServiceProvider
{
    /**
     * Register all listing_assistant services in Tygh::$app container.
     *
     * @return void
     */
    public static function register()
    {
        $app = Tygh::$app;

        // AI layer
        $app['addons.listing_assistant.llm_client'] = function () {
            return new LlmClient();
        };

        $app['addons.listing_assistant.prompt_builder'] = function () {
            return new PromptBuilder();
        };

        $app['addons.listing_assistant.response_parser'] = function () {
            return new ResponseParser();
        };

        // Generators
        $app['addons.listing_assistant.title_generator'] = function ($app) {
            return new TitleGenerator(
                $app['addons.listing_assistant.llm_client'],
                $app['addons.listing_assistant.prompt_builder'],
                $app['addons.listing_assistant.response_parser']
            );
        };

        $app['addons.listing_assistant.description_generator'] = function ($app) {
            return new DescriptionGenerator(
                $app['addons.listing_assistant.llm_client'],
                $app['addons.listing_assistant.prompt_builder'],
                $app['addons.listing_assistant.response_parser']
            );
        };

        $app['addons.listing_assistant.tag_generator'] = function ($app) {
            return new TagGenerator(
                $app['addons.listing_assistant.llm_client'],
                $app['addons.listing_assistant.prompt_builder'],
                $app['addons.listing_assistant.response_parser']
            );
        };

        $app['addons.listing_assistant.variant_deriver'] = function () {
            return new VariantDeriver();
        };

        $app['addons.listing_assistant.category_recommender'] = function ($app) {
            return new CategoryRecommender(
                $app['addons.listing_assistant.llm_client'],
                $app['addons.listing_assistant.prompt_builder'],
                $app['addons.listing_assistant.response_parser']
            );
        };

        // Compliance
        $app['addons.listing_assistant.platform_rules'] = function () {
            return new PlatformRules();
        };

        $app['addons.listing_assistant.compliance_checker'] = function ($app) {
            return new ComplianceChecker(
                $app['addons.listing_assistant.platform_rules']
            );
        };

        // Export
        $app['addons.listing_assistant.clipboard_formatter'] = function () {
            return new ClipboardFormatter();
        };

        $app['addons.listing_assistant.zip_bundler'] = function () {
            return new ZipBundler();
        };

        $app['addons.listing_assistant.shopify_csv_exporter'] = function () {
            return new ShopifyCsvExporter();
        };

        $app['addons.listing_assistant.etsy_csv_exporter'] = function () {
            return new EtsyCsvExporter();
        };

        $app['addons.listing_assistant.woo_csv_exporter'] = function () {
            return new WooCsvExporter();
        };

        // Repository
        $app['addons.listing_assistant.repository'] = function () {
            return new Repository();
        };

        // Main Service (orchestrator)
        $app['addons.listing_assistant.service'] = function ($app) {
            return new Service(
                $app['addons.listing_assistant.repository'],
                $app['addons.listing_assistant.title_generator'],
                $app['addons.listing_assistant.description_generator'],
                $app['addons.listing_assistant.tag_generator'],
                $app['addons.listing_assistant.variant_deriver'],
                $app['addons.listing_assistant.category_recommender'],
                $app['addons.listing_assistant.compliance_checker'],
                $app['addons.listing_assistant.clipboard_formatter'],
                $app['addons.listing_assistant.zip_bundler'],
                $app['addons.listing_assistant.shopify_csv_exporter'],
                $app['addons.listing_assistant.etsy_csv_exporter'],
                $app['addons.listing_assistant.woo_csv_exporter']
            );
        };
    }
}
