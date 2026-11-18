<?php
class DrugRefillController
{
    private function stockBaseline()
    {
        return [
            'TDF/3TC/DTG' => ['openingStock' => 5200, 'minimumStock' => 900, 'unit' => 'tablets'],
            'ABC/3TC + DTG' => ['openingStock' => 1300, 'minimumStock' => 220, 'unit' => 'tablets'],
            'TDF/3TC/EFV' => ['openingStock' => 1700, 'minimumStock' => 260, 'unit' => 'tablets'],
            'ABC/3TC + EFV' => ['openingStock' => 900, 'minimumStock' => 150, 'unit' => 'tablets'],
            'AZT/3TC/ATV/r' => ['openingStock' => 780, 'minimumStock' => 120, 'unit' => 'tablets'],
            'AZT/3TC/LPV/r' => ['openingStock' => 640, 'minimumStock' => 100, 'unit' => 'tablets'],
            'AZT/3TC/DTG' => ['openingStock' => 860, 'minimumStock' => 120, 'unit' => 'tablets'],
            'TDF/3TC/ATV/r' => ['openingStock' => 760, 'minimumStock' => 120, 'unit' => 'tablets'],
            'TDF/3TC/LPV/r' => ['openingStock' => 610, 'minimumStock' => 100, 'unit' => 'tablets'],
            'ABC/3TC/ATV/r' => ['openingStock' => 520, 'minimumStock' => 90, 'unit' => 'tablets'],
            'ABC/3TC/LPV/r' => ['openingStock' => 520, 'minimumStock' => 90, 'unit' => 'tablets'],
            'DRV/r + DTG + optimized NRTIs' => ['openingStock' => 260, 'minimumStock' => 45, 'unit' => 'packs'],
            'RAL/ETV/DRV/r' => ['openingStock' => 180, 'minimumStock' => 35, 'unit' => 'packs'],
            'AZT + NVP' => ['openingStock' => 420, 'minimumStock' => 75, 'unit' => 'bottles'],
            'AZT + 3TC + NVP' => ['openingStock' => 400, 'minimumStock' => 75, 'unit' => 'bottles'],
            'NVP prophylaxis' => ['openingStock' => 360, 'minimumStock' => 60, 'unit' => 'bottles'],
            'Cotrimoxazole' => ['openingStock' => 2600, 'minimumStock' => 400, 'unit' => 'tablets']
        ];
    }

    private function quantity($value)
    {
        return max(0, (float) preg_replace('/[^0-9.]/', '', (string) $value));
    }

    private function clientsById($store)
    {
        $clients = [];
        foreach ($store['clients'] as $client) {
            $clients[$client['id'] ?? ''] = $client;
        }
        return $clients;
    }

    private function period()
    {
        $start = hiv_text($_GET, 'start');
        $end = hiv_text($_GET, 'end');
        $month = hiv_text($_GET, 'month');
        if ($start === '' || $end === '') {
            $base = $month !== '' ? $month : date('Y-m');
            $start = date('Y-m-01', strtotime($base . '-01'));
            $end = date('Y-m-t', strtotime($base . '-01'));
        }
        $start = hiv_date($start);
        $end = hiv_date($end, $start);
        return [$start, $end];
    }

    private function ensureStockRow(&$stock, $drug, $unit = 'units')
    {
        if (!isset($stock[$drug])) {
            $stock[$drug] = ['openingStock' => 0, 'minimumStock' => 0, 'unit' => $unit ?: 'units'];
        }
        if (!isset($stock[$drug]['unit']) || $stock[$drug]['unit'] === '') {
            $stock[$drug]['unit'] = $unit ?: 'units';
        }
    }

    private function dateDiffDays($date, $base = null)
    {
        $base = $base ?: hiv_today();
        return (int) floor((strtotime(hiv_date($date)) - strtotime(hiv_date($base))) / 86400);
    }

