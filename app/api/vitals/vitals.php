<?php
// app/api/vitals/vitals.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../models/vitals/VitalModel.php';
require_once '../../controllers/vitals/VitalController.php';

$controller = new VitalController();
$controller->handleRequest();