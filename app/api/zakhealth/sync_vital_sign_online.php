<?php
// app/api/zakhealth/sync_vital_sign_online.php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/zakhealth/VitalSignOnlineSyncController.php';

try {
  // Create DB connections
  $localDb  = (new Database())->connect();
  $onlineDb = (new OnlineDatabase())->connect();

  $controller = new VitalSignOnlineSyncController($onlineDb, $localDb);
  echo json_encode($controller->sync());
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode([
    'status' => 'error',
    'message' => $e->getMessage()
  ]);
}
