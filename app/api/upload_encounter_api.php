

<?php
require_once  __DIR__ . '/../models/UploadEncounterModel.php';
require_once  __DIR__ . '/../controllers/UploadEncounterController.php';
require_once  __DIR__ . '/../../link2.php'; // Your DB connection
require_once __DIR__ . '/../../config/hie.php'; // Adjust as needed


header('Content-Type: application/json');

// Get params
$client_id = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? null;

if (!$client_id || !$date) {
    echo json_encode(['success' => false, 'message' => 'Missing client_id or date']);
    exit;
}

// DB connection
$database = new Database();
$db = $database->connect(); // This returns the PDO object

// RHIE credentials (replace with real ones)
$creds = [
    'url' => $hie_url,
    'username' => $hie_username,
    'password' => $hie_password
];

// Init and run
$model = new UploadEncounterModel($db);
$controller = new UploadEncounterController($model, $creds);
$controller->upload($client_id, $date);

echo json_encode(['success' => true, 'message' => 'Upload attempt finished']);
