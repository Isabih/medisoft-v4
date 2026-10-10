#!/usr/bin/env php
<?php
/**
 * Phase 9 — Live Medication validation.
 *
 * Usage:
 *   php rhie-local/scripts/phase9_live_validation.php --limit=1
 *   php rhie-local/scripts/phase9_live_validation.php --limit=5
 *   php rhie-local/scripts/phase9_live_validation.php --limit=10
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadMedicationController.php';
require_once __DIR__ . '/../models/GetMedicationModel.php';
require_once __DIR__ . '/../models/MedicationUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = 1;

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
$controller = new UploadMedicationController(
    $readModel,
    $writeModel,
    $hieClient,
    new RhieLogger('medication_live'),
    $dryRun
);

$report = [
    'phase'      => '9',
    'mode'       => $dryRun ? 'dry-run' : 'live',
    'limit'      => $limit,
    'started_at' => date('c'),
    'endpoints'  => [
        'medication_request' => $hieConfig['base_url'] . '/shr/MedicationRequest',
        'medication_admin'   => $hieConfig['base_url'] . '/shr/MedicationAdministration',
    ],
    'uploads'    => [],
];

echo "Phase 9 Live Validation — limit={$limit}" . ($dryRun ? ' (dry-run)' : '') . "\n";

$pending = $readModel->getPendingMedications($limit);
$report['attempted'] = count($pending);

foreach ($pending as $row) {
    echo "Uploading {$row['encount_id']} {$row['product_name']}...\n";
    $result = $controller->processMedication($row['encount_id']);
    $report['uploads'][] = $result;

    if (!$dryRun && $result['success']) {
        $report['post_verification'][] = $controller->verifyOnHie($row['encount_id']);
    }
}

$report['successful'] = count(array_filter($report['uploads'], static fn ($u) => $u['success']));
$report['failed'] = $report['attempted'] - $report['successful'];
$report['finished_at'] = date('c');

$path = __DIR__ . '/../logs/phase9_live_validation_' . date('Ymd_His') . '.json';
file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "\nSummary: attempted={$report['attempted']} successful={$report['successful']} failed={$report['failed']}\n";
echo "Report: {$path}\n";

exit($report['failed'] > 0 ? 1 : 0);
