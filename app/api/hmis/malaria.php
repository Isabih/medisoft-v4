<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/MalariaController.php';

$month = $_GET['month'] ?? null;
$ctrl = new MalariaController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
