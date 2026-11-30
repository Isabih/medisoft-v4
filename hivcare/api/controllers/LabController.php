<?php
class LabController
{
    /* Light store: clients map + hiv_labs rows only. HivDatabase::read()
       pulled the whole store (events/appointments/collections too) for every
       lab request - the same memory failure as the other save endpoints. */
    private function loadLabContext()
    {
        $store = ['clients' => [], 'labs' => []];
        $pdo = HivDatabase::pdo();
        if (!($pdo instanceof PDO)) return $store;
        try {
            foreach ($pdo->query("SELECT patient_code, full_name, sex, date_of_birth, medisoft_patient_id FROM hiv_patients WHERE is_active = 1") as $c) {
                $store['clients'][] = [
                    'id' => $c['patient_code'], 'code' => $c['patient_code'],
                    'patientId' => $c['patient_code'], 'fullName' => $c['full_name'],
                    'sex' => $c['sex'], 'dob' => $c['date_of_birth'],
                    'medisoftPatientId' => $c['medisoft_patient_id'],
                ];
            }
        } catch (Throwable $e) { error_log('LabController client map: ' . $e->getMessage()); }
        return $store;
    }

    public function index()
    {
        $store = $this->loadLabContext();
        $pdo = HivDatabase::pdo();
        /* ?clientId= scopes the query to one patient - used by the follow-up
           Biological Monitoring/Outcome panel so it does not pull 50k rows. */
        $onlyClient = hiv_text($_GET, 'clientId');
        $labs = [];
        if ($pdo instanceof PDO) {
            try {
                $sql = "SELECT l.id, p.patient_code, p.medisoft_patient_id, l.test_name, l.request_date, l.result_date, l.result_value, l.status
                        FROM hiv_labs l JOIN hiv_patients p ON p.id = l.patient_id WHERE p.is_active = 1";
                $params = [];
                if ($onlyClient !== '') { $sql .= " AND p.patient_code = ?"; $params[] = $onlyClient; }
                $sql .= " ORDER BY COALESCE(l.request_date, l.result_date) DESC LIMIT " . ($onlyClient !== '' ? 500 : 50000);
                $stmt = $onlyClient !== '' ? $pdo->prepare($sql) : null;
                $rows = $stmt ? ($stmt->execute($params) ? $stmt : []) : $pdo->query($sql);
                foreach ($rows as $row) {
                    $labs[] = [
                        'id' => 'LAB-' . $row['id'],
                        'rowId' => (int) $row['id'],
                        'clientId' => $row['patient_code'],
                        'medisoftPatientId' => $row['medisoft_patient_id'],
                        'requestDate' => $row['request_date'],
                        'resultDate' => $row['result_date'],
                        'date' => $row['result_date'] ?: $row['request_date'],
                        'tests' => [$row['test_name']],
                        'testName' => $row['test_name'],
                        'result' => $row['result_value'],
                        'results' => $row['result_value'] !== null && $row['result_value'] !== '' ? [$row['test_name'] => $row['result_value']] : [],
                        'status' => $row['status'] ?: 'Requested',
                    ];
                }
            } catch (Throwable $e) { error_log('LabController labs load: ' . $e->getMessage()); }
        }

        // --- MEDISOFT SYNC: pull results from the shared lab_results table ---
        try {
            if ($pdo instanceof PDO) {
                foreach ($labs as &$lab) {
                    $medisoftId = (int) ($lab['medisoftPatientId'] ?? 0);
                    if ($medisoftId <= 0) {
                        $medisoftId = (int) str_replace('HIV-', '', (string) $lab['clientId']);
                    }
                    if ($medisoftId <= 0) continue;
                    if (in_array($lab['status'], ['Requested', 'Processing', 'Collected', 'In Transit', 'Received'], true)) {
                        $allDone = true;
                        $labResults = [];
                        foreach ($lab['tests'] as $testName) {
                            $stmtEx = $pdo->prepare('SELECT done, pos_neg_result, comment FROM lab_results WHERE client_id = ? AND exam = ? AND date = ? ORDER BY test_id DESC LIMIT 1');
                            $stmtEx->execute([$medisoftId, $testName, $lab['requestDate']]);
                            $row = $stmtEx->fetch();
                            if ($row) {
                                if ($row['done'] == 1) {
                                    $labResults[$testName] = $row['pos_neg_result'] ?: $row['comment'];
                                } else {
                                    $allDone = false;
                                }
                            } else {
                                $allDone = false;
                            }
                        }
                        if ($allDone && count($lab['tests']) > 0) {
                            $lab['status'] = 'Released';
                            $lab['results'] = $labResults;
                        }
                    }
                }
                unset($lab);
            }
        } catch (Exception $e) {}
        // ---------------------

        $clientMap = [];
        foreach ($store['clients'] as $client) {
            $clientMap[$client['id'] ?? ''] = $client;
        }

        $records = array_map(function ($lab) use ($clientMap) {
            $clientId = $lab['clientId'] ?? '';
            $client = $clientMap[$clientId] ?? null;
            $lab['patientName'] = $lab['patientName'] ?? (($client['fullName'] ?? '') ?: '');
            $lab['client'] = $client ? [
                'id' => $client['id'] ?? '',
                'fullName' => $client['fullName'] ?? '',
                'patientId' => $client['patientId'] ?? '',
                'code' => $client['code'] ?? ''
            ] : null;
            return $lab;
        }, $labs);

        HivDatabase::json(['ok' => true, 'records' => $records]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $store = $this->loadLabContext();
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');
        if (HivDatabase::findClientIndex($store, $clientId) < 0) HivDatabase::fail('Client was not found.', 404);

        $tests = hiv_list($data['labTests'] ?? '');
        $other = hiv_text($data, 'otherTests');
        if ($other !== '') $tests[] = $other;
        if (!$tests) HivDatabase::fail('At least one lab test is required.');

        $pdo = HivDatabase::pdo();
        $clientIndex = HivDatabase::findClientIndex($store, $clientId);
        $clientObj = $clientIndex >= 0 ? $store['clients'][$clientIndex] : [];
        $patientRowId = null;
        if ($pdo instanceof PDO) {
            $pq = $pdo->prepare('SELECT id FROM hiv_patients WHERE patient_code = ? LIMIT 1');
            $pq->execute([$clientId]);
            $patientRowId = $pq->fetchColumn() ?: null;
        }

        $requestDate = hiv_date($data['date'] ?? null);
        $lab = [
            'id' => hiv_next_sql_id('LAB', 'hiv_labs', 'id', '%'),
            'clientId' => $clientId,
            'requestDate' => $requestDate,
            'tests' => $tests,
            'priority' => hiv_text($data, 'priority', 'Routine'),
            'status' => hiv_text($data, 'labStatus', 'Requested'),
            'requestCategory' => hiv_text($data, 'requestCategory'),
            'clinicalIndication' => hiv_text($data, 'clinicalIndication'),
            'pregnancyStatus' => hiv_text($data, 'pregnancyStatus'),
            'notes' => hiv_text($data, 'notes')
        ];

        /* Persist each test to hiv_labs - this is what the labs route and the
           follow-up Biological Monitoring/Outcome panel read back. */
        if ($pdo instanceof PDO && $patientRowId) {
            $insLab = $pdo->prepare("INSERT INTO hiv_labs (patient_id, test_name, request_date, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, NOW(), NOW())");
            foreach ($tests as $testName) {
                $insLab->execute([$patientRowId, mb_substr($testName, 0, 150), $requestDate, $lab['status']]);
            }
        }

        hiv_save_event([
            'id' => hiv_next_sql_id('EV', 'hiv_events', 'id', '%'),
            'clientId' => $clientId,
            'type' => 'lab_request',
            'date' => $lab['requestDate'],
            'summary' => 'Lab request: ' . implode(', ', $tests),
            'details' => $lab
        ]);

        $this->resolveLabWaitingListItem($store, $clientId);

        // --- MEDISOFT INTEGRATION: examens -> lab_results + LABORATORY queue ---
        try {
            if (!($pdo instanceof PDO)) {
                throw new Exception('no pdo');
            }
            $medisoftId = (int) ($clientObj['medisoftPatientId'] ?? 0);
            if ($medisoftId <= 0) {
                $medisoftId = (int) str_replace('HIV-', '', $clientId);
            }
            if ($medisoftId > 0) {
                $requestingServiceName = $clientObj['service'] ?? 'HIV Follow-up';
                $stmtSrv = $pdo->prepare('SELECT id FROM services WHERE service = ? LIMIT 1');
                $stmtSrv->execute([$requestingServiceName]);
                $srvRow = $stmtSrv->fetch();
                $requestingServiceId = $srvRow ? $srvRow['id'] : 1;

                $stmtLab = $pdo->prepare('SELECT id FROM services WHERE service = "LABORATORY" LIMIT 1');
                $stmtLab->execute();
                $labRow = $stmtLab->fetch();
                $labServiceId = $labRow ? $labRow['id'] : 16;

                $sentToLab = [];
                $skippedTests = [];
                foreach ($tests as $testName) {
                    $stmtEx = $pdo->prepare('SELECT ex_id FROM examens WHERE exam = ? LIMIT 1');
                    $stmtEx->execute([$testName]);
                    $exRow = $stmtEx->fetch();
                    if ($exRow) {
                        $insertRes = $pdo->prepare("INSERT INTO lab_results (client_id, exam_id, exam, service, date, time, done, lab_tech) VALUES (?, ?, ?, ?, CURDATE(), NOW(), 0, '')");
                        $insertRes->execute([$medisoftId, $exRow['ex_id'], $testName, $requestingServiceId]);
                        $sentToLab[] = $testName;
                    } else {
                        $skippedTests[] = $testName;
                    }
                }

                if ($sentToLab) {
                    $stmtToken = $pdo->prepare('SELECT MAX(token) as max_t FROM clientts WHERE date = CURDATE() AND service_id = ?');
                    $stmtToken->execute([$labServiceId]);
                    $tokenRow = $stmtToken->fetch();
                    $nextToken = ($tokenRow && $tokenRow['max_t']) ? ((int)$tokenRow['max_t'] + 1) : 1;

                    $stmtTs = $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, date, time, user_id, discharge) VALUES (?, ?, ?, CURDATE(), NOW(), 1, 0)");
                    $stmtTs->execute([$medisoftId, $labServiceId, $nextToken]);
                }
            }
        } catch (Exception $e) {
            // Do not break the flow if the Medisoft queue insert fails.
        }
        // -----------------------------

        HivDatabase::json([
            'ok' => true,
            'message' => 'Lab request saved.',
            'lab' => $lab,
            'sentToLab' => $sentToLab ?? [],
            'skippedTests' => $skippedTests ?? []
        ]);
    }

