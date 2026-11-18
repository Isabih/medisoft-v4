<?php
// app/batch/zakhealth/sync_vital_sign_online.php
header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
  require_once __DIR__ . '/../../../link2.php';
  require_once __DIR__ . '/../../controllers/zakhealth/VitalSignOnlineSyncController.php';

  if (!isset($link)) {
    throw new Exception('mysqli $link not available');
  }

  // PDO connections
  $localDb  = (new Database())->connect();
  $onlineDb = (new OnlineDatabase())->connect();

  // Fetch FOSAID
  $res = $link->query("SELECT fosaid FROM address LIMIT 1");
  if (!$res) {
    throw new Exception('Failed to query address table');
  }

  $row = $res->fetch_assoc();
  if (!$row || empty($row['fosaid'])) {
    throw new Exception('Local FOSAID not found');
  }

  $fosaid = $row['fosaid'];

  $controller = new VitalSignOnlineSyncController($onlineDb, $localDb);

  // ✅ MUST pass fosaid
  $result = $controller->sync($fosaid);

  echo json_encode($result);
  exit;
} catch (Throwable $e) {
  echo json_encode([
    'status'  => 'error',
    'message' => $e->getMessage()
  ]);
  exit;
}
