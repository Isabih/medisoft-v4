<?php

require_once  __DIR__ . '/../../link2.php';
require_once  __DIR__ . '/../controllers/VitalSignsController.php';

$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : null;
$date = $_GET['date'] ?? null;

if (!$clientId || !$date || !strtotime($date)) {
    echo json_encode(['success' => false, 'message' => 'Missing or invalid client_id or date']);
    exit;
}

error_log("📥 Received in API: client_id=$clientId, date=$date");

try {
    $database = new Database();
    $dbh = $database->connect();

    $controller = new VitalSignsController($dbh);
    $result = $controller->getVitalSigns($clientId, $date);

    echo json_encode([
        'success' => true,
        'vitals' => $result['vitals'],
        'monthly_severity_17' => $result['monthly_severity_17']
    ]);
} catch (Exception $e) {
    error_log("❌ Exception: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
