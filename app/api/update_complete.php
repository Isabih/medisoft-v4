<?php
require_once __DIR__ . '/../models/UpdateComplete.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $complete = new Complete();
    $response = $complete->updateComplete();
    echo json_encode($response);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
