<?php
class ClientController
{
    public function index()
    {
        require_once __DIR__ . '/../common.php';
        $pdo = hiv_pdo();

        $q = strtolower(trim((string) ($_GET['q'] ?? '')));
        $status = strtolower(trim((string) ($_GET['status'] ?? 'all')));
        $medication = trim((string) ($_GET['medication'] ?? 'all'));
        $dsdm = trim((string) ($_GET['dsdm'] ?? 'all'));
        $line = trim((string) ($_GET['line'] ?? 'all'));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = max(10, min(100, (int) ($_GET['perPage'] ?? 50)));
        $offset = ($page - 1) * $perPage;

        // Build WHERE clause for database-level filtering
        $where = ["hp.is_active = 1"];
        $params = [];

        if ($status === 'active') {
            $where[] = "hp.status = 'Active'";
        } elseif ($status === 'exited') {
            $where[] = "hp.status = 'Exited'";
        }

        // Search query
        if ($q !== '') {
            $where[] = "(hp.patient_code LIKE ? OR hp.national_id LIKE ? OR hp.full_name LIKE ? OR hp.phone LIKE ?)";
            $searchParam = "%$q%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }

        $whereClause = implode(' AND ', $where);

        // Get total count for pagination
        $countSql = "SELECT COUNT(*) FROM hiv_patients hp WHERE $whereClause";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Get paginated results
        $sql = "
            SELECT hp.id, hp.patient_code, hp.national_id, hp.medisoft_patient_id,
                   hp.openmrs_tracnet_id, hp.tracnet_number, hp.full_name, hp.sex, hp.date_of_birth, hp.phone, hp.secondary_phone, hp.relative_name, hp.relative_phone, hp.hiv_positive_test_date,
                   hp.district, hp.sector, hp.cell, hp.village, hp.facility, hp.address, hp.entry_point, hp.diagnosis_date,
                   hp.enrollment_date, hp.registration_date, hp.art_start_date, hp.who_stage, hp.tb_status,
                   hp.pregnancy_status, hp.dsdm_group, hp.regimen_line, hp.regimen,
                   hp.adherence, hp.status, hp.next_appointment_date, hp.last_visit_date,
                   hp.last_refill_date, hp.last_viral_load, hp.last_viral_load_date,
                   hp.next_viral_load_date, hp.chw, hp.treatment_supporter, hp.notes,
                   hp.is_active, hp.created_at, hp.updated_at
            FROM hiv_patients hp
            WHERE $whereClause
            ORDER BY hp.id ASC
            LIMIT $perPage OFFSET $offset
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $clients = [];
        foreach ($rows as $row) {
            $hivId = $row['patient_code'];
            $age = '';
            if (!empty($row['date_of_birth'])) {
                $age = (new DateTime($row['date_of_birth']))->diff(new DateTime())->y;
            }

            $medStmt = $pdo->prepare("SELECT medication FROM hiv_patient_medications WHERE patient_id = ?");
            $medStmt->execute([$row['id']]);
            $medications = $medStmt->fetchAll(PDO::FETCH_COLUMN);

            $entryPoint = (string) ($row['entry_point'] ?? '');
            $isOpenmrs = stripos($entryPoint, 'openmrs') !== false || stripos($entryPoint, 'migration') !== false;

            $client = [
                'id' => $hivId,
                'code' => $hivId,
                'patientId' => $hivId,
                'patient_code' => $hivId,
                'clientId' => $hivId,
                'medisoftPatientId' => $row['medisoft_patient_id'],
                'openmrsTracnetId' => $row['openmrs_tracnet_id'] ?? '',
                'tracnet' => $row['openmrs_tracnet_id'] ?? '',
                'tracnetNumber' => $row['tracnet_number'] ?? '',
                'nationalId' => $row['national_id'] ?? '',
                'fullName' => $row['full_name'],
                'clientName' => $row['full_name'],
                'sex' => $row['sex'],
                'dob' => $row['date_of_birth'],
                'age' => $age,
                'phone' => $row['phone'] ?? '',
                /* 13 Dec 2026: the Edit Clinical Information popup re-opened these empty (they were saved) */
                'secondaryPhone' => $row['secondary_phone'] ?? '',
                'relativeName' => $row['relative_name'] ?? '',
                'relativePhone' => $row['relative_phone'] ?? '',
                'hivPositiveTestDate' => $row['hiv_positive_test_date'] ?? '',
                'district' => $row['district'] ?? '',
                'sector' => $row['sector'] ?? '',
                'cell' => $row['cell'] ?? '',
                'village' => $row['village'] ?? '',
                'facility' => $row['facility'] ?? '',
                'address' => $row['address'] ?? '',
                'entryPoint' => $entryPoint,
                'source' => $isOpenmrs ? 'OpenMRS' : '',
                'diagnosisDate' => $row['diagnosis_date'] ?? '',
                'enrollmentDate' => $row['enrollment_date'] ?? '',
                'registrationDate' => $row['registration_date'] ?? '',
                'artStartDate' => $row['art_start_date'] ?? '',
                'whoStage' => $row['who_stage'] ?? '',
                'tbStatus' => $row['tb_status'] ?? '',
                'pregnancyStatus' => $row['pregnancy_status'] ?? '',
                'dsdmGroup' => $row['dsdm_group'] ?? '',
                'regimenLine' => $row['regimen_line'] ?? '',
                'regimen' => $row['regimen'] ?? '',
                'adherence' => $row['adherence'] ?? '',
                'status' => $row['status'],
                'nextAppointmentDate' => $row['next_appointment_date'] ?? '',
                'lastVisitDate' => $row['last_visit_date'] ?? '',
                'lastRefillDate' => $row['last_refill_date'] ?? '',
                'lastViralLoad' => $row['last_viral_load'] ?? '',
                'lastViralLoadDate' => $row['last_viral_load_date'] ?? '',
                'nextViralLoadDate' => $row['next_viral_load_date'] ?? '',
                'chw' => $row['chw'] ?? '',
                'treatmentSupporter' => $row['treatment_supporter'] ?? '',
                'notes' => $row['notes'] ?? '',
                'currentMedications' => $medications,
                'medicationText' => implode(', ', $medications)
            ];

            $client = hiv_enrich_client($client);
            $clients[] = $client;
        }

        /* 12 Dec 2026: Medisoft registration details (insurance, address, names...) for "Update patient" */
        hiv_add_medisoft_details($pdo, $clients);

        // Apply in-memory filters for complex criteria
        $filtered = array_values(array_filter($clients, function ($client) use ($q, $status, $medication, $dsdm, $line) {
            if ($status !== 'all' && !in_array($status, ['active', 'exited'])) {
                $statusLabel = strtolower($client['statusLabel'] ?? '');
                $vlStatus = strtolower($client['viralLoadStatus'] ?? '');
                $rawStatus = strtolower($client['status'] ?? '');
                $exitReason = strtolower($client['exitReason'] ?? '');
                if ($status === 'missed' && $statusLabel !== 'missed visit') return false;
                if ($status === 'unsuppressed' && !in_array($vlStatus, ['unsuppressed', 'failed'], true)) return false;
                if ($status === 'ltfu' && strpos($exitReason, 'lost') === false) return false;
                if ($status === 'transfer' && strpos($exitReason, 'transfer') === false) return false;
                if ($status === 'died' && strpos($exitReason, 'died') === false && strpos($exitReason, 'death') === false) return false;
            }

            if ($medication !== '' && $medication !== 'all' && !in_array($medication, $client['currentMedications'] ?? [], true)) return false;
            if ($dsdm !== '' && $dsdm !== 'all' && ($client['dsdmGroup'] ?? '') !== $dsdm) return false;
            if ($line !== '' && $line !== 'all' && ($client['regimenLine'] ?? '') !== $line) return false;
            return true;
        }));

        usort($filtered, fn($a, $b) => strcmp((string) ($a['nextAppointmentDate'] ?? ''), (string) ($b['nextAppointmentDate'] ?? '')));

        HivDatabase::json([
            'ok' => true,
            'generatedAt' => date('d-M-Y H:i'),
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'totalPages' => ceil($total / $perPage)
            ],
            'summary' => hiv_summary($filtered),
            'options' => hiv_options($filtered),
            'clients' => $filtered
        ]);
    }

