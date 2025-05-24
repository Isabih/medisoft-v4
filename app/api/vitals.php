<?php

require_once '../config/database.php';
error_log("Received in API: client_id=$clientId, date=$date");
require_once '../controllers/VitalSignsController.php';

$clientId = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? null;

if (!$clientId || !$date) {
    echo json_encode(['success' => false, 'message' => 'Missing client_id or date']);
    exit;
}

// Create DB connection
$database = new Database();
$dbh = $database->connect(); // returns PDO object

// ✅ Call controller with correct variables
$controller = new VitalSignsController($dbh);
$controller->getVitalSigns($clientId, $date);