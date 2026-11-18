<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/PriorityDiseasesController.php';

$month = $_GET['month'] ?? null;
$ctrl = new PriorityDiseasesController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
