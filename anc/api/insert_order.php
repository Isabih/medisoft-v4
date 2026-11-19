<?php
require __DIR__ . '/../../api_auth_guard.php';
// CORS headers for ANC API
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/models/Orders.php';

header('Content-Type: application/json');
error_log('Insert order request: ' . json_encode($_POST));

$client_id = $_POST['client_id'] ?? null;
$item = $_POST['item'] ?? null;
$type = $_POST['type'] ?? null;
$quantity = $_POST['quantity'] ?? 1;
$unityp = $_POST['unityp'] ?? null;
$status = $_POST['status'] ?? 'pending';
$date = $_POST['date'] ?? date('Y-m-d');

if (!$client_id || !$item || !$type) {
    error_log('Insert order failed: Missing required fields');
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields', 'received' => $_POST]);
    exit;
}

try {
    $orders = new Orders();
    $result = $orders->insertOrder([
        'client_id' => $client_id,
        'item' => $item,
        'type' => $type,
        'quantity' => $quantity,
        'unityp' => $unityp,
        'service' => $_POST['service'] ?? null,
        'period' => $_POST['period'] ?? null,
        'date' => $date,
        'status' => $status,
        'insured' => $_POST['insured'] ?? 0,
        'user' => $_SESSION['user_id'] ?? null,
        'insured' => $_POST['insured'] ?? 1,
    ]);
    error_log('Insert order result: ' . json_encode($result));
    echo json_encode($result);
} catch (Exception $e) {
    error_log('Insert order exception: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
