<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/vitals/NcdsClientController.php';

$db = (new Database())->connect();
$controller = new ClientController($db);

$service = (int) ($_GET['service'] ?? 0);

if ($service === 10) {
    $controller->fetchTodayClients();
    exit;
}

echo json_encode([
    'status' => false,
    'message' => 'Invalid service'
]);
