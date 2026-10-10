<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';

if (!isset($_GET['client_id'], $_GET['date'])) {
  echo json_encode(['has_pending' => false]);
  exit;
}

$clientId = (int) $_GET['client_id'];
$date     = $_GET['date'];

$sql = "SELECT COUNT(*) 
  FROM vital_sign_online
  WHERE patient_id = ?
    AND DATE(measurement_time) = ?
    AND is_transferred = 0
";

$stmt = $link->prepare($sql);
$stmt->bind_param('is', $clientId, $date);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();

echo json_encode([
  'has_pending' => $count > 0,
  'count'       => $count
]);
