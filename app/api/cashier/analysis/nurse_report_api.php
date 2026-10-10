<?php
// app/api/cashier/analysis/nurse_report_api.php

declare(strict_types=1);

require_once __DIR__ . '/../../../../link2.php';
require_once __DIR__ . '/../../../controllers/cashier/NurseReportController.php';
require_once __DIR__ . '/../../../models/cashier/NurseReportModel.php';

// setup DB connection 

$db = (new Database())->connect();
$model = new NurseReportModel($db);
$controller = new NurseReportController($model);

// get input
$input = [
    'user' => $_GET['user'] ?? null,
    'p1' => $_GET['p1'] ?? date('Y-m-d'),
    'p2' => $_GET['p2'] ?? date('Y-m-d'),
];

// call controller
$result = $controller->report($input);

// return JSON response
header('Content-Type: application/json');
echo json_encode($result);

