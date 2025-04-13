<?php

require_once '../config/Database.php';
require_once '../controllers/EncounterController.php';

$controller = new EncounterController();
$controller->generateEncounters(); // for medicine
$controller->generateLabEncounters(); // for lab

