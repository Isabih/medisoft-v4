#!/usr/bin/env php
<?php
/**
 * Phase 5 — Live Complaint Observation validation (controlled upload).
 *
 * Usage:
 *   php rhie-local/scripts/phase5_live_validation.php --limit=1
 *   php rhie-local/scripts/phase5_live_validation.php --limit=5 --dry-run
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadComplaintObservationController.php';
require_once __DIR__ . '/../models/GetComplaintObservationModel.php';
require_once __DIR__ . '/../models/ComplaintObservationUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = 1;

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
$logger = new RhieLogger('complaint_observation_live');
$controller = new UploadComplaintObservationController($readModel, $writeModel, $hieClient, $logger, $dryRun);

$report = [
    'phase'      => '5',
    'mode'       => $dryRun ? 'dry-run' : 'live',
    'limit'      => $limit,
    'started_at' => date('c'),
    'endpoint'   => $hieConfig['base_url'] . '/shr/Observation/consultation',
    'uploads'    => [],
];

$pending = $readModel->getPendingComplaints($limit);
$report['attempted'] = count($pending);

echo "Phase 5 Live Validation — limit={$limit}" . ($dryRun ? ' (dry-run)' : '') . "\n";

foreach ($pending as $row) {
    echo "Uploading {$row['encount_id']} visit={$row['visit_encount_id']}...\n";
    $result = $controller->processComplaint($row['encount_id']);
    $report['uploads'][] = $result;

    if (!$dryRun && $result['success']) {
        $verify = $controller->verifyOnHie($row['encount_id']);
        $report['post_verification'][] = $verify;
    }
}

$report['successful'] = count(array_filter($report['uploads'], static fn ($u) => $u['success']));
$report['failed'] = $report['attempted'] - $report['successful'];
$report['finished_at'] = date('c');

$path = __DIR__ . '/../logs/phase5_live_validation_' . date('Ymd_His') . '.json';
file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "\nSummary: attempted={$report['attempted']} successful={$report['successful']} failed={$report['failed']}\n";
echo "Report: {$path}\n";

exit($report['failed'] > 0 ? 1 : 0);
