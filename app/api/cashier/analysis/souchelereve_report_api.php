<?php
// app/api/cashier/analysis/souchefacture_report_api.php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';

// Required files (adjust paths if your autoload differs)
require_once __DIR__ . '/../../../models/cashier/SoucheReleveModel.php';
require_once __DIR__ . '/../../../controllers/cashier/SoucheReleveController.php';

try {
    // $pdo should come from link2.php
    $db = (new Database())->connect();

    $model = new SoucheReleveModel($db);
    $controller = new SoucheReleveController($model);

       $result = $controller->releveByDate($_GET,$_POST);

    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Server error: ' . $e->getMessage(),
        'data' => null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}