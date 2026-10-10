#!/usr/bin/env php
<?php
/**
 * Phase 8 — Validate Laboratory payloads (ServiceRequest + Observation, no upload).
 *
 * Usage: php rhie-local/scripts/phase8_validate_laboratory.php [--samples=10]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieLabServiceRequestPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieLabServiceRequestValidator.php';
require_once __DIR__ . '/../lib/RhieLabResultObservationPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieLabResultObservationValidator.php';
require_once __DIR__ . '/../models/GetLabServiceRequestModel.php';
require_once __DIR__ . '/../models/GetLabResultObservationModel.php';
require_once __DIR__ . '/../config/hie_client.php';

$sampleCount = 10;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--samples=(\d+)$/', $arg, $m)) {
        $sampleCount = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$requestModel = new GetLabServiceRequestModel($db);
$resultModel = new GetLabResultObservationModel($db);
$hieConfig = require __DIR__ . '/../config/hie_client.php';

echo "=== PHASE 8 LABORATORY VALIDATION ===\n\n";
echo "--- WORKFLOW (from swagger.yaml) ---\n";
echo "1. POST /shr/ServiceRequest/lab  (lab order — SNOMED CT code)\n";
echo "2. POST /shr/Observation/lab-results  (lab result — LOINC code)\n";
echo "DiagnosticReport: NOT in swagger — not used\n\n";

echo "--- DATABASE SELECTION AUDIT (lab_request) ---\n";
echo json_encode($requestModel->getSelectionAudit(), JSON_PRETTY_PRINT) . "\n\n";

echo "--- DATABASE SELECTION AUDIT (lab results) ---\n";
echo json_encode($resultModel->getSelectionAudit(), JSON_PRETTY_PRINT) . "\n\n";

$requests = $requestModel->getPendingRequests($sampleCount);
$results  = $resultModel->getPreviewResults($sampleCount);

$requestValid = 0;
$resultValid  = 0;

echo "--- SERVICE REQUEST PAYLOAD SAMPLES ---\n";
foreach ($requests as $i => $row) {
    $built = RhieLabServiceRequestPayloadBuilder::build($row);
    $validation = $built['payload'] !== null
        ? RhieLabServiceRequestValidator::validate($built['payload'])
        : ['valid' => false, 'errors' => $built['errors']];

    if ($validation['valid']) {
        $requestValid++;
    }

    echo "\nSample " . ($i + 1) . " — {$row['encount_id']} act={$row['act_name']}\n";
    echo 'Valid: ' . ($validation['valid'] ? 'YES' : 'NO') . "\n";
    if (!$validation['valid']) {
        echo 'Errors: ' . json_encode($validation['errors']) . "\n";
    }
    if ($built['payload'] !== null) {
        echo json_encode($built['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }
}

echo "\n--- LAB RESULT OBSERVATION PAYLOAD SAMPLES ---\n";
foreach ($results as $i => $row) {
    $built = RhieLabResultObservationPayloadBuilder::build($row);
    $validation = $built['payload'] !== null
        ? RhieLabResultObservationValidator::validate($built['payload'])
        : ['valid' => false, 'errors' => $built['errors']];

    if ($validation['valid']) {
        $resultValid++;
    }

    echo "\nSample " . ($i + 1) . " — {$row['encount_id']} act={$row['act_name']} result={$row['pos_neg_result']}\n";
    echo 'Valid: ' . ($validation['valid'] ? 'YES' : 'NO') . "\n";
    if (!$validation['valid']) {
        echo 'Errors: ' . json_encode($validation['errors']) . "\n";
    }
    if ($built['payload'] !== null) {
        echo json_encode($built['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }
}

echo "\n--- SUMMARY ---\n";
echo json_encode([
    'request_samples_tested'  => count($requests),
    'request_payloads_valid'  => $requestValid,
    'result_samples_tested'   => count($results),
    'result_payloads_valid'   => $resultValid,
    'all_payloads_valid'      => $requestValid === count($requests) && $resultValid === count($results),
    'endpoints'               => [
        'service_request' => $hieConfig['base_url'] . '/shr/ServiceRequest/lab',
        'lab_result'      => $hieConfig['base_url'] . '/shr/Observation/lab-results',
    ],
], JSON_PRETTY_PRINT) . "\n";

exit(($requestValid === count($requests) && $resultValid === count($results)) ? 0 : 1);
