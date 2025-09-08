<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../link_base_url.php';
require_once __DIR__ . '/../config/hie_config.php';
require_once __DIR__ . '/../models/ClientRegistryModel.php';
require_once __DIR__ . '/../controllers/ClientRegistryController.php';

// Load HIE credentials
$config = [
  // 'url' => 'http://197.243.24.138:5001',
  'url' => 'https://devhie.moh.gov.rw:5000',
  // 'username' => 'medisoft',
  'username' => 'MRS_MEDISOFT',
  // 'password' => 'medisoft@hie2024',
  'password' => 'Medisoft@hie2025',
  'local_api_url' => 'http://localhost/hie/medisoft/app/api/view_upid_data.php'
];

// ✅ Create the DB connection instance
$database = new Database();
$db = $database->connect(); // This returns the PDO object
$model = new ClientRegistryModel($db);
$controller = new ClientRegistryController($model, $config);

// Get all unique client IDs that need processing
// $query = "SELECT DISTINCT client_id FROM upid_patients WHERE upid = '250419-0440-3303'";
$query = "SELECT DISTINCT client_id FROM upid_patients WHERE status IN (0, 1, 3)";
$stmt = $db->prepare($query);
$stmt->execute();
$clientIDs = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($clientIDs)) {
  echo "No clients to process.\n";
  exit;
}

foreach ($clientIDs as $clientID) {
  echo "Processing client ID: $clientID\n";
  $controller->processClient($clientID);
  echo "-----------------------------\n";
}
