<?php
require_once __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    hiv_fail('POST is required.', 405);
}

$data = hiv_input();
$clientId = hiv_text($data, 'clientId');

if ($clientId === '') {
    hiv_fail('Client is required.');
}

/* Load only this client - hiv_read_store() pulls the whole store and dies
   on large installs ("save error"). */
$client = hiv_load_client_record($clientId);
if (!$client) {
    hiv_fail('Client was not found.', 404);
}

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

hiv_save_client($client);

hiv_save_event([
    'id' => hiv_next_sql_id('EV', 'hiv_events', 'id', '%'),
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
]);

/* ART Initiation register reads hiv_program_enrollments (via the
   'enrollments' API route) - upsert the active ART row so this service
   appears there. */
try {
    $pdo = hiv_get_pdo();
    if ($pdo instanceof PDO && !empty($client['_rowId'])) {
        $facilityId = (int) ($pdo->query("SELECT id FROM hiv_facilities WHERE is_active = 1 LIMIT 1")->fetchColumn() ?: 1);
        $existing = $pdo->prepare("SELECT id FROM hiv_program_enrollments WHERE patient_id = ? AND program = 'hiv' AND care_status = 'active' AND is_active = 1 LIMIT 1");
        $existing->execute([$client['_rowId']]);
        if ($rowId = $existing->fetchColumn()) {
            $pdo->prepare("UPDATE hiv_program_enrollments SET art_start_date = ?, regimen = ?, regimen_line = ?, dsdm_group = ?, who_stage = ?, tb_status = ?, pregnancy_status = ?, updated_at = NOW() WHERE id = ?")
                ->execute([$client['artStartDate'], $client['regimen'], $client['regimenLine'], $client['dsdmGroup'], $client['whoStage'], $client['tbStatus'], $client['pregnancyStatus'], $rowId]);
        } else {
            $pdo->prepare("INSERT INTO hiv_program_enrollments
                (patient_id, facility_id, program, enrollment_date, art_start_date, regimen, regimen_line, dsdm_group, who_stage, tb_status, pregnancy_status, care_status, is_active, created_at, updated_at)
                VALUES (?, ?, 'hiv', ?, ?, ?, ?, ?, ?, ?, ?, 'active', 1, NOW(), NOW())")
                ->execute([$client['_rowId'], $facilityId, $client['enrollmentDate'] ?: $client['artStartDate'], $client['artStartDate'], $client['regimen'], $client['regimenLine'], $client['dsdmGroup'], $client['whoStage'], $client['tbStatus'], $client['pregnancyStatus']]);
        }
    }
} catch (Throwable $e) {
    error_log('art_save: enrollment upsert failed: ' . $e->getMessage());
}

hiv_register_workflow_record(
    'art-initiation',
    $clientId,
    $client['artStartDate'] ?: hiv_today(),
    'completed',
    'ART Initiation: ' . $client['regimen'],
    [
        'artStartDate' => $client['artStartDate'],
        'regimen' => $client['regimen'],
        'regimenLine' => $client['regimenLine'],
        'dsdmGroup' => $client['dsdmGroup'],
        'whoStage' => $client['whoStage'],
        'tbStatus' => $client['tbStatus'],
        'pregnancyStatus' => $client['pregnancyStatus'],
        'serumCreatinine' => hiv_text($data, 'serumCreatinine'),
        'calculatedCrCl' => hiv_text($data, 'calculatedCrCl')
    ],
    (string) ($client['fullName'] ?? '')
);

/* WHO stage, DSDM model, regimen line and ARV regimen are completed by any of
   the three HIV services - keep this ART Initiation answer available to the
   HIV Enrollment and HIV Follow-up forms as well. */
$pdoArtifact = hiv_get_pdo();
if ($pdoArtifact instanceof PDO) {
    hiv_treatment_artifact_save($pdoArtifact, (int) $client['_rowId'], 'art_initiation', $client, '', (string) $client['artStartDate']);
}

hiv_json([
    'ok' => true,
    'message' => 'ART enrollment saved.',
    'client' => hiv_enrich_client($client)
]);
