<?php

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../../controllers/cashier/ReceiptController.php';
require_once __DIR__ . '/../../../models/cashier/ReceiptModel.php';


require_once __DIR__ . '/../../../../link2.php';

$database = new Database();
$db = $database->connect();

$controller = new ReceiptController($db);

$action = $_GET['action'] ?? '';

if ($action === 'list') {

    echo json_encode(
        $controller->getPatientsWithDebts()
    );

    exit;
}
if ($action === 'pay') {

    $data = json_decode(file_get_contents("php://input"), true);

    echo json_encode(
        $controller->payDebt($data)
    );

    exit;
}
