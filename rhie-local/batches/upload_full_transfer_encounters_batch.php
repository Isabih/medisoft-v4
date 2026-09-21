<?php
/**
 * Phase 10 — Upload FULL_E_TRANSFER Encounters to SHR (complete referral package).
 *
 * Usage:
 *   php rhie-local/batches/upload_full_transfer_encounters_batch.php
 *   php rhie-local/batches/upload_full_transfer_encounters_batch.php --limit=5
 *   php rhie-local/batches/upload_full_transfer_encounters_batch.php --dry-run --limit=10
 */

define('APP_ROOT', realpath(__DIR__ . '/../../'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/batch_helpers.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadFullTransferEncounterController.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';
require_once __DIR__ . '/../models/FullTransferEncounterUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$hotOnly = in_array('--hot-only', $argv ?? [], true);
$limit  = null;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$readModel = new GetFullTransferEncounterModel($db);
$writeModel = new FullTransferEncounterUploadModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('full_transfer_encounter');
$controller = new UploadFullTransferEncounterController($readModel, $writeModel, $hieClient, $logger, $dryRun);

require_once __DIR__ . '/../lib/RhieSyncPriority.php';
$hotSince = $hotOnly ? RhieSyncPriority::hotSinceDate() : null;
$pending = $readModel->getPendingFullTransfers($limit ?? 0, $hotSince);

if ($pending === []) {
    $hint = $hotOnly ? ' (hot window ' . ($hotSince ?? '') . ')' : '';
    rhieBatchChildDone('No pending FULL_E_TRANSFER encounters to upload.' . $hint);
}

echo ($dryRun ? 'DRY RUN — ' : '') . 'FULL_E_TRANSFER Encounter Upload Batch'
    . ($hotOnly ? ' [HOT ASAP]' : '') . "\n";
echo 'Pending: ' . count($pending) . ($limit ? " (limit={$limit})" : '')
    . ($hotOnly ? " hot_since={$hotSince}" : '') . "\n\n";

$summary = ['success' => 0, 'failed' => 0, 'skipped' => 0];

foreach ($pending as $row) {
    $encountId = $row['encount_id'];
    echo "Processing {$encountId} client={$row['client_id']} visit={$row['parent_visit_id']}...\n";

    $result = $controller->processFullTransfer($encountId);

        if ($result['success']) {
            $summary['success']++;
            $action = $result['sync_action'] ?? 'upload';
            echo "  OK HTTP {$result['http_status']} — {$action} — {$result['status_change']}\n";
        } elseif (in_array($result['stage'], ['fetch', 'build', 'validate', 'patient_check', 'visit_check', 'transfer_id_check', 'dry_run'], true)) {
            $summary['skipped']++;
            echo '  SKIP — ' . implode('; ', $result['errors']) . "\n";
        } else {
            $summary['failed']++;
            echo '  FAIL — ' . implode('; ', $result['errors']) . "\n";
        }
}

echo "\nDone — success: {$summary['success']}, failed: {$summary['failed']}, skipped: {$summary['skipped']}\n";

exit($summary['failed'] > 0 ? 1 : 0);
