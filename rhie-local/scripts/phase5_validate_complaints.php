#!/usr/bin/env php
<?php
/**
 * Phase 5 — Validate Complaint Observation payloads against swagger (no upload).
 *
 * Usage: php rhie-local/scripts/phase5_validate_complaints.php [--samples=5]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieComplaintObservationPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieComplaintObservationValidator.php';
require_once __DIR__ . '/../models/GetComplaintObservationModel.php';
require_once __DIR__ . '/../config/hie_client.php';

$sampleCount = 5;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--samples=(\d+)$/', $arg, $m)) {
        $sampleCount = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$model = new GetComplaintObservationModel($db);
$hieConfig = require __DIR__ . '/../config/hie_client.php';

echo "=== PHASE 5 COMPLAINT OBSERVATION VALIDATION ===\n\n";
echo "--- DATABASE SELECTION AUDIT ---\n";
echo json_encode($model->getSelectionAudit(), JSON_PRETTY_PRINT) . "\n\n";

echo "--- SWAGGER ENDPOINT ---\n";
echo json_encode([
    'server'  => $hieConfig['base_url'] . '/shr',
    'path'    => '/Observation/consultation',
    'method'  => 'POST',
    'schema'  => 'components/schemas/ObservationConsultation',
], JSON_PRETTY_PRINT) . "\n\n";

$rows = $model->getPendingComplaints($sampleCount);
$allValid = true;

echo "--- PAYLOAD VALIDATION ({$sampleCount} samples) ---\n";

foreach ($rows as $idx => $row) {
    $built = RhieComplaintObservationPayloadBuilder::build($row);
    $validation = RhieComplaintObservationValidator::validate($built['payload'] ?? []);

    $report = [
        'sample'              => $idx + 1,
        'encount_id'          => $row['encount_id'],
        'visit_encount_id'    => $row['visit_encount_id'],
        'transfer_encount_id' => $row['transfer_encount_id'],
        'source_id'           => $row['source_id'],
        'client_id'           => $row['client_id'],
        'patient_upid'        => $row['patient_upid'],
        'complaint_text'      => $row['complaint_text'],
        'build_errors'        => $built['errors'],
        'validation'          => $validation,
        'payload'             => $built['payload'],
    ];

    if ($built['errors'] !== [] || !$validation['valid']) {
        $allValid = false;
    }

    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
}

echo "--- SUMMARY ---\n";
echo json_encode([
    'samples_tested'     => count($rows),
    'all_payloads_valid' => $allValid,
], JSON_PRETTY_PRINT) . "\n";

exit($allValid && count($rows) > 0 ? 0 : 1);
