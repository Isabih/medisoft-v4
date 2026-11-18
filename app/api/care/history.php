<?php
/** The shared clinical History step (care_visit_history, D10).
 *  GET ?patient_id&date&service → the row. POST {patient_id, date, service, field, value} → saves one field. */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/care/VisitHistoryController.php';
try {
    $ctl = new VisitHistoryController((new Database())->connect(), (int) ($_SESSION['user_id'] ?? 0), (string) ($_SESSION['post'] ?? ''));
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($m === 'GET') $r = $ctl->get($_GET);
    elseif ($m === 'POST' && stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) $r = ['ok' => false, 'error' => 'Content-Type must be application/json', 'http' => 415];   // CSRF: see app/api/dental/_api.php
    elseif ($m === 'POST') { $in = json_decode((string) file_get_contents('php://input'), true); $r = is_array($in) ? $ctl->save($in) : ['ok' => false, 'error' => 'Invalid JSON', 'http' => 400]; }
    else $r = ['ok' => false, 'error' => 'Method not allowed', 'http' => 405];
} catch (Throwable $e) {
    error_log('[care history] ' . $e->getMessage());
    $r = ['ok' => false, 'error' => 'Server error: nothing was saved', 'http' => 500];
}
http_response_code($r['http'] ?? 200); unset($r['http']);
echo json_encode($r, JSON_UNESCAPED_UNICODE);
