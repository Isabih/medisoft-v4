<?php
class ViralLoadController
{
    private function defaultSettings()
    {
        return [
            'suppressionThreshold' => 1000,
            'criticalHighThreshold' => 10000,
            'routineIntervalDays' => 365,
            'repeatIntervalDays' => 90,
            'labTurnaroundDays' => 14,
            'suppressionTarget' => 95,
            'reportingOutputs' => 'HMIS, CDC PEPFAR',
            'defaultLabName' => 'NRL',
            'defaultReminderMethod' => 'Phone call',
            'autoScheduleEac' => true
        ];
    }

    private function intSetting($data, $key, $default, $min, $max)
    {
        $value = isset($data[$key]) ? (int) $data[$key] : (int) $default;
        return max($min, min($max, $value));
    }

    private function boolSetting($data, $key, $default)
    {
        if (!array_key_exists($key, $data)) {
            return (bool) $default;
        }
        $value = $data[$key];
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }

    private function sanitizeSettings($data)
    {
        $defaults = $this->defaultSettings();
        return [
            'suppressionThreshold' => $this->intSetting($data, 'suppressionThreshold', $defaults['suppressionThreshold'], 1, 10000000),
            'criticalHighThreshold' => $this->intSetting($data, 'criticalHighThreshold', $defaults['criticalHighThreshold'], 1, 10000000),
            'routineIntervalDays' => $this->intSetting($data, 'routineIntervalDays', $defaults['routineIntervalDays'], 1, 1825),
            'repeatIntervalDays' => $this->intSetting($data, 'repeatIntervalDays', $defaults['repeatIntervalDays'], 1, 730),
            'labTurnaroundDays' => $this->intSetting($data, 'labTurnaroundDays', $defaults['labTurnaroundDays'], 1, 365),
            'suppressionTarget' => $this->intSetting($data, 'suppressionTarget', $defaults['suppressionTarget'], 1, 100),
            'reportingOutputs' => hiv_text($data, 'reportingOutputs', $defaults['reportingOutputs']),
            'defaultLabName' => hiv_text($data, 'defaultLabName', $defaults['defaultLabName']),
            'defaultReminderMethod' => hiv_text($data, 'defaultReminderMethod', $defaults['defaultReminderMethod']),
            'autoScheduleEac' => $this->boolSetting($data, 'autoScheduleEac', $defaults['autoScheduleEac'])
        ];
    }

    private function settingsFromStore($store)
    {
        $stored = $store['viralLoadSettings'] ?? [];
        if (!is_array($stored)) {
            $stored = [];
        }
        return $this->sanitizeSettings(array_merge($this->defaultSettings(), $stored));
    }

    private function classifyResult($result, $settings)
    {
        $text = trim((string) $result);
        if ($text === '') {
            return 'Pending';
        }
        $value = (float) $text;
        if ($value < (int) $settings['suppressionThreshold']) {
            return 'Suppressed';
        }
        if ($value >= (int) $settings['criticalHighThreshold']) {
            return 'Critical High VL';
        }
        return 'Unsuppressed';
    }

    private function clientsById($clients)
    {
        $map = [];
        foreach ($clients as $client) {
            $map[$client['id'] ?? ''] = $client;
        }
        return $map;
    }

    private function recordDate($row)
    {
        return $row['resultDate']
            ?? $row['sampleCollectionDate']
            ?? $row['requestDate']
            ?? '';
    }

