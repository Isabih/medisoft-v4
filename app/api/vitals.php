<?php

require_once '../config/database.php';
require_once '../controllers/VitalSignsController.php';

// Sanitize input
$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : null;
$date = $_GET['date'] ?? null;

// Log after assignment
error_log("Received in API: client_id=$clientId, date=$date");

// Validate input
if (!$clientId || !$date) {
    echo json_encode(['success' => false, 'message' => 'Missing client_id or date']);
    exit;
}

// Create DB connection
$database = new Database();
$dbh = $database->connect();

// Call controller
$controller = new VitalSignsController($dbh);
$controller->getVitalSigns($clientId, $date);