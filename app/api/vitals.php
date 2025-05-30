<?php

require_once '../config/database.php';
require_once '../controllers/VitalSignsController.php';

// Sanitize and validate input
$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : null;
$date = $_GET['date'] ?? null;

if (!$clientId || !$date || !strtotime($date)) {
    echo json_encode(['success' => false, 'message' => 'Missing or invalid client_id or date']);
    exit;
}

error_log("📥 Received in API: client_id=$clientId, date=$date");

// Create DB connection
$database = new Database();
$dbh = $database->connect();

// Call controller
$controller = new VitalSignsController($dbh);
$controller->getVitalSigns($clientId, $date);
