<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/NcdsPaymentStatusController.php';

ob_start();

$db = new Database();
$conn = $db->connect();

$controller = new NcdsPaymentStatusController($conn);

if (isset($_GET['from']) && isset($_GET['to'])) {
    $controller->getPaymentStatusByDateRange($_GET['from'], $_GET['to']);
} else {
    echo json_encode(["error" => "Missing date parameters"]);
}

ob_end_flush();
