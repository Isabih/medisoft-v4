<?php
// app/api/invoice/prisoner_reoprt_api.php
declare(strict_types=1);

header("Content-Type: application/json; charset=utf-8");
error_reporting(E_ERROR | E_PARSE);

require_once __DIR__ . "/../../../link2.php";
require_once __DIR__ . "/../../models/invoice/PrisonnerReportModel.php";
require_once __DIR__ . "/../../controllers/invoice/PrisonerReportController.php";

try {
    $db = (new Database())->connect();

    $model = new PrisonnerReportModel($db);
    $controller = new PrisonerReportController($model);

    $res = $controller->summaryByPeriod($_GET);

    http_response_code((int)$res["status"]);
    echo json_encode($res["body"]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "message" => "Server error",
        "error" => $e->getMessage(),
    ]);
}