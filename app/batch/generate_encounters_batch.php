<?php
require_once '../controllers/EncounterController.php';

$controller = new EncounterController();

// Generate medicine encounters
$controller->generateMedicineEncounters('2025-01-01');

// Generate lab encounters
$controller->generateLabEncounters('2025-01-01');

echo "Batch process completed!";
