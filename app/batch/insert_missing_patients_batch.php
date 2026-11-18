<?php
require_once(__DIR__ . '/../controllers/InsertMissingPatientsController.php');

echo "Starting batch insert of missing clients...\n";

try {
  $controller = new InsertMissingPatientsController();
  $insertedCount = $controller->insertMissingClients();

  echo "✅ Success: $insertedCount clients inserted into patients table.\n";
} catch (Exception $e) {
  echo "❌ Error: " . $e->getMessage() . "\n";
}
