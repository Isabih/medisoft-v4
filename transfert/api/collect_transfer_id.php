<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/ReferralModel.php';

session_start();
if (empty($_SESSION['name'])) {
  http_response_code(401);
  echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
  exit;
}

$referralId = (int) ($_POST['referral_id'] ?? $_GET['referral_id'] ?? 0);
if ($referralId <= 0) {
  http_response_code(422);
  echo json_encode(['status' => 'error', 'message' => 'referral_id required']);
  exit;
}

try {
  $model = new ReferralModel();
  $result = $model->collectTransferIdentityAndResetFullETransfer($referralId);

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

