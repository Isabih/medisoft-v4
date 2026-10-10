<?php
// app/api/reports/ncd_report_api.php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/reports/NcdReportModel.php';
require_once __DIR__ . '/../../controllers/reports/NcdReportController.php';

$db = (new Database())->connect();

$model = new NcdReportModel($db);
$controller = new NcdReportController($model);

$input = array_merge($_GET, $_POST);

echo json_encode($controller->index($input));