    public function show()
    {
        $id = trim((string) ($_GET['id'] ?? ''));
        if ($id === '') HivDatabase::fail('Client id is required.');

        require_once __DIR__ . '/../common.php';
        $pdo = hiv_pdo();

        // Query client by patient_code
        $sql = "
            SELECT hp.id, hp.patient_code, hp.national_id, hp.medisoft_patient_id,
                   hp.openmrs_tracnet_id, hp.tracnet_number, hp.full_name, hp.sex, hp.date_of_birth, hp.phone, hp.secondary_phone, hp.relative_name, hp.relative_phone, hp.hiv_positive_test_date,
                   hp.district, hp.sector, hp.cell, hp.village, hp.facility, hp.address, hp.entry_point, hp.diagnosis_date,
                   hp.enrollment_date, hp.registration_date, hp.art_start_date, hp.who_stage, hp.tb_status,
                   hp.pregnancy_status, hp.dsdm_group, hp.regimen_line, hp.regimen,
                   hp.adherence, hp.status, hp.next_appointment_date, hp.last_visit_date,
                   hp.last_refill_date, hp.last_viral_load, hp.last_viral_load_date,
                   hp.next_viral_load_date, hp.chw, hp.treatment_supporter, hp.notes,
                   hp.is_active, hp.created_at, hp.updated_at
            FROM hiv_patients hp
            WHERE hp.patient_code = ? AND hp.is_active = 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            HivDatabase::fail('Client was not found.', 404);
        }

        $hivId = $row['patient_code'];
        $age = '';
        if (!empty($row['date_of_birth'])) {
            $age = (new DateTime($row['date_of_birth']))->diff(new DateTime())->y;
        }

        $medStmt = $pdo->prepare("SELECT medication FROM hiv_patient_medications WHERE patient_id = ?");
        $medStmt->execute([$row['id']]);
        $medications = $medStmt->fetchAll(PDO::FETCH_COLUMN);

        $entryPoint = (string) ($row['entry_point'] ?? '');
        $isOpenmrs = stripos($entryPoint, 'openmrs') !== false || stripos($entryPoint, 'migration') !== false;

        $client = [
            'id' => $hivId,
            'code' => $hivId,
            'patientId' => $hivId,
            'patient_code' => $hivId,
            'clientId' => $hivId,
            'medisoftPatientId' => $row['medisoft_patient_id'],
            'openmrsTracnetId' => $row['openmrs_tracnet_id'] ?? '',
            'tracnet' => $row['openmrs_tracnet_id'] ?? '',
            'tracnetNumber' => $row['tracnet_number'] ?? '',
            'nationalId' => $row['national_id'] ?? '',
            'fullName' => $row['full_name'],
            'clientName' => $row['full_name'],
            'sex' => $row['sex'],
            'dob' => $row['date_of_birth'],
            'age' => $age,
            'phone' => $row['phone'] ?? '',
            'district' => $row['district'] ?? '',
            'facility' => $row['facility'] ?? '',
            'address' => $row['address'] ?? '',
            'entryPoint' => $entryPoint,
            'source' => $isOpenmrs ? 'OpenMRS' : '',
            'diagnosisDate' => $row['diagnosis_date'] ?? '',
            'enrollmentDate' => $row['enrollment_date'] ?? '',
            'registrationDate' => $row['registration_date'] ?? '',
            'artStartDate' => $row['art_start_date'] ?? '',
            'whoStage' => $row['who_stage'] ?? '',
            'tbStatus' => $row['tb_status'] ?? '',
            'pregnancyStatus' => $row['pregnancy_status'] ?? '',
            'dsdmGroup' => $row['dsdm_group'] ?? '',
            'regimenLine' => $row['regimen_line'] ?? '',
            'regimen' => $row['regimen'] ?? '',
            'adherence' => $row['adherence'] ?? '',
            'status' => $row['status'],
            'nextAppointmentDate' => $row['next_appointment_date'] ?? '',
            'lastVisitDate' => $row['last_visit_date'] ?? '',
            'lastRefillDate' => $row['last_refill_date'] ?? '',
            'lastViralLoad' => $row['last_viral_load'] ?? '',
            'lastViralLoadDate' => $row['last_viral_load_date'] ?? '',
            'nextViralLoadDate' => $row['next_viral_load_date'] ?? '',
            'chw' => $row['chw'] ?? '',
            'treatmentSupporter' => $row['treatment_supporter'] ?? '',
            'notes' => $row['notes'] ?? '',
            'currentMedications' => $medications,
            'medicationText' => implode(', ', $medications)
        ];

        $client = hiv_enrich_client($client);

        // Get events
        $events = [];
        $eventStmt = $pdo->prepare("SELECT * FROM hiv_events WHERE patient_id = ? ORDER BY event_date DESC LIMIT 100");
        $eventStmt->execute([$row['id']]);
        while ($eventRow = $eventStmt->fetch(PDO::FETCH_ASSOC)) {
            $events[] = [
                'id' => $eventRow['id'],
                'patientId' => $hivId,
                'type' => $eventRow['type'],
                'date' => $eventRow['event_date'],
                'summary' => $eventRow['summary'],
                'details' => json_decode($eventRow['details'] ?? 'null', true)
            ];
        }

