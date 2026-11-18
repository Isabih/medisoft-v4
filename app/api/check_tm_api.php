<?php
require_once  __DIR__ . '/../models/UpdateComplete.php'; // Update this to your actual model path

$model = new Complete();

$client_id = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? null;
$item = $_GET['item'] ?? null;

if (!$client_id || !$date || !$item) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required data']);
    exit;
}

$result = $model->checkTmExists($client_id, $item, $date);
echo json_encode($result);
