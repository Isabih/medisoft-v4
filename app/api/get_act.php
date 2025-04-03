<?php
// API Endpoint
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization");
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize our APIs
include_once('../controllers/ConsultController.php');

$method = $_SERVER['REQUEST_METHOD'];
$controller = new ConsultController();

if ($method === 'GET' && isset($_GET['type']) && isset($_GET['insu'])) {
  $query = $_GET['query'] ?? '';
  $controller->searchActs($_GET['type'], $_GET['insu'], $query);
  exit;
}

if ($method === 'POST' && isset($_POST['act_id'])) {
  $controller->addAct($_POST['act_id'], $_POST['act'], $_POST['code'], $_POST['price']);
  exit;
}

echo json_encode(["error" => "Invalid request"]);
