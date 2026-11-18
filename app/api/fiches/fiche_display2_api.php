<?php
header("Content-Type: application/json");


require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/fiches/FicheDisplay2Controller.php';

$client_id = $_GET['client_id'] ?? null;


if (!$client_id) {
    echo json_encode([
        "status" => false,
        "message" => "client_id required"
    ]);
    exit;
}

$controller = new FicheDisplay2Controller($link);
$data = $controller->getFiche($client_id);

echo json_encode($data, JSON_PRETTY_PRINT);