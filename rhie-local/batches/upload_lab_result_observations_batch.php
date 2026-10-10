<?php
/**
 * Phase 8 — Upload Laboratory Result Observations to SHR.
 *
 * Requires parent lab_request rows to be uploaded first.
 *
 * Usage:
 *   php rhie-local/batches/upload_lab_result_observations_batch.php
 *   php rhie-local/batches/upload_lab_result_observations_batch.php --limit=5
 *   php rhie-local/batches/upload_lab_result_observations_batch.php --dry-run
 */

define('APP_ROOT', realpath(__DIR__ . '/../../'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/batch_helpers.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadLabResultObservationController.php';
require_once __DIR__ . '/../models/GetLabResultObservationModel.php';
require_once __DIR__ . '/../models/LabResultObservationUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = null;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$readModel = new GetLabResultObservationModel($db);
$writeModel = new LabResultObservationUploadModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('lab_result_observation');
$controller = new UploadLabResultObservationController($readModel, $writeModel, $hieClient, $logger, $dryRun);

$pending = $readModel->getPendingResults($limit ?? 0);

if ($pending === []) {
    rhieBatchChildDone('No pending lab result observations to upload.');
}

echo ($dryRun ? 'DRY RUN — ' : '') . "Lab Result Observation Upload Batch\n";
echo 'Pending: ' . count($pending) . ($limit ? " (limit={$limit})" : '') . "\n\n";

$summary = ['success' => 0, 'failed' => 0, 'skipped' => 0];

foreach ($pending as $row) {
    $encountId = $row['encount_id'];
    echo "Processing {$encountId} act_id={$row['act_id']} request={$row['lab_request_uuid']}...\n";

    $result = $controller->processResult($encountId);

    if ($result['success']) {
        $summary['success']++;
        echo "  OK HTTP {$result['http_status']} — {$result['status_change']}\n";
    } elseif (in_array($result['stage'], ['fetch', 'build', 'validate', 'patient_check', 'visit_check', 'transfer_check', 'request_check', 'dry_run'], true)) {
        $summary['skipped']++;
        echo '  SKIP — ' . implode('; ', $result['errors']) . "\n";
    } else {
        $summary['failed']++;
        echo '  FAIL — ' . implode('; ', $result['errors']) . "\n";
    }
}

echo "\nDone — success: {$summary['success']}, failed: {$summary['failed']}, skipped: {$summary['skipped']}\n";

exit($summary['failed'] > 0 ? 1 : 0);
