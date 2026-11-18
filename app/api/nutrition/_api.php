<?php
/**
 * Shared entry for app/api/nutrition/*.php (pattern: app/api/dental/_api.php).
 * Login required (api_auth_guard: 401 JSON). The DB comes from link2.php's Database, loaded through the
 * host Orders model exactly once (app/config/Database.php includes link2.php itself).
 * Writes: POST with Content-Type application/json only (a cross-site form cannot send that: CSRF guard).
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../models/Orders.php';   // brings link2.php (Database) exactly once
require_once __DIR__ . '/../../controllers/nutrition/NutritionController.php';

function nut_out(array $r): void
{
    $http = $r['http'] ?? 200;
    unset($r['http']);
    http_response_code($http);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
}

/** Runs one endpoint: $get(controller, $_GET) for GET, $post(controller, body, action) for POST. */
function nut_api(?callable $get, ?callable $post): void
{
    try {
        $uid = (int) ($_SESSION['user_id'] ?? 0);
        $role = (string) ($_SESSION['post'] ?? '');
        /* the session is only read here: release its lock at once, so a slow host request on the same page
           (they all share one PHP session) never queues the nutrition calls behind it */
        session_write_close();
        $ctl = new NutritionController((new Database())->connect(), $uid, $role);
        $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($m === 'GET' && $get) { nut_out($get($ctl, $_GET)); return; }
        if ($m === 'POST' && $post) {
            if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) { nut_out(['ok' => false, 'error' => 'Content-Type must be application/json', 'http' => 415]); return; }
            $in = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($in)) { nut_out(['ok' => false, 'error' => 'Invalid JSON', 'http' => 400]); return; }
            nut_out($post($ctl, $in, (string) ($_GET['action'] ?? 'save')));
            return;
        }
        nut_out(['ok' => false, 'error' => 'Method not allowed', 'http' => 405]);
    } catch (Throwable $e) {
        error_log('[nutrition api] ' . $e->getMessage());
        nut_out(['ok' => false, 'error' => 'Server error: nothing was saved', 'http' => 500]);
    }
}
