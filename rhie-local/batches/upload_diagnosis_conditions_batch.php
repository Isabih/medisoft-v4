<?php
/**
 * Phase 7 — Upload Diagnosis Conditions to SHR.
 *
 * Usage:
 *   php rhie-local/batches/upload_diagnosis_conditions_batch.php
 *   php rhie-local/batches/upload_diagnosis_conditions_batch.php --limit=5
 *   php rhie-local/batches/upload_diagnosis_conditions_batch.php --dry-run
 */

define('APP_ROOT', realpath(__DIR__ . '/../../'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/batch_helpers.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadDiagnosisConditionController.php';
require_once __DIR__ . '/../models/GetDiagnosisConditionModel.php';
require_once __DIR__ . '/../models/DiagnosisConditionUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = null;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$readModel = new GetDiagnosisConditionModel($db);
$writeModel = new DiagnosisConditionUploadModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('diagnosis_condition');
$controller = new UploadDiagnosisConditionController($readModel, $writeModel, $hieClient, $logger, $dryRun);

try {
    $pending = $readModel->getPendingDiagnoses($limit ?? 0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Diagnosis pending query failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if ($pending === []) {
    rhieBatchChildDone('No pending diagnosis conditions to upload.');
}

echo ($dryRun ? 'DRY RUN — ' : '') . "Diagnosis Condition Upload Batch\n";
echo 'Pending: ' . count($pending) . ($limit ? " (limit={$limit})" : '') . "\n\n";

$summary = ['success' => 0, 'failed' => 0, 'skipped' => 0];

foreach ($pending as $row) {
    $encountId = $row['encount_id'];
    echo "Processing {$encountId} diag_id={$row['diag_id']} visit={$row['visit_encount_id']}...\n";

    $result = $controller->processDiagnosis($encountId);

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
