<?php
// app/api/hmis/hmis_indicator_api.php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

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