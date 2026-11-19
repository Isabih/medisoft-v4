<?php
class ExitController
{
    public function index()
    {
        $store = HivDatabase::read();
        $fromDate = trim((string) ($_GET['fromDate'] ?? ''));
        $toDate = trim((string) ($_GET['toDate'] ?? ''));

        $exitsList = $store['exits'] ?? [];
        
        $exitMapByClient = [];
        foreach ($exitsList as $ex) {
            $exitMapByClient[$ex['clientId']] = $ex;
        }

        $result = [];
        foreach (($store['clients'] ?? []) as $rawClient) {
            $s = strtolower($rawClient['status'] ?? '');
            if ($s === 'exited' || $s === 'dead' || $s === 'lost') {
                $exitRecord = $exitMapByClient[$rawClient['id']] ?? [];
                
                $exitDate = $exitRecord['exitDate'] ?? $rawClient['exitDate'] ?? '';
                if ($fromDate !== '' && $exitDate !== '' && $exitDate < $fromDate) continue;
                if ($toDate !== '' && $exitDate !== '' && $exitDate > $toDate) continue;

                $c = hiv_enrich_client($rawClient);
                $reason = $exitRecord['reason'] ?? $c['exitReason'] ?? $c['statusLabel'] ?? $c['status'] ?? 'Exited';

                $result[] = [
                    'clientId' => $c['id'],
                    'clientName' => $c['fullName'] ?? '',
                    'clientNationalId' => $c['nationalId'] ?? '',
                    'clientPhone' => $c['phone'] ?? '',
                    'clientIdentifier' => $c['identifier'] ?? '',
                    'clientDistrict' => $c['district'] ?? '',
                    'clientDob' => $c['dob'] ?? '',
                    'clientAge' => $c['age'] ?? '',
                    'clientSex' => $c['sex'] ?? '',
                    'enrollmentDate' => $c['enrollmentDate'] ?? '',
                    'artStartDate' => $c['artStartDate'] ?? '',
                    'artRegimen' => $c['regimen'] ?? $c['medicationText'] ?? '',
                    'dsdmGroup' => $c['dsdmGroup'] ?? '',
                    'exitDate' => $exitDate,
                    'reason' => $reason,
                    'receivingFacility' => $exitRecord['receivingFacility'] ?? '',
                    'notes' => $exitRecord['notes'] ?? $c['notes'] ?? ''
                ];
            }
        }

        HivDatabase::json(['exits' => $result]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');
        $clientIndex = HivDatabase::findClientIndex($store, $clientId);
        if ($clientIndex < 0) HivDatabase::fail('Client was not found.', 404);

        $exitDate = hiv_date($data['date'] ?? $data['exitDate'] ?? null);
        $reason = hiv_text($data, 'exitReason', 'Transfer out');
        $exit = [
            'id' => hiv_next_id('EXIT', $store['exits']),
            'clientId' => $clientId,
            'exitDate' => $exitDate,
            'reason' => $reason,
            'receivingFacility' => hiv_text($data, 'transferFacility'),
            'notes' => hiv_text($data, 'notes')
        ];

        $store['exits'][] = $exit;
        $store['clients'][$clientIndex]['status'] = 'exited';
        $store['clients'][$clientIndex]['exitDate'] = $exitDate;
        $store['clients'][$clientIndex]['exitReason'] = $reason;

        foreach ($store['enrollments'] as &$enrollment) {
            if (($enrollment['clientId'] ?? '') === $clientId && ($enrollment['status'] ?? '') === 'ACTIVE') {
                $enrollment['status'] = 'EXITED';
                $enrollment['exitDate'] = $exitDate;
                $enrollment['exitReason'] = $reason;
            }
        }
        unset($enrollment);

        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => $clientId,
            'type' => 'exit',
            'date' => $exitDate,
            'summary' => 'Exit from care: ' . $reason,
            'details' => $exit
        ];
        HivDatabase::audit($store, 'Exit from Care', [
            'reason' => $reason,
            'exitDate' => $exitDate,
            'receivingFacility' => $exit['receivingFacility']
        ], $clientId);

        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'Exit from care saved.', 'exit' => $exit, 'client' => hiv_enrich_client($store['clients'][$clientIndex])]);
    }
}