    private function latestActions($store)
    {
        $actions = [];
        foreach (($store['arvRefillActions'] ?? []) as $action) {
            $clientId = $action['clientId'] ?? '';
            if ($clientId === '') {
                continue;
            }
            $previous = $actions[$clientId]['createdAt'] ?? '';
            if ($previous === '' || ($action['createdAt'] ?? '') >= $previous) {
                $actions[$clientId] = $action;
            }
        }
        return $actions;
    }

    public function index()
    {
        $store = HivDatabase::read();
        $clientsById = $this->clientsById($store);
        [$start, $end] = $this->period();

        $stock = $this->stockBaseline();
        $periodTotals = [];
        $periodReceived = [];
        $daily = [];
        $dispenseHistory = [];
        $receiptHistory = [];
        $alerts = [];

        foreach (($store['arvStockReceipts'] ?? []) as $receipt) {
            $drug = hiv_text($receipt, 'drug', hiv_text($receipt, 'medication'));
            if ($drug === '') {
                continue;
            }
            $date = hiv_date($receipt['receivedDate'] ?? null);
            $quantity = $this->quantity($receipt['quantity'] ?? 0);
            $unit = hiv_text($receipt, 'unit', 'units');
            $minimumStock = $this->quantity($receipt['minimumStock'] ?? $receipt['minStock'] ?? 0);

            $this->ensureStockRow($stock, $drug, $unit);
            $stock[$drug]['unit'] = $unit ?: $stock[$drug]['unit'];
            $stock[$drug]['receivedAllTime'] = ($stock[$drug]['receivedAllTime'] ?? (float) $stock[$drug]['openingStock']) + $quantity;
            if ($date >= $start && $date <= $end) {
                $stock[$drug]['receivedInPeriod'] = ($stock[$drug]['receivedInPeriod'] ?? 0) + $quantity;
                $periodReceived[$drug] = ($periodReceived[$drug] ?? 0) + $quantity;
            }
            if ($minimumStock > 0) {
                $stock[$drug]['minimumStock'] = $minimumStock;
            }

            $expiryDate = hiv_text($receipt, 'expiryDate');
            if ($expiryDate !== '') {
                $currentExpiry = $stock[$drug]['earliestExpiry'] ?? '';
                if ($currentExpiry === '' || $expiryDate < $currentExpiry) {
                    $stock[$drug]['earliestExpiry'] = $expiryDate;
                }
            }
            $stock[$drug]['batches'][] = $receipt;

            $receiptHistory[] = [
                'id' => $receipt['id'] ?? '',
                'date' => $date,
                'type' => 'Received',
                'drug' => $drug,
                'batchNumber' => hiv_text($receipt, 'batchNumber'),
                'quantity' => $quantity,
                'unit' => $unit,
                'source' => hiv_text($receipt, 'source', 'Stock receipt'),
                'expiryDate' => $expiryDate
            ];
        }

        foreach (($store['drugRefills'] ?? []) as $refill) {
            $client = $clientsById[$refill['clientId'] ?? ''] ?? [];
            $date = $refill['dispensedDate'] ?? '';
            $quantity = $this->quantity($refill['quantity'] ?? 0);
            $medications = $refill['medications'] ?? [];
            if (!is_array($medications)) {
                $medications = hiv_list($medications);
            }

            foreach ($medications as $medication) {
                $this->ensureStockRow($stock, $medication, hiv_text($refill, 'unit', 'units'));
                $stock[$medication]['dispensedAllTime'] = ($stock[$medication]['dispensedAllTime'] ?? 0) + $quantity;
                if ($date >= $start && $date <= $end) {
                    $periodTotals[$medication] = ($periodTotals[$medication] ?? 0) + $quantity;
                    $daily[$medication][$date] = ($daily[$medication][$date] ?? 0) + $quantity;
                }
            }

            $programType = hiv_text($refill, 'programType', hiv_text($client, 'programType', 'HIV'));
            $dispenseHistory[] = array_merge($refill, [
                'date' => $date,
                'type' => 'Dispensed',
                'drug' => implode(', ', $medications),
                'clientName' => $client['fullName'] ?? 'Unknown client',
                'patientId' => $client['patientId'] ?? ($client['code'] ?? ''),
                'phone' => $client['phone'] ?? '',
                'programType' => $programType
            ]);
        }

        foreach ($stock as $drug => &$row) {
            $row['drug'] = $drug;
            $row['receivedAllTime'] = $row['receivedAllTime'] ?? (float) $row['openingStock'];
            $row['receivedInPeriod'] = $row['receivedInPeriod'] ?? ($periodReceived[$drug] ?? 0);
            $row['dispensedAllTime'] = $row['dispensedAllTime'] ?? 0;
            $row['dispensedInPeriod'] = $periodTotals[$drug] ?? 0;
            $row['closingStock'] = max(0, (float) $row['receivedAllTime'] - (float) $row['dispensedAllTime']);
            $row['status'] = $row['closingStock'] <= (float) $row['minimumStock'] ? 'Reorder' : 'Available';
            $row['daily'] = $daily[$drug] ?? [];
            $row['batchCount'] = count($row['batches'] ?? []);

            if ($row['status'] === 'Reorder') {
                $alerts[] = [
                    'id' => 'LOW-' . md5($drug),
                    'drug' => $drug,
                    'type' => 'Low Stock',
                    'detail' => 'Estimated balance ' . $row['closingStock'] . ' ' . $row['unit'] . ' is at or below minimum stock ' . $row['minimumStock'],
                    'date' => hiv_today(),
                    'severity' => 'warning'
                ];
            }
        }
        unset($row);

        foreach (($store['arvStockReceipts'] ?? []) as $receipt) {
            $expiryDate = hiv_text($receipt, 'expiryDate');
            if ($expiryDate === '') {
                continue;
            }
            $days = $this->dateDiffDays($expiryDate);
            if ($days <= 90) {
                $alerts[] = [
                    'id' => 'EXP-' . ($receipt['id'] ?? md5(json_encode($receipt))),
                    'drug' => hiv_text($receipt, 'drug', hiv_text($receipt, 'medication')),
                    'type' => $days < 0 ? 'Expired' : 'Expiring',
                    'detail' => 'Batch ' . hiv_text($receipt, 'batchNumber', '-') . ($days < 0 ? ' expired ' . abs($days) . ' days ago' : ' expires in ' . $days . ' days'),
                    'date' => $expiryDate,
                    'severity' => $days < 0 ? 'danger' : 'warning'
                ];
            }
        }

        $actionsByClient = $this->latestActions($store);
        $refillSchedule = [];
        foreach ($store['clients'] as $client) {
            if (($client['status'] ?? 'active') === 'exited') {
                continue;
            }
            $dueDate = $client['nextRefillDate'] ?? ($client['nextAppointmentDate'] ?? '');
            if ($dueDate === '') {
                continue;
            }
            $daysUntil = $this->dateDiffDays($dueDate);
            $status = $daysUntil < 0 ? 'Overdue' : ($daysUntil <= 7 ? 'Due' : 'Upcoming');
            $clientId = $client['id'] ?? '';
            $lastAction = $actionsByClient[$clientId] ?? [];
            $refillSchedule[] = [
                'clientId' => $clientId,
                'clientName' => $client['fullName'] ?? 'Unknown client',
                'patientId' => $client['patientId'] ?? ($client['code'] ?? ''),
                'phone' => $client['phone'] ?? '',
                'drug' => is_array($client['currentMedications'] ?? null) ? implode(', ', $client['currentMedications']) : ($client['regimen'] ?? '-'),
                'dueDate' => $dueDate,
                'daysUntil' => $daysUntil,
                'status' => $status,
                'followUpAction' => $lastAction['action'] ?? '',
                'followUpNotes' => $lastAction['notes'] ?? '',
                'followUpDate' => $lastAction['followUpDate'] ?? ''
            ];
        }
        usort($refillSchedule, fn($a, $b) => strcmp((string) ($a['dueDate'] ?? ''), (string) ($b['dueDate'] ?? '')));

        $periodDispensing = array_values(array_filter($dispenseHistory, fn($row) => ($row['dispensedDate'] ?? '') >= $start && ($row['dispensedDate'] ?? '') <= $end));
        $reportByDrug = [];
        $reportByProgram = [];
        foreach ($periodDispensing as $row) {
            $medications = $row['medications'] ?? [];
            if (!is_array($medications)) {
                $medications = hiv_list($medications);
            }
            foreach ($medications as $medication) {
                $reportByDrug[$medication] = ($reportByDrug[$medication] ?? 0) + $this->quantity($row['quantity'] ?? 0);
            }
            $program = hiv_text($row, 'programType', 'HIV');
            $reportByProgram[$program] = ($reportByProgram[$program] ?? 0) + $this->quantity($row['quantity'] ?? 0);
        }

        $combinedHistory = array_merge($receiptHistory, $dispenseHistory);
        usort($combinedHistory, fn($a, $b) => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));
        usort($dispenseHistory, fn($a, $b) => strcmp((string) ($b['dispensedDate'] ?? ''), (string) ($a['dispensedDate'] ?? '')));
        usort($alerts, fn($a, $b) => strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? '')));

        HivDatabase::json([
            'ok' => true,
            'period' => ['start' => $start, 'end' => $end],
            'stock' => array_values($stock),
            'history' => $dispenseHistory,
            'receipts' => array_values($store['arvStockReceipts'] ?? []),
            'combinedHistory' => $combinedHistory,
            'refillSchedule' => $refillSchedule,
            'alerts' => $alerts,
            'dispensingReport' => [
                'rows' => $periodDispensing,
                'byDrug' => $reportByDrug,
                'byProgram' => $reportByProgram
            ],
            'summary' => [
                'receivedInPeriod' => array_sum($periodReceived),
                'dispensedInPeriod' => array_sum($periodTotals),
                'estimatedBalance' => array_sum(array_map(fn($row) => $row['closingStock'] ?? 0, $stock)),
                'lowStock' => count(array_filter($stock, fn($row) => ($row['status'] ?? '') === 'Reorder')),
                'alerts' => count($alerts)
            ],
            'periodTotals' => $periodTotals,
            'periodReceived' => $periodReceived,
            'daily' => $daily
        ]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');
        $index = HivDatabase::findClientIndex($store, $clientId);
        if ($index < 0) HivDatabase::fail('Client was not found.', 404);

        $dispensedDate = hiv_date($data['dispensedDate'] ?? null);
        $daysSupplied = max(1, (int) ($data['refillDays'] ?? $data['daysSupplied'] ?? 30));
        $nextRefillDate = hiv_date($data['nextRefillDate'] ?? null, hiv_plus_days($dispensedDate, $daysSupplied));
        $medications = hiv_list($data['medications'] ?? $data['medication'] ?? '');
        if (!$medications) HivDatabase::fail('Medication is required.');
        $quantity = $this->quantity($data['quantity'] ?? 0);
        if ($quantity <= 0) HivDatabase::fail('Quantity is required.');

        $refill = [
            'id' => hiv_next_id('DRUG', $store['drugRefills']),
            'clientId' => $clientId,
            'programType' => hiv_text($data, 'programType', 'HIV'),
            'medications' => $medications,
            'quantity' => $quantity,
            'unit' => hiv_text($data, 'unit', 'tablets'),
            'batchNumber' => hiv_text($data, 'batchNumber'),
            'expiryDate' => hiv_text($data, 'expiryDate') !== '' ? hiv_date($data['expiryDate']) : '',
            'dispensedDate' => $dispensedDate,
            'daysSupplied' => $daysSupplied,
            'nextRefillDate' => $nextRefillDate,
            'adherence' => hiv_text($data, 'adherence', 'Good'),
            'dispensedBy' => hiv_text($data, 'dispensedBy'),
            'pharmacyNotes' => hiv_text($data, 'pharmacyNotes')
        ];

        $store['drugRefills'][] = $refill;
        $store['clients'][$index] = array_merge($store['clients'][$index], [
            'lastRefillDate' => $dispensedDate,
            'nextRefillDate' => $nextRefillDate,
            'currentMedications' => $medications,
            'regimen' => hiv_text($data, 'regimen', $store['clients'][$index]['regimen'] ?? $medications[0]),
            'nextAppointmentDate' => $nextRefillDate
        ]);
        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => $clientId,
            'type' => 'drug_refill',
            'date' => $dispensedDate,
            'summary' => 'Drug refill: ' . implode(', ', $medications),
            'details' => $refill
        ];

        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'Drug refill saved.', 'refill' => $refill]);
    }

    public function receiveStock()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();

        $drug = hiv_text($data, 'drug', hiv_text($data, 'medication'));
        $batchNumber = hiv_text($data, 'batchNumber', hiv_text($data, 'batch'));
        $source = hiv_text($data, 'source');
        $quantity = $this->quantity($data['quantity'] ?? 0);
        $minimumStock = $this->quantity($data['minimumStock'] ?? $data['minStock'] ?? 0);
        $expiryRaw = hiv_text($data, 'expiryDate', hiv_text($data, 'expiry'));

        if ($drug === '') HivDatabase::fail('Drug is required.');
        if ($batchNumber === '') HivDatabase::fail('Batch number is required.');
        if ($source === '') HivDatabase::fail('Source is required.');
        if ($quantity <= 0) HivDatabase::fail('Quantity must be positive.');
        if ($minimumStock <= 0) HivDatabase::fail('Minimum stock must be positive.');
        if ($expiryRaw === '') HivDatabase::fail('Expiry date is required.');

        $expiryDate = hiv_date($expiryRaw);
        if ($expiryDate <= hiv_today()) {
            HivDatabase::fail('Expiry date must be in the future.');
        }

        $receipt = [
            'id' => hiv_next_id('ARVSTK', $store['arvStockReceipts']),
            'drug' => $drug,
            'batchNumber' => $batchNumber,
            'expiryDate' => $expiryDate,
            'minimumStock' => $minimumStock,
            'source' => $source,
            'quantity' => $quantity,
            'unit' => hiv_text($data, 'unit', 'tablets'),
            'receivedDate' => hiv_date($data['receivedDate'] ?? null),
            'receivedBy' => hiv_text($data, 'receivedBy'),
            'notes' => hiv_text($data, 'notes'),
            'createdAt' => date('c')
        ];

        $store['arvStockReceipts'][] = $receipt;
        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => null,
            'type' => 'arv_stock_receipt',
            'date' => $receipt['receivedDate'],
            'summary' => 'ARV stock received: ' . $drug . ' batch ' . $batchNumber,
            'details' => $receipt
        ];

        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'ARV stock received.', 'receipt' => $receipt]);
    }

    public function saveRefillAction()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $clientId = hiv_text($data, 'clientId');
        $action = hiv_text($data, 'action');
        if ($clientId === '') HivDatabase::fail('Client is required.');
        if ($action === '') HivDatabase::fail('Follow-up action is required.');
        $index = HivDatabase::findClientIndex($store, $clientId);
        if ($index < 0) HivDatabase::fail('Client was not found.', 404);

        $record = [
            'id' => hiv_next_id('RFA', $store['arvRefillActions']),
            'clientId' => $clientId,
            'action' => $action,
            'status' => hiv_text($data, 'status', 'Planned'),
            'followUpDate' => hiv_date($data['followUpDate'] ?? null),
            'notes' => hiv_text($data, 'notes'),
            'createdAt' => date('c')
        ];

        $store['arvRefillActions'][] = $record;
        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => $clientId,
            'type' => 'arv_refill_followup',
            'date' => $record['followUpDate'],
            'summary' => 'ARV refill follow-up: ' . $action,
            'details' => $record
        ];

        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'Refill follow-up action saved.', 'action' => $record]);
    }
}
