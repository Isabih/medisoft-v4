<?php
// app/api/cashier/analysis/cashier_report_api.php  
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';
require_once __DIR__ . '/../../../models/cashier/CashierReportModel.php';
require_once __DIR__ . '/../../../controllers/cashier/CashierReportController.php';

$db = (new Database())->connect();


$model = new CashierReportModel($db);
$controller = new CashierReportController($model);

$input = array_merge($_GET, $_POST);

echo json_encode($controller->dashboard($input));
