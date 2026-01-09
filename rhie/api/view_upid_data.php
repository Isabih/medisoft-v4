<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// rhie/api/view_upid_data.php
header('Content-Type: application/json');

// Include DB connection and required classes
require __DIR__ . '/../../link2.php';
include __DIR__ . '/../models/ClientRegistryModel.php';

// ✅ Create the DB connection instance
$database = new Database();
$dbh = $database->connect(); // This returns the PDO object

// Get the UPID from query params
if (!isset($_GET['upid']) || empty($_GET['upid'])) {
  echo json_encode([
    "success" => false,
    "message" => "UPID is required."
  ]);
  exit;
}

$upid = $_GET['upid'];

try {
  // Initialize model
  $model = new ClientRegistryModel($dbh);

  // Fetch data using model method
  $data = $model->getClientDataByUpid($upid);

  if (!$data) {
    echo json_encode([
      "success" => false,
      "message" => "No data found for UPID: $upid"
    ]);
  } else {
    echo json_encode([
      "success" => true,
      "message" => "Data retrieved successfully.",
      "data" => $data
    ]);
  }
} catch (Exception $e) {
  echo json_encode([
    "success" => false,
    "message" => "Error occurred: " . $e->getMessage()
  ]);
}
