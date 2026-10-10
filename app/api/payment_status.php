<?php
// app/api/payment_status.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/PaymentStatusController.php';

// Prevent any accidental output before JSON
ob_start();

$db = new Database();
$conn = $db->connect();

$controller = new PaymentStatusController($conn);

if (isset($_GET['date'])) {
    $controller->getStatusList($_GET['date']);
} else {
    echo json_encode(["error" => "Missing date parameter"]);
}

ob_end_flush();
