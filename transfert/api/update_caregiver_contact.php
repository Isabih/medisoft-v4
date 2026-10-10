<?php

ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

require_once '../controllers/ReferralController.php';

$controller = new ReferralController();

$controller->updateCaregiverContact();

ob_end_flush();
