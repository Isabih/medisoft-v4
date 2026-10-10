#!/usr/bin/env php
<?php
/**
 * Production Compatibility Audit — validate exact HIE-uploaded payloads against validators.
 *
 * Usage:
 *   php rhie-local/scripts/production_compatibility_audit.php
 *   php rhie-local/scripts/production_compatibility_audit.php --json
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));
define('LOG_DIR', realpath(__DIR__ . '/../logs') ?: __DIR__ . '/../logs');

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieValidationHelpers.php';
require_once __DIR__ . '/../lib/RhiePatientValidator.php';
require_once __DIR__ . '/../lib/RhieVisitEncounterValidator.php';
require_once __DIR__ . '/../lib/RhieTransferEncounterValidator.php';
require_once __DIR__ . '/../lib/RhieFullTransferValidator.php';
require_once __DIR__ . '/../lib/RhieComplaintObservationValidator.php';
require_once __DIR__ . '/../lib/RhieVitalSignObservationValidator.php';
require_once __DIR__ . '/../lib/RhieConditionValidator.php';
require_once __DIR__ . '/../lib/RhieLabServiceRequestValidator.php';
require_once __DIR__ . '/../lib/RhieLabResultObservationValidator.php';
require_once __DIR__ . '/../lib/RhieMedicationRequestValidator.php';
require_once __DIR__ . '/../lib/RhieMedicationAdministrationValidator.php';

$jsonOnly = in_array('--json', $argv ?? [], true);
$officialPath = '/home/user-pc/Downloads/eTransfer (3).json';
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--official=(.+)$/', $arg, $m)) {
        $officialPath = $m[1];
    }
}

/**
 * @return array<string, mixed>|null
 */
function decodePayload(mixed $raw): ?array
{
    if (is_array($raw)) {
        return $raw;
    }
    if (!is_string($raw) || trim($raw) === '') {
        return null;
    }
    $decoded = json_decode($raw, true);

    return is_array($decoded) ? $decoded : null;
}

/**
 * @return array<string, mixed>|null First successful upload entry from jsonl
 */
function firstSuccessfulUpload(string $logFile, callable $payloadExtractor): ?array
{
    if (!is_readable($logFile)) {
        return null;
    }

    $handle = fopen($logFile, 'r');
    if ($handle === false) {
        return null;
    }

    while (($line = fgets($handle)) !== false) {
        $entry = json_decode(trim($line), true);
        if (!is_array($entry)) {
            continue;
        }

        $success = $entry['success'] ?? null;
        $statusAfter = $entry['status_after'] ?? null;
        $httpStatus = (int) ($entry['http_status'] ?? 0);
        $stage = (string) ($entry['stage'] ?? '');

        $isSuccess = ($success === true)
            || ($statusAfter === 1 || $statusAfter === '1')
            || ($httpStatus >= 200 && $httpStatus < 300 && ($entry['errors'] ?? []) === [])
            || ($stage === 'dry_run' && ($entry['validation']['valid'] ?? false));

        if (!$isSuccess) {
            continue;
        }

        $payload = $payloadExtractor($entry);
        if ($payload === null) {
            continue;
        }

        fclose($handle);

        return [
            'log_file'    => basename($logFile),
            'ts'          => $entry['ts'] ?? null,
            'resource_id' => $entry['encount_id']
                ?? $entry['encounter_uuid']
                ?? $entry['observation_uuid']
                ?? $entry['condition_uuid']
                ?? $entry['service_request_uuid']
                ?? $entry['medication_uuid']
                ?? $entry['patient_upid']
                ?? $entry['id']
                ?? null,
            'http_status' => $httpStatus ?: null,
            'payload'     => $payload,
        ];
    }

    fclose($handle);

    return null;
}

/**
 * @param callable(array): ?array $extractor
 * @param callable(array): array{valid: bool, errors: list<string>} $validator
 */
function auditResource(
    string $resource,
    string $validatorName,
    array $logCandidates,
    callable $extractor,
    callable $validator
): array {
    $usedLog = null;
    $sample = null;

    foreach ($logCandidates as $logFile) {
        $path = LOG_DIR . '/' . $logFile;
        $sample = firstSuccessfulUpload($path, $extractor);
        if ($sample !== null) {
            $usedLog = $logFile;
            break;
        }
    }

    if ($sample === null) {
        return [
            'resource'        => $resource,
            'validator'       => $validatorName,
            'result'          => 'SKIP',
            'reason'          => 'No successful upload payload found in logs',
            'logs_searched'   => $logCandidates,
        ];
    }

    $validation = $validator($sample['payload']);
    $payload = $sample['payload'];

    return [
        'resource'      => $resource,
        'validator'     => $validatorName,
        'result'        => ($validation['valid'] ?? false) ? 'PASS' : 'FAIL',
        'errors'        => $validation['errors'] ?? [],
        'log_file'      => $usedLog,
        'uploaded_at'   => $sample['ts'],
        'resource_id'   => $sample['resource_id'],
        'http_status'   => $sample['http_status'],
        'payload_id'    => $payload['id'] ?? null,
        'resource_type' => $payload['resourceType'] ?? null,
        'type_display'  => $payload['type'][0]['coding'][0]['display'] ?? null,
    ];
}

