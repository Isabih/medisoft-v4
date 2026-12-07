<?php
/**
 * ClinicalHistoryController
 * Provides clinical history, BMI evolution trend, and biological follow-up
 * data for a given client, aligned to MoH/RBC guidelines.
 */
class ClinicalHistoryController
{
    public function show()
    {
        $clientId = trim((string) ($_GET['clientId'] ?? ''));
        if ($clientId === '') {
            HivDatabase::fail('clientId is required.');
        }

        $store = HivDatabase::read();
        $index = HivDatabase::findClientIndex($store, $clientId);
        if ($index < 0) {
            HivDatabase::fail('Client not found.', 404);
        }

        $client = $store['clients'][$index];

        // ---------------------------------------------------------------
        // 1. Clinical History – from consultations, enrollments, workflow
        //    records stored as events (type: consultation / enrollment)
        // ---------------------------------------------------------------
        $history = [];

        // Pull from the events log
        $events = $store['events'] ?? [];
        foreach ($events as $event) {
            if (($event['clientId'] ?? '') !== $clientId) continue;

            $type = $event['type'] ?? '';
            if (!in_array($type, ['consultation', 'enrollment', 'registration', 'workflow'], true)) {
                continue;
            }

            $details = $event['details'] ?? [];
            $regimen = '';
            if (is_array($details)) {
                $regimen = $details['regimen'] ?? ($details['artRegimen'] ?? ($client['regimen'] ?? ''));
            }

            $history[] = [
                'date'    => $event['date'] ?? '',
                'type'    => $this->humanType($type),
                'regimen' => $regimen ?: ($client['regimen'] ?? '-'),
                'outcome' => is_array($details) ? ($details['adherence'] ?? ($details['outcome'] ?? '-')) : '-',
            ];
        }

        // Pull from consultations sub-store (if stored separately)
        $consultations = $store['consultations'] ?? [];
        foreach ($consultations as $con) {
            if (($con['clientId'] ?? '') !== $clientId) continue;
            $history[] = [
                'date'    => $con['visitDate'] ?? $con['date'] ?? '',
                'type'    => 'ARV Consultation',
                'regimen' => $client['regimen'] ?? '-',
                'outcome' => $con['adherence'] ?? '-',
            ];
        }

        // Pull from workflows sub-store
        $workflows = $store['workflowRecords'] ?? [];
        foreach ($workflows as $wf) {
            if (($wf['clientId'] ?? '') !== $clientId) continue;
            $wfType = $wf['type'] ?? '';
            if (strpos($wfType, 'followup') === false && strpos($wfType, 'enrollment') === false) {
                continue;
            }
            $data = $wf['data'] ?? [];
            $history[] = [
                'date'    => $wf['recordDate'] ?? '',
                'type'    => $this->workflowLabel($wfType),
                'regimen' => $data['regimen'] ?? ($client['regimen'] ?? '-'),
                'outcome' => $data['outcome'] ?? ($data['adherence'] ?? '-'),
            ];
        }

        // Sort descending by date
        usort($history, fn($a, $b) => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));

        // ---------------------------------------------------------------
        // 2. BMI Evolution Trend – from consultations + workflow records
        // ---------------------------------------------------------------
        $bmiPoints = [];

        // From consultations
        foreach ($consultations as $con) {
            if (($con['clientId'] ?? '') !== $clientId) continue;
            $bmiRaw = $con['bmi'] ?? '';
            $bmiNum = $this->parseBmiNumber($bmiRaw);
            if ($bmiNum !== null) {
                $label = $this->shortDate($con['visitDate'] ?? $con['date'] ?? '');
                if ($label) $bmiPoints[$label] = $bmiNum;
            }
        }

        // From workflows
        foreach ($workflows as $wf) {
            if (($wf['clientId'] ?? '') !== $clientId) continue;
            $data  = $wf['data'] ?? [];
            $bmiRaw = $data['bmi'] ?? '';
            $bmiNum = $this->parseBmiNumber($bmiRaw);
            if ($bmiNum !== null) {
                $label = $this->shortDate($wf['recordDate'] ?? '');
                if ($label) $bmiPoints[$label] = $bmiNum;
            }
        }

