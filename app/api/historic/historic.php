<?php
session_start();

if (empty($_SESSION['valid_user'])) {
    http_response_code(403);
    exit;
}

require_once '../../config/Database.php';

require_once '../../controllers/historic/HistoricController.php';

header('Content-Type: application/json');

$code = $_GET['client_id'] ?? null;
if (!$code) {
    echo json_encode(['data' => []]);
    exit;
}

$db = (new Database())->connect();
$controller = new HistoricController($db);

echo json_encode([
    'data' => $controller->getHistory($code)
]);