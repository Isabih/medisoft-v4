<?php
// app/api/zakhealth/sync_vital_sign_online.php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/zakhealth/VitalSignOnlineSyncController.php';

try {
  // PDO connections
  $localDb  = (new Database())->connect();
  $onlineDb = (new OnlineDatabase())->connect();

  // Get LOCAL FOSAID (mysqli)
  $sections = $link->query("SELECT fosaid FROM address LIMIT 1");
  $section  = $sections ? $sections->fetch_assoc() : null;

  if (!$section || empty($section['fosaid'])) {
    throw new Exception('Local FOSAID not found');
  }

  $controller = new VitalSignOnlineSyncController($onlineDb, $localDb);
  $response   = $controller->sync($section['fosaid']);

  echo json_encode($response);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode([
    'status'  => 'error',
    'message' => $e->getMessage()
  ]);
}
