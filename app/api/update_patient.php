<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

require_once  __DIR__ . '/../../link2.php';

$db = new Database();
$conn = $db->connect();
$conn->beginTransaction();

try {
  // Update patient info
  $stmt = $conn->prepare("UPDATE patients SET beneficiary=?, chef=?, age=?, sex=?, nida=?, tel=?, insurance_id=? WHERE patient_id=?");
  $stmt->execute([
    $_POST['beneficiary'],
    $_POST['chef'],
    $_POST['age'],
    $_POST['sex'],
    $_POST['nida'],
    $_POST['tel'],
    $_POST['insurance_id'],     // new insurance ID (reference to insurance_patients)
    $_POST['patient_id']
  ]);

  // Update the actual insurance record in insurance_patients
  $stmt2 = $conn->prepare("
        UPDATE insurance_patients 
        SET insu_id=? 
        WHERE id = (SELECT insurance_id FROM patients WHERE patient_id=?)
    ");
  $stmt2->execute([
    $_POST['insurance_id'],
    $_POST['patient_id']
  ]);

  $conn->commit();
  echo json_encode(["status" => "success", "message" => "Patient and insurance updated successfully."]);
} catch (Exception $e) {
  $conn->rollBack();
  echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}