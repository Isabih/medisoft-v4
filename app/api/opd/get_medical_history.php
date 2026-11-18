<?php
header("Content-Type: application/json");

// Correct paths
require_once "../../../link2.php"; // Adjusted for XAMPP directory
require_once "../../controllers/MedicalHistoryController.php";

session_start();

try {
    // Allow only GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode([
            "status" => "error",
            "message" => "Only GET method allowed"
        ]);
        exit;
    }

    $patient_id = $_GET['patient_id'] ?? null;

    // Connect to database
    $db = new Database(true);
    $conn = $db->connect();

    // Initialize controller
    $controller = new MedicalHistoryController($conn);
    $response = $controller->getMedicalHistory($patient_id);

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
