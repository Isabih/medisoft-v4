<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../link_base_url.php';
require_once __DIR__ . '/../../config/hie.php';
require_once __DIR__ . '/../models/UploadEncounterModel.php';
require_once __DIR__ . '/../controllers/UploadEncounterController.php';
require_once __DIR__ . '/batch_helpers.php';
require_once __DIR__ . '/../lib/RhieReferralScope.php';

/*
|--------------------------------------------------------------------------
| Upload observations for visits already accepted by HIE (visit rhie_status=1).
| Referred patients only — business rule preserved via INNER JOIN referral.
| Full Swagger-compliant payload builders rebuilt in Phases 5–9.
|--------------------------------------------------------------------------
*/
$creds = [
    'url'      => $hie_url,
    'username' => $hie_username,
    'password' => $hie_password,
];

$db = (new Database())->connect();
$model = new UploadEncounterModel($db);
$controller = new UploadEncounterController($model, $creds);

$rebuild = require __DIR__ . '/../config/rebuild.php';
$cutover = $rebuild['start_date'];

$sql = "SELECT DISTINCT
            em.client_id,
            em.date,
            em.encount_id AS visit_encount_id
        FROM encounter_main em
        INNER JOIN referral r ON em.client_id = r.client_id AND r.deleted = 0
        INNER JOIN upid_patients up ON em.client_id = up.patient_id
        INNER JOIN patients p ON em.client_id = p.patient_id
        WHERE em.type = 'VISIT_ENCOUNTER'
          AND em.rhie_status = 1
          AND em.date >= :cutover
          AND up.status = 2
          AND up.upid NOT LIKE 'UP%'
          AND up.document_number IS NOT NULL
          AND up.document_number NOT LIKE 'TP-%'
          AND p.age IS NOT NULL
          AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
          AND EXISTS (
              SELECT 1 FROM encounter_patients ep
              WHERE ep.client_id = em.client_id
                AND ep.date = em.date
                AND ep.rhie_status = 2
          )
        ORDER BY em.date ASC
        LIMIT " . rhieBatchRecordLimit();

$stmt = $db->prepare($sql);
$stmt->bindValue(':cutover', $cutover);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    rhieBatchChildDone('✅ No observations pending upload');
}

$processed = 0;
foreach ($rows as $r) {
    $controller->uploadEncounter($r['client_id'], $r['date'], $r['visit_encount_id']);
    $processed++;
    echo "-----------------------------\n";
}

rhieBatchChildDone("✅ Observation batch finished ({$processed} visit-days)", $processed);
