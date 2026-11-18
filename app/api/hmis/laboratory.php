<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/LaboratoryController.php';

$month = $_GET['month'] ?? null;
$ctrl = new LaboratoryController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
