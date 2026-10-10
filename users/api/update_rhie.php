<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/UserRhieModel.php';

session_start();
if (empty($_SESSION['name'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$post = $_SESSION['post'] ?? '';
if (!in_array($post, ['accountant', 'titulaire', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST required']);
    exit;
}

$userId = (int) ($_POST['user_id'] ?? 0);
if ($userId <= 0) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'user_id required']);
    exit;
}

try {
    $model = new UserRhieModel();
    $ok = $model->updateRhieProfile($userId, [
        'contact'            => $_POST['contact'] ?? '',
        'email'              => $_POST['email'] ?? '',
        'gender'             => $_POST['gender'] ?? '',
        'license_number'     => $_POST['license_number'] ?? '',
        'qualification_code' => $_POST['qualification_code'] ?? '',
        'specialty_code'     => $_POST['specialty_code'] ?? '',
    ]);

    if (!$ok) {
        echo json_encode(['status' => 'error', 'message' => 'Nothing to update or update failed']);
        exit;
    }

    echo json_encode(['status' => 'success', 'message' => 'Profile updated']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
