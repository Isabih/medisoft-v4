<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/reports/clientservicesxController.php';

header('Content-Type: application/json; charset=utf-8');

// Accept both POST (DataTables) and GET (browser testing)
$request = $_POST;
if (empty($request)) {
    $request = $_GET; // fallback to GET for browser testing
}

$p1 = $request['p1'] ?? null;
$p2 = $request['p2'] ?? null;
$service = $request['service'] ?? null;

if (!$p1 || !$p2 || !$service) {
    echo json_encode([
        'error' => 'Missing required parameters: p1, p2, service'
    ]);
    exit;
}

$controller = new ClientservicesxController();
$response = $controller->handle([
    'p1' => $p1,
    'p2' => $p2,
    'service' => $service,
    'draw' => $request['draw'] ?? 1,
    'start' => $request['start'] ?? 0,
    'length' => $request['length'] ?? 25
]);

echo json_encode($response, JSON_PRETTY_PRINT);