    public function index()
    {
        $store = HivDatabase::read();
        $settings = $this->settingsFromStore($store);
        $clients = array_map('hiv_enrich_client', $store['clients'] ?? []);
        $clientById = $this->clientsById($clients);
        $today = hiv_today();
        $month = date('Y-m');

        $records = array_map(function ($row) use ($clientById, $settings) {
            $client = $clientById[$row['clientId'] ?? ''] ?? [];
            return array_merge($row, [
                'clientName' => $client['fullName'] ?? 'Unknown client',
                'patientId' => $client['patientId'] ?? ($client['code'] ?? ''),
                'age' => $client['age'] ?? null,
                'sex' => $client['sex'] ?? '',
                'phone' => $client['phone'] ?? '',
                'regimen' => $client['regimen'] ?? '',
                'regimenLine' => $client['regimenLine'] ?? '',
                'dsdmGroup' => $client['dsdmGroup'] ?? '',
                'pregnancyStatus' => $client['pregnancyStatus'] ?? '',
                'facility' => $row['facility'] ?? ($client['facility'] ?? ''),
                'nextViralLoadDate' => $client['nextViralLoadDate'] ?? ($row['repeatViralLoadDate'] ?? ''),
                'classification' => $this->classifyResult($row['resultCopiesMl'] ?? '', $settings)
            ]);
        }, $store['viralLoads'] ?? []);

        usort($records, fn($a, $b) => strcmp((string) $this->recordDate($b), (string) $this->recordDate($a)));

        $activeArtClients = array_values(array_filter($clients, fn($client) => ($client['status'] ?? '') !== 'exited' && trim((string) ($client['artStartDate'] ?? '')) !== ''));
        $samplesCollected = array_values(array_filter($records, fn($row) => strpos((string) ($row['sampleCollectionDate'] ?? ''), $month) === 0));
        $resultsPending = array_values(array_filter($records, fn($row) => trim((string) ($row['resultCopiesMl'] ?? '')) === ''));
        $repeatPending = array_values(array_filter($records, function ($row) use ($today, $settings) {
            $result = trim((string) ($row['resultCopiesMl'] ?? ''));
            return $result !== '' && (float) $result >= (int) $settings['suppressionThreshold'] && ($row['repeatViralLoadDate'] ?? '') >= $today;
        }));
        $suppressed = array_values(array_filter($activeArtClients, function ($client) use ($settings) {
            $result = trim((string) ($client['lastViralLoad'] ?? ''));
            return $result !== '' && (float) $result < (int) $settings['suppressionThreshold'];
        }));
        $unsuppressed = array_values(array_filter($activeArtClients, function ($client) use ($settings) {
            $result = trim((string) ($client['lastViralLoad'] ?? ''));
            return $result !== '' && (float) $result >= (int) $settings['suppressionThreshold'];
        }));
        $due = array_values(array_filter($activeArtClients, fn($client) => ($client['nextViralLoadDate'] ?? '') <= $today));

        HivDatabase::json([
            'ok' => true,
            'records' => $records,
            'settings' => $settings,
            'summary' => [
                'activeArtClients' => count($activeArtClients),
                'dueForVl' => count($due),
                'samplesCollected' => count($samplesCollected),
                'suppressed' => count($suppressed),
                'unsuppressed' => count($unsuppressed),
                'repeatPending' => count($repeatPending),
                'resultsPending' => count($resultsPending),
                'missedVlAppointment' => count(array_filter($due, fn($client) => ($client['nextViralLoadDate'] ?? '') < $today))
            ]
        ]);
    }

    public function settings()
    {
        $store = HivDatabase::read();
        HivDatabase::json([
            'ok' => true,
            'settings' => $this->settingsFromStore($store)
        ]);
    }

