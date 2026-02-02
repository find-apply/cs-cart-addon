<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - Service                                           *
 *  Main orchestrator for listing draft lifecycle.                        *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Registry;
use Tygh\Addons\ListingAssistant\Generator\TitleGenerator;
use Tygh\Addons\ListingAssistant\Generator\DescriptionGenerator;
use Tygh\Addons\ListingAssistant\Generator\TagGenerator;
use Tygh\Addons\ListingAssistant\Generator\VariantDeriver;
use Tygh\Addons\ListingAssistant\Generator\CategoryRecommender;
use Tygh\Addons\ListingAssistant\Compliance\ComplianceChecker;
use Tygh\Addons\ListingAssistant\Export\ClipboardFormatter;
use Tygh\Addons\ListingAssistant\Export\ZipBundler;
use Tygh\Addons\ListingAssistant\Export\ShopifyCsvExporter;
use Tygh\Addons\ListingAssistant\Export\EtsyCsvExporter;
use Tygh\Addons\ListingAssistant\Export\WooCsvExporter;
use Tygh\Enum\Addons\ListingAssistant\DraftStatuses;
use Tygh\Enum\Addons\ListingAssistant\ExportFormats;

class Service
{
    /** @var Repository */
    protected $repository;

    /** @var TitleGenerator */
    protected $title_generator;

    /** @var DescriptionGenerator */
    protected $description_generator;

    /** @var TagGenerator */
    protected $tag_generator;

    /** @var VariantDeriver */
    protected $variant_deriver;

    /** @var CategoryRecommender */
    protected $category_recommender;

    /** @var ComplianceChecker */
    protected $compliance_checker;

    /** @var ClipboardFormatter */
    protected $clipboard_formatter;

    /** @var ZipBundler */
    protected $zip_bundler;

    /** @var ShopifyCsvExporter */
    protected $shopify_csv_exporter;

    /** @var EtsyCsvExporter */
    protected $etsy_csv_exporter;

    /** @var WooCsvExporter */
    protected $woo_csv_exporter;

    /**
     * @param Repository           $repository
     * @param TitleGenerator       $title_generator
     * @param DescriptionGenerator $description_generator
     * @param TagGenerator         $tag_generator
     * @param VariantDeriver       $variant_deriver
     * @param CategoryRecommender  $category_recommender
     * @param ComplianceChecker    $compliance_checker
     * @param ClipboardFormatter   $clipboard_formatter
     * @param ZipBundler           $zip_bundler
     * @param ShopifyCsvExporter   $shopify_csv_exporter
     * @param EtsyCsvExporter      $etsy_csv_exporter
     * @param WooCsvExporter       $woo_csv_exporter
     */
    public function __construct(
        Repository $repository,
        TitleGenerator $title_generator,
        DescriptionGenerator $description_generator,
        TagGenerator $tag_generator,
        VariantDeriver $variant_deriver,
        CategoryRecommender $category_recommender,
        ComplianceChecker $compliance_checker,
        ClipboardFormatter $clipboard_formatter,
        ZipBundler $zip_bundler,
        ShopifyCsvExporter $shopify_csv_exporter,
        EtsyCsvExporter $etsy_csv_exporter,
        WooCsvExporter $woo_csv_exporter
    ) {
        $this->repository = $repository;
        $this->title_generator = $title_generator;
        $this->description_generator = $description_generator;
        $this->tag_generator = $tag_generator;
        $this->variant_deriver = $variant_deriver;
        $this->category_recommender = $category_recommender;
        $this->compliance_checker = $compliance_checker;
        $this->clipboard_formatter = $clipboard_formatter;
        $this->zip_bundler = $zip_bundler;
        $this->shopify_csv_exporter = $shopify_csv_exporter;
        $this->etsy_csv_exporter = $etsy_csv_exporter;
        $this->woo_csv_exporter = $woo_csv_exporter;
    }

    /**
     * Create a new listing draft for a product + channel combination.
     *
     * @param int    $merchant_id Vendor company ID.
     * @param int    $product_id  Sellable product ID.
     * @param string $channel     Target sales channel.
     *
     * @return int The new draft ID.
     */
    public function createDraft($merchant_id, $product_id, $channel)
    {
        $locale = fn_listing_assistant_get_setting('default_locale') ?: 'en';

        $data = [
            'merchant_id'         => (int) $merchant_id,
            'sellable_product_id' => (int) $product_id,
            'channel'             => $channel,
            'locale'              => $locale,
            'status'              => DraftStatuses::DRAFT,
            'generation_count'    => 0,
        ];

        return $this->repository->createDraft($data);
    }

