<?php
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/VitalSignsController.php';

$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : null;
$date = $_GET['date'] ?? null;
$mois = isset($_GET['mois']) ? (int) $_GET['mois'] : null;

if (!$clientId || ($mois === null && !$date)) {
	echo json_encode(['success' => false, 'message' => 'Missing client_id or mois/date']);
	exit;
}

try {
	$database = new Database();
	$dbh = $database->connect();

	$controller = new VitalSignsController($dbh);
	$result = $controller->getTTTByMois($clientId, $mois, $date);

	echo json_encode($result);
} catch (Exception $e) {
	http_response_code(500);
	echo json_encode(['success' => false, 'message' => 'Server error']);
}
