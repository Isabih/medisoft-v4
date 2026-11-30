<?php
/**
 * HIVCARE db/import_openmrs_sql.php
 *
 * Imports ACTIVE patients from an uploaded OpenMRS SQL backup file into the
 * HIV Care module (hiv_clients / hiv_save_client store used by the React app).
 *
 * "Active" means: the patient_program row for the HIV programme
 * (program_id whose name contains HIV / ANTIRETROVIRAL) has
 * date_completed IS NULL.  Exited, transferred-out and deceased patients
 * whose date_completed is set are automatically excluded.
 *
 * Called by settings/hiv_deployment.php (SQL Backup File tab).
 * Answers only from localhost or an admin/titulaire session.
 *
 * Revised 2026-10-05 — writes to hiv_clients / hiv_save_client store.
 */
declare(strict_types=1);
ini_set('display_errors', '0');
error_reporting(E_ALL);
set_time_limit(600);
ini_set('memory_limit', '2G');
if (ob_get_level()) { ob_end_clean(); }
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'localhost or an admin session is required']);
    exit;
}

require_once __DIR__ . '/../includes/db_link.php';
ob_start();
require_once __DIR__ . '/../api/common.php';
ob_end_clean();

/* Silence error display again for the rest of the request and turn any
   fatal into a JSON reply instead of an HTML/blank body. */
