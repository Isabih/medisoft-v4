<?php
/**
 * HIVCARE db/import_openmrs.php
 *
 * Imports ACTIVE patients from a remote OpenMRS MySQL database into the
 * HIV Care module (JSON / hiv_clients store used by the React front-end).
 *
 * "Active" means: enrolled in the HIV programme (program_id = UUID match) with
 * date_completed IS NULL in patient_program.  Transferred-out, deceased, and
 * exited patients are automatically excluded.
 *
 * Called by settings/hiv_deployment.php (MySQL Connection tab).
 * Answers only from localhost or an admin/titulaire session.
 *
 * Revised 2026-10-05 — now writes to hiv_clients / hiv_save_client() store
 * so imported patients appear immediately in the HIV Care React module.
 */
declare(strict_types=1);
ini_set('display_errors', '0');
error_reporting(E_ALL);
set_time_limit(600);
ini_set('memory_limit', '512M');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'localhost or an admin session is required']);
    exit;
}

/* Bootstrap the Medisoft/HIV database connection and helper functions.
   Buffered: api/common.php re-enables display_errors at include time, so any
   warning raised during bootstrap must not reach the response body. */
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
    $input = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($input)) {
        throw new Exception('Invalid JSON input');
    }

    $host   = trim((string) ($input['host']   ?? ''));
    $dbname = trim((string) ($input['dbname'] ?? ''));
    $dbuser = trim((string) ($input['dbuser'] ?? ''));
    $dbpass = trim((string) ($input['dbpass'] ?? ''));
    $clean  = !empty($input['clean']);

    if (!$host || !$dbname || !$dbuser || !$dbpass) {
        throw new Exception('Missing required MySQL connection parameters (host, dbname, dbuser, dbpass)');
    }

    /* ── Connect to the remote OpenMRS database ─────────────────────────── */
    $omrsDsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
    $omrsPdo = new PDO($omrsDsn, $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    /* ── HIV programme UUID used by OpenMRS Rwanda ───────────────────────── */
    $hivProgramUuid = '5ea0ebfb-cec3-4cce-9479-58cf2ac5b7fa';

    /* Diagnose mode: POST {..., "diagnose": true} reports WHY active-enrolled
       patients are excluded from the import (dead, no preferred name) instead
       of importing.  Run this when the imported count is lower than the
       OpenMRS programme list. */
    if (!empty($input['diagnose'])) {
        $diag = $omrsPdo->prepare("
            SELECT
                COUNT(DISTINCT p.patient_id)                                          AS active_enrolled,
                COUNT(DISTINCT IF(pr.dead = 0, p.patient_id, NULL))                   AS alive,
                COUNT(DISTINCT IF(pr.dead <> 0, p.patient_id, NULL))                  AS dead_excluded,
                COUNT(DISTINCT IF(pn.person_name_id IS NULL, p.patient_id, NULL))     AS no_preferred_name
            FROM patient_program pp
            JOIN program prog   ON pp.program_id  = prog.program_id
            JOIN patient p      ON pp.patient_id  = p.patient_id
            JOIN person pr      ON p.patient_id   = pr.person_id
            LEFT JOIN person_name pn
                   ON pr.person_id   = pn.person_id
                  AND pn.preferred   = 1
                  AND pn.voided      = 0
            WHERE prog.uuid = :hiv_uuid
              AND pp.voided = 0
              AND pp.date_completed IS NULL
              AND p.voided  = 0
              AND pr.voided = 0
        ");
        $diag->execute([':hiv_uuid' => $hivProgramUuid]);
        $row = $diag->fetch() ?: [];

        $list = $omrsPdo->prepare("
            SELECT DISTINCT p.patient_id, pr.dead,
                   IF(pn.person_name_id IS NULL, 'no preferred name', 'ok') AS name_state
            FROM patient_program pp
            JOIN program prog   ON pp.program_id  = prog.program_id
            JOIN patient p      ON pp.patient_id  = p.patient_id
            JOIN person pr      ON p.patient_id   = pr.person_id
            LEFT JOIN person_name pn
                   ON pr.person_id   = pn.person_id
                  AND pn.preferred   = 1
                  AND pn.voided      = 0
            WHERE prog.uuid = :hiv_uuid
              AND pp.voided = 0
              AND pp.date_completed IS NULL
              AND p.voided  = 0
              AND pr.voided = 0
              AND (pr.dead <> 0 OR pn.person_name_id IS NULL)
            LIMIT 200
        ");
        $list->execute([':hiv_uuid' => $hivProgramUuid]);
        $excluded = $list->fetchAll();

        /* OpenMRS rows can carry invalid UTF-8 byte sequences — without the
           substitute flag json_encode() returns false and the response body is
           empty, which the page reports as an unparseable reply. */
        echo json_encode(
            ['ok' => true, 'diagnosis' => $row, 'excluded_patients' => $excluded],
            JSON_INVALID_UTF8_SUBSTITUTE
        );
        exit;
    }

    /*
     * ACTIVE-ONLY FILTER
     * ------------------
     * We only import patients whose most recent HIV programme enrolment has
     * date_completed IS NULL.  Patients transferred out, deceased or exited
     * will have a non-NULL date_completed and are intentionally excluded.
     */
    $sql = "
        SELECT
            pr.person_id,
            pr.uuid          AS person_uuid,
            pr.gender,
            pr.birthdate,
            pr.dead,
            pr.death_date,
            /* Preferred name when present; otherwise fall back to any recorded
               name so a missing preferred flag cannot silently drop a patient */
            COALESCE(pn.given_name,  fn2.given_name)  AS given_name,
            COALESCE(pn.middle_name, fn2.middle_name) AS middle_name,
            COALESCE(pn.family_name, fn2.family_name) AS family_name,

            /* Primary identifier (TRACnet) */
            (SELECT pi2.identifier
               FROM patient_identifier pi2
              WHERE pi2.patient_id = p.patient_id
                AND pi2.identifier_type = 4
                AND pi2.voided = 0
              LIMIT 1) AS tracnet_id,

            /* National ID */
            (SELECT pi3.identifier
               FROM patient_identifier pi3
              WHERE pi3.patient_id = p.patient_id
                AND pi3.identifier_type = 5
                AND pi3.voided = 0
              LIMIT 1) AS national_id,

            /* Address */
            (SELECT pa.state_province  FROM person_address pa WHERE pa.person_id = pr.person_id AND pa.voided = 0 LIMIT 1) AS district,
            (SELECT pa.county_district FROM person_address pa WHERE pa.person_id = pr.person_id AND pa.voided = 0 LIMIT 1) AS sector,
            (SELECT pa.city_village    FROM person_address pa WHERE pa.person_id = pr.person_id AND pa.voided = 0 LIMIT 1) AS cell,
            (SELECT pa.address1        FROM person_address pa WHERE pa.person_id = pr.person_id AND pa.voided = 0 LIMIT 1) AS village,

            /* Phone */
            (SELECT attr.value FROM person_attribute attr
              WHERE attr.person_id = pr.person_id
                AND attr.person_attribute_type_id = 11
                AND attr.voided = 0
              LIMIT 1) AS phone,

            /* Contact person (relative/guardian) — RwandaEMR attribute types
               15 = Contact Person's Name, 14 = Contact Person's Phone Number */
            (SELECT attr2.value FROM person_attribute attr2
              WHERE attr2.person_id = pr.person_id
                AND attr2.person_attribute_type_id = 15
                AND attr2.voided = 0
              ORDER BY attr2.person_attribute_id DESC
              LIMIT 1) AS contact_name,
            (SELECT attr3.value FROM person_attribute attr3
              WHERE attr3.person_id = pr.person_id
                AND attr3.person_attribute_type_id = 14
                AND attr3.voided = 0
              ORDER BY attr3.person_attribute_id DESC
              LIMIT 1) AS contact_phone,

            /* HIV programme enrolment — active rows only (date_completed IS NULL) */
            pp.date_enrolled AS enroll_date,
            pp.uuid          AS enrollment_uuid

        FROM patient_program pp
        JOIN program prog    ON pp.program_id  = prog.program_id
        JOIN patient p       ON pp.patient_id  = p.patient_id
        JOIN person pr       ON p.patient_id   = pr.person_id
        LEFT JOIN person_name pn
               ON pr.person_id   = pn.person_id
              AND pn.preferred   = 1
              AND pn.voided      = 0
        LEFT JOIN person_name fn2
               ON pn.person_name_id IS NULL
              AND fn2.person_id    = pr.person_id
              AND fn2.voided       = 0
              AND fn2.person_name_id = (
                  SELECT MIN(fn3.person_name_id) FROM person_name fn3
                   WHERE fn3.person_id = pr.person_id AND fn3.voided = 0)
        WHERE prog.uuid   = :hiv_uuid
          AND pp.voided   = 0
          AND pp.date_completed IS NULL          -- ACTIVE CLIENTS ONLY
          AND p.voided    = 0
          AND pr.voided   = 0
          AND pr.dead     = 0
        ORDER BY pp.date_enrolled ASC
    ";

    $stmt = $omrsPdo->prepare($sql);
    $stmt->execute([':hiv_uuid' => $hivProgramUuid]);
    $patients = $stmt->fetchAll();

    /* A patient can hold more than one open patient_program row (duplicate
       enrolment data entry).  Rows arrive ordered by date_enrolled ASC, so the
       first occurrence keeps the earliest enrolment; later duplicates would
       only inflate total_fetched and re-process the same person. */
    $seenPatients = [];
    $dupEnrollments = 0;
    $patients = array_values(array_filter($patients, function ($r) use (&$seenPatients, &$dupEnrollments) {
        $key = (string) ($r['person_id'] ?? '');
        if ($key !== '' && isset($seenPatients[$key])) { $dupEnrollments++; return false; }
        $seenPatients[$key] = true;
        return true;
    }));

    if (empty($patients)) {
        echo json_encode([
            'ok'            => true,
            'message'       => 'No active HIV patients found in the remote OpenMRS database.',
            'imported'      => 0,
            'updated'       => 0,
            'total_fetched' => 0,
        ]);
        exit;
    }

    /* ── Get facility code from local Medisoft DB ────────────────────────── */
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
       All hiv_* child tables cascade on patient delete. This runs AFTER the
       remote fetch above, so a failed/empty fetch can never wipe local data. */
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

    /* ── Import loop ─────────────────────────────────────────────────────── */
    $imported = 0;
    $updated  = 0;
    $autoIdx  = 1;

    foreach ($patients as $row) {
        $nameParts = array_filter([
            trim((string) ($row['given_name']  ?? '')),
            trim((string) ($row['middle_name'] ?? '')),
            trim((string) ($row['family_name'] ?? '')),
        ]);
        $fullName    = implode(' ', $nameParts) ?: 'Unknown';
        $tracnet     = trim((string) ($row['tracnet_id']  ?? ''));
        $nationalId  = trim((string) ($row['national_id'] ?? ''));
        $openmrsPatientCode = 'OMRS-' . strtoupper((string) ($row['person_uuid'] ?? ''));
        $enrollDate  = !empty($row['enroll_date']) ? substr((string) $row['enroll_date'], 0, 10) : hiv_today();
        $sex         = strtoupper((string) ($row['gender'] ?? '')) === 'M' ? 'Male' : 'Female';
        $dob         = !empty($row['birthdate']) ? substr((string) $row['birthdate'], 0, 10) : null;
        $addrParts   = array_filter([
            (string) ($row['village']  ?? ''),
            (string) ($row['cell']     ?? ''),
            (string) ($row['sector']   ?? ''),
            (string) ($row['district'] ?? ''),
        ]);
        $address     = implode(', ', $addrParts);

        /* Detect if patient already exists in the store */
        $existingId = null;
        $existingCode = '';
        try {
            $localPdo = hiv_pdo();
            if ($tracnet !== '') {
                $chk = $localPdo->prepare(
                    "SELECT id, patient_code FROM hiv_patients WHERE openmrs_tracnet_id = ? LIMIT 1"
                );
                $chk->execute([$tracnet]);
                if ($r = $chk->fetch()) { $existingId = $r['id']; $existingCode = (string) $r['patient_code']; }
            }
            if (!$existingId && $nationalId !== '') {
                $chk = $localPdo->prepare("SELECT id, patient_code FROM hiv_patients WHERE national_id = ? LIMIT 1");
                $chk->execute([$nationalId]);
                if ($r = $chk->fetch()) { $existingId = $r['id']; $existingCode = (string) $r['patient_code']; }
            }
            if (!$existingId && $tracnet === '' && $nationalId === '' && $openmrsPatientCode !== 'OMRS-') {
                $chk = $localPdo->prepare("SELECT id, patient_code FROM hiv_patients WHERE patient_code = ? LIMIT 1");
                $chk->execute([$openmrsPatientCode]);
                if ($r = $chk->fetch()) { $existingId = $r['id']; $existingCode = (string) $r['patient_code']; }
            }
        } catch (Exception $ignore) {}

        /* 2026-11-23: a KNOWN patient keeps the patient_code already on file, and
           a NEW patient's generated facCode-NNNNNN must be actually free.
           Before, the code was always rebuilt from the row's position ($autoIdx),
           so re-imports rewrote an existing patient's code to a value already
           owned by a different row -> SQLSTATE[23000] 1062 on uq_patient_code. */
        if ($existingId && $existingCode !== '') {
            $patientCode = $existingCode;
        } else {
            $patientCode = $tracnet === '' && $nationalId === '' && $openmrsPatientCode !== 'OMRS-'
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
            'phone'              => substr(trim((string) ($row['phone'] ?? '')), 0, 20),
            'relativeName'       => trim((string) ($row['contact_name'] ?? '')),
            'relativePhone'      => substr(trim((string) ($row['contact_phone'] ?? '')), 0, 30),
            'district'           => trim((string) ($row['district'] ?? '')),
            'sector'             => trim((string) ($row['sector']  ?? '')),
            'cell'               => trim((string) ($row['cell']    ?? '')),
            'village'            => trim((string) ($row['village'] ?? '')),
            'address'            => $address,
            'enrollmentDate'     => $enrollDate,
            'registrationDate'   => hiv_today(),
            'artStartDate'       => '',
            'status'             => 'Active',
            'entryPoint'         => 'OpenMRS Full Migration',
            'currentMedications' => [],
            'source'             => 'OpenMRS',
        ];

        /* Persist to the HIV Care store */
        $savedId = hiv_save_client($client);

        if ($existingId) {
            $updated++;
        } else {
            $imported++;
        }
        $autoIdx++;
    }

    /* Exclusion breakdown: active enrolments that the fetch intentionally left
       out (deceased persons), so a lower count than the OpenMRS list is
       explainable instead of looking like lost patients. */
    $exclStmt = $omrsPdo->prepare("
        SELECT
            COUNT(DISTINCT p.patient_id)                                      AS active_enrolled,
            COUNT(DISTINCT IF(pr.dead <> 0, p.patient_id, NULL))              AS dead_excluded
        FROM patient_program pp
        JOIN program prog   ON pp.program_id  = prog.program_id
        JOIN patient p      ON pp.patient_id  = p.patient_id
        JOIN person pr      ON p.patient_id   = pr.person_id
        WHERE prog.uuid = :hiv_uuid
          AND pp.voided = 0
          AND pp.date_completed IS NULL
          AND p.voided  = 0
          AND pr.voided = 0
    ");
    $exclStmt->execute([':hiv_uuid' => $hivProgramUuid]);
    $excl = $exclStmt->fetch() ?: [];

    echo json_encode([
        'ok'            => true,
        'message'       => "Imported {$imported} new active patients and updated {$updated} existing records from OpenMRS (active enrolments only — date_completed IS NULL)."
            . ($clean ? " Clean import removed {$cleared} previously imported patients first." : ''),
        'imported'      => $imported,
        'updated'       => $updated,
        'cleared'       => $cleared,
        'total_fetched' => count($patients),
        'exclusions'    => [
            'active_enrolled'   => (int) ($excl['active_enrolled'] ?? 0),
            'dead_excluded'     => (int) ($excl['dead_excluded'] ?? 0),
            'duplicate_enrolments' => $dupEnrollments,
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}
