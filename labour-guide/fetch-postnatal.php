<?php
require __DIR__ . '/../api_auth_guard.php';
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

$patient_id = intval($_GET['patient_id'] ?? 0);
if (!$patient_id) {
    echo json_encode([]);
    exit;
}

try {
    $db = (new Database())->connect();
    $stmt = $db->prepare("SELECT * FROM postnatal WHERE patient_id = ? ORDER BY done_on DESC");
    $stmt->execute([$patient_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
