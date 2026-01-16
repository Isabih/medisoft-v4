<?php

require_once __DIR__ . '/../models/UploadEncounterModel.php';
require_once __DIR__ . '/../controllers/UploadEncounterController.php';
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../link_base_url.php';

$creds = [
  'url' => 'http://197.243.24.138:5001',
  'username' => 'medisoft',
  'password' => 'medisoft@hie2024'
];

$db = (new Database())->connect();
$model = new UploadEncounterModel($db);
$controller = new UploadEncounterController($model, $creds);

/* ONLY VISIT */
$sql = "SELECT DISTINCT client_id, date
FROM encounter_main
WHERE type = 'VISIT_ENCOUNTER'
AND rhie_status = 2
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
  $controller->uploadVisit($r['client_id'], $r['date']);
  echo "-----------------------------\n";
}

echo "✅ Batch finished\n";
