<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/StaffingController.php';

$month = $_GET['month'] ?? null;
$ctrl = new StaffingController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
