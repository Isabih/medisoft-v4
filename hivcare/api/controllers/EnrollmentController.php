<?php
class EnrollmentController
{
    public function store()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');

        $clientIndex = HivDatabase::findClientIndex($store, $clientId);
        if ($clientIndex < 0) HivDatabase::fail('Client was not found.', 404);

        $activeIndex = HivDatabase::findActiveEnrollmentIndex($store, $clientId);
        $updatingId = hiv_text($data, 'id');
        if ($activeIndex >= 0 && $updatingId === '') {
            HivDatabase::fail('Client already has an active ART enrollment.', 409);
        }

        $enrollment = [
            'id' => $updatingId ?: hiv_next_id('ART', $store['enrollments']),
            'clientId' => $clientId,
            'artStartDate' => hiv_date($data['artStartDate'] ?? null),
            'regimen' => hiv_text($data, 'regimen', 'TDF/3TC/DTG'),
            'regimenLine' => hiv_text($data, 'regimenLine', 'First line'),
            'dsdmGroup' => hiv_text($data, 'dsdmGroup', 'New ART / newly initiated'),
            'whoStage' => hiv_text($data, 'whoStage', 'WHO Stage I'),
            'tbStatus' => hiv_text($data, 'tbStatus', 'No signs'),
            'pregnancyStatus' => hiv_text($data, 'pregnancyStatus', 'N/A'),
            'serumCreatinine' => hiv_text($data, 'serumCreatinine', ''),
            'creatinineUnit' => hiv_text($data, 'creatinineUnit', 'mg/dL'),
            'calculatedCrCl' => hiv_text($data, 'calculatedCrCl', ''),
            'renalInterpretation' => hiv_text($data, 'renalInterpretation', ''),
            'status' => 'ACTIVE'
        ];

        if ($activeIndex >= 0) {
            $store['enrollments'][$activeIndex] = array_merge($store['enrollments'][$activeIndex], $enrollment);
        } else {
            $store['enrollments'][] = $enrollment;
        }

        $medications = hiv_list($data['currentMedications'] ?? $enrollment['regimen']);
        $client = array_merge($store['clients'][$clientIndex], [
            'artStartDate' => $enrollment['artStartDate'],
            'regimen' => $enrollment['regimen'],
            'regimenLine' => $enrollment['regimenLine'],
            'dsdmGroup' => $enrollment['dsdmGroup'],
            'whoStage' => $enrollment['whoStage'],
            'tbStatus' => $enrollment['tbStatus'],
            'pregnancyStatus' => $enrollment['pregnancyStatus'],
            'currentMedications' => $medications ?: [$enrollment['regimen']],
            'status' => 'active',
            'serumCreatinine' => $enrollment['serumCreatinine'],
            'creatinineUnit' => $enrollment['creatinineUnit'],
            'calculatedCrCl' => $enrollment['calculatedCrCl'],
            'renalInterpretation' => $enrollment['renalInterpretation']
        ]);
        $store['clients'][$clientIndex] = $client;

        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => $clientId,
            'type' => 'art_enrollment',
            'date' => $enrollment['artStartDate'],
            'summary' => 'ART enrollment saved',
            'details' => $enrollment
        ];

        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'ART enrollment saved.', 'enrollment' => $enrollment, 'client' => hiv_enrich_client($client)]);
    }

    public function index()
    {
        $store = HivDatabase::read();
        $enrollments = $store['enrollments'] ?? [];

        foreach ($enrollments as &$e) {
            $clientId = $e['clientId'];
            $clientIndex = HivDatabase::findClientIndex($store, $clientId);
            if ($clientIndex >= 0) {
                $client = $store['clients'][$clientIndex];
                $e['fullName'] = $client['fullName'] ?? '';
                $e['patientId'] = $client['patientId'] ?? $client['code'] ?? '';
                $e['sex'] = $client['sex'] ?? '';
                $e['age'] = $client['age'] ?? '';
            }
        }

        HivDatabase::json($enrollments);
    }
}
