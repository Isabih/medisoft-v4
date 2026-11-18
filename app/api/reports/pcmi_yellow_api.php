<?php
// app/api/reports/pcmi_yellow_report_api.php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/reports/PcmiYellowModel.php';
require_once __DIR__ . '/../../controllers/reports/PcmiYellowController.php';

$db = (new Database())->connect();

$model = new PcmiYellowReportModel($db);
$controller = new PcmiYellowReportController($model);

$input = array_merge($_GET, $_POST);

echo json_encode($controller->report($input));