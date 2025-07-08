<?php

require_once  __DIR__ . '/../../link2.php';
require_once  __DIR__ . '/../controllers/VitalSignsController.php';

$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : null;
$date = $_GET['date'] ?? null;
$mois = isset($_GET['mois']) ? (int) $_GET['mois'] : null;

if (!$clientId || (!$mois && !$date)) {
    echo json_encode(['success' => false, 'message' => 'Missing client_id or mois/date']);
    exit;
}

error_log("📥 Received in API: client_id=$clientId, date=$date, mois=$mois");

try {
    $database = new Database();
    $dbh = $database->connect();

    $controller = new VitalSignsController($dbh);

    // Use mois if provided, otherwise resolve from date (optional logic)
    $result = $controller->getVitalSignsByMois($clientId, $mois, $date);

    echo json_encode([
    'success' => true,
    'vitals' => $result['vitals'],
    'pressure_bmi_height' => $result['pressure_bmi_height'] ?? [],
    'lab_results' => $result['lab_results'] ?? [],
    'monthly_severity_17' => $result['monthly_severity_17'] ?? [],
    'monthly_pressure' => $result['monthly_pressure'] ?? []  // ✅ New line
]);

} catch (Exception $e) {
    error_log("❌ Exception: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