    /**
     * Get a single draft by ID.
     *
     * @param int $draft_id Listing draft ID.
     *
     * @return array|null
     */
    public function getDraft($draft_id)
    {
        return $this->repository->getDraft($draft_id);
    }

    /**
     * Get drafts list with pagination.
     *
     * @param array $params Search/filter/pagination parameters.
     *
     * @return array ['drafts' => array, 'params' => array]
     */
    public function getDrafts(array $params = [])
    {
        return $this->repository->getDrafts($params);
    }

    /**
     * Update a draft with new data.
     *
     * @param int   $draft_id Draft ID.
     * @param array $data     Fields to update.
     *
     * @return bool
     */
    public function updateDraft($draft_id, array $data)
    {
        return $this->repository->updateDraft($draft_id, $data);
    }

    /**
     * Delete a draft and associated assets.
     *
     * @param int $draft_id Draft ID.
     *
     * @return bool
     */
    public function deleteDraft($draft_id)
    {
        return $this->repository->deleteDraft($draft_id);
    }

    /**
     * Generate content for a draft field type using AI.
     *
     * All AI outputs are labeled as suggestions with source attribution.
     *
     * @param int    $draft_id Content draft ID.
     * @param string $type     Generation type: titles, description, tags, variants, categories.
     *
     * @return array Generated content with attribution metadata.
     */
    public function generateContent($draft_id, $type)
    {
        $draft = $this->repository->getDraft($draft_id);

        if (empty($draft)) {
            return ['error' => 'Draft not found'];
        }

        // Check generation limit
        $max = (int) fn_listing_assistant_get_setting('max_generation_per_draft') ?: 5;
        if ($draft['generation_count'] >= $max) {
            return ['error' => 'Generation limit reached for this draft'];
        }

        // Fetch product data
        $product_data = $this->getProductData($draft['sellable_product_id']);
        if (empty($product_data)) {
            return ['error' => 'Product not found'];
        }

        $result = [];
        $model_used = fn_listing_assistant_get_setting('llm_model') ?: 'gpt-4o';

        switch ($type) {
            case 'titles':
                $titles = $this->title_generator->generate(
                    $product_data,
                    $draft['channel'],
                    $draft['locale']
                );
                $result = [
                    'titles'      => $titles,
                    'source'      => 'ai_suggestion',
                    'model'       => $model_used,
                    'attribution' => 'AI-generated suggestion - review before publishing',
                ];
                $this->repository->updateDraft($draft_id, [
                    'title_candidates' => $titles,
                    'ai_model_used'    => $model_used,
                ]);
                break;

            case 'description':
                $description = $this->description_generator->generate(
                    $product_data,
                    $draft['channel'],
                    $draft['locale']
                );
                $result = [
                    'description' => $description,
                    'source'      => 'ai_suggestion',
                    'model'       => $model_used,
                    'attribution' => 'AI-generated suggestion - review before publishing',
                ];
                $this->repository->updateDraft($draft_id, [
                    'description'   => $description,
                    'ai_model_used' => $model_used,
                ]);
                break;

            case 'tags':
                $tags = $this->tag_generator->generate($product_data, $draft['channel']);
                $result = [
                    'tags'        => $tags,
                    'source'      => 'ai_suggestion',
                    'model'       => $model_used,
                    'attribution' => 'AI-generated suggestion - review before publishing',
                ];
                $this->repository->updateDraft($draft_id, [
                    'tags'          => $tags,
                    'ai_model_used' => $model_used,
                ]);
                break;

            case 'variants':
                $variants = $this->variant_deriver->derive($product_data);
                $result = [
                    'variants'    => $variants,
                    'source'      => 'derived_from_product',
                    'attribution' => 'Derived from product options and features',
                ];
                $this->repository->updateDraft($draft_id, [
                    'options_variants' => $variants,
                ]);
                break;

            case 'categories':
                $categories = $this->category_recommender->recommend($product_data, $draft['channel']);
                $result = [
                    'categories'  => $categories,
                    'source'      => 'ai_suggestion',
                    'model'       => $model_used,
                    'attribution' => 'AI-generated suggestion - review before publishing',
                ];
                break;

            default:
                return ['error' => 'Unknown generation type: ' . $type];
        }

        // Increment generation count
        $this->repository->updateDraft($draft_id, [
            'generation_count' => $draft['generation_count'] + 1,
        ]);

        return $result;
    }

