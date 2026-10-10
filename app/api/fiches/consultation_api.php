<?php
//app/api/fiches/consultation_api.php

error_reporting(E_ALL);
ini_set('display_errors', 1);
header("Content-Type: application/json");


require_once __DIR__ . '/../../controllers/fiches/ConsultationController.php';

$client_id = $_GET["client_id"] ?? null;
$date      = $_GET["date"] ?? null;

$controller = new ConsultationController();
echo json_encode($controller->loadConsultation($client_id, $date));
