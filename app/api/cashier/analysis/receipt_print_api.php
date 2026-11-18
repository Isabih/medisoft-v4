<?php

session_start();

header('Content-Type: application/json');
require_once __DIR__ . '/../../../controllers/cashier/ReceiptController.php';
require_once __DIR__ . '/../../../models/cashier/ReceiptModel.php';


require_once __DIR__ . '/../../../../link2.php';

$database = new Database();
$db = $database->connect();

$controller = new ReceiptController($db);

$receipt = $_GET['receipt'] ?? null;

echo json_encode([
    "items" => $controller->getReceiptForPrint($receipt)
]);
