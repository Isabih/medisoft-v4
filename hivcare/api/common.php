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
            while ($row = $stmt->fetch()) {
                $client = [
                    'id' => $row['patient_code'],
                    'patientId' => $row['patient_code'],
                    'code' => $row['patient_code'],
                    'medisoftPatientId' => $row['medisoft_patient_id'],
                    'openmrsTracnetId' => $row['openmrs_tracnet_id'],
                    'tracnet' => $row['openmrs_tracnet_id'],
                    'nationalId' => $row['national_id'],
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

            $labStmt = $pdo->query("SELECT l.id, p.patient_code, l.test_name, l.request_date, l.result_date, l.result_value, l.status FROM hiv_labs l JOIN hiv_patients p ON p.id = l.patient_id WHERE p.is_active = 1 ORDER BY COALESCE(l.result_date, l.request_date) DESC");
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

            $viralLoadStmt = $pdo->query("SELECT v.id, p.patient_code, v.test_date, v.result_value, v.status FROM hiv_viral_loads v JOIN hiv_patients p ON p.id = v.patient_id WHERE p.is_active = 1 ORDER BY v.test_date DESC");
            while ($viralLoad = $viralLoadStmt->fetch(PDO::FETCH_ASSOC)) {
                $store['viralLoads'][] = [
                    'id' => $viralLoad['id'],
                    'clientId' => $viralLoad['patient_code'],
                    'date' => $viralLoad['test_date'],
                    'result' => $viralLoad['result_value'],
                    'status' => $viralLoad['status'],
                ];
            }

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
    $lastVisitDate = hiv_validate_date($lastVisitDate);
    
    if ($lastVl !== null && $lastVl !== '' && !is_numeric($lastVl)) {
        $lastVl = preg_match('/^[<>]?\s*(\d+)/', (string) $lastVl, $match) ? (int) $match[1] : null;
    }
    $lastVisitDate = $client['lastVisitDate'] ?? null;
    $dsdmGroup = $client['dsdmGroup'] ?? '';
    $regimenLine = $client['regimenLine'] ?? '';
    $regimen = $client['regimen'] ?? '';
    $whoStage = $client['whoStage'] ?? '';
    $tbStatus = $client['tbStatus'] ?? '';
    $pregnancyStatus = $client['pregnancyStatus'] ?? '';
    $adherence = $client['adherence'] ?? '';
    $medications = $client['currentMedications'] ?? [];
    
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
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $patientCode, $nationalId, $medisoftPatientId, $openmrsTracnetId,
            $fullName, $sex, $dob, $phone, $secondaryPhone, $relativeName, $relativePhone, $hivPositiveTestDate, $diagnosisDate,
            $status, $entryPoint, $enrollmentDate,
            $nextAppt, $lastVisitDate, $lastVl, $lastVlDate, $dsdmGroup, $regimenLine, $regimen,
            $whoStage, $tbStatus, $pregnancyStatus, $adherence, $existingId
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
             status, entry_point, enrollment_date, next_appointment_date, last_visit_date, last_viral_load, last_viral_load_date,
             dsdm_group, regimen_line, regimen, who_stage, tb_status, pregnancy_status, adherence,
             is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
        ");
        $stmt->execute([
            $patientCode ?: $clientId, $nationalId, $medisoftPatientId, $openmrsTracnetId ?: null,
            $fullName, $sex, $dob, $phone, $secondaryPhone, $relativeName, $relativePhone, $hivPositiveTestDate, $diagnosisDate,
            $status, $entryPoint ?: null, $enrollmentDate,
            $nextAppt, $lastVisitDate, $lastVl, $lastVlDate, $dsdmGroup, $regimenLine, $regimen,
            $whoStage, $tbStatus, $pregnancyStatus, $adherence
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
