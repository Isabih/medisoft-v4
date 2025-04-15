<?php
require_once '../controllers/EncounterController.php';

$controller = new EncounterController();
$data = $controller->fetchEncounterDetails();

// Example of batch output
foreach ($data as $entry) {
  echo "Main Encounter ID: {$entry['main_encount_id']} - Item: {$entry['item']} - Qty: {$entry['quantity']}\n";
}
