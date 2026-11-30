<?php
class PmtctController
{
    private function workflowMap()
    {
        return [
            'register-mother' => ['collection' => 'pmtctMothers', 'label' => 'Register Pregnant HIV+ Client'],
            'anc-assessment' => ['collection' => 'pmtctAncVisits', 'label' => 'ANC PMTCT Assessment'],
            'hiv-testing' => ['collection' => 'pmtctHivTesting', 'label' => 'HIV Testing & Retesting'],
            'art-treatment' => ['collection' => 'pmtctArtFollowup', 'label' => 'ART Status & Treatment'],
            'viral-load' => ['collection' => 'pmtctViralLoad', 'label' => 'Viral Load Monitoring'],
            'tb-tpt' => ['collection' => 'pmtctTbScreening', 'label' => 'TB Screening & TPT'],
            'triple-elimination' => ['collection' => 'pmtctTripleElimination', 'label' => 'Syphilis / Hepatitis B Screening'],
            'partner-testing' => ['collection' => 'pmtctPartnerTesting', 'label' => 'Partner Testing & Index Testing'],
            'pregnancy-followup' => ['collection' => 'pmtctAncVisits', 'label' => 'Pregnancy Follow-up Visit'],
            'delivery' => ['collection' => 'pmtctDelivery', 'label' => 'Delivery / Maternity Outcome'],
            'postnatal' => ['collection' => 'pmtctMotherBabyFollowup', 'label' => 'Postnatal Mother Follow-up'],
            'infant-registration' => ['collection' => 'pmtctExposedInfants', 'label' => 'HIV Exposed Infant Registration'],
            'infant-arv' => ['collection' => 'pmtctInfantProphylaxis', 'label' => 'Infant ARV Prophylaxis'],
            'infant-cotrimoxazole' => ['collection' => 'pmtctInfantProphylaxis', 'label' => 'Infant Cotrimoxazole Prophylaxis'],
            'infant-testing' => ['collection' => 'pmtctInfantTesting', 'label' => 'Infant HIV Testing / EID'],
            'infant-feeding' => ['collection' => 'pmtctInfantFeeding', 'label' => 'Infant Feeding Follow-up'],
            'mother-baby-followup' => ['collection' => 'pmtctMotherBabyFollowup', 'label' => 'Mother-Baby Pair Follow-up'],
            'family-planning' => ['collection' => 'pmtctFamilyPlanning', 'label' => 'Family Planning'],
            'missed-tracking' => ['collection' => 'pmtctMotherBabyFollowup', 'label' => 'Missed Appointment Tracking'],
            'exit-outcome' => ['collection' => 'pmtctExitOutcomes', 'label' => 'PMTCT Exit / Final Outcome']
        ];
    }

    private function pmtctCollections()
    {
        return array_values(array_unique(array_column($this->workflowMap(), 'collection')));
    }

