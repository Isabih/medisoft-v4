#!/usr/bin/env php
<?php
/**
 * Phase 7 — Validate Diagnosis Condition payloads (no upload).
 *
 * Usage: php rhie-local/scripts/phase7_validate_diagnoses.php [--samples=10]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieConditionPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieConditionValidator.php';
require_once __DIR__ . '/../models/GetDiagnosisConditionModel.php';
require_once __DIR__ . '/../config/hie_client.php';

$sampleCount = 10;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--samples=(\d+)$/', $arg, $m)) {
        $sampleCount = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$model = new GetDiagnosisConditionModel($db);
$hieConfig = require __DIR__ . '/../config/hie_client.php';

echo "=== PHASE 7 DIAGNOSIS CONDITION VALIDATION ===\n\n";
echo "--- DATABASE SELECTION AUDIT ---\n";
echo json_encode($model->getSelectionAudit(), JSON_PRETTY_PRINT) . "\n\n";

echo "--- SWAGGER ENDPOINT ---\n";
echo json_encode([
    'server'  => $hieConfig['base_url'] . '/shr',
    'path'    => '/Condition',
    'method'  => 'POST',
    'schema'  => 'components/schemas/Condition',
], JSON_PRETTY_PRINT) . "\n\n";

$rows = $model->getPendingDiagnoses($sampleCount);
$allValid = true;

echo "--- PAYLOAD VALIDATION ({$sampleCount} samples) ---\n";

foreach ($rows as $idx => $row) {
    $built = RhieConditionPayloadBuilder::build($row);
    $validation = RhieConditionValidator::validate($built['payload'] ?? []);

    $report = [
        'sample'           => $idx + 1,
        'encount_id'       => $row['encount_id'],
        'diag_id'          => $row['diag_id'],
        'diagnosis_text'   => $row['diagnosis_text'],
        'db_code'          => $row['db_code'],
        'visit_encount_id' => $row['visit_encount_id'],
        'build_errors'     => $built['errors'],
        'validation'       => $validation,
        'payload'          => $built['payload'],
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
