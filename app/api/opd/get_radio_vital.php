<?php
header("Content-Type: application/json");
include_once "../../../link2.php";

$db = new Database();
$conn = $db->connect();

$patient_id = $_GET['patient_id'] ?? null;
$vital_id   = $_GET['vital_id'] ?? null;
$service    = $_GET['service'] ?? null;
$date_sql   = $_GET['date_sql'] ?? null;

if (!$patient_id || !$vital_id) {
    echo json_encode(["status" => "error", "message" => "Missing parameters"]);
    exit;
}

$stmt = $conn->prepare("SELECT value FROM vital_sign WHERE patient_id=? AND vital_id=? AND date=? AND service=?");
$stmt->execute([$patient_id, $vital_id, $date_sql, $service]);
$value = $stmt->fetchColumn();

echo json_encode([
    "status" => "success",
    "value" => $value ?? null,
    "date_sql" => $date_sql,
    "service" => $service
]);
