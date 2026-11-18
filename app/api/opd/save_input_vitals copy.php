<?php
header("Content-Type: application/json");
include_once "../../../link2.php";
session_start();

$db   = new Database();
$conn = $db->connect();

$patient_id = $_POST['patient_id'] ?? null;
$vital_id   = $_POST['vital_id'] ?? null;
$value      = $_POST['value'] ?? null;
$service    = $_POST['service'] ?? 1;
$user_id    = $_SESSION['user_id'] ?? 1;
$date       = $_POST['date'] ?? date("Y-m-d");

// -------- VALIDATION --------
function validateVital($vital_id, $value)
{
  $value = floatval($value);
  switch ((int)$vital_id) {
    case 2:
      return $value >= 30 && $value <= 300;
    case 3:
      return $value >= 1 && $value <= 500;
    case 1:
      return $value >= 5 && $value <= 80;
    case 27:
      return $value >= 5 && $value <= 60;
    case 28:
      return $value >= 0 && $value <= 10;
    case 29:
      return $value >= 25 && $value <= 45;
    case 20:
      return $value >= 50 && $value <= 100;
    case 11:
      return $value >= 50 && $value <= 250;
    case 12:
      return $value >= 30 && $value <= 150;
    default:
      return true;
  }
}

if (!$patient_id || !$vital_id || $value === null) {
  echo json_encode(["status" => "error", "message" => "Missing fields"]);
  exit;
}

if (!validateVital($vital_id, $value)) {
  echo json_encode(["status" => "error", "message" => "Invalid value"]);
  exit;
}

try {
  // check existing
  $stmt = $conn->prepare("SELECT COUNT(*) FROM vital_sign 
                          WHERE patient_id=? AND vital_id=? AND date=? AND service=?");
  $stmt->execute([$patient_id, $vital_id, $date, $service]);
  $exists = $stmt->fetchColumn();

  if ($exists > 0) {
    $update = $conn->prepare("UPDATE vital_sign 
                SET value=?, user_id=? 
                WHERE patient_id=? AND vital_id=? AND date=? AND service=?");
    $update->execute([$value, $user_id, $patient_id, $vital_id, $date, $service]);
    echo json_encode(["status" => "success", "message" => "Updated successfully"]);
  } else {
    $sql = "INSERT INTO vital_sign (patient_id, vital_id, value, date, service, user_id) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$patient_id, $vital_id, $value, $date, $service, $user_id]);
    echo json_encode(["status" => "success", "message" => "Inserted successfully"]);
  }
} catch (PDOException $e) {
  echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
