<?php
/** The shared clinical History step (care_visit_history, D10).
 *  GET ?patient_id&date&service → the row. POST {patient_id, date, service, field, value} → saves one field. */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/care/VisitHistoryController.php';
$hzRun = function (PDO $db) {
    $ctl = new VisitHistoryController($db, (int) ($_SESSION['user_id'] ?? 0), (string) ($_SESSION['post'] ?? ''));
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($m === 'GET') return $ctl->get($_GET);
    if ($m === 'POST' && stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) return ['ok' => false, 'error' => 'Content-Type must be application/json', 'http' => 415];   // CSRF: see app/api/dental/_api.php
    if ($m === 'POST') { $in = json_decode((string) file_get_contents('php://input'), true); return is_array($in) ? $ctl->save($in) : ['ok' => false, 'error' => 'Invalid JSON', 'http' => 400]; }
    return ['ok' => false, 'error' => 'Method not allowed', 'http' => 405];
};
try {
    $db = (new Database())->connect();
    try {
        $r = $hzRun($db);
    } catch (Throwable $e) {
        // 24 Nov 2026: care_visit_history missing on this database -> install the shared care tables once, retry.
        require_once __DIR__ . '/../../models/care/ModuleAutoInstall.php';
        if (!ModuleAutoInstall::isMissingTable($e) || !ModuleAutoInstall::ensure($db, ['care'], 'auto-install (clinical history)')) throw $e;
        $r = $hzRun($db);
    }
} catch (Throwable $e) {
    error_log('[care history] ' . $e->getMessage());
    $r = ['ok' => false, 'error' => 'Server error: nothing was saved', 'http' => 500];
}
http_response_code($r['http'] ?? 200); unset($r['http']);
echo json_encode($r, JSON_UNESCAPED_UNICODE);
