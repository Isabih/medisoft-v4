<?php
class ReportController
{
    public function save()
    {
        $data = HivDatabase::input();
        $fromDate = trim((string) ($data['fromDate'] ?? ''));
        $toDate = trim((string) ($data['toDate'] ?? ''));
        $values = $data['values'] ?? [];

        if ($fromDate === '' || $toDate === '') {
            HivDatabase::fail('From Date and To Date are required.');
        }

        if (!is_array($values) || count($values) === 0) {
            HivDatabase::fail('Report values are required.');
        }

        $store = HivDatabase::read();
        $report = [
            'id' => hiv_next_id('RPT', $store['savedReports']),
            'type' => 'HMIS HIV Monthly Report',
            'facility' => trim((string) ($data['facility'] ?? '')),
            'district' => trim((string) ($data['district'] ?? '')),
            'reportYear' => trim((string) ($data['reportYear'] ?? '')),
            'reportMonth' => trim((string) ($data['reportMonth'] ?? '')),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'periodDate' => trim((string) ($data['periodDate'] ?? '')),
            'savedAt' => date('c'),
            'values' => $values
        ];

        $store['savedReports'][] = $report;
        HivDatabase::audit($store, 'Save HMIS HIV Report', [
            'reportId' => $report['id'],
            'period' => $fromDate . ' to ' . $toDate,
            'facility' => $report['facility'],
            'valueCount' => count($values)
        ]);
        HivDatabase::write($store);

        HivDatabase::json([
            'ok' => true,
            'message' => 'HMIS HIV report saved.',
            'report' => [
                'id' => $report['id'],
                'savedAt' => $report['savedAt'],
                'valueCount' => count($values)
            ]
        ]);
    }

    private function countBy($items, $field, $fallback = 'Unassigned')
    {
        $counts = [];
        foreach ($items as $item) {
            $value = trim((string) ($item[$field] ?? ''));
            $value = $value !== '' ? $value : $fallback;
            $counts[$value] = ($counts[$value] ?? 0) + 1;
        }
        ksort($counts);
        return $counts;
    }

    private function countMedications($clients)
    {
        $counts = [];
        foreach ($clients as $client) {
            foreach (($client['currentMedications'] ?? []) as $medication) {
                $counts[$medication] = ($counts[$medication] ?? 0) + 1;
            }
        }
        ksort($counts);
        return $counts;
    }

    private function inPeriod($date, $start, $end)
    {
        return $date && $date >= $start && $date <= $end;
    }

    private function indicator($code, $label, $value, $description = '')
    {
        return [
            'code' => $code,
            'label' => $label,
            'value' => $value,
            'description' => $description
        ];
    }

    private function percentage($numerator, $denominator)
    {
        if ($denominator <= 0) {
            return '0%';
        }
        return round(($numerator / $denominator) * 100, 1) . '%';
    }

    private function parsePeriod()
    {
        $periodType = strtolower(trim((string) ($_GET['periodType'] ?? 'month')));
        if (!in_array($periodType, ['month', 'quarter', 'year'], true)) {
            $periodType = 'month';
        }

        $parseDate = function ($value) {
            $value = trim((string) $value);
            if ($value === '') {
                return null;
            }
            foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
                $candidate = DateTime::createFromFormat('!' . $format, $value);
                if ($candidate && $candidate->format($format) === $value) {
                    return $candidate;
                }
            }
            return null;
        };

        $fromDate = $parseDate($_GET['fromDate'] ?? '');
        $toDate = $parseDate($_GET['toDate'] ?? '');
        $rawDate = trim((string) ($_GET['periodDate'] ?? ''));
        $rawMonth = trim((string) ($_GET['period'] ?? ''));
        $date = null;

        if ($rawDate !== '') $date = $parseDate($rawDate);

        if (!$date && preg_match('/^\d{4}-\d{2}$/', $rawMonth)) {
            $date = DateTime::createFromFormat('!Y-m-d', $rawMonth . '-01');
        }

        if (!$date) {
            $date = new DateTime();
        }

        if ($fromDate && $toDate) {
            $startDate = clone $fromDate;
            $endDate = clone $toDate;
            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
            $date = clone $endDate;
        } else {
            $startDate = clone $date;
            $endDate = clone $date;
            if ($periodType === 'year') {
                $startDate->modify('first day of January this year');
                $endDate->modify('last day of December this year');
            } elseif ($periodType === 'quarter') {
                $quarterStartMonth = ((int) floor(((int) $date->format('n') - 1) / 3) * 3) + 1;
                $startDate->setDate((int) $date->format('Y'), $quarterStartMonth, 1);
                $endDate = clone $startDate;
                $endDate->modify('+3 months -1 day');
            } else {
                $startDate->modify('first day of this month');
                $endDate->modify('last day of this month');
            }
        }

        $rangeLabel = $startDate->format('d M Y') . ' - ' . $endDate->format('d M Y');

