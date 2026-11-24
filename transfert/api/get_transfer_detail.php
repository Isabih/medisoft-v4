<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/TransferDashboardModel.php';

session_start();
if (empty($_SESSION['name'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}
// 24 Nov 2026: this endpoint only reads the session; release its lock now so the popup does not wait for the
// dashboard's other requests (list, metrics, collect) that hold the same session.
session_write_close();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'id required']);
    exit;
}

try {
    $model = new TransferDashboardModel();
    $detail = $model->getTransferDetail($id);
    if ($detail === null) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Transfer not found']);
        exit;
    }
    echo json_encode(['status' => 'success', 'data' => $detail], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
