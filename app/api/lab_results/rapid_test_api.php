<?php
// app/api/lab_results/rapid_test_api.php

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once(__DIR__ . '/../../controllers/lab_results/RapidTestController.php');

try {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON']);
        exit;
    }

    $controller = new RapidTestController();

    // Handle DELETE action
    if (isset($data['action']) && $data['action'] === 'delete') {
        if (!isset($data['client_id']) || !isset($data['exam_id']) || !isset($data['date'])) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required fields for delete']);
            exit;
        }
        $response = $controller->deleteRapidTest($data['client_id'], $data['exam_id'], $data['date']);
        echo json_encode($response);
        exit;
    }

    // Validate required fields for save
    $required = ['client_id', 'item', 'type', 'service', 'date', 'user'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            echo json_encode(['status' => 'error', 'message' => "Missing required field: $field"]);
            exit;
        }
    }

    $response = $controller->saveRapidTest([
        'client_id'   => $data['client_id'],
        'item'        => $data['item'],
        'type'        => $data['type'],
        'quantity'    => $data['quantity'] ?? 1,
        'unityp'      => $data['unityp'] ?? '',
        'service'     => $data['service'],
        'period'      => $data['period'] ?? date('F-Y'),
        'date'        => $data['date'],
        'status'      => $data['status'] ?? 'pending',
        'insured'     => $data['insured'] ?? 0,
        'user'        => $data['user'] ?? $_SESSION['user_id'],
        'rapidResult' => $data['rapidResult'] ?? ''
    ]);

    echo json_encode($response);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
