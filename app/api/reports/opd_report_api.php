<?php
// app/api/reports/opd_report_api.php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/reports/OpdReportModel.php';
require_once __DIR__ . '/../../controllers/reports/OpdReportController.php';

$db = (new Database())->connect();

$model = new OpdReportModel($db);
$controller = new OpdReportController($model);

$input = array_merge($_GET, $_POST);

echo json_encode($controller->report($input));