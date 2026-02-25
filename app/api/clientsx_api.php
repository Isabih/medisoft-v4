<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once __DIR__ . '/../../Controllers/ClientController.php';

$controller = new ClientController();

// SEARCH
if (isset($_GET['client'])) {

    $code = $_GET['client'];
    $result = $controller->searchClient($code);

    echo json_encode([
        "status" => "success",
        "data" => $result
    ]);
    exit;
}

// DELETE
if (isset($_POST['delete_order'])) {

    $deleted = $controller->removeOrder($_POST['delete_order']);

    echo json_encode([
        "status" => $deleted ? "success" : "error"
    ]);
    exit;
}

echo json_encode(["status" => "invalid request"]);