<?php
require_once __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    hiv_fail('POST is required.', 405);
}

$data = hiv_input();
$store = hiv_read_store();
$clientId = hiv_text($data, 'clientId');

if ($clientId === '') {
    hiv_fail('Client is required.');
}

$index = hiv_find_client_index($store, $clientId);
if ($index < 0) {
    hiv_fail('Client was not found.', 404);
}

$client = $store['clients'][$index];
$client['artStartDate'] = hiv_date($data['artStartDate'] ?? null, $client['artStartDate'] ?? hiv_today());
$client['regimen'] = hiv_text($data, 'regimen', $client['regimen'] ?? '');
$client['regimenLine'] = hiv_text($data, 'regimenLine', $client['regimenLine'] ?? 'First line');
$client['dsdmGroup'] = hiv_text($data, 'dsdmGroup', $client['dsdmGroup'] ?? 'New ART / newly initiated');
$client['whoStage'] = hiv_text($data, 'whoStage', $client['whoStage'] ?? 'WHO Stage I');
$client['tbStatus'] = hiv_text($data, 'tbStatus', $client['tbStatus'] ?? 'No signs');
$client['pregnancyStatus'] = hiv_text($data, 'pregnancyStatus', $client['pregnancyStatus'] ?? 'N/A');
$client['currentMedications'] = hiv_list($data['currentMedications'] ?? ($client['currentMedications'] ?? []));
if (!$client['currentMedications'] && $client['regimen'] !== '') {
    $client['currentMedications'] = [$client['regimen']];
}

$store['clients'][$index] = $client;
$store['events'][] = [
    'id' => hiv_next_id('EV', $store['events']),
    'clientId' => $clientId,
    'type' => 'art_enrollment',
    'date' => $client['artStartDate'],
    'summary' => 'ART enrollment updated',
    'details' => [
        'regimen' => $client['regimen'],
        'regimenLine' => $client['regimenLine'],
        'dsdmGroup' => $client['dsdmGroup'],
        'whoStage' => $client['whoStage'],
        'tbStatus' => $client['tbStatus'],
        'pregnancyStatus' => $client['pregnancyStatus']
    ]
];

hiv_save_client($client);
hiv_save_event($store['events'][count($store['events']) - 1]);

hiv_json([
    'ok' => true,
    'message' => 'ART enrollment saved.',
    'client' => hiv_enrich_client($client)
]);
