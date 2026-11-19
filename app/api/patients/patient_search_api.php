<?php
// app/api/patients/patient_search_api.php

error_reporting(E_ALL);
ini_set('display_errors', '1');

header('Content-Type: application/json');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/patients/PatientSearchController.php';

$db = (new Database())->connect();
$controller = new PatientSearchController($db);
$controller->search();
