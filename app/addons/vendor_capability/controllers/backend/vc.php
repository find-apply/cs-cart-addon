<?php
/**
 * Backend controller: vc — CLI tools for vendor capability
 *
 * Dispatch routes:
 *   vc.backfill_fulfiller   — CLI: Resolve fulfiller on historical orders
 *
 * Usage (via CS-Cart admin CLI):
 *   php admin.php --dispatch=vc.backfill_fulfiller
 *   php admin.php --dispatch=vc.backfill_fulfiller --dry_run=Y
 *   php admin.php --dispatch=vc.backfill_fulfiller --reset=Y
 */

use Tygh\Tygh;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/** @var \Tygh\Addons\VendorCapability\BackfillService $backfill */
$backfill = Tygh::$app['addons.vendor_capability.backfill'];

if ($mode === 'backfill_fulfiller') {
    $dry_run = !empty($_REQUEST['dry_run']) && $_REQUEST['dry_run'] === 'Y';
    $reset = !empty($_REQUEST['reset']) && $_REQUEST['reset'] === 'Y';

    if ($reset) {
        $backfill->resetCheckpoint();
        fn_set_notification('N', __('notice'), 'Backfill checkpoint reset.');

        if (!defined('CONSOLE')) {
            return [CONTROLLER_STATUS_OK, 'vc_admin.vendor_caps'];
        }

        fn_echo("Backfill checkpoint reset.\n");
        exit;
    }

    $backfill->setDryRun($dry_run);

    $prefix = $dry_run ? '[DRY RUN] ' : '';

    if (defined('CONSOLE')) {
        fn_echo("{$prefix}Starting fulfiller backfill...\n");
    }

    $result = $backfill->run();

    $msg = sprintf(
        "%sBackfill complete: %d processed, %d updated, %d skipped, %d errors (last_id: %d)",
        $prefix,
        $result['processed'],
        $result['updated'],
        $result['skipped'],
        $result['errors'],
        $result['last_id']
    );

    if (defined('CONSOLE')) {
        fn_echo($msg . "\n");
        exit;
    }

    fn_set_notification('N', __('notice'), $msg);
    return [CONTROLLER_STATUS_OK, 'vc_admin.vendor_caps'];
}
