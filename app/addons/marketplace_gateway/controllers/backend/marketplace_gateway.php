<?php
/*****************************************************************************
 *                                                                           *
 *  Backend controller: marketplace_gateway                                  *
 *                                                                           *
 *  Admin panel for viewing and managing webhook logs.                       *
 *                                                                           *
 *  Dispatch routes:                                                         *
 *    marketplace_gateway.manage — List webhook logs with filtering           *
 *    marketplace_gateway.view   — View individual webhook log detail         *
 *                                                                           *
 *****************************************************************************/

use Tygh\Addons\MarketplaceGateway\ServiceProvider;
use Tygh\Enum\Addons\MarketplaceGateway\Platforms;
use Tygh\Enum\Addons\MarketplaceGateway\WebhookResults;
use Tygh\Registry;
use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/** @var \Tygh\Addons\MarketplaceGateway\Repository $repository */
$repository = ServiceProvider::getRepository();

// ----------------------------------------------------------------
// GET requests
// ----------------------------------------------------------------

if ($mode === 'manage') {
    // List webhook logs with filtering and pagination
    $params = $_REQUEST;

    $params['items_per_page'] = !empty($params['items_per_page'])
        ? (int) $params['items_per_page']
        : (int) Registry::get('settings.Appearance.admin_elements_per_page');

    $result = $repository->getLogs($params);

    Tygh::$app['view']->assign('webhook_logs', $result['logs']);
    Tygh::$app['view']->assign('search', $result['params']);
    Tygh::$app['view']->assign('platforms', Platforms::getAll());
    Tygh::$app['view']->assign('result_statuses', WebhookResults::getAll());

} elseif ($mode === 'view') {
    // View individual webhook log detail
    $log_id = !empty($_REQUEST['log_id']) ? (int) $_REQUEST['log_id'] : 0;

    if (empty($log_id)) {
        return [CONTROLLER_STATUS_OK, 'marketplace_gateway.manage'];
    }

    $log = $repository->getLog($log_id);

    if (empty($log)) {
        fn_set_notification('E', __('error'), __('marketplace_gateway.log_not_found'));
        return [CONTROLLER_STATUS_OK, 'marketplace_gateway.manage'];
    }

    // Decode the raw payload for display
    $decoded_payload = null;
    if (!empty($log['raw_payload'])) {
        $decoded_payload = json_decode($log['raw_payload'], true);
    }

    Tygh::$app['view']->assign('log', $log);
    Tygh::$app['view']->assign('decoded_payload', $decoded_payload);
    Tygh::$app['view']->assign('platforms', Platforms::getAll());
    Tygh::$app['view']->assign('result_statuses', WebhookResults::getAll());
}
