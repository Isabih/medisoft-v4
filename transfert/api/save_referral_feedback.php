<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../models/ReferralFeedbackModel.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST required']);
    exit;
}

$db = (new Database())->connect();
$model = new ReferralFeedbackModel($db);

$result = $model->save([
    'referral_id'             => $_POST['referral_id'] ?? '',
    'final_diagnosis'         => $_POST['final_diagnosis'] ?? '',
    'treatment_given'         => $_POST['treatment_given'] ?? '',
    'outcome'                 => $_POST['outcome'] ?? '',
    'recommendation'          => $_POST['recommendation'] ?? '',
    'admission_date'          => $_POST['admission_date'] ?? '',
    'discharge_date'          => $_POST['discharge_date'] ?? '',
    'recorded_at_facility_id' => $_POST['recorded_at_facility_id'] ?? '',
    'recorded_by'             => $_SESSION['user_id'] ?? ($_POST['recorded_by'] ?? ''),
]);

if (!$result['success']) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => $result['message'] ?? 'Save failed']);
    exit;
}

echo json_encode([
    'status'      => 'success',
    'message'     => 'Referral feedback saved.',
    'feedback_id' => $result['feedback_id'] ?? null,
]);