        // Get labs
        $labs = [];
        /* hiv_labs also carries every OpenMRS observation (weight, visit dates,
           WHO stage, ...) - the profile shows laboratory results only, so the
           filter has to run before LIMIT or the observations crowd the labs
           out of the 200-row window. */
        $labParams = [];
        $labWhere = hiv_lab_test_sql('l', $labParams);
        $labStmt = $pdo->prepare("SELECT l.* FROM hiv_labs l WHERE l.patient_id = ?{$labWhere}
            ORDER BY l.result_date DESC, l.request_date DESC LIMIT 200");
        $labStmt->execute(array_merge([$row['id']], $labParams));
        /* One row per date and test; CD4 / CD4 COUNT, the viral load spellings
           and SGPT / creatinine are the same result stored twice, and the
           preferred label of each group is the one kept. */
        $labPick = [];
        $labOrder = [];
        while ($labRow = $labStmt->fetch(PDO::FETCH_ASSOC)) {
            list($labGroup, $labRank, $labLabel) = hiv_lab_label_info($labRow['test_name']);
            $labKey = strtoupper($labGroup) . '|' . ($labRow['result_date'] ?: $labRow['request_date']);
            if (!isset($labPick[$labKey])) {
                $labPick[$labKey] = ['row' => $labRow, 'label' => $labLabel, 'rank' => $labRank];
                $labOrder[] = $labKey;
            } elseif ($labRank < $labPick[$labKey]['rank']
                || (($labPick[$labKey]['row']['result_value'] === null || $labPick[$labKey]['row']['result_value'] === '')
                    && $labRow['result_value'] !== null && $labRow['result_value'] !== '')) {
                $labPick[$labKey] = ['row' => $labRow, 'label' => $labLabel, 'rank' => $labRank];
            }
        }
        foreach ($labOrder as $labKey) {
            $labRow = $labPick[$labKey]['row'];
            $labs[] = [
                'id' => $labRow['id'],
                'clientId' => $hivId,
                'testName' => $labPick[$labKey]['label'],
                'requestDate' => $labRow['request_date'],
                'date' => $labRow['result_date'] ?: $labRow['request_date'],
                'result' => $labRow['result_value'],
                'remarks' => $labRow['remarks'] ?? '',
                'recordedBy' => $labRow['recorded_by'] ?? '',
                'status' => $labRow['status']
            ];
        }

        // Get viral loads
        $viralLoads = [];
        $vlStmt = $pdo->prepare("SELECT * FROM hiv_viral_loads WHERE patient_id = ? ORDER BY test_date DESC LIMIT 20");
        $vlStmt->execute([$row['id']]);
        while ($vlRow = $vlStmt->fetch(PDO::FETCH_ASSOC)) {
            $viralLoads[] = [
                'id' => $vlRow['id'],
                'clientId' => $hivId,
                'date' => $vlRow['test_date'],
                'result' => $vlRow['result_value'],
                'status' => $vlRow['status']
            ];
        }

        HivDatabase::json([
            'ok' => true,
            'client' => $client,
            'events' => $events,
            'labs' => $labs,
            'viralLoads' => $viralLoads
        ]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        /* Do NOT HivDatabase::read() here - loading the whole store (patients +
           labs + events) exceeds the execution/memory limit on large installs
           and the request dies before the JSON response, which is what the
           client-side "JSON.parse: unexpected character" save error was. All
           persistence below goes straight to SQL. The store literal only feeds
           legacy helpers that expect a collections array. */
        $store = ['clients' => [], 'events' => [], 'waitingList' => [], 'audits' => []];

        $familyName = hiv_text($data, 'familyName');
        $givenName = hiv_text($data, 'givenName');
        $fullName = hiv_text($data, 'fullName', hiv_text($data, 'beneficiary', trim($givenName . ' ' . $familyName)));
        if ($fullName === '') HivDatabase::fail('Client name is required.');

        $id = hiv_text($data, 'id');
        $isNew = $id === '';
        
        // Initialize PDO early for Medisoft patient check
        $pdo = HivDatabase::pdo();
        
        // If linked to Medisoft patient, use the Medisoft patient ID directly
        $medisoftPatientId = hiv_text($data, 'medisoftPatientId', hiv_text($data, 'patientId'));
        if ($medisoftPatientId && $isNew) {
          // Check if patient already exists in hiv_patients table
          $checkStmt = $pdo->prepare("SELECT id FROM hiv_patients WHERE medisoft_patient_id = ?");
          $checkStmt->execute([$medisoftPatientId]);
          $existing = $checkStmt->fetch();
          
          if ($existing) {
            // Patient already exists - allow re-orientation, don't fail
            // Just update the existing record with new orientation data
            $id = (string)$medisoftPatientId;
            $isNew = false; // Treat as update instead of insert
          } else {
            // Use Medisoft patient ID as the HIV client ID (no prefix)
            $id = (string)$medisoftPatientId;
          }
        } elseif ($isNew) {
          $id = hiv_next_sql_id('HIV', 'hiv_patients', 'patient_code');
        }

        $patientCode = hiv_text($data, 'patient_code', hiv_text($data, 'patientId', hiv_text($data, 'code')));
        $nationalId = hiv_text($data, 'national_id', hiv_text($data, 'nationalId', hiv_text($data, 'nida')));
        $nationalIdForDuplicateCheck = $nationalId;
        if (!$isNew) {
            $existingRec = hiv_load_client_record($id);
            if ($existingRec) {
                $existingNationalId = trim((string) ($existingRec['nationalId'] ?? ''));
                if ($existingNationalId !== '' && strcasecmp($existingNationalId, trim($nationalId)) === 0) {
                    $nationalIdForDuplicateCheck = '';
                }
            }
        }
        /* Duplicate check straight against hiv_patients - the old code scanned
           the entire store in memory for this. */
        $duplicate = null;
        {
            $dupConds = [];
            $dupParams = [];
            if ($patientCode !== '') {
                $dupConds[] = 'patient_code = ?';
                $dupParams[] = $patientCode;
            }
            if ($nationalIdForDuplicateCheck !== '') {
                $dupConds[] = 'national_id = ?';
                $dupParams[] = $nationalIdForDuplicateCheck;
            }
            if ($dupConds) {
                $dupSql = 'SELECT patient_code, national_id FROM hiv_patients WHERE is_active = 1 AND (' . implode(' OR ', $dupConds) . ')';
                if (!$isNew) {
                    $dupSql .= ' AND patient_code <> ?';
                    $dupParams[] = $id;
                }
                $dupSql .= ' LIMIT 1';
                $dupStmt = $pdo->prepare($dupSql);
                $dupStmt->execute($dupParams);
                if ($dupRow = $dupStmt->fetch(PDO::FETCH_ASSOC)) {
                    if ($patientCode !== '' && strcasecmp((string) $dupRow['patient_code'], $patientCode) === 0) {
                        $duplicate = 'patient_code';
                    } else {
                        $duplicate = 'national_id';
                    }
                }
            }
        }
        if ($duplicate) HivDatabase::fail('Duplicate client: ' . $duplicate . ' already exists.', 409);
        
        // If linked to Medisoft, use Medisoft patient code instead of generating HIV- prefix
        if ($medisoftPatientId && $isNew) {
          $code = $medisoftPatientId; // Use Medisoft patient ID as code
        } else {
          $code = hiv_text($data, 'code', $patientCode ?: hiv_get_facility_code() . '-' . substr($id, 4));
        }
        $rawDob = trim((string) ($data['dob'] ?? ''));
        $dobDay = hiv_text($data, 'dobDay', hiv_text($data, 'dob_day'));
        $dobMonth = hiv_text($data, 'dobMonth', hiv_text($data, 'dob_month'));
        $dobYear = hiv_text($data, 'dobYear', hiv_text($data, 'dob_year'));
        if ($rawDob === '' && $dobDay !== '' && $dobMonth !== '' && $dobYear !== '' && checkdate((int) $dobMonth, (int) $dobDay, (int) $dobYear)) {
            $rawDob = sprintf('%04d-%02d-%02d', (int) $dobYear, (int) $dobMonth, (int) $dobDay);
        }
        $registryAge = hiv_text($data, 'registryAge');
        $registrationDate = hiv_date($data['registrationDate'] ?? ($data['date'] ?? null), hiv_today());
        $service = hiv_text($data, 'service', hiv_text($data, 'serviceName', hiv_text($data, 'entryPoint', 'HIV Testing & Counselling')));
        $serviceId = hiv_text($data, 'serviceId', hiv_text($data, 'service_id'));
        $chef = hiv_text($data, 'chef', hiv_text($data, 'chefHouseholdName'));
        $flag = function ($key) use ($data) {
            $value = strtolower(trim((string) ($data[$key] ?? '')));
            return in_array($value, ['1', 'true', 'on', 'yes'], true) ? 1 : 0;
        };

        $client = [
            'id' => $id,
            'code' => $code,
            'patientId' => $patientCode,
            'medisoftPatientId' => $medisoftPatientId, // Link to Medisoft patient
            'documentType' => hiv_text($data, 'documentType'),
            'nationalId' => $nationalId,
            'nida' => $nationalId,
            'upid' => hiv_text($data, 'upid'),
            'cbhiNida' => hiv_text($data, 'cbhiNida', hiv_text($data, 'cbhi_nida')),
            'registrationDate' => $registrationDate,
            'date' => $registrationDate,
            'dobDay' => $dobDay,
            'dobMonth' => $dobMonth,
            'dobYear' => $dobYear,
            'familyName' => $familyName,
            'givenName' => $givenName,
            'beneficiary' => $fullName,
            'fullName' => $fullName,
            'sex' => hiv_text($data, 'sex', 'Female'),
            'dob' => $rawDob !== '' ? hiv_date($rawDob) : ($registryAge !== '' ? '' : '1990-01-01'),
            'phone' => hiv_text($data, 'phone'),
            'secondaryPhone' => hiv_text($data, 'secondaryPhone'),
            'relativeName' => hiv_text($data, 'relativeName'),
            'relativePhone' => hiv_text($data, 'relativePhone'),
            'hivPositiveTestDate' => trim((string) ($data['hivPositiveTestDate'] ?? '')) !== '' ? hiv_date($data['hivPositiveTestDate']) : '',
            'insurance' => hiv_text($data, 'insurance'),
            'identifier' => hiv_text($data, 'identifier'),
            'member' => hiv_text($data, 'member'),
            'chef' => $chef,
            'chefHouseholdName' => $chef,
            'registryAge' => $registryAge,
            'zone' => hiv_text($data, 'zone'),
            'disability' => $flag('disability'),
            'prisoner' => $flag('prisoner'),
            'district' => hiv_text($data, 'district', 'Gasabo'),
            'sector' => hiv_text($data, 'sector'),
            'cell' => hiv_text($data, 'cell'),
            'village' => hiv_text($data, 'village'),
            'facility' => hiv_text($data, 'facility', 'Kinyinya HC'),
            'address' => hiv_text($data, 'address'),
            'percentage' => hiv_text($data, 'percentage'),
            'station' => hiv_text($data, 'station'),
            'service' => $service,
            'serviceId' => $serviceId,
            'insuranceNumber' => hiv_text($data, 'insuranceNumber'),
            'serie' => hiv_text($data, 'serie'),
            'adherent' => hiv_text($data, 'adherent'),
            'departement' => hiv_text($data, 'departement'),
            'marital' => hiv_text($data, 'marital'),
            'fatherName' => hiv_text($data, 'fatherName'),
            'motherName' => hiv_text($data, 'motherName'),
            'guardianName' => hiv_text($data, 'guardianName'),
            'spouse' => hiv_text($data, 'spouse'),
            'entryPoint' => hiv_text($data, 'entryPoint', $service),
            'diagnosisDate' => trim((string) ($data['diagnosisDate'] ?? '')) !== '' ? hiv_date($data['diagnosisDate']) : '',
            'enrollmentDate' => hiv_date($data['enrollmentDate'] ?? null),
            'registrationDate' => hiv_date($data['registrationDate'] ?? null),
            'tracnetNumber' => hiv_text($data, 'tracnetNumber'),
            'treatmentSupporter' => hiv_text($data, 'treatmentSupporter'),
            'status' => hiv_text($data, 'status', 'active'),
            'nextAppointmentDate' => hiv_date($data['nextAppointmentDate'] ?? null, hiv_plus_days(hiv_today(), 30)),
            'nextViralLoadDate' => hiv_date($data['nextViralLoadDate'] ?? null, hiv_plus_days(hiv_today(), 180)),
            'notes' => hiv_text($data, 'notes')
        ];

        /* 12 Dec 2026: for MUSA (CBHI) the Head of Household Identifier is the insurance / card number.
           When the card number comes empty, take the identifier (saved to hiv_patients and clients.insurance_code). */
        if (in_array(strtolower((string) $client['insurance']), ['musa', 'cbhi'], true)
            && trim((string) $client['insuranceNumber']) === '' && trim((string) $client['identifier']) !== '') {
            $client['insuranceNumber'] = trim((string) $client['identifier']);
        }

        if (isset($data['dsdmGroup'])) $client['dsdmGroup'] = hiv_text($data, 'dsdmGroup');
        if (isset($data['regimenLine'])) $client['regimenLine'] = hiv_text($data, 'regimenLine');
        /* 13 Dec 2026: "Medication start date (ART Start Date)" of Edit Clinical Information was sent but never put
           into the record, so hiv_patients.art_start_date stayed empty. An empty value keeps the saved date. */
        if (isset($data['artStartDate']) && trim((string) $data['artStartDate']) !== '') $client['artStartDate'] = hiv_text($data, 'artStartDate');
        if (isset($data['currentMedications'])) {
            $client['currentMedications'] = is_array($data['currentMedications']) ? $data['currentMedications'] : array_map('trim', explode(',', $data['currentMedications']));
            $client['currentMedications'] = array_filter($client['currentMedications']);
        }

        if ($isNew && !empty($nationalId)) {
            $stmt = $pdo->prepare("SELECT client_id, beneficiary FROM clients WHERE nida = ? LIMIT 1");
            $stmt->execute([$nationalId]);
            if ($row = $stmt->fetch()) {
                 HivDatabase::fail('Duplicate client: Medisoft client ' . $row['beneficiary'] . ' with this NIDA already exists. Please use the Existing tab to import or select them.', 409);
            }
        }

        // If linked to Medisoft patient, insert directly into hiv_patients table
        if ($medisoftPatientId && $isNew) {
            try {
                $insertStmt = $pdo->prepare("
                    INSERT INTO hiv_patients (
                        patient_code,
                        national_id,
                        medisoft_patient_id,
                        full_name,
                        sex,
                        date_of_birth,
                        phone,
                        district,
                        sector,
                        cell,
                        village,
                        facility,
                        address,
                        entry_point,
                        diagnosis_date,
                        enrollment_date,
                        registration_date,
                        tracnet_number,
                        treatment_supporter,
                        status,
                        is_active,
                        created_at,
                        updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 1, NOW(), NOW())
                ");
                $insertStmt->execute([
                    $id, // Use Medisoft patient ID as patient_code
                    $nationalId,
                    $medisoftPatientId,
                    $fullName,
                    $client['sex'],
                    $rawDob ?: '1990-01-01',
                    $client['phone'],
                    $client['district'],
                    $client['sector'],
                    $client['cell'],
                    $client['village'],
                    $client['facility'],
                    $client['address'],
                    $client['entryPoint'],
                    $client['diagnosisDate'] ?: null,
                    $client['enrollmentDate'] ?: null,
                    $client['registrationDate'] ?: null,
                    $client['tracnetNumber'] ?: null,
                    $client['treatmentSupporter']
                ]);

                $sendToWaitingService = hiv_text($data, 'sendToWaitingService');
                $sendToWaitingServiceId = $data['sendToWaitingServiceId'] ?? $data['serviceId'] ?? $data['service_id'] ?? null;
                $serviceIdForTs = $sendToWaitingServiceId !== null && $sendToWaitingServiceId !== ''
                    ? (int) $sendToWaitingServiceId
                    : 0;
                if ($serviceIdForTs <= 0 && $sendToWaitingService !== '') {
                    $stmtService = $pdo->prepare('SELECT id FROM services WHERE service = ? LIMIT 1');
                    $stmtService->execute([$sendToWaitingService]);
                    $serviceIdForTs = (int) ($stmtService->fetchColumn() ?: 0);
                }

                if ($serviceIdForTs > 0) {
                    $stmtService = $pdo->prepare('SELECT service FROM services WHERE id = ? LIMIT 1');
                    $stmtService->execute([$serviceIdForTs]);
                    $serviceName = $stmtService->fetchColumn();
                    if ($serviceName !== false) {
                        $stmtQueued = $pdo->prepare('SELECT 1 FROM clientts WHERE client_id = ? AND service_id = ? AND date = CURDATE() AND discharge = 0 LIMIT 1');
                        $stmtQueued->execute([$medisoftPatientId, $serviceIdForTs]);
                        if (!$stmtQueued->fetchColumn()) {
                            $stmtToken = $pdo->prepare('SELECT MAX(token) FROM clientts WHERE date = CURDATE() AND service_id = ?');
                            $stmtToken->execute([$serviceIdForTs]);
                            $nextToken = ((int) $stmtToken->fetchColumn()) + 1;

                            $stmtQueue = $pdo->prepare('INSERT INTO clientts (client_id, service_id, token, date, time, user_id) VALUES (?, ?, ?, CURDATE(), NOW(), 1)');
                            $stmtQueue->execute([$medisoftPatientId, $serviceIdForTs, $nextToken]);
                        }
                    }
                }

                // UPID must land in upid_patients - the registry-linked table every
                // queue and lookup joins on - not just hivcare_clients_extra.
                hiv_sync_upid_patient($pdo, (int) $medisoftPatientId, (string) ($client['upid'] ?? ''),
                    (string) ($client['documentType'] ?? ''), (string) ($client['nationalId'] ?? ''));

                hiv_save_event([
                    'clientId' => $id,
                    'type' => 'registration',
                    'date' => $client['enrollmentDate'] ?? hiv_today(),
                    'summary' => 'Client registered for HIV care and treatment',
                    'details' => ['entryPoint' => $client['entryPoint'] ?? '', 'service' => $data['sendToWaitingService'] ?? '']
                ]);
                hiv_register_workflow_record(
                    'adult-hiv-enrollment',
                    (string) $id,
                    ($client['enrollmentDate'] ?? '') !== '' ? $client['enrollmentDate'] : hiv_today(),
                    'completed',
                    'HIV Enrollment: ' . $client['fullName'],
                    [
                        'entryPoint' => $client['entryPoint'] ?? '',
                        'enrollmentDate' => $client['enrollmentDate'] ?? '',
                        'clientStatus' => 'Nouvellement diagnostiqué / Newly Diagnosed'
                    ],
                    $client['fullName']
                );

                HivDatabase::json([
                    'ok' => true,
                    'generatedAt' => date('d-M-Y H:i'),
                    'client' => $client
                ]);
                return;
            } catch (Exception $e) {
                HivDatabase::fail('Failed to create HIV Care record: ' . $e->getMessage());
            }
        }

        if ($isNew) {
            try {
                // INSERT INTO Medisoft clients
                $sql = "INSERT INTO clients (district, section, sector, cellule, nida, insurance, insurance_code, num_affiliation, categorie, famille, chef, beneficiary, serie, adherent, department_aff, age, sex, tel, police, date, mois, time, user, village, cache, prisoner, disability, online) 
                        VALUES (:district, :section, :sector, :cellule, :nida, :insurance, :insurance_code, :num_affiliation, :categorie, :famille, :chef, :beneficiary, :serie, :adherent, :department_aff, :age, :sex, :tel, :police, :date, :mois, NOW(), :user, :village, :cache, :prisoner, :disability, :online)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'district' => $client['district'] ?? '',
                    'section' => '',
                    'sector' => (!empty($client['sector'])) ? (int)$client['sector'] : null,
                    'cellule' => $client['cell'] ?? '',
                    'nida' => $client['nationalId'] ?? '',
                    'insurance' => $client['insurance'] ?? '',
                    'insurance_code' => $client['insuranceNumber'] ?? '',
                    'num_affiliation' => '',
                    'categorie' => '',
                    'famille' => '',
                    'chef' => $client['chef'] ?? '',
                    'beneficiary' => $client['fullName'],
                    'serie' => $client['serie'] ?? '',
                    'adherent' => $client['adherent'] ?? '',
                    'department_aff' => $client['departement'] ?? '',
                    'age' => (!empty($client['dob'])) ? $client['dob'] : null,
                    'sex' => (strtoupper(substr($client['sex'] ?? '', 0, 1)) === 'M') ? 'M' : 'F',
                    'tel' => $client['phone'] ?? '',
                    'police' => '',
                    'date' => date('Y-m-d'),
                    'mois' => date('F'),
                    'user' => 'HIV Care',
                    'village' => $client['village'] ?? '',
                    'cache' => 0,
                    'prisoner' => !empty($client['prisoner']) ? 1 : 0,
                    'disability' => !empty($client['disability']) ? 1 : 0,
                    'online' => 1
                ]);
                
                $medisoftId = $pdo->lastInsertId();
                $id = 'HIV-' . str_pad($medisoftId, 4, '0', STR_PAD_LEFT);
                $client['id'] = $id;
                if (empty($client['code'])) $client['code'] = hiv_get_facility_code() . '-' . str_pad($medisoftId, 4, '0', STR_PAD_LEFT);
                $client['patientId'] = $client['code'];
                
                // INSERT INTO hivcare_clients_extra
                $sqlExtra = "INSERT INTO hivcare_clients_extra (client_id, patient_id, patient_code, national_id, cbhi_nida, upid, marital_status, father_name, mother_name, guardian_name, spouse, status, next_appointment_date, next_viral_load_date, entry_point, enrollment_date, diagnosis_date, dsdm_group, regimen_line, current_medications, notes, treatment_supporter)
                             VALUES (:client_id, :patient_id, :patient_code, :national_id, :cbhi_nida, :upid, :marital_status, :father_name, :mother_name, :guardian_name, :spouse, :status, :next_appointment_date, :next_viral_load_date, :entry_point, :enrollment_date, :diagnosis_date, :dsdm_group, :regimen_line, :current_medications, :notes, :treatment_supporter)";
                
                $stmtExtra = $pdo->prepare($sqlExtra);
                $stmtExtra->execute([
                    'client_id' => $medisoftId,
                    'patient_id' => $medisoftId,
                    'patient_code' => $client['code'],
                    'national_id' => $client['nationalId'],
                    'cbhi_nida' => $client['cbhiNida'],
                    'upid' => $client['upid'],
                    'marital_status' => $client['marital'] ?? '',
                    'father_name' => $client['fatherName'] ?? '',
                    'mother_name' => $client['motherName'] ?? '',
                    'guardian_name' => $client['guardianName'] ?? '',
                    'spouse' => $client['spouse'] ?? '',
                    'status' => $client['status'] ?? 'active',
                    'next_appointment_date' => ($client['nextAppointmentDate'] ?? '') !== '' ? $client['nextAppointmentDate'] : null,
                    'next_viral_load_date' => ($client['nextViralLoadDate'] ?? '') !== '' ? $client['nextViralLoadDate'] : null,
                    'entry_point' => $client['entryPoint'] ?? '',
                    'enrollment_date' => ($client['enrollmentDate'] ?? '') !== '' ? $client['enrollmentDate'] : null,
                    'diagnosis_date' => ($client['diagnosisDate'] ?? '') !== '' ? $client['diagnosisDate'] : null,
                    'dsdm_group' => $client['dsdmGroup'] ?? '',
                    'regimen_line' => $client['regimenLine'] ?? '',
                    'current_medications' => implode(', ', $client['currentMedications'] ?? []),
                    'notes' => $client['notes'] ?? '',
                    'treatment_supporter' => $client['treatmentSupporter'] ?? ''
                ]);
            } catch (PDOException $e) {
                HivDatabase::fail('Database insert failed: ' . $e->getMessage(), 500);
            }

            /* hiv_patients is the authoritative client list the module reads -
               without this the newly registered client was invisible in HIV
               Care (only clients/hivcare_clients_extra were written). */
            try {
                $client['medisoftPatientId'] = (string) $medisoftId;
                hiv_save_client($client);
            } catch (Throwable $e) {
                HivDatabase::fail('Failed to create the HIV Care record: ' . $e->getMessage(), 500);
            }


            hiv_save_event([
                'clientId' => $client['patientId'] ?: $id,
                'type' => 'registration',
                'date' => $client['enrollmentDate'] ?? hiv_today(),
                'summary' => 'Client registered for HIV care and treatment',
                'details' => ['entryPoint' => $client['entryPoint'] ?? '', 'service' => $data['sendToWaitingService'] ?? '']
            ]);
            /* HIV Enrollment register reads workflow records - mirror the intake. */
            hiv_register_workflow_record(
                'adult-hiv-enrollment',
                $client['code'] ?: $id,
                ($client['enrollmentDate'] ?? '') !== '' ? $client['enrollmentDate'] : hiv_today(),
                'completed',
                'HIV Enrollment: ' . $client['fullName'],
                [
                    'entryPoint' => $client['entryPoint'] ?? '',
                    'enrollmentDate' => $client['enrollmentDate'] ?? '',
                    'clientStatus' => 'Nouvellement diagnostiqué / Newly Diagnosed'
                ],
                $client['fullName']
            );
            HivDatabase::audit($store, 'Create Client', [
                'patient' => $client['fullName'],
                'patientId' => $client['patientId'] ?: $client['code'],
                'nationalId' => $client['nationalId'],
                'entryPoint' => $client['entryPoint'] ?? '',
                'service' => $data['sendToWaitingService'] ?? ''
            ], $id);
        } else {
            // Updating existing client
            $medisoftId = (int) ($client['medisoftPatientId'] ?? 0);
            if ($medisoftId > 0) {
                try {
                    $sqlUpdate = "UPDATE clients SET district=:district, sector=:sector, cellule=:cellule, nida=:nida, insurance=:insurance, insurance_code=:insurance_code, chef=:chef, beneficiary=:beneficiary, sex=:sex, tel=:tel, village=:village, prisoner=:prisoner, disability=:disability, age=:age, adherent=:adherent, serie=:serie, department_aff=:department_aff WHERE client_id=:client_id";
                    $stmt = $pdo->prepare($sqlUpdate);
                    $stmt->execute([
                        'district' => $client['district'] ?? '',
                        'sector' => (!empty($client['sector'])) ? (int)$client['sector'] : null,
                        'cellule' => $client['cell'] ?? '',
                        'nida' => $client['nationalId'] ?? '',
                        'insurance' => $client['insurance'] ?? '',
                        'insurance_code' => $client['insuranceNumber'] ?? '',
                        'chef' => $client['chef'] ?? '',
                        'beneficiary' => $client['fullName'],
                        'sex' => (strtoupper(substr($client['sex'] ?? '', 0, 1)) === 'M') ? 'M' : 'F',
                        'tel' => $client['phone'] ?? '',
                        'village' => $client['village'] ?? '',
                        'prisoner' => !empty($client['prisoner']) ? 1 : 0,
                        'disability' => !empty($client['disability']) ? 1 : 0,
                        'age' => (!empty($client['dob'])) ? $client['dob'] : null,
                        'adherent' => $client['adherent'] ?? '',
                        'serie' => $client['serie'] ?? '',
                        'department_aff' => $client['departement'] ?? '',
                        'client_id' => $medisoftId
                    ]);

                } catch (PDOException $e) {
                    HivDatabase::fail('Database update failed: ' . $e->getMessage(), 500);
                }
            }
            /* hiv_patients is the authoritative store for the clinical fields the
               Edit modal writes (dsdm_group, regimen_line, medications, phones,
               relatives, diagnosis/enrollment/hiv-positive-test dates). Updating
               only the Medisoft `clients` row silently dropped them. */
            try {
                hiv_save_client($client);
            } catch (Throwable $e) {
                HivDatabase::fail('Failed to update the HIV Care record: ' . $e->getMessage(), 500);
            }
        }

        // Add to waiting list if sendToWaitingService parameter is passed
        $sendToWaitingService = hiv_text($data, 'sendToWaitingService');
        $sendToWaitingServiceId = $data['sendToWaitingServiceId'] ?? null;
        if ($sendToWaitingService !== '' || ($sendToWaitingServiceId !== null && $sendToWaitingServiceId !== '')) {
            $medisoftIdForWaitlist = (int) ($client['medisoftPatientId'] ?? ($isNew ? $medisoftId : 0));
            $stmtPatientExists = $pdo->prepare('SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1');
            $stmtPatientExists->execute([$medisoftIdForWaitlist]);
            $validPatientRow = $medisoftIdForWaitlist > 0 ? $stmtPatientExists->fetchColumn() : false;

            $serviceIdForTs = null;
            if ($sendToWaitingServiceId !== null && $sendToWaitingServiceId !== '') {
                $serviceIdForTs = (int) $sendToWaitingServiceId;
                if ($serviceIdForTs <= 0) {
                    $serviceIdForTs = null;
                }
            }

            if ($serviceIdForTs === null && $sendToWaitingService !== '') {
                $stmtService = $pdo->prepare('SELECT id FROM services WHERE service = ? OR service LIKE ? LIMIT 1');
                $stmtService->execute([$sendToWaitingService, $sendToWaitingService]);
                $serviceRow = $stmtService->fetch();
                if ($serviceRow) {
                    $serviceIdForTs = (int) $serviceRow['id'];
                }
            }

            if ($validPatientRow && $serviceIdForTs !== null && $serviceIdForTs > 0) {
                // Validate the service actually exists before inserting into clientts.
                $stmtServiceValidate = $pdo->prepare('SELECT id FROM services WHERE id = ? LIMIT 1');
                $stmtServiceValidate->execute([$serviceIdForTs]);
                $validServiceRow = $stmtServiceValidate->fetch();

                if ($validServiceRow) {
                    $stmtToken = $pdo->prepare('SELECT MAX(token) as max_t FROM clientts WHERE date = CURDATE() AND service_id = ?');
                    $stmtToken->execute([$serviceIdForTs]);
                    $tokenRow = $stmtToken->fetch();
                    $nextToken = ($tokenRow && $tokenRow['max_t']) ? ((int)$tokenRow['max_t'] + 1) : 1;

                    $sqlTs = "INSERT INTO clientts (client_id, service_id, token, date, time, user_id) VALUES (:client_id, :service_id, :token, CURDATE(), NOW(), 1)";
                    $stmtTs = $pdo->prepare($sqlTs);
                    $stmtTs->execute([
                        'client_id' => $medisoftIdForWaitlist,
                        'service_id' => $serviceIdForTs,
                        'token' => $nextToken
                    ]);

                    $store['waitingList'][] = [
                        'id' => hiv_next_id('WLT', $store['waitingList']),
                        'clientId' => $id,
                        'clientName' => $client['fullName'],
                        'patientId' => $client['patientId'] ?: $client['code'],
                        'code' => $client['code'],
                        'nationalId' => $client['nationalId'],
                        'nida' => $client['nationalId'],
                        'upid' => $client['upid'],
                        'sex' => $client['sex'],
                        'age' => hiv_age($client['dob']),
                        'phone' => $client['phone'],
                        'service' => $sendToWaitingService !== '' ? $sendToWaitingService : ($validServiceRow['service'] ?? 'Selected service'),
                        'queuedDate' => hiv_today(),
                        'createdAt' => date('Y-m-d H:i:s'),
                        'status' => 'Waiting',
                        'notes' => 'Queued from Medisoft Registry'
                    ];
                }
            }
        }
        
        // UPID -> upid_patients for every registration/update path that has a
        // resolvable patients.patient_id (medisoft-linked, or matched by NIDA).
        $upidPatientId = (int) ($client['medisoftPatientId'] ?? 0);
        if ($upidPatientId <= 0 && trim((string) ($client['nationalId'] ?? '')) !== '') {
            try {
                $upidPatientId = (int) $pdo->query('SELECT patient_id FROM patients WHERE nida = ' . $pdo->quote(trim((string) $client['nationalId'])) . ' LIMIT 1')->fetchColumn();
            } catch (Throwable $e) {}
        }
        hiv_sync_upid_patient($pdo, $upidPatientId, (string) ($client['upid'] ?? ''),
            (string) ($client['documentType'] ?? ''), (string) ($client['nationalId'] ?? ''));

        $responseClient = hiv_enrich_client($client);
        $responseClient['code'] = $responseClient['code'] ?: ($responseClient['patientId'] ?: hiv_get_facility_code() . '-' . substr((string) $responseClient['id'], 4));
        $responseClient['patientId'] = $responseClient['patientId'] ?: $responseClient['code'];
        HivDatabase::json([
            'ok' => true,
            'generatedAt' => date('d-M-Y H:i'),
            'client' => $responseClient
        ]);
    }

