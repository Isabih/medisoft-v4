<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('Africa/Kigali');

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function hiv_fail($message, $status = 400)
{
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_SLASHES);
    exit;
}

function hiv_json($payload)
{
    $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        while (ob_get_level() > 0) { ob_end_clean(); }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'JSON Encoding failed: ' . json_last_error_msg()]);
        exit;
    }
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: application/json');
    echo $json;
    exit;
}

function hiv_data_path()
{
    return __DIR__ . '/../data/hiv_store.json';
}

function hiv_today()
{
    return date('Y-m-d');
}

function hiv_date($value, $default = null)
{
    $value = trim((string) ($value ?: $default ?: hiv_today()));
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return ($date && $date->format('Y-m-d') === $value) ? $value : ($default ?: hiv_today());
}

/**
 * Strictly normalize a date-ish string to Y-m-d, or null when it is not a
 * real date (IDs, codes, partial values like '2003'). Used by hiv_save_client
 * to keep garbage out of hiv_patients date columns. Was called seven times
 * but never defined, so every hiv_save_client() call fatals.
 */
function hiv_validate_date($value): ?string
{
    $value = trim((string) ($value ?? ''));
    if ($value === '') return null;
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }
    if (preg_match('/^(\d{2})[\/\-.](\d{2})[\/\-.](\d{4})$/', $value, $m)) {
        return checkdate((int) $m[2], (int) $m[1], (int) $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]) : null;
    }
    return null;
}

function hiv_plus_days($date, $days)
{
    return date('Y-m-d', strtotime(hiv_date($date) . ' +' . (int) $days . ' days'));
}

function hiv_age($dob)
{
    if (!$dob) {
        return null;
    }
    try {
        return (new DateTime((string) $dob))->diff(new DateTime())->y;
    } catch (Exception $e) {
        return null;
    }
}

function hiv_vl_status($result)
{
    if ($result === null || $result === '') {
        return 'Pending';
    }
    $value = (int) $result;
    if ($value < 200) {
        return 'Suppressed';
    }
    if ($value < 1000) {
        return 'Unsuppressed';
    }
    return 'Failed';
}

function hiv_default_store()
{
    return [
        'clients' => [],
        'events' => []
    ];
}

function hiv_get_pdo() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    try {
        // Use Medisoft's database connection through the module's hiv_pdo()
        if (!function_exists('hiv_pdo')) {
            require_once __DIR__ . '/../includes/db_link.php';
        }
        $pdo = hiv_pdo();
    } catch (Throwable $e) {
        error_log('HIV PDO connection failed: ' . $e->getMessage());
        $pdo = false;
    }

    return $pdo;
}

/* 12 Dec 2026: newest-first ordering of hiv_labs. lab_sort_date = COALESCE(result_date, request_date) as an
   indexed generated column (db/migrations/2026_12_12c_hiv_labs_sort_date.sql); before that migration has run,
   the plain expression - same order, but it sorts the whole table (62 s on 834k rows). */
function hiv_labs_sort_expr(PDO $pdo, $alias = 'l')
{
    static $has = null;
    if ($has === null) {
        try {
            $has = (bool) $pdo->query("SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'hiv_labs' AND INDEX_NAME = 'idx_hiv_labs_sort_date' LIMIT 1")->fetchColumn();
        } catch (Throwable $e) { $has = false; }
    }
    return $has ? "$alias.lab_sort_date" : "COALESCE($alias.result_date, $alias.request_date)";
}

