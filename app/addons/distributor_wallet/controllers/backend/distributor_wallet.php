<?php
/**************************************************************************
 *                                                                        *
 *  Distributor Wallet — Backend Controller                               *
 *  POD Platform — CS-Cart Multi-Vendor 4.19.x                           *
 *                                                                        *
 **************************************************************************/

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Addons\DistributorWallet\ServiceProvider;
use Tygh\Enum\Addons\DistributorWallet\TransactionTypes;
use Tygh\Registry;

/** @var \Tygh\Addons\DistributorWallet\Service $service */
$service = ServiceProvider::getService();

/** @var \Tygh\Addons\DistributorWallet\Repository $repository */
$repository = ServiceProvider::getRepository();

/** @var \Tygh\Addons\DistributorWallet\TransactionRecorder $recorder */
$recorder = ServiceProvider::getRecorder();

/*--------------------------------------------------------------------------
 | POST actions
 |------------------------------------------------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Top-up a single wallet -------------------------------------------
    if ($mode === 'topup') {
        $distributor_id = isset($_REQUEST['distributor_id']) ? (int) $_REQUEST['distributor_id'] : 0;
        $amount         = isset($_REQUEST['amount']) ? (float) $_REQUEST['amount'] : 0.00;
        $reference      = isset($_REQUEST['reference']) ? trim($_REQUEST['reference']) : '';

        if ($distributor_id <= 0 || $amount <= 0) {
            fn_set_notification('E', __('error'), __('distributor_wallet.invalid_topup_params'));
            return array(CONTROLLER_STATUS_REDIRECT, 'distributor_wallet.manage');
        }

        $result = $service->topUp($distributor_id, $amount, $reference);

        if ($result) {
            fn_set_notification('N', __('notice'), __('distributor_wallet.topup_success'));
        } else {
            fn_set_notification('E', __('error'), __('distributor_wallet.topup_failed'));
        }

        return array(CONTROLLER_STATUS_REDIRECT, 'distributor_wallet.view?distributor_id=' . $distributor_id);
    }

    // --- Bulk status update -----------------------------------------------
    if ($mode === 'm_update') {
        $wallet_ids = isset($_REQUEST['wallet_ids']) ? (array) $_REQUEST['wallet_ids'] : array();
        $new_status = isset($_REQUEST['status']) ? trim($_REQUEST['status']) : '';

        $allowed_statuses = array('active', 'frozen', 'disabled');

        if (empty($wallet_ids) || !in_array($new_status, $allowed_statuses, true)) {
            fn_set_notification('E', __('error'), __('distributor_wallet.invalid_bulk_params'));
            return array(CONTROLLER_STATUS_REDIRECT, 'distributor_wallet.manage');
        }

        $updated = 0;
        foreach ($wallet_ids as $wid) {
            $wid = (int) $wid;
            if ($wid > 0) {
                $repository->updateWalletStatus($wid, $new_status);
                $updated++;
            }
        }

        fn_set_notification('N', __('notice'), __('distributor_wallet.bulk_update_success', array('[count]' => $updated)));

        return array(CONTROLLER_STATUS_REDIRECT, 'distributor_wallet.manage');
    }
}

/*--------------------------------------------------------------------------
 | GET modes
 |------------------------------------------------------------------------*/

// --- Manage: list all wallets with balances --------------------------------
if ($mode === 'manage') {
    $params = array(
        'page'           => isset($_REQUEST['page']) ? (int) $_REQUEST['page'] : 1,
        'items_per_page' => isset($_REQUEST['items_per_page']) ? (int) $_REQUEST['items_per_page'] : 20,
    );

    if (!empty($_REQUEST['status'])) {
        $params['status'] = $_REQUEST['status'];
    }

    if (!empty($_REQUEST['distributor_id'])) {
        $params['distributor_id'] = (int) $_REQUEST['distributor_id'];
    }

    $result = $repository->getWallets($params);

    Tygh::$app['view']->assign('wallets', $result['wallets']);
    Tygh::$app['view']->assign('wallets_total', $result['total']);
    Tygh::$app['view']->assign('search', $params);

    // Pagination.
    $total_pages = ($params['items_per_page'] > 0)
        ? (int) ceil($result['total'] / $params['items_per_page'])
        : 1;

    Tygh::$app['view']->assign('total_pages', $total_pages);
    Tygh::$app['view']->assign('current_page', $params['page']);
}

// --- View: single wallet detail + transaction history ----------------------
if ($mode === 'view') {
    $distributor_id = isset($_REQUEST['distributor_id']) ? (int) $_REQUEST['distributor_id'] : 0;
    $wallet_id      = isset($_REQUEST['wallet_id']) ? (int) $_REQUEST['wallet_id'] : 0;

    $wallet = array();

    if ($wallet_id > 0) {
        $wallet = $repository->findWalletById($wallet_id);
    } elseif ($distributor_id > 0) {
        $wallet = $repository->findWallet($distributor_id);
    }

    if (empty($wallet)) {
        fn_set_notification('E', __('error'), __('distributor_wallet.wallet_not_found'));
        return array(CONTROLLER_STATUS_REDIRECT, 'distributor_wallet.manage');
    }

    $tx_params = array(
        'page'           => isset($_REQUEST['tx_page']) ? (int) $_REQUEST['tx_page'] : 1,
        'items_per_page' => isset($_REQUEST['tx_items_per_page']) ? (int) $_REQUEST['tx_items_per_page'] : 30,
        'sort_by'        => isset($_REQUEST['sort_by']) ? $_REQUEST['sort_by'] : 'created_at',
        'sort_order'     => isset($_REQUEST['sort_order']) ? $_REQUEST['sort_order'] : 'desc',
    );

    if (!empty($_REQUEST['transaction_type'])) {
        $tx_params['transaction_type'] = $_REQUEST['transaction_type'];
    }

    $transactions = $recorder->getTransactions((int) $wallet['wallet_id'], $tx_params);
    $tx_total     = $repository->countTransactions((int) $wallet['wallet_id'], $tx_params);

    Tygh::$app['view']->assign('wallet', $wallet);
    Tygh::$app['view']->assign('transactions', $transactions);
    Tygh::$app['view']->assign('transactions_total', $tx_total);
    Tygh::$app['view']->assign('transaction_types', TransactionTypes::getAll());
    Tygh::$app['view']->assign('tx_search', $tx_params);
}
