<?php
require_once(__DIR__ . '/../../link2.php');

header("Content-Type: application/json");

$client_id = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? null;

if (!$client_id) {
    echo json_encode([]);
    exit;
}

$db = new Database();
$conn = $db->connect();

// $date = date('Y-m-d');

$sql = "SELECT vs.vitael, n.value, n.comment,n.mois
        FROM ncds n
        JOIN vitael_sign vs ON n.vitael_id = vs.id
        WHERE n.client_id = ? AND n.date = ? AND n.vitael_id NOT IN ('', '18')";

$stmt = $conn->prepare($sql);
$stmt->execute([$client_id, $date]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
