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
    exit('import: localhost or an admin session is required');
}

/* Bootstrap the Medisoft/HIV database connection and helper functions */
require_once __DIR__ . '/../includes/db_link.php';
require_once __DIR__ . '/../api/common.php';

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
            pn.given_name,
            pn.middle_name,
            pn.family_name,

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

            /* HIV programme enrolment — active rows only (date_completed IS NULL) */
            pp.date_enrolled AS enroll_date,
            pp.uuid          AS enrollment_uuid

        FROM patient_program pp
        JOIN program prog    ON pp.program_id  = prog.program_id
        JOIN patient p       ON pp.patient_id  = p.patient_id
        JOIN person pr       ON p.patient_id   = pr.person_id
        JOIN person_name pn  ON pr.person_id   = pn.person_id AND pn.preferred = 1 AND pn.voided = 0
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
        try {
            $localPdo = hiv_pdo();
            if ($tracnet !== '') {
                $chk = $localPdo->prepare(
                    "SELECT id FROM hiv_patients WHERE openmrs_tracnet_id = ? LIMIT 1"
                );
                $chk->execute([$tracnet]);
                $existingId = $chk->fetchColumn() ?: null;
            }
            if (!$existingId && $nationalId !== '') {
                $chk = $localPdo->prepare("SELECT id FROM hiv_patients WHERE national_id = ? LIMIT 1");
                $chk->execute([$nationalId]);
                $existingId = $chk->fetchColumn() ?: null;
            }
            if (!$existingId && $tracnet === '' && $nationalId === '' && $openmrsPatientCode !== 'OMRS-') {
                $chk = $localPdo->prepare("SELECT id FROM hiv_patients WHERE patient_code = ? LIMIT 1");
                $chk->execute([$openmrsPatientCode]);
                $existingId = $chk->fetchColumn() ?: null;
            }
        } catch (Exception $ignore) {}

        $patientCode = $tracnet === '' && $nationalId === '' && $openmrsPatientCode !== 'OMRS-'
            ? $openmrsPatientCode
            : $facCode . '-' . str_pad((string) $autoIdx, 6, '0', STR_PAD_LEFT);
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

    echo json_encode([
        'ok'            => true,
        'message'       => "Imported {$imported} new active patients and updated {$updated} existing records from OpenMRS (active enrolments only — date_completed IS NULL).",
        'imported'      => $imported,
        'updated'       => $updated,
        'total_fetched' => count($patients),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}
