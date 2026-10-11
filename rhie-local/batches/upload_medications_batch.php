<?php
/**
 * Phase 9 — Upload Medications to SHR (MedicationRequest + Administration).
 *
 * Usage:
 *   php rhie-local/batches/upload_medications_batch.php
 *   php rhie-local/batches/upload_medications_batch.php --limit=5
 *   php rhie-local/batches/upload_medications_batch.php --dry-run
 */

define('APP_ROOT', realpath(__DIR__ . '/../../'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/batch_helpers.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadMedicationController.php';
require_once __DIR__ . '/../models/GetMedicationModel.php';
require_once __DIR__ . '/../models/MedicationUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = null;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$readModel = new GetMedicationModel($db);
$writeModel = new MedicationUploadModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('medication');
$controller = new UploadMedicationController($readModel, $writeModel, $hieClient, $logger, $dryRun);

$pending = $readModel->getPendingMedications($limit ?? 0);

if ($pending === []) {
    rhieBatchChildDone('No pending medications to upload.');
}

echo ($dryRun ? 'DRY RUN — ' : '') . "Medication Upload Batch\n";
echo 'Pending: ' . count($pending) . ($limit ? " (limit={$limit})" : '') . "\n\n";

$summary = ['success' => 0, 'failed' => 0, 'skipped' => 0];

foreach ($pending as $row) {
    $encountId = $row['encount_id'];
    echo "Processing {$encountId} prod={$row['product_name']}...\n";

    $result = $controller->processMedication($encountId);

    if ($result['success']) {
        $summary['success']++;
        echo "  OK — {$result['status_change']}\n";
    } elseif (in_array($result['stage'], ['fetch', 'build_request', 'validate_request', 'patient_check', 'visit_check', 'transfer_check', 'dry_run'], true)) {
        $summary['skipped']++;
        echo '  SKIP — ' . implode('; ', $result['errors']) . "\n";
    } else {
        $summary['failed']++;
        echo '  FAIL — ' . implode('; ', $result['errors']) . "\n";
    }
}

echo "\nDone — success: {$summary['success']}, failed: {$summary['failed']}, skipped: {$summary['skipped']}\n";

exit($summary['failed'] > 0 ? 1 : 0);
