<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/FamilyPlanningController.php';

$month = $_GET['month'] ?? null;
$ctrl = new FamilyPlanningController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
