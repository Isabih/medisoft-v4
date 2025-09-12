<?php
header("Content-Type: application/json");
include_once "../../../link2.php";

$db = new Database();
$conn = $db->connect();

$patient_id = $_GET['patient_id'] ?? null;
$date       = date("Y-m-d");

if (!$patient_id) {
    echo json_encode(["status" => "error", "message" => "Missing patient_id"]);
    exit;
}

$stmt = $conn->prepare("SELECT vital_id, value FROM vital_sign WHERE patient_id=? AND date=?");
$stmt->execute([$patient_id, $date]);
$data = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

echo json_encode(["status" => "success", "data" => $data]);
