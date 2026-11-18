<?php
// app/api/cashier/analysis/total_amount_report_api.php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';
require_once __DIR__ . '/../../../models/cashier/TotalAmountReportModel.php';
require_once __DIR__ . '/../../../controllers/cashier/TotalAmountReportController.php';

$db = (new Database())->connect();


$model = new TotalAmountReportModel($db);
$controller = new TotalAmountReportController($model);

$input = array_merge($_GET, $_POST);

echo json_encode($controller->totals($input));
