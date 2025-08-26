<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php'; // db connection direction

$database = new Database();
$dbh = $database->connect();

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $clientId = $_GET['client_id'] ?? '';

        if ($clientId) {
            $stmt = $dbh->prepare("SELECT created_at, contact, risk, pofa, urinary FROM cpns_2 WHERE client_id = ? AND contact IS NOT NULL ORDER BY created_at DESC");
            $stmt->execute([$clientId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'history' => $rows
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Client ID is required.'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid request method.'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
