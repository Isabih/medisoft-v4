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
require_once __DIR__ . '/../../config/user_privileges.php';
if (!ms_can('users_manage')) {   // 9 Dec 2026: privilege "Manage user accounts" (role default: accountant, titulaire, admin, manager)
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST required']);
    exit;
}

$pw = (string) ($_POST['password'] ?? '');
$pw2 = (string) ($_POST['password_confirm'] ?? '');
if ($pw !== $pw2) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Passwords do not match']);
    exit;
}

try {
    $model = new UserRhieModel();
    $result = $model->createUser([
        'fullname'           => $_POST['fullname'] ?? '',
        'post'               => $_POST['post'] ?? '',
        'username'           => $_POST['username'] ?? '',
        'password'           => $pw,
        'contact'            => $_POST['contact'] ?? '',
        'email'              => $_POST['email'] ?? '',
        'gender'             => $_POST['gender'] ?? '',
        'license_number'     => $_POST['license_number'] ?? '',
        'qualification_code' => $_POST['qualification_code'] ?? '',
        'specialty_code'     => $_POST['specialty_code'] ?? '',
    ]);

    if (!$result['success']) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => $result['message'] ?? 'Create failed']);
        exit;
    }

    echo json_encode(['status' => 'success', 'message' => 'User created', 'user_id' => $result['user_id'] ?? null]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