    public function update()
    {
        $data = HivDatabase::input();
        $id = hiv_text($data, 'id');
        if ($id === '') HivDatabase::fail('Lab request id is required.');

        $pdo = HivDatabase::pdo();
        if (!($pdo instanceof PDO)) HivDatabase::fail('Database unavailable.', 500);

        $rowId = null;
        if (preg_match('/^LAB-(\d+)$/', $id, $m)) { $rowId = (int) $m[1]; }
        elseif (ctype_digit($id)) { $rowId = (int) $id; }
        if (!$rowId) HivDatabase::fail('Lab request was not found.', 404);

        $status = hiv_text($data, 'status');
        $stage = strtolower((string) ($data['stage'] ?? ''));
        if ($status === '' && $stage !== '') {
            if (strpos($stage, 'reject') !== false) $status = 'Rejected';
            else if (strpos($stage, 'release') !== false) $status = 'Released';
            else if (strpos($stage, 'validat') !== false) $status = 'Validated';
            else if (strpos($stage, 'process') !== false || strpos($stage, 'analy') !== false) $status = 'Processing';
            else if (strpos($stage, 'receiv') !== false) $status = 'Received';
            else if (strpos($stage, 'transit') !== false) $status = 'In Transit';
            else if (strpos($stage, 'collect') !== false) $status = 'Collected';
            else if (strpos($stage, 'request') !== false) $status = 'Requested';
        }
        $resultValue = hiv_text($data, 'result', hiv_text($data, 'resultValue'));
        $resultDate = hiv_date($data['resultDate'] ?? ($data['releasedDate'] ?? ($data['validatedDate'] ?? null)));

        $fields = [];
        $params = [];
        if ($status !== '') { $fields[] = 'status = ?'; $params[] = $status; }
        if ($resultValue !== '') { $fields[] = 'result_value = ?'; $params[] = mb_substr($resultValue, 0, 100); }
        if ($resultDate) { $fields[] = 'result_date = ?'; $params[] = $resultDate; }
        if (!$fields) HivDatabase::json(['ok' => true, 'message' => 'Nothing to update.']);
        $fields[] = 'updated_at = NOW()';
        $params[] = $rowId;
        $pdo->prepare('UPDATE hiv_labs SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
        $check = $pdo->prepare('SELECT patient_id FROM hiv_labs WHERE id = ? LIMIT 1');
        $check->execute([$rowId]);
        if (!$check->fetchColumn()) HivDatabase::fail('Lab request was not found.', 404);

        HivDatabase::json(['ok' => true, 'message' => 'Lab record updated.']);
    }

    public function getInventory()
    {
        $store = HivDatabase::read();
        HivDatabase::json(['ok' => true, 'inventory' => $store['lab_inventory'] ?? []]);
    }

    public function storeInventory()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $store['lab_inventory'] = $data['inventory'] ?? [];
        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'Inventory saved.']);
    }

    public function getEquipment()
    {
        $store = HivDatabase::read();
        HivDatabase::json(['ok' => true, 'equipment' => $store['lab_equipment'] ?? []]);
    }

    public function storeEquipment()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $store['lab_equipment'] = $data['equipment'] ?? [];
        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'Equipment saved.']);
    }

    private function resolveLabWaitingListItem(&$store, $clientId)
    {
        if (empty($clientId)) return;
        $clientId = (string) $clientId;
        $clientNumericId = (int) preg_replace('/\D+/', '', $clientId);

        if (!empty($store['waitingList'])) {
            foreach ($store['waitingList'] as &$wlt) {
                $waitingNumericId = (int) preg_replace('/\D+/', '', (string) ($wlt['clientId'] ?? ''));
                if (($wlt['clientId'] === $clientId || ($clientNumericId > 0 && $waitingNumericId === $clientNumericId)) && ($wlt['status'] ?? '') === 'Waiting') {
                    $wlt['status'] = 'Served';
                    $wlt['resolvedDate'] = hiv_today();
                }
            }
            unset($wlt);
        }

        try {
            $pdo = HivDatabase::pdo();
            $medisoftId = (int) str_replace('HIV-', '', $clientId);
            if ($medisoftId > 0) {
                $stmtTs = $pdo->prepare("UPDATE clientts SET discharge=1, token_end=NOW() WHERE client_id=? AND discharge=0 AND service_id IN (SELECT id FROM services WHERE service IN ('HIV Follow-up','HIV Care','Laboratory Management'))");
                $stmtTs->execute([$medisoftId]);
            }
        } catch (Exception $e) {
            error_log('Lab queue resolution failed: ' . $e->getMessage());
        }
    }
}
