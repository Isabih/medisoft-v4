#!/usr/bin/env php
<?php
/**
 * Phase 7 — Live Diagnosis Condition validation.
 *
 * Usage:
 *   php rhie-local/scripts/phase7_live_validation.php --limit=1
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadDiagnosisConditionController.php';
require_once __DIR__ . '/../models/GetDiagnosisConditionModel.php';
require_once __DIR__ . '/../models/DiagnosisConditionUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = 1;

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
$logger = new RhieLogger('diagnosis_condition_live');
$controller = new UploadDiagnosisConditionController($readModel, $writeModel, $hieClient, $logger, $dryRun);

$report = [
    'phase'      => '7',
    'mode'       => $dryRun ? 'dry-run' : 'live',
    'limit'      => $limit,
    'started_at' => date('c'),
    'endpoint'   => $hieConfig['base_url'] . '/shr/Condition',
    'uploads'    => [],
];

$pending = $readModel->getPendingDiagnoses($limit);
$report['attempted'] = count($pending);

echo "Phase 7 Live Validation — limit={$limit}" . ($dryRun ? ' (dry-run)' : '') . "\n";

foreach ($pending as $row) {
    echo "Uploading {$row['encount_id']} diag={$row['diagnosis_text']}...\n";
    $result = $controller->processDiagnosis($row['encount_id']);
    $report['uploads'][] = $result;

    if (!$dryRun && $result['success']) {
        $verify = $controller->verifyOnHie($row['encount_id']);
        $report['post_verification'][] = $verify;
    }
}

$report['successful'] = count(array_filter($report['uploads'], static fn ($u) => $u['success']));
$report['failed'] = $report['attempted'] - $report['successful'];
$report['finished_at'] = date('c');

$path = __DIR__ . '/../logs/phase7_live_validation_' . date('Ymd_His') . '.json';
file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "\nSummary: attempted={$report['attempted']} successful={$report['successful']} failed={$report['failed']}\n";
echo "Report: {$path}\n";

exit($report['failed'] > 0 ? 1 : 0);
