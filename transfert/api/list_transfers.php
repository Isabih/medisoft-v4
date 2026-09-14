<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/TransferDashboardModel.php';

session_start();
if (empty($_SESSION['name'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$from = trim((string) ($_GET['from'] ?? date('Y-m-d')));
$to = trim((string) ($_GET['to'] ?? date('Y-m-d')));
$type = isset($_GET['type']) && $_GET['type'] !== '' ? (int) $_GET['type'] : null;
$status = isset($_GET['status']) && $_GET['status'] !== '' ? (int) $_GET['status'] : null;
$rhieStatus = isset($_GET['rhie_status']) && $_GET['rhie_status'] !== '' ? (int) $_GET['rhie_status'] : null;
$upid = trim((string) ($_GET['upid'] ?? ''));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Invalid date range']);
    exit;
}

try {
    $model = new TransferDashboardModel();
    echo json_encode([
        'status'  => 'success',
        'from'    => $from,
        'to'      => $to,
        'summary' => $model->getSummary($from, $to, $type, $status, $rhieStatus, $upid !== '' ? $upid : null),
        'items'   => $model->listTransfers($from, $to, $type, $status, $rhieStatus, $upid !== '' ? $upid : null),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
