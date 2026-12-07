<?php
/**
 * HIVCARE db/import_openmrs_progress.php - Import patients from OpenMRS with progress updates.
 *
 * Uses Server-Sent Events (SSE) to provide real-time progress updates.
 */
declare(strict_types=1);
ini_set('display_errors', '0');
error_reporting(E_ALL);
set_time_limit(600); // 10 minutes
ini_set('memory_limit', '512M');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('import: localhost or an admin session is required'); }

require_once __DIR__ . '/../includes/db_link.php';

// SSE headers
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Disable nginx buffering

function sendEvent($type, $data) {
    echo "event: $type\n";
    echo "data: " . json_encode($data) . "\n\n";
    ob_flush();
    flush();
}

try {
    // Get parameters from GET for SSE compatibility
    $host = trim((string) ($_GET['host'] ?? ''));
    $dbname = trim((string) ($_GET['dbname'] ?? ''));
    $dbuser = trim((string) ($_GET['dbuser'] ?? ''));
    $dbpass = trim((string) ($_GET['dbpass'] ?? ''));

    if (!$host || !$dbname || !$dbuser || !$dbpass) {
        throw new Exception('Missing required MySQL connection parameters');
    }

    sendEvent('progress', ['message' => 'Connecting to OpenMRS database...', 'percent' => 5]);

    // Connect to OpenMRS MySQL database
    $openmrsDsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
    $openmrsPdo = new PDO($openmrsDsn, $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Connect to HIV Care database
    $hivPdo = hiv_pdo();

    sendEvent('progress', ['message' => 'Fetching HIV program enrollments...', 'percent' => 10]);

    // HIV Program UUID
    $hivProgramUuid = '5ea0ebfb-cec3-4cce-9479-58cf2ac5b7fa';

    // Query active HIV program enrollments
    $query = "
        SELECT
            p.patient_id,
            p.allergy_status,
            person.person_id,
            person.gender,
            person.birthdate,
            person.birthdate_estimated,
            person.dead,
            person.death_date,
            person.uuid as person_uuid,
            COALESCE(pn.given_name, fn2.given_name)   AS given_name,
            COALESCE(pn.family_name, fn2.family_name) AS family_name,
            pi.identifier,
            pp.date_enrolled,
            pp.uuid as enrollment_uuid
        FROM patient_program pp
        JOIN program prog ON pp.program_id = prog.program_id
        JOIN patient p ON pp.patient_id = p.patient_id
        JOIN person ON p.patient_id = person.person_id
        LEFT JOIN person_name pn
               ON person.person_id = pn.person_id AND pn.preferred = 1 AND pn.voided = 0
        LEFT JOIN person_name fn2
               ON pn.person_name_id IS NULL
              AND fn2.person_id = person.person_id
              AND fn2.voided = 0
              AND fn2.person_name_id = (
                  SELECT MIN(fn3.person_name_id) FROM person_name fn3
                   WHERE fn3.person_id = person.person_id AND fn3.voided = 0)
        LEFT JOIN patient_identifier pi ON p.patient_id = pi.patient_id AND pi.voided = 0
            AND pi.patient_identifier_id = (
                SELECT MIN(pi2.patient_identifier_id) FROM patient_identifier pi2
                 WHERE pi2.patient_id = p.patient_id AND pi2.voided = 0)
        WHERE prog.uuid = ?
        AND pp.voided = 0
        AND pp.date_completed IS NULL
        AND p.voided = 0
        AND person.voided = 0
    ";

    $stmt = $openmrsPdo->prepare($query);
    $stmt->execute([$hivProgramUuid]);
    $patients = $stmt->fetchAll();

    // One row per patient — duplicate open enrolments must not inflate the count
    $seen = [];
    $patients = array_values(array_filter($patients, function ($r) use (&$seen) {
        $k = (string) ($r['patient_id'] ?? $r['person_id'] ?? '');
        if ($k !== '' && isset($seen[$k])) return false;
        $seen[$k] = true;
        return true;
    }));

    $totalPatients = count($patients);
    sendEvent('progress', ['message' => "Found $totalPatients active HIV patients", 'percent' => 15]);

    $imported = 0;
    $skipped = 0;
    $startTime = time();

    $hivPdo->beginTransaction();

    try {
        // Get default facility
        $facilityId = (int) ($hivPdo->query("SELECT id FROM hiv_facilities WHERE is_active = 1 LIMIT 1")->fetchColumn() ?: 1);

        foreach ($patients as $index => $patient) {
            $percent = 15 + (int)(($index / $totalPatients) * 70); // 15% to 85%

            $openmrsId = $patient['person_uuid'];
            $givenName = $patient['given_name'] ?? '';
            $familyName = $patient['family_name'] ?? '';
            $fullName = trim($givenName . ' ' . $familyName);
            $gender = $patient['gender'] ?? '';
            $birthdate = $patient['birthdate'] ?? '';
            $identifier = $patient['identifier'] ?? '';
            $enrollmentDate = $patient['date_enrolled'] ?? date('Y-m-d');

            // Map OpenMRS gender to HIV care format
            $sex = 'Unknown';
            if (strtoupper($gender) === 'M') {
                $sex = 'Male';
            } elseif (strtoupper($gender) === 'F') {
                $sex = 'Female';
            }

            // Format birthdate
            $dob = null;
            if ($birthdate) {
                $dob = date('Y-m-d', strtotime($birthdate));
            }

            // Format enrollment date
            $enrolDate = date('Y-m-d', strtotime($enrollmentDate));

            // Check if patient already exists
            $existingStmt = $hivPdo->prepare("SELECT id FROM hiv_patients WHERE patient_code = ? LIMIT 1");
            $existingStmt->execute(['OMRS-' . $openmrsId]);
            $existing = $existingStmt->fetch();

            if ($existing) {
                $skipped++;
                if ($index % 100 === 0) {
                    $elapsed = time() - $startTime;
                    $eta = $elapsed > 0 ? (int)(($elapsed / ($index + 1)) * ($totalPatients - $index)) : 0;
                    sendEvent('progress', [
                        'message' => "Processing patient $index/$totalPatients ($imported imported, $skipped skipped)...",
                        'percent' => $percent,
                        'elapsed' => $elapsed,
                        'eta' => $eta
                    ]);
                }
                continue;
            }

            // Generate patient code
            $patientCode = 'OMRS-' . $openmrsId;

            // Insert patient
            $insertStmt = $hivPdo->prepare("
                INSERT INTO hiv_patients
                (patient_code, national_id, full_name, sex, date_of_birth, phone, enrollment_date, status, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active', 1, NOW(), NOW())
            ");
            $insertStmt->execute([
                $patientCode,
                $identifier,
                $fullName,
                $sex,
                $dob,
                null,
                $enrolDate
            ]);

            $patientId = $hivPdo->lastInsertId();

            // Create program enrollment
            $enrollStmt = $hivPdo->prepare("
                INSERT INTO hiv_program_enrollments
                (patient_id, facility_id, program, enrollment_date, care_status, is_active, created_at, updated_at)
                VALUES (?, ?, 'hiv', ?, 'active', 1, NOW(), NOW())
            ");
            $enrollStmt->execute([
                $patientId,
                $facilityId,
                $enrolDate
            ]);

            $imported++;

            if ($index % 100 === 0) {
                $elapsed = time() - $startTime;
                $eta = $elapsed > 0 ? (int)(($elapsed / ($index + 1)) * ($totalPatients - $index)) : 0;
                sendEvent('progress', [
                    'message' => "Processing patient $index/$totalPatients ($imported imported, $skipped skipped)...",
                    'percent' => $percent,
                    'elapsed' => $elapsed,
                    'eta' => $eta
                ]);
            }
        }

        $hivPdo->commit();

        $elapsed = time() - $startTime;
        sendEvent('complete', [
            'message' => "Successfully imported $imported patients from OpenMRS",
            'imported' => $imported,
            'skipped' => $skipped,
            'total_fetched' => $totalPatients,
            'elapsed' => $elapsed
        ]);

    } catch (Exception $e) {
        if ($hivPdo->inTransaction()) {
            $hivPdo->rollBack();
        }
        throw $e;
    }

} catch (Exception $e) {
    sendEvent('error', ['message' => $e->getMessage()]);
}
