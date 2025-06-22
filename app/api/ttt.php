<?php
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../models/ClientData.php';

$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : null;
$date = $_GET['date'] ?? null;
$mois = isset($_GET['mois']) ? (int) $_GET['mois'] : null;

if (!$clientId || $mois === null || !$date) {
    http_response_code(400);
    echo json_encode(["error" => "Missing client_id, date, or mois"]);
    exit;
}

$db = (new Database())->connect();
$model = new ClientData($db);

try {
    $data = $model->getTTTWithProductsByMois($clientId, $mois);
    echo json_encode(["ttt" => $data]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Server error: " . $e->getMessage()]);
}
