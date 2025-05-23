<?php
require_once(__DIR__ . '/../controllers/NcdsController.php');
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = $_POST['client_id'] ?? null;
    $field = $_POST['field'] ?? null;
    $value = $_POST['value'] ?? null;

    if ($client_id && $field && strlen($value) > 1) {
        $controller = new NcdsController();
        $controller->upsertField($client_id, $field, $value);
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error']);
    }
}
