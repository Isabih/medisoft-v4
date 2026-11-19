<?php

require_once __DIR__ . '/../../../link2.php';

require_once __DIR__ . '/../../controllers/anc/DeliveryReportController.php';

header('Content-Type: application/json');

try {

    $database = new Database();
    $db = $database->connect();

    $controller = new DeliveryReportController($db);

    echo json_encode(
        $controller->getReport(),
        JSON_PRETTY_PRINT
    );
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}