    public function delete()
    {
        $data = HivDatabase::input();
        $id = hiv_text($data, 'id');
        if ($id === '') HivDatabase::fail('Client id is required.');

        $store = HivDatabase::read();
        $index = HivDatabase::findClientIndex($store, $id);
        if ($index < 0) HivDatabase::fail('Client was not found.', 404);

        array_splice($store['clients'], $index, 1);
        HivDatabase::audit($store, 'Delete Client', ['patientId' => $id], $id);
        HivDatabase::json(['ok' => true, 'generatedAt' => date('d-M-Y H:i')]);
    }

    /* 12 Dec 2026: is this person already in the database? Used by the registration form as soon as the
       NIDA / member is chosen, to tell the user before saving. Read-only.
       GET clients/exists?nida=...  -> { medisoft: {...}|null, hiv: {...}|null } */
    public function exists()
    {
        /* household mode: GET clients/exists?identifier=<head of household / card>&nidas=<nida,nida,...>
           -> { household: [ {nida, patientId, name, registered, hivCode, hivStatus} ... ] }
           every patient of that household (card number / CBHI family) or with one of the members' NIDAs */
        if (isset($_GET['identifier']) || isset($_GET['nidas'])) {
            $this->householdExists();
            return;
        }
        $nida = trim((string) ($_GET['nida'] ?? ''));
        if ($nida === '' || strlen($nida) < 6) hiv_json(['medisoft' => null, 'hiv' => null]);
        $pdo = HivDatabase::pdo();
        $medisoft = null;
        $hiv = null;
        try {
            $st = $pdo->prepare('SELECT patient_id, beneficiary, created_at FROM patients WHERE nida = ? LIMIT 1');
            $st->execute([$nida]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $st = $pdo->prepare('SELECT p.patient_id, p.beneficiary, p.created_at FROM upid_patients u
                                     JOIN patients p ON p.patient_id = u.patient_id WHERE u.document_number = ? LIMIT 1');
                $st->execute([$nida]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
            }
            if ($row) {
                $medisoft = ['patientId' => (string) $row['patient_id'], 'name' => (string) $row['beneficiary'],
                             'registered' => substr((string) $row['created_at'], 0, 10)];
            }
        } catch (Throwable $e) {
        }
        try {
            $st = $pdo->prepare('SELECT patient_code, full_name, status FROM hiv_patients WHERE national_id = ? AND is_active = 1 LIMIT 1');
            $st->execute([$nida]);
            if ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                $hiv = ['code' => (string) $row['patient_code'], 'name' => (string) $row['full_name'], 'status' => (string) $row['status']];
            }
        } catch (Throwable $e) {
        }
        hiv_json(['medisoft' => $medisoft, 'hiv' => $hiv]);
    }

    private function householdExists()
    {
        $identifier = trim((string) ($_GET['identifier'] ?? ''));
        $nidas = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($_GET['nidas'] ?? ''))),
            fn($n) => strlen($n) >= 6)));
        $nidas = array_slice($nidas, 0, 40);
        $pdo = HivDatabase::pdo();
        $found = [];
        try {
            $conds = [];
            $params = [];
            if (strlen($identifier) >= 6) {
                $conds[] = 'p.insurance_code = ?';
                $params[] = $identifier;
                $conds[] = 'p.famille = ?';
                $params[] = $identifier;
            }
            if ($nidas) {
                $conds[] = 'p.nida IN (' . implode(',', array_fill(0, count($nidas), '?')) . ')';
                array_push($params, ...$nidas);
            }
            if ($conds) {
                $st = $pdo->prepare('SELECT p.patient_id, p.nida, p.beneficiary, p.created_at FROM patients p WHERE ' . implode(' OR ', $conds) . ' ORDER BY p.patient_id LIMIT 50');
                $st->execute($params);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $found[(string) $r['patient_id']] = ['nida' => (string) $r['nida'], 'patientId' => (string) $r['patient_id'],
                        'name' => (string) $r['beneficiary'], 'registered' => substr((string) $r['created_at'], 0, 10), 'hivCode' => '', 'hivStatus' => ''];
                }
            }
            if ($found) {
                $keys = array_keys($found);
                $nidaList = array_values(array_filter(array_column($found, 'nida')));
                $sql = 'SELECT patient_code, national_id, medisoft_patient_id, status FROM hiv_patients WHERE is_active = 1 AND (medisoft_patient_id IN ('
                     . implode(',', array_fill(0, count($keys), '?')) . ')'
                     . ($nidaList ? ' OR national_id IN (' . implode(',', array_fill(0, count($nidaList), '?')) . ')' : '') . ')';
                $st = $pdo->prepare($sql);
                $st->execute(array_merge($keys, $nidaList));
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $h) {
                    foreach ($found as $pid => $f) {
                        if ((string) $h['medisoft_patient_id'] === (string) $pid || ($f['nida'] !== '' && $f['nida'] === (string) $h['national_id'])) {
                            $found[$pid]['hivCode'] = (string) $h['patient_code'];
                            $found[$pid]['hivStatus'] = (string) $h['status'];
                        }
                    }
                }
            }
        } catch (Throwable $e) {
        }
        hiv_json(['household' => array_values($found)]);
    }

    public function duplicates()
    {
        $store = HivDatabase::read();
        $clients = $store['clients'] ?? [];
        $byCode = [];
        $byNida = [];
        $byUpid = [];

        foreach ($clients as $c) {
            $code = $c['patientId'] ?? $c['code'] ?? '';
            $nida = $c['nationalId'] ?? $c['nida'] ?? '';
            $upid = $c['upid'] ?? '';

            if ($code !== '') {
                if (!isset($byCode[$code])) $byCode[$code] = [];
                $byCode[$code][] = $c;
            }
            if ($nida !== '') {
                if (!isset($byNida[$nida])) $byNida[$nida] = [];
                $byNida[$nida][] = $c;
            }
            if ($upid !== '') {
                if (!isset($byUpid[$upid])) $byUpid[$upid] = [];
                $byUpid[$upid][] = $c;
            }
        }

        $duplicates = [];
        foreach ($byCode as $code => $arr) {
            if (count($arr) > 1) $duplicates = array_merge($duplicates, $arr);
        }
        foreach ($byNida as $nida => $arr) {
            if (count($arr) > 1) $duplicates = array_merge($duplicates, $arr);
        }
        foreach ($byUpid as $upid => $arr) {
            if (count($arr) > 1) $duplicates = array_merge($duplicates, $arr);
        }

        HivDatabase::json([
            'ok' => true,
            'generatedAt' => date('d-M-Y H:i'),
            'duplicates' => array_values(array_map('hiv_enrich_client', $duplicates))
        ]);
    }

    public function merge()
    {
        $data = HivDatabase::input();
        $keepId = hiv_text($data, 'keepId');
        $removeId = hiv_text($data, 'removeId');
        if ($keepId === '' || $removeId === '') HivDatabase::fail('Both keepId and removeId are required.');
        if ($keepId === $removeId) HivDatabase::fail('keepId and removeId cannot be the same.');

        $store = HivDatabase::read();
        $keepIndex = HivDatabase::findClientIndex($store, $keepId);
        $removeIndex = HivDatabase::findClientIndex($store, $removeId);
        if ($keepIndex < 0) HivDatabase::fail('Client to keep was not found.', 404);
        if ($removeIndex < 0) HivDatabase::fail('Client to remove was not found.', 404);

        $keepClient = $store['clients'][$keepIndex];
        $removeClient = $store['clients'][$removeIndex];

        $keepClient['mergedFrom'] = $keepClient['mergedFrom'] ?? [];
        $keepClient['mergedFrom'][] = [
            'id' => $removeClient['id'],
            'patientId' => $removeClient['patientId'] ?? $removeClient['code'],
            'fullName' => $removeClient['fullName'],
            'mergedAt' => date('d M Y, H:i')
        ];

        array_splice($store['clients'], $removeIndex, 1);
        $store['clients'][$keepIndex] = $keepClient;

        HivDatabase::audit($store, 'Merge Clients', [
            'keepPatientId' => $keepId,
            'removePatientId' => $removeId,
            'keepName' => $keepClient['fullName'],
            'removeName' => $removeClient['fullName']
        ], $keepId);

        HivDatabase::json([
            'ok' => true,
            'generatedAt' => date('d-M-Y H:i'),
            'client' => hiv_enrich_client($keepClient)
        ]);
    }
}
