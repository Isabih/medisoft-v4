<?php
// app/api/cashier/analysis/analysis_report_api.php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';

// Model + Controller
require_once __DIR__ . '/../../../models/cashier/AnalysisReportModel.php';
require_once __DIR__ . '/../../../controllers/cashier/AnalysisReportController.php';

try {
    // NOTE: in your codebase link2.php usually exposes $db or $pdo.
    // Adjust this line if your connection variable name is different.
    $db = (new Database())->connect();

    if (!$db instanceof PDO) {
        throw new RuntimeException('Database connection not found. Expected $db or $pdo from link2.php');
    }

    $model = new AnalysisReportModel($db);
    $controller = new AnalysisReportController($model);

    $response = $controller->handle($_GET);

    http_response_code(($response['ok'] ?? false) ? 200 : 400);
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Server error: ' . $e->getMessage(),
        'data' => null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// $db = (new Database())->connect();
// $model = new AnalysisReportModel($db);
// $controller = new AnalysisReportController($model);

// $input = array_merge($_GET, $_POST);

// echo json_encode($controller->index($input));
