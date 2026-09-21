<?php
// app/api/reports/dental_report_api.php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/reports/DentalReportModel.php';
require_once __DIR__ . '/../../controllers/reports/DentalReportController.php';

$db = (new Database())->connect();

$model = new DentalReportModel($db);
$controller = new DentalReportController($model);

$input = array_merge($_GET, $_POST);

echo json_encode($controller->report($input));