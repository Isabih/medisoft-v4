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

    /* 12 Dec 2026: the whole-queue list (?scope=all, no client) reads all of hiv_labs (834k OpenMRS rows) and
       takes minutes. The deployed sidebar asks for it every 45 s from every open HIV page for its "released"
       badge, so the requests piled up (10+ at once) and slowed every page - the client profile included.
       Now: one computation at a time, its answer kept 2 minutes and served to everyone meanwhile, and
       cleared as soon as a lab result is saved (see clearQueueCache(), called by the labs POST routes). */
    private static function queueCacheFile(): string
    {
        return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'medisoft_hiv_labs_all_' . md5(__DIR__) . '.json';
    }
    public static function clearQueueCache(): void
    {
        @unlink(self::queueCacheFile());
    }
    private static function serveQueueCache(string $file): void
    {
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: application/json');
        header('X-Medisoft-Cache: hit');
        readfile($file);
        exit;
    }

    public function index()
    {
        $queueCache = null; $queueLock = null; $queueOk = false;
        if (hiv_text($_GET, 'scope') === 'all' && hiv_text($_GET, 'clientId') === '') {
            $queueCache = self::queueCacheFile();
            clearstatcache();
            if (is_file($queueCache) && time() - filemtime($queueCache) < 120) self::serveQueueCache($queueCache);
            $queueLock = @fopen($queueCache . '.lock', 'c');
            if ($queueLock && !flock($queueLock, LOCK_EX | LOCK_NB)) {
                /* someone is already computing it: last answer now, or wait for theirs */
                if (is_file($queueCache)) self::serveQueueCache($queueCache);
                flock($queueLock, LOCK_EX);
                clearstatcache();
                if (is_file($queueCache) && time() - filemtime($queueCache) < 120) { flock($queueLock, LOCK_UN); self::serveQueueCache($queueCache); }
            }
            @set_time_limit(600);
        }
        $store = $this->loadLabContext();
        $pdo = HivDatabase::pdo();
        /* ?clientId= scopes the query to one patient - used by the follow-up
           Biological Monitoring/Outcome panel so it does not pull 50k rows. */
        $onlyClient = hiv_text($_GET, 'clientId');
        /* 'all' = the laboratory queue (every exam in hiv_labs), which is what the
           Laboratory Management board reads. Everything else - the Lab Request
           page's "Requests & results (recent)" list - gets the user's own lab
           requests only: an exam requested from this module, or one that has
           been through the laboratory workflow. Without this the list is the
           whole OpenMRS observation import (hundreds of thousands of rows for
           every patient with a file) instead of who asked for an exam. */
        $queue = hiv_text($_GET, 'scope') === 'all';
        $labs = [];
        if ($pdo instanceof PDO) {
            try {
                $sql = "SELECT l.id, p.patient_code, p.medisoft_patient_id, l.test_name, l.request_date, l.result_date, l.result_value, l.status
                        FROM hiv_labs l JOIN hiv_patients p ON p.id = l.patient_id WHERE p.is_active = 1";
                $params = [];
                if ($onlyClient !== '') { $sql .= " AND p.patient_code = ?"; $params[] = $onlyClient; }
                if (!$queue) {
                    /* is_lab_request: the status is not the importer's 'completed'
                       (the OpenMRS import writes exactly that, and LabController::
                       store()/WorkflowController/SharedLabController store a real
                       request under 'Requested'); lab_workflow: the exam passed
                       through the laboratory queue (status updated from the board
                       or tagged with the workflow record it was ordered from). */
                    /* 12 Dec 2026: same rows, found through the indexes. The COALESCE form could not use an
                       index, so every call read all of hiv_labs (834k OpenMRS rows, all 'completed') and ran
                       the test-name LIKEs on each - minutes per call while the sidebar badge asks every 45 s,
                       so the calls piled up and slowed the whole server. The request rows are picked first
                       (status index + workflow_record_id index), the rest of the query runs on those only. */
                    $reqIds = $pdo->query("SELECT id FROM hiv_labs WHERE status < 'completed' OR status > 'completed' OR status IS NULL
                                           UNION
                                           SELECT id FROM hiv_labs WHERE workflow_record_id > ''")->fetchAll(PDO::FETCH_COLUMN);
                    /* no lab request at all: nothing to read (the usual answer for the sidebar badge) */
                    $sql .= $reqIds ? ' AND l.id IN (' . implode(',', array_map('intval', $reqIds)) . ')' : ' AND 1 = 0';
                }
                /* Laboratory results only - hiv_labs holds the whole OpenMRS
                   observation dump next to the real exams. Weight, height, next
                   visit date, "Electronic record matches paper form", WHO stage
                   and the like are NOT laboratory results and carry the same
                   'completed' status as an imported exam, so the lab test names
                   filter them out. Applied to every scope, the request-only one
                   included: an exam requested from this module must be a real
                   laboratory exam (an "other exams" free-text entry or a weight
                   saved by an appointment must not invent a queue patient). */
                $sql .= hiv_lab_test_sql('l', $params);
                /* Newest first: a request is logged on its request date, a
                   released one must surface by its result date - ordering on
                   request_date alone hides a result released today behind the
                   request day. The recent list is short, but it has to be the
                   newest ones, so it is ordered and bounded on that same key. */
                $sql .= " ORDER BY " . hiv_labs_sort_expr($pdo) . " DESC, l.id DESC LIMIT " . ($onlyClient !== '' ? 500 : ($queue ? 50000 : 200));
                /* Every branch that adds a placeholder binds a parameter (the
                   catalogue filter now applies to all of them), so always go
                   through a prepared statement. */
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $rows = $stmt;
                /* One row per date and test. CD4 and CD4 COUNT are the same draw
                   under two OpenMRS concepts, the viral load is spelled several
                   ways, and SGPT is filed under the creatinine concept - the
                   preferred label of each group wins (hiv_lab_label_groups). */
                $picked = [];
                $order = [];
                foreach ($rows as $row) {
                    list($group, $rank, $label) = hiv_lab_label_info($row['test_name']);
                    $key = $row['patient_code'] . '|' . strtoupper($group) . '|'
                        . ($row['result_date'] ?: $row['request_date']);
                    if (!isset($picked[$key])) {
                        $picked[$key] = ['row' => $row, 'label' => $label, 'rank' => $rank];
                        $order[] = $key;
                    } elseif ($rank < $picked[$key]['rank']
                        || (($picked[$key]['row']['result_value'] === null || $picked[$key]['row']['result_value'] === '')
                            && $row['result_value'] !== null && $row['result_value'] !== '')) {
                        $picked[$key] = ['row' => $row, 'label' => $label, 'rank' => $rank];
                    }
                }
                foreach ($order as $key) {
                    $row = $picked[$key]['row'];
                    $testName = $picked[$key]['label'];
                    $labs[] = [
                        'id' => 'LAB-' . $row['id'],
                        'rowId' => (int) $row['id'],
                        'clientId' => $row['patient_code'],
                        'medisoftPatientId' => $row['medisoft_patient_id'],
                        'requestDate' => $row['request_date'],
                        'resultDate' => $row['result_date'],
                        'date' => $row['result_date'] ?: $row['request_date'],
                        'tests' => [$testName],
                        'testName' => $testName,
                        'result' => $row['result_value'],
                        'results' => $row['result_value'] !== null && $row['result_value'] !== '' ? [$testName => $row['result_value']] : [],
                        'status' => $row['status'] ?: 'Requested',
                    ];
                }
                $queueOk = true;   /* the read completed - only then may its answer be cached */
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

        if ($queueCache !== null) {
            $json = json_encode(['ok' => true, 'records' => $records], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            if ($queueOk && $json !== false && @file_put_contents($queueCache . '.tmp', $json) !== false) { @rename($queueCache . '.tmp', $queueCache); }
            if ($queueLock) { flock($queueLock, LOCK_UN); fclose($queueLock); }
        }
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

    public function bulkStore()
    {
        $data = HivDatabase::input();
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');

        $pdo = HivDatabase::pdo();
        if (!($pdo instanceof PDO)) HivDatabase::fail('Database unavailable.', 500);

        $pq = $pdo->prepare('SELECT id FROM hiv_patients WHERE patient_code = ? AND is_active = 1 LIMIT 1');
        $pq->execute([$clientId]);
        $patientRowId = $pq->fetchColumn();
        if (!$patientRowId) HivDatabase::fail('Client was not found.', 404);

        $rows = $data['rows'] ?? [];
        if (!is_array($rows) || count($rows) === 0) HivDatabase::fail('At least one exam row is required.');

        // Current logged-in user for recordedBy
        $recordedBy = '';
        if (session_status() === PHP_SESSION_NONE) { @session_start(); }
        $recordedBy = trim((string) ($_SESSION['name'] ?? $_SESSION['valid_user'] ?? ''));

        $ins = $pdo->prepare("INSERT INTO hiv_labs
            (patient_id, test_name, request_date, result_date, result_value, remarks, recorded_by, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Released', NOW(), NOW())");

        $saved = [];
        foreach ($rows as $row) {
            $testName  = trim((string) ($row['testName']  ?? ''));
            $date      = hiv_validate_date(trim((string) ($row['date'] ?? '')));
            $result    = trim((string) ($row['result']    ?? ''));
            $remarks   = trim((string) ($row['remarks']   ?? ''));
            if ($testName === '' || $date === null || $result === '') continue;

            // Route Viral Load to hiv_viral_loads as well
            if (stripos($testName, 'viral load') !== false || stripos($testName, 'vl') !== false) {
                try {
                    $vlResult = preg_replace('/[^\d<>.]/', '', $result) ?: $result;
                    $pdo->prepare("INSERT INTO hiv_viral_loads (patient_id, test_date, result_value, status, created_at)
                        VALUES (?, ?, ?, 'Done', NOW())")
                        ->execute([$patientRowId, $date, $vlResult]);
                    // Update last_viral_load on the patient row
                    $numeric = is_numeric($vlResult) ? (int) $vlResult : null;
                    if ($numeric !== null) {
                        $pdo->prepare("UPDATE hiv_patients SET last_viral_load = ?, last_viral_load_date = ? WHERE id = ?")
                            ->execute([$numeric, $date, $patientRowId]);
                    }
                } catch (Throwable $e) { /* non-fatal */ }
            }

            $ins->execute([$patientRowId, mb_substr($testName, 0, 150), $date, $date,
                           mb_substr($result, 0, 100), mb_substr($remarks, 0, 255), mb_substr($recordedBy, 0, 100)]);
            $saved[] = ['testName' => $testName, 'date' => $date, 'result' => $result, 'remarks' => $remarks];
        }

        if (count($saved) === 0) HivDatabase::fail('No valid rows were provided.');

        hiv_save_event([
            'clientId'  => $clientId,
            'type'      => 'lab_result',
            'date'      => $saved[0]['date'],
            'summary'   => 'Lab results recorded: ' . implode(', ', array_column($saved, 'testName')),
            'details'   => ['rows' => $saved, 'recordedBy' => $recordedBy]
        ]);

        HivDatabase::json(['ok' => true, 'message' => count($saved) . ' result(s) saved.', 'saved' => $saved]);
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
