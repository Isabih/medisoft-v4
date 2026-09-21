<?php
// app/api/reports/emergency_report_api.php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/reports/EmergencyReportModel.php';
require_once __DIR__ . '/../../controllers/reports/EmergencyReportController.php';

$db = (new Database())->connect();

$model = new EmergencyReportModel($db);
$controller = new EmergencyReportController($model);

$input = array_merge($_GET, $_POST);

echo json_encode($controller->report($input));