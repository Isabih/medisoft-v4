<?php
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../models/UpidPatientsModel.php';
require_once __DIR__ . '/../controllers/UpidPatientsController.php';

$db = new Database();
$conn = $db->connect();

$model = new UpidPatientsModel($conn);
$controller = new UpidPatientsController($model);

header('Content-Type: application/json');
echo json_encode($controller->processUpids());
