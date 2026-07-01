<?php

require_once __DIR__ . '/../models/UploadEncounterModel.php';
require_once __DIR__ . '/../controllers/UploadVisitEncounterController.php';
require_once __DIR__ . '/../../config/hie.php';
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../link_base_url.php';
require_once __DIR__ . '/batch_helpers.php';

/*
|--------------------------------------------------------------------------
| HIE CREDENTIALS
|--------------------------------------------------------------------------
*/
$creds = [
  'url'      => $hie_url,
  'username' => $hie_username,
  'password' => $hie_password
];

$db = (new Database())->connect();
$model = new UploadEncounterModel($db);
$controller = new UploadVisitEncounterController($model, $creds);

/* ONLY VISIT */
$sql = "SELECT DISTINCT
        em.client_id,
        up.upid,
        em.date,
        p.age,
        em.encount_id AS resource_encount_id
      FROM encounter_main em
      JOIN referral r ON em.client_id = r.client_id
      LEFT JOIN upid_patients up ON em.client_id = up.client_id
      LEFT JOIN patients p ON em.client_id = p.patient_id
      WHERE type IN ('VISIT_ENCOUNTER')
      AND em.rhie_status = 2 AND up.status = 2
      AND up.upid NOT LIKE 'UP%'
      AND (up.document_number IS NOT NULL OR up.document_number NOT LIKE 'TP-%')
      AND p.age IS NOT NULL
      AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
      ORDER BY date ASC
";

$stmt = $db->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
  rhieBatchChildDone('✅ Nothing to upload');
}

foreach ($rows as $r) {
  $result = $controller->upload($r['client_id'], $r['date'], 'VISIT_ENCOUNTER');
  echo "-----------------------------\n";
  echo json_encode([
    "status" => "success",
    "date" => $r['date'],
    "client_id" => $r['client_id'],
    "resource_encount_id" => $r['resource_encount_id'],
    "response" => $result
  ], JSON_PRETTY_PRINT);
}

echo "✅ Batch finished\n";

if (defined('RHIE_BATCH_CHILD') && RHIE_BATCH_CHILD) {
  return;
}