    /* PMTCT records persist as hivcare_workflow_records rows with
       workflow_type 'pmtct-<type>' - the previous store-collections write
       saved them into a JSON blob that nothing read back, so the PMTCT
       register stayed permanently empty and client updates were lost.
       This rebuilds the collections shape the summary/readers expect. */
    private function loadPmtctStore()
    {
        $store = ['clients' => []];
        foreach ($this->pmtctCollections() as $c) { $store[$c] = []; }
        $pdo = HivDatabase::pdo();
        if (!($pdo instanceof PDO)) return $store;
        try {
            foreach ($pdo->query("SELECT patient_code, full_name, sex, date_of_birth, pregnancy_status, entry_point, dsdm_group, art_start_date, enrollment_date, medisoft_patient_id, next_appointment_date, last_viral_load, last_viral_load_date, next_viral_load_date FROM hiv_patients WHERE is_active = 1") as $c) {
                $store['clients'][] = [
                    'id' => $c['patient_code'], 'code' => $c['patient_code'],
                    'patientId' => $c['patient_code'], 'fullName' => $c['full_name'],
                    'sex' => $c['sex'], 'dob' => $c['date_of_birth'],
                    'pregnancyStatus' => $c['pregnancy_status'], 'entryPoint' => $c['entry_point'],
                    'dsdmGroup' => $c['dsdm_group'], 'artStartDate' => $c['art_start_date'],
                    'enrollmentDate' => $c['enrollment_date'], 'medisoftPatientId' => $c['medisoft_patient_id'],
                    'nextAppointmentDate' => $c['next_appointment_date'],
                    'lastViralLoad' => $c['last_viral_load'], 'lastViralLoadDate' => $c['last_viral_load_date'],
                    'nextViralLoadDate' => $c['next_viral_load_date'],
                ];
            }
        } catch (Throwable $e) { error_log('PmtctController clients: ' . $e->getMessage()); }
        try {
            $typeToCollection = [];
            foreach ($this->workflowMap() as $t => $cfg) { $typeToCollection['pmtct-' . $t] = [$t, $cfg['collection']]; }
            foreach ($pdo->query("SELECT w.id, w.workflow_type, w.record_date, w.status, w.data_json, p.patient_code
                    FROM hivcare_workflow_records w LEFT JOIN hiv_patients p ON p.id = w.client_id
                    WHERE w.workflow_type LIKE 'pmtct-%' ORDER BY w.record_date DESC") as $row) {
                $mapped = $typeToCollection[$row['workflow_type']] ?? null;
                if (!$mapped) continue;
                [$type, $collection] = $mapped;
                $rec = json_decode($row['data_json'], true) ?: [];
                $rec['id'] = $row['id'];
                $rec['type'] = $type;
                $rec['clientId'] = $rec['clientId'] ?? $row['patient_code'];
                $rec['recordDate'] = $rec['recordDate'] ?? $row['record_date'];
                $store[$collection][] = $rec;
            }
        } catch (Throwable $e) { error_log('PmtctController records: ' . $e->getMessage()); }
        return $store;
    }

    private function pmtctClients($clients)
    {
        return array_values(array_filter($clients, function ($client) {
            $pregnancy = strtolower((string) ($client['pregnancyStatus'] ?? ''));
            $entry = strtolower((string) ($client['entryPoint'] ?? ''));
            $dsdm = strtolower((string) ($client['dsdmGroup'] ?? ''));
            $isPregnant = strpos($pregnancy, 'pregnant') !== false && strpos($pregnancy, 'not pregnant') === false;
            return $isPregnant
                || strpos($pregnancy, 'breast') !== false
                || strpos($entry, 'pmtct') !== false
                || strpos($dsdm, 'pmtct') !== false;
        }));
    }

    private function clientMap($clients)
    {
        $map = [];
        foreach ($clients as $client) {
            $map[$client['id'] ?? ''] = $client;
        }
        return $map;
    }

    private function allRecords($store, $clientById)
    {
        $records = [];
        foreach ($this->pmtctCollections() as $collection) {
            foreach (($store[$collection] ?? []) as $row) {
                $client = $clientById[$row['clientId'] ?? ''] ?? [];
                $records[] = array_merge($row, [
                    'type' => $row['type'] ?? '',
                    'typeLabel' => $row['typeLabel'] ?? $collection,
                    'clientName' => $client['fullName'] ?? 'Unknown client',
                    'patientId' => $client['patientId'] ?? ($client['code'] ?? ''),
                    'pregnancyStatus' => $client['pregnancyStatus'] ?? ''
                ]);
            }
        }
        usort($records, fn($a, $b) => strcmp((string) ($b['recordDate'] ?? ''), (string) ($a['recordDate'] ?? '')));
        return $records;
    }

    private function latestByClient($records)
    {
        $latest = [];
        foreach ($records as $row) {
            $clientId = $row['clientId'] ?? '';
            if ($clientId !== '' && !isset($latest[$clientId])) {
                $latest[$clientId] = $row;
            }
        }
        return $latest;
    }

    private function summary($clients, $store, $records)
    {
        $pregnant = array_values(array_filter($clients, function ($client) {
            $pregnancy = strtolower((string) ($client['pregnancyStatus'] ?? ''));
            return strpos($pregnancy, 'pregnant') !== false && strpos($pregnancy, 'not pregnant') === false;
        }));
        $pregnantOnArt = array_values(array_filter($pregnant, fn($client) => trim((string) ($client['artStartDate'] ?? '')) !== ''));
        $vlRows = $store['pmtctViralLoad'] ?? [];
        $undetectable = count(array_filter($vlRows, function ($row) {
            $category = strtolower((string) ($row['vlCategory'] ?? ''));
            $result = trim((string) ($row['vlResult'] ?? ''));
            return strpos($category, 'undetect') !== false || ($result !== '' && (float) $result < 200);
        }));
        $highVl = count(array_filter($vlRows, function ($row) {
            $result = trim((string) ($row['vlResult'] ?? ''));
            return $result !== '' && (float) $row['vlResult'] >= 1000;
        }));
        $partnersTested = count(array_filter($store['pmtctPartnerTesting'] ?? [], fn($row) => strtolower((string) ($row['partnerTested'] ?? '')) === 'yes'));
        $discordant = count(array_filter($store['pmtctPartnerTesting'] ?? [], fn($row) => strtolower((string) ($row['discordantCouple'] ?? '')) === 'yes'));
        $infants = $store['pmtctExposedInfants'] ?? [];
        $infantArv = count(array_filter($store['pmtctInfantProphylaxis'] ?? [], fn($row) => stripos((string) ($row['typeLabel'] ?? ''), 'arv') !== false || trim((string) ($row['infantArvProphylaxis'] ?? '')) !== ''));
        $cotrimoxazole = count(array_filter($store['pmtctInfantProphylaxis'] ?? [], fn($row) => trim((string) ($row['cotrimoxazoleStartDate'] ?? '')) !== ''));
        $pcr = count(array_filter($store['pmtctInfantTesting'] ?? [], fn($row) => trim((string) ($row['pcrSixWeeks'] ?? '')) !== ''));
        $infantPositive = count(array_filter($store['pmtctInfantTesting'] ?? [], fn($row) => stripos((string) ($row['finalInfantOutcome'] ?? $row['hivTestResult'] ?? ''), 'positive') !== false));
        $negativeExit = count(array_filter($store['pmtctExitOutcomes'] ?? [], fn($row) => stripos((string) ($row['finalInfantOutcome'] ?? ''), 'negative') !== false));
        $ltfuPairs = count(array_filter($store['pmtctExitOutcomes'] ?? [], function ($row) {
            return stripos((string) ($row['motherOutcome'] ?? ''), 'lost') !== false || stripos((string) ($row['infantOutcome'] ?? ''), 'lost') !== false;
        }));

        return [
            ['label' => 'Pregnant HIV+ women enrolled', 'value' => count($pregnant)],
            ['label' => 'New pregnant HIV+ women this month', 'value' => count(array_filter($pregnant, fn($client) => strpos((string) ($client['enrollmentDate'] ?? ''), date('Y-m')) === 0))],
            ['label' => 'Pregnant HIV+ women on ART', 'value' => count($pregnantOnArt)],
            ['label' => 'Pregnant HIV+ women with VL done', 'value' => count($vlRows)],
            ['label' => 'Undetectable / <200 VL', 'value' => $undetectable],
            ['label' => 'VL >=1000 copies', 'value' => $highVl],
            ['label' => 'Partners tested', 'value' => $partnersTested],
            ['label' => 'Discordant couples', 'value' => $discordant],
            ['label' => 'Deliveries among HIV+ mothers', 'value' => count($store['pmtctDelivery'] ?? [])],
            ['label' => 'HIV exposed infants registered', 'value' => count($infants)],
            ['label' => 'Infants started ARV prophylaxis', 'value' => $infantArv],
            ['label' => 'Infants started cotrimoxazole', 'value' => $cotrimoxazole],
            ['label' => 'PCR done at 6 weeks', 'value' => $pcr],
            ['label' => 'Infants HIV positive', 'value' => $infantPositive],
            ['label' => 'Infants exited HIV negative at 24 months', 'value' => $negativeExit],
            ['label' => 'Lost mother-baby pairs', 'value' => $ltfuPairs],
            ['label' => 'PMTCT records captured', 'value' => count($records)]
        ];
    }

    public function index()
    {
        $store = $this->loadPmtctStore();
        $clients = array_map('hiv_enrich_client', $store['clients'] ?? []);
        $clientById = $this->clientMap($clients);
        $records = $this->allRecords($store, $clientById);
        $latest = $this->latestByClient($records);

        $mothers = array_map(function ($client) use ($latest) {
            return array_merge($client, [
                'latestPmtctRecord' => $latest[$client['id'] ?? ''] ?? null
            ]);
        }, $this->pmtctClients($clients));

        HivDatabase::json([
            'ok' => true,
            'workflowTypes' => array_map(fn($key, $config) => ['value' => $key, 'label' => $config['label']], array_keys($this->workflowMap()), $this->workflowMap()),
            'dashboard' => $this->summary($mothers, $store, $records),
            'mothers' => $mothers,
            'records' => array_slice($records, 0, 200),
            'infants' => $store['pmtctExposedInfants'] ?? [],
            'reports' => [
                'recordsCaptured' => count($records),
                'motherCount' => count($mothers),
                'infantCount' => count($store['pmtctExposedInfants'] ?? []),
                'deliveryCount' => count($store['pmtctDelivery'] ?? [])
            ]
        ]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $type = hiv_text($data, 'pmtctType', 'anc-assessment');
        $workflowMap = $this->workflowMap();
        if (!isset($workflowMap[$type])) {
            HivDatabase::fail('Unsupported PMTCT workflow type.');
        }

        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');
        $client = hiv_load_client_record($clientId);
        if (!$client) HivDatabase::fail('Client was not found.', 404);
        $store = ['clients' => [$client], 'events' => [], 'audits' => []];

        $config = $workflowMap[$type];
        $record = [
            'id' => 'PMTCT-' . strtoupper(substr(uniqid(), -10)),
            'clientId' => $clientId,
            'type' => $type,
            'typeLabel' => $config['label'],
            'recordDate' => hiv_date($data['recordDate'] ?? null),
            'ancNumber' => hiv_text($data, 'ancNumber'),
            'maritalStatus' => hiv_text($data, 'maritalStatus'),
            'gravida' => hiv_text($data, 'gravida'),
            'para' => hiv_text($data, 'para'),
            'lmp' => hiv_text($data, 'lmp'),
            'edd' => hiv_text($data, 'edd'),
            'gestationalAge' => hiv_text($data, 'gestationalAge'),
            'pregnancyStatus' => hiv_text($data, 'pregnancyStatus'),
            'entryPoint' => hiv_text($data, 'entryPoint'),
            'hivPositiveDate' => hiv_text($data, 'hivPositiveDate'),
            'weight' => hiv_text($data, 'weight'),
            'muac' => hiv_text($data, 'muac'),
            'bloodPressure' => hiv_text($data, 'bloodPressure'),
            'whoStage' => hiv_text($data, 'whoStage'),
            'opportunisticInfections' => hiv_text($data, 'opportunisticInfections'),
            'nutritionStatus' => hiv_text($data, 'nutritionStatus'),
            'dangerSigns' => hiv_text($data, 'dangerSigns'),
            'adherence' => hiv_text($data, 'adherence'),
            'counsellingProvided' => hiv_text($data, 'counsellingProvided'),
            'hivTestDate' => hiv_text($data, 'hivTestDate'),
            'hivTestResult' => hiv_text($data, 'hivTestResult'),
            'retestingDate' => hiv_text($data, 'retestingDate'),
            'partnerTested' => hiv_text($data, 'partnerTested'),
            'discordantCouple' => hiv_text($data, 'discordantCouple'),
            'linkageToArt' => hiv_text($data, 'linkageToArt'),
            'alreadyOnArt' => hiv_text($data, 'alreadyOnArt'),
            'newlyInitiatedArt' => hiv_text($data, 'newlyInitiatedArt'),
            'artStartDate' => hiv_text($data, 'artStartDate'),
            'regimen' => hiv_text($data, 'regimen'),
            'regimenLine' => hiv_text($data, 'regimenLine'),
            'sideEffects' => hiv_text($data, 'sideEffects'),
            'treatmentSupporter' => hiv_text($data, 'treatmentSupporter'),
            'artRefillDate' => hiv_text($data, 'artRefillDate'),
            'nextRefillDate' => hiv_text($data, 'nextRefillDate'),
            'vlEligibility' => hiv_text($data, 'vlEligibility'),
            'sampleCollectionDate' => hiv_text($data, 'sampleCollectionDate'),
            'resultDate' => hiv_text($data, 'resultDate'),
            'vlResult' => hiv_text($data, 'vlResult'),
            'vlCategory' => hiv_text($data, 'vlCategory'),
            'enhancedAdherenceCounselling' => hiv_text($data, 'enhancedAdherenceCounselling'),
            'repeatVlDate' => hiv_text($data, 'repeatVlDate'),
            'actionTaken' => hiv_text($data, 'actionTaken'),
            'tbSymptoms' => hiv_list($data['tbSymptoms'] ?? ''),
            'tbScreeningResult' => hiv_text($data, 'tbScreeningResult'),
            'tbTestRequested' => hiv_text($data, 'tbTestRequested'),
            'tbConfirmed' => hiv_text($data, 'tbConfirmed'),
            'startedTbTreatment' => hiv_text($data, 'startedTbTreatment'),
            'tptEligibility' => hiv_text($data, 'tptEligibility'),
            'tptStarted' => hiv_text($data, 'tptStarted'),
            'tptCompleted' => hiv_text($data, 'tptCompleted'),
            'syphilisTestDate' => hiv_text($data, 'syphilisTestDate'),
            'syphilisResult' => hiv_text($data, 'syphilisResult'),
            'syphilisTreatment' => hiv_text($data, 'syphilisTreatment'),
            'hbvTestDate' => hiv_text($data, 'hbvTestDate'),
            'hbvResult' => hiv_text($data, 'hbvResult'),
            'hbvAction' => hiv_text($data, 'hbvAction'),
            'deliveryDate' => hiv_text($data, 'deliveryDate'),
            'deliveryPlace' => hiv_text($data, 'deliveryPlace'),
            'deliveryMode' => hiv_text($data, 'deliveryMode'),
            'babyStatus' => hiv_text($data, 'babyStatus'),
            'birthWeight' => hiv_text($data, 'birthWeight'),
            'motherArtContinued' => hiv_text($data, 'motherArtContinued'),
            'infantId' => hiv_text($data, 'infantId'),
            'infantName' => hiv_text($data, 'infantName'),
            'infantDob' => hiv_text($data, 'infantDob'),
            'infantArvProphylaxis' => hiv_text($data, 'infantArvProphylaxis'),
            'cotrimoxazoleStartDate' => hiv_text($data, 'cotrimoxazoleStartDate'),
            'pcrSixWeeks' => hiv_text($data, 'pcrSixWeeks'),
            'hivTestNineMonths' => hiv_text($data, 'hivTestNineMonths'),
            'hivTestEighteenMonths' => hiv_text($data, 'hivTestEighteenMonths'),
            'hivTestTwentyFourMonths' => hiv_text($data, 'hivTestTwentyFourMonths'),
            'feedingOption' => hiv_text($data, 'feedingOption'),
            'familyPlanningMethod' => hiv_text($data, 'familyPlanningMethod'),
            'motherOutcome' => hiv_text($data, 'motherOutcome'),
            'infantOutcome' => hiv_text($data, 'infantOutcome'),
            'finalInfantOutcome' => hiv_text($data, 'finalInfantOutcome'),
            'nextAppointment' => hiv_text($data, 'nextAppointment'),
            'notes' => hiv_text($data, 'notes'),
            'createdAt' => date('c')
        ];

        $clientUpdates = [
            'pregnancyStatus' => hiv_text($data, 'pregnancyStatus'),
            'entryPoint' => hiv_text($data, 'entryPoint'),
            'whoStage' => hiv_text($data, 'whoStage'),
            'tbStatus' => hiv_text($data, 'tbScreeningResult'),
            'adherence' => hiv_text($data, 'adherence'),
            'regimen' => hiv_text($data, 'regimen'),
            'regimenLine' => hiv_text($data, 'regimenLine'),
            'artStartDate' => hiv_text($data, 'artStartDate'),
            'treatmentSupporter' => hiv_text($data, 'treatmentSupporter'),
            'nextAppointmentDate' => hiv_text($data, 'nextAppointment')
        ];

        foreach ($clientUpdates as $key => $value) {
            if ($value !== '') {
                $client[$key] = $value;
            }
        }
        if (hiv_text($data, 'vlResult') !== '') {
            $client['lastViralLoad'] = (int) hiv_text($data, 'vlResult');
            $client['lastViralLoadDate'] = hiv_text($data, 'resultDate', hiv_date($data['recordDate'] ?? null));
            $client['nextViralLoadDate'] = hiv_text($data, 'repeatVlDate', $client['nextViralLoadDate'] ?? '');
        }
        hiv_save_client($client);

        hiv_save_event([
            'id' => hiv_next_sql_id('EV', 'hiv_events', 'id', '%'),
            'clientId' => $clientId,
            'type' => 'pmtct',
            'date' => $record['recordDate'],
            'summary' => $config['label'],
            'details' => ['recordId' => $record['id'], 'workflow' => $type]
        ]);

        /* Persist to hivcare_workflow_records (pmtct-<type>) - the PMTCT
           register/index reads them back from there. */
        $record['clientId'] = $clientId;
        hiv_register_workflow_record(
            'pmtct-' . $type,
            $clientId,
            $record['recordDate'],
            'completed',
            $config['label'],
            $record,
            (string) ($client['fullName'] ?? '')
        );

        HivDatabase::audit($store, 'PMTCT Record', [
            'workflow' => $config['label'],
            'recordId' => $record['id'],
            'patient' => $client['fullName'] ?? $clientId
        ], $clientId);

        HivDatabase::json([
            'ok' => true,
            'message' => $config['label'] . ' saved.',
            'record' => $record
        ]);
    }
}