    /**
     * Run compliance check on a draft.
     *
     * @param int $draft_id Draft ID.
     *
     * @return array Compliance report as array.
     */
    public function runComplianceCheck($draft_id)
    {
        $draft = $this->repository->getDraft($draft_id);

        if (empty($draft)) {
            return ['error' => 'Draft not found'];
        }

        $report = $this->compliance_checker->check($draft, $draft['channel']);

        $this->repository->updateDraft($draft_id, [
            'compliance_report' => $report->toArray(),
        ]);

        return $report->toArray();
    }

    /**
     * Export a draft in the chosen format.
     *
     * @param int    $draft_id Draft ID.
     * @param string $format   Export format constant.
     *
     * @return mixed File path, data string, or error array.
     */
    public function exportDraft($draft_id, $format)
    {
        $draft = $this->repository->getDraft($draft_id);

        if (empty($draft)) {
            return ['error' => 'Draft not found'];
        }

        $result = null;

        switch ($format) {
            case ExportFormats::CLIPBOARD:
                $result = $this->clipboard_formatter->formatField('all', $draft);
                break;

            case ExportFormats::ZIP:
                $result = $this->zip_bundler->bundle($draft_id);
                break;

            case ExportFormats::CSV_SHOPIFY:
                $result = $this->shopify_csv_exporter->export([$draft]);
                break;

            case ExportFormats::CSV_ETSY:
                $result = $this->etsy_csv_exporter->export([$draft]);
                break;

            case ExportFormats::CSV_WOO:
                $result = $this->woo_csv_exporter->export([$draft]);
                break;

            default:
                return ['error' => 'Unknown export format: ' . $format];
        }

        // Mark as exported
        $this->repository->updateDraft($draft_id, [
            'exported_at' => TIME,
        ]);

        return $result;
    }

    /**
     * Transition draft to a new status.
     *
     * @param int    $draft_id   Draft ID.
     * @param string $new_status Target status.
     *
     * @return bool
     */
    public function transitionStatus($draft_id, $new_status)
    {
        $valid_statuses = [
            DraftStatuses::DRAFT,
            DraftStatuses::READY,
            DraftStatuses::EXPORTED,
            DraftStatuses::PUBLISHED_EXTERNAL,
            DraftStatuses::ABANDONED,
        ];

        if (!in_array($new_status, $valid_statuses, true)) {
            return false;
        }

        $draft = $this->repository->getDraft($draft_id);
        if (empty($draft)) {
            return false;
        }

        // Basic state machine validation
        $allowed_transitions = [
            DraftStatuses::DRAFT              => [DraftStatuses::READY, DraftStatuses::ABANDONED],
            DraftStatuses::READY              => [DraftStatuses::EXPORTED, DraftStatuses::DRAFT, DraftStatuses::ABANDONED],
            DraftStatuses::EXPORTED           => [DraftStatuses::PUBLISHED_EXTERNAL, DraftStatuses::DRAFT, DraftStatuses::ABANDONED],
            DraftStatuses::PUBLISHED_EXTERNAL => [DraftStatuses::ABANDONED],
            DraftStatuses::ABANDONED          => [DraftStatuses::DRAFT],
        ];

        $current = $draft['status'];

        if (!isset($allowed_transitions[$current]) || !in_array($new_status, $allowed_transitions[$current], true)) {
            return false;
        }

        return $this->repository->updateDraft($draft_id, ['status' => $new_status]);
    }

    /**
     * Fetch product data for content generation.
     *
     * @param int $product_id Product ID.
     *
     * @return array
     */
    protected function getProductData($product_id)
    {
        $product = db_get_row(
            "SELECT * FROM ?:products LEFT JOIN ?:product_descriptions ON ?:products.product_id = ?:product_descriptions.product_id AND ?:product_descriptions.lang_code = ?s WHERE ?:products.product_id = ?i",
            CART_LANGUAGE,
            $product_id
        );

        if (empty($product)) {
            return [];
        }

        // Fetch product features/options for richer context
        $product['options'] = db_get_array(
            "SELECT po.*, pod.option_name FROM ?:product_options AS po LEFT JOIN ?:product_options_descriptions AS pod ON po.option_id = pod.option_id AND pod.lang_code = ?s WHERE po.product_id = ?i AND po.status = 'A'",
            CART_LANGUAGE,
            $product_id
        );

        $product['images'] = db_get_array(
            "SELECT * FROM ?:images_links WHERE object_id = ?i AND object_type = 'product' ORDER BY position",
            $product_id
        );

        return $product;
    }
}
