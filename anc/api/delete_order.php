<?php
require __DIR__ . '/../../api_auth_guard.php';
// CORS headers for ANC API
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../link2.php';

header('Content-Type: application/json');
error_log('Delete order request: ' . json_encode($_POST));

$client_id = $_POST['client_id'] ?? null;
$item = $_POST['item'] ?? null;
$date = $_POST['date'] ?? null;

if (!$client_id || !$item || !$date) {
    error_log('Delete order failed: Missing required fields');
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields', 'received' => $_POST]);
    exit;
}

$db = new Database();
$pdo = $db->connect();

try {
    $stmt = $pdo->prepare("DELETE FROM orders WHERE client_id = :client_id AND item = :item AND DATE(date) = :date");
    $stmt->execute([
        ':client_id' => $client_id,
        ':item' => $item,
        ':date' => $date
    ]);
    $rowCount = $stmt->rowCount();
    error_log("Delete order result: Deleted {$rowCount} rows");
    
    echo json_encode(['status' => 'success', 'message' => 'Order deleted', 'rows_affected' => $rowCount]);
} catch (Exception $e) {
    error_log('Delete order exception: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
