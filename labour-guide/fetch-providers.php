<?php
// fetch-providers.php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

$patient_id = intval($_GET['patient_id'] ?? 0);
$user_id = $_SESSION['user_id'] ?? 0;

if (!$user_id || !$patient_id) {
    echo json_encode([]);
    exit;
}

$db = (new Database())->connect();

$stmt = $db->prepare("SELECT * FROM delivery_provider WHERE patient_id = :pid ORDER BY id ASC");
$stmt->execute([':pid' => $patient_id]);
$providers = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($providers);
