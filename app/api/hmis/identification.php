<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/IdentificationController.php';

$month = $_GET['month'] ?? null;
$ctrl = new IdentificationController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
