<?php
/**
 * Shared entry for app/api/eye/*.php (same pattern as app/api/dental/_api.php).
 * Login required (api_auth_guard: 401 JSON). The DB comes from link2.php's Database, loaded
 * THROUGH the host Orders model, exactly once.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../models/Orders.php';   // brings link2.php (Database) exactly once
require_once __DIR__ . '/../../controllers/eye/EyeController.php';

function ey_out(array $r): void
{
    $http = $r['http'] ?? 200;
    unset($r['http']);
    http_response_code($http);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
}

/** A write must come as application/json (a cross-site form post cannot: CSRF guard). */
function ey_is_json(): bool
{
    return stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') === 0;
}

function ey_body(): ?array
{
    $in = json_decode((string) file_get_contents('php://input'), true);
    return is_array($in) ? $in : null;
}

/** Runs one endpoint: $get(controller, $_GET) for GET, $post(controller, body) for POST. */
function ey_api(?callable $get, ?callable $post): void
{
    try {
        $ctl = new EyeController((new Database())->connect(), (int) ($_SESSION['user_id'] ?? 0), (string) ($_SESSION['post'] ?? ''));
        $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($m === 'GET' && $get) { ey_out($get($ctl, $_GET)); return; }
        if ($m === 'POST' && $post) {
            if (!ey_is_json()) { ey_out(['ok' => false, 'error' => 'Content-Type must be application/json', 'http' => 415]); return; }
            $in = ey_body();
            if ($in === null) { ey_out(['ok' => false, 'error' => 'Invalid JSON', 'http' => 400]); return; }
            ey_out($post($ctl, $in));
            return;
        }
        ey_out(['ok' => false, 'error' => 'Method not allowed', 'http' => 405]);
    } catch (Throwable $e) {
        error_log('[eye api] ' . $e->getMessage());
        ey_out(['ok' => false, 'error' => 'Server error: nothing was saved', 'http' => 500]);
    }
}
