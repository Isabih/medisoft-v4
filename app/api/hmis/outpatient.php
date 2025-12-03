<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/OutpatientController.php';

$month = $_GET['month'] ?? null;
$ctrl = new OutpatientController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
