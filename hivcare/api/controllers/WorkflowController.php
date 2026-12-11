<?php

class WorkflowController
{
    public function index()
    {
        /* Records live in hivcare_workflow_records; enrich only needs a light
           client map - loading the full store (labs/events) per request was
           the main cost for Registers and the workflow lists. */
        $store = ['clients' => []];
        try {
            foreach (HivDatabase::pdo()->query(
                "SELECT patient_code, full_name, sex, date_of_birth, openmrs_tracnet_id, national_id, medisoft_patient_id FROM hiv_patients WHERE is_active = 1"
            )->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $store['clients'][] = [
                    'id' => $c['patient_code'], 'code' => $c['patient_code'],
                    'patientId' => $c['patient_code'], 'fullName' => $c['full_name'],
                    'sex' => $c['sex'], 'dob' => $c['date_of_birth'],
                    'openmrsTracnetId' => $c['openmrs_tracnet_id'], 'nationalId' => $c['national_id'],
                    'medisoftPatientId' => $c['medisoft_patient_id'],
                ];
            }
        } catch (Throwable $e) {
            error_log('Workflow client map failed: ' . $e->getMessage());
        }
        $type = hiv_text($_GET, 'type');
        if ($type !== '' && !hiv_workflow_definition($type)) {
            HivDatabase::fail('Unsupported workflow type.', 404);
        }

        $records = array_values(array_filter($store['workflowRecords'] ?? [], function ($record) use ($type) {
            return $type === '' || ($record['type'] ?? '') === $type;
        }));

        // Read the canonical SQL workflow table as well as the generic collection.
        // This keeps registers and edit lists consistent after a successful save.
        try {
            $pdo = HivDatabase::pdo();
            $stmt = $pdo->query('SELECT w.id, w.client_id, p.patient_code AS linked_patient_code, w.workflow_type, w.record_date, w.status, w.patient_name, w.summary, w.data_json, w.created_at, w.updated_at FROM hivcare_workflow_records w LEFT JOIN hiv_patients p ON p.id = w.client_id ORDER BY w.updated_at DESC');
            $knownIds = array_fill_keys(array_map(fn($record) => (string) ($record['id'] ?? ''), $records), true);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if ($type !== '' && $row['workflow_type'] !== $type) continue;
                if (isset($knownIds[(string) $row['id']])) continue;
                $records[] = [
                    'id' => (string) $row['id'],
                    'clientId' => $row['linked_patient_code'] ?: (string) $row['client_id'],
                    'type' => $row['workflow_type'],
                    'recordDate' => $row['record_date'],
                    'status' => $row['status'],
                    'patientName' => $row['patient_name'],
                    'summary' => $row['summary'],
                    'data' => json_decode($row['data_json'], true) ?: [],
                    'createdAt' => $row['created_at'],
                    'updatedAt' => $row['updated_at']
                ];
            }
        } catch (Throwable $e) {
            error_log('Workflow SQL read failed: ' . $e->getMessage());
        }

        usort($records, function ($a, $b) {
            return strcmp((string) ($b['updatedAt'] ?? ''), (string) ($a['updatedAt'] ?? ''));
        });

        $prefillRecords = $records;
        $extraClientId = hiv_text($_GET, 'clientId');
        if ($extraClientId !== '') {
            $prefillRecords[] = ['clientId' => $extraClientId];
        }

