<?php
/*****************************************************************************
 *                                                                           *
 *  Frontend controller: pod_webhook                                         *
 *                                                                           *
 *  Public webhook endpoint — no authentication required.                    *
 *                                                                           *
 *  Endpoints:                                                               *
 *    POST /pod_webhook?platform=shopify                                     *
 *    POST /pod_webhook?platform=tiktok                                      *
 *                                                                           *
 *****************************************************************************/

use Tygh\Addons\MarketplaceGateway\ServiceProvider;
use Tygh\Enum\Addons\MarketplaceGateway\Platforms;
use Tygh\Registry;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    header('Content-Type: application/json');
    echo json_encode([
        'status'  => 'error',
        'message' => 'Only POST requests are accepted',
    ]);
    exit;
}

if ($mode === 'receive' || $mode === '') {
    // Determine the platform from request parameters
    $platform = '';

    if (!empty($_REQUEST['platform'])) {
        $platform = strtolower(trim($_REQUEST['platform']));
    }

    // Validate platform
    if (empty($platform) || !Platforms::isValid($platform)) {
        header('HTTP/1.1 400 Bad Request');
        header('Content-Type: application/json');
        echo json_encode([
            'status'  => 'error',
            'message' => 'Invalid or missing platform parameter. Supported: '
                . implode(', ', Platforms::getAll()),
        ]);
        exit;
    }

    // Read the raw request body
    $raw_body = file_get_contents('php://input');

    if (empty($raw_body)) {
        header('HTTP/1.1 400 Bad Request');
        header('Content-Type: application/json');
        echo json_encode([
            'status'  => 'error',
            'message' => 'Empty request body',
        ]);
        exit;
    }

    // Collect headers (normalized)
    $headers = [];
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
    } else {
        // Fallback for environments where getallheaders() is not available
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $header_name = str_replace('_', '-', substr($key, 5));
                $headers[$header_name] = $value;
            }
        }
    }

    // Process the webhook through the service
    /** @var \Tygh\Addons\MarketplaceGateway\Service $service */
    $service = ServiceProvider::getService();
    $result = $service->handleWebhook($platform, $raw_body, $headers);

    // Determine HTTP status code based on result
    $http_status = '200 OK';
    if ($result['status'] === 'error') {
        if (strpos($result['message'], 'Invalid HMAC') !== false) {
            $http_status = '401 Unauthorized';
        } elseif (strpos($result['message'], 'Unsupported platform') !== false) {
            $http_status = '400 Bad Request';
        } else {
            $http_status = '500 Internal Server Error';
        }
    } elseif ($result['status'] === 'duplicate') {
        $http_status = '200 OK';
    }

    header('HTTP/1.1 ' . $http_status);
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}
