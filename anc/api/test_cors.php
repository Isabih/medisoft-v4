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

try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Test database connection
    $stmt = $pdo->prepare("SELECT 1 as test");
    $stmt->execute();
    $result = $stmt->fetch();
    
    echo json_encode([
        'status' => 'success',
        'message' => 'CORS and database connection working',
        'server_info' => [
            'host' => $_SERVER['HTTP_HOST'] ?? 'unknown',
            'origin' => $_SERVER['HTTP_ORIGIN'] ?? 'none',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ],
        'database_test' => $result
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>