function hiv_read_store()
{
    $store = ['clients' => [], 'events' => []];
    
    // First check for legacy JSON file
    $path = hiv_data_path();
    if (file_exists($path)) {
        $json = file_get_contents($path);
        if ($json) {
            $legacy = json_decode($json, true) ?: [];
            if (isset($legacy['clients']) && is_array($legacy['clients']) && count($legacy['clients']) > 0) {
                $store['clients'] = $legacy['clients'];
            }
            if (isset($legacy['events']) && is_array($legacy['events']) && count($legacy['events']) > 0) {
                $store['events'] = $legacy['events'];
            }
        }
    }

    // Merge the relational patient store with legacy JSON data.
    $pdo = hiv_get_pdo();
    if ($pdo instanceof PDO) {
        try {
            $dbClients = [];
            $stmt = $pdo->query("
                SELECT p.*, 
                       GROUP_CONCAT(pm.medication) as medications
                FROM hiv_patients p
                LEFT JOIN hiv_patient_medications pm ON p.id = pm.patient_id
                WHERE p.is_active = 1
                GROUP BY p.id
                LIMIT 10000
            ");
            // UPID registry: upid_patients is keyed by the Medisoft patients.id
            // stored in hiv_patients.medisoft_patient_id. Fallback via
            // patients.nida -> national_id for rows missing the link.
            $upidByCode = [];
            try {
                $uStmt = $pdo->query("
                    SELECT hp.patient_code, up.upid
                    FROM hiv_patients hp
                    JOIN upid_patients up ON up.patient_id = hp.medisoft_patient_id
                    WHERE hp.is_active = 1 AND hp.medisoft_patient_id IS NOT NULL
                ");
                while ($u = $uStmt->fetch(PDO::FETCH_ASSOC)) {
                    if (!empty($u['upid']) && $u['patient_code'] !== null && $u['patient_code'] !== '') {
                        $upidByCode[$u['patient_code']] = $u['upid'];
                    }
                }
            } catch (Throwable $e) { /* upid registry unavailable */ }
            try {
                $uStmt2 = $pdo->query("
                    SELECT hp.patient_code, up.upid
                    FROM hiv_patients hp
                    JOIN patients p ON p.nida COLLATE utf8mb4_0900_ai_ci = hp.national_id
                    JOIN upid_patients up ON up.patient_id = p.patient_id
                    WHERE hp.is_active = 1 AND hp.national_id IS NOT NULL AND hp.national_id != ''
                ");
                while ($u = $uStmt2->fetch(PDO::FETCH_ASSOC)) {
                    if (!empty($u['upid']) && $u['patient_code'] !== null && $u['patient_code'] !== ''
                        && !isset($upidByCode[$u['patient_code']])) {
                        $upidByCode[$u['patient_code']] = $u['upid'];
                    }
                }
            } catch (Throwable $e) { /* nida fallback unavailable */ }

            while ($row = $stmt->fetch()) {
                $client = [
                    'id' => $row['patient_code'],
                    'patientId' => $row['patient_code'],
                    'code' => $row['patient_code'],
                    'medisoftPatientId' => $row['medisoft_patient_id'],
                    'openmrsTracnetId' => $row['openmrs_tracnet_id'],
                    'tracnet' => $row['openmrs_tracnet_id'],
                    'tracnetNumber' => $row['tracnet_number'] ?? '',
                    'nationalId' => $row['national_id'],
                    'upid' => $upidByCode[$row['patient_code']] ?? '',
                    'fullName' => $row['full_name'],
                    'phone' => $row['phone'],
                    'secondaryPhone' => $row['secondary_phone'] ?? '',
                    'relativeName' => $row['relative_name'] ?? '',
                    'relativePhone' => $row['relative_phone'] ?? '',
                    'hivPositiveTestDate' => $row['hiv_positive_test_date'] ?? '',
                    'sex' => $row['sex'],
                    'dob' => $row['date_of_birth'],
                    'status' => $row['status'],
                    'entryPoint' => $row['entry_point'] ?? '',
                    'source' => (stripos((string) ($row['entry_point'] ?? ''), 'openmrs') !== false || stripos((string) ($row['entry_point'] ?? ''), 'migration') !== false) ? 'OpenMRS' : '',
                    'enrollmentDate' => $row['enrollment_date'],
                    'registrationDate' => $row['registration_date'] ?? '',
                    'nextAppointmentDate' => $row['next_appointment_date'],
                    'lastVisitDate' => $row['last_visit_date'],
                    'lastViralLoad' => $row['last_viral_load'],
                    'lastViralLoadDate' => $row['last_viral_load_date'],
                    'dsdmGroup' => $row['dsdm_group'],
                    'regimenLine' => $row['regimen_line'],
                    'regimen' => $row['regimen'],
                    'whoStage' => $row['who_stage'],
                    'tbStatus' => $row['tb_status'],
                    'pregnancyStatus' => $row['pregnancy_status'],
                    'adherence' => $row['adherence'],
                    'currentMedications' => $row['medications'] ? explode(',', $row['medications']) : (!empty($row['regimen']) ? [$row['regimen']] : [])
                ];
                $dbClients[] = $client;
            }

            $clientsById = [];
            foreach ($store['clients'] as $client) {
                $clientId = (string) ($client['id'] ?? $client['patientId'] ?? $client['code'] ?? '');
                if ($clientId !== '') {
                    $clientsById[$clientId] = $client;
                }
            }
            foreach ($dbClients as $client) {
                $clientId = (string) ($client['id'] ?? '');
                $clientsById[$clientId] = array_merge($clientsById[$clientId] ?? [], $client);
            }
            $store['clients'] = array_values($clientsById);

            /* Bounded: an unbounded hiv_labs scan exhausts memory on large
               installs (the "Allowed memory size ... exhausted" fatals). */
            $labStmt = $pdo->query("SELECT l.id, p.patient_code, l.test_name, l.request_date, l.result_date, l.result_value, l.status FROM " . (hiv_labs_sort_expr($pdo) === 'l.lab_sort_date'
                ? 'hiv_labs l FORCE INDEX (idx_hiv_labs_sort_date) STRAIGHT_JOIN hiv_patients p'   /* walk the index newest-first: 0.8 s instead of 65 s */
                : 'hiv_labs l JOIN hiv_patients p') . " ON p.id = l.patient_id WHERE p.is_active = 1 ORDER BY " . hiv_labs_sort_expr($pdo) . " DESC LIMIT 50000");
            while ($lab = $labStmt->fetch(PDO::FETCH_ASSOC)) {
                $store['labs'][] = [
                    'id' => $lab['id'],
                    'clientId' => $lab['patient_code'],
                    'testName' => $lab['test_name'],
                    'requestDate' => $lab['request_date'],
                    'date' => $lab['result_date'] ?: $lab['request_date'],
                    'result' => $lab['result_value'],
                    'status' => $lab['status'],
                ];
            }

            $viralLoadStmt = $pdo->query("SELECT v.id, p.patient_code, v.test_date, v.result_value, v.status FROM hiv_viral_loads v JOIN hiv_patients p ON p.id = v.patient_id WHERE p.is_active = 1 ORDER BY v.test_date DESC LIMIT 50000");
            while ($viralLoad = $viralLoadStmt->fetch(PDO::FETCH_ASSOC)) {
                $store['viralLoads'][] = [
                    'id' => $viralLoad['id'],
                    'clientId' => $viralLoad['patient_code'],
                    'date' => $viralLoad['test_date'],
                    'result' => $viralLoad['result_value'],
                    'status' => $viralLoad['status'],
                ];
            }

            /* Scheduled/imported appointments: hiv_appointments is authoritative
               (legacy JSON appointments never reach the store any more because
               hiv_write_store() is a no-op). */
            try {
                $aptStmt = $pdo->query("
                    SELECT a.id, a.patient_id, p.patient_code, a.scheduled_date, a.visit_type,
                           a.status, a.missed_visit_tracing, a.outcome, a.notes,
                           a.auto_generated, a.missed_generated_at
                    FROM hiv_appointments a
                    JOIN hiv_patients p ON p.id = a.patient_id
                    WHERE p.is_active = 1
                    ORDER BY a.scheduled_date DESC
                    LIMIT 10000
                ");
                while ($apt = $aptStmt->fetch(PDO::FETCH_ASSOC)) {
                    $store['appointments'][] = [
                        'id' => 'APT' . str_pad((string) $apt['id'], 6, '0', STR_PAD_LEFT),
                        'clientId' => $apt['patient_code'],
                        'scheduledDate' => $apt['scheduled_date'],
                        'visitType' => $apt['visit_type'],
                        'status' => $apt['status'],
                        'missedVisitTracing' => $apt['missed_visit_tracing'] ?? '',
                        'outcome' => $apt['outcome'] ?? '',
                        'notes' => $apt['notes'] ?? '',
                        'autoGenerated' => (bool) $apt['auto_generated'],
                        'missedGeneratedAt' => $apt['missed_generated_at'],
                    ];
                }
            } catch (Throwable $e) { /* hiv_appointments unavailable */ }

            $dbEvents = [];
            $stmt = $pdo->query("SELECT * FROM hiv_events ORDER BY event_date DESC LIMIT 2000");
            while ($row = $stmt->fetch()) {
                $event = [
                    'id' => $row['id'],
                    'patientId' => $row['patient_id'],
                    'type' => $row['type'],
                    'date' => $row['event_date'],
                    'summary' => $row['summary'],
                    'details' => json_decode($row['details'] ?? 'null', true)
                ];
                $dbEvents[] = $event;
            }

            if (count($dbEvents) > 0) {
                $store['events'] = $dbEvents;
            }

            // Canonical SQL workflow records: hivcare_workflow_records is what
            // WorkflowController upserts into - when the JSON store file is absent
            // or stale, ids would otherwise collide and overwrite the same row.
            try {
                $knownWfIds = [];
                foreach (($store['workflowRecords'] ?? []) as $wr) {
                    $knownWfIds[(string) ($wr['id'] ?? '')] = true;
                }
                $wfStmt = $pdo->query("SELECT w.id, w.client_id, p.patient_code AS linked_patient_code, w.workflow_type, w.record_date, w.status, w.patient_name, w.summary, w.data_json, w.created_at, w.updated_at FROM hivcare_workflow_records w LEFT JOIN hiv_patients p ON p.id = w.client_id");
                while ($row = $wfStmt->fetch(PDO::FETCH_ASSOC)) {
                    if (isset($knownWfIds[(string) $row['id']])) { continue; }
                    $store['workflowRecords'][] = [
                        'id' => (string) $row['id'],
                        'clientId' => $row['linked_patient_code'] ?: (string) $row['client_id'],
                        'type' => $row['workflow_type'],
                        'recordDate' => $row['record_date'],
                        'status' => $row['status'],
                        'patientName' => $row['patient_name'],
                        'summary' => $row['summary'],
                        'data' => json_decode($row['data_json'], true) ?: [],
                        'createdAt' => $row['created_at'],
                        'updatedAt' => $row['updated_at'],
                    ];
                }
            } catch (Throwable $e) { /* workflow records table unavailable */ }
        } catch (Throwable $e) {
            error_log('HIV DB read failed: ' . $e->getMessage());
        }
    }

    return $store;
}

function hiv_write_store($store)
{
    // Legacy function. Do nothing. New saves use individual functions.
}

function hiv_save_client($client) {
    $pdo = hiv_get_pdo();

    $clientId = $client['id'] ?? '';
    $patientCode = $client['patientId'] ?? ($client['code'] ?? '');
    $medisoftPatientId = $client['medisoftPatientId'] ?? null;
    // medisoft_patient_id is INT — discard non-numeric values (e.g. facility codes like 'FAC001-000001')
    if ($medisoftPatientId !== null && !is_numeric($medisoftPatientId)) {
        $medisoftPatientId = null;
    }
    $openmrsTracnetId = trim((string) ($client['openmrsTracnetId'] ?? $client['tracnet'] ?? ''));
    $nationalId = $client['nationalId'] ?? '';
    $fullName = $client['fullName'] ?? '';
    $phone = trim((string) ($client['phone'] ?? ''));
    $secondaryPhone = trim((string) ($client['secondaryPhone'] ?? ''));
    $relativeName = trim((string) ($client['relativeName'] ?? ''));
    $relativePhone = trim((string) ($client['relativePhone'] ?? ''));
    $hivPositiveTestDate = $client['hivPositiveTestDate'] ?? null;
    $diagnosisDate = $client['diagnosisDate'] ?? null;
    // hiv_patients.phone is VARCHAR(20) — truncate to avoid SQLSTATE[22001]
    if (strlen($phone) > 20) { $phone = substr($phone, 0, 20); }
    $secondaryPhone = trim((string) ($client['secondaryPhone'] ?? ''));
    if (strlen($secondaryPhone) > 20) { $secondaryPhone = substr($secondaryPhone, 0, 20); }
    $relativeName = trim((string) ($client['relativeName'] ?? ''));
    $relativePhone = trim((string) ($client['relativePhone'] ?? ''));
    if (strlen($relativePhone) > 30) { $relativePhone = substr($relativePhone, 0, 30); }
    $hivPositiveTestDate = trim((string) ($client['hivPositiveTestDate'] ?? '')) ?: null;
    $diagnosisDate = trim((string) ($client['diagnosisDate'] ?? '')) ?: null;
    $sex = $client['sex'] ?? '';
    $dob = $client['dob'] ?? null;
    $status = $client['status'] ?? 'active';
    $entryPoint = $client['entryPoint'] ?? '';
    $enrollmentDate = trim((string) ($client['enrollmentDate'] ?? '')) ?: null;
    $registrationDate = trim((string) ($client['registrationDate'] ?? '')) ?: null;
    $tracnetNumber = trim((string) ($client['tracnetNumber'] ?? ''));
    $nextAppt = $client['nextAppointmentDate'] ?? null;
    $lastVlDate = $client['lastViralLoadDate'] ?? null;
    $lastVl = $client['lastViralLoad'] ?? null;
    
    // Validate date fields - ensure they are actual dates, not IDs or codes
    $hivPositiveTestDate = hiv_validate_date($hivPositiveTestDate);
    $diagnosisDate = hiv_validate_date($diagnosisDate);
    $dob = hiv_validate_date($dob);
    $enrollmentDate = hiv_validate_date($enrollmentDate);
    $registrationDate = hiv_validate_date($registrationDate);
    $nextAppt = hiv_validate_date($nextAppt);
    $lastVlDate = hiv_validate_date($lastVlDate);
    $lastVisitDate = hiv_validate_date($client['lastVisitDate'] ?? null);

    if ($lastVl === '') {
        $lastVl = null; // '' breaks strict-mode INSERT on the int column
    } elseif ($lastVl !== null && !is_numeric($lastVl)) {
        $lastVl = preg_match('/^[<>]?\s*(\d+)/', (string) $lastVl, $match) ? (int) $match[1] : null;
    }
    $dsdmGroup = $client['dsdmGroup'] ?? '';
    $regimenLine = $client['regimenLine'] ?? '';
    $regimen = $client['regimen'] ?? '';
    $whoStage = $client['whoStage'] ?? '';
    $tbStatus = $client['tbStatus'] ?? '';
    $pregnancyStatus = $client['pregnancyStatus'] ?? '';
    $adherence = $client['adherence'] ?? '';
    $medications = $client['currentMedications'] ?? [];
    $district = trim((string) ($client['district'] ?? ''));
    $sector = trim((string) ($client['sector'] ?? ''));
    $cell = trim((string) ($client['cell'] ?? ''));
    $village = trim((string) ($client['village'] ?? ''));
    $facility = trim((string) ($client['facility'] ?? ''));
    $address = trim((string) ($client['address'] ?? ''));
    $artStartDate = hiv_validate_date($client['artStartDate'] ?? null);
    $lastRefillDate = hiv_validate_date($client['lastRefillDate'] ?? null);
    $nextVlDate = hiv_validate_date($client['nextViralLoadDate'] ?? null);
    $chw = trim((string) ($client['chw'] ?? ''));
    $treatmentSupporter = trim((string) ($client['treatmentSupporter'] ?? ''));
    $notes = trim((string) ($client['notes'] ?? ''));
    // Exit data is write-once: only overwritten when a non-empty value is passed,
    // so routine follow-up saves never erase a recorded exit.
    $exitDate = hiv_validate_date($client['exitDate'] ?? null);
    $exitReason = trim((string) ($client['exitReason'] ?? ''));
    
    // Deduplicate: check by tracnet ID, then medisoft patient ID, then patient code.
    $existingId = null;
    if ($openmrsTracnetId !== '') {
        $stmt = $pdo->prepare("SELECT id FROM hiv_patients WHERE openmrs_tracnet_id = ? LIMIT 1");
        $stmt->execute([$openmrsTracnetId]);
        $existingId = $stmt->fetchColumn() ?: null;
    }
    if (!$existingId && $medisoftPatientId) {
        $stmt = $pdo->prepare("SELECT id FROM hiv_patients WHERE medisoft_patient_id = ? LIMIT 1");
        $stmt->execute([$medisoftPatientId]);
        $existingId = $stmt->fetchColumn() ?: null;
    }
    if (!$existingId && $patientCode) {
        $stmt = $pdo->prepare("SELECT id FROM hiv_patients WHERE patient_code = ? LIMIT 1");
        $stmt->execute([$patientCode]);
        $existingId = $stmt->fetchColumn() ?: null;
    }
    /* Last resort before inserting: the caller's own client id is the patient
       code of an existing record (edit flows sometimes drop patientId /
       medisoftPatientId). Without this a demographic edit inserted a duplicate
       patient instead of updating the one on screen. */
    if (!$existingId && $clientId !== '') {
        $stmt = $pdo->prepare("SELECT id FROM hiv_patients WHERE patient_code = ? OR CAST(id AS CHAR) = ? LIMIT 1");
        $stmt->execute([$clientId, $clientId]);
        $existingId = $stmt->fetchColumn() ?: null;
    }

    if ($existingId) {
        /* 2026-11-23: never let an incoming patient_code steal a code owned by a
           different row - the UPDATE would hit uq_patient_code (1062) and the
           whole save dies (this is what killed the OpenMRS re-import: a row
           matched by tracnet was rewritten to a positional code another patient
           already had). Keep the code this row already has instead. */
        $ownCodeQ = $pdo->prepare("SELECT patient_code FROM hiv_patients WHERE id = ?");
        $ownCodeQ->execute([$existingId]);
        $ownCode = (string) ($ownCodeQ->fetchColumn() ?: '');
        if ($patientCode !== '' && $patientCode !== $ownCode) {
            $clash = $pdo->prepare("SELECT id FROM hiv_patients WHERE patient_code = ? AND id <> ? LIMIT 1");
            $clash->execute([$patientCode, $existingId]);
            if ($clash->fetchColumn()) {
                $patientCode = $ownCode;
            }
        }

        // Update existing patient
        $stmt = $pdo->prepare("
            UPDATE hiv_patients SET
                patient_code = ?, national_id = ?, medisoft_patient_id = COALESCE(?, medisoft_patient_id),
                openmrs_tracnet_id = COALESCE(NULLIF(?, ''), openmrs_tracnet_id),
                full_name = ?, sex = ?, date_of_birth = ?, phone = ?, secondary_phone = ?, relative_name = ?, relative_phone = ?,
                hiv_positive_test_date = ?, diagnosis_date = ?, is_active = 1,
                status = ?, entry_point = COALESCE(NULLIF(?, ''), entry_point), enrollment_date = ?, registration_date = ?, tracnet_number = COALESCE(NULLIF(?, ''), tracnet_number),
                next_appointment_date = ?, last_visit_date = ?, last_viral_load = ?, last_viral_load_date = ?,
                dsdm_group = ?, regimen_line = ?, regimen = ?,
                who_stage = ?, tb_status = ?, pregnancy_status = ?, adherence = ?,
                district = ?, sector = ?, cell = ?, village = ?, facility = ?, address = ?,
                art_start_date = COALESCE(?, art_start_date), last_refill_date = ?,
                next_viral_load_date = ?, chw = ?, treatment_supporter = ?, notes = ?,
                exit_date = COALESCE(?, exit_date), exit_reason = COALESCE(NULLIF(?, ''), exit_reason),
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $patientCode, $nationalId, $medisoftPatientId, $openmrsTracnetId,
            $fullName, $sex, $dob, $phone, $secondaryPhone, $relativeName, $relativePhone, $hivPositiveTestDate, $diagnosisDate,
            $status, $entryPoint, $enrollmentDate, $registrationDate, $tracnetNumber,
            $nextAppt, $lastVisitDate, $lastVl, $lastVlDate, $dsdmGroup, $regimenLine, $regimen,
            $whoStage, $tbStatus, $pregnancyStatus, $adherence,
            $district, $sector, $cell, $village, $facility, $address,
            $artStartDate, $lastRefillDate, $nextVlDate, $chw, $treatmentSupporter, $notes,
            $exitDate, $exitReason,
            $existingId
        ]);
        
        // Update medications
        $pdo->prepare("DELETE FROM hiv_patient_medications WHERE patient_id = ?")->execute([$existingId]);
        foreach ($medications as $med) {
            $pdo->prepare("INSERT INTO hiv_patient_medications (patient_id, medication) VALUES (?, ?)")
                ->execute([$existingId, $med]);
        }
    } else {
        // Generate default TracNet number if not provided: facility_code-XXXXXX
        if ($tracnetNumber === '') {
            $facilityCode = hiv_get_facility_code();
            $tracnetNumber = $facilityCode . '-000001';
        }

        // Insert new patient
        $stmt = $pdo->prepare("
            INSERT INTO hiv_patients
            (patient_code, national_id, medisoft_patient_id, openmrs_tracnet_id, tracnet_number, full_name, sex, date_of_birth, phone,
             secondary_phone, relative_name, relative_phone, hiv_positive_test_date, diagnosis_date,
             status, entry_point, enrollment_date, registration_date, art_start_date, next_appointment_date, last_visit_date, last_refill_date,
             last_viral_load, last_viral_load_date, next_viral_load_date,
             dsdm_group, regimen_line, regimen, who_stage, tb_status, pregnancy_status, adherence,
             district, sector, cell, village, facility, address, chw, treatment_supporter, notes,
             is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
        ");
        $stmt->execute([
            $patientCode ?: $clientId, $nationalId, $medisoftPatientId, $openmrsTracnetId ?: null, $tracnetNumber,
            $fullName, $sex, $dob, $phone, $secondaryPhone, $relativeName, $relativePhone, $hivPositiveTestDate, $diagnosisDate,
            $status, $entryPoint ?: null, $enrollmentDate, $registrationDate, $artStartDate,
            $nextAppt, $lastVisitDate, $lastRefillDate, $lastVl, $lastVlDate, $nextVlDate,
            $dsdmGroup, $regimenLine, $regimen, $whoStage, $tbStatus, $pregnancyStatus, $adherence,
            $district, $sector, $cell, $village, $facility, $address, $chw, $treatmentSupporter, $notes
        ]);
        $existingId = $pdo->lastInsertId();
        
        // Insert medications
        foreach ($medications as $med) {
            $pdo->prepare("INSERT INTO hiv_patient_medications (patient_id, medication) VALUES (?, ?)")
                ->execute([$existingId, $med]);
        }
        
        // Create program enrollment
        $facilityId = $pdo->query("SELECT id FROM hiv_facilities WHERE is_active = 1 LIMIT 1")->fetchColumn() ?: 1;
        $pdo->prepare("
            INSERT INTO hiv_program_enrollments 
            (patient_id, facility_id, program, enrollment_date, care_status, is_active, created_at, updated_at)
            VALUES (?, ?, 'hiv', ?, 'active', 1, NOW(), NOW())
        ")->execute([$existingId, $facilityId, $enrollmentDate ?: date('Y-m-d')]);
    }
    
    return $existingId;
}

function hiv_save_event($event) {
    $pdo = hiv_get_pdo();

    $id = $event['id'] ?? '';
    $patientId = $event['patientId'] ?? ($event['clientId'] ?? '');
    $type = $event['type'] ?? '';
    $eventDate = $event['date'] ?? ($event['recordDate'] ?? null);
    $summary = $event['summary'] ?? ($type . ' event');
    $dataJson = json_encode($event, JSON_UNESCAPED_UNICODE);

    // Find patient_id from patient_code
    $realPatientId = null;
    if ($patientId) {
        $stmt = $pdo->prepare("SELECT id FROM hiv_patients WHERE patient_code = ? LIMIT 1");
        $stmt->execute([$patientId]);
        $row = $stmt->fetch();
        if ($row) {
            $realPatientId = $row['id'];
        }
    }

    if (!$realPatientId) {
        error_log('hiv_save_event: cannot find patient for code ' . $patientId);
        return false;
    }

    $stmt = $pdo->prepare("
        INSERT INTO hiv_events (patient_id, type, event_date, summary, details, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE 
        type=VALUES(type), event_date=VALUES(event_date), summary=VALUES(summary), details=VALUES(details)
    ");
    $stmt->execute([$realPatientId, $type, $eventDate, $summary, $dataJson]);
    
    return true;
}

/* Load ONE client from hiv_patients in the same shape hiv_read_store()
   produces. Save endpoints must use this instead of hiv_read_store() -
   reading the whole store (patients + labs + events) exhausts memory and
   hits the execution limit on large installs, which is what caused the
   "save error" failures when updating client demographics/clinical data. */
function hiv_load_client_record(string $clientId) {
    $pdo = hiv_get_pdo();
    if (!($pdo instanceof PDO)) { return null; }
    $stmt = $pdo->prepare("SELECT * FROM hiv_patients WHERE (patient_code = ? OR CAST(id AS CHAR) = ?) AND is_active = 1 LIMIT 1");
    $stmt->execute([$clientId, $clientId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { return null; }
    $mStmt = $pdo->prepare("SELECT medication FROM hiv_patient_medications WHERE patient_id = ?");
    $mStmt->execute([$row['id']]);
    $meds = $mStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $code = (string) $row['patient_code'];
    return [
        'id' => $code, 'patientId' => $code, 'code' => $code, 'clientId' => $code,
        'patient_code' => $code,
        'medisoftPatientId' => $row['medisoft_patient_id'],
        'openmrsTracnetId' => $row['openmrs_tracnet_id'] ?? '',
        'tracnet' => $row['openmrs_tracnet_id'] ?? '',
        'nationalId' => $row['national_id'] ?? '',
        'fullName' => $row['full_name'],
        'sex' => $row['sex'],
        'dob' => $row['date_of_birth'],
        'phone' => $row['phone'],
        'secondaryPhone' => $row['secondary_phone'] ?? '',
        'relativeName' => $row['relative_name'] ?? '',
        'relativePhone' => $row['relative_phone'] ?? '',
        'hivPositiveTestDate' => $row['hiv_positive_test_date'] ?? '',
        'diagnosisDate' => $row['diagnosis_date'] ?? '',
        'district' => $row['district'] ?? '',
        'address' => $row['address'] ?? '',
        'facility' => $row['facility'] ?? '',
        'entryPoint' => $row['entry_point'] ?? '',
        'enrollmentDate' => $row['enrollment_date'] ?? '',
        'artStartDate' => $row['art_start_date'] ?? '',
        'status' => $row['status'] ?? 'active',
        'whoStage' => $row['who_stage'] ?? '',
        'tbStatus' => $row['tb_status'] ?? '',
        'pregnancyStatus' => $row['pregnancy_status'] ?? '',
        'dsdmGroup' => $row['dsdm_group'] ?? '',
        'regimenLine' => $row['regimen_line'] ?? '',
        'regimen' => $row['regimen'] ?? '',
        'adherence' => $row['adherence'] ?? '',
        'currentMedications' => $meds,
        'nextAppointmentDate' => $row['next_appointment_date'] ?? '',
        'lastVisitDate' => $row['last_visit_date'] ?? '',
        'lastRefillDate' => $row['last_refill_date'] ?? '',
        'lastViralLoad' => $row['last_viral_load'] ?? '',
        'lastViralLoadDate' => $row['last_viral_load_date'] ?? '',
        'nextViralLoadDate' => $row['next_viral_load_date'] ?? '',
        'exitReason' => $row['exit_reason'] ?? '',
        'exitDate' => $row['exit_date'] ?? '',
        'chw' => $row['chw'] ?? '',
        'treatmentSupporter' => $row['treatment_supporter'] ?? '',
        'notes' => $row['notes'] ?? '',
        '_rowId' => (int) $row['id'],
    ];
}

/* Next sequential id for a prefixed store collection, computed from SQL so
   save endpoints do not need the store in memory. */
function hiv_next_sql_id(string $prefix, string $table, string $column, string $like = '') {
    $pdo = hiv_get_pdo();
    $like = $like !== '' ? $like : $prefix . '-%';
    $stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(`$column`, ?) AS UNSIGNED)) FROM `$table` WHERE `$column` LIKE ?");
    $stmt->execute([strlen($prefix) + 2, $like]);
    $max = (int) $stmt->fetchColumn();
    return $prefix . '-' . max(1001, $max + 1);
}

/* Record a service event in hivcare_workflow_records so it appears in the
   matching HIV Clinical Register (registers read workflow records by type).
   Mirrors WorkflowController's insert - same table, same shape. */
function hiv_register_workflow_record(string $workflowType, string $patientCode, string $recordDate, string $status, string $summary, array $data, string $patientName = '') {
    $pdo = hiv_get_pdo();
    if (!($pdo instanceof PDO)) { return false; }
    try {
        $patientRowId = null;
        if ($patientCode !== '') {
            $q = $pdo->prepare("SELECT id, full_name FROM hiv_patients WHERE patient_code = ? LIMIT 1");
            $q->execute([$patientCode]);
            if ($r = $q->fetch(PDO::FETCH_ASSOC)) {
                $patientRowId = (int) $r['id'];
                if ($patientName === '') { $patientName = (string) $r['full_name']; }
            }
        }
        $id = 'WF-' . strtoupper(substr(uniqid(), -10));
        $pdo->prepare("INSERT INTO hivcare_workflow_records
            (id, client_id, workflow_type, record_date, status, patient_name, summary, data_json)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)")->execute([
            $id, $patientRowId, $workflowType, $recordDate ?: date('Y-m-d'),
            $status !== '' ? $status : 'completed', $patientName, mb_substr($summary, 0, 255),
            json_encode($data, JSON_UNESCAPED_UNICODE)
        ]);
        return $id;
    } catch (Throwable $e) {
        error_log('hiv_register_workflow_record failed: ' . $e->getMessage());
        return false;
    }
}

function hiv_input()
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $data = $_POST;
    }
    return is_array($data) ? $data : [];
}

function hiv_get_facility_code() {
    try {
        $pdo = hiv_get_pdo();
        $stmt = $pdo->query("SELECT code FROM hiv_facilities WHERE is_active = 1 LIMIT 1");
        $row = $stmt->fetch();
        if ($row && !empty($row['code'])) {
            return str_pad($row['code'], 4, '0', STR_PAD_LEFT);
        }
    } catch (Exception $e) {}
    return "00";
}

function hiv_text($data, $key, $default = '')
{
    return trim((string) ($data[$key] ?? $default));
}

/* Laboratory exam names. hiv_labs keeps the whole OpenMRS observation dump
   next to the real exams (WEIGHT (KG), RETURN VISIT DATE, WHO STAGE, "Electronic
   record matches paper form", STI Test, ...) and the import stores both kinds
   identically - same dates, same 'completed' status - so the test name is the
   only thing that tells a laboratory result from a form observation.
   Mirrored in hivcare-frontend/src/utils/labTests.js - keep in sync. */
function hiv_lab_test_names()
{
    return [
        'CD4', 'CD4 COUNT', 'CD4%', 'CD4 PERCENTAGE', 'HIV VIRAL LOAD', 'VIRAL LOAD',
        'VIRAL LOAD (COPIES/ML)', 'HIV RNA PCR', 'DNA PCR FOR HIV', 'HBV/HCV VIRAL LOAD',
        'HEMOGLOBIN', 'HAEMOGLOBIN', 'HEMATOCRIT', 'HAEMATOCRIT', 'PLATELETS', 'PLATELET COUNT',
        'WHITE BLOOD CELLS', 'WHITE BLOOD CELL COUNT', 'RED BLOOD CELL', 'LYMPHOCYTES',
        'NEUTROPHILS', 'RETICULOCYTE', 'ERYTHROCYTE SEDIMENTATION RATE', 'FULL BLOOD COUNT',
        'SERUM CREATININE', 'CREATININE [CREATININE ]', 'CREATININE CLEARANCE', 'UREA',
        'SERUM GLUTAMIC-PYRUVIC TRANSAMINASE', 'SERUM GLUTAMIC-OXALOACETIC TRANSAMINASE',
        'SGOT – ASAT', 'SGPT –ALAT', 'TOTAL BILIRUBIN', 'SERUM GLUCOSE', 'CAPILLARY BLOOD SUGAR',
        'BLOOD SUGAR', 'QUALITATIVE DIPSTICK GLUCOSE', 'GLUCOSE GEN 3', 'HBA1C', 'ALBUMIN CPN',
        'VDRL', 'RAPID PLASMA REAGENT', 'SYPHILIS [VDRL/RPR]', 'HIV 1 2 RAPID TEST',
        'RAPID TEST - HIV', 'GRAM STAIN', 'CERVICAL/VAGINAL/URETHRAL SWAB', 'STOOL DIRECT EXAM',
        'URINALYSIS MICROSCOPIC PANEL [URINE SED]', 'QUALITATIVE DIPSTICK ALBUMIN/PROTEIN',
        'PREGNANCY TEST', 'PREGNANCY TEST (URINE HCG)', 'MALARIA TEST', 'BLOOD THIN SMEAR',
        'AG MALARIA - RAPID TEST [TDR ]', 'SPUTUM FOR MYCOBACTERIA', 'GENE-XPERT TB',
        'TUBERCULOSIS TEST', 'SIMPLE TUBERCULOSIS TEST RESULT', 'BLOOD GROUP TEST & RH',
        'ABO AND RH BLOOD GROUP TEST', 'HEPATITIS B VIRUS SURFACE AG [HBS AG]',
        'HEPATITIS C IGM UNITS/VOLUME', 'INFLUENZA RT PCR', 'HPV DNA TEST (ONCOLOGY SCREENING)',
    ];
}

/* The same measurement arrives under several names: OpenMRS keeps CD4 as both
   "CD4" and "CD4 COUNT", the viral load is stored in hiv_viral_loads and again
   in hiv_labs under another label, and the import folds SGPT onto the
   creatinine concept. Members are ordered by preference - the first one is the
   label kept when several of them land on the same date.
   Mirrored in hivcare-frontend/src/utils/labTests.js (LAB_LABEL_GROUPS). */
function hiv_lab_label_groups()
{
    return [
        /* one analyte, several spellings - always shown under the preferred label */
        [
            'label' => 'HIV VIRAL LOAD (RNA PCR)',
            'rename' => true,
            'members' => ['HIV VIRAL LOAD (RNA PCR)', 'HIV VIRAL LOAD', 'VIRAL LOAD (COPIES/ML)', 'VIRAL LOAD'],
        ],
        ['label' => 'CD4 COUNT', 'rename' => true, 'members' => ['CD4 COUNT', 'CD4']],
        [
            /* SGPT is filed under the creatinine concept by the import, so the two
               collapse on a shared date - but they are different analytes, so a
               row that stands alone keeps its name instead of inventing a
               creatinine result. */
            'label' => 'SERUM CREATININE',
            'rename' => false,
            'members' => ['SERUM CREATININE', 'SERUM GLUTAMIC-PYRUVIC TRANSAMINASE'],
        ],
    ];
}

/* [group, preference rank (0 = preferred), display label] of a test name.
   The group is what rows are deduplicated on, the display label what is shown. */
function hiv_lab_label_info($name)
{
    $name = trim((string) $name);
    $upper = strtoupper($name);
    foreach (hiv_lab_label_groups() as $group) {
        $rank = array_search($upper, array_map('strtoupper', $group['members']), true);
        if ($rank !== false) {
            return [$group['label'], (int) $rank, $group['rename'] ? $group['label'] : $name];
        }
    }
    return [$name, 0, $name];
}

/* SQL condition restricting a hiv_labs query to laboratory results.
   $params receives the bind values; $alias is the hiv_labs alias. */
function hiv_lab_test_sql($alias = 'l', array &$params = [], $includePending = true)
{
    $names = hiv_lab_test_names();
    $holes = implode(', ', array_fill(0, count($names), '?'));
    $sql = "UPPER(TRIM($alias.test_name)) IN ($holes)";
    foreach ($names as $name) { $params[] = strtoupper($name); }
    foreach ($names as $name) { $sql .= " OR UPPER($alias.test_name) LIKE ?"; $params[] = '%' . strtoupper($name) . '%'; }
    $pending = '';
    if ($includePending) {
        $pending = "$alias.workflow_record_id IS NOT NULL
                OR $alias.status IN ('Requested', 'Collected', 'In Transit', 'Received', 'Processing', 'Validated', 'Released', 'Rejected')
                OR ";
    }
    return ' AND (' . $pending . '(' . $sql . '))';
}

function hiv_list($value)
{
    if (is_array($value)) {
        return array_values(array_filter(array_map('trim', $value)));
    }
    return array_values(array_filter(array_map('trim', explode(',', (string) $value))));
}

function hiv_next_id($prefix, $items)
{
    $max = 1000;
    foreach ($items as $item) {
        $id = (string) ($item['id'] ?? '');
        if (strpos($id, $prefix . '-') === 0) {
            $num = (int) substr($id, strlen($prefix) + 1);
            if ($num > $max) {
                $max = $num;
            }
        }
    }
    return $prefix . '-' . ($max + 1);
}

function hiv_find_client_index($store, $id)
{
    foreach ($store['clients'] as $index => $client) {
        if (($client['id'] ?? '') === $id) {
            return $index;
        }
    }
    return -1;
}

function hiv_status($client)
{
    $status = strtolower($client['status'] ?? 'active');
    if ($status === 'exited' || $status === 'dead') {
        return 'Exited';
    }
    $next = $client['nextAppointmentDate'] ?? '';
    if ($next && $next < hiv_today()) {
        return 'Missed visit';
    }
    if (hiv_vl_status($client['lastViralLoad'] ?? null) === 'Unsuppressed') {
        return 'Unsuppressed';
    }
    return 'Active';
}

function hiv_enrich_client($client)
{
    $client['age'] = hiv_age($client['dob'] ?? null);
    if ($client['age'] === null && isset($client['registryAge']) && $client['registryAge'] !== '') {
        $client['age'] = is_numeric($client['registryAge']) ? (int) $client['registryAge'] : $client['registryAge'];
    }
    $client['statusLabel'] = hiv_status($client);
    $client['viralLoadStatus'] = hiv_vl_status($client['lastViralLoad'] ?? null);
    $client['medicationText'] = implode(', ', $client['currentMedications'] ?? []);
    $next = $client['nextAppointmentDate'] ?? '';
    $client['missedDays'] = ($next && $next < hiv_today())
        ? (int) floor((strtotime(hiv_today()) - strtotime($next)) / 86400)
        : 0;
    return $client;
}

function hiv_options($clients)
{
    $medications = [];
    $dsdm = [];
    $lines = [];
    foreach ($clients as $client) {
        foreach (($client['currentMedications'] ?? []) as $med) {
            $medications[$med] = true;
        }
        if (!empty($client['dsdmGroup'])) {
            $dsdm[$client['dsdmGroup']] = true;
        }
        if (!empty($client['regimenLine'])) {
            $lines[$client['regimenLine']] = true;
        }
    }
    return [
        'medications' => array_keys($medications),
        'dsdmGroups' => array_keys($dsdm),
        'regimenLines' => array_keys($lines),
        'defaultRegimens' => [
            'TDF/3TC/DTG',
            'ABC/3TC + DTG',
            'TDF/3TC/EFV',
            'ABC/3TC + EFV',
            'AZT/3TC/ATV/r',
            'AZT/3TC/LPV/r',
            'AZT/3TC/DTG',
            'TDF/3TC/ATV/r',
            'TDF/3TC/LPV/r',
            'ABC/3TC/ATV/r',
            'ABC/3TC/LPV/r',
            'DRV/r + DTG + optimized NRTIs',
            'RAL/ETV/DRV/r',
            'AZT + NVP',
            'AZT + 3TC + NVP',
            'NVP prophylaxis',
            'Other / specialist regimen'
        ],
        'defaultDsdmGroups' => [
            'Stable',
            'Unstable',
            'New ART / newly initiated',
            'Pregnant or breastfeeding',
            'Child/adolescent',
            'Advanced HIV disease',
            'Unsuppressed viral load',
            'Third-line ART',
            'PMTCT',
            'Key population',
            'Community ART group',
            'Other'
        ],
        'whoStages' => ['WHO Stage I', 'WHO Stage II', 'WHO Stage III', 'WHO Stage IV'],
        'exitReasons' => ['Transfer out', 'Lost to follow-up', 'Died']
    ];
}

function hiv_summary($clients)
{
    $today = hiv_today();
    $month = date('Y-m');
    $summary = [
        'total' => 0,
        'active' => [],
        'newThisMonth' => [],
        'missedVisits' => [],
        'dueToday' => [],
        'viralLoadDue' => [],
        'unsuppressed' => [],
        'exited' => [],
        'lostToFollowUp' => [],
        'transferOut' => [],
        'died' => [],
        'dsdm' => [],
        'lines' => [],
        'medications' => []
    ];

    foreach ($clients as $rawClient) {
        $client = hiv_enrich_client($rawClient);
        $summary['total']++;
        
        $info = [
            'id' => $client['id'] ?? '',
            'patientId' => $client['patientId'] ?? ($client['code'] ?? ''),
            'nationalId' => $client['nationalId'] ?? '',
            'name' => $client['fullName'] ?? '',
            'phone' => $client['phone'] ?? '',
            'gender' => $client['sex'] ?? '',
            'age' => $client['age'] ?? '-'
        ];

        $clientStatus = strtolower($client['status'] ?? 'active');
        if ($clientStatus === 'exited' || $clientStatus === 'dead' || $clientStatus === 'lost') {
            $summary['exited'][] = $info;
            
            // Only count exits in the current month
            if (strpos(($client['exitDate'] ?? ''), $month) === 0) {
                $exitReason = strtolower((string) ($client['exitReason'] ?? ''));
                if (strpos($exitReason, 'lost') !== false || $clientStatus === 'lost') {
                    $summary['lostToFollowUp'][] = $info;
                } elseif (strpos($exitReason, 'transfer') !== false) {
                    $summary['transferOut'][] = $info;
                } elseif (strpos($exitReason, 'died') !== false || strpos($exitReason, 'death') !== false || $clientStatus === 'dead') {
                    $summary['died'][] = $info;
                }
            }
        } else {
            $summary['active'][] = $info;
        }
        
        if (strpos((string) ($client['enrollmentDate'] ?? ''), $month) === 0) {
            $summary['newThisMonth'][] = $info;
        }
        if (($client['nextAppointmentDate'] ?? '') === $today) {
            $summary['dueToday'][] = $info;
        }
        if (($client['statusLabel'] ?? '') === 'Missed visit' && strpos(($client['nextAppointmentDate'] ?? ''), $month) === 0) {
            $summary['missedVisits'][] = $info;
        }
        if (($client['nextViralLoadDate'] ?? '') <= $today && $clientStatus !== 'exited' && $clientStatus !== 'dead' && $clientStatus !== 'lost') {
            $summary['viralLoadDue'][] = $info;
        }
        if (in_array(($client['viralLoadStatus'] ?? ''), ['Unsuppressed', 'Failed'], true)) {
            $summary['unsuppressed'][] = $info;
        }

        $dsdm = $client['dsdmGroup'] ?? 'Unassigned';
        $line = $client['regimenLine'] ?? 'Unassigned';
        $summary['dsdm'][$dsdm] = ($summary['dsdm'][$dsdm] ?? 0) + 1;
        $summary['lines'][$line] = ($summary['lines'][$line] ?? 0) + 1;
        foreach (($client['currentMedications'] ?? []) as $med) {
            $summary['medications'][$med] = ($summary['medications'][$med] ?? 0) + 1;
        }
    }
    return $summary;
}

/**
 * Link a UPID to a patient in upid_patients - the table every queue,
 * waiting list and lookup joins on. Registration only wrote the UPID to
 * hivcare_clients_extra / the `upids` staging table, so it never showed
 * anywhere else. Idempotent: never overwrites an existing canonical row.
 */
function hiv_sync_upid_patient(PDO $pdo, int $patientId, string $upid, string $docType = '', string $docNumber = ''): void
{
    $patientId = (int) $patientId;
    $upid = trim($upid);
    if ($patientId <= 0 || $upid === '') return;

    // patient_id must be a real patients row (fk_upid_patients_patient)
    $exists = (int) $pdo->query('SELECT COUNT(*) FROM patients WHERE patient_id = ' . $patientId)->fetchColumn();
    if ($exists === 0) return;

    // Already registered - keep the canonical UPID
    $have = $pdo->prepare('SELECT upid_id, upid FROM upid_patients WHERE patient_id = ? OR client_id = ? LIMIT 1');
    $have->execute([$patientId, $patientId]);
    if ($have->fetch()) return;

    $docType = $docType !== '' ? $docType : 'TEMPID';
    $docNumber = $docNumber !== '' ? $docNumber : $upid;

    try {
        $pdo->prepare('INSERT IGNORE INTO upid_patients (upid, document_type, document_number, patient_id, client_id, status) VALUES (?,?,?,?,?,1)')
            ->execute([$upid, $docType, $docNumber, $patientId, $patientId]);
    } catch (Throwable $e) { /* duplicate upid - leave the canonical row */ }
}

/* The four treatment fields below are captured by three different services
   (HIV Enrollment, ART Initiation, HIV Follow-up) and stored in different
   tables, so the last place a clinician filled them is not necessarily the
   patient row every service reads. Each snapshot lives in its own row and a
   later service therefore completes with the most recent value instead of
   asking for it again. Membership maps the 1st place to another service's
   record whenever the patient row has nothing for the field yet. */
function hiv_treatment_field_map()
{
    return [
        /* the 'form' key is the workflow form field, 'source' the label shown
           when the value is taken from another service */
        'whoStage' => ['column' => 'who_stage', 'form' => 'whoStage', 'source' => 'WHO Stage / Stade OMS'],
        'dsdmGroup' => ['column' => 'dsdm_group', 'form' => 'dsdmGroup', 'source' => 'DSDM Model / Modèle DSDM'],
        'regimenLine' => ['column' => 'regimen_line', 'form' => 'regimenLine', 'source' => 'Regimen line / Ligne thérapeutique'],
        'regimen' => ['column' => 'regimen', 'form' => 'regimen', 'source' => 'ARV Regimen / Schéma ARV'],
    ];
}

function hiv_treatment_service($workflowType)
{
    $workflowType = strtolower(trim((string) $workflowType));
    if ($workflowType === 'art-initiation') return 'art_initiation';
    if (in_array($workflowType, ['adult-hiv-enrollment', 'pediatric-hiv-enrollment'], true)) return 'enrollment';
    if (in_array($workflowType, ['adult-hiv-followup', 'pediatric-hiv-followup'], true)) return 'followup';
    return '';
}

/* Every service completes a missing field from the others - read access. */
function hiv_treatment_artifact_services()
{
    return ['enrollment', 'art_initiation', 'followup'];
}

function hiv_treatment_artifact_ensure(PDO $pdo): bool
{
    /* CREATE TABLE commits the caller's transaction on MySQL - check first so
       an open transaction (an enrollment saving all its rows in one go) keeps
       its all-or-nothing behaviour. */
    try {
        $pdo->query('SELECT 1 FROM hiv_treatment_artifacts LIMIT 1');
        return true;
    } catch (Throwable $e) { /* first use on this database - create it below */ }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS hiv_treatment_artifacts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            patient_id BIGINT UNSIGNED NOT NULL,
            service VARCHAR(32) NOT NULL,
            record_id VARCHAR(50) NOT NULL DEFAULT '',
            who_stage VARCHAR(100) NOT NULL DEFAULT '',
            dsdm_group VARCHAR(100) NOT NULL DEFAULT '',
            regimen_line VARCHAR(100) NOT NULL DEFAULT '',
            regimen VARCHAR(150) NOT NULL DEFAULT '',
            recorded_on DATE NULL DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_artifact_patient (patient_id),
            KEY idx_artifact_record (record_id),
            KEY idx_artifact_service (service)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        return true;
    } catch (Throwable $e) {
        error_log('hiv_treatment_artifact_ensure failed: ' . $e->getMessage());
        return false;
    }
}

function hiv_treatment_artifact_save(PDO $pdo, int $patientId, string $service, array $values, string $recordId = '', string $recordedOn = ''): bool
{
    $service = strtolower(trim($service));
    if ($patientId <= 0 || $service === '') return false;
    if (!hiv_treatment_artifact_ensure($pdo)) return false;

    $row = ['who_stage' => '', 'dsdm_group' => '', 'regimen_line' => '', 'regimen' => ''];
    $hasValue = false;
    foreach (hiv_treatment_field_map() as $field => $meta) {
        $value = trim((string) ($values[$field] ?? ''));
        $row[$meta['column']] = mb_substr($value, 0, 150);
        if ($value !== '') $hasValue = true;
    }
    /* An untouched form still carries its default stage - do not snapshot
       empty or default-only saves over a value another service recorded. */
    if (!$hasValue) return false;

    $recordedOn = $recordedOn !== '' ? hiv_validate_date($recordedOn) : null;
    try {
        $stmt = $pdo->prepare('SELECT id FROM hiv_treatment_artifacts WHERE patient_id = ? AND service = ? AND record_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$patientId, $service, $recordId]);
        $existingId = $stmt->fetchColumn();
        if ($existingId !== false) {
            $pdo->prepare('UPDATE hiv_treatment_artifacts SET who_stage = ?, dsdm_group = ?, regimen_line = ?, regimen = ?, recorded_on = COALESCE(?, recorded_on) WHERE id = ?')
                ->execute([$row['who_stage'], $row['dsdm_group'], $row['regimen_line'], $row['regimen'], $recordedOn, (int) $existingId]);
            return true;
        }
        $pdo->prepare('INSERT INTO hiv_treatment_artifacts (patient_id, service, record_id, who_stage, dsdm_group, regimen_line, regimen, recorded_on)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$patientId, $service, $recordId, $row['who_stage'], $row['dsdm_group'], $row['regimen_line'], $row['regimen'], $recordedOn]);
        return true;
    } catch (Throwable $e) {
        error_log('hiv_treatment_artifact_save failed: ' . $e->getMessage());
        return false;
    }
}

function hiv_treatment_artifact_latest(PDO $pdo, int $patientId, array $services = [], string $exceptRecordId = ''): array
{
    if ($patientId <= 0 || !hiv_treatment_artifact_ensure($pdo)) return [];
    $sql = 'SELECT service, record_id, who_stage, dsdm_group, regimen_line, regimen, recorded_on, created_at
        FROM hiv_treatment_artifacts WHERE patient_id = ?';
    $params = [$patientId];
    if ($services) {
        $sql .= ' AND service IN (' . implode(',', array_fill(0, count($services), '?')) . ')';
        $params = array_merge($params, $services);
    }
    if ($exceptRecordId !== '') {
        $sql .= ' AND record_id <> ?';
        $params[] = $exceptRecordId;
    }
    $sql .= ' ORDER BY COALESCE(recorded_on, DATE(created_at)) DESC, created_at DESC, id DESC';
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        error_log('hiv_treatment_artifact_latest failed: ' . $e->getMessage());
        return [];
    }
}

/* Most recent non-empty value of every treatment field, read from the stored
   service snapshots and, as a fallback, the patient row. Keyed by form field
   so a form can complete itself from another service's answer. */
function hiv_treatment_prefill(PDO $pdo, int $patientId, string $exceptRecordId = ''): array
{
    if ($patientId <= 0) return [];
    $prefill = [];
    foreach (hiv_treatment_artifact_latest($pdo, $patientId, hiv_treatment_artifact_services(), $exceptRecordId) as $row) {
        foreach (hiv_treatment_field_map() as $field => $meta) {
            if (isset($prefill[$field])) continue;
            $value = trim((string) ($row[$meta['column']] ?? ''));
            if ($value !== '') $prefill[$field] = $value;
        }
    }
    try {
        $stmt = $pdo->prepare('SELECT who_stage, dsdm_group, regimen_line, regimen FROM hiv_patients WHERE id = ? LIMIT 1');
        $stmt->execute([$patientId]);
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            foreach (hiv_treatment_field_map() as $field => $meta) {
                if (isset($prefill[$field])) continue;
                $value = trim((string) ($row[$meta['column']] ?? ''));
                if ($value !== '') $prefill[$field] = $value;
            }
        }
    } catch (Throwable $e) { /* patient row is only a fallback */ }
    return $prefill;
}

/* Lift treatment answers out of the tables / aliases each form uses so the
   shared whoStage / dsdmGroup / regimenLine / regimen keys are always present
   for autofill, artifacts and the patient row. */
function hiv_treatment_payload_normalize(array $payload): array
{
    if (trim((string) ($payload['dsdmGroup'] ?? '')) === '' && trim((string) ($payload['dsdModel'] ?? '')) !== '') {
        $payload['dsdmGroup'] = trim((string) $payload['dsdModel']);
    }
    if (trim((string) ($payload['dsdModel'] ?? '')) === '' && trim((string) ($payload['dsdmGroup'] ?? '')) !== '') {
        $payload['dsdModel'] = trim((string) $payload['dsdmGroup']);
    }

    $firstRowValue = function ($table, $column) use ($payload) {
        $rows = $payload[$table] ?? null;
        if (!is_array($rows)) return '';
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $value = trim((string) ($row[$column] ?? ''));
            if ($value !== '') return $value;
        }
        return '';
    };

    if (trim((string) ($payload['regimenLine'] ?? '')) === '') {
        $line = $firstRowValue('artTreatment', 'line');
        if ($line !== '') $payload['regimenLine'] = $line;
    }
    if (trim((string) ($payload['regimen'] ?? '')) === '') {
        $regimen = $firstRowValue('artTreatment', 'regimen');
        if ($regimen === '') $regimen = $firstRowValue('pharmacyVisits', 'regimen');
        if ($regimen !== '') $payload['regimen'] = $regimen;
    }
    return $payload;
}

/* Complete a payload's empty treatment fields from the values filled in the
   other services. Fields validated against a list of allowed values (the
   workflow form selects) only take a value that list accepts, and are stored
   under the same value so the screens agree. */
function hiv_treatment_autofill(PDO $pdo, array $payload, int $patientId, array $options = [], string $exceptRecordId = ''): array
{
    if ($patientId <= 0) return $payload;
    $payload = hiv_treatment_payload_normalize($payload);
    $prefill = hiv_treatment_prefill($pdo, $patientId, $exceptRecordId);
    foreach (hiv_treatment_field_map() as $field => $meta) {
        $current = trim((string) ($payload[$field] ?? ''));
        if ($current !== '') continue;
        $value = trim((string) ($prefill[$field] ?? ''));
        if ($value === '') continue;
        $allowed = $options[$field] ?? null;
        if (is_array($allowed) && $allowed && !in_array($value, $allowed, true)) {
            $match = hiv_treatment_field_alias($value, $allowed);
            if ($match === null) continue;
            $value = $match;
        }
        $payload[$field] = $value;
    }
    /* keep the pediatric DSDM alias in sync after autofill */
    if (trim((string) ($payload['dsdModel'] ?? '')) === '' && trim((string) ($payload['dsdmGroup'] ?? '')) !== '') {
        $payload['dsdModel'] = $payload['dsdmGroup'];
    }
    return $payload;
}

/* "WHO Stage I" / "Stade OMS I / WHO Stage I" / "First line" /
   "Première ligne / First line" name the same stage - match the stored short
   labels against the option list. Mirrored in the frontend helper
   (treatmentFieldAliases) - keep both in sync. */
function hiv_treatment_field_alias(string $value, array $allowed)
{
    $norm = function ($text) {
        $text = strtolower(trim((string) $text));
        return preg_replace('/[^a-z0-9]+/', '', $text);
    };
    $target = $norm($value);
    if ($target === '') return null;
    foreach ($allowed as $option) {
        if ($norm($option) === $target) return $option;
    }
    /* WHO staging: the stored short label ("WHO Stage II") names the option
       that shows it next to the French one. */
    $roman = ['0' => '1', 'i' => '1', 'ii' => '2', 'iii' => '3', 'iv' => '4'];
    foreach ($allowed as $option) {
        $tail = preg_replace('/^.*stage/', '', strtolower(trim((string) $option)));
        $tail = trim($tail, " /\\-");
        if ($tail !== '' && isset($roman[$tail]) && strpos($target, $roman[$tail]) !== false) {
            return $option;
        }
    }

    foreach ($allowed as $option) {
        $label = $norm(trim(explode('/', (string) $option)[0]));
        if ($label !== '' && strlen($label) > 3 && strpos($target, $label) !== false) {
            return $option;
        }
    }

    /* Regimen line: "First line" / "Première ligne / First line". */
    $lines = [
        'first' => ['premiere', 'first'], 'premfere' => ['premiere', 'first'],
        'second' => ['deuxieme', 'second'], 'deuxieme' => ['deuxieme', 'second'],
        'third' => ['troisieme', 'third'], 'troisieme' => ['troisieme', 'third'],
    ];
    foreach ($lines as $word => $pair) {
        if (strpos($target, $word) === false) continue;
        foreach ($allowed as $option) {
            $label = $norm((string) $option);
            foreach ($pair as $needle) {
                if ($label !== '' && strpos($label, $needle) !== false && strpos($target, $needle) !== false) {
                    return $option;
                }
            }
        }
    }

    foreach ($allowed as $option) {
        $label = $norm((string) $option);
        if ($label !== '' && strlen($label) > 3 && (strpos($target, $label) !== false || strpos($label, $target) !== false)) {
            return $option;
        }
    }
    return null;
}

/**
 * 12 Dec 2026: the Medisoft registration details of each HIV client (insurance, card number, category / zone,
 * household head, names, marital status, parents, spouse, address codes, UPID), so "Update patient" shows
 * everything the patient was registered with instead of empty fields. Read-only, one query per 500 clients.
 * HIV Care values win; a Medisoft value only fills a field the HIV record leaves empty.
 */
function hiv_add_medisoft_details(PDO $pdo, array &$clients): void
{
    /* 12 Dec 2026: the document type, from the number itself. Children and people without a national ID are
       registered with their UPID (yymmdd-0000-0000) in the NIDA column; the form took every number as a NIDA and
       refused it ("NIDA must be exactly 16 digits"). 16 digits = NIDA, UPID pattern = UPID, anything else = temporary ID. */
    foreach ($clients as &$dc) {
        /* 12 Dec 2026: every client carries patientCode. The client search box matched an EMPTY box against the
           missing patientCode of the first client in the list, so every form opened with that patient
           (BASESA Jeanne) already filled in as "Client". */
        if (!isset($dc['patientCode']) || $dc['patientCode'] === '' || $dc['patientCode'] === null) {
            $dc['patientCode'] = (string) ($dc['code'] ?? $dc['id'] ?? '');
        }
        if (trim((string) ($dc['documentType'] ?? '')) !== '') continue;
        $num = trim((string) ($dc['nationalId'] ?? ''));
        if ($num === '') continue;
        if (preg_match('/^\d{16}$/', $num)) {
            $dc['documentType'] = 'NID';
        } elseif (preg_match('/^\d{6}-\d{4}-\d{4}$/', $num)) {
            $dc['documentType'] = 'UPI';
            if (trim((string) ($dc['upid'] ?? '')) === '') $dc['upid'] = $num;
        } else {
            /* TP-... temporary IDs, and the OpenMRS imports whose "national id" is their TRACnet / old number
               (0023-134581, 5715...): not a NIDA, so "Unknown (temporary ID)", which keeps the number as it is */
            $dc['documentType'] = 'TEMPID';
        }
    }
    unset($dc);

    $ids = [];
    foreach ($clients as $c) {
        $mid = (int) ($c['medisoftPatientId'] ?? 0);
        if ($mid > 0) $ids[$mid] = true;
    }
    if (!$ids) { hiv_add_location_names($pdo, $clients); return; }
    $insMap = ['MUSA' => 'musa', 'RSSB' => 'rssb', 'MMI' => 'mmi', 'PRIVE' => 'prive', 'SANLAM' => 'sanlam',
               'RADIANT' => 'radiant', 'EDEN CARE' => 'eden care', 'UBF' => 'ubf', 'UR' => 'MIS.UR', 'MIS.UR' => 'MIS.UR',
               'PRIME' => 'prime', 'INDIGENT' => 'indigent', 'ALIGHT/UNHCR' => 'ALIGHT/UNHCR', 'PRISONER' => 'prisoner'];
    $marital = ['1' => 'Single', '2' => 'Married', '3' => 'Divorced', '4' => 'Separated', '5' => 'Widowed'];
    $byId = [];
    try {
        foreach (array_chunk(array_keys($ids), 500) as $chunk) {
            $sql = 'SELECT p.patient_id, p.district, p.sector, p.cellule, p.village, p.famille, p.insurance_code,
                           p.department_aff, p.family_name, p.given_name, p.chef, p.marital_status, p.father_name,
                           p.mother_name, p.spouse_name, p.num_affiliation, p.serie, p.adherent, p.disability, p.prisoner,
                           ip.categorie, ip.percentage, i.insurance AS insurance_name,
                           (SELECT u.upid FROM upid_patients u WHERE u.patient_id = p.patient_id ORDER BY u.upid_id DESC LIMIT 1) AS upid
                    FROM patients p
                    LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
                    LEFT JOIN insurances i ON i.id = ip.insu_id
                    WHERE p.patient_id IN (' . implode(',', array_map('intval', $chunk)) . ')';
            foreach ($pdo->query($sql) as $r) $byId[(int) $r['patient_id']] = $r;
        }
    } catch (Throwable $e) {
        hiv_add_location_names($pdo, $clients);
        return;
    }
    foreach ($clients as &$c) {
        $r = $byId[(int) ($c['medisoftPatientId'] ?? 0)] ?? null;
        if (!$r) continue;
        $insName = strtoupper(trim((string) ($r['insurance_name'] ?? '')));
        $ins = $insName === '' ? '' : ($insMap[$insName] ?? strtolower($insName));
        $isMusa = $ins === 'musa';
        $card = trim((string) ($r['insurance_code'] ?? ''));
        $fill = [
            'insurance' => $ins,
            'percentage' => $isMusa ? (string) ($r['categorie'] ?? '') : (($r['percentage'] ?? '') === null ? '' : (string) $r['percentage']),
            'insuranceNumber' => $card,
            'identifier' => in_array($ins, ['musa', 'rssb', 'mmi'], true) ? $card : '',
            'zone' => $isMusa ? (string) ($r['department_aff'] ?? '') : '',
            'station' => $ins === 'prisoner' ? (string) ($r['department_aff'] ?? '') : '',
            'departement' => (!$isMusa && $ins !== 'prisoner') ? (string) ($r['department_aff'] ?? '') : '',
            'cbhiNida' => (string) ($r['famille'] ?? ''),
            'chefHouseholdName' => (string) ($r['chef'] ?? ''),
            'chef' => (string) ($r['chef'] ?? ''),
            'familyName' => (string) ($r['family_name'] ?? ''),
            'givenName' => (string) ($r['given_name'] ?? ''),
            'marital' => $marital[(string) ($r['marital_status'] ?? '')] ?? '',
            'fatherName' => (string) ($r['father_name'] ?? ''),
            'motherName' => (string) ($r['mother_name'] ?? ''),
            'spouse' => (string) ($r['spouse_name'] ?? ''),
            'num_affiliation' => (string) ($r['num_affiliation'] ?? ''),
            'serie' => (string) ($r['serie'] ?? ''),
            'adherent' => (string) ($r['adherent'] ?? ''),
            'disability' => (string) ($r['disability'] ?? '') === '1' ? '1' : '',
            'prisoner' => (string) ($r['prisoner'] ?? '') === '1' ? '1' : '',
            'district' => (string) ($r['district'] ?? ''),
            'sector' => (string) ($r['sector'] ?? ''),
            'cell' => (string) ($r['cellule'] ?? ''),
            'village' => (string) ($r['village'] ?? ''),
            'upid' => (string) ($r['upid'] ?? ''),
        ];
        foreach ($fill as $k => $v) {
            if ($v !== '' && trim((string) ($c[$k] ?? '')) === '') $c[$k] = $v;
        }
    }
    unset($c);
    hiv_add_location_names($pdo, $clients);
}

/**
 * 12 Dec 2026: the address is stored as codes (district 21, sector 211, cell 2111) - right for the registration
 * form's lists, but the clinical forms (HIV Enrollment, follow-up...) copied the codes into their text fields
 * and left Province empty. Each client also gets the names: provinceName, districtName, sectorName, cellName,
 * villageName, and province (the clinical forms read it; the registration form does not use it).
 */
function hiv_add_location_names(PDO $pdo, array &$clients): void
{
    static $prov = null, $dist = null, $sect = null, $cells = null;
    try {
        if ($prov === null) {
            $prov = $dist = $sect = $cells = [];
            foreach ($pdo->query('SELECT province_id, province FROM provinces') as $r) $prov[(string) $r['province_id']] = $r['province'];
            foreach ($pdo->query('SELECT district_id, district, province_id FROM districts_client') as $r) $dist[(string) $r['district_id']] = [$r['district'], (string) $r['province_id']];
            foreach ($pdo->query('SELECT sector_id, sector FROM sectors_client') as $r) $sect[(string) $r['sector_id']] = $r['sector'];
            foreach ($pdo->query('SELECT cell_id, cell FROM cells_client') as $r) $cells[(string) $r['cell_id']] = $r['cell'];
        }
        $vIds = [];
        foreach ($clients as $c) {
            $v = trim((string) ($c['village'] ?? ''));
            if ($v !== '' && ctype_digit($v)) $vIds[$v] = true;
        }
        $vill = [];
        foreach (array_chunk(array_keys($vIds), 500) as $chunk) {
            foreach ($pdo->query('SELECT village_id, village FROM villages WHERE village_id IN (' . implode(',', array_map('intval', $chunk)) . ')') as $r) {
                $vill[(string) $r['village_id']] = $r['village'];
            }
        }
    } catch (Throwable $e) {
        return;
    }
    /* the district can also be stored as its NAME (a clinical form saved "Gasabo" back into the client) */
    static $distByName = null;
    if ($distByName === null) {
        $distByName = [];
        foreach ($dist as $did => $dv) $distByName[strtolower(trim((string) $dv[0]))] = (string) $did;
    }
    foreach ($clients as &$c) {
        $d = trim((string) ($c['district'] ?? ''));
        if ($d !== '' && !isset($dist[$d]) && isset($distByName[strtolower($d)])) $d = $distByName[strtolower($d)];
        if ($d !== '' && isset($dist[$d])) {
            $c['districtName'] = $dist[$d][0];
            $pn = $prov[$dist[$d][1]] ?? '';
            if ($pn !== '') {
                $c['provinceName'] = $pn;
                if (trim((string) ($c['province'] ?? '')) === '') $c['province'] = $pn;
            }
        }
        $sv = trim((string) ($c['sector'] ?? ''));
        if ($sv !== '' && isset($sect[$sv])) $c['sectorName'] = $sect[$sv];
        $cv = trim((string) ($c['cell'] ?? ''));
        if ($cv !== '' && isset($cells[$cv])) $c['cellName'] = $cells[$cv];
        $vv = trim((string) ($c['village'] ?? ''));
        if ($vv !== '' && isset($vill[$vv])) $c['villageName'] = $vill[$vv];
    }
    unset($c);
}
