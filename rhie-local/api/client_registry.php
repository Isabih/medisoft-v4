<?php
/**
 * @deprecated Use UploadPatientController + GetPatientModel (Phase 2 rebuild).
 * Kept only as a backward-compatible entry point for legacy callers.
 */
header('Content-Type: application/json');

require __DIR__ . '/../../link2.php';
require __DIR__ . '/../config/hie_client.php';
require __DIR__ . '/../lib/RhieHieClient.php';
require __DIR__ . '/../lib/RhieLogger.php';
require __DIR__ . '/../controllers/UploadPatientController.php';
require __DIR__ . '/../models/GetPatientModel.php';
require __DIR__ . '/../models/PatientRegistryModel.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Only POST method is allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$dryRun = !empty($input['dry_run']);

if (!$input || empty($input['client_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'client_id is required']);
    exit;
}

try {
    $db = (new Database())->connect();
    $hieConfig = require __DIR__ . '/../config/hie_client.php';

    $controller = new UploadPatientController(
        new GetPatientModel($db),
        new PatientRegistryModel($db),
        new RhieHieClient($hieConfig),
        new RhieLogger('patient_registry'),
        $dryRun
    );

    echo json_encode($controller->processClient((int) $input['client_id']), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
