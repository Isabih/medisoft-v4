<?php
// app/api/reports/complaintes_api.php
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/reports/ComplaintController.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);

header("Content-Type: application/json");

if (!isset($_GET['client_id']) || !isset($_GET['start']) || !isset($_GET['end'])) {
  echo json_encode(["status" => "error", "message" => "Missing parameters"]);
  exit;
}

$db = (new Database())->connect();
$controller = new ComplaintController($db);

$data = $controller->getComplaints($_GET['client_id'], $_GET['start'], $_GET['end']);

echo json_encode([
  "status" => "success",
  "count" => count($data),
  "data" => $data
]);
