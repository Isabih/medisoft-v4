<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

try {
    require_once __DIR__ . '/../config/Database.php';
    require_once __DIR__ . '/../controllers/RadiantController.php';

    $controller = new RadiantController();
    

    $period = $_GET['period'] ?? 'All Periods';

    echo json_encode(array(
        "title" => "RADIANT Orders Report",
        "period" => $period,
        "status" => "processing"
    ));


    $controller->fetchRadiantOrders();

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(array("message" => "Internal server error: " . $e->getMessage()));
}