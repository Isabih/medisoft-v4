<?php
// app/api/lab_results/get_rapid_exam.php
// API Endpoint
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization");
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize our APIs
include_once(__DIR__ . '/../../controllers/ConsultController.php');

$method = $_SERVER['REQUEST_METHOD'];
$controller = new ConsultController();

if ($method === 'GET' && isset($_GET['type']) && isset($_GET['insu'])) {
  $query = $_GET['query'] ?? '';
  $controller->searchRapidExams($_GET['type'], $_GET['insu'], $query);
  exit;
}

echo json_encode(["error" => "Invalid request"]);
