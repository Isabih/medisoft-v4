<?php
/* =============================================================================
   Medisoft Eye-care API - shared config & helpers (integrated mode)
   -----------------------------------------------------------------------------
   Same shape as fp/api/config.php. Binds to the SAME database Medisoft uses:
   link.php (../../link.php) defines the connection and opens $dbh (PDO). This
   file never carries its own credentials.

   Session: attaches to the Medisoft PHP session so writes are attributed to the
   logged-in user ($_SESSION['user_id'] / $_SESSION['name']).

   The module owns the eye_-prefixed tables. Host tables are READ, except where Medisoft's own flow is
   reproduced: registering a client (api/registry.php) and adding a client to today's Eye-care queue
   (api/queue.php, api/registry.php) write patients / upid_patients / clientts exactly as reception does.
   ============================================================================= */

declare(strict_types=1);

/* Nothing may be printed before the JSON (same reasons as fp/api/config.php):
   warnings are logged, never displayed; an output buffer is discarded just
   before the JSON is written; a fatal becomes a JSON error. */
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');
error_reporting(E_ALL);
if (!headers_sent()) { ob_start(); }

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}

require_once __DIR__ . '/../../link.php';       /* DB_* constants + $dbh (PDO) */
require_once __DIR__ . '/site-constants.php';   /* EYE_SERVICE_ID */
require_once __DIR__ . '/../lib/EyeRules.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function eye_discard_stray_output(): void {
    while (ob_get_level() > 0) { @ob_end_clean(); }
}

register_shutdown_function(function (): void {
    $e = error_get_last();
    if (!$e || !in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) return;
    eye_discard_stray_output();
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode([
        'ok'    => false,
        'error' => 'Server error in ' . basename((string)$e['file']) . ' line ' . $e['line'] . ': ' . $e['message'],
        'code'  => 'fatal',
    ], JSON_UNESCAPED_UNICODE);
});

function db(): PDO {
    /** @var PDO $dbh from link.php */
    global $dbh;
    static $configured = false;
    if (!$configured) {
        $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $configured = true;
    }
    return $dbh;
}

function json_ok(mixed $data): never {
    eye_discard_stray_output();
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $code = 400, ?string $errCode = null): never {
    eye_discard_stray_output();
    http_response_code($code);
    $body = ['ok' => false, 'error' => $message];
    if ($errCode !== null) $body['code'] = $errCode;
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function request_body(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    if (!is_array($data)) json_error('Invalid JSON body');
    return $data;
}

/** Only JSON bodies are accepted on writes (a plain form post cannot forge one cross-site). */
function require_json_write(): void {
    $ct = (string)($_SERVER['CONTENT_TYPE'] ?? '');
    if (stripos($ct, 'application/json') !== 0) json_error('Send the request as application/json', 415);
}

function require_method(string $method): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
        json_error('Method not allowed', 405);
    }
}

/* Validate "YYYY-MM-DD" date strings */
function date_param(string $key, ?string $default = null): ?string {
    $d = $_GET[$key] ?? $default;
    if ($d === null) return null;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d)) json_error('Bad date format, expected YYYY-MM-DD');
    return (string)$d;
}

/* ---- Medisoft session identity ---- */
function current_provider_id(): ?int {
    $id = $_SESSION['user_id'] ?? null;
    return $id !== null && $id !== '' ? (int)$id : null;
}

function current_provider_name(): ?string {
    $n = $_SESSION['name'] ?? null;
    return $n !== null && $n !== '' ? (string)$n : null;
}

/* ---- session guard -----------------------------------------------------------
   Every endpoint requires a signed-in Medisoft session; patient data is never
   served to an anonymous request. session.php answers without one (nulls) so the
   front-end can learn the login state. The 401 carries code:'auth'. */
