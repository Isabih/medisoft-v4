<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/ReferralModel.php';

session_start();
if (empty($_SESSION['name'])) {
  http_response_code(401);
  echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
  exit;
}

$from = trim((string) ($_POST['from'] ?? $_GET['from'] ?? date('Y-m-01')));
$to = trim((string) ($_POST['to'] ?? $_GET['to'] ?? date('Y-m-d')));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
  http_response_code(422);
  echo json_encode(['status' => 'error', 'message' => 'Invalid date range']);
  exit;
}

try {
  $model = new ReferralModel();
  $result = $model->collectAllMissingTransferIdentities($from, $to);

  echo json_encode([
    'status' => 'success',
    'data' => $result,
  ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode([
    'status' => 'error',
    'message' => $e->getMessage(),
  ], JSON_UNESCAPED_UNICODE);
}
