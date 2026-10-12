<?php
/**
 * POST JSON {patient_id, field, value[, id]} -> {ok, id, op} | {ok:false, error}
 * Per-field autosave for the maternity record (replaces labour-guide/save_field_maternity.php).
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/maternity/MaternityRecordController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false, 'error' => 'POST only']); exit; }
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'Invalid JSON']); exit; }
try {
    $ctl = new MaternityRecordController((new Database())->connect());
    echo json_encode($ctl->saveField($in));
} catch (Throwable $e) {
    http_response_code(500); echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
