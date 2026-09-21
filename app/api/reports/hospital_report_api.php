<?php
// app/api/reports/hospital_report_api.php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/reports/HospitalReportModel.php';
require_once __DIR__ . '/../../controllers/reports/HospitalReportController.php';

$db = (new Database())->connect();

$model = new HospitalReportModel($db);
$controller = new HospitalReportController($model);

// Merge GET & POST 
$input = array_merge($_GET, $_POST);

// Output JSON response
echo json_encode($controller->index($input));