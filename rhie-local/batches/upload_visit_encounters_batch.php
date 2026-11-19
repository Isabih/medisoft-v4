<?php
/**
 * Phase 3 — Upload Visit Encounters to SHR (referred patients, registered on HIE).
 *
 * Usage:
 *   php rhie-local/batches/upload_visit_encounters_batch.php
 *   php rhie-local/batches/upload_visit_encounters_batch.php --limit=5
 *   php rhie-local/batches/upload_visit_encounters_batch.php --dry-run --limit=10
 */

define('APP_ROOT', realpath(__DIR__ . '/../../'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/batch_helpers.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadVisitEncounterController.php';
require_once __DIR__ . '/../models/GetVisitEncounterModel.php';
require_once __DIR__ . '/../models/VisitEncounterUploadModel.php';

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
$readModel = new GetVisitEncounterModel($db);
$writeModel = new VisitEncounterUploadModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('visit_encounter');
$controller = new UploadVisitEncounterController($readModel, $writeModel, $hieClient, $logger, $dryRun);

$pending = $readModel->getPendingVisits($limit ?? 0, $hotOnly);

if ($pending === []) {
    rhieBatchChildDone('No pending visit encounters to upload.');
}

echo ($dryRun ? 'DRY RUN — ' : '') . "Visit Encounter Upload Batch\n";
echo 'Pending: ' . count($pending) . ($limit ? " (limit={$limit})" : '') . "\n\n";

$summary = ['success' => 0, 'failed' => 0, 'skipped' => 0];

foreach ($pending as $row) {
    $encountId = $row['encount_id'];
    echo "Processing {$encountId} client={$row['client_id']} date={$row['visit_date']}...\n";

    $result = $controller->processVisit($encountId);

    if ($result['success']) {
        $summary['success']++;
        echo "  OK HTTP {$result['http_status']} — {$result['status_change']}\n";
    } elseif (in_array($result['stage'], ['fetch', 'build', 'validate', 'patient_check', 'dry_run'], true)) {
        $summary['skipped']++;
        echo '  SKIP — ' . implode('; ', $result['errors']) . "\n";
    } else {
        $summary['failed']++;
        echo '  FAIL — ' . implode('; ', $result['errors']) . "\n";
    }
}

echo "\nDone — success: {$summary['success']}, failed: {$summary['failed']}, skipped: {$summary['skipped']}\n";

exit($summary['failed'] > 0 ? 1 : 0);
