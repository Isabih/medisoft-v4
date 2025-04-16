<?php
header('Content-Type: application/json');

require_once '../config/Database.php';
require_once '../controllers/EncounterUploader.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST requests allowed']);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$client_id = $input['client_id'] ?? null;
$date = $input['date'] ?? null;

if (!$client_id || !$date) {
    echo json_encode(['success' => false, 'message' => 'Missing client_id or date']);
    exit;
}

// Fetch data from internal API with date and client_id as GET parameters
$apiUrl = "http://localhost/medisoft/app/api/get_encounter_api.php?date=$date&client_id=$client_id";
$response = file_get_contents($apiUrl);
$json = json_decode($response, true);

if (!isset($json['status']) || $json['status'] !== 'success') {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch data from encounter API']);
    exit;
}

$data = $json['data'] ?? [];

if (empty($data)) {
    echo json_encode(['success' => false, 'message' => 'No encounter data found for given client_id and date']);
    exit;
}

// Process + Upload
$db = new Database();
$conn = $db->connect();

$hie_url = "https://devhie.moh.gov.rw:5000";
$hie_username = "MRS_MEDISOFT";
$hie_password = "Medisoft@hie2025";

$uploader = new EncounterUploader($conn, $hie_url, $hie_username, $hie_password);
$response = $uploader->runBatchUpload($data);

echo json_encode($response);
