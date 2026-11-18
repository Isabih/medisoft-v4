<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';

// Model + Controller
require_once __DIR__ . '/../../models/anc/anc_reportModel.php';
require_once __DIR__ . '/../../controllers/anc/anc_reportController.php';

try {

    // ✅ USE SAME PATTERN AS WORKING API
    $db = (new Database())->connect();

    if (!$db instanceof PDO) {
        throw new RuntimeException('Database connection failed');
    }

    // ✅ inject properly
    $model = new ReportModel($db);
    $controller = new ReportController($model);

    // ✅ unified handler
    $response = $controller->handle($_GET);

    http_response_code(($response['ok'] ?? false) ? 200 : 400);

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'message' => 'Server error: ' . $e->getMessage(),
        'data' => null,
    ]);
}
