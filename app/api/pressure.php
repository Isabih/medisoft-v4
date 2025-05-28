<?php

require_once '../config/database.php';
require_once '../models/ClientData.php';

// Sanitize inputs
$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : null;
$month = isset($_GET['month']) ? (int) $_GET['month'] : null;
$year = isset($_GET['year']) ? (int) $_GET['year'] : null;

// Validate inputs
if (!$clientId || !$month || !$year) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing client_id, month, or year'
    ]);
    exit;
}

error_log("📥 Pressure API request: client_id=$clientId, month=$month, year=$year");

// DB connection
$database = new Database();
$dbh = $database->connect();

// Fetch pressure data
try {
    $model = new ClientData($dbh);
    $stmt = $model->getVitalSignsPressureOnly($clientId, $month, $year);
    $pressureVitals = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'client_id' => $clientId,
        'month' => $month,
        'year' => $year,
        'vitals' => $pressureVitals
    ]);
} catch (PDOException $e) {
    error_log("❌ Pressure API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}
