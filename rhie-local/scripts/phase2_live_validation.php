#!/usr/bin/env php
<?php
/**
 * Phase 2.5 — Live Patient Registry validation runner.
 *
 * Runs controlled live upload, post-upload DB + HIE verification, writes report.
 *
 * Usage:
 *   php rhie-local/scripts/phase2_live_validation.php --limit=5
 *   php rhie-local/scripts/phase2_live_validation.php --limit=1 --dry-run
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieUploadFailureClassifier.php';
require_once __DIR__ . '/../controllers/UploadPatientController.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../models/PatientRegistryModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$limit  = 5;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$readModel = new GetPatientModel($db);
$writeModel = new PatientRegistryModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('patient_registry_live');
$controller = new UploadPatientController($readModel, $writeModel, $hieClient, $logger, $dryRun);

$report = [
    'phase'       => '2.5',
    'mode'        => $dryRun ? 'dry-run' : 'live',
    'limit'       => $limit,
    'started_at'  => date('c'),
    'endpoint'    => $hieConfig['base_url'] . '/clientregistry/Patient',
    'attempted'   => 0,
    'successful'  => 0,
    'failed'      => 0,
    'skipped'     => 0,
    'uploads'     => [],
    'failures_by_category' => [],
    'failure_details'      => [],
    'post_verification'    => [],
];

$pending = $readModel->getPendingUpidsForUpload($limit);
$report['attempted'] = count($pending);

echo "Phase 2.5 Live Validation — limit={$limit}" . ($dryRun ? ' (dry-run)' : '') . "\n";
echo str_repeat('=', 50) . "\n";

foreach ($pending as $item) {
    echo "Uploading {$item['upid']} (client {$item['patient_id']})...\n";
    $result = $controller->processUpid($item['upid'], $item['patient_id']);

    $uploadRecord = [
        'upid'              => $result['upid'],
        'client_id'         => $result['client_id'],
        'success'           => $result['success'],
        'stage'             => $result['stage'],
        'http_status'       => $result['http_status'],
        'status_before'     => $result['status_before'],
        'status_after'      => $result['status_after'],
        'status_change'     => $result['status_change'],
        'failure_category'  => $result['failure_category'],
        'errors'            => $result['errors'],
        'processing_ms'     => $result['http']['processing_ms'] ?? null,
        'operation_outcome' => $result['http']['operation_outcome'] ?? null,
        'request_json'      => $result['payload'],
        'response_json'     => $result['response'] ?? null,
        'response_headers'  => $result['http']['response_headers'] ?? null,
    ];

    $report['uploads'][] = $uploadRecord;

    if ($result['success']) {
        $report['successful']++;
    } elseif (in_array($result['stage'], ['fetch', 'build', 'validate'], true)) {
        $report['skipped']++;
    } else {
        $report['failed']++;
        $classified = RhieUploadFailureClassifier::classify($result);
        $cat = $classified['category'];
        $report['failures_by_category'][$cat] = ($report['failures_by_category'][$cat] ?? 0) + 1;
        $report['failure_details'][] = [
            'upid'              => $result['upid'],
            'client_id'         => $result['client_id'],
            'http_status'       => $result['http_status'],
            'failure_category'  => $cat,
            'reason'            => $classified['reason'],
            'operation_outcome' => $result['http']['operation_outcome'] ?? null,
        ];
    }
}

// Post-upload verification
foreach ($report['uploads'] as $upload) {
    $verify = [
        'upid'           => $upload['upid'],
        'client_id'      => $upload['client_id'],
        'db_status'      => $readModel->getUpidStatus($upload['upid']),
        'expected_status'=> $upload['success'] ? RhieStatus::UPID_UPLOADED : $upload['status_before'],
        'db_correct'     => false,
        'hie_verified'   => null,
    ];

    if ($upload['success']) {
        $verify['db_correct'] = ($verify['db_status'] === RhieStatus::UPID_UPLOADED);
        if (!$dryRun) {
            $hieCheck = $controller->verifyOnHie($upload['upid']);
            $verify['hie_verified'] = $hieCheck['found_on_hie'];
            $verify['hie_get_status'] = $hieCheck['http_status'];
        }
    } else {
        $verify['db_correct'] = ($verify['db_status'] === $upload['status_before']);
    }

    $report['post_verification'][] = $verify;
}

$report['finished_at'] = date('c');
$report['all_db_updates_correct'] = !in_array(false, array_column($report['post_verification'], 'db_correct'), true);
$report['all_successful_on_hie'] = $dryRun
    ? null
    : array_reduce(
        array_filter($report['post_verification'], static fn ($v) => ($v['expected_status'] ?? null) === RhieStatus::UPID_UPLOADED),
        static fn ($ok, $v) => $ok && ($v['hie_verified'] === true),
        true
    );

$reportPath = __DIR__ . '/../logs/phase2_live_validation_' . date('Ymd_His') . '.json';
file_put_contents($reportPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "\nSummary: attempted={$report['attempted']} successful={$report['successful']} failed={$report['failed']} skipped={$report['skipped']}\n";
echo "Report: {$reportPath}\n";

exit($report['failed'] > 0 ? 1 : 0);
