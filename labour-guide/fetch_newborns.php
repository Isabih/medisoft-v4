<?php
require __DIR__ . '/../api_auth_guard.php';
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);
require __DIR__ . '/../link2.php';

try {
    $db = (new Database())->connect();

    $patient_id = $_GET['patient_id'] ?? null;
    if (!$patient_id) throw new Exception('Missing patient_id');

    $stmt = $db->prepare("SELECT * FROM newborn_details WHERE patient_id = :patient_id ORDER BY id DESC");
    $stmt->execute([':patient_id' => $patient_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'data' => $rows]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
