#!/usr/bin/env php
<?php
/**
 * Phase 2 validation — generate real Patient payloads, validate against Swagger rules,
 * and report database selection audit. Does NOT upload to HIE.
 *
 * Usage: php rhie-local/scripts/phase2_validate_patients.php [--samples=N]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhiePatientPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhiePatientValidator.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../config/hie_client.php';

$sampleCount = 5;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--samples=(\d+)$/', $arg, $m)) {
        $sampleCount = max(1, (int) $m[1]);
    }
}

$hieConfig = require __DIR__ . '/../config/hie_client.php';

$db = (new Database())->connect();
$model = new GetPatientModel($db);

echo "=== PHASE 2 PATIENT REGISTRY VALIDATION ===\n\n";

echo "--- DATABASE SELECTION AUDIT ---\n";
$audit = $model->getSelectionAudit();
echo json_encode($audit, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

echo "--- SWAGGER ENDPOINT ---\n";
echo json_encode([
    'server'  => $hieConfig['base_url'] . '/clientregistry',
    'path'    => '/Patient',
    'method'  => 'POST',
    'headers' => [
        'Content-Type' => $hieConfig['patient']['content_type'],
        'Accept'       => $hieConfig['patient']['accept'],
        'Authorization'=> 'Basic (credentials from config/hie.php)',
    ],
    'success_http_status' => [200, 201],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

$upids = $model->sampleUpids($sampleCount);
echo "--- PAYLOAD VALIDATION ({$sampleCount} samples) ---\n";

$allValid = true;
$reports  = [];

foreach ($upids as $idx => $upid) {
    $row = $model->getPatientRowByUpid($upid);
    $built = RhiePatientPayloadBuilder::build($row ?? []);
    $validation = RhiePatientValidator::validate($built['payload'] ?? []);

    $report = [
        'sample'     => $idx + 1,
        'upid'       => $upid,
        'patient_id' => $row['patient_id'] ?? null,
        'build_errors' => $built['errors'],
        'validation'   => $validation,
        'payload'      => $built['payload'],
    ];

    if ($built['errors'] !== [] || !$validation['valid']) {
        $allValid = false;
    }

    $reports[] = $report;
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
}

echo "--- SUMMARY ---\n";
echo json_encode([
    'samples_tested'      => count($reports),
    'all_payloads_valid'  => $allValid,
    'upload_would_run'    => false,
    'status_update_rule'  => 'upid_patients.status set to 2 ONLY after HTTP 200/201 with Patient response',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

exit($allValid ? 0 : 1);
