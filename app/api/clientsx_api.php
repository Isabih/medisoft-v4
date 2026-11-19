<?php
// C:\xampp\htdocs\hie\medisoft\app\api\clientsx_api.php
header('Content-Type: application/json');

// Include controller (correct path)
include(__DIR__ . '/../../Controllers/ClientController.php');

$clientId = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;

if ($clientId > 0) {
    $patients = ClientController::getPatient($clientId);

    foreach ($patients as &$patient) {
        $orders = ClientController::getOrders($patient['patient_id']);
        $patient['orders'] = $orders;
    }

    echo json_encode($patients);
} else {
    echo json_encode(['error' => 'Invalid or missing client_id']);
}
?>