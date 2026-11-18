<?php
// app/api/cashier/releve_caisse.php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__."/../../../link2.php";
require_once __DIR__."/../../models/cashier/ReleveCaisseModel.php";
require_once __DIR__."/../../controllers/cashier/ReleveCaisseController.php";

try {
    $db = (new Database())->connect();
    $model = new ReleveCaisseModel($db);
    $controller = new ReleveCaisseController($model);

    $input = json_decode(file_get_contents("php://input"), true);

    $startDate = $input["startDate"] ?? ($_GET["startDate"] ?? null);
    $endDate   = $input["endDate"] ?? ($_GET["endDate"] ?? null);

    if (!$startDate || !$endDate) {
        echo json_encode(["error" => "startDate and endDate are required"]);
        exit;
    }

    $result = $controller->filterTotals($startDate, $endDate);

    echo json_encode([
        "status" => "success",
        "startDate" => $startDate,
        "endDate" => $endDate,
        "global_total" => $result["global_total"],
        "data" => $result["rows"]
    ]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}