        return [
            'month' => $date->format('Y-m'),
            'date' => $date->format('Y-m-d'),
            'displayDate' => $date->format('d/m/Y'),
            'start' => $startDate->format('Y-m-d'),
            'end' => $endDate->format('Y-m-d'),
            'periodType' => $periodType,
            'label' => ucfirst($periodType) . ': ' . $rangeLabel
        ];
    }

    private function ageYears($dob, $atDate)
    {
        if (!$dob) return null;
        try {
            return (new DateTime($dob))->diff(new DateTime($atDate))->y;
        } catch (Exception $e) {
            return null;
        }
    }

    private function ageDays($dob, $atDate)
    {
        if (!$dob) return null;
        try {
            return (new DateTime($dob))->diff(new DateTime($atDate))->days;
        } catch (Exception $e) {
            return null;
        }
    }

    private function row($code, $label, $value, $note = '', $cells = [])
    {
        return [
            'code' => $code,
            'label' => $label,
            'value' => $value,
            'note' => $note,
            'cells' => $cells
        ];
    }

    private function ageSexKeys()
    {
        return [
            'lt2_m', 'lt2_f',
            '2_4_m', '2_4_f',
            '5_9_m', '5_9_f',
            '10_14_m', '10_14_f',
            '15_19_m', '15_19_f',
            '20_24_m', '20_24_f',
            '25_49_m', '25_49_f',
            '50_64_m', '50_64_f',
            '65plus_m', '65plus_f'
        ];
    }

    private function emptyAgeSexCounts()
    {
        return array_fill_keys($this->ageSexKeys(), 0);
    }

    private function sexBucket($sex)
    {
        $value = strtolower(trim((string) $sex));
        if (strpos($value, 'female') !== false || $value === 'f') return 'f';
        if (strpos($value, 'male') !== false || $value === 'm') return 'm';
        return null;
    }

    private function ageBucket($age)
    {
        if ($age === null) return null;
        if ($age < 2) return 'lt2';
        if ($age <= 4) return '2_4';
        if ($age <= 9) return '5_9';
        if ($age <= 14) return '10_14';
        if ($age <= 19) return '15_19';
        if ($age <= 24) return '20_24';
        if ($age <= 49) return '25_49';
        if ($age <= 64) return '50_64';
        return '65plus';
    }

    private function ageSexCounts($clients, $atDate)
    {
        $counts = $this->emptyAgeSexCounts();
        foreach ($clients as $client) {
            $age = $this->ageYears($client['dob'] ?? null, $atDate);
            $ageBucket = $this->ageBucket($age);
            $sexBucket = $this->sexBucket($client['sex'] ?? '');
            if ($ageBucket && $sexBucket) {
                $counts[$ageBucket . '_' . $sexBucket]++;
            }
        }
        return $counts;
    }

    private function regimenSexCounts($clients, $atDate)
    {
        $counts = ['ped_m' => 0, 'ped_f' => 0, 'adult_m' => 0, 'adult_f' => 0];
        foreach ($clients as $client) {
            $age = $this->ageYears($client['dob'] ?? null, $atDate);
            $sexBucket = $this->sexBucket($client['sex'] ?? '');
            if ($age === null || !$sexBucket) continue;
            $prefix = $age < 15 ? 'ped' : 'adult';
            $counts[$prefix . '_' . $sexBucket]++;
        }
        return $counts;
    }

    private function clientsForRows($rows, $clientById)
    {
        $clients = [];
        foreach ($rows as $row) {
            $clientId = $row['clientId'] ?? '';
            if ($clientId !== '' && isset($clientById[$clientId])) {
                $clients[] = $clientById[$clientId];
            }
        }
        return $clients;
    }

    private function workflowRecords($records, $type)
    {
        return array_values(array_filter($records, fn($record) => ($record['type'] ?? '') === $type));
    }

    private function workflowCountWhere($records, $type, $predicate)
    {
        return count(array_filter($this->workflowRecords($records, $type), function ($record) use ($predicate) {
            $data = is_array($record['data'] ?? null) ? $record['data'] : [];
            return $predicate($data, $record);
        }));
    }

    private function workflowTableCount($records, $type, $tableKey, $predicate = null)
    {
        $count = 0;
        foreach ($this->workflowRecords($records, $type) as $record) {
            $data = is_array($record['data'] ?? null) ? $record['data'] : [];
            foreach (($data[$tableKey] ?? []) as $row) {
                if (!$predicate || $predicate($row, $record)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    private function viewOptions()
    {
        return [
            ['value' => 'all', 'label' => 'All HIV clients'],
            ['value' => 'current-medication', 'label' => 'Current medication'],
            ['value' => 'regimen-line', 'label' => 'Regimen line'],
            ['value' => 'first-line', 'label' => 'First line'],
            ['value' => 'second-line', 'label' => 'Second line'],
            ['value' => 'third-line', 'label' => 'Third line'],
            ['value' => 'dsdm-group', 'label' => 'DSDM group'],
            ['value' => 'pregnant', 'label' => 'Pregnant clients'],
            ['value' => 'unsuppressed', 'label' => 'Unsuppressed viral load'],
            ['value' => 'missed-appointment', 'label' => 'Missed appointment'],
            ['value' => 'transferred-out', 'label' => 'Transferred out'],
            ['value' => 'lost-to-follow-up', 'label' => 'Lost to follow-up']
        ];
    }

    private function viewLabel($view)
    {
        foreach ($this->viewOptions() as $option) {
            if ($option['value'] === $view) {
                return $option['label'];
            }
        }
        return 'All HIV clients';
    }

    private function filteredClients($clients, $view, $medication, $line, $dsdm)
    {
        return array_values(array_filter($clients, function ($client) use ($view, $medication, $line, $dsdm) {
            $pregnancy = strtolower((string) ($client['pregnancyStatus'] ?? ''));
            $exitReason = strtolower((string) ($client['exitReason'] ?? ''));
            $status = strtolower((string) ($client['status'] ?? 'active'));

            switch ($view) {
                case 'current-medication':
                    return $medication === '' || in_array($medication, $client['currentMedications'] ?? [], true);
                case 'regimen-line':
                    return $line === '' || ($client['regimenLine'] ?? '') === $line;
                case 'first-line':
                    return ($client['regimenLine'] ?? '') === 'First line';
                case 'second-line':
                    return ($client['regimenLine'] ?? '') === 'Second line';
                case 'third-line':
                    return ($client['regimenLine'] ?? '') === 'Third line';
                case 'dsdm-group':
                    return $dsdm === '' || ($client['dsdmGroup'] ?? '') === $dsdm;
                case 'pregnant':
                    return strpos($pregnancy, 'pregnant') !== false;
                case 'unsuppressed':
                    return in_array(($client['viralLoadStatus'] ?? ''), ['Unsuppressed', 'Failed'], true);
                case 'missed-appointment':
                    return ($client['statusLabel'] ?? '') === 'Missed visit' || (int) ($client['missedDays'] ?? 0) > 0;
                case 'transferred-out':
                    return $status === 'exited' && strpos($exitReason, 'transfer') !== false;
                case 'lost-to-follow-up':
                    return $status === 'exited' && strpos($exitReason, 'lost') !== false;
                default:
                    return true;
            }
        }));
    }

    public function index()
    {
        $store = HivDatabase::read();
        $clients = array_map('hiv_enrich_client', $store['clients']);
        $summary = hiv_summary($clients);
        $view = trim((string) ($_GET['view'] ?? 'all'));
        $viewValues = array_column($this->viewOptions(), 'value');
        if (!in_array($view, $viewValues, true)) {
            $view = 'all';
        }
        $selectedMedication = trim((string) ($_GET['medication'] ?? ''));
        $selectedLine = trim((string) ($_GET['line'] ?? ''));
        $selectedDsdm = trim((string) ($_GET['dsdm'] ?? ''));
        if ($selectedMedication === 'all') $selectedMedication = '';
        if ($selectedLine === 'all') $selectedLine = '';
        if ($selectedDsdm === 'all') $selectedDsdm = '';

        $periodInfo = $this->parsePeriod();
        $period = $periodInfo['month'];
        $start = $periodInfo['start'];
        $end = $periodInfo['end'];

        $periodClients = array_values(array_filter($clients, fn($client) => $this->inPeriod($client['enrollmentDate'] ?? '', $start, $end)));
        $periodConsultations = array_values(array_filter($store['consultations'], fn($row) => $this->inPeriod($row['visitDate'] ?? '', $start, $end)));
        $periodLabs = array_values(array_filter($store['labs'], fn($row) => $this->inPeriod($row['requestDate'] ?? '', $start, $end)));
        $periodViralLoads = array_values(array_filter($store['viralLoads'], fn($row) => $this->inPeriod($row['resultDate'] ?? '', $start, $end)));
        $periodRefills = array_values(array_filter($store['drugRefills'], fn($row) => $this->inPeriod($row['dispensedDate'] ?? '', $start, $end)));
        $periodAppointments = array_values(array_filter($store['appointments'], fn($row) => $this->inPeriod($row['scheduledDate'] ?? '', $start, $end)));
        $periodExits = array_values(array_filter($store['exits'], fn($row) => $this->inPeriod($row['exitDate'] ?? '', $start, $end)));
        $periodWorkflowRecords = array_values(array_filter($store['workflowRecords'] ?? [], fn($row) => $this->inPeriod($row['recordDate'] ?? '', $start, $end)));

        $activeClients = array_values(array_filter($clients, fn($client) => ($client['status'] ?? '') !== 'exited'));
        $activeOnArtClients = array_values(array_filter($activeClients, fn($client) => !empty($client['artStartDate'])));
        $activeArtCount = count($activeOnArtClients);
        $activeLines = $this->countBy($activeOnArtClients, 'regimenLine', 'Unassigned');
        $clientsWithViralLoad = array_values(array_filter($activeOnArtClients, fn($client) => trim((string) ($client['lastViralLoad'] ?? '')) !== ''));
        $suppressedClients = array_values(array_filter($clientsWithViralLoad, fn($client) => ($client['viralLoadStatus'] ?? '') === 'Suppressed'));
        $filteredClients = $this->filteredClients($clients, $view, $selectedMedication, $selectedLine, $selectedDsdm);
        $vlStatus = $this->countBy($clients, 'viralLoadStatus', 'Pending');
        $appointmentsByStatus = $this->countBy($periodAppointments, 'status', 'Scheduled');
        $exitsByReason = $this->countBy($periodExits, 'reason', 'Unspecified');
        $labTests = [];
        foreach ($periodLabs as $lab) {
            foreach (($lab['tests'] ?? []) as $test) {
                $labTests[$test] = ($labTests[$test] ?? 0) + 1;
            }
        }
        ksort($labTests);

        $refillMedications = [];
        foreach ($periodRefills as $refill) {
            foreach (($refill['medications'] ?? []) as $medication) {
                $refillMedications[$medication] = ($refillMedications[$medication] ?? 0) + 1;
            }
        }
        ksort($refillMedications);

        $eacStarted = count(array_filter($periodViralLoads, function ($row) {
            $value = strtolower((string) ($row['enhancedAdherenceCounseling'] ?? ''));
            return strpos($value, 'start') !== false || strpos($value, 'yes') !== false || strpos($value, 'done') !== false;
        }));
        $repeatVlScheduled = count(array_filter($periodViralLoads, fn($row) => !empty($row['repeatViralLoadDate'])));
        $vlPending = count(array_filter($store['viralLoads'], function ($row) use ($start, $end) {
            return $this->inPeriod($row['requestDate'] ?? '', $start, $end)
                && (($row['classification'] ?? '') === 'Pending' || trim((string) ($row['resultCopiesMl'] ?? '')) === '');
        }));

        $pregnantOrBreastfeeding = count(array_filter($clients, function ($client) {
            $status = strtolower((string) ($client['pregnancyStatus'] ?? ''));
            return strpos($status, 'pregnant') !== false || strpos($status, 'breast') !== false;
        }));

        $tbPositive = count(array_filter($clients, function ($client) {
            $tb = strtolower((string) ($client['tbStatus'] ?? ''));
            return strpos($tb, 'positive') !== false || strpos($tb, 'treatment') !== false;
        }));

        $clientById = [];
        foreach ($clients as $client) {
            $clientById[$client['id']] = $client;
        }

        $testingRecords = $this->workflowRecords($periodWorkflowRecords, 'hiv-testing');
        $positiveTestingRows = array_values(array_filter($testingRecords, function ($record) {
            $data = is_array($record['data'] ?? null) ? $record['data'] : [];
            return stripos((string) ($data['finalResult'] ?? ''), 'positive') !== false;
        }));
        $linkedPositiveRows = array_values(array_filter($positiveTestingRows, function ($record) use ($clientById) {
            $clientId = $record['clientId'] ?? '';
            return $clientId !== '' && !empty($clientById[$clientId]['enrollmentDate']);
        }));
        $indexPartnerTests = $this->workflowTableCount($periodWorkflowRecords, 'discordant-couples', 'partnerTests')
            + $this->workflowTableCount($periodWorkflowRecords, 'hiv-cbs', 'partnerTests');
        $indexPartnerPositive = $this->workflowTableCount($periodWorkflowRecords, 'discordant-couples', 'partnerTests', fn($row) => stripos((string) ($row['result'] ?? ''), 'positive') !== false)
            + $this->workflowTableCount($periodWorkflowRecords, 'hiv-cbs', 'partnerTests', fn($row) => stripos((string) ($row['result'] ?? ''), 'positive') !== false);

        $vmmcRecords = $this->workflowRecords($periodWorkflowRecords, 'vmmc');
        $vmmcSurgical = $this->workflowCountWhere($periodWorkflowRecords, 'vmmc', fn($data) => stripos((string) ($data['circumcisionMethod'] ?? ''), 'surgical') !== false);
        $vmmcDevice = $this->workflowCountWhere($periodWorkflowRecords, 'vmmc', fn($data) => stripos((string) ($data['circumcisionMethod'] ?? ''), 'device') !== false);
        $vmmcHivTested = $this->workflowCountWhere($periodWorkflowRecords, 'vmmc', fn($data) => strtolower((string) ($data['hivTested'] ?? '')) === 'yes');
        $vmmcHivPositive = $this->workflowCountWhere($periodWorkflowRecords, 'vmmc', fn($data) => stripos((string) ($data['hivTestResult'] ?? ''), 'positive') !== false);
        $vmmcModerateAe = $this->workflowCountWhere($periodWorkflowRecords, 'vmmc', fn($data) => stripos((string) ($data['adverseEventSeverity'] ?? ''), 'moderate') !== false);
        $vmmcSevereAe = $this->workflowCountWhere($periodWorkflowRecords, 'vmmc', fn($data) => stripos((string) ($data['adverseEventSeverity'] ?? ''), 'severe') !== false);
        $vmmcVaccinated = $this->workflowCountWhere($periodWorkflowRecords, 'vmmc', fn($data) => strtolower((string) ($data['tetanusVaccinated'] ?? '')) === 'yes');

        $discordantRecords = $this->workflowRecords($periodWorkflowRecords, 'discordant-couples');
        $discordantPrepEligible = $this->workflowCountWhere($periodWorkflowRecords, 'discordant-couples', fn($data) => stripos((string) ($data['prepOffered'] ?? ''), 'yes') !== false);
        $prepRecords = $this->workflowRecords($periodWorkflowRecords, 'prep-management');
        $prepActive = $this->workflowCountWhere($periodWorkflowRecords, 'prep-management', fn($data) => stripos((string) ($data['status'] ?? ''), 'active') !== false);
        $prepStopped = $this->workflowCountWhere($periodWorkflowRecords, 'prep-management', fn($data) => stripos((string) ($data['status'] ?? ''), 'stop') !== false);
        $pepOccupational = $this->workflowCountWhere($periodWorkflowRecords, 'pep-management', fn($data) => stripos((string) ($data['exposureType'] ?? ''), 'occupational') !== false);
        $pepSexualAssault = $this->workflowCountWhere($periodWorkflowRecords, 'pep-management', fn($data) => stripos((string) ($data['exposureType'] ?? ''), 'assault') !== false);
        $pepOther = $this->workflowCountWhere($periodWorkflowRecords, 'pep-management', function ($data) {
            $value = strtolower((string) ($data['exposureType'] ?? ''));
            return $value !== '' && strpos($value, 'occupational') === false && strpos($value, 'assault') === false;
        });
        $kpopRecords = $this->workflowRecords($periodWorkflowRecords, 'kpop-management');
        $kpopActive = $this->workflowCountWhere($periodWorkflowRecords, 'kpop-management', fn($data) => stripos((string) ($data['status'] ?? ''), 'active') !== false);
        $familyPlanningRecords = $this->workflowRecords($periodWorkflowRecords, 'family-planning');
        $hmisGapNote = 'Indicator exists in the HMIS PDF; this module will show zero until the related register field is captured.';

        $lastMonthEnd = (new DateTime($start))->modify('-1 day')->format('Y-m-d');
        $activeAtLastMonthEndClients = array_values(array_filter($clients, function ($client) use ($lastMonthEnd) {
            $artStart = $client['artStartDate'] ?? '';
            $exitDate = $client['exitDate'] ?? '';
            return $artStart !== '' && $artStart <= $lastMonthEnd && ($exitDate === '' || $exitDate > $lastMonthEnd);
        }));
        $activeAtLastMonthEnd = count($activeAtLastMonthEndClients);

        $isPregnant = fn($client) => strpos(strtolower((string) ($client['pregnancyStatus'] ?? '')), 'pregnant') !== false;
        $isBreastfeeding = fn($client) => strpos(strtolower((string) ($client['pregnancyStatus'] ?? '')), 'breast') !== false;
        $isPmtctInfant = function ($client) use ($end) {
            $ageDays = $this->ageDays($client['dob'] ?? null, $end);
            $entry = strtolower((string) ($client['entryPoint'] ?? ''));
            $dsdm = strtolower((string) ($client['dsdmGroup'] ?? ''));
            return $ageDays !== null && $ageDays <= 730 && (strpos($entry, 'pmtct') !== false || strpos($dsdm, 'pmtct') !== false);
        };
        $infants = array_values(array_filter($clients, $isPmtctInfant));
        $infantsSixWeeks = array_values(array_filter($infants, fn($client) => ($this->ageDays($client['dob'] ?? null, $end) ?? 9999) >= 42 && ($this->ageDays($client['dob'] ?? null, $end) ?? 0) < 84));
        $infantsNineMonths = array_values(array_filter($infants, fn($client) => ($this->ageDays($client['dob'] ?? null, $end) ?? 9999) >= 270 && ($this->ageDays($client['dob'] ?? null, $end) ?? 0) < 330));
        $infantsEighteenMonths = array_values(array_filter($infants, fn($client) => ($this->ageDays($client['dob'] ?? null, $end) ?? 9999) >= 540 && ($this->ageDays($client['dob'] ?? null, $end) ?? 0) < 600));
        $infantsTwentyFourMonths = array_values(array_filter($infants, fn($client) => ($this->ageDays($client['dob'] ?? null, $end) ?? 9999) >= 720 && ($this->ageDays($client['dob'] ?? null, $end) ?? 0) <= 760));
        $infantNote = 'Calculated only from registered PMTCT infants in this module.';

        $artInitiatedThisMonth = array_values(array_filter($clients, fn($client) => $this->inPeriod($client['artStartDate'] ?? '', $start, $end)));
        $newTbScreenPositiveClients = array_values(array_filter($periodClients, function ($client) {
            $tb = strtolower((string) ($client['tbStatus'] ?? ''));
            return strpos($tb, 'positive') !== false || strpos($tb, 'treatment') !== false;
        }));
        $newTbConfirmedClients = array_values(array_filter($periodClients, fn($client) => strpos(strtolower((string) ($client['tbStatus'] ?? '')), 'treatment') !== false));
        $newTbScreenPositive = count($newTbScreenPositiveClients);
        $newTbConfirmed = count($newTbConfirmedClients);
        $periodDeathRows = array_values(array_filter($periodExits, fn($row) => strpos(strtolower((string) ($row['reason'] ?? '')), 'died') !== false || strpos(strtolower((string) ($row['reason'] ?? '')), 'death') !== false));
        $periodLtfuRows = array_values(array_filter($periodExits, fn($row) => strpos(strtolower((string) ($row['reason'] ?? '')), 'lost') !== false));
        $periodTransferOutRows = array_values(array_filter($periodExits, fn($row) => strpos(strtolower((string) ($row['reason'] ?? '')), 'transfer') !== false));
        $periodTransferInClients = array_values(array_filter($periodClients, fn($client) => strpos(strtolower((string) ($client['entryPoint'] ?? '')), 'transfer') !== false));
        $periodRetracedRows = array_values(array_filter($periodAppointments, fn($row) => strpos(strtolower((string) ($row['outcome'] ?? '')), 'return') !== false || strpos(strtolower((string) ($row['missedVisitTracing'] ?? '')), 'done') !== false));
        $periodDeathClients = $this->clientsForRows($periodDeathRows, $clientById);
        $periodLtfuClients = $this->clientsForRows($periodLtfuRows, $clientById);
        $periodTransferOutClients = $this->clientsForRows($periodTransferOutRows, $clientById);
        $periodRetracedClients = $this->clientsForRows($periodRetracedRows, $clientById);
        $periodDeaths = count($periodDeathRows);
        $periodLtfu = count($periodLtfuRows);
        $periodTransferOut = count($periodTransferOutRows);
        $periodTransferIn = count($periodTransferInClients);
        $periodRetraced = count($periodRetracedRows);

        $vlEligibleThisMonth = array_values(array_filter($activeOnArtClients, fn($client) => $this->inPeriod($client['nextViralLoadDate'] ?? '', $start, $end)));
        $vlDoneThisMonth = array_values(array_filter($store['viralLoads'], function ($row) use ($start, $end) {
            $doneDate = $row['sampleCollectionDate'] ?? ($row['requestDate'] ?? '');
            return $this->inPeriod($doneDate, $start, $end);
        }));
        $vlResultsLessThanMonth = count(array_filter($periodViralLoads, function ($row) {
            if (empty($row['requestDate']) || empty($row['resultDate'])) return false;
            try {
                return (new DateTime($row['requestDate']))->diff(new DateTime($row['resultDate']))->days <= 31;
            } catch (Exception $e) {
                return false;
            }
        }));
        $vlResultsLessThanMonthRows = array_values(array_filter($periodViralLoads, function ($row) {
            if (empty($row['requestDate']) || empty($row['resultDate'])) return false;
            try {
                return (new DateTime($row['requestDate']))->diff(new DateTime($row['resultDate']))->days <= 31;
            } catch (Exception $e) {
                return false;
            }
        }));
        $vlLessThan200Rows = array_values(array_filter($periodViralLoads, fn($row) => trim((string) ($row['resultCopiesMl'] ?? '')) !== '' && (float) $row['resultCopiesMl'] < 200));
        $vl200To999Rows = array_values(array_filter($periodViralLoads, fn($row) => trim((string) ($row['resultCopiesMl'] ?? '')) !== '' && (float) $row['resultCopiesMl'] >= 200 && (float) $row['resultCopiesMl'] < 1000));
        $vlAbove1000Rows = array_values(array_filter($periodViralLoads, fn($row) => trim((string) ($row['resultCopiesMl'] ?? '')) !== '' && (float) $row['resultCopiesMl'] >= 1000));
        $vlDoneClients = $this->clientsForRows($vlDoneThisMonth, $clientById);
        $periodViralLoadClients = $this->clientsForRows($periodViralLoads, $clientById);
        $vlResultsLessThanMonthClients = $this->clientsForRows($vlResultsLessThanMonthRows, $clientById);
        $vlLessThan200Clients = $this->clientsForRows($vlLessThan200Rows, $clientById);
        $vl200To999Clients = $this->clientsForRows($vl200To999Rows, $clientById);
        $vlAbove1000Clients = $this->clientsForRows($vlAbove1000Rows, $clientById);
        $pregnantEligibleVlClients = array_values(array_filter($vlEligibleThisMonth, $isPregnant));
        $breastfeedingEligibleVlClients = array_values(array_filter($vlEligibleThisMonth, $isBreastfeeding));
        $vlDonePregnantClients = array_values(array_filter($vlDoneClients, $isPregnant));
        $vlDoneBreastfeedingClients = array_values(array_filter($vlDoneClients, $isBreastfeeding));
        $vlPregnantSuppressedClients = array_values(array_filter($vlLessThan200Clients, $isPregnant));
        $vlBreastfeedingSuppressedClients = array_values(array_filter($vlLessThan200Clients, $isBreastfeeding));
        $vlLessThan200 = count($vlLessThan200Rows);
        $vl200To999 = count($vl200To999Rows);
        $vlAbove1000 = count($vlAbove1000Rows);
        $pregnantEligibleVl = count($pregnantEligibleVlClients);
        $breastfeedingEligibleVl = count($breastfeedingEligibleVlClients);
        $vlDonePregnant = count($vlDonePregnantClients);
        $vlDoneBreastfeeding = count($vlDoneBreastfeedingClients);
        $vlPregnantSuppressed = count($vlPregnantSuppressedClients);
        $vlBreastfeedingSuppressed = count($vlBreastfeedingSuppressedClients);

        $monthlyReport = [
            'title' => 'HIV Monthly Report Form',
            'sourceFile' => 'HIV_monthly_report.html',
            'periodDate' => $periodInfo['displayDate'],
            'periodLabel' => $periodInfo['label'],
            'sections' => [
                [
                    'name' => 'HTC Service Monthly Report - HIV Testing and Counseling',
                    'rows' => [
                        $this->row('HTC-1', 'Clients counseled and tested for HIV through HTC', count($testingRecords), 'Mapped from HIV Testing workflow records.', $this->ageSexCounts($this->clientsForRows($testingRecords, $clientById), $end)),
                        $this->row('HTC-2', 'Clients tested HIV positive through HTC', count($positiveTestingRows), 'Mapped from final HIV test result.', $this->ageSexCounts($this->clientsForRows($positiveTestingRows, $clientById), $end)),
                        $this->row('HTC-3', 'Total number of clients eligible for recency testing', 0, $hmisGapNote, $this->emptyAgeSexCounts()),
                        $this->row('HTC-4', 'Total number of clients tested for recency testing', 0, $hmisGapNote, $this->emptyAgeSexCounts()),
                        $this->row('HTC-5', 'Total number of clients with recency HIV infection', 0, $hmisGapNote, $this->emptyAgeSexCounts()),
                        $this->row('HTC-6', 'Number HIV+ clients linked to care and treatment', count($linkedPositiveRows), 'Positive clients with an enrollment date.', $this->ageSexCounts($this->clientsForRows($linkedPositiveRows, $clientById), $end)),
                        $this->row('HTC-7', 'Couples counseled and tested for HIV through HTC', count($discordantRecords), 'Mapped from discordant couple records.'),
                        $this->row('HTC-8M', 'Discordant couples identified through HTC - male HIV+', 0, $hmisGapNote),
                        $this->row('HTC-8F', 'Discordant couples identified through HTC - female HIV+', 0, $hmisGapNote)
                    ]
                ],
                [
                    'name' => 'PMTCT ANC Monthly Report',
                    'rows' => [
                        $this->row('ANC-1', 'Women presenting for first antenatal care consultation', count(array_filter($periodClients, $isPregnant)), 'Approximated from pregnant clients newly registered this period.'),
                        $this->row('ANC-2', 'Known HIV positive pregnant women presenting for first ANC consultation', count(array_filter($periodClients, $isPregnant)), 'All clients in this module are HIV programme clients.'),
                        $this->row('ANC-3', 'Known HIV positive pregnant women on ART presenting for first ANC consultation', count(array_filter($periodClients, fn($client) => $isPregnant($client) && !empty($client['artStartDate']))), ''),
                        $this->row('ANC-4', 'Pregnant women with unknown HIV status tested for HIV', 0, $hmisGapNote),
                        $this->row('ANC-5', 'Pregnant women tested HIV positive', count(array_filter($positiveTestingRows, function ($record) use ($clientById, $isPregnant) {
                            $clientId = $record['clientId'] ?? '';
                            return $clientId !== '' && !empty($clientById[$clientId]) && $isPregnant($clientById[$clientId]);
                        })), 'Positive HIV testing records linked to pregnant clients.'),
                        $this->row('ANC-6', 'HIV positive pregnant women who initiated on ART this month', count(array_filter($artInitiatedThisMonth, $isPregnant)), ''),
                        $this->row('ANC-7', 'HIV+ pregnant women currently on ART among all total on ART', count(array_filter($activeOnArtClients, $isPregnant)), ''),
                        $this->row('ANC-8', 'HIV negative pregnant women whose partners are tested HIV positive', 0, $hmisGapNote),
                        $this->row('ANC-9', 'Pregnant women partners tested for HIV', $indexPartnerTests, 'Mapped from partner testing tables where available.'),
                        $this->row('ANC-10', 'Partners tested HIV positive', $indexPartnerPositive, 'Mapped from partner testing tables where available.'),
                        $this->row('ANC-11', 'HIV positive partners of HIV negative pregnant women started on ART', 0, $hmisGapNote)
                    ]
                ],
                [
                    'name' => 'PMTCT Maternity Service Monthly Report',
                    'rows' => [
                        $this->row('MAT-1', 'All women giving birth in the reporting period HIV+ and HIV-', 0, $hmisGapNote),
                        $this->row('MAT-2', 'Known HIV positive women giving birth at the facility', 0, $hmisGapNote),
                        $this->row('MAT-3', 'Known HIV positive women giving birth at home', 0, $hmisGapNote),
                        $this->row('MAT-4', 'Women tested for HIV during labor', 0, $hmisGapNote),
                        $this->row('MAT-5', 'Women previously tested HIV negative during ANC and tested HIV positive during labor', 0, $hmisGapNote),
                        $this->row('MAT-6', 'Women not previously tested during ANC and tested HIV positive during labor', 0, $hmisGapNote),
                        $this->row('MAT-7', 'HIV positive women identified at maternity who started ARVs', 0, $hmisGapNote),
                        $this->row('MAT-8', 'Total number of children born from HIV positive mothers', 0, $hmisGapNote),
                        $this->row('MAT-9', 'Children born from HIV positive mothers who received Nevirapine and Zidovudine at birth within 72 hours', 0, $hmisGapNote),
                        $this->row('MAT-10', 'HIV+ breastfeeding women currently on ART among all total on ART', count(array_filter($activeOnArtClients, $isBreastfeeding)), '')
                    ]
                ],
                [
                    'name' => 'PMTCT HIV Exposed Infants - HIV Exposed Infant Follow up',
                    'rows' => [
                        $this->row('HEI-1', 'Total number of HIV exposed infants followed at the HF this month', count($infants), $infantNote),
                        $this->row('HEI-2', 'HIV exposed infants who are 6 weeks of age', count($infantsSixWeeks), $infantNote),
                        $this->row('HEI-3', 'HIV exposed infants starting Cotrimoxazole prophylaxis at 6 weeks', count(array_filter($infantsSixWeeks, fn($client) => in_array('Cotrimoxazole', $client['currentMedications'] ?? [], true))), $infantNote),
                        $this->row('HEI-4', 'HIV exposed infants starting Cotrimoxazole prophylaxis at 12 weeks', 0, 'Infant prophylaxis start age is not yet captured.'),
                        $this->row('HEI-5', 'HIV exposed infants tested at 6 weeks with PCR', 0, 'PCR infant test result capture is not yet available.'),
                        $this->row('HEI-6', 'HIV exposed infants confirmed HIV positive at 6 weeks with PCR', 0, 'PCR infant test result capture is not yet available.'),
                        $this->row('HEI-7', 'HIV exposed infants who are 9 months of age', count($infantsNineMonths), $infantNote),
                        $this->row('HEI-8', 'HIV exposed infants tested for HIV at 9 months', 0, 'Infant HIV test result capture is not yet available.'),
                        $this->row('HEI-9', 'HIV exposed infants tested HIV positive at 9 months', 0, 'Infant HIV test result capture is not yet available.'),
                        $this->row('HEI-10', 'HIV exposed infants who are 18 months of age', count($infantsEighteenMonths), $infantNote),
                        $this->row('HEI-11', 'HIV exposed infants tested for HIV at 18 months', 0, 'Infant HIV test result capture is not yet available.'),
                        $this->row('HEI-12', 'HIV exposed infants tested HIV positive at 18 months', 0, 'Infant HIV test result capture is not yet available.'),
                        $this->row('HEI-13', 'HIV exposed infants who are 24 months of age', count($infantsTwentyFourMonths), $infantNote),
                        $this->row('HEI-14', 'HIV exposed infants tested for HIV at 24 months', 0, 'Infant HIV test result capture is not yet available.'),
                        $this->row('HEI-15', 'HIV exposed infants tested HIV positive at 24 months', 0, 'Infant HIV test result capture is not yet available.'),
                        $this->row('HEI-16', 'Mothers of HIV exposed infants who use modern family planning methods by this month', 0, 'Family planning method is not yet captured.')
                    ]
                ],
                [
                    'name' => 'PMTCT HIV Exposed Infants - Outcomes',
                    'rows' => [
                        $this->row('HEI-OUT-1', 'HIV exposed infants followed at this Health Facility last month', 0, 'Previous-month infant register is not yet captured.'),
                        $this->row('HEI-OUT-2', 'HIV exposed infants newly enrolled in PMTCT at birth up to six weeks', count(array_filter($infants, fn($client) => $this->inPeriod($client['enrollmentDate'] ?? '', $start, $end) && ($this->ageDays($client['dob'] ?? null, $end) ?? 9999) <= 42)), $infantNote),
                        $this->row('HEI-OUT-3', 'HIV exposed infants newly enrolled in PMTCT after six weeks', count(array_filter($infants, fn($client) => $this->inPeriod($client['enrollmentDate'] ?? '', $start, $end) && ($this->ageDays($client['dob'] ?? null, $end) ?? 0) > 42)), $infantNote),
                        $this->row('HEI-OUT-4', 'HIV exposed infants transferred in the facility this month', count(array_filter($infants, fn($client) => $this->inPeriod($client['enrollmentDate'] ?? '', $start, $end) && strpos(strtolower((string) ($client['entryPoint'] ?? '')), 'transfer') !== false)), $infantNote),
                        $this->row('HEI-OUT-5', 'HIV exposed infants who were lost and retraced this month', 0, 'Infant tracing outcomes are not yet captured.'),
                        $this->row('HEI-OUT-6', 'HIV exposed infants confirmed HIV positive this month at 9, 18 and 24 months', 0, 'Infant HIV confirmation outcomes are not yet captured.'),
                        $this->row('HEI-OUT-7', 'Children confirmed HIV positive and enrolled to Care and Treatment this month', count(array_filter($periodClients, fn($client) => ($this->ageYears($client['dob'] ?? null, $end) ?? 99) < 15)), 'Counts children registered as HIV+ clients.'),
                        $this->row('HEI-OUT-8', 'HIV exposed infants transferred out for follow up in PMTCT', count(array_filter($infants, fn($client) => strtolower((string) ($client['status'] ?? '')) === 'exited' && strpos(strtolower((string) ($client['exitReason'] ?? '')), 'transfer') !== false)), $infantNote),
                        $this->row('HEI-OUT-9', 'HIV exposed infants reported as lost to follow up after 3 months follow up', count(array_filter($infants, fn($client) => strtolower((string) ($client['status'] ?? '')) === 'exited' && strpos(strtolower((string) ($client['exitReason'] ?? '')), 'lost') !== false)), $infantNote),
                        $this->row('HEI-OUT-10', 'HIV exposed infants deceased this month', count(array_filter($infants, fn($client) => strtolower((string) ($client['status'] ?? '')) === 'exited' && strpos(strtolower((string) ($client['exitReason'] ?? '')), 'died') !== false)), $infantNote),
                        $this->row('HEI-OUT-11', 'HIV exposed infants exited HIV negative in PMTCT at 24 months', 0, 'Infant exit HIV-negative outcome is not yet captured.')
                    ]
                ],
                [
                    'name' => 'Enrollment and ART - New in Program',
                    'rows' => [
                        $this->row('ART-NEW-1', 'Total number of clients newly initiated on ART this month', count($artInitiatedThisMonth), '', $this->ageSexCounts($artInitiatedThisMonth, $end)),
                        $this->row('ART-NEW-2', 'Total number of new clients (HIV+) screened TB+', $newTbScreenPositive, '', $this->ageSexCounts($newTbScreenPositiveClients, $end)),
                        $this->row('ART-NEW-3', 'Total number of clients confirmed TB+', $newTbConfirmed, '', $this->ageSexCounts($newTbConfirmedClients, $end)),
                        $this->row('ART-NEW-4', 'Patients who started anti-TB treatment at enrollment', $newTbConfirmed, '', $this->ageSexCounts($newTbConfirmedClients, $end))
                    ]
                ],
                [
                    'name' => 'Enrollment and ART - Patients Currently on ART',
                    'rows' => [
                        $this->row('ART-CUR-1', 'Total number of clients currently on ART', $activeArtCount, '', $this->ageSexCounts($activeOnArtClients, $end)),
                        $this->row('ART-CUR-2', 'Clients currently on ART with severe acute malnutrition this month', 0, 'Nutrition severity is not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-3', 'Clients currently on ART with moderate acute malnutrition this month', 0, 'Nutrition severity is not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-4', 'Children who benefited disclosure sessions this month', 0, 'Disclosure sessions are not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-5', 'Children (HIV+) screened for depression using CDST this month', 0, 'CDST screening is not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-6', 'Children (HIV+) with score >= 6 on CDST this month', 0, 'CDST screening is not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-7', 'Children (HIV+) initiated on anti-depressants this month', 0, 'Mental health medication initiation is not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-8', 'ART patients screened positive for mental health disorders using MHSQ this month', 0, 'MHSQ screening is not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-9', 'Patients on ART initiated on antidepressants this month', 0, 'Mental health medication initiation is not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-10', 'PLHIV newly screened positive for dermatological conditions this month', 0, 'Dermatology screening is not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-11', 'PLHIV newly screened positive for Diabetes this month', 0, 'Diabetes screening is not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-12', 'PLHIV screened positive for Cryptococci infection in the past month', 0, 'Cryptococci screening is not yet captured.', $this->emptyAgeSexCounts()),
                        $this->row('ART-CUR-13', 'PLHIV newly screened positive for cardiovascular diseases this month', 0, 'CVD screening is not yet captured.', $this->emptyAgeSexCounts())
                    ]
                ],
                [
                    'name' => 'Enrollment and ART - Patients on ART Regimens',
                    'rows' => [
                        $this->row('REG-1', 'Patients on 1st line regimen', $activeLines['First line'] ?? 0, '', $this->regimenSexCounts(array_values(array_filter($activeOnArtClients, fn($client) => ($client['regimenLine'] ?? '') === 'First line')), $end)),
                        $this->row('REG-2', 'Patients on 2nd line regimen', $activeLines['Second line'] ?? 0, '', $this->regimenSexCounts(array_values(array_filter($activeOnArtClients, fn($client) => ($client['regimenLine'] ?? '') === 'Second line')), $end)),
                        $this->row('REG-3', 'Patients on 3rd line regimen', $activeLines['Third line'] ?? 0, '', $this->regimenSexCounts(array_values(array_filter($activeOnArtClients, fn($client) => ($client['regimenLine'] ?? '') === 'Third line')), $end))
                    ]
                ],
                [
                    'name' => 'Enrollment and ART - Patient Outcomes',
                    'rows' => [
                        $this->row('OUT-1', 'Total number of patients on ART at the end of last month', $activeAtLastMonthEnd, '', $this->ageSexCounts($activeAtLastMonthEndClients, $end)),
                        $this->row('OUT-2', 'Patients under ART who died this month', $periodDeaths, '', $this->ageSexCounts($periodDeathClients, $end)),
                        $this->row('OUT-3', 'Patients under ART lost to follow up this month', $periodLtfu, '', $this->ageSexCounts($periodLtfuClients, $end)),
                        $this->row('OUT-4', 'Total patients under ART lost to follow up retraced this month', $periodRetraced, '', $this->ageSexCounts($periodRetracedClients, $end)),
                        $this->row('OUT-5', 'Patients under ART transferred out this month', $periodTransferOut, '', $this->ageSexCounts($periodTransferOutClients, $end)),
                        $this->row('OUT-6', 'Patients under ART transferred in this month', $periodTransferIn, '', $this->ageSexCounts($periodTransferInClients, $end))
                    ]
                ],
                [
                    'name' => 'Enrollment and ART - Viral Load Monitoring',
                    'rows' => [
                        $this->row('VL-1', 'Patients eligible for VL test this month', count($vlEligibleThisMonth), '', $this->ageSexCounts($vlEligibleThisMonth, $end)),
                        $this->row('VL-2', 'VL tests done this month', count($vlDoneThisMonth), '', $this->ageSexCounts($vlDoneClients, $end)),
                        $this->row('VL-3', 'VL test results received this month', count($periodViralLoads), '', $this->ageSexCounts($periodViralLoadClients, $end)),
                        $this->row('VL-4', 'VL results received in less than 1 month', $vlResultsLessThanMonth, '', $this->ageSexCounts($vlResultsLessThanMonthClients, $end)),
                        $this->row('VL-5', 'Patients with VL <200 copies', $vlLessThan200, '', $this->ageSexCounts($vlLessThan200Clients, $end)),
                        $this->row('VL-6', 'Patients with VL 200 to 999 copies', $vl200To999, '', $this->ageSexCounts($vl200To999Clients, $end)),
                        $this->row('VL-7', 'Patients with VL >1000 copies', $vlAbove1000, '', $this->ageSexCounts($vlAbove1000Clients, $end)),
                        $this->row('VL-8', 'Pregnant women eligible for VL test this month', $pregnantEligibleVl, '', $this->ageSexCounts($pregnantEligibleVlClients, $end)),
                        $this->row('VL-9', 'Breastfeeding women eligible for VL test this month', $breastfeedingEligibleVl, '', $this->ageSexCounts($breastfeedingEligibleVlClients, $end)),
                        $this->row('VL-10', 'VL tests done to pregnant women this month', $vlDonePregnant, '', $this->ageSexCounts($vlDonePregnantClients, $end)),
                        $this->row('VL-11', 'VL tests done to breastfeeding women this month', $vlDoneBreastfeeding, '', $this->ageSexCounts($vlDoneBreastfeedingClients, $end)),
                        $this->row('VL-12', 'Pregnant women with undetectable VL this month', $vlPregnantSuppressed, '', $this->ageSexCounts($vlPregnantSuppressedClients, $end)),
                        $this->row('VL-13', 'Breastfeeding women with undetectable VL this month', $vlBreastfeedingSuppressed, '', $this->ageSexCounts($vlBreastfeedingSuppressedClients, $end))
                    ]
                ],
                [
                    'name' => 'Male Circumcision Monthly Report - VMMC',
                    'rows' => [
                        $this->row('VMMC-1', 'Males vaccinated on Tetanus', $vmmcVaccinated, 'Mapped from VMMC workflow.'),
                        $this->row('VMMC-2', 'Males circumcised at this Health Facility by surgical circumcision', $vmmcSurgical, 'Mapped from VMMC workflow.'),
                        $this->row('VMMC-3', 'Males circumcised at this Health Facility with a medical device', $vmmcDevice, 'Mapped from VMMC workflow.'),
                        $this->row('VMMC-4', 'Males circumcised and tested for HIV at this Health Facility this month', $vmmcHivTested, 'Mapped from VMMC workflow.'),
                        $this->row('VMMC-5', 'Males circumcised and tested HIV positive at this Health Facility this month', $vmmcHivPositive, 'Mapped from VMMC workflow.'),
                        $this->row('VMMC-6', 'Males circumcised at this facility who experienced moderate adverse events', $vmmcModerateAe, 'Mapped from VMMC workflow.'),
                        $this->row('VMMC-7', 'Males circumcised at this facility who experienced severe adverse events', $vmmcSevereAe, 'Mapped from VMMC workflow.')
                    ]
                ],
                [
                    'name' => 'Discordant Couple Report',
                    'rows' => [
                        $this->row('DC-1', 'Sero discordant couples followed at Health Facility this month', count($discordantRecords), 'Mapped from discordant couple workflow.'),
                        $this->row('DC-2', 'New discordant couples registered this month', count($discordantRecords), 'Mapped from discordant couple workflow.'),
                        $this->row('DC-3', 'Known discordant couples lost to follow up and retraced', 0, $hmisGapNote),
                        $this->row('DC-4', 'Discordant couples expected for re-testing this month', 0, $hmisGapNote),
                        $this->row('DC-5', 'Discordant couples that came back for follow-up this month', $indexPartnerTests, 'Mapped from partner testing rows where available.'),
                        $this->row('DC-6', 'Seroconverted cases this month', $indexPartnerPositive, 'Mapped from partner testing rows where available.'),
                        $this->row('DC-7', 'Discordant couples using modern family planning', count($familyPlanningRecords), 'Mapped from family planning workflow.'),
                        $this->row('DC-8', 'HIV positive partners in discordant couples under ART this month', 0, $hmisGapNote),
                        $this->row('DC-9', 'HIV negative partner from discordant couples eligible for PrEP', $discordantPrepEligible, 'Mapped from PrEP offered field.'),
                        $this->row('DC-10', 'HIV negative partner in discordant couples initiated on PrEP', count($prepRecords), 'Mapped from PrEP workflow.'),
                        $this->row('DC-11', 'HIV negative partner in discordant couples discontinued PrEP', $prepStopped, 'Mapped from PrEP workflow status.'),
                        $this->row('DC-12', 'HIV negative partner in discordant couples currently on PrEP', $prepActive, 'Mapped from PrEP workflow status.'),
                        $this->row('DC-13', 'Total condoms distributed to discordant couples this month', 0, $hmisGapNote)
                    ]
                ],
                [
                    'name' => 'PEP Monthly Report',
                    'rows' => [
                        $this->row('PEP-1', 'Clients at risk of HIV infection as a result of occupational exposure who received PEP', $pepOccupational, 'Mapped from PEP workflow.'),
                        $this->row('PEP-2', 'Clients at risk of HIV infection as a result of rape/sexual assault who received PEP', $pepSexualAssault, 'Mapped from PEP workflow.'),
                        $this->row('PEP-3', 'Clients at risk of HIV infection as a result of other non-occupational exposure who received PEP', $pepOther, 'Mapped from PEP workflow.')
                    ]
                ],
                [
                    'name' => 'Index Testing Monthly Report',
                    'rows' => [
                        $this->row('INDEX-1', 'Total number of HIV index clients registered in care and treatment this month', count($this->workflowRecords($periodWorkflowRecords, 'hiv-cbs')), 'Mapped from CBS workflow.'),
                        $this->row('INDEX-2', 'Patients already on ART proposed Partner Notification Service this month', 0, $hmisGapNote),
                        $this->row('INDEX-3', 'Patients already on ART proposed and accepted Partner Notification Service this month', 0, $hmisGapNote),
                        $this->row('INDEX-4', 'New clients initiated on ART this month', count($artInitiatedThisMonth), ''),
                        $this->row('INDEX-5', 'New clients initiated on ART and accepted PNS this month', 0, $hmisGapNote),
                        $this->row('INDEX-6', 'Sexual partners disclosed this month', 0, $hmisGapNote),
                        $this->row('INDEX-7', 'Sexual partners counselled for HIV testing this month', 0, $hmisGapNote),
                        $this->row('INDEX-8', 'Sexual partners who accepted HIV testing this month', $indexPartnerTests, 'Mapped from partner testing rows where available.'),
                        $this->row('INDEX-9', 'Sexual partners previously contacted and tested for HIV this month', $indexPartnerTests, 'Mapped from partner testing rows where available.'),
                        $this->row('INDEX-10', 'Sexual partners tested HIV positive this month', $indexPartnerPositive, 'Mapped from partner testing rows where available.'),
                        $this->row('INDEX-11', 'HIV self-test kits distributed to HIV index cases this month', 0, $hmisGapNote)
                    ]
                ],
                [
                    'name' => 'Key Population Service Monthly Report',
                    'rows' => [
                        $this->row('KP-1', 'Total number followed in KP program at the facility this month', count($kpopRecords), 'Mapped from key population workflow.'),
                        $this->row('KP-2', 'Total number of KPs who tested for HIV this month', 0, $hmisGapNote),
                        $this->row('KP-3', 'Total number of KPs who tested HIV positive this month', 0, $hmisGapNote),
                        $this->row('KP-4', 'Cumulative number of HIV positive KPs this month', count($kpopRecords), 'Mapped from key population workflow.'),
                        $this->row('KP-5', 'Cumulative number of HIV positive KPs on ART at the facility this month', $kpopActive, 'Mapped from key population workflow.'),
                        $this->row('KP-6', 'Number of KPs who screened positive for STIs', 0, $hmisGapNote),
                        $this->row('KP-7', 'HIV negative KPs eligible for PrEP', 0, $hmisGapNote),
                        $this->row('KP-8', 'HIV negative KPs initiated on PrEP', count($prepRecords), 'Mapped from PrEP workflow.'),
                        $this->row('KP-9', 'HIV negative KPs discontinued PrEP this month', $prepStopped, 'Mapped from PrEP workflow.'),
                        $this->row('KP-10', 'HIV negative KPs currently on PrEP', $prepActive, 'Mapped from PrEP workflow.'),
                        $this->row('KP-11', 'Total condoms distributed to KPs this month', 0, $hmisGapNote)
                    ]
                ],
                [
                    'name' => 'STI, Viral Hepatitis, TPT and AGYW HMIS Placeholders',
                    'rows' => [
                        $this->row('STI-1', 'Clients who received screening and counseling on STI', 0, $hmisGapNote),
                        $this->row('STI-2', 'Clients confirmed positive for STIs', 0, $hmisGapNote),
                        $this->row('HBV-1', 'Number of people screened for Viral Hepatitis B', 0, $hmisGapNote),
                        $this->row('HCV-1', 'Number of people screened for Viral Hepatitis C', 0, $hmisGapNote),
                        $this->row('TPT-1', 'Number of PLHIV received in ART service during the reporting period', $activeArtCount, ''),
                        $this->row('TPT-13', 'Number of new HIV+ clients initiated on TPT this month', 0, $hmisGapNote),
                        $this->row('AGYW-1', 'Total number of AGYW currently in the program at the facility this month', count(array_filter($activeClients, fn($client) => ($client['sex'] ?? '') === 'Female' && ($this->ageYears($client['dob'] ?? null, $end) ?? 99) >= 10 && ($this->ageYears($client['dob'] ?? null, $end) ?? 0) <= 24)), 'Derived from active female clients age 10-24.'),
                        $this->row('AGYW-4', 'Total number of AGYW tested for HIV this month', 0, $hmisGapNote)
                    ]
                ]
            ]
        ];

        $dashboardIndicators = [
            $this->indicator('TOTAL', 'Total HIV clients enrolled', $summary['total'] ?? 0),
            $this->indicator('ACTIVE-ART', 'Active on ART', $activeArtCount),
            $this->indicator('NEW-MONTH', 'Newly enrolled this month', $summary['newThisMonth'] ?? 0),
            $this->indicator('FIRST-LINE', 'Clients on first line', $activeLines['First line'] ?? 0),
            $this->indicator('SECOND-LINE', 'Clients on second line', $activeLines['Second line'] ?? 0),
            $this->indicator('THIRD-LINE', 'Clients on third line', $activeLines['Third line'] ?? 0),
            $this->indicator('VL-COVERAGE', 'Viral load coverage', $this->percentage(count($clientsWithViralLoad), $activeArtCount), count($clientsWithViralLoad) . ' of ' . $activeArtCount . ' active ART clients have a VL result.'),
            $this->indicator('SUPPRESSION', 'Suppression rate', $this->percentage(count($suppressedClients), count($clientsWithViralLoad)), count($suppressedClients) . ' of ' . count($clientsWithViralLoad) . ' clients with VL results are suppressed.'),
            $this->indicator('MISSED', 'Missed visits', $summary['missedVisits'] ?? 0),
            $this->indicator('LTFU', 'Lost to follow-up', $summary['lostToFollowUp'] ?? 0),
            $this->indicator('TRANSFER', 'Transferred out', $summary['transferOut'] ?? 0),
            $this->indicator('DIED', 'Deaths', $summary['died'] ?? 0)
        ];

        $reportSections = [
            [
                'name' => 'HIV Care and Treatment Dashboard',
                'description' => 'Core care-and-treatment dashboard aligned to Rwanda HIV programme monitoring priorities.',
                'indicators' => $dashboardIndicators
            ],
            [
                'name' => 'ART, Regimen and DSDM Report',
                'description' => 'ART line, regimen, medication, and differentiated service delivery monitoring.',
                'indicators' => [
                    $this->indicator('ART-FIRST', 'First-line ART clients', $summary['lines']['First line'] ?? 0),
                    $this->indicator('ART-SECOND', 'Second-line ART clients', $summary['lines']['Second line'] ?? 0),
                    $this->indicator('ART-THIRD', 'Third-line ART clients', $summary['lines']['Third line'] ?? 0),
                    $this->indicator('DSDM-GROUPS', 'DSDM groups represented', count($summary['dsdm'] ?? []))
                ]
            ],
            [
                'name' => 'Viral Load Monitoring Report',
                'description' => 'Viral load due, completed, suppression, enhanced adherence, and repeat VL monitoring.',
                'indicators' => [
                    $this->indicator('VL-DUE', 'Due viral load', $summary['viralLoadDue'] ?? 0, 'Next VL date due today or earlier.'),
                    $this->indicator('VL-DONE', 'VL results received', count($periodViralLoads), 'VL results recorded in the selected period.'),
                    $this->indicator('VL-SUPP', 'Suppressed', $vlStatus['Suppressed'] ?? 0),
                    $this->indicator('VL-UNSUPP', 'Unsuppressed', $vlStatus['Unsuppressed'] ?? 0),
                    $this->indicator('VL-FAILED', 'Failed', $vlStatus['Failed'] ?? 0),
                    $this->indicator('VL-PENDING', 'Pending VL results', $vlPending),
                    $this->indicator('VL-EAC', 'Enhanced adherence counseling', $eacStarted),
                    $this->indicator('VL-REPEAT', 'Repeat VL scheduled', $repeatVlScheduled)
                ]
            ],
            [
                'name' => 'Appointments, Missed Visits and Retention Report',
                'description' => 'Scheduled visits, attendance, missed appointments, tracing, and retention signals.',
                'indicators' => [
                    $this->indicator('APT-SCHEDULED', 'Appointments scheduled', count($periodAppointments)),
                    $this->indicator('APT-MISSED', 'Missed appointments', $appointmentsByStatus['Missed'] ?? 0),
                    $this->indicator('APT-ATTENDED', 'Attended visits', $appointmentsByStatus['Attended'] ?? 0),
                    $this->indicator('APT-TRACED', 'Missed visits traced', count(array_filter($periodAppointments, fn($row) => trim((string) ($row['missedVisitTracing'] ?? '')) !== ''))),
                    $this->indicator('APT-CURRENT-MISSED', 'Clients currently missing visit', $summary['missedVisits'] ?? 0),
                    $this->indicator('LTFU', 'Lost to follow-up', $summary['lostToFollowUp'] ?? 0)
                ]
            ],
            [
                'name' => 'Laboratory, TB and PMTCT Support Report',
                'description' => 'Lab requests, TB screening status, and pregnancy/breastfeeding ART support.',
                'indicators' => [
                    $this->indicator('LAB-REQ', 'Lab requests', count($periodLabs)),
                    $this->indicator('LAB-TYPES', 'Lab test types requested', count($labTests)),
                    $this->indicator('TB-POS', 'TB screen positive / on treatment', $tbPositive),
                    $this->indicator('PMTCT', 'Pregnant or breastfeeding clients', $pregnantOrBreastfeeding),
                    $this->indicator('REFILL', 'Drug refills dispensed', count($periodRefills))
                ]
            ],
            [
                'name' => 'VMMC Prevention Report',
                'description' => 'Voluntary medical male circumcision services, HIV testing, and adverse event monitoring.',
                'indicators' => [
                    $this->indicator('VMMC-CIRC', 'Males circumcised', count($vmmcRecords), 'CDC VMMC_CIRC numerator.'),
                    $this->indicator('VMMC-SURG', 'Surgical circumcision', $vmmcSurgical),
                    $this->indicator('VMMC-DEVICE', 'Medical device circumcision', $vmmcDevice),
                    $this->indicator('VMMC-HTS', 'Circumcised and tested for HIV', $vmmcHivTested),
                    $this->indicator('VMMC-POS', 'Circumcised and HIV positive', $vmmcHivPositive),
                    $this->indicator('VMMC-AE', 'Moderate or severe adverse events', $vmmcModerateAe + $vmmcSevereAe)
                ]
            ],
            [
                'name' => 'Exit from Care Report',
                'description' => 'Transfer out, lost to follow-up, death, and other exit reasons.',
                'indicators' => [
                    $this->indicator('EXIT-TOTAL', 'Total exits', count($periodExits)),
                    $this->indicator('EXIT-TRANSFER', 'Transfer out', $summary['transferOut'] ?? 0),
                    $this->indicator('EXIT-LTFU', 'Lost to follow-up', $summary['lostToFollowUp'] ?? 0),
                    $this->indicator('EXIT-DIED', 'Died', $summary['died'] ?? 0)
                ]
            ]
        ];

        $cdcTaReport = [
            'title' => 'CDC TA PEPFAR Report',
            'sourceFile' => 'CDC TA PEPFAR REPORT.xlsx',
            'periodLabel' => $periodInfo['label'],
            'summary' => [
                $this->indicator('HTS_TST', 'HTS_TST tested and received results', count($testingRecords), 'Workbook tabs: HTS_TST, Other PIT, HTS Index, PMTCT, PrEP follow-up.'),
                $this->indicator('HTS_POS', 'HTS positives', count($positiveTestingRows), 'Positive results from HIV Testing workflow.'),
                $this->indicator('TX_NEW', 'TX_NEW newly enrolled on ART', count($artInitiatedThisMonth), 'Workbook tab: TX new.'),
                $this->indicator('TX_CURR', 'TX_CURR currently receiving ART', $activeArtCount, 'Workbook tab: TX_CURRENT.'),
                $this->indicator('TX_PVLS_N', 'TX_PVLS suppressed numerator', count($suppressedClients), 'Suppressed clients with VL results.'),
                $this->indicator('TX_PVLS_D', 'TX_PVLS denominator', count($clientsWithViralLoad), 'Clients with VL results.'),
                $this->indicator('TX_ML', 'TX_ML missing/lost from treatment', $summary['lostToFollowUp'] ?? 0, 'Workbook tab: TX-ML.'),
                $this->indicator('TX_RTT', 'TX_RTT restarted treatment', $periodRetraced, 'Workbook tab: TX-RTT.'),
                $this->indicator('PMTCT_ART', 'PMTCT_ART pregnant women on ART', count(array_filter($activeOnArtClients, $isPregnant)), 'Workbook tab: PMTCT_ART.'),
                $this->indicator('PREP_NEW', 'PrEP new', count($prepRecords), 'Workbook tab: PrEP_New.'),
                $this->indicator('VMMC_CIRC', 'VMMC circumcised males', count($vmmcRecords), 'Workbook tab: VMMC.'),
                $this->indicator('TB_PREV', 'TB preventive therapy among PLHIV', 0, $hmisGapNote)
            ],
            'tabs' => [
                [
                    'name' => 'HTS and Prevention',
                    'sheets' => ['HTS_TST', 'Other PIT', 'HTS Index', 'HTS_Recent', 'HTS_SELF', 'PrEP_New', 'PrEP CT', 'VMMC'],
                    'indicators' => [
                        $this->indicator('HTS_TST', 'Individuals who received HTS and results', count($testingRecords)),
                        $this->indicator('HTS_POS', 'Individuals testing HIV positive', count($positiveTestingRows)),
                        $this->indicator('PREP_NEW', 'New PrEP enrollments', count($prepRecords)),
                        $this->indicator('VMMC_CIRC', 'Males circumcised through VMMC', count($vmmcRecords))
                    ]
                ],
                [
                    'name' => 'Treatment',
                    'sheets' => ['TX new', 'TX_CURRENT', 'TX_CURR_TA', 'TX PVLS', 'TX-ML', 'TX-RTT'],
                    'indicators' => [
                        $this->indicator('TX_NEW', 'New ART enrollments', count($artInitiatedThisMonth)),
                        $this->indicator('TX_CURR', 'Current on ART', $activeArtCount),
                        $this->indicator('TX_PVLS', 'Viral load suppression', $this->percentage(count($suppressedClients), count($clientsWithViralLoad))),
                        $this->indicator('TX_ML', 'Missing/lost from treatment', $summary['lostToFollowUp'] ?? 0),
                        $this->indicator('TX_RTT', 'Returned/restarted treatment', $periodRetraced)
                    ]
                ],
                [
                    'name' => 'PMTCT and TB',
                    'sheets' => ['PMTCT -STAT', 'PMTCT_ART', 'PMTCT_EID&PMTCT_HEI_POS', 'PMTCT FO', 'TB_Prev', 'TX_TB', 'TB_ART'],
                    'indicators' => [
                        $this->indicator('PMTCT_ART', 'HIV-positive pregnant women receiving ART', count(array_filter($activeOnArtClients, $isPregnant))),
                        $this->indicator('PMTCT_HEI', 'HIV exposed infants followed', count($infants)),
                        $this->indicator('TX_TB', 'TB screen positive / on treatment', $tbPositive),
                        $this->indicator('TB_ART', 'TB/HIV clients on ART', $tbPositive)
                    ]
                ]
            ]
        ];

        HivDatabase::json([
            'ok' => true,
            'period' => [
                'month' => $periodInfo['month'],
                'date' => $periodInfo['date'],
                'displayDate' => $periodInfo['displayDate'],
                'start' => $start,
                'end' => $end,
                'periodType' => $periodInfo['periodType'],
                'label' => $periodInfo['label']
            ],
            'generatedAt' => date('d-M-Y H:i'),
            'dashboardCards' => $dashboardIndicators,
            'filters' => [
                'view' => $view,
                'medication' => $selectedMedication,
                'line' => $selectedLine,
                'dsdm' => $selectedDsdm
            ],
            'filterOptions' => [
                'views' => $this->viewOptions(),
                'medications' => array_values(array_unique(array_merge(hiv_options($clients)['medications'] ?? [], hiv_options($clients)['defaultRegimens'] ?? []))),
                'regimenLines' => ['First line', 'Second line', 'Third line'],
                'dsdmGroups' => array_values(array_unique(array_merge(hiv_options($clients)['dsdmGroups'] ?? [], hiv_options($clients)['defaultDsdmGroups'] ?? [])))
            ],
            'clientView' => [
                'label' => $this->viewLabel($view),
                'count' => count($filteredClients),
                'clients' => $filteredClients
            ],
            'monthlyReport' => $monthlyReport,
            'cdcTaReport' => $cdcTaReport,
            'sections' => $reportSections,
            'breakdowns' => [
                'clientsByRegimenLine' => $summary['lines'] ?? [],
                'clientsByMedication' => $summary['medications'] ?? [],
                'clientsByDsdmGroup' => $summary['dsdm'] ?? [],
                'clientsByEntryPoint' => $this->countBy($clients, 'entryPoint', 'Unknown'),
                'viralLoadStatus' => $vlStatus,
                'appointmentsByStatus' => $appointmentsByStatus,
                'consultationsByAdherence' => $this->countBy($periodConsultations, 'adherence', 'Not recorded'),
                'labTestsRequested' => $labTests,
                'labRequestsByStatus' => $this->countBy($periodLabs, 'status', 'Requested'),
                'refillsByMedication' => $refillMedications,
                'exitsByReason' => $exitsByReason,
                'vmmcByMethod' => [
                    'Surgical' => $vmmcSurgical,
                    'Medical device' => $vmmcDevice,
                    'Other / unspecified' => max(0, count($vmmcRecords) - $vmmcSurgical - $vmmcDevice)
                ],
                'cdcTaCore' => [
                    'HTS_TST' => count($testingRecords),
                    'TX_NEW' => count($artInitiatedThisMonth),
                    'TX_CURR' => $activeArtCount,
                    'TX_PVLS_N' => count($suppressedClients),
                    'VMMC_CIRC' => count($vmmcRecords)
                ]
            ]
        ]);
    }
}
