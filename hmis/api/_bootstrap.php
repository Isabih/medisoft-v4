<?php
/**
 * Shared by the HMIS endpoints: session gate, role gate, DB, JSON helpers.
 * Follows the Medisoft module convention (401 code:'auth', 403 code:'role').
 */
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Any uncaught error (missing key file, bad mapping, DB down) must still come back as JSON,
// not as an HTML error page the UI cannot read. Details go to the PHP error log only.
ini_set('display_errors', '0');
set_exception_handler(function (Throwable $e): void {
    error_log('[hmis] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    $setup = $e instanceof RuntimeException && str_starts_with($e->getMessage(), 'HMIS');
    echo json_encode(['ok' => false, 'code' => $setup ? 'setup' : 'server',
        'error' => $setup ? $e->getMessage() : 'Server error. See the PHP error log.']);
});

require_once __DIR__ . '/../../link.php';     // supplies $dbh (PDO) - never hardcode the DB name
require_once __DIR__ . '/hmis_config.php';
require_once __DIR__ . '/HmisClient.php';
require_once __DIR__ . '/HmisTokenVault.php';
require_once __DIR__ . '/HmisPayloadBuilder.php';

function hmis_json(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * CSRF guard for state-changing calls (POST/DELETE). An HTML form on another site can
 * POST a JSON-looking body as text/plain with the user's session cookie, which would
 * send values to HMIS under the data manager's token. Requiring application/json forces
 * a CORS preflight that a foreign site cannot pass; the Origin check is a second fence.
 */
function hmis_require_same_origin(): void
{
    if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }
    $ct = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !str_starts_with($ct, 'application/json')) {
        hmis_json(415, ['ok' => false, 'code' => 'content_type', 'error' => 'Send JSON (Content-Type: application/json).']);
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        hmis_json(403, ['ok' => false, 'code' => 'origin', 'error' => 'Cross-site request refused.']);
    }
}

function hmis_require_sender(): int
{
    hmis_require_same_origin();
    if (empty($_SESSION['user_id'])) {
        hmis_json(401, ['ok' => false, 'code' => 'auth', 'error' => 'Sign in to Medisoft first.']);
    }
    $post = strtolower(trim((string)($_SESSION['post'] ?? '')));
    if (!in_array($post, HMIS_SEND_ROLES, true)) {
        hmis_json(403, ['ok' => false, 'code' => 'role', 'error' => 'Only the titulaire, a manager or an admin can send to HMIS.']);
    }
    return (int)$_SESSION['user_id'];
}

function hmis_body(): array
{
    $b = json_decode((string)file_get_contents('php://input'), true);
    return is_array($b) ? $b : [];
}

/** This centre's HMIS org unit, or null when not set up yet. More than one active row is a setup error. */
function hmis_facility_or_null(PDO $dbh): ?array
{
    try {
        $row = $dbh->query("SELECT org_unit, name FROM hmis_facility WHERE active = 1 LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // the table is created by db/migrations/2026_11_29_hmis_send.sql on the first request after deployment
        hmis_json(500, ['ok' => false, 'code' => 'setup', 'error' => 'The HMIS tables are not there yet. Reload the page; if it persists see db/migrations/migrate.log.']);
    }
    if (count($row) > 1) {
        hmis_json(500, ['ok' => false, 'code' => 'setup', 'error' => 'More than one active facility in hmis_facility; keep one.']);
    }
    return $row[0] ?? null;
}

/** This centre's HMIS org unit (single active row in hmis_facility); set when the first token is saved. */
function hmis_facility(PDO $dbh): array
{
    $f = hmis_facility_or_null($dbh);
    if ($f === null) {
        hmis_json(409, ['ok' => false, 'code' => 'no_facility', 'error' => 'Save an HMIS access token first: it sets this health centre\'s HMIS facility.']);
    }
    return $f;
}
