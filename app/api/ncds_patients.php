<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/NcdPatientController.php';

// Connect to DB
$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
    echo json_encode(["status" => "error", "message" => "Database connection error"]);
    exit;
}

// Get date from query string (or default to today)
$date = isset($_GET['date']) && !empty($_GET['date']) 
    ? $_GET['date'] 
    : date('Y-m-d');

// Run controller
$controller = new NcdPatientController($pdo);
$controller->index($date);
