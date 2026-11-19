<?php

ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

header('Content-Type: application/json');

require_once '../controllers/ReferralController.php';

$controller = new ReferralController();

$controller->saveReferral();

ob_end_flush();