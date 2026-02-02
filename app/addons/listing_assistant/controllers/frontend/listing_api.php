<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - Frontend API Controller                           *
 *  AJAX endpoints for content generation and export operations.          *
 *  Used by JavaScript in the edit template.                              *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Registry;
use Tygh\Tygh;

// Gate check: only authenticated can_sell merchants may access
if (!fn_listing_assistant_gate_check()) {
    fn_set_notification('E', __('error'), 'Access denied');
    if (defined('AJAX_REQUEST')) {
        Tygh::$app['ajax']->assign('error', 'Access denied');
        exit;
    }
    return [CONTROLLER_STATUS_DENIED];
}

/** @var \Tygh\Addons\ListingAssistant\Service $service */
$service = Tygh::$app['addons.listing_assistant.service'];

// All endpoints require POST + AJAX
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !defined('AJAX_REQUEST')) {
    return [CONTROLLER_STATUS_NO_PAGE];
}

// --- Generate Titles ---
if ($mode === 'generate_titles') {
    $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;

    if (empty($draft_id)) {
        Tygh::$app['ajax']->assign('error', 'Missing draft_id');
        exit;
    }

    // Verify ownership
    $draft = $service->getDraft($draft_id);
    $company_id = (int) Registry::get('runtime.company_id');
    if ($company_id && !empty($draft) && (int) $draft['merchant_id'] !== $company_id) {
        Tygh::$app['ajax']->assign('error', 'Access denied');
        exit;
    }

    $result = $service->generateContent($draft_id, 'titles');

    if (isset($result['error'])) {
        Tygh::$app['ajax']->assign('error', $result['error']);
    } else {
        Tygh::$app['ajax']->assign('titles', $result['titles']);
        Tygh::$app['ajax']->assign('source', $result['source']);
        Tygh::$app['ajax']->assign('attribution', $result['attribution']);
    }

    exit;
}

// --- Generate Description ---
if ($mode === 'generate_description') {
    $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;
    $format = isset($_REQUEST['format']) ? $_REQUEST['format'] : 'bullet';

    if (empty($draft_id)) {
        Tygh::$app['ajax']->assign('error', 'Missing draft_id');
        exit;
    }

    // Verify ownership
    $draft = $service->getDraft($draft_id);
    $company_id = (int) Registry::get('runtime.company_id');
    if ($company_id && !empty($draft) && (int) $draft['merchant_id'] !== $company_id) {
        Tygh::$app['ajax']->assign('error', 'Access denied');
        exit;
    }

    $result = $service->generateContent($draft_id, 'description');

    if (isset($result['error'])) {
        Tygh::$app['ajax']->assign('error', $result['error']);
    } else {
        Tygh::$app['ajax']->assign('description', $result['description']);
        Tygh::$app['ajax']->assign('source', $result['source']);
        Tygh::$app['ajax']->assign('attribution', $result['attribution']);
    }

    exit;
}

// --- Generate Tags ---
if ($mode === 'generate_tags') {
    $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;

    if (empty($draft_id)) {
        Tygh::$app['ajax']->assign('error', 'Missing draft_id');
        exit;
    }

    // Verify ownership
    $draft = $service->getDraft($draft_id);
    $company_id = (int) Registry::get('runtime.company_id');
    if ($company_id && !empty($draft) && (int) $draft['merchant_id'] !== $company_id) {
        Tygh::$app['ajax']->assign('error', 'Access denied');
        exit;
    }

    $result = $service->generateContent($draft_id, 'tags');

    if (isset($result['error'])) {
        Tygh::$app['ajax']->assign('error', $result['error']);
    } else {
        Tygh::$app['ajax']->assign('tags', $result['tags']);
        Tygh::$app['ajax']->assign('source', $result['source']);
        Tygh::$app['ajax']->assign('attribution', $result['attribution']);
    }

    exit;
}

// --- Check Compliance ---
if ($mode === 'check_compliance') {
    $draft_id = isset($_REQUEST['draft_id']) ? (int) $_REQUEST['draft_id'] : 0;

    if (empty($draft_id)) {
        Tygh::$app['ajax']->assign('error', 'Missing draft_id');
        exit;
    }

    // Verify ownership
    $draft = $service->getDraft($draft_id);
    $company_id = (int) Registry::get('runtime.company_id');
    if ($company_id && !empty($draft) && (int) $draft['merchant_id'] !== $company_id) {
        Tygh::$app['ajax']->assign('error', 'Access denied');
        exit;
    }

    $report = $service->runComplianceCheck($draft_id);

    if (isset($report['error'])) {
        Tygh::$app['ajax']->assign('error', $report['error']);
    } else {
        Tygh::$app['ajax']->assign('compliance_report', $report);
    }

    exit;
}