$EYE_NO_AUTH = ['session.php'];
if (!in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), $EYE_NO_AUTH, true)
    && current_provider_id() === null) {
    eye_discard_stray_output();
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not signed in to Medisoft', 'code' => 'auth'], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---- role rules --------------------------------------------------------------
   $_SESSION['post'] comes from the Medisoft users table:
     full access  : nurse, midwife, doctor, admin, titulaire (read + write the eye record)
     read only    : manager, accountant (the Eye Register and the Dashboard, to read)
     anyone else  : no Eye-care access
   403 carries code:'role' so the front-end can explain rather than error.
   The role names are the same ones the FP module uses; which of them may WRITE an
   eye record is a decision for the centre (see PLANS/03-eye-care). */
function eye_role(): string {
    $post = strtolower(trim((string)($_SESSION['post'] ?? '')));
    if (in_array($post, ['nurse', 'midwife', 'doctor', 'admin', 'titulaire'], true)) return 'full';
    if (in_array($post, ['manager', 'accountant'], true)) return 'reports';
    return 'none';
}

(function (): void {
    $role = eye_role();
    if ($role === 'full') return;
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($script === 'session.php' || $script === 'catalogue.php') return;
    if ($role === 'reports' && in_array($script, ['register.php', 'dashboard.php'], true)) return;
    eye_discard_stray_output();
    http_response_code(403);
    echo json_encode([
        'ok' => false,
        'error' => 'Your Medisoft account (' . ($_SESSION['post'] ?? 'no post') . ') does not have access to this part of the Eye-care module',
        'code' => 'role',
    ], JSON_UNESCAPED_UNICODE);
    exit;
})();

/** Only the full roles may write. */
function eye_require_writer(): void {
    if (eye_role() !== 'full') json_error('Your account may read the Eye-care record but not change it', 403, 'role');
}

/* ---- shared mappers (same rules as fp/api/config.php) ---- */

/** patients.sex is 1 = M, 2 = F */
function map_sex(mixed $sex): string {
    return ((int)$sex === 1) ? 'M' : 'F';
}

/** patients.age is a varchar: sometimes a number, sometimes a birth date. */
function age_int(mixed $raw): ?int {
    $s = trim((string)$raw);
    if ($s === '' || $s === '0000-00-00') return null;
    if (ctype_digit($s)) { $n = (int)$s; return ($n > 0 && $n < 130) ? $n : null; }
    $ts = strtotime($s);
    if ($ts !== false && $ts < time()) {
        $years = (int)floor((time() - $ts) / 31557600);
        return ($years >= 0 && $years < 130) ? $years : null;
    }
    return null;
}

/** Display name from a patients row. */
function patient_name(array $p): string {
    $n = trim(($p['given_name'] ?? '') . ' ' . ($p['family_name'] ?? ''));
    if ($n === '') $n = trim((string)($p['beneficiary'] ?? ''));
    return $n !== '' ? $n : ('Patient #' . ($p['patient_id'] ?? '?'));
}

/**
 * SQL condition (and its arguments) matching a free-text search against a patients row aliased $p:
 * every word must match the names, phone, National ID, UPID / document number or the patient id.
 * @return array{0:string,1:array}
 */
function eye_patient_match(string $q, string $p = 'p'): array
{
    $words = array_slice(array_values(array_filter(explode(' ', trim(preg_replace('/\s+/u', ' ', $q))), fn($w) => $w !== '')), 0, 5);
    $esc = fn(string $w) => str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $w);
    $where = []; $args = [];
    foreach ($words as $w) {
        $where[] = "(CONCAT_WS(' ', $p.given_name, $p.family_name, $p.beneficiary) LIKE ?
                     OR $p.tel LIKE ? OR $p.nida LIKE ?
                     OR EXISTS (SELECT 1 FROM upid_patients u WHERE u.patient_id = $p.patient_id AND (u.upid LIKE ? OR u.document_number LIKE ?))
                     OR $p.patient_id = ?)";
        array_push($args, '%' . $esc($w) . '%', '%' . $esc($w) . '%', $esc($w) . '%', $esc($w) . '%', $esc($w) . '%', ctype_digit($w) ? (int)$w : -1);
    }
    return [$where ? implode(' AND ', $where) : '1=1', $args];
}

/** Do the eye_ tables exist? (A centre that has not run db/migrate.php is still a working install.) */
function eye_tables_ready(): bool {
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $st = db()->query("SELECT COUNT(*) FROM information_schema.tables
                           WHERE table_schema = DATABASE() AND table_name IN ('eye_visit','eye_complaint','eye_assessment')");
        $ready = (int)$st->fetchColumn() === 3;
        if ($ready) {   /* migration 002 (completion columns) must be applied too: the screens read and write them */
            $c = db()->query("SELECT COUNT(*) FROM information_schema.columns
                              WHERE table_schema = DATABASE() AND table_name = 'eye_visit'
                                AND column_name IN ('status','completed_at','completed_by','visit_code')");
            $ready = (int)$c->fetchColumn() === 4;
        }
    } catch (Throwable $e) { $ready = false; }
    return $ready;
}

/** Is migration 003 (eye_appointment) applied? The appointment book needs it; the rest of the module does not. */
function eye_appointments_ready(): bool {
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $st = db()->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'eye_appointment'");
        $ready = (int)$st->fetchColumn() === 1;
    } catch (Throwable $e) { $ready = false; }
    return $ready;
}

function eye_require_appointments(): void {
    if (!eye_appointments_ready()) {
        json_error('The Eye-care appointment book is not installed here yet. Open eye/db/migrate.php on the server and apply migration 003.', 503, 'not_installed');
    }
}

/** "YYYY-MM" from ?month= (default: this month). */
function month_param(): string {
    $m = (string)($_GET['month'] ?? date('Y-m'));
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m)) json_error('Bad month format, expected YYYY-MM');
    return $m;
}

/** Stop with a readable message when the migration has not been run. */
function eye_require_tables(): void {
    if (!eye_tables_ready()) {
        json_error('The Eye-care tables are not installed here yet. Open eye/db/migrate.php on the server and apply the migrations.', 503, 'not_installed');
    }
}
