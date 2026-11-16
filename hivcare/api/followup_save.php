<?php
require_once __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    hiv_fail('POST is required.', 405);
}

/* 16 Nov 2026: the weight / height / BMI of a consultation are also written to Medisoft's vital_sign (service ARV, the visit
   date) when the client is linked to a Medisoft patient (medisoft_patient_id). Never blocks the save. */
function hiv_mirror_vitals(array $client, string $date, array $data): void
{
    try {
        $mp = (int) ($client['medisoftPatientId'] ?? 0);
        $lib = __DIR__ . '/../../app/models/VitalSignMirror.php';
        if ($mp <= 0 || !is_file($lib)) return;
        require_once $lib;
        $num = static function ($k) use ($data) { $v = isset($data[$k]) ? str_replace(',', '.', trim((string) $data[$k])) : ''; return is_numeric($v) ? (float) $v : null; };
        $uid = (session_status() === PHP_SESSION_ACTIVE) ? (int) ($_SESSION['user_id'] ?? 0) : 0;
        VitalSignMirror::insert(hiv_pdo(), $mp, $date, 6, $uid ?: null, [3 => $num('weight'), 2 => $num('height'), 1 => $num('bmi')]);
    } catch (Throwable $e) {
        error_log('[hiv_mirror_vitals] ' . $e->getMessage());
    }
}
$data = hiv_input();
$store = hiv_read_store();
$clientId = hiv_text($data, 'clientId');
$type = hiv_text($data, 'type', 'consultation');
$date = hiv_date($data['date'] ?? null);

if ($clientId === '') {
    hiv_fail('Client is required.');
}

$index = hiv_find_client_index($store, $clientId);
if ($index < 0) {
    hiv_fail('Client was not found.', 404);
}

$client = $store['clients'][$index];
$details = [];
$summary = '';

switch ($type) {
    case 'consultation':
        $client['lastVisitDate'] = $date;
        $client['weight'] = hiv_text($data, 'weight', $client['weight'] ?? '');
        $client['height'] = hiv_text($data, 'height', $client['height'] ?? '');
        $client['bmi'] = hiv_text($data, 'bmi', $client['bmi'] ?? '');
        $client['adherence'] = hiv_text($data, 'adherence', $client['adherence'] ?? '');
        $client['whoStage'] = hiv_text($data, 'whoStage', $client['whoStage'] ?? '');
        $client['tbStatus'] = hiv_text($data, 'tbStatus', $client['tbStatus'] ?? '');
        $client['pregnancyStatus'] = hiv_text($data, 'pregnancyStatus', $client['pregnancyStatus'] ?? '');
        if (!empty($data['nextAppointmentDate'])) {
            $client['nextAppointmentDate'] = hiv_date($data['nextAppointmentDate']);
        }
        $summary = 'Clinical consultation';
        $details = [
            'weight' => $client['weight'],
            'height' => $client['height'],
            'bmi' => $client['bmi'],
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
    'id' => hiv_next_id('EV', $store['events']),
    'clientId' => $clientId,
    'type' => $type,
    'date' => $date,
    'summary' => $summary,
    'details' => $details
];

$store['clients'][$index] = $client;
$store['events'][] = $event;
hiv_save_client($client);
hiv_save_event($event);
if ($type === 'consultation') hiv_mirror_vitals($client, $date, $data);

hiv_json([
    'ok' => true,
    'message' => 'Follow-up saved.',
    'client' => hiv_enrich_client($client),
    'event' => $event
]);
