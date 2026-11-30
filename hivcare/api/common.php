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
            $labStmt = $pdo->query("SELECT l.id, p.patient_code, l.test_name, l.request_date, l.result_date, l.result_value, l.status FROM hiv_labs l JOIN hiv_patients p ON p.id = l.patient_id WHERE p.is_active = 1 ORDER BY COALESCE(l.result_date, l.request_date) DESC LIMIT 50000");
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
    $nextAppt = $client['nextAppointmentDate'] ?? null;
    $lastVlDate = $client['lastViralLoadDate'] ?? null;
    $lastVl = $client['lastViralLoad'] ?? null;
    
    // Validate date fields - ensure they are actual dates, not IDs or codes
    $hivPositiveTestDate = hiv_validate_date($hivPositiveTestDate);
    $diagnosisDate = hiv_validate_date($diagnosisDate);
    $dob = hiv_validate_date($dob);
    $enrollmentDate = hiv_validate_date($enrollmentDate);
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
                status = ?, entry_point = COALESCE(NULLIF(?, ''), entry_point), enrollment_date = ?,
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
            $status, $entryPoint, $enrollmentDate,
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
        // Insert new patient
        $stmt = $pdo->prepare("
            INSERT INTO hiv_patients 
            (patient_code, national_id, medisoft_patient_id, openmrs_tracnet_id, full_name, sex, date_of_birth, phone,
             secondary_phone, relative_name, relative_phone, hiv_positive_test_date, diagnosis_date,
             status, entry_point, enrollment_date, art_start_date, next_appointment_date, last_visit_date, last_refill_date,
             last_viral_load, last_viral_load_date, next_viral_load_date,
             dsdm_group, regimen_line, regimen, who_stage, tb_status, pregnancy_status, adherence,
             district, sector, cell, village, facility, address, chw, treatment_supporter, notes,
             is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
        ");
        $stmt->execute([
            $patientCode ?: $clientId, $nationalId, $medisoftPatientId, $openmrsTracnetId ?: null,
            $fullName, $sex, $dob, $phone, $secondaryPhone, $relativeName, $relativePhone, $hivPositiveTestDate, $diagnosisDate,
            $status, $entryPoint ?: null, $enrollmentDate, $artStartDate,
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
