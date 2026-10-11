<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/TransferDashboardModel.php';

session_start();
if (empty($_SESSION['name'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$year = (int) ($_GET['year'] ?? date('Y'));
$month = (int) ($_GET['month'] ?? date('n'));

if ($year < 2000 || $month < 1 || $month > 12) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Invalid year or month']);
    exit;
}

try {
    $model = new TransferDashboardModel();
    echo json_encode([
        'status'  => 'success',
        'metrics' => $model->getMonthlyMetrics($year, $month),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