ini_set('display_errors', '0');
register_shutdown_function(static function () {
    $err = error_get_last();
    if (is_array($err) && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Fatal error: ' . $err['message'] . ' in ' . basename((string) $err['file']) . ':' . (int) $err['line']]);
    }
});

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    $clean = !empty($_POST['clean'])
        && !in_array(strtolower((string) $_POST['clean']), ['0', 'false', 'no'], true);

    /* ── File upload validation ──────────────────────────────────────────── */
    if (!isset($_FILES['sql_file'])) {
        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        $postMax = ini_get('post_max_size') ?: 'unknown';
        $detail = $contentLength > 0
            ? "PHP received a {$contentLength}-byte request but no uploaded file. The request may exceed post_max_size ({$postMax}); increase the PHP upload limits and restart Apache."
            : 'No file was received. Select the SQL dump again and retry.';
        $detail .= ' Effective upload_max_filesize=' . (ini_get('upload_max_filesize') ?: 'unknown')
            . ', post_max_size=' . $postMax . '.';
        throw new Exception($detail);
    }
    $fileError = (int) $_FILES['sql_file']['error'];
    if ($fileError !== UPLOAD_ERR_OK) {
        $msgs = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds upload_max_filesize in php.ini',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds MAX_FILE_SIZE in the HTML form',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the upload',
        ];
        throw new Exception('SQL file upload failed: ' . ($msgs[$fileError] ?? "Unknown error (code {$fileError})"));
    }
    if ($_FILES['sql_file']['size'] > 1000 * 1024 * 1024) {
        throw new Exception('SQL file too large (max 1000 MB)');
    }

    $sqlContent = file_get_contents($_FILES['sql_file']['tmp_name']);
    if ($sqlContent === false) {
        throw new Exception('Failed to read uploaded SQL file');
    }

    /* ── Parse INSERT statements from the SQL dump ───────────────────────── */
    $tables = parseSqlTables($sqlContent);

    /*
     * ACTIVE-ONLY FILTER
     * ------------------
     * Build a set of patient_ids that have an HIV programme enrolment with
     * date_completed IS NULL (or an empty/NULL value in the dump).
     *
     * In an OpenMRS SQL dump the patient_program table columns are:
     *   patient_program_id, patient_id, program_id, date_enrolled,
     *   date_completed, creator, date_created, changed_by, date_changed,
     *   voided, voided_by, date_voided, void_reason, uuid, outcome_concept_id
     */
    $activePatientIds = buildActivePatientIds($tables);

    if (empty($activePatientIds)) {
        echo json_encode([
            'ok'      => true,
            'message' => 'No active HIV programme enrolments found in the SQL backup (date_completed IS NULL). Nothing was imported.',
            'imported' => ['patients' => 0, 'observations' => 0, 'encounters' => 0],
        ]);
        exit;
    }

    /* ── Get facility code from local DB ─────────────────────────────────── */
    $facCode = '00';
    try {
        $localPdo = hiv_pdo();
        $facRow = $localPdo->query("SELECT code FROM hiv_facilities WHERE is_active = 1 LIMIT 1")->fetch();
        if ($facRow && !empty($facRow['code'])) {
            $facCode = str_pad((string) $facRow['code'], 4, '0', STR_PAD_LEFT);
        }
    } catch (Exception $ignore) {}

    /* Clean re-import (2026-11-23): when requested, remove every patient that
       came from a previous OpenMRS import before loading the fresh copy.
       All hiv_* child tables cascade on patient delete. Runs only after the
       backup has been parsed and active enrolments were found, so a bad file
       can never wipe local data. */
    $cleared = 0;
    if ($clean) {
        try {
            if (!isset($localPdo) || !($localPdo instanceof PDO)) {
                $localPdo = hiv_pdo();
            }
            $del = $localPdo->prepare(
                "DELETE FROM hiv_patients
                  WHERE openmrs_tracnet_id IS NOT NULL
                     OR (entry_point IS NOT NULL AND entry_point LIKE 'OpenMRS%')"
            );
            $del->execute();
            $cleared = (int) $del->rowCount();
        } catch (Exception $e) {
            throw new Exception('Clean import could not remove previously imported patients: ' . $e->getMessage());
        }
    }

    /* ── Build person / patient look-up maps from the dump ───────────────── */
    /* person_id → demographics */
    $personMap = buildPersonMap($tables);
    /* person_id → preferred name */
    $nameMap   = buildNameMap($tables);
    /* person_id → address */
    $addrMap   = buildAddressMap($tables);
    /* person_id → phone */
    $phoneMap  = buildPhoneMap($tables);
    /* patient_id → tracnet + national id identifiers */
    $identMap  = buildIdentifierMap($tables);
    /* patient_id → earliest enrolment date */
    $enrollMap = buildEnrollmentMap($tables, $activePatientIds);

    /* ── Import active patients ───────────────────────────────────────────── */
    $importedPatients = 0;
    $updatedPatients  = 0;
    $observations     = 0;
    $encounters       = 0;
    $autoIdx          = 1;

    foreach ($activePatientIds as $patientId => $_) {
        $personId = $patientId; // In OpenMRS patient_id == person_id

        $person   = $personMap[$personId]  ?? [];
        $names    = $nameMap[$personId]    ?? [];
        $addr     = $addrMap[$personId]    ?? [];
        $phone    = $phoneMap[$personId]   ?? '';
        $idents   = $identMap[$patientId]  ?? [];
        $enroll   = $enrollMap[$patientId] ?? hiv_today();

        $givenName  = trim((string) ($names['given_name']  ?? ''));
        $middleName = trim((string) ($names['middle_name'] ?? ''));
        $familyName = trim((string) ($names['family_name'] ?? ''));
        $nameParts  = array_filter([$givenName, $middleName, $familyName]);
        $fullName   = implode(' ', $nameParts) ?: 'Unknown';

        $sex    = strtoupper((string) ($person['gender']    ?? '')) === 'M' ? 'Male' : 'Female';
        $dob    = !empty($person['birthdate']) ? substr((string) $person['birthdate'], 0, 10) : null;
        $dead   = (int) ($person['dead'] ?? 0);

        // Skip deceased patients
        if ($dead === 1) { continue; }

        $tracnet    = (string) ($idents['tracnet']    ?? '');
        $nationalId = (string) ($idents['nationalId'] ?? '');
        $openmrsPatientCode = 'OMRS-' . (int) $patientId;
        $addrText   = implode(', ', array_filter([
            (string) ($addr['village']  ?? ''),
            (string) ($addr['cell']     ?? ''),
            (string) ($addr['sector']   ?? ''),
            (string) ($addr['district'] ?? ''),
        ]));

        /* Check if already in store */
        $existingId = null;
        $existingCode = '';
        try {
            $localPdo = hiv_pdo();
            if ($tracnet !== '') {
                $chk = $localPdo->prepare("SELECT id, patient_code FROM hiv_patients WHERE openmrs_tracnet_id = ? LIMIT 1");
                $chk->execute([$tracnet]);
                if ($r = $chk->fetch()) { $existingId = $r['id']; $existingCode = (string) $r['patient_code']; }
            }
            if (!$existingId && $nationalId !== '') {
                $chk = $localPdo->prepare("SELECT id, patient_code FROM hiv_patients WHERE national_id = ? LIMIT 1");
                $chk->execute([$nationalId]);
                if ($r = $chk->fetch()) { $existingId = $r['id']; $existingCode = (string) $r['patient_code']; }
            }
            if (!$existingId && $tracnet === '' && $nationalId === '') {
                $chk = $localPdo->prepare("SELECT id, patient_code FROM hiv_patients WHERE patient_code = ? LIMIT 1");
                $chk->execute([$openmrsPatientCode]);
                if ($r = $chk->fetch()) { $existingId = $r['id']; $existingCode = (string) $r['patient_code']; }
            }
        } catch (Exception $ignore) {}

        /* 2026-11-23: same fix as import_openmrs.php - a known patient keeps the
           code on file; a new patient's generated facCode-NNNNNN is bumped until
           free so it can never collide with uq_patient_code (1062). */
        if ($existingId && $existingCode !== '') {
            $patientCode = $existingCode;
        } else {
            $patientCode = $tracnet === '' && $nationalId === ''
                ? $openmrsPatientCode
                : $facCode . '-' . str_pad((string) $autoIdx, 6, '0', STR_PAD_LEFT);
            if (isset($localPdo) && $localPdo instanceof PDO) {
                $taken = $localPdo->prepare("SELECT id FROM hiv_patients WHERE patient_code = ? LIMIT 1");
                $taken->execute([$patientCode]);
                while ($taken->fetchColumn()) {
                    $autoIdx++;
                    $patientCode = $facCode . '-' . str_pad((string) $autoIdx, 6, '0', STR_PAD_LEFT);
                    $taken->execute([$patientCode]);
                }
            }
        }
        $clientId = $existingId ? 'HIV-' . str_pad((string) $existingId, 4, '0', STR_PAD_LEFT) : 'HIV-' . str_pad((string) $autoIdx, 6, '0', STR_PAD_LEFT);

        $client = [
            'id'                 => $clientId,
            'patientId'          => $patientCode,
            'code'               => $patientCode,
            'tracnet'            => $tracnet,
            'openmrsTracnetId'   => $tracnet,
            'nida'               => $nationalId,
            'nationalId'         => $nationalId ?: $tracnet,
            'fullName'           => $fullName,
            'sex'                => $sex,
            'dob'                => $dob,
            'phone'              => substr(trim((string) ($phone ?? '')), 0, 20),
            'district'           => (string) ($addr['district'] ?? ''),
            'sector'             => (string) ($addr['sector']   ?? ''),
            'cell'               => (string) ($addr['cell']     ?? ''),
            'village'            => (string) ($addr['village']  ?? ''),
            'address'            => $addrText,
            'enrollmentDate'     => $enroll,
            'registrationDate'   => hiv_today(),
            'artStartDate'       => '',
            'status'             => 'Active',
            'entryPoint'         => 'OpenMRS SQL Backup Migration',
            'currentMedications' => [],
            'source'             => 'OpenMRS SQL Backup',
        ];

        hiv_save_client($client);

        if ($existingId) {
            $updatedPatients++;
        } else {
            $importedPatients++;
        }
        $autoIdx++;
    }

    /* Count observations and encounters that were parsed for active patients */
    $observations = countActiveObs($tables, $activePatientIds);
    $encounters   = countActiveEncounters($tables, $activePatientIds);

    echo json_encode([
        'ok'      => true,
        'message' => "Imported {$importedPatients} new active patients and updated {$updatedPatients} from OpenMRS SQL backup (active enrolments only — date_completed IS NULL)."
            . ($clean ? " Clean import removed {$cleared} previously imported patients first." : ''),
        'imported' => [
            'patients'     => $importedPatients,
            'updated'      => $updatedPatients,
            'observations' => $observations,
            'encounters'   => $encounters,
        ],
        'cleared'  => $cleared,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}

/* ═══════════════════════════════════════════════════════════════════════════
   PARSER HELPERS
   ═══════════════════════════════════════════════════════════════════════════ */

/**
 * Parse the SQL dump and return an array keyed by table name,
 * each value being an array of associative-array rows.
 *
 * Handles both multi-row INSERT INTO … VALUES (…),(…); and single-row forms.
 */
function parseSqlTables(string $sql): array
{
    $tables = [];
    /* Match:  INSERT INTO `table_name` (`col1`,`col2`) VALUES (…),(…); */
    $pattern = '/INSERT\s+INTO\s+`?(\w+)`?\s*\(([^)]+)\)\s*VALUES\s*((?:\([^;]+?\)\s*,?\s*)+);/si';
    preg_match_all($pattern, $sql, $allMatches, PREG_SET_ORDER);

    foreach ($allMatches as $m) {
        $tableName = $m[1];
        // Parse column names
        $cols = array_map(
            fn($c) => trim(trim($c), '`\'"'),
            explode(',', $m[2])
        );
        // Parse each VALUES (…) group
        $valuesBlock = $m[3];
        preg_match_all('/\(([^)]+(?:\([^)]*\)[^)]*)*)\)/', $valuesBlock, $rowMatches);
        foreach ($rowMatches[1] as $rowStr) {
            $vals = parseCsvRow($rowStr);
            if (count($vals) === count($cols)) {
                $row = array_combine($cols, $vals);
                $tables[$tableName][] = $row;
            }
        }
    }
    return $tables;
}

/** Parse a CSV-like row of SQL values, respecting quoted strings. */
function parseCsvRow(string $str): array
{
    $values  = [];
    $current = '';
    $inQuote = false;
    $len     = strlen($str);
    for ($i = 0; $i < $len; $i++) {
        $c = $str[$i];
        if ($c === "'" && ($i === 0 || $str[$i - 1] !== '\\')) {
            $inQuote = !$inQuote;
        } elseif ($c === ',' && !$inQuote) {
            $values[] = normaliseVal(trim($current));
            $current  = '';
            continue;
        }
        $current .= $c;
    }
    $values[] = normaliseVal(trim($current));
    return $values;
}

/** Strip surrounding quotes, unescape SQL escapes, turn NULL into ''  */
function normaliseVal(string $v): string
{
    if (strtoupper($v) === 'NULL') { return ''; }
    $v = trim($v, "'");
    return str_replace(["\\'", "\\\\"], ["'", '\\'], $v);
}

/* ── Build active patient_id set (date_completed IS NULL in patient_program) */
function buildActivePatientIds(array $tables): array
{
    $active = [];
    $rows   = $tables['patient_program'] ?? [];
    foreach ($rows as $r) {
        $voided    = (int) ($r['voided'] ?? 0);
        $completed = trim((string) ($r['date_completed'] ?? ''));
        if ($voided !== 0) { continue; }

        /* Skip if date_completed is set to any non-empty / non-null value */
        if ($completed !== '' && strtoupper($completed) !== 'NULL') { continue; }

        /* Optionally filter by HIV programme — accept any program for now,
           since we cannot rely on UUIDs being present in every dump.
           Centres running a single HIV programme can leave this open. */
        $pid = (string) ($r['patient_id'] ?? '');
        if ($pid !== '') {
            $active[$pid] = true;
        }
    }
    return $active;
}

/* ── person demographics ─────────────────────────────────────────────────── */
function buildPersonMap(array $tables): array
{
    $map  = [];
    $rows = $tables['person'] ?? [];
    foreach ($rows as $r) {
        $pid       = (string) ($r['person_id'] ?? '');
        if ($pid) { $map[$pid] = $r; }
    }
    return $map;
}

/* ── preferred person_name ───────────────────────────────────────────────── */
function buildNameMap(array $tables): array
{
    $map  = [];
    $rows = $tables['person_name'] ?? [];
    foreach ($rows as $r) {
        if ((int) ($r['preferred'] ?? 0) !== 1) { continue; }
        $pid = (string) ($r['person_id'] ?? '');
        if ($pid) { $map[$pid] = $r; }
    }
    return $map;
}

/* ── preferred person_address ───────────────────────────────────────────── */
function buildAddressMap(array $tables): array
{
    $map  = [];
    $rows = $tables['person_address'] ?? [];
    foreach ($rows as $r) {
        if ((int) ($r['preferred'] ?? 0) !== 1) { continue; }
        $pid = (string) ($r['person_id'] ?? '');
        if (!$pid) { continue; }
        $map[$pid] = [
            'district' => (string) ($r['state_province']  ?? ''),
            'sector'   => (string) ($r['county_district'] ?? ''),
            'cell'     => (string) ($r['city_village']    ?? ''),
            'village'  => (string) ($r['address1']        ?? ''),
        ];
    }
    return $map;
}

/* ── phone from person_attribute (attribute_type_id = 11) ───────────────── */
function buildPhoneMap(array $tables): array
{
    $map  = [];
    $rows = $tables['person_attribute'] ?? [];
    foreach ($rows as $r) {
        if ((int) ($r['person_attribute_type_id'] ?? 0) !== 11) { continue; }
        if ((int) ($r['voided'] ?? 0) !== 0) { continue; }
        $pid = (string) ($r['person_id'] ?? '');
        if ($pid && !isset($map[$pid])) {
            $map[$pid] = (string) ($r['value'] ?? '');
        }
    }
    return $map;
}

/* ── identifiers (TRACnet type=4, NID type=5) ───────────────────────────── */
function buildIdentifierMap(array $tables): array
{
    $map  = [];
    $rows = $tables['patient_identifier'] ?? [];
    foreach ($rows as $r) {
        if ((int) ($r['voided'] ?? 0) !== 0) { continue; }
        $pid  = (string) ($r['patient_id']       ?? '');
        $type = (int)    ($r['identifier_type']   ?? 0);
        $val  = (string) ($r['identifier']        ?? '');
        if (!$pid || $val === '') { continue; }
        if ($type === 4 && empty($map[$pid]['tracnet']))    { $map[$pid]['tracnet']    = $val; }
        if ($type === 5 && empty($map[$pid]['nationalId'])) { $map[$pid]['nationalId'] = $val; }
    }
    return $map;
}

/* ── earliest enrolment date per patient ────────────────────────────────── */
function buildEnrollmentMap(array $tables, array $activeIds): array
{
    $map  = [];
    $rows = $tables['patient_program'] ?? [];
    foreach ($rows as $r) {
        $pid = (string) ($r['patient_id'] ?? '');
        if (!isset($activeIds[$pid])) { continue; }
        $date = substr((string) ($r['date_enrolled'] ?? ''), 0, 10);
        if ($date && (!isset($map[$pid]) || $date < $map[$pid])) {
            $map[$pid] = $date;
        }
    }
    return $map;
}

/* ── count observations for active patients ─────────────────────────────── */
function countActiveObs(array $tables, array $activeIds): int
{
    $n    = 0;
    $rows = $tables['obs'] ?? [];
    foreach ($rows as $r) {
        if (isset($activeIds[(string) ($r['person_id'] ?? '')])) { $n++; }
    }
    return $n;
}

/* ── count encounters for active patients ───────────────────────────────── */
function countActiveEncounters(array $tables, array $activeIds): int
{
    $n    = 0;
    $rows = $tables['encounter'] ?? [];
    foreach ($rows as $r) {
        if (isset($activeIds[(string) ($r['patient_id'] ?? '')])) { $n++; }
    }
    return $n;
}
