<?php
header("Content-Type: application/json");
include_once "../../../link2.php";

$db   = new Database();
$conn = $db->connect();

$patient_id = $_POST['patient_id'] ?? null;
$vital_id   = $_POST['vital_id'] ?? null;
$value      = $_POST['value'] ?? null;
$service    = $_POST['service'] ?? 1;
$user_id    = 1; // get from session
$date       = date("Y-m-d");

if (!$patient_id || !$vital_id || $value === null) {
  echo json_encode(["status" => "error", "message" => "Missing fields"]);
  exit;
}

try {
  if ($vital_id == 1) { // BMI
    // check if BMI already exists today for this patient + service
    $stmt = $conn->prepare("SELECT COUNT(*) FROM vital_sign 
            WHERE patient_id=? AND vital_id=? AND date=? AND service=?");
    $stmt->execute([$patient_id, $vital_id, $date, $service]);
    $exists = $stmt->fetchColumn();

    if ($exists > 0) {
      // update instead of insert
      $update = $conn->prepare("UPDATE vital_sign 
                SET value=?, user_id=? 
                WHERE patient_id=? AND vital_id=? AND date=? AND service=?");
      $update->execute([$value, $user_id, $patient_id, $vital_id, $date, $service]);
      echo json_encode(["status" => "success", "message" => "BMI updated"]);
      exit;
    }
  }

  // insert new record for all other vitals (or first BMI)
  $sql = "INSERT INTO vital_sign (patient_id, vital_id, value, date, service, user_id) 
            VALUES (?, ?, ?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->execute([$patient_id, $vital_id, $value, $date, $service, $user_id]);

  echo json_encode(["status" => "success", "message" => "Saved successfully"]);
} catch (PDOException $e) {
  echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
