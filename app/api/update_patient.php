<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

require_once  __DIR__ . '/../../link2.php';

$db = new Database();
$conn = $db->connect();
$conn->beginTransaction();

try {
  $stmt = $conn->prepare("UPDATE patients SET beneficiary=?, famille=?, chef=?, insurance_code=?, age=?, serie=?, adherent=?, sex=?, nida=?, tel=?, insurance_id=? WHERE patient_id=?");
  $stmt->execute([
    $_POST['beneficiary'],
    $_POST['famille'],
    $_POST['chef'],
    $_POST['insurance_code'],
    $_POST['age'],
    $_POST['serie'],
    $_POST['adherent'],
    $_POST['sex'],
    $_POST['nida'],
    $_POST['tel'],
    $_POST['insu_id'],
    $_POST['patient_id']
  ]);

  $conn->commit();

  // if ($stmt->rowCount() > 0) {
  //   echo json_encode(["status" => "success", "message" => "Patient updated successfully."]);
  // } else {
  //   echo json_encode(["status" => "warning", "message" => "No changes made."]);
  // }
} catch (Exception $e) {
  $conn->rollBack();
  echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
