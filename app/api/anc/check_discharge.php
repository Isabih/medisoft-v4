<?php
// app/api/anc/check_discharge.php
header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';

$patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;

if (!$patient_id) {
    echo json_encode(['status' => 'error', 'message' => 'No patient ID']);
    exit;
}

$stmt = $mysqli->prepare("SELECT anc_discharge_id, status FROM anc_discharge WHERE patient_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->bind_param('i', $patient_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode(['status' => 'success', 'discharged' => true, 'discharge_status' => $row['status']]);
} else {
    echo json_encode(['status' => 'success', 'discharged' => false]);
}
