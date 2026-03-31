<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/../../../link2.php';

require_once __DIR__ . '/../../controllers/reports/clientservicesxController.php';

header('Content-Type: application/json; charset=utf-8');

// Accept GET request
$request = $_GET;

// Extract only p1, p2, service
$p1 = $request['p1'] ?? null;
$p2 = $request['p2'] ?? null;
$service = $request['service'] ?? null;

if (!$p1 || !$p2 || !$service) {
    echo json_encode([
        'error' => 'Missing required parameters: p1, p2, service'
    ], JSON_PRETTY_PRINT);
    exit;
}

$controller = new ClientservicesxController();

// Pass only p1, p2, service
$response = $controller->handle([
    'p1' => $p1,
    'p2' => $p2,
    'service' => $service
]);

echo json_encode($response, JSON_PRETTY_PRINT);