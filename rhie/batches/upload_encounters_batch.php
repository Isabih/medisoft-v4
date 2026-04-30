<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../link_base_url.php';
require_once __DIR__ . '/../models/UploadEncounterModel.php';
require_once __DIR__ . '/../controllers/UploadEncounterController.php';

// TESTING CREDENTIALS
// $creds = [
//   'url' => 'http://197.243.24.138:5001',
//   'username' => 'medisoft',
//   'password' => 'medisoft@hie2024'
// ];

// PRODUCTION CREDENTIALS
$creds = [
  'url' => 'https://devhie.moh.gov.rw:5000',
  'username' => 'MRS_MEDISOFT',
  'password' => 'Medisoft@hie2025'
];

$db = (new Database())->connect();
$model = new UploadEncounterModel($db);
$controller = new UploadEncounterController($model, $creds);

/* ONLY VISIT */
$sql = "SELECT DISTINCT client_id, date, encount_id
FROM encounter_main
WHERE type = 'VISIT_ENCOUNTER'
AND rhie_status = 1 AND client_id = 933
ORDER BY date ASC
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
