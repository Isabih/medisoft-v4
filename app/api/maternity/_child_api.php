<?php
/**
 * Shared entry point for the maternity child-record APIs (surveillance.php, gynecology.php).
 * Each API file is one line: require this and call childApi(ModelClass::class) — with a
 * second argument when the table needs an extra read (see newborn_disability.php).
 *   GET  ?patient_id=N            -> {ok, data:[rows]}       (newest first)
 *   GET  ?patient_id=N&latest=1   -> {ok, data:row|null}     (for "copy previous")
 *   GET  ?id=N                    -> {ok, data:row}
 *   POST {patient_id, data:{…}[, id]}                -> {ok, id, op}
 *   POST ?action=delete {patient_id, id}             -> {ok, id}
 * Login required (api_auth_guard); errors are {ok:false, error}. Phase 1, 28 Sep 2026.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/maternity/ChildRecordController.php';

function childApi(string $modelClass, string $controllerClass = ChildRecordController::class): void
{
    try {
        $ctl = new $controllerClass(new $modelClass((new Database())->connect()), (int) ($_SESSION['user_id'] ?? 0));
        if ($_SERVER['REQUEST_METHOD'] === 'GET') { echo json_encode($ctl->get($_GET)); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false, 'error' => 'GET or POST only']); return; }
        $in = json_decode(file_get_contents('php://input'), true);
        if (!is_array($in)) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'Invalid JSON']); return; }
        $action = $_GET['action'] ?? 'save';
        if ($action === 'delete') { echo json_encode($ctl->delete($in)); return; }
        if ($action === 'save')   { echo json_encode($ctl->save($in)); return; }
        http_response_code(400); echo json_encode(['ok' => false, 'error' => 'unknown action']);
    } catch (Throwable $e) {
        http_response_code(500); echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
}
