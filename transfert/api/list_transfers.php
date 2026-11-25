<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/TransferDashboardModel.php';

session_start();
if (empty($_SESSION['name'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}
// 25 Nov 2026: release the session before the queries - while this request held it, every other page of the same
// user (and logout) had to wait for it; the list only reads the session above.
session_write_close();

$from = trim((string) ($_GET['from'] ?? date('Y-m-d')));
$to = trim((string) ($_GET['to'] ?? date('Y-m-d')));
$type = isset($_GET['type']) && $_GET['type'] !== '' ? (int) $_GET['type'] : null;
$status = isset($_GET['status']) && $_GET['status'] !== '' ? (int) $_GET['status'] : null;
$rhieStatus = isset($_GET['rhie_status']) && $_GET['rhie_status'] !== '' ? (int) $_GET['rhie_status'] : null;
$upid = trim((string) ($_GET['upid'] ?? ''));
$limit = (int) ($_GET['limit'] ?? 25);
$offset = (int) ($_GET['offset'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Invalid date range']);
    exit;
}

$limit = max(1, min(100, $limit));
if ($offset <= 0 && $page > 1) {
    $offset = ($page - 1) * $limit;
}
$offset = max(0, $offset);

try {
    $model = new TransferDashboardModel();
    $upidArg = $upid !== '' ? $upid : null;
    $summary = $model->getSummary($from, $to, $type, $status, $rhieStatus, $upidArg);
    $total = (int) ($summary['total'] ?? 0);
    $pages = max(1, (int) ceil($total / $limit));
    $page = (int) floor($offset / $limit) + 1;

    echo json_encode([
        'status'  => 'success',
        'from'    => $from,
        'to'      => $to,
        'summary' => $summary,
        'items'   => $model->listTransfers($from, $to, $type, $status, $rhieStatus, $upidArg, $limit, $offset),
        'total'   => $total,
        'limit'   => $limit,
        'offset'  => $offset,
        'page'    => $page,
        'pages'   => $pages,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
