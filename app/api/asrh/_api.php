<?php
/**
 * Shared entry for app/api/asrh/*.php (pattern: app/api/nutrition/_api.php, PLANS/10-asrh).
 * Login required (api_auth_guard: 401 JSON). Writes: POST with Content-Type application/json only (CSRF guard)
 * and a clinical role (AsrhAccess). Envelope: {ok, error?, ...}; the HTTP status comes from 'http'.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';                 // Database (PDO)
require_once __DIR__ . '/../../../care/api/hz_clinical.php';  // hz_age_years(): read-only helpers
require_once __DIR__ . '/../../models/asrh/AsrhAccess.php';
require_once __DIR__ . '/../../models/asrh/AsrhModel.php';

function asrh_out(array $r): void
{
    $http = $r['http'] ?? 200;
    unset($r['http']);
    http_response_code($http);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
}

/** Runs one endpoint: $get(model, $_GET) for GET, $post(model, body, action) for POST. */
function asrh_api(?callable $get, ?callable $post): void
{
    try {
        $uid = (int) ($_SESSION['user_id'] ?? 0);
        $canWrite = AsrhAccess::canWrite();
        session_write_close();   // read-only from here: never queue other requests behind this session
        $model = new AsrhModel((new Database())->connect(), $uid);
        if (!$model->installed()) {
            asrh_out(['ok' => false, 'code' => 'not_installed', 'error' => 'The ASRH tables are not installed on this database yet', 'http' => 503]);
            return;
        }
        $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($m === 'GET' && $get) { asrh_out($get($model, $_GET)); return; }
        if ($m === 'POST' && $post) {
            if (!$canWrite) { asrh_out(['ok' => false, 'code' => 'role', 'error' => 'Your role cannot record in the ASRH registers', 'http' => 403]); return; }
            if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) { asrh_out(['ok' => false, 'error' => 'Content-Type must be application/json', 'http' => 415]); return; }
            $in = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($in)) { asrh_out(['ok' => false, 'error' => 'Invalid JSON', 'http' => 400]); return; }
            asrh_out($post($model, $in, (string) ($_GET['action'] ?? 'save')));
            return;
        }
        asrh_out(['ok' => false, 'error' => 'Method not allowed', 'http' => 405]);
    } catch (Throwable $e) {
        error_log('[asrh api] ' . $e->getMessage());
        asrh_out(['ok' => false, 'error' => 'Server error: nothing was saved', 'http' => 500]);
    }
}
