<?php
include __DIR__ . '/../../link2.php';
include __DIR__ . '/../rhie/hie_credential.php';
include __DIR__ . '/../models/UploadEncounterModel.php';
include __DIR__ . '/../controllers/UploadEncounterController.php';

$client_id = $argv[1] ?? $_GET['client_id'] ?? null;
$date = $argv[2] ?? $_GET['date'] ?? null;

if (!$client_id || !$date) {
    die("❌ client_id and date are required.\n");
}

$database = new Database();
$dbh = $database->connect(); // This returns the PDO object

$model = new UploadEncounterModel($dbh);
$controller = new UploadEncounterController($model, [
    'url' => $hie_url,
    'username' => $hie_username,
    'password' => $hie_password
]);

$controller->upload($client_id, $date);
