<?php
include '../link.php';
include '../hie/hie_credential.php';
include '../models/UploadEncounterModel.php';
include '../controllers/UploadEncounterController.php';

if ($argc < 2) {
    die("Client ID is required!\n");
}

$clientID = $argv[1];
echo "📦 Starting HIE upload for Client ID: $clientID\n";

// Instantiate model and controller
$model = new UploadEncounterModel($dbh);
$controller = new UploadEncounterController($model);

try {
    // 1. Get all encounters for this client
    $encounters = $model->getEncountersForClient($clientID); // Grouped by 'encountermed' and 'medication'

    if (empty($encounters['encountermed'])) {
        die("❌ No main encounter found for Client ID: $clientID\n");
    }

    $main = $encounters['encountermed'][0]; // Should be only one per day
    $medications = $encounters['medication'] ?? [];

    // 2. Upload Main Encounter
    echo "➡️ Uploading main encounter: {$main['encount_id']}\n";
    $responseMain = $controller->uploadMainEncounter($main);

    if (!$responseMain['success']) {
        die("❌ Failed to upload main encounter. Reason: {$responseMain['response']}\n");
    }

    echo "✅ Main encounter uploaded.\n";

    // 3. Upload Medication Encounters
    foreach ($medications as $med) {
        echo "➡️ Uploading medication encounter: {$med['medication_encount_id']}...\n";
        $responseMed = $controller->uploadMedicationEncounter($med, $main['encount_id']);

        if ($responseMed['success']) {
            $model->updateRhieStatus($med['client_id'], $med['date'], 'medication');
            echo "✅ Medication uploaded: {$med['item_description']}\n";
        } else {
            echo "❌ Failed: {$responseMed['response']}\n";
        }
    }

    // 4. Finally update rhie_status for main encounter
    $model->updateRhieStatus($main['client_id'], $main['date'], 'encountermed', $main['encount_id']);
    echo "✅ Main encounter rhie_status updated.\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
