<?php
// app/api/vitals/get_triage_vitals_patient.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/vitals/NcdsClientController.php';

$db = (new Database())->connect();
$controller = new ClientController($db);

$service = (int) ($_GET['service'] ?? 0);
$q       = trim($_GET['q'] ?? '');

// Search mode: find clients from ANY date (and any service) by code or name
if ($q !== '') {
    $controller->searchClients($q);
    exit;
}

if ($service !== 0) {
    $controller->fetchTodayClientsByService($service);
    exit;
}

echo json_encode([
    'status' => false,
    'message' => 'Invalid service'
]);
