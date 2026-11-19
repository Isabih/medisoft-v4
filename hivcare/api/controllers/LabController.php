<?php
class LabController
{
    public function index()
    {
        $store = HivDatabase::read();
        $labs = $store['labs'] ?? [];
        
        // --- MEDISOFT SYNC ---
        try {
            $pdo = HivDatabase::pdo();
            foreach ($labs as &$lab) {
                $medisoftId = (int) str_replace('HIV-', '', $lab['clientId']);
                if ($medisoftId > 0 && ($lab['status'] === 'Requested' || $lab['status'] === 'Processing' || $lab['status'] === 'Collected')) {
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
                        // You can save this back to store if you want it permanent, but doing it on the fly is fine.
                    }
                }
            }
            unset($lab);
        } catch (Exception $e) {}
        // ---------------------
        $clientMap = [];
        foreach (($store['clients'] ?? []) as $client) {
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

        usort($records, function ($a, $b) {
            return strcmp((string) ($b['requestDate'] ?? ''), (string) ($a['requestDate'] ?? ''));
        });

        HivDatabase::json(['ok' => true, 'records' => $records]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');
        if (HivDatabase::findClientIndex($store, $clientId) < 0) HivDatabase::fail('Client was not found.', 404);

        $tests = hiv_list($data['labTests'] ?? '');
        $other = hiv_text($data, 'otherTests');
        if ($other !== '') $tests[] = $other;
        if (!$tests) HivDatabase::fail('At least one lab test is required.');

        $lab = [
            'id' => hiv_next_id('LAB', $store['labs']),
            'clientId' => $clientId,
            'requestDate' => hiv_date($data['date'] ?? null),
            'tests' => $tests,
            'priority' => hiv_text($data, 'priority', 'Routine'),
            'status' => hiv_text($data, 'labStatus', 'Requested'),
            'requestCategory' => hiv_text($data, 'requestCategory'),
            'clinicalIndication' => hiv_text($data, 'clinicalIndication'),
            'pregnancyStatus' => hiv_text($data, 'pregnancyStatus'),
            'notes' => hiv_text($data, 'notes')
        ];

        $store['labs'][] = $lab;
        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => $clientId,
            'type' => 'lab_request',
            'date' => $lab['requestDate'],
            'summary' => 'Lab request: ' . implode(', ', $tests),
            'details' => $lab
        ];

        $this->resolveLabWaitingListItem($store, $clientId);
        
        // --- MEDISOFT INTEGRATION ---
        try {
            $pdo = HivDatabase::pdo();
            $clientIndex = HivDatabase::findClientIndex($store, $clientId);
            $clientObj = $clientIndex >= 0 ? $store['clients'][$clientIndex] : [];
            $medisoftId = (int) str_replace('HIV-', '', $clientId);
            
            // Get requesting service ID (e.g. HIV Follow-up)
            $requestingServiceName = $clientObj['service'] ?? 'HIV Follow-up';
            $stmtSrv = $pdo->prepare('SELECT id FROM services WHERE service = ? LIMIT 1');
            $stmtSrv->execute([$requestingServiceName]);
            $srvRow = $stmtSrv->fetch();
            $requestingServiceId = $srvRow ? $srvRow['id'] : 1; // fallback to OPD
            
            // Get LABORATORY service ID for the queue
            $stmtLab = $pdo->prepare('SELECT id FROM services WHERE service = "LABORATORY" LIMIT 1');
            $stmtLab->execute();
            $labRow = $stmtLab->fetch();
            $labServiceId = $labRow ? $labRow['id'] : 16;
            
            // Insert each test into lab_results -> goes to the LABORATORY service queue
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

            // Put client in LABORATORY waiting queue (once per request, only when tests were sent)
            if ($sentToLab) {
                $stmtToken = $pdo->prepare('SELECT MAX(token) as max_t FROM clientts WHERE date = CURDATE() AND service_id = ?');
                $stmtToken->execute([$labServiceId]);
                $tokenRow = $stmtToken->fetch();
                $nextToken = ($tokenRow && $tokenRow['max_t']) ? ((int)$tokenRow['max_t'] + 1) : 1;

                $stmtTs = $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, date, time, user_id, discharge) VALUES (?, ?, ?, CURDATE(), NOW(), 1, 0)");
                $stmtTs->execute([$medisoftId, $labServiceId, $nextToken]);
            }

        } catch (Exception $e) {
            // Log or ignore to prevent breaking the flow if Medisoft db fails
        }
        // -----------------------------
        HivDatabase::write($store);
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
        $store = HivDatabase::read();
        $id = hiv_text($data, 'id');
        if ($id === '') HivDatabase::fail('Lab request id is required.');

