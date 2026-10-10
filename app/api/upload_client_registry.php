<?php
header('Content-Type: application/json');

require __DIR__ . '/../../link2.php';
require __DIR__ . '/../config/hie_config.php';
require __DIR__ . '/../models/ClientRegistryModel.php';
require __DIR__ . '/../controllers/ClientRegistryController.php';

// ✅ Create the DB connection instance
$database = new Database();
$dbh = $database->connect(); // This returns the PDO object

// Accept POST request with JSON body
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['client_id'])) {
  http_response_code(400);
  echo json_encode(["error" => "Missing client_id"]);
  exit;
}

$clientID = $data['client_id'];

try {
  $model = new ClientRegistryModel($dbh);
  $controller = new ClientRegistryController($model, $hie_config);
  ob_start(); // to capture echo output from the controller
  $controller->processClient($clientID);
  $output = ob_get_clean();

  echo json_encode([
    "message" => "Client registry process completed.",
    "log" => $output
  ]);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(["error" => $e->getMessage()]);
}
