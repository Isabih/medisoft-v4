#!/usr/bin/env php
<?php
/**
 * Phase 6 — Validate Vital Sign Observation payloads against swagger (no upload).
 *
 * Usage: php rhie-local/scripts/phase6_validate_vitals.php [--samples=10]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieVitalSignObservationPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieVitalSignObservationValidator.php';
require_once __DIR__ . '/../models/GetVitalSignObservationModel.php';
require_once __DIR__ . '/../config/hie_client.php';

$sampleCount = 10;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--samples=(\d+)$/', $arg, $m)) {
        $sampleCount = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$model = new GetVitalSignObservationModel($db);
$hieConfig = require __DIR__ . '/../config/hie_client.php';

echo "=== PHASE 6 VITAL SIGN OBSERVATION VALIDATION ===\n\n";
echo "--- DATABASE SELECTION AUDIT ---\n";
echo json_encode($model->getSelectionAudit(), JSON_PRETTY_PRINT) . "\n\n";

echo "--- SWAGGER ENDPOINT ---\n";
echo json_encode([
    'server'  => $hieConfig['base_url'] . '/shr',
    'path'    => '/Observation/vital-signs',
    'method'  => 'POST',
    'schema'  => 'components/schemas/ObservationVitalSigns',
], JSON_PRETTY_PRINT) . "\n\n";

$rows = $model->getPendingVitalSigns($sampleCount);
$allValid = true;
$typesSeen = [];

echo "--- PAYLOAD VALIDATION ({$sampleCount} samples) ---\n";

foreach ($rows as $idx => $row) {
    $built = RhieVitalSignObservationPayloadBuilder::build($row);
    $validation = RhieVitalSignObservationValidator::validate($built['payload'] ?? []);

    $report = [
        'sample'           => $idx + 1,
        'encount_id'       => $row['encount_id'],
        'vital_id'         => $row['vital_id'],
        'vital_name'       => $row['vital_name'],
        'vital_value'      => $row['vital_value'],
        'visit_encount_id' => $row['visit_encount_id'],
        'observation_type' => $built['observation_type'],
        'build_errors'     => $built['errors'],
        'validation'       => $validation,
        'payload'          => $built['payload'],
    ];

    if ($built['observation_type']) {
        $typesSeen[$built['observation_type']] = ($typesSeen[$built['observation_type']] ?? 0) + 1;
    }

    if ($built['errors'] !== [] || !$validation['valid']) {
        $allValid = false;
    }

    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
}

echo "--- SUMMARY ---\n";
echo json_encode([
    'samples_tested'     => count($rows),
    'all_payloads_valid' => $allValid,
    'observation_types'  => $typesSeen,
], JSON_PRETTY_PRINT) . "\n";

exit($allValid && count($rows) > 0 ? 0 : 1);
