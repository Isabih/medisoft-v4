<?php

// 🔹 Define project root (portable)
define('APP_ROOT', realpath(__DIR__ . '/../../'));

require_once APP_ROOT . '/link2.php';
require_once APP_ROOT . '/link_base_url.php';
require_once APP_ROOT . '/app/config/hie_config.php';
require_once APP_ROOT . '/app/models/ClientRegistryModel.php';
require_once APP_ROOT . '/app/controllers/ClientRegistryController.php';

// 🔹 Config (local + online safe)
$config = [
  'url' => 'https://devhie.moh.gov.rw:5000',
  'username' => 'MRS_MEDISOFT',
  'password' => 'Medisoft@hie2025',
  'local_api_url' => BASE_URL . '/app/api/view_upid_data.php'
];

// 🔹 DB connection
$database = new Database();
$db = $database->connect();

$model = new ClientRegistryModel($db);
$controller = new ClientRegistryController($model, $config);

// 🔹 Get clients to process
$query = "SELECT DISTINCT client_id FROM upid_patients WHERE status IN (0,1,3)";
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
