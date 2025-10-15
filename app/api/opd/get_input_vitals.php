<?php
header("Content-Type: application/json");
include_once "../../../link2.php";

$db   = new Database();
$conn = $db->connect();

$patient_id = $_GET['patient_id'] ?? null;
$date       = $_GET['date'] ?? date("Y-m-d");
$service    = $_GET['service'] ?? 1;

if (!$patient_id) {
	echo json_encode(["status" => "error", "message" => "Missing patient_id"]);
	exit;
}

try {
	$stmt = $conn->prepare("SELECT vital_id, value FROM vital_sign WHERE patient_id=? AND date=? AND service=?");
	$stmt->execute([$patient_id, $date, $service]);
	$rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

	echo json_encode(["status" => "success", "data" => $rows]);
} catch (PDOException $e) {
	echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
