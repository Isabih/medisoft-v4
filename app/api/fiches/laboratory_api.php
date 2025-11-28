<?php
//app/api/fiches/laboratory_api.php

header("Content-Type: application/json");

require_once __DIR__ . '/../../../controllers/report/LaboratoryController.php';

$client_id = $_GET["client_id"] ?? null;
$date      = $_GET["date"] ?? null;

$controller = new LaboratoryController();
echo json_encode($controller->loadLab($client_id, $date));
