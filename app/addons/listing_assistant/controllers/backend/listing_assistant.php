<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - Backend Controller                                *
 *  Handles all admin panel modes for listing draft management.           *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Registry;
use Tygh\Tygh;
use Tygh\Enum\Addons\ListingAssistant\Channels;
use Tygh\Enum\Addons\ListingAssistant\DraftStatuses;
use Tygh\Enum\Addons\ListingAssistant\ExportFormats;

// Gate check: only can_sell merchants may access this controller
if (!fn_listing_assistant_gate_check()) {
    return [CONTROLLER_STATUS_DENIED];
}

/** @var \Tygh\Addons\ListingAssistant\Service $service */
$service = Tygh::$app['addons.listing_assistant.service'];

// ============================================================
// POST request handlers
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Create new draft ---
    if ($mode === 'create') {
        $product_id = isset($_REQUEST['product_id']) ? (int) $_REQUEST['product_id'] : 0;
        $channel = isset($_REQUEST['channel']) ? $_REQUEST['channel'] : '';
        $company_id = (int) Registry::get('runtime.company_id');

        if (empty($product_id) || empty($channel)) {
            fn_set_notification('E', __('error'), __('listing_assistant.missing_required_fields'));
            return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
        }

        if (!Channels::isValid($channel)) {
            fn_set_notification('E', __('error'), __('listing_assistant.invalid_channel'));
            return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
        }

        $draft_id = $service->createDraft($company_id, $product_id, $channel);

        if ($draft_id) {
            fn_set_notification('N', __('notice'), __('listing_assistant.draft_created'));
            return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.edit?draft_id=' . $draft_id];
        }

        fn_set_notification('E', __('error'), __('listing_assistant.draft_creation_failed'));
        return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
    }

    // --- Generate content ---
    if ($mode === 'generate') {
        $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;
        $type = isset($_REQUEST['generation_type']) ? $_REQUEST['generation_type'] : '';

        if (empty($draft_id) || empty($type)) {
            fn_set_notification('E', __('error'), __('listing_assistant.missing_required_fields'));
            return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
        }

        $result = $service->generateContent($draft_id, $type);

        if (isset($result['error'])) {
            fn_set_notification('E', __('error'), $result['error']);
        } else {
            fn_set_notification('N', __('notice'), __('listing_assistant.content_generated'));
        }

        return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.edit?draft_id=' . $draft_id];
    }

    // --- Export draft ---
    if ($mode === 'export') {
        $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;
        $format = isset($_REQUEST['export_format']) ? $_REQUEST['export_format'] : '';

        if (empty($draft_id) || empty($format)) {
            fn_set_notification('E', __('error'), __('listing_assistant.missing_required_fields'));
            return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
        }

        if (!ExportFormats::isValid($format)) {
            fn_set_notification('E', __('error'), __('listing_assistant.invalid_export_format'));
            return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.edit?draft_id=' . $draft_id];
        }

        $result = $service->exportDraft($draft_id, $format);

        if (is_array($result) && isset($result['error'])) {
            fn_set_notification('E', __('error'), $result['error']);
            return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.edit?draft_id=' . $draft_id];
        }

        // Handle file download for ZIP
        if ($format === ExportFormats::ZIP && is_string($result) && file_exists($result)) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($result) . '"');
            header('Content-Length: ' . filesize($result));
            readfile($result);
            @unlink($result);
            exit;
        }

        // Handle CSV download
        if (in_array($format, [ExportFormats::CSV_SHOPIFY, ExportFormats::CSV_ETSY, ExportFormats::CSV_WOO])) {
            $filename = 'listing_export_' . $format . '_' . $draft_id . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo $result;
            exit;
        }

        // Clipboard format - store in session for JS to pick up
        Tygh::$app['session']['listing_assistant_clipboard'] = $result;
        fn_set_notification('N', __('notice'), __('listing_assistant.copied_to_clipboard'));

        return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.edit?draft_id=' . $draft_id];
    }

    // --- Run compliance check ---
    if ($mode === 'compliance_check') {
        $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;

        if (empty($draft_id)) {
            fn_set_notification('E', __('error'), __('listing_assistant.missing_required_fields'));
            return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
        }

        $report = $service->runComplianceCheck($draft_id);

        if (isset($report['error'])) {
            fn_set_notification('E', __('error'), $report['error']);
        } else {
            $status = !empty($report['passed']) ? 'N' : 'W';
            $msg = !empty($report['passed'])
                ? __('listing_assistant.compliance_passed')
                : __('listing_assistant.compliance_issues_found');
            fn_set_notification($status, __('notice'), $msg);
        }

        return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.edit?draft_id=' . $draft_id];
    }

    // --- Delete draft ---
    if ($mode === 'delete') {
        $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;

        if (!empty($draft_id)) {
            $service->deleteDraft($draft_id);
            fn_set_notification('N', __('notice'), __('listing_assistant.draft_deleted'));
        }

        return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
    }

    // --- Update draft status ---
    if ($mode === 'update_status') {
        $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;
        $new_status = isset($_REQUEST['status']) ? $_REQUEST['status'] : '';

        if (empty($draft_id) || empty($new_status)) {
            fn_set_notification('E', __('error'), __('listing_assistant.missing_required_fields'));
            return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
        }

        $result = $service->transitionStatus($draft_id, $new_status);

        if ($result) {
            fn_set_notification('N', __('notice'), __('listing_assistant.status_updated'));
        } else {
            fn_set_notification('E', __('error'), __('listing_assistant.invalid_status_transition'));
        }

        return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.edit?draft_id=' . $draft_id];
    }

    // --- Update draft data (save form) ---
    if ($mode === 'update') {
        $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;
        $data = isset($_REQUEST['draft_data']) ? $_REQUEST['draft_data'] : [];

        if (empty($draft_id)) {
            fn_set_notification('E', __('error'), __('listing_assistant.missing_required_fields'));
            return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
        }

        // Sanitize allowed fields
        $allowed_fields = [
            'selected_title', 'description', 'tags', 'bullet_points',
            'seo_keywords', 'image_sequence', 'locale',
        ];

        $update_data = [];
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $update_data[$field] = $data[$field];
            }
        }

        if (!empty($update_data)) {
            $service->updateDraft($draft_id, $update_data);
            fn_set_notification('N', __('notice'), __('listing_assistant.draft_updated'));
        }

        return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.edit?draft_id=' . $draft_id];
    }
}

