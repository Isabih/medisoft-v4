<?php
include '../../link2.php';
include '../models/UploadEncounterModel.php';
include '../controllers/UploadEncounterController.php';

if ($argc < 2) {
  die("Client ID is required!\n");
}

$clientID = $argv[1];
echo "Starting batch upload for Client ID: $clientID\n";

$model = new UploadEncounterModel($dbh);
$controller = new UploadEncounterController($model);

try {
  $encounters = $model->getEncountersForClient($clientID);

  if (empty($encounters['encountermed'])) {
    die("No main encounter found for client.\n");
  }

  $main = $encounters['encountermed'][0];
  $medications = $encounters['medication'] ?? [];

  echo "Uploading main encounter...\n";
  $responseMain = $controller->uploadMainEncounter($main);
  if ($responseMain['success']) {
    echo "Main encounter uploaded.\n";
  } else {
    die("Failed to upload main encounter: {$responseMain['response']}\n");
  }

  foreach ($medications as $med) {
    echo "Uploading medication: {$med['item_description']}\n";
    $responseMed = $controller->uploadMedicationEncounter($med, $main['encount_id']);
    if ($responseMed['success']) {
      $model->updateRhieStatus($med['client_id'], $med['date'], 'medication');
      echo "Success.\n";
    } else {
      echo "Failed: {$responseMed['response']}\n";
    }
  }

  $model->updateRhieStatus($main['client_id'], $main['date'], 'encountermed', $main['encount_id']);
  echo "Main encounter rhie_status updated.\n";
} catch (Exception $e) {
  echo "Error: " . $e->getMessage() . "\n";
}
