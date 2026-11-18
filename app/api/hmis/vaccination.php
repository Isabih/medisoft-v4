<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/VaccinationController.php';

$month = $_GET['month'] ?? null;
$ctrl = new VaccinationController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
