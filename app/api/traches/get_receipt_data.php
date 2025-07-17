<?php
// File: api/get_receipt_data.php

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../controllers/ReceiptController.php';

if (isset($_GET['client_id'])) {
    $client_id = $_GET['client_id'];

    $controller = new ReceiptController();
    $data = $controller->getReceipt($client_id);

    echo json_encode($data);
} else {
    echo json_encode(['error' => 'client_id not set']);
}
