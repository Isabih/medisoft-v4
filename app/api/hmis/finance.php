<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/FinanceController.php';

$month = $_GET['month'] ?? null;
$ctrl = new FinanceController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
