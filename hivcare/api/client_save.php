<?php
require_once __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    hiv_fail('POST is required.', 405);
}

$data = hiv_input();

$fullName = hiv_text($data, 'fullName');
if ($fullName === '') {
    hiv_fail('Client name is required.');
}

$id = hiv_text($data, 'id');
$isNew = $id === '';

/* Load only this client - hiv_read_store() pulls the entire store and dies
   on large installs ("save error"). New ids come from SQL, not the store. */
$existing = $isNew ? null : hiv_load_client_record($id);
if (!$isNew && !$existing) {
    hiv_fail('Client was not found.', 404);
}
if ($isNew) {
    $id = hiv_next_sql_id('HIV', 'hiv_patients', 'patient_code');
}

$medications = hiv_list($data['currentMedications'] ?? ($data['medications'] ?? ''));
$regimen = hiv_text($data, 'regimen', $medications[0] ?? '');
if (!$medications && $regimen !== '') {
    $medications = [$regimen];
}

$client = [
    'id' => $id,
    'code' => hiv_text($data, 'code', $existing['code'] ?? ('CT-' . substr($id, 4))),
    'patientId' => hiv_text($data, 'patientId', $existing['patientId'] ?? $id),
    'nationalId' => hiv_text($data, 'nationalId', $existing['nationalId'] ?? ''),
    'medisoftPatientId' => hiv_text($data, 'medisoftPatientId', (string) ($existing['medisoftPatientId'] ?? '')),
    'openmrsTracnetId' => hiv_text($data, 'openmrsTracnetId', $existing['openmrsTracnetId'] ?? ''),
    'fullName' => $fullName,
    'sex' => hiv_text($data, 'sex', $existing['sex'] ?? 'Female'),
    'dob' => hiv_date($data['dob'] ?? null, $existing['dob'] ?? '1990-01-01'),
    'phone' => hiv_text($data, 'phone', $existing['phone'] ?? ''),
    'secondaryPhone' => hiv_text($data, 'secondaryPhone', $existing['secondaryPhone'] ?? ''),
    'relativeName' => hiv_text($data, 'relativeName', $existing['relativeName'] ?? ''),
    'relativePhone' => hiv_text($data, 'relativePhone', $existing['relativePhone'] ?? ''),
    'hivPositiveTestDate' => hiv_text($data, 'hivPositiveTestDate', $existing['hivPositiveTestDate'] ?? ''),
    'district' => hiv_text($data, 'district', $existing['district'] ?? ''),
    'facility' => hiv_text($data, 'facility', $existing['facility'] ?? ''),
    'address' => hiv_text($data, 'address', $existing['address'] ?? ''),
    'entryPoint' => hiv_text($data, 'entryPoint', $existing['entryPoint'] ?? 'HTS'),
    'diagnosisDate' => hiv_date($data['diagnosisDate'] ?? null, $existing['diagnosisDate'] ?? null),
    'enrollmentDate' => hiv_date($data['enrollmentDate'] ?? null, $existing['enrollmentDate'] ?? null),
    'artStartDate' => hiv_date($data['artStartDate'] ?? null, $existing['artStartDate'] ?? null),
    'whoStage' => hiv_text($data, 'whoStage', $existing['whoStage'] ?? 'WHO Stage I'),
    'tbStatus' => hiv_text($data, 'tbStatus', $existing['tbStatus'] ?? 'No signs'),
    'pregnancyStatus' => hiv_text($data, 'pregnancyStatus', $existing['pregnancyStatus'] ?? 'N/A'),
    'dsdmGroup' => hiv_text($data, 'dsdmGroup', $existing['dsdmGroup'] ?? 'New ART / newly initiated'),
    'regimenLine' => hiv_text($data, 'regimenLine', $existing['regimenLine'] ?? 'First line'),
    'regimen' => $regimen !== '' ? $regimen : ($existing['regimen'] ?? ''),
    'currentMedications' => $medications ?: ($existing['currentMedications'] ?? []),
    'adherence' => hiv_text($data, 'adherence', $existing['adherence'] ?? 'Not assessed'),
    'status' => hiv_text($data, 'status', $existing['status'] ?? 'active'),
    'nextAppointmentDate' => hiv_date($data['nextAppointmentDate'] ?? null, $existing['nextAppointmentDate'] ?? hiv_plus_days(hiv_today(), 30)),
    'lastVisitDate' => hiv_text($data, 'lastVisitDate', $existing['lastVisitDate'] ?? ''),
    'lastRefillDate' => hiv_text($data, 'lastRefillDate', $existing['lastRefillDate'] ?? ''),
    'lastViralLoad' => hiv_text($data, 'lastViralLoad', $existing['lastViralLoad'] ?? ''),
    'lastViralLoadDate' => hiv_text($data, 'lastViralLoadDate', $existing['lastViralLoadDate'] ?? ''),
    'nextViralLoadDate' => hiv_date($data['nextViralLoadDate'] ?? null, $existing['nextViralLoadDate'] ?? null),
    'exitReason' => hiv_text($data, 'exitReason', $existing['exitReason'] ?? ''),
    'exitDate' => hiv_text($data, 'exitDate', $existing['exitDate'] ?? ''),
    'chw' => hiv_text($data, 'chw', $existing['chw'] ?? ''),
    'treatmentSupporter' => hiv_text($data, 'treatmentSupporter', $existing['treatmentSupporter'] ?? ''),
    'notes' => hiv_text($data, 'notes', $existing['notes'] ?? '')
];

