<?php
// app/api/cashier/analysis/souchefacture_report_api.php

declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';
require_once __DIR__ . '/../../../models/cashier/SoucheReleveModel.php';
require_once __DIR__ . '/../../../controllers/cashier/SoucheReleveController.php';

try {

    $db = (new Database())->connect();

    $model = new SoucheReleveModel($db);

    $controller = new SoucheReleveController($model);

    $result = $controller->releveByDate($_GET);

    echo json_encode(
        $result,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage(),
        'data' => null
    ]);
}