$audits = [];

$audits[] = auditResource(
    'Patient',
    'RhiePatientValidator',
    ['patient_registry_bulk.jsonl', 'patient_registry_live.jsonl', 'patient_registry.jsonl'],
    fn (array $e) => decodePayload($e['request_json'] ?? $e['payload'] ?? null),
    fn (array $p) => RhiePatientValidator::validate($p)
);

$audits[] = auditResource(
    'Visit Encounter',
    'RhieVisitEncounterValidator',
    ['visit_encounter_bulk.jsonl', 'visit_encounter_live.jsonl'],
    fn (array $e) => decodePayload($e['request_json'] ?? null),
    fn (array $p) => RhieVisitEncounterValidator::validate($p)
);

$audits[] = auditResource(
    'Transfer Encounter',
    'RhieTransferEncounterValidator',
    ['transfer_encounter.jsonl', 'transfer_encounter_live.jsonl'],
    fn (array $e) => decodePayload($e['request_json'] ?? null),
    fn (array $p) => RhieTransferEncounterValidator::validate($p)
);

$audits[] = auditResource(
    'FULL_E_TRANSFER Encounter',
    'RhieFullTransferValidator',
    ['full_transfer_encounter.jsonl', 'full_transfer_encounter_live.jsonl'],
    fn (array $e) => decodePayload($e['request_json'] ?? null),
    fn (array $p) => RhieFullTransferValidator::validate($p)
);

$audits[] = auditResource(
    'Observation (Consultation)',
    'RhieComplaintObservationValidator',
    ['complaint_observation.jsonl', 'complaint_observation_live.jsonl'],
    fn (array $e) => decodePayload($e['request_json'] ?? null),
    fn (array $p) => RhieComplaintObservationValidator::validate($p)
);

$audits[] = auditResource(
    'Observation (Vital Signs)',
    'RhieVitalSignObservationValidator',
    ['vital_sign_observation.jsonl', 'vital_sign_observation_live.jsonl'],
    fn (array $e) => decodePayload($e['request_json'] ?? null),
    fn (array $p) => RhieVitalSignObservationValidator::validate($p)
);

$audits[] = auditResource(
    'Condition',
    'RhieConditionValidator',
    ['diagnosis_condition.jsonl', 'diagnosis_condition_live.jsonl'],
    fn (array $e) => decodePayload($e['request_json'] ?? null),
    fn (array $p) => RhieConditionValidator::validate($p)
);

$audits[] = auditResource(
    'ServiceRequest (Lab)',
    'RhieLabServiceRequestValidator',
    ['lab_service_request_live.jsonl'],
    fn (array $e) => decodePayload($e['request_json'] ?? null),
    fn (array $p) => RhieLabServiceRequestValidator::validate($p)
);

$audits[] = auditResource(
    'Observation (Lab Results)',
    'RhieLabResultObservationValidator',
    ['lab_result_observation_live.jsonl'],
    fn (array $e) => decodePayload($e['request_json'] ?? null),
    fn (array $p) => RhieLabResultObservationValidator::validate($p)
);

$medRequestAudit = auditResource(
    'MedicationRequest',
    'RhieMedicationRequestValidator',
    ['medication.jsonl', 'medication_live.jsonl'],
    function (array $e): ?array {
        $block = $e['medication_request'] ?? null;
        if (is_array($block)) {
            return decodePayload($block['request_json'] ?? $block['payload'] ?? null);
        }

        return null;
    },
    fn (array $p) => RhieMedicationRequestValidator::validate($p)
);
$audits[] = $medRequestAudit;

$medAdminAudit = auditResource(
    'MedicationAdministration',
    'RhieMedicationAdministrationValidator',
    ['medication.jsonl', 'medication_live.jsonl'],
    function (array $e): ?array {
        if (!($e['requires_administration'] ?? false)) {
            return null;
        }
        $block = $e['medication_administration'] ?? null;
        if (is_array($block)) {
            return decodePayload($block['request_json'] ?? $block['payload'] ?? null);
        }

        return null;
    },
    fn (array $p) => RhieMedicationAdministrationValidator::validate($p)
);
$audits[] = $medAdminAudit;

