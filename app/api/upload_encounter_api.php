<?php
include '../../link2.php';
include '../models/UploadEncounterModel.php';
include '../controllers/UploadEncounterController.php';

header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['client_id'])) {
    echo json_encode(["success" => false, "message" => "Client ID is required"]);
    exit;
}

$model = new UploadEncounterModel($dbh);
$controller = new UploadEncounterController($model);

try {
    $encounters = $model->getEncountersForClient($input['client_id']);
    $response = [];

    if (!empty($encounters['encountermed'])) {
        $main = $encounters['encountermed'][0];
        $responseMain = $controller->uploadMainEncounter($main);
        if ($responseMain['success']) {
            $model->updateRhieStatus($main['client_id'], $main['date'], 'encountermed', $main['encount_id']);
            $response['main'] = "Uploaded successfully";
        }
    }

    foreach ($encounters['medication'] as $med) {
        $responseMed = $controller->uploadMedicationEncounter($med, $main['encount_id']);
        if ($responseMed['success']) {
            $model->updateRhieStatus($med['client_id'], $med['date'], 'medication');
            $response['medications'][] = "Uploaded: {$med['item_description']}";
        }
    }

    echo json_encode(["success" => true, "data" => $response]);

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}