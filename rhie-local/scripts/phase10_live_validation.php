#!/usr/bin/env php
<?php
/**
 * Phase 10 — Live FULL_E_TRANSFER validation (controlled upload).
 *
 * Usage:
 *   php rhie-local/scripts/phase10_live_validation.php --limit=1
 *   php rhie-local/scripts/phase10_live_validation.php --limit=5 --dry-run
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../config/full_transfer.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadFullTransferEncounterController.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';
require_once __DIR__ . '/../models/FullTransferEncounterUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = 1;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$fullTransferConfig = require __DIR__ . '/../config/full_transfer.php';
$readModel = new GetFullTransferEncounterModel($db);
$writeModel = new FullTransferEncounterUploadModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('full_transfer_encounter_live');
$controller = new UploadFullTransferEncounterController($readModel, $writeModel, $hieClient, $logger, $dryRun);

$report = [
    'phase'      => '10',
    'mode'       => $dryRun ? 'dry-run' : 'live',
    'limit'      => $limit,
    'started_at' => date('c'),
    'endpoint'   => $hieConfig['base_url'] . ($fullTransferConfig['endpoint'] ?? '/shr/Encounter/transfer'),
    'uploads'    => [],
];

$pending = $readModel->getPendingFullTransfers($limit);
$report['attempted'] = count($pending);

echo "Phase 10 Live Validation — limit={$limit}" . ($dryRun ? ' (dry-run)' : '') . "\n";

foreach ($pending as $row) {
    echo "Uploading {$row['encount_id']} parent={$row['parent_visit_id']}...\n";
    $result = $controller->processFullTransfer($row['encount_id']);
    $report['uploads'][] = $result;

    if (!$dryRun && $result['success']) {
        $verify = $controller->verifyOnHie($row['encount_id']);
        $report['post_verification'][] = $verify;
    }
}

$report['successful'] = count(array_filter($report['uploads'], static fn ($u) => $u['success']));
$report['failed'] = $report['attempted'] - $report['successful'];
$report['finished_at'] = date('c');

$path = __DIR__ . '/../logs/phase10_live_validation_' . date('Ymd_His') . '.json';
file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "\nSummary: attempted={$report['attempted']} successful={$report['successful']} failed={$report['failed']}\n";
echo "Report: {$path}\n";

exit($report['failed'] > 0 ? 1 : 0);
