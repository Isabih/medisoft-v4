<?php
// app/api/reports/pcmi_red_report_api.php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/reports/PcmiRedReportModel.php';
require_once __DIR__ . '/../../controllers/reports/PcmiRedReportController.php';

$db = (new Database())->connect();

$model = new PcmiRedReportModel($db);
$controller = new PcmiRedReportController($model);

$input = array_merge($_GET, $_POST);

echo json_encode($controller->report($input));