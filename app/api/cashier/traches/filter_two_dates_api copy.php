<?php
// app/api/cashier/filter_two_dates_api.php
header("Content-Type: application/json");

error_reporting(E_ALL);
ini_set('display_errors', '1');


require_once __DIR__ . '/../../../link2.php';

require_once __DIR__ . '/../../controllers/cashier/FilterTwoDatesController.php';

try {
    $db = (new Database())->connect();

    $start = $_GET['start'] ?? null;
    $end   = $_GET['end'] ?? null;

    $controller = new FilterTwoDatesController($db);
    $response = $controller->handle($start, $end);

    echo json_encode($response, JSON_PRETTY_PRINT);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