        HivDatabase::json([
            'ok' => true,
            'records' => array_map(function ($record) use ($store) {
                return $this->enrichRecord($record, $store);
            }, $records),
            /* Values filled in the other HIV services (HIV Enrollment, ART
               Initiation, HIV Follow-up) - a form completes itself with them */
            'treatmentPrefill' => $this->treatmentPrefillByClient($prefillRecords),
            'definitions' => hiv_workflow_definitions()
        ]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $type = hiv_text($data, 'type');
        $definition = hiv_workflow_definition($type);
        if (!$definition) {
            HivDatabase::fail('Unsupported workflow type.');
        }

        $id = hiv_text($data, 'id');
        $payload = $data['data'] ?? [];
        if (!is_array($payload)) {
            $payload = [];
        }

        /* Minimal store: only the records this save touches. The previous
           HivDatabase::read()+write() round-trip loaded and re-serialized the
           entire store (clients+labs+events) on every autosave - that was the
           "save error" timeout/memory failure users hit while editing. */
        $existing = [];
        if ($id !== '') {
            try {
                $r = HivDatabase::pdo()->prepare(
                    'SELECT w.*, p.patient_code AS linked_patient_code FROM hivcare_workflow_records w
                     LEFT JOIN hiv_patients p ON p.id = w.client_id WHERE w.id = ? LIMIT 1');
                $r->execute([$id]);
                if ($row = $r->fetch(PDO::FETCH_ASSOC)) {
                    $existing = [
                        'id' => $row['id'],
                        'clientId' => $row['linked_patient_code'] ?: (string) $row['client_id'],
                        'type' => $row['workflow_type'],
                        'recordDate' => $row['record_date'],
                        'status' => $row['status'],
                        'patientName' => $row['patient_name'],
                        'summary' => $row['summary'],
                        'data' => json_decode($row['data_json'], true) ?: [],
                        'createdAt' => $row['created_at'],
                        'updatedAt' => $row['updated_at']
                    ];
                }
            } catch (Throwable $e) {
                error_log('Workflow existing-record load failed: ' . $e->getMessage());
            }
        }

        $clientId = hiv_text($data, 'clientId', (string) ($existing['clientId'] ?? ''));
        $client = $clientId !== '' ? hiv_load_client_record($clientId) : null;
        $clientIndex = $client !== null ? 0 : -1;

        /* WHO stage, DSDM model, regimen line and ARV regimen are filled once
           through any of the three HIV services - complete the empty ones with
           the values recorded by the others before the record is stored. */
        $treatmentService = hiv_treatment_service($type);
        if ($client !== null && $treatmentService !== '') {
            $payload = hiv_treatment_autofill(
                HivDatabase::pdo(),
                $payload,
                (int) ($client['_rowId'] ?? 0),
                $this->treatmentFieldOptions($payload),
                (string) ($existing['id'] ?? '')
            );
        }
        $store = [
            'clients' => $client !== null ? [$client] : [],
            'workflowRecords' => $existing ? [$existing] : [],
            'events' => [], 'waitingList' => [], 'appointments' => [], 'labs' => [], 'audits' => []
        ];
        $index = $existing ? 0 : -1;

        $record = array_merge($existing, [
            'type' => $type,
            'label' => $definition['label'],
            'clientId' => $clientId,
            'patientName' => $client['fullName'] ?? hiv_text($data, 'patientName', (string) ($existing['patientName'] ?? '')),
            'recordDate' => hiv_date($data['recordDate'] ?? ($existing['recordDate'] ?? null)),
            'status' => hiv_text($data, 'status', (string) ($existing['status'] ?? 'Draft')),
            'data' => $payload,
            'summary' => hiv_text($data, 'summary', $this->buildSummary($payload)),
            'createdAt' => $existing['createdAt'] ?? date('c'),
            'updatedAt' => date('c')
        ]);

        $record['id'] = $id !== '' ? $id : $this->nextWorkflowId($store);
        $this->saveWorkflowToMedisoft($record, $client ?? []);

        if ($client !== null && $treatmentService !== '') {
            hiv_treatment_artifact_save(
                HivDatabase::pdo(),
                (int) ($client['_rowId'] ?? 0),
                $treatmentService,
                $payload,
                $record['id'],
                (string) $record['recordDate']
            );
        }

        if ($index >= 0) {
            $store['workflowRecords'][$index] = $record;
        } else {
            $store['workflowRecords'][] = $record;
        }

        if ($clientIndex >= 0) {
            $this->syncClientFromWorkflow($store, $clientIndex, $type, $payload, $record);
            hiv_save_client($store['clients'][$clientIndex]);
        }

        if ($clientId !== '') {
            $this->resolveWaitingListItem($store, $clientId, $type);
        }

        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => $clientId,
            'type' => $type,
            'date' => $record['recordDate'],
            'summary' => $definition['label'] . ' saved',
            'details' => ['recordId' => $record['id'], 'status' => $record['status']]
        ];
        hiv_save_event($store['events'][count($store['events']) - 1]);

        /* syncAppointmentsFromWorkflow / createLabOrderFromWorkflow collect
           rows in the in-memory store - persist them to their SQL tables or
           they are lost now that the whole-store JSON write is gone. */
        try {
            $pdoS = HivDatabase::pdo();
            $pid = null;
            if ($pdoS && $clientId !== '') {
                $pq = $pdoS->prepare('SELECT id FROM hiv_patients WHERE patient_code = ? LIMIT 1');
                $pq->execute([$clientId]);
                $pid = $pq->fetchColumn() ?: null;
            }
            if ($pdoS && $pid) {
                foreach (($store['appointments'] ?? []) as $apt) {
                    if (($apt['clientId'] ?? '') !== $clientId || empty($apt['scheduledDate'])) continue;
                    $pdoS->prepare("INSERT INTO hiv_appointments (patient_id, scheduled_date, visit_type, status, notes, created_at, updated_at)
                        VALUES (?, ?, ?, ?, ?, NOW(), NOW())")->execute([
                        $pid, $apt['scheduledDate'], $apt['visitType'] ?? 'Clinical follow-up',
                        $apt['status'] ?? 'Scheduled', $apt['notes'] ?? 'Scheduled from HIV Follow-up Outcome'
                    ]);
                }
                foreach (($store['labs'] ?? []) as $labRow) {
                    if (($labRow['clientId'] ?? '') !== $clientId) continue;
                    foreach (hiv_list($labRow['tests'] ?? []) as $tname) {
                        $pdoS->prepare("INSERT INTO hiv_labs (patient_id, test_name, request_date, status, created_at, updated_at)
                            VALUES (?, ?, ?, 'Requested', NOW(), NOW())")->execute([
                            $pid, mb_substr($tname, 0, 150), $labRow['requestDate'] ?: hiv_today()
                        ]);
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('Workflow appointment/lab persist failed: ' . $e->getMessage());
        }

        HivDatabase::audit($store, 'Save ' . $definition['label'], [
            'recordId' => $record['id'],
            'status' => $record['status']
        ], $clientId ?: null);
        HivDatabase::json([
            'ok' => true,
            'message' => $definition['label'] . ' saved.',
            'record' => $this->enrichRecord($record, $store)
        ]);
    }

    private function saveWorkflowToMedisoft($record, array $client = [])
    {
        $pdo = HivDatabase::pdo();
        if (!$pdo) {
            throw new RuntimeException('Medisoft database is unavailable.');
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS hivcare_workflow_records (
            id VARCHAR(50) PRIMARY KEY,
            client_id BIGINT UNSIGNED NULL DEFAULT NULL,
            workflow_type VARCHAR(80) NOT NULL,
            record_date DATE NOT NULL,
            status VARCHAR(30) NOT NULL,
            patient_name VARCHAR(150) NOT NULL DEFAULT '',
            summary VARCHAR(255) NOT NULL DEFAULT '',
            data_json LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_workflow_type_date (workflow_type, record_date),
            KEY idx_workflow_client (client_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $column = $pdo->query("SHOW COLUMNS FROM hivcare_workflow_records LIKE 'client_id'")->fetch(PDO::FETCH_ASSOC);
        if ($column && (stripos($column['Type'], 'bigint') !== 0
            || stripos($column['Type'], 'unsigned') === false
            || $column['Null'] !== 'YES')) {
            $pdo->exec('ALTER TABLE hivcare_workflow_records MODIFY client_id BIGINT UNSIGNED NULL DEFAULT NULL');
        }

        $clientRef = trim((string) ($record['clientId'] ?? ''));
        $patientRowId = null;
        $patientCodeCandidates = array_unique(array_filter([
            $client['patientId'] ?? '',
            $client['code'] ?? '',
            $client['patient_code'] ?? '',
            $clientRef
        ], function ($value) {
            return is_scalar($value) && trim((string) $value) !== '';
        }));
        $patientLookup = $pdo->prepare('SELECT id FROM hiv_patients WHERE patient_code = ? LIMIT 1');
        foreach ($patientCodeCandidates as $patientCode) {
            $patientLookup->execute([trim((string) $patientCode)]);
            $patientRowId = $patientLookup->fetchColumn();
            if ($patientRowId !== false) {
                $patientRowId = (int) $patientRowId;
                break;
            }
        }

        if (!$patientRowId && !empty($client['medisoftPatientId'])) {
            $patientLookup = $pdo->prepare('SELECT id FROM hiv_patients WHERE medisoft_patient_id = ? LIMIT 1');
            $patientLookup->execute([(int) $client['medisoftPatientId']]);
            $patientRowId = $patientLookup->fetchColumn();
            $patientRowId = $patientRowId === false ? null : (int) $patientRowId;
        }

        if (!$patientRowId && ctype_digit($clientRef)) {
            $patientLookup = $pdo->prepare('SELECT id FROM hiv_patients WHERE id = ? LIMIT 1');
            $patientLookup->execute([$clientRef]);
            $patientRowId = $patientLookup->fetchColumn();
            $patientRowId = $patientRowId === false ? null : (int) $patientRowId;
        }

        $stmt = $pdo->prepare("INSERT INTO hivcare_workflow_records
            (id, client_id, workflow_type, record_date, status, patient_name, summary, data_json)
            VALUES (:id, :client_id, :workflow_type, :record_date, :status, :patient_name, :summary, :data_json)
            ON DUPLICATE KEY UPDATE
                client_id=VALUES(client_id), workflow_type=VALUES(workflow_type), record_date=VALUES(record_date),
                status=VALUES(status), patient_name=VALUES(patient_name), summary=VALUES(summary), data_json=VALUES(data_json)");
        $stmt->execute([
            'id' => $record['id'],
            'client_id' => $patientRowId,
            'workflow_type' => $record['type'],
            'record_date' => $record['recordDate'],
            'status' => $record['status'],
            'patient_name' => $record['patientName'] ?? '',
            'summary' => $record['summary'] ?? '',
            'data_json' => json_encode($record['data'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        ]);
    }

    /* Next WF id over store AND SQL ids - the JSON store can lag the canonical
     * hivcare_workflow_records table, and a colliding id would silently UPDATE
     * the previous row instead of inserting a new one. */
    private function nextWorkflowId($store)
    {
        $ids = $store['workflowRecords'] ?? [];
        try {
            foreach (HivDatabase::pdo()->query('SELECT id FROM hivcare_workflow_records')->fetchAll(PDO::FETCH_COLUMN) as $rid) {
                $ids[] = ['id' => $rid];
            }
        } catch (Throwable $e) { /* fall back to store-only ids */ }
        return hiv_next_id('WF', $ids);
    }

    /* Values filled once in any HIV service feed the same fields of the other
       two: read the latest snapshot per patient for the listed records and
       key them by the form fields the frontend pre-fills. */
    private function treatmentPrefillByClient($records)
    {
        $clientIds = [];
        foreach ($records as $record) {
            $clientId = trim((string) ($record['clientId'] ?? ''));
            if ($clientId !== '') $clientIds[$clientId] = true;
        }
        if (!$clientIds) return [];

        $pdo = HivDatabase::pdo();
        $prefill = [];
        foreach (array_keys($clientIds) as $clientId) {
            try {
                $rowId = null;
                if (ctype_digit($clientId)) {
                    $lookup = $pdo->prepare('SELECT id FROM hiv_patients WHERE id = ? LIMIT 1');
                    $lookup->execute([(int) $clientId]);
                    $rowId = $lookup->fetchColumn();
                }
                if (!$rowId) {
                    $lookup = $pdo->prepare('SELECT id FROM hiv_patients WHERE patient_code = ? LIMIT 1');
                    $lookup->execute([$clientId]);
                    $rowId = $lookup->fetchColumn();
                }
                if (!$rowId) continue;
                $values = hiv_treatment_prefill($pdo, (int) $rowId);
                if ($values) $prefill[$clientId] = $values;
            } catch (Throwable $e) {
                error_log('Workflow treatment prefill failed: ' . $e->getMessage());
            }
        }
        return $prefill;
    }

    /* Allowed values of the treatment selects. A value completed from another
       service is validated against them so it is stored exactly like the
       option this form would have offered (WHO Stage I -> "Stade OMS I ...",
       First line -> "Première ligne / First line", ...). */
    private function treatmentFieldOptions(array $payload)
    {
        $keys = array_map(function ($meta) { return $meta['form']; }, hiv_treatment_field_map());
        $keys[] = 'line';
        $options = [];

        /* The list selects first, then the option lists exactly as the form
           renders them - each list sits on the field carrying its key. */
        $collect = function ($entry) use (&$options, $keys) {
            if (!is_array($entry)) return;
            $key = (string) ($entry['key'] ?? '');
            if (!in_array($key, $keys, true)) return;
            $values = $entry['options'] ?? [];
            if (!is_array($values) || !$values) return;
            if (!isset($options[$key])) $options[$key] = [];
            foreach ($values as $value) {
                if (is_scalar($value) && trim((string) $value) !== '') $options[$key][] = (string) $value;
            }
        };

        $workflowOptions = ['whoStage', 'dsdmGroup', 'dsdModel', 'regimenLine', 'regimen', 'line'];
        foreach ($workflowOptions as $key) {
            $stored = hiv_workflow_field_options($key);
            if ($stored) {
                $options[$key] = $stored;
            }
        }

        foreach ($payload as $value) {
            if (!is_array($value)) continue;
            $collect($value);
            if (!array_values($value)) continue;
            foreach ($value as $entry) {
                $collect($entry);
                if (is_array($entry)) {
                    foreach ($entry as $nested) {
                        $collect($nested);
                    }
                }
            }
        }

        foreach ($options as $key => $list) {
            $options[$key] = array_values(array_unique($list));
        }
        /* the pediatric form calls the DSDM field dsdModel */
        if (!empty($options['dsdmGroup']) && empty($options['dsdModel'])) {
            $options['dsdModel'] = $options['dsdmGroup'];
        }
        return $options;
    }

    private function findRecordIndex($records, $id)
    {
        if ($id === '') {
            return -1;
        }
        foreach ($records as $index => $record) {
            if (($record['id'] ?? '') === $id) {
                return $index;
            }
        }
        return -1;
    }

    private function enrichRecord($record, $store)
    {
        $clientId = $record['clientId'] ?? '';
        if ($clientId !== '') {
            $clientIndex = HivDatabase::findClientIndex($store, $clientId);
            if ($clientIndex >= 0) {
                $client = hiv_enrich_client($store['clients'][$clientIndex]);
                $record['clientName'] = $client['fullName'] ?? '';
                $record['clientCode'] = $client['patientId'] ?? ($client['code'] ?? '');
                $record['clientAge'] = $client['age'] ?? null;
                $record['clientSex'] = $client['sex'] ?? '';
            }
        }
        return $record;
    }

    private function buildSummary($payload)
    {
        foreach (['finalResult', 'outcome', 'status', 'visitType', 'entryPoint', 'regimen', 'riskCategory'] as $key) {
            if (!empty($payload[$key])) {
                return (string) $payload[$key];
            }
        }
        return 'Workflow record';
    }

    private function syncClientFromWorkflow(&$store, $clientIndex, $type, $payload, $record)
    {
        $client = $store['clients'][$clientIndex];
        $recordDate = $record['recordDate'] ?? hiv_today();

        if ($type === 'hiv-testing') {
            foreach (['entryPoint'] as $key) {
                if (!empty($payload[$key])) {
                    $client[$key] = $payload[$key];
                }
            }
            if (!empty($payload['finalResult'])) {
                $client['lastHivTestResult'] = $payload['finalResult'];
            }
            if (stripos((string) ($payload['finalResult'] ?? ''), 'positive') !== false) {
                $client['diagnosisDate'] = hiv_date($payload['resultDate'] ?? null, $client['diagnosisDate'] ?? $recordDate);
            }
        }

        if (in_array($type, ['adult-hiv-enrollment', 'pediatric-hiv-enrollment'], true)) {
            foreach (['upid', 'tracnet', 'phone', 'district', 'entryPoint'] as $key) {
                // A UPID is assigned during registration.  Enrollment records
                // may display it, but must never replace an existing one.
                if ($key === 'upid' && !empty($client['upid'])) {
                    continue;
                }
                if (!empty($payload[$key])) {
                    $client[$key] = $payload[$key];
                }
            }
            if (!empty($payload['enrollmentDate'])) {
                $client['enrollmentDate'] = hiv_date($payload['enrollmentDate']);
            }
            if (!empty($payload['diagnosticDate'])) {
                $client['diagnosisDate'] = hiv_date($payload['diagnosticDate']);
            } elseif (!empty($payload['hivPositiveDate'])) {
                $client['diagnosisDate'] = hiv_date($payload['hivPositiveDate']);
            }
            if (!empty($payload['dsdModel']) || !empty($payload['dsdmGroup'])) {
                $client['dsdmGroup'] = $payload['dsdModel'] ?? $payload['dsdmGroup'];
            }
            if (!empty($payload['whoStage'])) {
                $client['whoStage'] = $payload['whoStage'];
            }
            if (!empty($payload['regimenLine'])) {
                $client['regimenLine'] = $payload['regimenLine'];
            }
            if (!empty($payload['regimen'])) {
                $client['regimen'] = $payload['regimen'];
            }
        }

        if (in_array($type, ['adult-hiv-followup', 'pediatric-hiv-followup', 'vital-signs'], true)) {
            foreach (['weight', 'height', 'bmi', 'adherence', 'whoStage', 'dsdmGroup', 'regimenLine', 'regimen'] as $key) {
                if (!empty($payload[$key])) {
                    $client[$key] = $payload[$key];
                }
            }
            if (!empty($payload['dsdModel']) && empty($client['dsdmGroup'])) {
                $client['dsdmGroup'] = $payload['dsdModel'];
            }
            $client['lastVisitDate'] = $recordDate;
            
            $this->syncAppointmentsFromWorkflow($store, $record['clientId'], $payload, $recordDate, $record['id']);
            
            if (!empty($payload['nextAppointmentDate'])) {
                $client['nextAppointmentDate'] = hiv_date($payload['nextAppointmentDate']);
            }
        }

        if (in_array($type, ['prep-management', 'pep-management', 'kpop-management'], true)) {
            $this->syncAppointmentsFromWorkflow($store, $record['clientId'], $payload, $recordDate, $record['id']);
            if (!empty($payload['nextAppointmentDate'])) {
                $client['nextAppointmentDate'] = hiv_date($payload['nextAppointmentDate']);
            }
        }

        $store['clients'][$clientIndex] = $client;
    }

    private function syncAppointmentsFromWorkflow(&$store, $clientId, $payload, $recordDate, $workflowRecordId)
    {
        if (empty($clientId) || empty($workflowRecordId)) return;

        // Delete any previously synced appointments from this specific workflow record to prevent duplicates/stale dates
        $store['appointments'] = array_values(array_filter($store['appointments'], function ($apt) use ($workflowRecordId) {
            return ($apt['workflowRecordId'] ?? '') !== $workflowRecordId;
        }));
        // Same for lab orders this record created — re-saving replaces them
        if (!empty($store['labs'])) {
            $store['labs'] = array_values(array_filter($store['labs'], function ($lab) use ($workflowRecordId) {
                return ($lab['workflowRecordId'] ?? '') !== $workflowRecordId;
            }));
        }
        // Pending hiv_labs rows from this record too — released results survive
        try {
            $pdo = HivDatabase::pdo();
            if ($pdo instanceof PDO) {
                $pdo->prepare("DELETE FROM hiv_labs WHERE workflow_record_id = ? AND result_value IS NULL AND result_date IS NULL")
                    ->execute([$workflowRecordId]);
            }
        } catch (Throwable $e) { /* column may predate migration 009 */ }

        $appointmentsToSync = [];
        $yes = function ($key) use ($payload) {
            return (bool) preg_match('/oui|yes/i', hiv_text($payload, $key));
        };

        // Appointment 1
        if (!empty($payload['nextAppointmentDate'])) {
            $appointmentsToSync[] = [
                'date' => hiv_date($payload['nextAppointmentDate']),
                'type' => hiv_text($payload, 'nextAppointmentType', 'Clinical follow-up'),
                'tests' => hiv_list($payload['nextAppointmentLabTests'] ?? [])
            ];
        }

        // Appointment 2
        if (!empty($payload['nextAppointmentDate2']) && $yes('addAnotherAppointment')) {
            $appointmentsToSync[] = [
                'date' => hiv_date($payload['nextAppointmentDate2']),
                'type' => hiv_text($payload, 'nextAppointmentType2', 'Clinical follow-up'),
                'tests' => hiv_list($payload['nextAppointmentLabTests2'] ?? [])
            ];
        }

        // Appointment 3
        if (!empty($payload['nextAppointmentDate3']) && $yes('addAnotherAppointment') && $yes('addAnotherAppointment2')) {
            $appointmentsToSync[] = [
                'date' => hiv_date($payload['nextAppointmentDate3']),
                'type' => hiv_text($payload, 'nextAppointmentType3', 'Clinical follow-up'),
                'tests' => hiv_list($payload['nextAppointmentLabTests3'] ?? [])
            ];
        }

        // Appointment 4
        if (!empty($payload['nextAppointmentDate4']) && $yes('addAnotherAppointment') && $yes('addAnotherAppointment2') && $yes('addAnotherAppointment3')) {
            $appointmentsToSync[] = [
                'date' => hiv_date($payload['nextAppointmentDate4']),
                'type' => hiv_text($payload, 'nextAppointmentType4', 'Clinical follow-up'),
                'tests' => hiv_list($payload['nextAppointmentLabTests4'] ?? [])
            ];
        }

        foreach ($appointmentsToSync as $sync) {
            $aptId = hiv_next_id('APT', $store['appointments']);
            $store['appointments'][] = [
                'id' => $aptId,
                'clientId' => $clientId,
                'scheduledDate' => $sync['date'],
                'visitType' => $sync['type'],
                'status' => 'Scheduled',
                'missedVisitTracing' => '',
                'outcome' => '',
                'notes' => 'Scheduled from HIV Follow-up Outcome',
                'workflowRecordId' => $workflowRecordId
            ];

            // Laboratory Exams appointments can carry picked tests — order them
            // like a Lab Request (lab queue + examens rows on the visit date).
            if (!empty($sync['tests']) && preg_match('/laboratoire|laboratory/i', (string) $sync['type'])) {
                $this->createLabOrderFromWorkflow($store, $clientId, $sync, $workflowRecordId);
            }
        }
    }

    /**
     * Create a lab request for a "Laboratory Exams" appointment scheduled from
     * the follow-up Outcome tab — same shape as LabController::store(), except
     * the request/lab_results rows carry the APPOINTMENT date so they surface in
     * the lab worklist on the morning the client returns (not today).
     */
    private function createLabOrderFromWorkflow(&$store, $clientId, $sync, $workflowRecordId)
    {
        $tests = $sync['tests'];
        if (!$tests) return;

        $store['labs'] = $store['labs'] ?? [];
        $lab = [
            'id' => hiv_next_id('LAB', $store['labs']),
            'clientId' => $clientId,
            'requestDate' => $sync['date'],
            'tests' => $tests,
            'priority' => 'Routine',
            'status' => 'Requested',
            'requestCategory' => 'scheduled',
            'clinicalIndication' => 'Ordered with ' . $sync['type'] . ' appointment',
            'notes' => '',
            'workflowRecordId' => $workflowRecordId
        ];
        $store['labs'][] = $lab;
        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => $clientId,
            'type' => 'lab_request',
            'date' => hiv_today(),
            'summary' => 'Lab order for ' . $sync['date'] . ': ' . implode(', ', $tests),
            'details' => $lab
        ];

        /* hiv_labs rows — this is the table LabController::index() reads, so
           the requested tests map into Biological Monitoring / Outcome and
           flip to Released once lab_results are done on that date. Independent
           of medisoftPatientId — hiv_labs keys on hiv_patients.patient_code. */
        try {
            $pdo = HivDatabase::pdo();
            $stmtPid = $pdo->prepare('SELECT id FROM hiv_patients WHERE patient_code = ? LIMIT 1');
            $stmtPid->execute([$clientId]);
            $patientRowId = (int) ($stmtPid->fetchColumn() ?: 0);
            if ($patientRowId) {
                $stmtDone = $pdo->prepare("SELECT 1 FROM hiv_labs WHERE workflow_record_id = ? AND test_name = ? AND (result_value IS NOT NULL OR result_date IS NOT NULL) LIMIT 1");
                $insHivLab = $pdo->prepare("INSERT INTO hiv_labs (patient_id, test_name, request_date, status, workflow_record_id, created_at, updated_at) VALUES (?, ?, ?, 'Requested', ?, NOW(), NOW())");
                foreach ($tests as $testName) {
                    $stmtDone->execute([$workflowRecordId, mb_substr($testName, 0, 150)]);
                    if ($stmtDone->fetchColumn()) continue;
                    $insHivLab->execute([$patientRowId, mb_substr($testName, 0, 150), $sync['date'], $workflowRecordId]);
                }
            }
        } catch (\Throwable $e) { /* hiv_labs write is best-effort */ }

        /* Medisoft integration - mirror an OPD service-1 lab order:
           orders(type='laboratoire', item=acts.act_id) is what the lab worklist
           lists, and lab_results.exam_id must be the same act_id for the lab's
           own join (orders.item = acts.act_id = lab_results.exam_id). */
        try {
            $pdo = HivDatabase::pdo();
            /* medisoft_patient_id comes from hiv_patients - parsing digits out
               of the patient code ('0023-000277') produced a wrong client_id. */
            $medisoftId = 0;
            try {
                $stmtMid = $pdo->prepare('SELECT medisoft_patient_id FROM hiv_patients WHERE patient_code = ? LIMIT 1');
                $stmtMid->execute([$clientId]);
                $medisoftId = (int) ($stmtMid->fetchColumn() ?: 0);
            } catch (Throwable $e) { /* fall through */ }
            if ($medisoftId <= 0) {
                $medisoftId = (int) str_replace('HIV-', '', $clientId);
            }
            if ($medisoftId <= 0) return;

            $clientIndex = HivDatabase::findClientIndex($store, $clientId);
            $clientObj = $clientIndex >= 0 ? $store['clients'][$clientIndex] : [];
            $requestingServiceName = $clientObj['service'] ?? 'HIV Follow-up';
            $stmtSrv = $pdo->prepare('SELECT id FROM services WHERE service = ? LIMIT 1');
            $stmtSrv->execute([$requestingServiceName]);
            $requestingServiceId = ($stmtSrv->fetch()['id'] ?? null) ?: 1;

            $stmtLab = $pdo->prepare('SELECT id FROM services WHERE service = "LABORATORY" LIMIT 1');
            $stmtLab->execute();
            $labServiceId = ($stmtLab->fetch()['id'] ?? null) ?: 16;

            // Client insurance drives the order tariff - same mapping as
            // APIs/opd/exam/addExamService.php.
            $insurance = '';
            try {
                $stmtIns = $pdo->prepare('SELECT insurance FROM clients WHERE client_id = ? LIMIT 1');
                $stmtIns->execute([$medisoftId]);
                $insurance = strtoupper(trim((string) ($stmtIns->fetchColumn() ?: '')));
            } catch (Throwable $e) { /* default tariff */ }

            $orderUser = (int) ($_SESSION['user_id'] ?? 1) ?: 1;
            $period = date('F-Y', strtotime($sync['date']));

            $sent = 0;
            foreach ($tests as $testName) {
                /* resolve the picked test to an acts row first (the OPD
                   catalog), then fall back to examens.ex_id */
                $act = null;
                try {
                    $stmtAct = $pdo->prepare("SELECT act_id, act, type, ta, tb, tc, td, te, insured FROM acts WHERE act = ? AND type = 'laboratoire' LIMIT 1");
                    $stmtAct->execute([$testName]);
                    $act = $stmtAct->fetch(PDO::FETCH_ASSOC);
                    if (!$act) {
                        $stmtAct = $pdo->prepare("SELECT act_id, act, type, ta, tb, tc, td, te, insured FROM acts WHERE act LIKE ? AND type = 'laboratoire' LIMIT 1");
                        $stmtAct->execute(['%' . $testName . '%']);
                        $act = $stmtAct->fetch(PDO::FETCH_ASSOC);
                    }
                } catch (Throwable $e) { /* acts missing */ }

                $examId = null;
                if ($act) {
                    $examId = (int) $act['act_id'];
                } else {
                    try {
                        $stmtEx = $pdo->prepare('SELECT ex_id FROM examens WHERE exam = ? LIMIT 1');
                        $stmtEx->execute([$testName]);
                        $examId = (int) ($stmtEx->fetchColumn() ?: 0);
                    } catch (Throwable $e) { /* no catalog */ }
                }
                if (!$examId) continue;

                /* the lab order itself - identical to what the OPD picker
                   writes, with a duplicate guard so re-saving the visit does
                   not stack orders */
                if ($act) {
                    $tariff = match (true) {
                        in_array($insurance, ['MEDIPLAN', 'SANLAM', 'RADIANT', 'PRIME', 'UBF', 'EDEN CARE'], true) => $act['td'],
                        in_array($insurance, ['RSSB'], true) => $act['tc'],
                        in_array($insurance, ['MMI', 'UR'], true) => $act['tb'],
                        in_array($insurance, ['INDIGENT', 'COMPASSION', 'PRIVE', 'PRISONER'], true) => $act['te'],
                        default => $act['ta'],
                    };
                    $stmtDup = $pdo->prepare("SELECT order_id FROM orders WHERE client_id = ? AND item = ? AND type = 'laboratoire' AND date = ? AND COALESCE(deleted,0) = 0 LIMIT 1");
                    $stmtDup->execute([$medisoftId, $examId, $sync['date']]);
                    if (!$stmtDup->fetchColumn()) {
                        $pdo->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, service, period, date, status, insured, user, done)
                                       VALUES (?, ?, 'laboratoire', 1, ?, ?, ?, ?, 'finished', ?, ?, 0)")
                            ->execute([$medisoftId, $examId, $tariff, $requestingServiceId, $period, $sync['date'], (int) $act['insured'], $orderUser]);
                    }
                }

                $insertRes = $pdo->prepare('INSERT INTO lab_results (client_id, exam_id, exam, service, date, time, done, lab_tech) VALUES (?, ?, ?, ?, ?, NOW(), 0, \'\')');
                $insertRes->execute([$medisoftId, $examId, $testName, $requestingServiceId, $sync['date']]);
                $sent++;
            }

            if ($sent && $sync['date'] === hiv_today()) {
                $stmtToken = $pdo->prepare('SELECT MAX(token) AS max_t FROM clientts WHERE date = CURDATE() AND service_id = ?');
                $stmtToken->execute([$labServiceId]);
                $nextToken = ((int) ($stmtToken->fetch()['max_t'] ?? 0)) + 1;
                $stmtTs = $pdo->prepare('INSERT INTO clientts (client_id, service_id, token, date, time, user_id, discharge) VALUES (?, ?, ?, CURDATE(), NOW(), 1, 0)');
                $stmtTs->execute([$medisoftId, $labServiceId, $nextToken]);
            }
        } catch (\Throwable $e) { /* Medisoft db integration is best-effort */ }
    }

    private function resolveWaitingListItem(&$store, $clientId, $type)
    {
        if (empty($clientId)) return;
        $clientId = (string) $clientId;
        $clientNumericId = (int) preg_replace('/\D+/', '', $clientId);

        $typeToServices = [
            'hiv-testing' => ['HIV Testing Services', 'HIV Testing & Counselling'],
            'adult-hiv-followup' => ['HIV Follow-up'],
            'pediatric-hiv-followup' => ['HIV Follow-up'],
            'adult-hiv-enrollment' => ['HIV Enrollment'],
            'pediatric-hiv-enrollment' => ['HIV Enrollment'],
            'exposed-infant-enrollment' => ['PMTCT'],
            'pmtct' => ['PMTCT'],
            'family-planning' => ['Family Planning'],
            'vmmc' => ['VMMC'],
            'prep-management' => ['PrEP Management'],
            'pep-management' => ['PEP Management'],
            'discordant-couples' => ['Discordant Couples'],
            'kpop-management' => ['Key population', 'Key Population'],
            'hiv-cbs' => ['Case-Based Surveillance', 'Case-based Surveillance']
        ];

        $services = $typeToServices[$type] ?? [];
        if (empty($services)) return;

        if (!empty($store['waitingList'])) {
            foreach ($store['waitingList'] as &$wlt) {
                $waitingNumericId = (int) preg_replace('/\D+/', '', (string) ($wlt['clientId'] ?? ''));
                if (($wlt['clientId'] === $clientId || ($clientNumericId > 0 && $waitingNumericId === $clientNumericId)) && in_array($wlt['service'], $services, true) && ($wlt['status'] ?? '') === 'Waiting') {
                    $wlt['status'] = 'Served';
                    $wlt['resolvedDate'] = hiv_today();
                }
            }
            unset($wlt);
        }
        
        // Also update Medisoft clientts
        try {
            $pdo = HivDatabase::pdo();
            $medisoftId = (int) str_replace('HIV-', '', $clientId);
            $servicePlaceholders = implode(',', array_fill(0, count($services), '?'));
            $sqlTs = "UPDATE clientts SET discharge=1, token_end=NOW() WHERE client_id=? AND discharge=0 AND service_id IN (SELECT id FROM services WHERE service IN ($servicePlaceholders))";
            $stmtTs = $pdo->prepare($sqlTs);
            $params = array_merge([$medisoftId], $services);
            $stmtTs->execute($params);
        } catch (Exception $e) {
            error_log('Workflow queue resolution failed: ' . $e->getMessage());
        }

        // Also mark today's matching appointment as Served
        $today = hiv_today();
        if (!empty($store['appointments'])) {
            foreach ($store['appointments'] as &$apt) {
                if ($apt['clientId'] === $clientId && ($apt['scheduledDate'] ?? '') === $today && ($apt['status'] ?? '') === 'Scheduled') {
                    $visitType = $apt['visitType'] ?? '';
                    $mappedService = '';
                    if (in_array($visitType, ['Clinical follow-up', 'EAC Session', 'Pharmacy Refill'], true)) {
                        $mappedService = 'HIV Follow-up';
                    } elseif (in_array($visitType, ['Laboratory Exams'], true)) {
                        $mappedService = 'Laboratory Management';
                    }

                    if ($mappedService !== '' && in_array($mappedService, $services, true)) {
                        $apt['status'] = 'Served';
                        $apt['resolvedDate'] = $today;
                    }
                }
            }
            unset($apt);
        }
    }

    public function getExams()
    {
        try {
            require_once __DIR__ . '/../common.php';
            $pdo = hiv_pdo();

            /* The OPD lab picker (find_lab.php / labsearch.php) searches
               acts.type='laboratoire' - the same catalog the lab worklist joins
               orders.item on. Serve that so picked tests resolve to act_id
               exactly like an OPD service-1 lab order. */
            $labExams = [];
            try {
                $rows = $pdo->query("SELECT act_id, act, type FROM acts WHERE type = 'laboratoire' ORDER BY act ASC")
                    ->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $labExams[] = ['id' => $row['act_id'], 'exam' => $row['act'], 'type' => 'Blood/ Sang'];
                }
            } catch (Throwable $e) {
                /* acts missing on this install - fall back to the examens
                   catalog the module used before */
            }
            if (!$labExams) {
                try {
                    $rows = $pdo->query("SELECT ex_id, exam, type FROM examens ORDER BY exam ASC")
                        ->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($rows as $row) {
                        $labExams[] = ['id' => $row['ex_id'], 'exam' => $row['exam'], 'type' => $row['type']];
                    }
                } catch (Throwable $e) { /* leave empty */ }
            }

            $biologicalExams = array_values(array_filter($labExams, function ($e) {
                return $e['type'] === 'Blood/ Sang';
            }));

            HivDatabase::json([
                'ok' => true,
                'labExams' => $labExams,
                'biologicalExams' => $biologicalExams
            ]);
        } catch (Throwable $e) {
            HivDatabase::json([
                'ok' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
