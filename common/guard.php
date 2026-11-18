<?php
// Use client_id from URL (equals patients.patient_id)
$clientId = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
if ($clientId <= 0) {
  http_response_code(400);
  echo "Invalid or missing client_id";
  exit;
}

// verify patient exists
$stmt = $pdo->prepare("SELECT patient_id, given_name, family_name FROM patients WHERE patient_id=?");
$stmt->execute([$clientId]);
$patient = $stmt->fetch();

if (!$patient) {
  http_response_code(404);
  echo "Patient not found.";
  exit;
}
