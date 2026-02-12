<?php
header("Content-Type: application/json");
include_once "../../../link2.php";
session_start();

$db   = new Database();
$conn = $db->connect();

$input = json_decode(file_get_contents("php://input"), true);

$patient_id = $input['patient_id'] ?? null;
$service    = $input['service'] ?? null;
$date       = $input['date'] ?? date('Y-m-d');

if (!$patient_id || !$service || !$date) {
    echo json_encode([
        "status" => "error",
        "exists" => false,
        "message" => "Missing parameters"
    ]);
    exit;
}

try {

    $stmt = $conn->prepare("
        SELECT COUNT(*) as total
        FROM vital_sign
        WHERE patient_id = ?
        AND service = ?
        AND DATE(created_at) = ?
    ");

    $stmt->execute([$patient_id, $service, $date]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "exists" => $row['total'] > 0
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "exists" => false,
        "message" => $e->getMessage()
    ]);
}