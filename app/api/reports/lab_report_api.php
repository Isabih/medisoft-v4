<?php
// app/api/reports/lab_report_api.php
header("Content-Type: application/json");

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/reports/LabReportController.php';
require_once __DIR__ . '/../../models/reports/LabReportModel.php';

try {

    $db = (new Database())->connect();

    $model = new LabReportModel($db);
    $controller = new LabReportController($model);

    // Accept parameters from GET or POST
    $params = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;

    $response = $controller->index(
        $params['exam_id'] ?? null,
        $params['date_from'] ?? null,
        $params['date_to'] ?? null
    );

    http_response_code(
        $response['success'] ? 200 : 422
    );

    echo json_encode(
        $response,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Server error while generating lab exam report.',
        'error' => $e->getMessage(),
    ],
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
    );

}