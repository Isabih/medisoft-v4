<?php
require_once  __DIR__ . '/../../link2.php';
require_once  __DIR__ . '/../models/Patient.php';
// require_once  __DIR__ . '/../models/InsurancePatient.php';
// require_once  __DIR__ . '/../models/Client.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  header('Content-Type: application/json');
  $input = json_decode(file_get_contents("php://input"), true);
  $db = new Database();
  $insurancePatient = new InsurancePatient($db->conn);
  $patient = new Patient($db->conn);
  $client = new Client($db->conn);

  $db->conn->begin_transaction();
  try {
    $insurance_patient_id = $insurancePatient->insertInsurancePatient($input['insu_client_id'], $input['insurance_id']);
    if (!$insurance_patient_id) throw new Exception("Failed to insert insurance patient");

    $input['insurance_patient_id'] = $insurance_patient_id;
    $patient_id = $patient->insertPatient($input);
    if (!$patient_id) throw new Exception("Failed to insert patient");

    $input['patient_id'] = $patient_id;
    if (!$client->insertClient($input)) throw new Exception("Failed to insert client");

    $db->conn->commit();
    echo json_encode(["status" => "success", "message" => "Data inserted successfully"]);
  } catch (Exception $e) {
    $db->conn->rollback();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
  }
}
