<?php
//app/api/reports/clientpcmi_report_api.php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/reports/ClientpcmiReportModel.php';
require_once __DIR__ . '/../../controllers/reports/ClientpcmiReportController.php';

try {
    $db = (new Database())->connect();

    $model = new ClientpcmiReportModel($db);
    $controller = new ClientpcmiReportController($model);

    $response = $controller->index(
        $_GET['color'] ?? null,
        $_GET['date_from'] ?? null,
        $_GET['date_to'] ?? null
    );

    http_response_code($response['success'] ? 200 : 422);
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error while generating report.',
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}