        // If the client has a current BMI on their record, add it
        if (!empty($client['bmi'])) {
            $bmiNum = $this->parseBmiNumber($client['bmi']);
            if ($bmiNum !== null) {
                $label = $this->shortDate($client['lastVisitDate'] ?? date('Y-m-d'));
                if ($label && !isset($bmiPoints[$label])) {
                    $bmiPoints[$label] = $bmiNum;
                }
            }
        }

        // ---------------------------------------------------------------
        // 3. Biological Follow-up – MoH/RBC aligned
        //    Sources: labs sub-store, viral loads, workflow biologicalMonitoring
        // ---------------------------------------------------------------
        $biology = [];

        // From labs
        $labs = $store['labs'] ?? [];
        foreach ($labs as $lab) {
            if (($lab['clientId'] ?? '') !== $clientId) continue;
            $biology[] = [
                'date'   => $lab['requestDate'] ?? $lab['date'] ?? '',
                'test'   => $lab['testName'] ?? $lab['test'] ?? '-',
                'result' => $lab['result'] ?? $lab['resultValue'] ?? 'Pending',
            ];
        }

        // From viral-loads
        $viralLoads = $store['viralLoads'] ?? [];
        foreach ($viralLoads as $vl) {
            if (($vl['clientId'] ?? '') !== $clientId) continue;
            $biology[] = [
                'date'   => $vl['sampleDate'] ?? $vl['date'] ?? '',
                'test'   => 'Viral Load',
                'result' => isset($vl['result']) ? $vl['result'] . ' copies/ml' : 'Pending',
            ];
        }

        // From workflow biological monitoring tables
        foreach ($workflows as $wf) {
            if (($wf['clientId'] ?? '') !== $clientId) continue;
            $data = $wf['data'] ?? [];
            $bioRows = $data['biologicalMonitoring'] ?? [];
            foreach ($bioRows as $row) {
                if (empty($row['test']) && empty($row['result'])) continue;
                $biology[] = [
                    'date'   => $row['date'] ?? '',
                    'test'   => trim(($row['period'] ?? '') . ' ' . ($row['test'] ?? '')),
                    'result' => $row['result'] ?? 'Pending',
                ];
            }
        }

        // Include client's last known viral load unconditionally
        if (isset($client['lastViralLoad']) && $client['lastViralLoad'] !== '') {
            $biology[] = [
                'date'   => $client['lastViralLoadDate'] ?? '',
                'test'   => 'Viral Load (recorded)',
                'result' => $client['lastViralLoad'] . ' copies/ml',
            ];
        }