    public function updateSettings()
    {
        $store = HivDatabase::read();
        $previous = $this->settingsFromStore($store);
        $settings = $this->sanitizeSettings(array_merge($previous, HivDatabase::input()));
        $store['viralLoadSettings'] = $settings;
        HivDatabase::audit($store, 'Update VL settings', [
            'old' => $previous,
            'new' => $settings
        ]);
        HivDatabase::write($store);
        HivDatabase::json([
            'ok' => true,
            'message' => 'Viral Load Monitoring settings saved.',
            'settings' => $settings
        ]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $settings = $this->settingsFromStore($store);
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');
        $index = HivDatabase::findClientIndex($store, $clientId);
        if ($index < 0) HivDatabase::fail('Client was not found.', 404);

        $result = hiv_text($data, 'viralLoadResult', hiv_text($data, 'resultCopiesMl', hiv_text($data, 'result')));
        $status = $this->classifyResult($result, $settings);
        $resultDate = hiv_date($data['resultDate'] ?? null);
        $repeatDays = $status === 'Suppressed' ? $settings['routineIntervalDays'] : $settings['repeatIntervalDays'];
        $repeatDate = hiv_date($data['repeatViralLoadDate'] ?? null, hiv_plus_days($resultDate, $repeatDays));
        $collectionDate = hiv_date($data['collectionDate'] ?? ($data['sampleCollectionDate'] ?? ($data['sampleDate'] ?? null)));
        $eacStatus = hiv_text($data, 'enhancedAdherenceCounseling', hiv_text($data, 'eacStatus', $status === 'Suppressed' ? 'Not needed' : 'Started'));
        $oldViralLoad = [
            'result' => $store['clients'][$index]['lastViralLoad'] ?? null,
            'resultDate' => $store['clients'][$index]['lastViralLoadDate'] ?? null,
            'classification' => HivDatabase::classifyViralLoad($store['clients'][$index]['lastViralLoad'] ?? null)
        ];

        $viralLoad = [
            'id' => hiv_next_id('VL', $store['viralLoads']),
            'clientId' => $clientId,
            'requestDate' => hiv_date($data['requestDate'] ?? null),
            'sampleCollectionDate' => $collectionDate,
            'sampleStatus' => hiv_text($data, 'sampleStatus', $result === '' ? 'Collected' : 'Result released'),
            'sampleId' => hiv_text($data, 'sampleId'),
            'facility' => hiv_text($data, 'facility', $store['clients'][$index]['facility'] ?? ''),
            'labName' => hiv_text($data, 'labName'),
            'packedDate' => hiv_text($data, 'packedDate'),
            'sentToLabDate' => hiv_text($data, 'sentToLabDate'),
            'receivedAtLabDate' => hiv_text($data, 'receivedAtLabDate'),
            'resultReleasedDate' => hiv_text($data, 'resultReleasedDate'),
            'resultDate' => $resultDate,
            'resultCopiesMl' => $result,
            'classification' => $status,
            'enhancedAdherenceCounseling' => $eacStatus,
            'eacSessionsCompleted' => hiv_text($data, 'eacSessionsCompleted'),
            'eac1Date' => hiv_text($data, 'eac1Date'),
            'eac2Date' => hiv_text($data, 'eac2Date'),
            'eac3Date' => hiv_text($data, 'eac3Date'),
            'eacCounselor' => hiv_text($data, 'eacCounselor'),
            'eacOutcome' => hiv_text($data, 'eacOutcome'),
            'nextEacDate' => hiv_text($data, 'nextEacDate'),
            'adherenceAssessment' => hiv_text($data, 'adherenceAssessment'),
            'caseManager' => hiv_text($data, 'caseManager'),
            'reminderMethod' => hiv_text($data, 'reminderMethod'),
            'repeatViralLoadDate' => $repeatDate,
            'notes' => hiv_text($data, 'notes')
        ];

        $store['viralLoads'][] = $viralLoad;
        $store['clients'][$index] = array_merge($store['clients'][$index], [
            'lastViralLoad' => $result,
            'lastViralLoadDate' => $resultDate,
            'nextViralLoadDate' => $repeatDate
        ]);
        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => $clientId,
            'type' => 'viral_load',
            'date' => $resultDate,
            'summary' => 'Viral load: ' . ($result !== '' ? $result . ' copies/ml' : 'pending') . ' - ' . $status,
            'details' => $viralLoad
        ];
        HivDatabase::audit($store, 'Update VL', [
            'old' => $oldViralLoad,
            'new' => [
                'result' => $result,
                'resultDate' => $resultDate,
                'classification' => $status,
                'repeatViralLoadDate' => $repeatDate
            ]
        ], $clientId);

        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'Viral load saved.', 'viralLoad' => $viralLoad, 'client' => hiv_enrich_client($store['clients'][$index])]);
    }
}
