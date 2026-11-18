<?php
require_once(__DIR__ . '/../../link2.php');

header("Content-Type: application/json");

$client_id = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? null;

if (!$client_id || !$date) {
    echo json_encode([]);
    exit;
}

$db = new Database();
$conn = $db->connect();

$sql = "SELECT v.vital_name, vs.value, vs.date
        FROM vital_sign vs
        JOIN vital v ON vs.vital_id = v.vital_id
        WHERE vs.patient_id = ? AND vs.date = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$client_id, $date]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
