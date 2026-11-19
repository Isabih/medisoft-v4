<?php

session_start();
header('Content-Type: application/json');

if (empty($_SESSION['valid_user'])) {
  http_response_code(401);
  echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in first.']);
  exit;
}

require_once __DIR__ . '/../link2.php';
require_once __DIR__ . '/../config/hie.php';
require_once __DIR__ . '/CollectUpidService.php';

$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
  http_response_code(500);
  echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
  exit;
}

$service = new CollectUpidService($pdo, [
  'url' => $hie_url ?? '',
  'username' => $hie_username ?? '',
  'password' => $hie_password ?? '',
]);

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

try {
  if ($action === 'list') {
    $limit = max(1, min(1000, (int) ($_GET['limit'] ?? 500)));
    $offset = max(0, (int) ($_GET['offset'] ?? 0));

    echo json_encode([
      'success' => true,
      'total' => $service->countInvalidUpids(),
      'limit' => $limit,
      'offset' => $offset,
      'rows' => $service->findInvalidUpids($limit, $offset),
      'fosaid' => $pdo->query('SELECT fosaid FROM address WHERE address_id = 1')->fetchColumn(),
    ]);
    exit;
  }

  if ($action === 'collect') {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) {
      $body = $_POST;
    }

    $upidId = (int) ($body['upid_id'] ?? 0);
    if ($upidId <= 0) {
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => 'upid_id is required.']);
      exit;
    }

    echo json_encode($service->collectUpid($upidId));
    exit;
  }

  if ($action === 'collect_pending') {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) {
      $body = $_GET;
    }

    $limit = (int) ($body['limit'] ?? $_GET['limit'] ?? 25);
    echo json_encode($service->collectPending($limit));
    exit;
  }

  if ($action === 'status') {
    echo json_encode([
      'success' => true,
      'pending' => $service->countInvalidUpids(),
      'server_time' => date('Y-m-d H:i:s'),
      'fosaid' => $pdo->query('SELECT fosaid FROM address WHERE address_id = 1')->fetchColumn(),
    ]);
    exit;
  }

  http_response_code(400);
  echo json_encode(['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
