<?php
require_once __DIR__.'/../link2.php';
$db = new Database();
$conn = $db->connect();

$stmt = $conn->prepare("UPDATE patients SET beneficiary=?, age=?, sex=?, nida=?, tel=? WHERE patient_id=?");
$success = $stmt->execute([
  $_POST['beneficiary'],
  $_POST['age'],
  $_POST['sex'],
  $_POST['nida'],
  $_POST['tel'],
  $_POST['patient_id']
]);

echo $success ? "Patient updated successfully." : "Update failed.";
