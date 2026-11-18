<?php
// app/api/cashier/analysis/cashier_tools_report_api.php

header("Content-Type: application/json");

require_once __DIR__ . '/../../../../link2.php';
require_once __DIR__ . '/../../../controllers/cashier/CashierToolsReportController.php';
require_once __DIR__ . '/../../../models/cashier/CashierToolsReportModel.php';

try {

    $db = (new Database())->connect();

    $controller = new CashierToolsReportController($db);

    $period = $_GET['period'] ?? date("Y-m");

    // validate period format
    if(!preg_match("/^\d{4}-\d{2}$/",$period)){
        echo json_encode([
            "status"=>"error",
            "message"=>"Invalid period format"
        ]);
        exit;
    }

    $data = $controller->showCalendar($period);

    echo json_encode([
        "status"=>"success",
        "data"=>$data
    ]);

} catch (Exception $e) {

    echo json_encode([
        "status"=>"error",
        "message"=>$e->getMessage()
    ]);

}