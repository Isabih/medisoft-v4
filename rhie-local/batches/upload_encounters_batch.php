<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../link_base_url.php';
require_once __DIR__ . '/../../config/hie.php';
require_once __DIR__ . '/../models/UploadEncounterModel.php';
require_once __DIR__ . '/../controllers/UploadEncounterController.php';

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
$controller = new UploadEncounterController($model, $creds);

/* ONLY VISIT */
$sql = "SELECT DISTINCT
                em.client_id,
                em.date,
                em.type,
                em.encount_id
            FROM encounter_main em
            JOIN referral r ON em.client_id = r.client_id
            LEFT JOIN upid_patients up ON em.client_id = up.client_id
            LEFT JOIN patients p ON em.client_id = p.patient_id
            WHERE em.type = 'E_TRANSFER'
            AND em.rhie_status = 1 AND up.status = 2
            AND up.upid NOT LIKE 'UP%'
            AND (up.document_number IS NOT NULL OR up.document_number NOT LIKE 'TP-%')
            AND p.age IS NOT NULL
            AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
            ORDER BY em.date ASC
";

$stmt = $db->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
  echo "✅ Nothing to upload\n";
  exit;
}

foreach ($rows as $r) {
  $controller->uploadEncounter($r['client_id'], $r['date'], $r['encount_id']);
  echo "-----------------------------\n";
}

echo "✅ Batch finished\n";
