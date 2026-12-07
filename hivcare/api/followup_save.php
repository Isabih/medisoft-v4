<?php
require_once __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    hiv_fail('POST is required.', 405);
}

$data = hiv_input();
$clientId = hiv_text($data, 'clientId');
$type = hiv_text($data, 'type', 'consultation');
$date = hiv_date($data['date'] ?? null);

if ($clientId === '') {
    hiv_fail('Client is required.');
}

/* Load only this client - hiv_read_store() pulls the whole store and dies
   on large installs ("save error"). */
$client = hiv_load_client_record($clientId);
if (!$client) {
    hiv_fail('Client was not found.', 404);
}

$details = [];
$summary = '';

switch ($type) {
    case 'consultation':
        $client['lastVisitDate'] = $date;
        $client['adherence'] = hiv_text($data, 'adherence', $client['adherence'] ?? '');
        $client['whoStage'] = hiv_text($data, 'whoStage', $client['whoStage'] ?? '');
        $client['tbStatus'] = hiv_text($data, 'tbStatus', $client['tbStatus'] ?? '');
        $client['pregnancyStatus'] = hiv_text($data, 'pregnancyStatus', $client['pregnancyStatus'] ?? '');
        if (!empty($data['nextAppointmentDate'])) {
            $client['nextAppointmentDate'] = hiv_date($data['nextAppointmentDate']);
        }
        $summary = 'Clinical consultation';
        $details = [
            'weight' => hiv_text($data, 'weight', $client['weight'] ?? ''),
            'height' => hiv_text($data, 'height', $client['height'] ?? ''),
            'bmi' => hiv_text($data, 'bmi', $client['bmi'] ?? ''),
            'adherence' => $client['adherence'],
            'whoStage' => $client['whoStage'],
            'sideEffects' => hiv_text($data, 'sideEffects'),
            'opportunisticInfections' => hiv_text($data, 'opportunisticInfections'),
            'nextAppointmentDate' => $client['nextAppointmentDate'] ?? '',
            'clinicalNotes' => hiv_text($data, 'clinicalNotes', hiv_text($data, 'notes'))
        ];
        break;

    case 'lab_request':
        $labTests = hiv_list($data['labTests'] ?? hiv_text($data, 'labType', 'Routine lab'));
        $summary = 'Lab request: ' . implode(', ', $labTests);
        $details = [
            'labTests' => $labTests,
            'priority' => hiv_text($data, 'priority', 'Routine'),
            'result' => hiv_text($data, 'labResult'),
            'status' => hiv_text($data, 'labStatus', 'Requested'),
            'notes' => hiv_text($data, 'notes')
        ];
        break;

    case 'drug_refill':
        $dispensedDate = hiv_date($data['dispensedDate'] ?? null, $date);
        $client['lastRefillDate'] = $dispensedDate;
        $client['regimen'] = hiv_text($data, 'regimen', $client['regimen'] ?? '');
        $medications = hiv_list($data['medications'] ?? ($client['currentMedications'] ?? []));
        if ($medications) {
            $client['currentMedications'] = $medications;
        }
        $days = (int) ($data['refillDays'] ?? 30);
        $nextRefillDate = hiv_date($data['nextRefillDate'] ?? ($data['nextAppointmentDate'] ?? null), hiv_plus_days($dispensedDate, $days));
        $client['nextAppointmentDate'] = $nextRefillDate;
        $summary = 'Drug refill for ' . $days . ' days';
        $details = [
            'regimen' => $client['regimen'],
            'medications' => $client['currentMedications'] ?? [],
            'quantity' => hiv_text($data, 'quantity'),
            'dispensedDate' => $dispensedDate,
            'refillDays' => $days,
            'nextRefillDate' => $nextRefillDate,
            'pharmacyNotes' => hiv_text($data, 'pharmacyNotes', hiv_text($data, 'notes'))
        ];
        break;

    case 'viral_load':
        $requestDate = hiv_date($data['requestDate'] ?? null, $date);
        $collectionDate = hiv_text($data, 'collectionDate');
        $resultDate = hiv_date($data['resultDate'] ?? null, $date);
        $result = hiv_text($data, 'viralLoadResult');
        $client['lastViralLoad'] = $result;
        $client['lastViralLoadDate'] = $resultDate;
        $client['nextViralLoadDate'] = hiv_date($data['repeatViralLoadDate'] ?? ($data['nextViralLoadDate'] ?? null), hiv_plus_days($resultDate, 180));
        $summary = 'Viral load result: ' . ($result !== '' ? $result . ' copies/ml' : 'pending');
        $details = [
            'requestDate' => $requestDate,
            'collectionDate' => $collectionDate,
            'resultDate' => $resultDate,
            'result' => $result,
            'status' => hiv_vl_status($result),
            'enhancedAdherenceCounseling' => hiv_text($data, 'enhancedAdherenceCounseling'),
            'repeatViralLoadDate' => $client['nextViralLoadDate'],
            'notes' => hiv_text($data, 'notes')
        ];
        break;

    case 'appointment':
        $scheduledDate = hiv_date($data['scheduledDate'] ?? ($data['nextAppointmentDate'] ?? null), $date);
        $client['nextAppointmentDate'] = $scheduledDate;
        $appointmentStatus = hiv_text($data, 'appointmentStatus', 'Scheduled');
        $summary = 'Appointment: ' . $appointmentStatus;
        $details = [
            'scheduledDate' => $scheduledDate,
            'visitType' => hiv_text($data, 'visitType', hiv_text($data, 'visitPurpose', 'ART follow-up')),
            'appointmentStatus' => $appointmentStatus,
            'missedVisitTracing' => hiv_text($data, 'missedVisitTracing'),
            'outcome' => hiv_text($data, 'outcome'),
            'notes' => hiv_text($data, 'notes')
        ];
        break;

    case 'exit':
        $client['status'] = 'exited';
        $client['exitReason'] = hiv_text($data, 'exitReason', 'Transfer out');
        $client['exitDate'] = $date;
        $summary = 'Exited care: ' . $client['exitReason'];
        $details = [
            'exitReason' => $client['exitReason'],
            'exitDate' => $client['exitDate'],
            'transferFacility' => hiv_text($data, 'transferFacility'),
            'notes' => hiv_text($data, 'notes')
        ];
        break;

    default:
        hiv_fail('Unsupported follow-up type.');
}

$event = [
    'id' => hiv_next_sql_id('EV', 'hiv_events', 'id', '%'),
    'clientId' => $clientId,
    'type' => $type,
    'date' => $date,
    'summary' => $summary,
    'details' => $details
];

hiv_save_client($client);
hiv_save_event($event);

/* HIV Follow-up register reads workflow records of type
   'adult-hiv-followup' / 'pediatric-hiv-followup' - mirror this service so
   every saved follow-up appears in the Clinical Registers. */
$workflowType = stripos((string) ($client['sex'] ?? ''), 'child') !== false ? 'pediatric-hiv-followup' : 'adult-hiv-followup';
hiv_register_workflow_record(
    $workflowType,
    $clientId,
    $date,
    'completed',
    $summary,
    ['type' => $type] + $details + [
        'transferStatus' => 'No',
        'appointmentsKept' => 'Yes',
        'lastUpdated' => $date
    ],
    (string) ($client['fullName'] ?? '')
);

hiv_json([
    'ok' => true,
    'message' => 'Follow-up saved.',
    'client' => hiv_enrich_client($client),
    'event' => $event
]);
