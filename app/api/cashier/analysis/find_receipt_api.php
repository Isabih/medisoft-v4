<?php

require_once '../../controllers/cashier/ReceiptController.php';
require_once '../../config/database.php';

header('Content-Type: application/json');

$db = (new Database())->connect();
$controller = new ReceiptController($db);

$receipt = $_GET['receipt'] ?? null;

if (!$receipt) {
    echo json_encode(["error" => "Receipt required"]);
    exit;
}

echo json_encode(
    $controller->findReceipt($receipt)
);
