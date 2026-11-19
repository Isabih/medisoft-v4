<?php
require_once __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    hiv_fail('POST is required.', 405);
}

$data = hiv_input();
$store = hiv_read_store();

$fullName = hiv_text($data, 'fullName');
if ($fullName === '') {
    hiv_fail('Client name is required.');
}

$id = hiv_text($data, 'id');
$isNew = $id === '';
if ($isNew) {
    $id = hiv_next_id('HIV', $store['clients']);
}

$medications = hiv_list($data['currentMedications'] ?? ($data['medications'] ?? ''));
$regimen = hiv_text($data, 'regimen', $medications[0] ?? '');
if (!$medications && $regimen !== '') {
    $medications = [$regimen];
}

$client = [
    'id' => $id,
    'code' => hiv_text($data, 'code', 'CT-' . substr($id, 4)),
    'nationalId' => hiv_text($data, 'nationalId'),
    'patientId' => hiv_text($data, 'patientId'),
    'fullName' => $fullName,
    'sex' => hiv_text($data, 'sex', 'Female'),
    'dob' => hiv_date($data['dob'] ?? null, '1990-01-01'),
    'phone' => hiv_text($data, 'phone'),
    'district' => hiv_text($data, 'district', 'Gasabo'),
    'facility' => hiv_text($data, 'facility', 'Kinyinya HC'),
    'address' => hiv_text($data, 'address'),
    'entryPoint' => hiv_text($data, 'entryPoint', 'HTS'),
    'diagnosisDate' => hiv_date($data['diagnosisDate'] ?? null),
    'enrollmentDate' => hiv_date($data['enrollmentDate'] ?? null),
    'artStartDate' => hiv_date($data['artStartDate'] ?? null),
    'whoStage' => hiv_text($data, 'whoStage', 'WHO Stage I'),
    'tbStatus' => hiv_text($data, 'tbStatus', 'No signs'),
    'pregnancyStatus' => hiv_text($data, 'pregnancyStatus', 'N/A'),
    'dsdmGroup' => hiv_text($data, 'dsdmGroup', 'New ART / newly initiated'),
    'regimenLine' => hiv_text($data, 'regimenLine', 'First line'),
    'regimen' => $regimen,
    'currentMedications' => $medications,
    'adherence' => hiv_text($data, 'adherence', 'Not assessed'),
    'status' => hiv_text($data, 'status', 'active'),
    'nextAppointmentDate' => hiv_date($data['nextAppointmentDate'] ?? null, hiv_plus_days(hiv_today(), 30)),
    'lastVisitDate' => hiv_text($data, 'lastVisitDate'),
    'lastRefillDate' => hiv_text($data, 'lastRefillDate'),
    'lastViralLoad' => hiv_text($data, 'lastViralLoad'),
    'lastViralLoadDate' => hiv_text($data, 'lastViralLoadDate'),
    'nextViralLoadDate' => hiv_date($data['nextViralLoadDate'] ?? null, hiv_plus_days(hiv_today(), 180)),
    'exitReason' => hiv_text($data, 'exitReason'),
    'exitDate' => hiv_text($data, 'exitDate'),
    'chw' => hiv_text($data, 'chw'),
    'treatmentSupporter' => hiv_text($data, 'treatmentSupporter'),
    'notes' => hiv_text($data, 'notes')
];

$index = hiv_find_client_index($store, $id);
if ($index >= 0) {
    $client = array_merge($store['clients'][$index], $client);
    $store['clients'][$index] = $client;
} else {
    $store['clients'][] = $client;
    $store['events'][] = [
        'id' => hiv_next_id('EV', $store['events']),
        'clientId' => $id,
        'type' => 'enrollment',
        'date' => $client['enrollmentDate'],
        'summary' => 'Registered and enrolled in HIV Care and Treatment',
        'details' => [
            'entryPoint' => $client['entryPoint'],
            'regimenLine' => $client['regimenLine'],
            'regimen' => $client['regimen'],
            'dsdmGroup' => $client['dsdmGroup']
        ]
    ];
}

hiv_save_client($client);
if ($isNew && isset($store['events'][count($store['events']) - 1])) {
    hiv_save_event($store['events'][count($store['events']) - 1]);
}

hiv_json([
    'ok' => true,
    'message' => $isNew ? 'Client enrolled successfully.' : 'Client updated successfully.',
    'client' => hiv_enrich_client($client)
]);
