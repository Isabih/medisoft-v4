<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json");


<<<<<<< HEAD
require_once __DIR__ . '/../../config/database.php';
=======
// require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../../../link2.php';

>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
require_once __DIR__ . '/../../controllers/maternity/MaternityExamController.php';

try {
    $db = (new Database())->connect();
    $controller = new MaternityExamController($db);

    if (!isset($_GET['patient_id'])) {
        echo json_encode(["error" => "Missing patient_id"]);
        exit;
    }

    $patient_id = (int)$_GET['patient_id'];
    $date = isset($_GET['date']) ? trim($_GET['date']) : "";

    $data = $controller->getExams($patient_id, $date);

    // Ensure $data is an array
    if (!is_array($data)) $data = [];

    echo json_encode($data);
} catch (Exception $e) {
    // Return error as JSON
    echo json_encode(["error" => $e->getMessage()]);
}