        // Sort biology descending by date
        usort($biology, fn($a, $b) => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));

        // ---------------------------------------------------------------
        // 4. Client identity + clinical summary block - hiv_patients holds
        //    the identifiers, contacts, address and current clinical status
        // ---------------------------------------------------------------
        $summary = [];
        $regimenRows = [];
        $vitalsRows  = [];
        $labRows     = [];
        try {
            $pdo = HivDatabase::pdo();
            $st = $pdo->prepare('SELECT * FROM hiv_patients WHERE patient_code = ? LIMIT 1');
            $st->execute([$clientId]);
            $hp = $st->fetch(PDO::FETCH_ASSOC) ?: [];

            $addr = array_values(array_filter([
                $hp['village'] ?? '', $hp['cell'] ?? '', $hp['sector'] ?? '', $hp['district'] ?? '',
            ], fn ($p) => trim((string) $p) !== ''));
            if (!$addr && trim((string) ($hp['address'] ?? '')) !== '') $addr = [trim((string) $hp['address'])];

            /* UPID lives on the enrollment record, not the patient row */
            $upid = trim((string) ($client['upid'] ?? ''));
            if ($upid === '') {
                foreach ($workflows as $wf) {
                    if (($wf['clientId'] ?? '') !== $clientId) continue;
                    $u = trim((string) (($wf['data']['upid'] ?? '') ?: ''));
                    if ($u !== '') { $upid = $u; break; }
                }
            }

            $summary = [
                'fullName'     => $hp['full_name'] ?? ($client['fullName'] ?? ''),
                'patientCode'  => $hp['patient_code'] ?? $clientId,
                'upid'         => $upid,
                'tracnet'      => $hp['openmrs_tracnet_id'] ?? '',
                'nationalId'   => $hp['national_id'] ?? '',
                'medisoftId'   => $hp['medisoft_patient_id'] ?? '',
                'sex'          => $hp['sex'] ?? '',
                'dateOfBirth'  => $hp['date_of_birth'] ?? '',
                'phone'        => $hp['phone'] ?? '',
                'secondaryPhone' => $hp['secondary_phone'] ?? '',
                'relativeName'  => $hp['relative_name'] ?? '',
                'relativePhone' => $hp['relative_phone'] ?? '',
                'address'      => implode(' / ', $addr),
                'facility'     => $hp['facility'] ?? '',
                'chw'          => $hp['chw'] ?? '',
                'treatmentSupporter' => $hp['treatment_supporter'] ?? '',
                'regimen'      => $hp['regimen'] ?? '',
                'regimenLine'  => $hp['regimen_line'] ?? '',
                'dsdmGroup'    => $hp['dsdm_group'] ?? '',
                'whoStage'     => $hp['who_stage'] ?? '',
                'artStartDate' => $hp['art_start_date'] ?? '',
                'enrollmentDate' => $hp['enrollment_date'] ?? '',
                'lastViralLoad' => $hp['last_viral_load'] ?? '',
                'lastViralLoadDate' => $hp['last_viral_load_date'] ?? '',
            ];

            // -----------------------------------------------------------
            // 5. Regimen / treatment-line / DSDM history - every follow-up
            //    or enrollment record carrying these answers, oldest first
            // -----------------------------------------------------------
            foreach ($workflows as $wf) {
                if (($wf['clientId'] ?? '') !== $clientId) continue;
                $data = $wf['data'] ?? [];
                $reg  = trim((string) ($data['regimen'] ?? ''));
                $line = trim((string) ($data['line'] ?? ''));
                $dsdm = trim((string) ($data['dsdmGroup'] ?? ''));
                if ($reg === '' && $line === '' && $dsdm === '') continue;
                $regimenRows[] = [
                    'date'    => $wf['recordDate'] ?? '',
                    'regimen' => $reg,
                    'line'    => $line,
                    'dsdm'    => $dsdm,
                    'source'  => $this->workflowLabel((string) ($wf['type'] ?? '')),
                ];
            }
            usort($regimenRows, fn ($a, $b) => strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? '')));

            // -----------------------------------------------------------
            // 6. Weight / height / BMI history per visit, oldest first
            // -----------------------------------------------------------
            foreach ($workflows as $wf) {
                if (($wf['clientId'] ?? '') !== $clientId) continue;
                $data = $wf['data'] ?? [];
                $w = trim((string) ($data['weight'] ?? ''));
                $h = trim((string) ($data['height'] ?? ''));
                $b = trim((string) ($data['bmi'] ?? ''));
                if ($w === '' && $h === '' && $b === '') continue;
                if ($b === '' && is_numeric($w) && is_numeric($h) && (float) $h > 0) {
                    $b = number_format((float) $w / pow((float) $h / 100, 2), 1);
                }
                $vitalsRows[] = [
                    'date'   => $wf['recordDate'] ?? '',
                    'weight' => $w,
                    'height' => $h,
                    'bmi'    => $b,
                ];
            }
            foreach ($consultations as $con) {
                if (($con['clientId'] ?? '') !== $clientId) continue;
                $w = trim((string) ($con['weight'] ?? ''));
                $h = trim((string) ($con['height'] ?? ''));
                $b = trim((string) ($con['bmi'] ?? ''));
                if ($w === '' && $h === '' && $b === '') continue;
                $vitalsRows[] = [
                    'date'   => $con['visitDate'] ?? $con['date'] ?? '',
                    'weight' => $w, 'height' => $h, 'bmi' => $b,
                ];
            }
            usort($vitalsRows, fn ($a, $b) => strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? '')));

            // -----------------------------------------------------------
            // 7. Laboratory exams with results - the SHARED medisoft lab
            //    system (lab_results on the medisoft patient id), merged
            //    with the module's own hiv_labs tracking rows.
            // -----------------------------------------------------------
            $mid = (int) ($hp['medisoft_patient_id'] ?? 0);
            if ($mid > 0) {
                try {
                    $stLab = $pdo->prepare("SELECT r.exam, r.pos_neg_result, r.comment, r.date
                        FROM lab_results r
                        WHERE r.client_id = ? AND COALESCE(r.deleted, 0) = 0
                        ORDER BY r.date DESC, r.time DESC LIMIT 120");
                    $stLab->execute([$mid]);
                    foreach ($stLab->fetchAll() as $lr) {
                        $v = trim((string) ($lr['pos_neg_result'] ?? ''));
                        $c = trim((string) ($lr['comment'] ?? ''));
                        if ($v === '1') $label = 'Positive';
                        elseif ($v === '3') $label = 'Negative';
                        elseif ($v === '2') $label = ($c !== '' && strcasecmp($c, '2') !== 0) ? $c : 'Indeterminate';
                        elseif ($v === '' || $v === '0') $label = $c !== '' ? $c : 'Recorded';
                        elseif (is_numeric($v)) $label = (ctype_digit($v) && strlen($v) === 1) ? 'Not done' : $v;
                        else $label = $v;
                        if ($c !== '' && strcasecmp($c, $label) !== 0 && $c !== $v) $label .= ' - ' . $c;
                        $labRows[] = [
                            'date'   => (string) ($lr['date'] ?? ''),
                            'test'   => (string) ($lr['exam'] ?? ''),
                            'result' => $label,
                        ];
                    }
                } catch (\Throwable $e) { /* shared lab read is best-effort */ }
            }
            try {
                $stHl = $pdo->prepare("SELECT l.test_name, l.request_date, l.result_date, l.result_value, l.status
                    FROM hiv_labs l JOIN hiv_patients p2 ON p2.id = l.patient_id
                    WHERE p2.patient_code = ? ORDER BY l.request_date DESC LIMIT 60");
                $stHl->execute([$clientId]);
                foreach ($stHl->fetchAll() as $hl) {
                    $res = trim((string) ($hl['result_value'] ?? ''));
                    // skip rows already represented by a shared lab_results row
                    $dup = false;
                    foreach ($labRows as $existing) {
                        if ($existing['date'] === (string) ($hl['result_date'] ?: $hl['request_date'])
                            && stripos($existing['test'], (string) $hl['test_name']) !== false) { $dup = true; break; }
                    }
                    if ($dup) continue;
                    $labRows[] = [
                        'date'   => (string) ($hl['result_date'] ?: $hl['request_date']),
                        'test'   => (string) $hl['test_name'],
                        'result' => $res !== '' ? $res : (($hl['status'] ?? '') === 'Requested' ? 'Requested (pending)' : (string) ($hl['status'] ?? 'Pending')),
                    ];
                }
            } catch (\Throwable $e) { /* hiv_labs read is best-effort */ }
            usort($labRows, fn ($a, $b) => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));
        } catch (\Throwable $e) {
            error_log('clinical-history summary failed: ' . $e->getMessage());
        }

        HivDatabase::json([
            'ok'      => true,
            'history' => $history,
            'bmiData' => $bmiPoints,
            'biology' => $biology,
            'summary' => $summary,
            'regimenHistory' => $regimenRows,
            'vitalsHistory'  => $vitalsRows,
            'labs'    => $labRows,
        ]);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function humanType(string $type): string
    {
        $map = [
            'consultation'  => 'ARV Consultation',
            'enrollment'    => 'ART Enrollment',
            'registration'  => 'Registration',
            'workflow'      => 'Workflow Record',
            'viral_load'    => 'Viral Load',
        ];
        return $map[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    private function workflowLabel(string $type): string
    {
        if (strpos($type, 'followup') !== false) return 'Follow-up Visit';
        if (strpos($type, 'enrollment') !== false) return 'ART Enrollment';
        return ucfirst(str_replace(['-', '_'], ' ', $type));
    }

    /**
     * Parse BMI number from strings like "22.5 - Normal" or "22.5".
     */
    private function parseBmiNumber(string $raw): ?float
    {
        $raw = trim($raw);
        if ($raw === '') return null;
        // Handles "22.5 - Normal" format
        $parts = explode(' ', $raw);
        $num = (float) $parts[0];
        return ($num > 0) ? $num : null;
    }

    private function shortDate(string $date): string
    {
        if (!$date) return '';
        try {
            $dt = new DateTime($date);
            return $dt->format('M-Y');
        } catch (Exception $e) {
            return substr($date, 0, 7); // YYYY-MM
        }
    }
}
