<?php
//app/api/fiches/hospitalisation_api.php

header("Content-Type: application/json");

require_once __DIR__ . '/../../../controllers/report/HospitalisationController.php';

$client_id = $_GET["client_id"] ?? null;
$date      = $_GET["date"] ?? null;

$controller = new HospitalisationController();
echo json_encode($controller->loadHospitalisation($client_id, $date));
