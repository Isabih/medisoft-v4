<?php
/**
 * Shared entry for app/api/dental/*.php (pattern: app/api/maternity/_child_api.php).
 * Login required (api_auth_guard: 401 JSON). The DB comes from link2.php's Database, loaded
 * THROUGH the host Orders model: app/config/Database.php does a plain include of link2.php, so
 * requiring link2.php here as well would redeclare its classes.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../models/Orders.php';   // brings link2.php (Database) exactly once
require_once __DIR__ . '/../../controllers/dental/DentalController.php';

function dn_out(array $r): void
{
    $http = $r['http'] ?? 200;
    unset($r['http']);
    http_response_code($http);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
}

/** A write must come as application/json: a cross-site page cannot send that without a CORS
    preflight this server never grants, so a forged form post (text/plain) is refused (CSRF). */
function dn_is_json(): bool
{
    return stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') === 0;
}

function dn_body(): ?array
{
    $in = json_decode((string) file_get_contents('php://input'), true);
    return is_array($in) ? $in : null;
}

/** Runs one endpoint: $get(controller, $_GET) for GET, $post(controller, body, action) for POST. */
function dn_api(?callable $get, ?callable $post): void
{
    try {
        $ctl = new DentalController((new Database())->connect(), (int) ($_SESSION['user_id'] ?? 0), (string) ($_SESSION['post'] ?? ''));
        $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($m === 'GET' && $get) { dn_out($get($ctl, $_GET)); return; }
        if ($m === 'POST' && $post) {
            if (!dn_is_json()) { dn_out(['ok' => false, 'error' => 'Content-Type must be application/json', 'http' => 415]); return; }
            $in = dn_body();
            if ($in === null) { dn_out(['ok' => false, 'error' => 'Invalid JSON', 'http' => 400]); return; }
            dn_out($post($ctl, $in, (string) ($_GET['action'] ?? 'save')));
            return;
        }
        dn_out(['ok' => false, 'error' => 'Method not allowed', 'http' => 405]);
    } catch (Throwable $e) {
        error_log('[dental api] ' . $e->getMessage());
        dn_out(['ok' => false, 'error' => 'Server error: nothing was saved', 'http' => 500]);
    }
}
