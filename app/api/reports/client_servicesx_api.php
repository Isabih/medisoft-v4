<?php
header("Content-Type: application/json");

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/reports/clientservicesxController.php';

$db = (new Database())->connect();

$service = $_GET['service'] ?? null;
$p1 = $_GET['p1'] ?? null;
$p2 = $_GET['p2'] ?? null;

if (!$service || !$p1 || !$p2) {
    echo json_encode(["status"=>false,"message"=>"Missing params"]);
    exit;
}

$controller = new ClientServicesxController($db);

echo json_encode($controller->getData($service,$p1,$p2));