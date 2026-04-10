<?php
header("Content-Type: application/json");
ini_set('memory_limit','1024M');
ini_set('max_execution_time',0);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/reports/clientservicesxController.php';

$db = (new Database())->connect();
$controller = new ClientServicesxController($db);

// Get filters
$service = $_GET['service'] ?? null;
$p1 = $_GET['p1'] ?? null;
$p2 = $_GET['p2'] ?? null;

// Validate
if (!$service || !$p1 || !$p2) {
    echo json_encode(["status"=>false,"message"=>"Missing required parameters"]);
    exit;
}

// Optional: limit large queries
$limit = 1000; // max rows per request
$offset = 0;

// Fetch data safely
try {
    $data = $controller->getReport($service, $p1, $p2, $limit, $offset);
    echo json_encode($data);
} catch (Exception $e) {
    echo json_encode(["status"=>false,"message"=>$e->getMessage()]);
}