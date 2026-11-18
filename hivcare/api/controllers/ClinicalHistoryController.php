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

        HivDatabase::json([
            'ok'      => true,
            'history' => $history,
            'bmiData' => $bmiPoints,
            'biology' => $biology,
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
