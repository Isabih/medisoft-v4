<?php
/**
 * Phase 8 — Upload Laboratory ServiceRequests to SHR.
 *
 * Usage:
 *   php rhie-local/batches/upload_lab_service_requests_batch.php
 *   php rhie-local/batches/upload_lab_service_requests_batch.php --limit=5
 *   php rhie-local/batches/upload_lab_service_requests_batch.php --dry-run
 */

define('APP_ROOT', realpath(__DIR__ . '/../../'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/batch_helpers.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadLabServiceRequestController.php';
require_once __DIR__ . '/../models/GetLabServiceRequestModel.php';
require_once __DIR__ . '/../models/LabServiceRequestUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = null;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$readModel = new GetLabServiceRequestModel($db);
$writeModel = new LabServiceRequestUploadModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('lab_service_request');
$controller = new UploadLabServiceRequestController($readModel, $writeModel, $hieClient, $logger, $dryRun);

$pending = $readModel->getPendingRequests($limit ?? 0);

if ($pending === []) {
    rhieBatchChildDone('No pending lab service requests to upload.');
}

echo ($dryRun ? 'DRY RUN — ' : '') . "Lab ServiceRequest Upload Batch\n";
echo 'Pending: ' . count($pending) . ($limit ? " (limit={$limit})" : '') . "\n\n";

$summary = ['success' => 0, 'failed' => 0, 'skipped' => 0];

foreach ($pending as $row) {
    $encountId = $row['encount_id'];
    echo "Processing {$encountId} act_id={$row['act_id']} visit={$row['visit_encount_id']}...\n";

    $result = $controller->processRequest($encountId);

    if ($result['success']) {
        $summary['success']++;
        echo "  OK HTTP {$result['http_status']} — {$result['status_change']}\n";
    } elseif (in_array($result['stage'], ['fetch', 'build', 'validate', 'patient_check', 'visit_check', 'transfer_check', 'dry_run'], true)) {
        $summary['skipped']++;
        echo '  SKIP — ' . implode('; ', $result['errors']) . "\n";
    } else {
        $summary['failed']++;
        echo '  FAIL — ' . implode('; ', $result['errors']) . "\n";
    }
}

echo "\nDone — success: {$summary['success']}, failed: {$summary['failed']}, skipped: {$summary['skipped']}\n";

exit($summary['failed'] > 0 ? 1 : 0);
