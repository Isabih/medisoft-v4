<?php

require_once '../config/Database.php';
require_once '../controllers/EncounterController.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
$controller = new EncounterController();
$controller->generateEncounters(); // for medicine
$controller->generateLabEncounters(); // for lab

