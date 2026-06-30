<?php

session_start();
header('Content-Type: application/json');

if (empty($_SESSION['valid_user'])) {
  http_response_code(401);
  echo json_encode(['success' => false, 'message' => 'Unauthorized']);
  exit;
}

require_once __DIR__ . '/HieStatsService.php';

try {
  $service = new HieStatsService();
  echo json_encode(['success' => true, 'data' => $service->getDashboard()], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
