<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/VitalSignsController.php';

header('Content-Type: application/json');

$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : null;
$date     = $_GET['date'] ?? null;
$mois     = isset($_GET['mois']) ? (int) $_GET['mois'] : null;

if (!$clientId || (!$mois && !$date)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing client_id or mois/date']);
    exit;
}

error_log("📥 Received in API: client_id=$clientId, date=$date, mois=$mois");

try {
    $database = new Database();
    $dbh = $database->connect();

    $controller = new VitalSignsController($dbh);
    $result = $controller->getVitalSignsByMois($clientId, $mois, $date);

    $result['success'] = true;
    echo json_encode($result);

} catch (Exception $e) {
    error_log("❌ Exception: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