// ============================================================
// GET request handlers (view modes)
// ============================================================

// --- Manage: List all drafts ---
if ($mode === 'manage') {
    $params = $_REQUEST;
    $params['merchant_id'] = (int) Registry::get('runtime.company_id');

    $result = $service->getDrafts($params);

    Tygh::$app['view']->assign('drafts', $result['drafts']);
    Tygh::$app['view']->assign('search', $result['params']);
    Tygh::$app['view']->assign('channels', Channels::getNames());
    Tygh::$app['view']->assign('statuses', DraftStatuses::getNames());
}

// --- Edit: View/edit a single draft ---
if ($mode === 'edit') {
    $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;

    if (empty($draft_id)) {
        return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
    }

    $draft = $service->getDraft($draft_id);

    if (empty($draft)) {
        fn_set_notification('E', __('error'), __('listing_assistant.draft_not_found'));
        return [CONTROLLER_STATUS_REDIRECT, 'listing_assistant.manage'];
    }

    // Verify ownership
    $company_id = (int) Registry::get('runtime.company_id');
    if ($company_id && (int) $draft['merchant_id'] !== $company_id) {
        return [CONTROLLER_STATUS_DENIED];
    }

    Tygh::$app['view']->assign('draft', $draft);
    Tygh::$app['view']->assign('channels', Channels::getNames());
    Tygh::$app['view']->assign('statuses', DraftStatuses::getNames());
    Tygh::$app['view']->assign('export_formats', ExportFormats::getNames());

    // Clipboard data if available
    if (!empty(Tygh::$app['session']['listing_assistant_clipboard'])) {
        Tygh::$app['view']->assign('clipboard_data', Tygh::$app['session']['listing_assistant_clipboard']);
        unset(Tygh::$app['session']['listing_assistant_clipboard']);
    }

    // Max generation count
    $max_gen = (int) fn_listing_assistant_get_setting('max_generation_per_draft') ?: 5;
    Tygh::$app['view']->assign('max_generations', $max_gen);
    Tygh::$app['view']->assign('generations_remaining', max(0, $max_gen - (int) $draft['generation_count']));
}

// --- Create form (GET) ---
if ($mode === 'add') {
    Tygh::$app['view']->assign('channels', Channels::getNames());

    // Get sellable products for this vendor
    $company_id = (int) Registry::get('runtime.company_id');
    $products = db_get_array(
        "SELECT p.product_id, pd.product FROM ?:products AS p LEFT JOIN ?:product_descriptions AS pd ON p.product_id = pd.product_id AND pd.lang_code = ?s WHERE p.company_id = ?i AND p.status = 'A' ORDER BY pd.product ASC LIMIT 500",
        CART_LANGUAGE,
        $company_id
    );
    Tygh::$app['view']->assign('products', $products);
}
