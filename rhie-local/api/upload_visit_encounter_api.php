<?php
/**
 * Upload a single Visit Encounter by client_id + date (Phase 3 stack).
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadVisitEncounterController.php';
require_once __DIR__ . '/../models/GetVisitEncounterModel.php';
require_once __DIR__ . '/../models/VisitEncounterUploadModel.php';

$date = $_GET['date'] ?? null;
$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;

if (!$date || $clientId <= 0) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'date and client_id are required',
    ]);
    exit;
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$readModel = new GetVisitEncounterModel($db);
$writeModel = new VisitEncounterUploadModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('visit_encounter_api');
$controller = new UploadVisitEncounterController($readModel, $writeModel, $hieClient, $logger, false);

$encountId = $readModel->getEncountIdByClientAndDate($clientId, $date);
if ($encountId === null) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'No pending VISIT_ENCOUNTER found for client/date',
    ]);
    exit;
}

$result = $controller->processVisit($encountId);

echo json_encode([
    'api_status'          => $result['success'] ? 'ok' : 'error',
    'controller_response' => $result,
], JSON_PRETTY_PRINT);
