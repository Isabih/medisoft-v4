<?php
// rhie/api/upload_visit_encounter_api.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../models/UploadEncounterModel.php';
require_once __DIR__ . '/../controllers/UploadVisitEncounterController.php';
require_once __DIR__ . '/../../link2.php';

$creds = [
    'url' => 'http://197.243.24.138:5001',
    'username' => 'medisoft',
    'password' => 'medisoft@hie2024'
];

$date = $_GET['date'] ?? null;
$clientId = $_GET['client_id'] ?? null;

if (!$date || !$clientId) {
    echo json_encode([
        "status" => "error",
        "message" => "date and client_id are required"
    ]);
    exit;
}

$db = (new Database())->connect();
$model = new UploadEncounterModel($db);
$controller = new UploadVisitEncounterController($model, $creds);

$result = $controller->upload($date, $clientId);

echo json_encode([
    "status" => "success",
    "uploaded" => $result,
    "Base URL" => BASE_URL,
    "date" => $date,
    "client_id" => $clientId
]);
