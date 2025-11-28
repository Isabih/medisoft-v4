<?php
//app/api/fiches/consultation_api.php

header("Content-Type: application/json");

require_once __DIR__ . '/../../../controllers/report/ConsultationController.php';

$client_id = $_GET["client_id"] ?? null;
$date      = $_GET["date"] ?? null;

$controller = new ConsultationController();
echo json_encode($controller->loadConsultation($client_id, $date));
