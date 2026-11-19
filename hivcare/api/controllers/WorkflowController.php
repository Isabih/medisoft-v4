<?php

class WorkflowController
{
    public function index()
    {
        $store = HivDatabase::read();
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

        HivDatabase::json([
            'ok' => true,
            'records' => array_map(function ($record) use ($store) {
                return $this->enrichRecord($record, $store);
            }, $records),
            'definitions' => hiv_workflow_definitions()
        ]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $type = hiv_text($data, 'type');
        $definition = hiv_workflow_definition($type);
        if (!$definition) {
            HivDatabase::fail('Unsupported workflow type.');
        }

        $id = hiv_text($data, 'id');
        $index = $this->findRecordIndex($store['workflowRecords'], $id);
        $existing = $index >= 0 ? $store['workflowRecords'][$index] : [];
        $payload = $data['data'] ?? [];
        if (!is_array($payload)) {
            $payload = [];
        }

        $clientId = hiv_text($data, 'clientId', (string) ($existing['clientId'] ?? ''));
        $clientIndex = $clientId !== '' ? HivDatabase::findClientIndex($store, $clientId) : -1;
        $client = $clientIndex >= 0 ? $store['clients'][$clientIndex] : null;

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

        $record['id'] = $id !== '' ? $id : hiv_next_id('WF', $store['workflowRecords']);
        $this->saveWorkflowToMedisoft($record, $client ?? []);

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

        HivDatabase::audit($store, 'Save ' . $definition['label'], [
            'recordId' => $record['id'],
            'status' => $record['status']
        ], $clientId ?: null);

        HivDatabase::write($store);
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
        }

        if (in_array($type, ['adult-hiv-followup', 'pediatric-hiv-followup', 'vital-signs'], true)) {
            foreach (['weight', 'height', 'bmi', 'adherence', 'whoStage'] as $key) {
                if (!empty($payload[$key])) {
                    $client[$key] = $payload[$key];
                }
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

        $appointmentsToSync = [];

        // Appointment 1
        if (!empty($payload['nextAppointmentDate'])) {
            $appointmentsToSync[] = [
                'date' => hiv_date($payload['nextAppointmentDate']),
                'type' => hiv_text($payload, 'nextAppointmentType', 'Clinical follow-up')
            ];
        }

        // Appointment 2
        if (!empty($payload['nextAppointmentDate2']) && hiv_text($payload, 'addAnotherAppointment') === 'Yes') {
            $appointmentsToSync[] = [
                'date' => hiv_date($payload['nextAppointmentDate2']),
                'type' => hiv_text($payload, 'nextAppointmentType2', 'Clinical follow-up')
            ];
        }

        // Appointment 3
        if (!empty($payload['nextAppointmentDate3']) && hiv_text($payload, 'addAnotherAppointment') === 'Yes' && hiv_text($payload, 'addAnotherAppointment2') === 'Yes') {
            $appointmentsToSync[] = [
                'date' => hiv_date($payload['nextAppointmentDate3']),
                'type' => hiv_text($payload, 'nextAppointmentType3', 'Clinical follow-up')
            ];
        }

        foreach ($appointmentsToSync as $sync) {
            $store['appointments'][] = [
                'id' => hiv_next_id('APT', $store['appointments']),
                'clientId' => $clientId,
                'scheduledDate' => $sync['date'],
                'visitType' => $sync['type'],
                'status' => 'Scheduled',
                'missedVisitTracing' => '',
                'outcome' => '',
                'notes' => 'Scheduled from HIV Follow-up Outcome',
                'workflowRecordId' => $workflowRecordId
            ];
        }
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
            require_once __DIR__ . '/../../link2.php';
            $db = DBConnection::connect();
            
            // Query all distinct exams
            $res = $db->query("SELECT ex_id, exam, type FROM examens ORDER BY exam ASC");
            $labExams = [];
            while ($row = $res->fetch_assoc()) {
                $labExams[] = [
                    'id' => $row['ex_id'],
                    'exam' => $row['exam'],
                    'type' => $row['type']
                ];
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
