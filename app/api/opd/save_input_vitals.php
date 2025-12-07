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
      return $value >= 30 && $value <= 300;    // Height
    case 3:
      return $value >= 1 && $value <= 500;     // Weight
    case 1:
      return $value >= 5 && $value <= 80;      // BMI
    case 27:
      return $value >= 5 && $value <= 60;     // MUAC
    case 28:
      return $value >= 0 && $value <= 10;     // Pain
    case 29:
      return $value >= 25 && $value <= 45;    // Temp
    case 20:
      return $value >= 50 && $value <= 100;   // Oxygen
    case 11:
      return $value >= 50 && $value <= 250;   // Systolic
    case 12:
      return $value >= 30 && $value <= 150;   // Diastolic
    case 30:
      return $value >= 30 && $value <= 200;    // Heart Rate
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
  // Check if there is already an entry for this patient, vital, date, service
  $stmt = $conn->prepare("SELECT value FROM vital_sign WHERE patient_id=? AND vital_id=? AND date=? AND service=? ORDER BY vital_sign_id DESC LIMIT 1");
  $stmt->execute([$patient_id, $vital_id, $date, $service]);
  $existing = $stmt->fetchColumn();

  if ($existing !== false && floatval($existing) === floatval($value)) {
    // Same value already exists, no need to insert
    echo json_encode(["status" => "success", "message" => "Value already recorded"]);
    exit;
  }

  // Insert a new record
  $sql = "INSERT INTO vital_sign (patient_id, vital_id, value, date, service, user_id) 
            VALUES (?, ?, ?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->execute([$patient_id, $vital_id, $value, $date, $service, $user_id]);

  echo json_encode(["status" => "success", "message" => "Inserted successfully"]);
} catch (PDOException $e) {
  echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}