        $found = false;
        foreach (($store['labs'] ?? []) as $index => $lab) {
            if (($lab['id'] ?? '') !== $id) continue;
            $found = true;

            $patch = $data;
            unset($patch['id']);
            unset($patch['route']);

            // Keep canonical fields consistent.
            if (isset($patch['collectionDate'])) $patch['collectionDate'] = hiv_date($patch['collectionDate']);
            if (isset($patch['packedDate'])) $patch['packedDate'] = hiv_date($patch['packedDate']);
            if (isset($patch['dispatchedDate'])) $patch['dispatchedDate'] = hiv_date($patch['dispatchedDate']);
            if (isset($patch['receivedAtLabDate'])) $patch['receivedAtLabDate'] = hiv_date($patch['receivedAtLabDate']);
            if (isset($patch['queuedDate'])) $patch['queuedDate'] = hiv_date($patch['queuedDate']);
            if (isset($patch['analyzedDate'])) $patch['analyzedDate'] = hiv_date($patch['analyzedDate']);
            if (isset($patch['validatedDate'])) $patch['validatedDate'] = hiv_date($patch['validatedDate']);
            if (isset($patch['resultDate'])) $patch['resultDate'] = hiv_date($patch['resultDate']);
            if (isset($patch['releasedDate'])) $patch['releasedDate'] = hiv_date($patch['releasedDate']);

            // Derive status from stage when provided.
            $stage = strtolower((string) ($patch['stage'] ?? $lab['stage'] ?? ''));
            if ($stage !== '') {
                $lab['stage'] = $patch['stage'];
                if (strpos($stage, 'reject') !== false) $lab['status'] = 'Rejected';
                else if (strpos($stage, 'release') !== false) $lab['status'] = 'Released';
                else if (strpos($stage, 'validat') !== false) $lab['status'] = 'Validated';
                else if (strpos($stage, 'process') !== false || strpos($stage, 'analy') !== false) $lab['status'] = 'Processing';
                else if (strpos($stage, 'receiv') !== false) $lab['status'] = 'Received';
                else if (strpos($stage, 'transit') !== false) $lab['status'] = 'In Transit';
                else if (strpos($stage, 'collect') !== false) $lab['status'] = 'Collected';
                else if (strpos($stage, 'request') !== false) $lab['status'] = 'Requested';
            }

            $store['labs'][$index] = array_merge($lab, $patch);

            $store['events'][] = [
                'id' => hiv_next_id('EV', $store['events']),
                'clientId' => $store['labs'][$index]['clientId'] ?? '',
                'type' => 'lab_update',
                'date' => hiv_today(),
                'summary' => 'Lab update: ' . $id,
                'details' => $patch
            ];
            break;
        }

        if (!$found) HivDatabase::fail('Lab request was not found.', 404);

        $clientId = $store['labs'][$index]['clientId'] ?? '';
        if ($clientId !== '') {
            $this->resolveLabWaitingListItem($store, $clientId);
        }

        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'Lab record updated.', 'lab' => $store['labs']]);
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
        
        if (!empty($store['waitingList'])) {
            foreach ($store['waitingList'] as &$wlt) {
                if ($wlt['clientId'] === $clientId && $wlt['service'] === 'Laboratory Management' && ($wlt['status'] ?? '') === 'Waiting') {
                    $wlt['status'] = 'Served';
                    $wlt['resolvedDate'] = hiv_today();
                }
            }
            unset($wlt);
        }

        // Also mark today's lab appointment as Served
        $today = hiv_today();
        if (!empty($store['appointments'])) {
            foreach ($store['appointments'] as &$apt) {
                if ($apt['clientId'] === $clientId && ($apt['scheduledDate'] ?? '') === $today && ($apt['status'] ?? '') === 'Scheduled') {
                    $type = $apt['visitType'] ?? '';
                    if ($type === 'Laboratory Exams') {
                        $apt['status'] = 'Served';
                        $apt['resolvedDate'] = $today;
                    }
                }
            }
            unset($apt);
        }
    }
}
