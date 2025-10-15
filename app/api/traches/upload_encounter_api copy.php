<?php
include '../../link2.php';
include '../models/UploadEncounterModel.php';
include '../controllers/UploadEncounterController.php';

header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);

// Basic validation
if (!isset($input['client_id'])) {
	echo json_encode(["success" => false, "message" => "Client ID is required"]);
	exit;
}

$model = new UploadEncounterModel($dbh);
$controller = new UploadEncounterController($model);

try {
	$encounters = $model->getEncountersForClient($input['client_id']);
	$response = [];

	// Upload main encounter
	if (!empty($encounters['encountermedicine'])) {
		$main = $encounters['encountermedicine'][0]; // get the first main encounter
		$responseMain = $controller->uploadMainEncounter($main);

		if ($responseMain['success']) {
			$model->updateRhieStatus($main['client_id'], $main['date'], 'encountermedicine', $main['encount_id']);
			$response['main'] = [
				"message" => "Main encounter uploaded successfully",
				"encount_id" => $main['encount_id'],
				"api_response" => $responseMain['response'] ?: 'No response body'
			];
		} else {
			$response['main'] = [
				"message" => "Main encounter failed to upload",
				"api_response" => $responseMain['response'] ?: 'No response body'
			];
		}
	} else {
		$response['main'] = "No main encounter found for this client";
	}

	// Upload medication encounters
	$response['medications'] = [];

	if (!empty($encounters['medication'])) {
		foreach ($encounters['medication'] as $med) {
			$mainEncounterID = $main['encount_id'] ?? null;
			$responseMed = $controller->uploadMedicationEncounter($med, $mainEncounterID);

			if ($responseMed['success']) {
				$model->updateRhieStatus($med['client_id'], $med['date'], 'medication');
				$response['medications'][] = [
					"message" => "Uploaded: {$med['item_description']}",
					"api_response" => $responseMed['response'] ?: 'No response body'
				];
			} else {
				$response['medications'][] = [
					"message" => "Failed: {$med['item_description']}",
					"api_response" => $responseMed['response'] ?: 'No response body'
				];
			}
		}
	} else {
		$response['medications'][] = "No medications to upload.";
	}

	echo json_encode(["success" => true, "data" => $response]);
} catch (Exception $e) {
	http_response_code(500);
	echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
