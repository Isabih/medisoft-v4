<?php
/**
 * Standalone manual integration test — upload ONE Referral Clinical Summary to Rwanda HIE.
 *
 * Does NOT modify pipeline, schedules, or other upload types.
 *
 * Usage:
 *   php rhie-local/tests/manual_referral_summary_single_upload.php
 *   php rhie-local/tests/manual_referral_summary_single_upload.php --encount-id=UUID
 *   php rhie-local/tests/manual_referral_summary_single_upload.php --dry-run
 *   php rhie-local/tests/manual_referral_summary_single_upload.php --mark   # mark DB uploaded on success
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieReferralSummaryPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieReferralSummaryValidator.php';
require_once __DIR__ . '/../models/GetReferralSummaryObservationModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$markOnSuccess = in_array('--mark', $argv ?? [], true);
$encountId = null;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--encount-id=(.+)$/', $arg, $m)) {
        $encountId = trim($m[1]);
    }
}

$db = (new Database())->connect();
$readModel = new GetReferralSummaryObservationModel($db);
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$hieClient = new RhieHieClient($hieConfig);

$startedAt = microtime(true);
$report = [
    'test' => 'referral_clinical_summary_single_upload',
    'timestamp' => date('c'),
    'dry_run' => $dryRun,
    'mark_on_success' => $markOnSuccess,
    'hie_base_url' => $hieConfig['base_url'] ?? null,
    'candidate' => null,
    'pre_checks' => [],
    'validation' => null,
    'post' => null,
    'get_verification' => null,
    'comparison' => null,
    'conclusion' => null,
];

// --- Select candidate with patient + visit + transfer uploaded ---
if ($encountId !== null) {
    $row = $readModel->getSummaryByEncountId($encountId);
} else {
    $sql = "SELECT ep.encount_id
            FROM encounter_patients ep
            INNER JOIN encounter_main ve
                ON ve.client_id = ep.client_id AND ve.date = ep.date AND ve.type = 'VISIT_ENCOUNTER'
            INNER JOIN encounter_main et
                ON et.client_id = ep.client_id AND et.date = ep.date AND et.type = 'E_TRANSFER'
            INNER JOIN upid_patients up ON up.patient_id = ep.client_id
            INNER JOIN referral r ON r.id = ep.source_id AND r.client_id = ep.client_id AND r.deleted = 0
            WHERE ep.type = 'referral'
              AND ep.rhie_status = 2
              AND ve.rhie_status = 1
              AND et.rhie_status = 1
              AND up.status = 2
              AND up.upid NOT LIKE 'UP%'
              AND r.referral_reason_id IS NOT NULL AND TRIM(r.referral_reason_id) != ''
            ORDER BY ep.date DESC
            LIMIT 1";
    $firstId = $db->query($sql)->fetchColumn();
    $row = $firstId ? $readModel->getSummaryByEncountId((string) $firstId) : null;
}

if ($row === null) {
    $report['conclusion'] = [
        'ready_for_pipeline' => false,
        'reason' => 'No eligible candidate found (patient+visit+transfer uploaded, referral summary pending).',
    ];
    saveReport($report, $startedAt);
    fwrite(STDERR, "No eligible candidate.\n");
    exit(1);
}

$report['candidate'] = [
    'encount_id' => $row['encount_id'],
    'client_id' => (int) $row['client_id'],
    'visit_date' => $row['visit_date'],
    'patient_upid' => $row['patient_upid'],
    'visit_encount_id' => $row['visit_encount_id'],
    'referral_reason' => $row['referral_reason'],
    'referral_type' => $row['referral_type'],
];

echo "Candidate: encount_id={$row['encount_id']} client={$row['client_id']} upid={$row['patient_upid']}\n";
echo "Visit UUID: {$row['visit_encount_id']}\n\n";

// --- Pre-checks on HIE ---
$patientCheck = $hieClient->getPatientByIdentifier((string) $row['patient_upid']);
$report['pre_checks']['patient'] = summarizeHttp($patientCheck);

$visitCheck = $hieClient->getEncounterById((string) $row['visit_encount_id']);
$report['pre_checks']['visit'] = summarizeHttp($visitCheck);

$existingObs = $hieClient->getObservationById((string) $row['encount_id']);
$report['pre_checks']['observation_before_upload'] = summarizeHttp($existingObs);

$patientOk = patientExists($patientCheck['response_json'] ?? null);
$visitOk = isEncounter($visitCheck['response_json'] ?? null, (string) $row['visit_encount_id']);
$alreadyOnHie = isObservation($existingObs['response_json'] ?? null, (string) $row['encount_id']);

echo 'Patient on HIE: ' . ($patientOk ? 'yes' : 'no') . "\n";
echo 'Visit on HIE: ' . ($visitOk ? 'yes' : 'no') . "\n";
echo 'Observation already on HIE: ' . ($alreadyOnHie ? 'yes' : 'no') . "\n\n";

if (!$patientOk || !$visitOk) {
    $report['conclusion'] = [
        'ready_for_pipeline' => false,
        'reason' => 'Pre-check failed: patient or visit not found on HIE.',
    ];
    saveReport($report, $startedAt);
    exit(1);
}

// --- Build payload ---
$built = RhieReferralSummaryPayloadBuilder::build($row);
$validation = $built['payload'] !== null
    ? RhieReferralSummaryValidator::validate($built['payload'])
    : ['valid' => false, 'errors' => $built['errors']];

$report['validation'] = $validation;
$report['payload'] = $built['payload'];

echo "Payload build: " . ($built['payload'] !== null ? 'OK' : 'FAILED') . "\n";
if ($built['errors'] !== []) {
    echo 'Build errors: ' . implode('; ', $built['errors']) . "\n";
}
echo "Swagger validation: " . ($validation['valid'] ? 'PASS' : 'FAIL') . "\n";
if (!$validation['valid']) {
    echo 'Validation errors: ' . implode('; ', $validation['errors']) . "\n";
    $report['conclusion'] = [
        'ready_for_pipeline' => false,
        'reason' => 'Local swagger validation failed before upload.',
    ];
    saveReport($report, $startedAt);
    exit(1);
}

echo "\n--- Request payload ---\n";
echo json_encode($built['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

if ($dryRun) {
    $report['conclusion'] = [
        'ready_for_pipeline' => null,
        'reason' => 'Dry run — payload generated and validated; no POST performed.',
    ];
    saveReport($report, $startedAt);
    echo "Dry run complete. Report saved.\n";
    exit(0);
}

if ($alreadyOnHie) {
    echo "Observation already exists on HIE — skipping POST, running GET comparison only.\n";
    $postResult = [
        'skipped' => true,
        'reason' => 'Resource already present on HIE before POST',
        'http_status' => $existingObs['http_status'] ?? null,
    ];
} else {
    // --- POST upload ---
    $postResult = $hieClient->postConsultationObservation($built['payload']);
    $report['post'] = [
        'url' => ($hieConfig['base_url'] ?? '') . ($postResult['endpoint'] ?? '/shr/Observation/consultation'),
        'method' => $postResult['method'] ?? 'POST',
        'request_headers' => $postResult['headers'] ?? [],
        'request_json' => json_decode($postResult['request_json'] ?? '{}', true),
        'response_headers' => $postResult['response_headers'] ?? [],
        'response_body' => $postResult['response_body'] ?? null,
        'response_json' => $postResult['response_json'] ?? null,
        'http_status' => $postResult['http_status'] ?? null,
        'processing_ms' => $postResult['processing_ms'] ?? null,
        'operation_outcome' => $postResult['operation_outcome'] ?? null,
        'curl_error' => $postResult['curl_error'] ?? null,
    ];

    echo "--- POST response ---\n";
    echo 'HTTP ' . ($postResult['http_status'] ?? 'n/a') . ' in ' . ($postResult['processing_ms'] ?? '?') . " ms\n";
    if (!empty($postResult['operation_outcome']['summary'])) {
        echo 'OperationOutcome: ' . $postResult['operation_outcome']['summary'] . "\n";
    }
    echo json_encode($postResult['response_json'] ?? $postResult['response_body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
}

// --- GET verification ---
sleep(1);
$getResult = $hieClient->getObservationById((string) $row['encount_id']);
$report['get_verification'] = [
    'url' => ($hieConfig['base_url'] ?? '') . '/shr/Observation/' . $row['encount_id'],
    'method' => 'GET',
    'http_status' => $getResult['http_status'] ?? null,
    'processing_ms' => $getResult['processing_ms'] ?? null,
    'response_json' => $getResult['response_json'] ?? null,
    'operation_outcome' => $getResult['operation_outcome'] ?? null,
];

$stored = is_array($getResult['response_json'] ?? null) ? $getResult['response_json'] : null;
$uploadSuccess = $alreadyOnHie
    || (
        in_array((int) ($postResult['http_status'] ?? 0), [200, 201], true)
        && ($stored === null || isObservation($stored, (string) $row['encount_id']))
    );

if ($stored === null && in_array((int) ($postResult['http_status'] ?? 0), [200, 201], true)) {
    // Retry GET once
    sleep(2);
    $getResult = $hieClient->getObservationById((string) $row['encount_id']);
    $stored = is_array($getResult['response_json'] ?? null) ? $getResult['response_json'] : null;
    $report['get_verification']['retry'] = summarizeHttp($getResult);
}

if ($stored !== null) {
    $report['comparison'] = comparePayloads($built['payload'], $stored, (string) $row['visit_encount_id'], (string) $row['patient_upid']);
    echo "--- GET verification ---\n";
    echo 'HTTP ' . ($getResult['http_status'] ?? 'n/a') . "\n";
    echo "Encounter reference matches visit: " . ($report['comparison']['encounter_reference_ok'] ? 'yes' : 'no') . "\n";
    echo "Patient reference matches: " . ($report['comparison']['patient_reference_ok'] ? 'yes' : 'no') . "\n";
    echo "ValueString preserved: " . ($report['comparison']['value_string_ok'] ? 'yes' : 'no') . "\n";
    if ($report['comparison']['differences'] !== []) {
        echo "Field differences (submitted vs stored):\n";
        foreach ($report['comparison']['differences'] as $diff) {
            echo "  - {$diff}\n";
        }
    }
}

$uploadSuccess = $uploadSuccess && $stored !== null && isObservation($stored, (string) $row['encount_id']);

if ($uploadSuccess && $markOnSuccess) {
    $stmt = $db->prepare(
        'UPDATE encounter_patients SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE encount_id = ? AND type = ?'
    );
    $stmt->execute([$row['encount_id'], 'referral']);
    $report['db_marked_uploaded'] = true;
    echo "\nDB marked uploaded (encounter_patients.referral).\n";
} else {
    $report['db_marked_uploaded'] = false;
}

$report['conclusion'] = [
    'upload_success' => $uploadSuccess,
    'retrieval_success' => $stored !== null,
    'linked_to_visit_encounter' => $report['comparison']['encounter_reference_ok'] ?? false,
    'ready_for_pipeline' => $uploadSuccess
        && ($report['comparison']['encounter_reference_ok'] ?? false)
        && ($report['comparison']['patient_reference_ok'] ?? false),
    'reason' => $uploadSuccess
        ? 'Referral Clinical Summary accepted and retrievable from HIE.'
        : rootCause($postResult ?? [], $getResult ?? [], $validation),
];

saveReport($report, $startedAt);

echo "\n=== CONCLUSION ===\n";
echo json_encode($report['conclusion'], JSON_PRETTY_PRINT) . "\n";
echo 'Full report: ' . ($report['_report_file'] ?? 'n/a') . "\n";

exit($uploadSuccess ? 0 : 1);

// ---------------------------------------------------------------------------

function saveReport(array &$report, float $startedAt): void
{
    $report['total_ms'] = round((microtime(true) - $startedAt) * 1000, 2);
    $dir = APP_ROOT . '/rhie-local/logs/tests';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $file = $dir . '/referral_summary_manual_' . date('Ymd_His') . '.json';
    file_put_contents($file, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $report['_report_file'] = $file;
}

function summarizeHttp(array $http): array
{
    return [
        'http_status' => $http['http_status'] ?? null,
        'processing_ms' => $http['processing_ms'] ?? null,
        'endpoint' => $http['endpoint'] ?? null,
        'operation_outcome' => $http['operation_outcome'] ?? null,
        'response_json' => $http['response_json'] ?? null,
    ];
}

function patientExists($response): bool
{
    if (!is_array($response)) {
        return false;
    }
    if (($response['resourceType'] ?? '') === 'Bundle') {
        foreach ($response['entry'] ?? [] as $entry) {
            if (($entry['resource']['resourceType'] ?? '') === 'Patient') {
                return true;
            }
        }
        return false;
    }
    return ($response['resourceType'] ?? '') === 'Patient';
}

function isEncounter($response, string $expectedId): bool
{
    return is_array($response)
        && ($response['resourceType'] ?? '') === 'Encounter'
        && ($response['id'] ?? '') === $expectedId;
}

function isObservation($response, string $expectedId): bool
{
    return is_array($response)
        && ($response['resourceType'] ?? '') === 'Observation'
        && ($response['id'] ?? '') === $expectedId;
}

function comparePayloads(array $submitted, array $stored, string $visitId, string $upid): array
{
    $diffs = [];

    $submittedEncounter = $submitted['encounter']['reference'] ?? '';
    $storedEncounter = $stored['encounter']['reference'] ?? '';
    $encounterOk = $storedEncounter === 'Encounter/' . $visitId;
    if ($submittedEncounter !== $storedEncounter) {
        $diffs[] = "encounter.reference: submitted={$submittedEncounter} stored={$storedEncounter}";
    }

    $submittedPatient = $submitted['subject']['reference'] ?? '';
    $storedPatient = $stored['subject']['reference'] ?? '';
    $patientOk = str_contains($storedPatient, $upid);
    if ($submittedPatient !== $storedPatient) {
        $diffs[] = "subject.reference: submitted={$submittedPatient} stored={$storedPatient}";
    }

    $submittedVs = trim((string) ($submitted['valueString'] ?? ''));
    $storedVs = trim((string) ($stored['valueString'] ?? ''));
    $valueOk = $submittedVs === $storedVs;
    if (!$valueOk) {
        $diffs[] = 'valueString: content differs (length submitted=' . strlen($submittedVs) . ' stored=' . strlen($storedVs) . ')';
    }

    foreach (['status', 'resourceType'] as $field) {
        if (($submitted[$field] ?? null) !== ($stored[$field] ?? null)) {
            $diffs[] = "{$field}: submitted=" . json_encode($submitted[$field] ?? null) . ' stored=' . json_encode($stored[$field] ?? null);
        }
    }

    $submittedCode = $submitted['code']['coding'][0]['code'] ?? null;
    $storedCode = $stored['code']['coding'][0]['code'] ?? null;
    if ($submittedCode !== $storedCode) {
        $diffs[] = "code.coding[0].code: submitted={$submittedCode} stored={$storedCode}";
    }

    if (!isset($stored['valueString'])) {
        $diffs[] = 'valueString: removed or absent in stored resource';
    }

    $storedOnly = array_diff(array_keys($stored), array_keys($submitted));
    if ($storedOnly !== []) {
        $diffs[] = 'fields added by HIE: ' . implode(', ', $storedOnly);
    }

    return [
        'encounter_reference_ok' => $encounterOk,
        'patient_reference_ok' => $patientOk,
        'value_string_ok' => $valueOk,
        'differences' => $diffs,
        'submitted' => $submitted,
        'stored' => $stored,
    ];
}

function rootCause(array $post, array $get, array $validation): string
{
    if (!empty($post['curl_error'])) {
        return 'Transport/authentication error: ' . $post['curl_error'];
    }
    $status = (int) ($post['http_status'] ?? 0);
    if ($status === 401 || $status === 403) {
        return 'Authentication/authorization failure (HTTP ' . $status . ')';
    }
    if ($status === 422 || $status === 400) {
        return 'FHIR/Swagger validation rejection (HTTP ' . $status . '): '
            . ($post['operation_outcome']['summary'] ?? 'see OperationOutcome');
    }
    if ($status === 409) {
        return 'Conflict — resource may already exist (HTTP 409)';
    }
    if ($status === 0) {
        return 'No HTTP response received';
    }
    if (!($validation['valid'] ?? false)) {
        return 'Local validation failed: ' . implode('; ', $validation['errors'] ?? []);
    }
    $getStatus = (int) ($get['http_status'] ?? 0);
    if ($getStatus === 404) {
        return 'POST may have succeeded but GET verification returned 404';
    }

    return 'Upload or retrieval failed — see post/get sections in report (HTTP ' . $status . ')';
}
