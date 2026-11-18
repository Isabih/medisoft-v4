<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../controllers/hmis/FullReportController.php';

$month = $_GET['month'] ?? null;

// Clean accidental quotes/spaces
$month = trim($month, " \t\n\r\0\x0B\"'");

$ctrl = new FullReportController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
