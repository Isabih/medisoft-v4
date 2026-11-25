<?php
// app/api/hmis/hmis_indicator_api.php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// 25 Nov 2026: logged-in users only (the report reads patient diagnoses).
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Your session has ended. Log in again.', 'data' => []]);
    exit;
}
session_write_close();

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/hmis/HmisIndicatorModel.php';
require_once __DIR__ . '/../../controllers/hmis/HmisIndicatorController.php';

try {
    $db = (new Database())->connect();

    if (!$db instanceof PDO) {
        throw new RuntimeException('Database connection failed.');
    }

    $model = new HmisIndicatorModel($db);
    $controller = new HmisIndicatorController($model);

    $input = array_merge($_GET, $_POST);
    $response = $controller->handle($input);

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'data' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}