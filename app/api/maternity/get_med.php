<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json");

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/maternity/MedController.php';

try {
    $db = (new Database())->connect();
    $controller = new MedController($db);

    if (!isset($_GET['patient_id'])) {
        echo json_encode(["error" => "Missing patient_id"]);
        exit;
    }

    $patient_id = (int)$_GET['patient_id'];
    $date = isset($_GET['date']) ? trim($_GET['date']) : "";

    $data = $controller->getMedications($patient_id, $date);

    if (!is_array($data)) $data = [];

    echo json_encode($data);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}