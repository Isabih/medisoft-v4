<?php
// app/batch/upload_encounters_batch.php
require_once __DIR__ . '/../models/UploadEncounterModel.php';
require_once __DIR__ . '/../controllers/UploadEncounterController.php';
require_once __DIR__ . '/../../link2.php'; // DB connection
require_once __DIR__ . '/../../config/hie.php'; // Adjust as needed

// Setup RHIE credentials
$creds = [
  'url' => $hie_url,
  'username' => $hie_username,
  'password' => $$hie_password,
];

// Initialize DB and MVC
$database = new Database();
$db = $database->connect();
$model = new UploadEncounterModel($db);
$controller = new UploadEncounterController($model, $creds);

// Step 1: Get all distinct client_id + date + type where rhie_status = 2
$query = "SELECT DISTINCT client_id, date, type, upid
    FROM encounter_main 
    WHERE 
      (type = 'consultation' AND rhie_status IN (1, 2)) OR 
      (type != 'consultation' AND rhie_status = 2) AND date BETWEEN '2025-04-18' AND CURRENT_DATE()
    ORDER BY date ASC
";
$stmt = $db->prepare($query);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Step 2: Loop through each combination and call the upload function
if (!$rows) {
  echo "✅ No pending encounters to upload.\n";
  exit;
}

foreach ($rows as $row) {
  $client_id = $row['client_id'];
  $date = $row['date'];
  $upid = $row['upid'];
  $type = $row['type']; // expected to be 'medication', 'lab', 'vital', etc.

  echo "🔄 Uploading [$type] for UPID: $upid | Client ID: $client_id | Date: $date\n";
  $controller->upload($client_id, $date, $type);
  echo "-----------------------------\n";
}

echo "✅ Batch upload complete.\n";
