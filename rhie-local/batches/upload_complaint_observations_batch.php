<?php
/**
 * Phase 5 — Upload Complaint Observations to SHR (referred patients, visit + transfer uploaded).
 *
 * Usage:
 *   php rhie-local/batches/upload_complaint_observations_batch.php
 *   php rhie-local/batches/upload_complaint_observations_batch.php --limit=5
 *   php rhie-local/batches/upload_complaint_observations_batch.php --dry-run --limit=10
 */

define('APP_ROOT', realpath(__DIR__ . '/../../'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/batch_helpers.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadComplaintObservationController.php';
require_once __DIR__ . '/../models/GetComplaintObservationModel.php';
require_once __DIR__ . '/../models/ComplaintObservationUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = null;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$readModel = new GetComplaintObservationModel($db);
$writeModel = new ComplaintObservationUploadModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('complaint_observation');
$controller = new UploadComplaintObservationController($readModel, $writeModel, $hieClient, $logger, $dryRun);

$pending = $readModel->getPendingComplaints($limit ?? 0);

if ($pending === []) {
    rhieBatchChildDone('No pending complaint observations to upload.');
}

echo ($dryRun ? 'DRY RUN — ' : '') . "Complaint Observation Upload Batch\n";
echo 'Pending: ' . count($pending) . ($limit ? " (limit={$limit})" : '') . "\n\n";

$summary = ['success' => 0, 'failed' => 0, 'skipped' => 0];

foreach ($pending as $row) {
    $encountId = $row['encount_id'];
    echo "Processing {$encountId} client={$row['client_id']} visit={$row['visit_encount_id']}...\n";

    $result = $controller->processComplaint($encountId);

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
