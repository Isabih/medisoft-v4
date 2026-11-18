<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/SurgeryController.php';

$month = $_GET['month'] ?? null;
$ctrl = new SurgeryController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
