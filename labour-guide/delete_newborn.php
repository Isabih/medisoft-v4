<?php
require __DIR__ . '/../api_auth_guard.php';
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);
require __DIR__ . '/../link2.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid request');

    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;
    if (!$id) throw new Exception('Missing record id');

    $db = (new Database())->connect();
    $stmt = $db->prepare("DELETE FROM newborn_details WHERE id = :id");
    $stmt->execute([':id' => $id]);

    echo json_encode(['status' => 'success', 'message' => 'Record deleted']);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
