<?php

session_start();

ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['valid_user'])) {
  http_response_code(401);
  echo json_encode(['success' => false, 'message' => 'Unauthorized']);
  exit;
}

ob_start();

require_once __DIR__ . '/HieStatsService.php';

try {
  $service = new HieStatsService();
  $data = $service->getDashboard();
  $leaked = trim(ob_get_clean());

  if ($leaked !== '') {
    $data['warnings'] = trim(($data['warnings'] ?? '') . "\n" . $leaked);
  }

  echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  ob_end_clean();
  http_response_code(500);
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
