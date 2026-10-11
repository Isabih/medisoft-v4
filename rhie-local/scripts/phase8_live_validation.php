#!/usr/bin/env php
<?php
/**
 * Phase 8 — Live Laboratory validation (requests first, then results).
 *
 * Usage:
 *   php rhie-local/scripts/phase8_live_validation.php --limit=1
 *   php rhie-local/scripts/phase8_live_validation.php --limit=5
 *   php rhie-local/scripts/phase8_live_validation.php --limit=10
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadLabServiceRequestController.php';
require_once __DIR__ . '/../controllers/UploadLabResultObservationController.php';
require_once __DIR__ . '/../models/GetLabServiceRequestModel.php';
require_once __DIR__ . '/../models/GetLabResultObservationModel.php';
require_once __DIR__ . '/../models/LabServiceRequestUploadModel.php';
require_once __DIR__ . '/../models/LabResultObservationUploadModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = 1;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$hieClient = new RhieHieClient($hieConfig);

$requestRead = new GetLabServiceRequestModel($db);
$requestWrite = new LabServiceRequestUploadModel($db);
$resultRead = new GetLabResultObservationModel($db);
$resultWrite = new LabResultObservationUploadModel($db);

$requestController = new UploadLabServiceRequestController(
    $requestRead,
    $requestWrite,
    $hieClient,
    new RhieLogger('lab_service_request_live'),
    $dryRun
);
$resultController = new UploadLabResultObservationController(
    $resultRead,
    $resultWrite,
    $hieClient,
    new RhieLogger('lab_result_observation_live'),
    $dryRun
);

$report = [
    'phase'       => '8',
    'mode'        => $dryRun ? 'dry-run' : 'live',
    'limit'       => $limit,
    'started_at'  => date('c'),
    'endpoints'   => [
        'service_request' => $hieConfig['base_url'] . '/shr/ServiceRequest/lab',
        'lab_result'      => $hieConfig['base_url'] . '/shr/Observation/lab-results',
    ],
    'lab_requests' => [],
    'lab_results'  => [],
];

echo "Phase 8 Live Validation — limit={$limit}" . ($dryRun ? ' (dry-run)' : '') . "\n\n";

echo "=== Step 1: Lab ServiceRequests ===\n";
$pendingRequests = $requestRead->getPendingRequests($limit);
foreach ($pendingRequests as $row) {
    echo "Uploading request {$row['encount_id']} act={$row['act_name']}...\n";
    $result = $requestController->processRequest($row['encount_id']);
    $report['lab_requests'][] = $result;

    if (!$dryRun && $result['success']) {
        $report['request_verification'][] = $requestController->verifyOnHie($row['encount_id']);
    }
}

echo "\n=== Step 2: Lab Result Observations ===\n";
$pendingResults = $resultRead->getPendingResults($limit);
foreach ($pendingResults as $row) {
    echo "Uploading result {$row['encount_id']} act={$row['act_name']}...\n";
    $result = $resultController->processResult($row['encount_id']);
    $report['lab_results'][] = $result;

    if (!$dryRun && $result['success']) {
        $report['result_verification'][] = $resultController->verifyOnHie($row['encount_id']);
    }
}

$reqOk = count(array_filter($report['lab_requests'], static fn ($u) => $u['success']));
$resOk = count(array_filter($report['lab_results'], static fn ($u) => $u['success']));
$reqFail = count($report['lab_requests']) - $reqOk;
$resFail = count($report['lab_results']) - $resOk;

$report['summary'] = [
    'requests_attempted'  => count($report['lab_requests']),
    'requests_successful' => $reqOk,
    'requests_failed'     => $reqFail,
    'results_attempted'   => count($report['lab_results']),
    'results_successful'  => $resOk,
    'results_failed'      => $resFail,
];
$report['finished_at'] = date('c');

$path = __DIR__ . '/../logs/phase8_live_validation_' . date('Ymd_His') . '.json';
file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "\nSummary:\n";
echo "  Requests: attempted=" . count($report['lab_requests']) . " successful={$reqOk} failed={$reqFail}\n";
echo "  Results:  attempted=" . count($report['lab_results']) . " successful={$resOk} failed={$resFail}\n";
echo "Report: {$path}\n";

exit(($reqFail + $resFail) > 0 ? 1 : 0);
