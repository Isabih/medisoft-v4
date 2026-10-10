<?php
header("Content-Type: application/json");
include_once "../../../link2.php";
session_start();

$db = new Database();
$conn = $db->connect();

$patient_id = $_POST['patient_id'] ?? null;
$vital_id   = $_POST['vital_id'] ?? null;
$value      = $_POST['value'] ?? null;
$date_sql   = $_POST['date_sql'] ?? null;
$service    = $_POST['service'] ?? null;
$user_id    = $_SESSION['user_id']; // normally from session


if (!$patient_id || !$vital_id || !$value) {
  echo json_encode(["status" => "error", "message" => "Missing parameters"]);
  exit;
}

// Check if record exists
$stmt = $conn->prepare("SELECT vital_sign_id FROM vital_sign WHERE patient_id=? AND vital_id=? AND service=? AND date=?");
$stmt->execute([$patient_id, $vital_id , $service, $date_sql]);
$exists = $stmt->fetchColumn();

if ($exists) {
  $sql = "UPDATE vital_sign 
            SET value=?, date=?, user_id=? ,service=? 
            WHERE vital_sign_id=? ";
  $stmt = $conn->prepare($sql);
  $stmt->execute([$value, $date_sql, $user_id, $service, $exists]);

  echo json_encode(["status" => "success", "message" => "Updated"]);
} else {
  $sql = "INSERT INTO vital_sign (patient_id, vital_id, value, date, service, user_id) 
            VALUES (?, ?, ?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->execute([$patient_id, $vital_id, $value, $date_sql, $service, $user_id]);

  echo json_encode(["status" => "success", "message" => "Inserted"]);
}
