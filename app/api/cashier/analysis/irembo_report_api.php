<?php

declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';

require_once __DIR__ . '/../../../models/cashier/IremboReportModel.php';
require_once __DIR__ . '/../../../controllers/cashier/IremboReportController.php';

try {

    $db = (new Databasee())->getConnection();

    $model = new IremboReportModel($db);
    $controller = new IremboReportController($model);

    $action = strtolower(trim((string)($_GET['action'] ?? 'list')));

    switch ($action) {

        case 'list':

            echo json_encode(
                $controller->listByDate($_GET),
                JSON_UNESCAPED_UNICODE
            );

            break;

        default:

            http_response_code(400);

            echo json_encode([
                'ok' => false,
                'message' => 'Unknown action'
            ]);

            break;
    }
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ]);
}