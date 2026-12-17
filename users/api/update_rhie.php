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
if (!in_array($post, ['accountant', 'titulaire', 'admin', 'manager'], true)) {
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
    /* 17 Dec 2026: only the fields that were sent are changed. The pencil beside a name in the list sends the
       full name alone; before, a missing field was saved as empty, which would have wiped the RHIE details. */
    $data = [];
    foreach (['fullname', 'contact', 'email', 'gender', 'license_number', 'qualification_code', 'specialty_code'] as $k) {
        if (array_key_exists($k, $_POST)) $data[$k] = $_POST[$k];
    }
    if (array_key_exists('fullname', $data) && trim(preg_replace('/\s+/u', ' ', (string) $data['fullname'])) === '') {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => 'The full name cannot be empty']);
        exit;
    }
    $ok = $model->updateRhieProfile($userId, $data);

    if (!$ok) {
        echo json_encode(['status' => 'error', 'message' => 'Nothing to update or update failed']);
        exit;
    }

    /* 17 Dec 2026: a user who renamed their own account sees the new name at once (top bar, signatures) */
    $newName = trim(preg_replace('/\s+/u', ' ', (string) ($data['fullname'] ?? '')));
    if ($newName !== '' && (int) ($_SESSION['user_id'] ?? 0) === $userId) {
        $_SESSION['name'] = $newName;
    }
    echo json_encode(['status' => 'success', 'message' => 'Profile updated']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
