<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/FullReportController.php';

$month = $_GET['month'] ?? null;
$ctrl = new FullReportController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
