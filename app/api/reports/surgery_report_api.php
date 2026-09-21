<?php
// app/api/reports/surgery_report_api.php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/reports/SurgeryReportModel.php';
require_once __DIR__ . '/../../controllers/reports/SurgeryReportController.php';

$db = (new Database())->connect();

$model = new SurgeryReportModel($db);
$controller = new SurgeryReportController($model);

$input = array_merge($_GET, $_POST);

echo json_encode($controller->report($input));