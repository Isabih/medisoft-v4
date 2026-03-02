<?php
// api/eden_api.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../models/EdenModel.php';

$db = (new Database())->connect();
// if(!$db) {
//     http_response_code(500);
//     echo json_encode(["message" => "Database connection failed."]);
//     exit;
// }

try {
    $report = new Report($db);
    $result = $report->EdenModel($_GET['period'] ?? null);

    echo json_encode(array_merge([
        "title" => "SUMMARY OF VOUCHERS FOR EDEN CARE",
        "period" => $_GET['period'] ?? 'All'
    ], $result), JSON_PRETTY_PRINT);

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => $e->getMessage()]);
}