/* hiv_text('') returns the incoming empty string which would wipe a stored
   value - for a full-form save this is intended (user cleared the field),
   but field-level auto-save sends only the changed key, so empty incoming
   values keep the stored ones unless the field was explicitly sent. */
foreach (['sex','dob','district','facility','entryPoint','whoStage','tbStatus',
          'pregnancyStatus','dsdmGroup','regimenLine','status','nextAppointmentDate'] as $k) {
    if (!isset($data[$k]) || $data[$k] === '' || $data[$k] === null) {
        if ($existing && isset($existing[$k])) { $client[$k] = $existing[$k]; }
    }
}

hiv_save_client($client);

if ($isNew) {
    hiv_save_event([
        'id' => hiv_next_sql_id('EV', 'hiv_events', 'id', '%'),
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
    ]);
    /* Client Registration register reads the clients list directly; the HIV
       Enrollment register reads workflow records, so mirror the enrolment. */
    $enrollmentRecord = hiv_register_workflow_record(
        'adult-hiv-enrollment',
        $id,
        $client['enrollmentDate'] ?: hiv_today(),
        'completed',
        'HIV Enrollment: ' . $fullName,
        [
            'entryPoint' => $client['entryPoint'],
            'enrollmentDate' => $client['enrollmentDate'],
            'whoStage' => $client['whoStage'],
            'dsdmGroup' => $client['dsdmGroup'],
            'clientStatus' => 'Nouvellement diagnostiqué / Newly Diagnosed'
        ],
        $fullName
    );
    /* WHO stage / DSDM filled at registration feed the ART Initiation and
       HIV Follow-up forms once the client is seen there. */
    $pdoEnrollment = hiv_get_pdo();
    if ($pdoEnrollment instanceof PDO && ($savedClient = hiv_load_client_record($id))) {
        hiv_treatment_artifact_save(
            $pdoEnrollment,
            (int) $savedClient['_rowId'],
            'enrollment',
            [
                'whoStage' => $client['whoStage'],
                'dsdmGroup' => $client['dsdmGroup'],
                'regimenLine' => $client['regimenLine'] ?? '',
                'regimen' => $client['regimen'] ?? '',
            ],
            is_string($enrollmentRecord) ? $enrollmentRecord : '',
            (string) $client['enrollmentDate']
        );
    }
}

hiv_json([
    'ok' => true,
    'message' => $isNew ? 'Client enrolled successfully.' : 'Client updated successfully.',
    'client' => hiv_enrich_client($client)
]);
