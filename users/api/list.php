<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/UserRhieModel.php';

session_start();
if (empty($_SESSION['name'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$post = $_SESSION['post'] ?? '';
if (!in_array($post, ['accountant', 'titulaire', 'admin', 'manager'], true)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access denied']);
    exit;
}

$search = trim((string) ($_GET['q'] ?? ''));
$status = ($_GET['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';   // 19 Nov 2026: Existing Users / Deactivated Users

try {
    $model = new UserRhieModel();
    echo json_encode([
        'status' => 'success',
        'items'  => $model->listUsers($search !== '' ? $search : null, $status),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
