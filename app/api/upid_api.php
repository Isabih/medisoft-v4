<?php
include __DIR__ . '/../../link2.php';
include __DIR__ . '/../models/PatientUPID.php';
include __DIR__ . '/../controllers/UPIDController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $documentType = $_POST['documentType'] ?? null;
  $documentNumber = $_POST['documentNumber'] ?? null;
  $patientId = $_POST['patientId'] ?? null;

  if (!$documentType || !$documentNumber || !$patientId) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
  }

  $db = new Database();
  $conn = $db->connect();
  $model = new PatientUPID($conn);
  $controller = new UPIDController($model);
  $result = $controller->generateUPID($documentType, $documentNumber, $patientId);
  echo json_encode($result);
}
