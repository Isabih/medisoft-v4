<?php
/**
 * users/api/signature.php - a staff member's signature (2026-10-14)
 *   GET  ?user_id=N                     -> { status, user_id, image: data URL | null }
 *   POST user_id=N & image=<data URL>   -> save it
 *   POST user_id=N & action=remove      -> remove it
 * Same access as the rest of the user-control screen (admin, titulaire, accountant).
 */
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
session_write_close();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$userId = (int) ($method === 'POST' ? ($_POST['user_id'] ?? 0) : ($_GET['user_id'] ?? 0));
if ($userId <= 0) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'user_id required']);
    exit;
}

try {
    $model = new UserRhieModel();
    if ($method === 'GET') {
        echo json_encode(['status' => 'success', 'user_id' => $userId, 'image' => $model->getSignature($userId)]);
        exit;
    }
    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'GET or POST required']);
        exit;
    }
    $remove = ($_POST['action'] ?? '') === 'remove';
    $image = $remove ? null : trim((string) ($_POST['image'] ?? ''));
    if (!$remove && $image === '') {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => 'Draw the signature first']);
        exit;
    }
    if (!$model->saveSignature($userId, $image)) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => $remove ? 'Signature removed' : 'Signature saved']);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
