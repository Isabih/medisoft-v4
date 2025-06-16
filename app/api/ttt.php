<?php
require_once  __DIR__ . '/../../link2.php';
require_once  __DIR__ . '/../models/ClientData.php';

$clientId = $_GET['client_id'] ?? null;
$month = $_GET['month'] ?? null;
$year = $_GET['year'] ?? null;

// Validate inputs
if (!$clientId || !$month || !$year) {
    http_response_code(400);
    echo json_encode(["error" => "Missing client_id, month, or year"]);
    exit;
}

// Ensure month and year are numeric and valid
if (!is_numeric($month) || !is_numeric($year) || $month < 1 || $month > 12 || $year < 1900) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid month or year"]);
    exit;
}

$db = (new Database())->connect();
$model = new ClientData($db);

try {
    $data = $model->getMonthlyTTTWithProducts((int)$clientId, (int)$month, (int)$year);
    echo json_encode(["ttt" => $data]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Server error: " . $e->getMessage()]);
}