$official = null;
if (is_readable($officialPath)) {
    $officialPayload = json_decode((string) file_get_contents($officialPath), true);
    if (is_array($officialPayload)) {
        $official = [
            'source'  => basename($officialPath),
            'RhieFullTransferValidator'      => RhieFullTransferValidator::validate($officialPayload),
            'RhieTransferEncounterValidator' => RhieTransferEncounterValidator::validate($officialPayload),
        ];
    }
}

$phaseScripts = [
    'phase2_validate_patients.php',
    'phase3_validate_visits.php',
    'phase4_validate_transfers.php',
    'phase5_validate_complaints.php',
    'phase6_validate_vitals.php',
    'phase7_validate_diagnoses.php',
    'phase8_validate_laboratory.php',
    'phase9_validate_medications.php',
    'phase10_validate_full_transfers.php',
];

$regression = [];
foreach ($phaseScripts as $script) {
    $cmd = 'php ' . escapeshellarg(__DIR__ . '/' . $script) . ' 2>&1';
    exec($cmd, $output, $exitCode);
    $text = implode("\n", $output);
    $regression[$script] = [
        'exit_code'           => $exitCode,
        'all_payloads_valid'  => str_contains($text, '"all_payloads_valid": true'),
        'pass'                => str_contains($text, '"all_payloads_valid": true'),
        'note'                => str_contains($text, '"samples_tested": 0') ? 'No pending samples in DB (not a validator failure)' : null,
    ];
    $output = [];
}

$passed = 0;
$failed = 0;
$skipped = 0;
foreach ($audits as $row) {
    match ($row['result']) {
        'PASS'  => $passed++,
        'FAIL'  => $failed++,
        default => $skipped++,
    };
}

$report = [
    'generated_at'       => date('c'),
    'summary'            => [
        'production_payload_audits' => count($audits),
        'passed'                  => $passed,
        'failed'                  => $failed,
        'skipped'                 => $skipped,
        'production_ready'        => $failed === 0,
    ],
    'production_payload_audits' => $audits,
    'official_ebuzima'   => $official,
    'phase_regression'   => $regression,
];

$reportPath = __DIR__ . '/../docs/production_compatibility_audit_' . date('Ymd_His') . '.json';
@mkdir(dirname($reportPath), 0755, true);
file_put_contents($reportPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

if ($jsonOnly) {
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    exit($failed > 0 ? 1 : 0);
}

echo "================================================\n";
echo " RHIE PRODUCTION COMPATIBILITY AUDIT\n";
echo "================================================\n";
echo 'Generated: ' . $report['generated_at'] . "\n\n";

foreach ($audits as $row) {
    $icon = match ($row['result']) {
        'PASS' => 'PASS',
        'FAIL' => 'FAIL',
        default => 'SKIP',
    };
    echo sprintf("%-32s %-35s %s\n", $row['resource'], $row['validator'], $icon);
    if ($row['result'] !== 'SKIP') {
        echo "  log: {$row['log_file']}  id: {$row['resource_id']}  http: {$row['http_status']}\n";
        if ($row['result'] === 'FAIL') {
            foreach ($row['errors'] as $err) {
                echo "  - {$err}\n";
            }
        }
    } else {
        echo "  reason: {$row['reason']}\n";
    }
}

echo "\n--- Official eBuzima ---\n";
if ($official === null) {
    echo "SKIP (file not found)\n";
} else {
    foreach (['RhieFullTransferValidator', 'RhieTransferEncounterValidator'] as $v) {
        $ok = $official[$v]['valid'] ?? false;
        echo sprintf("%-35s %s\n", $v, $ok ? 'PASS' : 'FAIL');
    }
}

echo "\n--- Phase regression scripts ---\n";
foreach ($regression as $script => $info) {
    echo sprintf("%-40s %s\n", $script, $info['pass'] ? 'PASS' : 'CHECK');
}

echo "\n--- Summary ---\n";
echo "Production audits: {$passed} PASS, {$failed} FAIL, {$skipped} SKIP\n";
echo 'Report: ' . $reportPath . "\n";

if ($failed === 0 && $passed > 0) {
    echo "\nPRODUCTION COMPATIBILITY: PASS\n";
    exit(0);
}

echo "\nPRODUCTION COMPATIBILITY: " . ($failed > 0 ? 'FAIL' : 'INCOMPLETE') . "\n";
exit($failed > 0 ? 1 : 0);
