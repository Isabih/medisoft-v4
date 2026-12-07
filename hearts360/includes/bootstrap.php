<?php
declare(strict_types=1);

// Defensive: capture any stray output (BOMs, accidental whitespace before <?php
// in included files, notices) so it can never corrupt the JSON response body.
if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/log_target.php';   // same readable error log on Windows and Linux

/* A crash must still answer in JSON (2026-09-23). Before this, a PHP fatal error
   (a missing extension, a type error under a newer PHP, memory, a mysqli
   exception) reached the browser as an empty "HTTP 500 / Data: null" and the
   reason was only in Apache's error log - root-only on Ubuntu. Now the popup
   names the error, the file and the line. Only fatal errors; warnings are left
   to the normal handler. */
register_shutdown_function(static function (): void {
    $e = error_get_last();
    if (!$e || !in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) { return; }
    if (PHP_SAPI === 'cli' || headers_sent()) { return; }
    while (ob_get_level() > 0) { ob_end_clean(); }
    $where = basename((string) $e['file']) . ':' . $e['line'];
    error_log('[hearts360] fatal: ' . $e['message'] . ' at ' . $e['file'] . ':' . $e['line']);
    header('Content-Type: application/json; charset=utf-8');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        /* A read that crashed answers like a read whose query failed: empty, 200,
           logged - the screen stays usable and the user sees no error. */
        http_response_code(200);
        echo json_encode(['ok' => true, 'source' => 'empty-backend-placeholder', 'data' => [], 'degraded' => 'fatal at ' . $where,
                          'reason' => mb_substr((string) $e['message'], 0, 400)],
                         JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        return;
    }
    http_response_code(500);   // a write must never pretend to have saved
    echo json_encode(['ok' => false, 'error' => 'Server error: ' . $e['message'] . ' (' . $where . ')',
                      'context' => ['kind' => 'fatal', 'php' => PHP_VERSION]], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
});

// --- Minimal .env loader -------------------------------------------------------
// Loads KEY=VALUE pairs from a .env file (if present) into the environment so
// config/*.php getenv() calls pick them up. No-op when .env is absent. Existing
// real environment variables always win (we never overwrite them).
(function () {
    $envFile = __DIR__ . '/../.env';
    if (!is_readable($envFile)) { return; }
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) { continue; }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        if ($k === '') { continue; }
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
            $v = substr($v, 1, -1);
        }
        if (getenv($k) === false) { putenv("$k=$v"); $_ENV[$k] = $v; }
    }
})();

// One database - Medisoft's - via its own link.php (DB_* constants, ncd_pdo(), NCD_PREFIX).
require_once __DIR__ . '/db_link.php';
$app = require __DIR__ . '/../config/app.php';

date_default_timezone_set($app['timezone'] ?? 'Africa/Kigali');

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

// --- CORS (opt-in via APP_CORS_ORIGINS) -----------------------------------
(function () use ($app) {
    $origins = trim((string) ($app['cors_origins'] ?? ''));
    if ($origins === '') {
        return; // same-origin only
    }
    $reqOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowed = $origins === '*'
        ? $reqOrigin
        : (in_array($reqOrigin, array_map('trim', explode(',', $origins)), true) ? $reqOrigin : '');
    if ($allowed !== '') {
        header('Access-Control-Allow-Origin: ' . $allowed);
        header('Vary: Origin');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
        header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
})();

/** The module's PDO handle - the facility's Medisoft database (module tables are ncd_*). */
function db(): PDO
{
    static $tuned = false;
    $pdo = ncd_pdo();
    if (!$tuned) {
        $tuned = true;
        /* 2026-09-30: the same SQL must run on every centre's server. A stock Ubuntu
           MySQL 8 enables ONLY_FULL_GROUP_BY and a 16 MB MEMORY-table cap, a XAMPP
           server often does not - so a report that works on Windows failed on Ubuntu.
           Align this connection only (the server and other applications are untouched). */
        try {
            $pdo->exec("SET SESSION sql_mode = TRIM(BOTH ',' FROM REPLACE(REPLACE(@@SESSION.sql_mode, 'ONLY_FULL_GROUP_BY', ''), ',,', ','))");
        } catch (Throwable $e) { error_log('[hearts360] sql_mode not adjusted: ' . $e->getMessage()); }
        try {
            /* computed in PHP: MySQL refuses an expression like GREATEST() here (1232) */
            $cur = $pdo->query('SELECT @@SESSION.max_heap_table_size, @@SESSION.tmp_table_size')->fetch(PDO::FETCH_NUM) ?: [0, 0];
            $want = 268435456;   // 256 MB, only ever raised, never lowered
            $pdo->exec('SET SESSION max_heap_table_size = ' . max((int) $cur[0], $want) . ', SESSION tmp_table_size = ' . max((int) $cur[1], $want));
        } catch (Throwable $e) { error_log('[hearts360] heap size not adjusted: ' . $e->getMessage()); }
    }
    return $pdo;
}

function json_response(array $payload, int $status = 200): void
{
    // Drop any buffered stray output so the body is pure JSON.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function json_error(string $message, int $status = 400, array $context = []): void
{
    json_response(['ok' => false, 'error' => $message, 'context' => $context], $status);
}

/**
 * ---------------------------------------------------------------------------
 * Visit date: the clinical day a record belongs to.
 * ---------------------------------------------------------------------------
 * The worklist can be parked on any day, so the browser sends visit_date
 * (YYYY-MM-DD) on every write. Any INSERT whose column is CLINICAL (when care
 * happened) should use COALESCE(:vd, NOW()) with visit_now().
 *
 * AUDIT columns (created_at, updated_at, voided_at) must keep plain NOW():
 * they record when the row was written, which is what makes a date the user
 * chose auditable against the moment it was entered.
 *
 * Returns NULL only when no usable date was sent, which keeps the old NOW()
 * behaviour. Today and future dates are both honoured.
 */
function visit_datetime(?string $d): ?string
{
    $d = trim((string) $d);
    if ($d === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) { return null; }
    [$y, $m, $dd] = array_map('intval', explode('-', $d));
    if (!checkdate($m, $dd, $y)) { return null; }
    // Date from the user, time of day from the clock, so records made on one
    // day still order correctly among themselves.
    return $d . ' ' . date('H:i:s');
}

/** The raw visit_date sent with this request (JSON body first, then query string). */
function request_visit_date(): ?string
{
    static $cached = false;
    static $value = null;
    if ($cached) { return $value; }
    $cached = true;

    $value = null;
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $body = json_decode($raw, true);
        if (is_array($body) && !empty($body['visit_date'])) { $value = (string) $body['visit_date']; }
    }
    if ($value === null && !empty($_GET['visit_date'])) { $value = (string) $_GET['visit_date']; }
    return $value;
}

/** Clinical timestamp for this request, or NULL to mean "use NOW()". */
function visit_now(): ?string
{
    static $cached = false;
    static $value = null;
    if (!$cached) { $cached = true; $value = visit_datetime(request_visit_date()); }
    return $value;
}

/** Clinical DATE (no time) for this request, or NULL to mean "use CURDATE()". */
function visit_today(): ?string
{
    $dt = visit_now();
    return $dt ? substr($dt, 0, 10) : null;
}

/** The clinical day of this request as YYYY-MM-DD: the worklist's selected date, else today. */
function clinical_date(): string { return visit_today() ?? date('Y-m-d'); }
/** The clinical moment: selected date + the clock's time, else now. */
function clinical_now(): string { return visit_now() ?? date('Y-m-d H:i:s'); }
/** Medisoft's orders.period for the clinical day ("September-2026"). */
function clinical_period(): string { return date('F-Y', strtotime(clinical_date())); }

/**
 * The patient's encounter ON THE CLINICAL DAY (the worklist's selected date),
 * open/draft first. NULL when that day has none. Everything a visit records -
 * vitals, complaints, labs, diagnoses, medicines, consumables, POC tests - must
 * hang off this one encounter, so a back-dated visit never lands on another
 * day's encounter (2026-09-28: the "latest encounter, any date" lookup did that).
 */
function visit_encounter_id(PDO $pdo, int $patientId): ?int
{
    $st = $pdo->prepare("SELECT id FROM ncd_encounters
                          WHERE patient_id = :p AND voided_at IS NULL AND DATE(encounter_date) = :d
                          ORDER BY (status IN ('draft','open')) DESC, encounter_date DESC, id DESC LIMIT 1");
    $st->execute(['p' => $patientId, 'd' => clinical_date()]);
    $id = $st->fetchColumn();
    return $id ? (int) $id : null;
}

/** visit_encounter_id(), creating the encounter on the clinical day when there is none. */
function visit_encounter_ensure(PDO $pdo, int $patientId, ?int $clinicianId = null): int
{
    $id = visit_encounter_id($pdo, $patientId);
    if ($id) { return $id; }
    $pdo->prepare("INSERT INTO ncd_encounters (patient_id, facility_id, clinician_id, encounter_type, status, encounter_date, created_at, updated_at)
                   VALUES (:p, :f, :c, 'ncd_followup', 'open', :vd, NOW(), NOW())")
        ->execute(['p' => $patientId, 'f' => current_facility_id(), 'c' => $clinicianId ?? current_user_id(), 'vd' => clinical_now()]);
    return (int) $pdo->lastInsertId();
}

function request_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_error('Invalid JSON payload', 422);
    }

    return $data;
}

function require_method(array $allowed): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'], $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        json_error('Method not allowed', 405);
    }
}

function query_param(string $key, ?string $default = null): ?string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function require_query_param(string $key): string
{
    $value = query_param($key);
    if ($value === null || $value === '') {
        json_error($key . ' is required', 422);
    }

    return $value;
}

function require_payload_fields(array $body, array $fields): void
{
    $missing = [];
    foreach ($fields as $field) {
        if (!array_key_exists($field, $body) || $body[$field] === null || $body[$field] === '') {
            $missing[] = $field;
        }
    }

    if ($missing) {
        json_error('Missing required fields', 422, ['missing' => $missing]);
    }
}

function payload_params(array $body, array $keys, array $defaults = []): array
{
    $params = [];
    foreach ($keys as $key) {
        $params[$key] = array_key_exists($key, $body) ? $body[$key] : ($defaults[$key] ?? null);
    }

    return $params;
}

function run_select(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Returns the column names for a table using SHOW COLUMNS (fast, uses table
 * cache) instead of information_schema.columns (slow full metadata scan).
 * Results are cached per-request so repeated calls for the same table are free.
 */
function table_columns(string $db, string $table, bool $flush = false): array
{
    static $cache = [];
    if ($flush) { $cache = []; return []; }   // after a repaired view (ncd_try_self_heal)
    $key = $db . '.' . $table;
    if (isset($cache[$key])) { return $cache[$key]; }
    try {
        $rows = db()->query('SHOW COLUMNS FROM `' . $db . '`.`' . $table . '`')->fetchAll();
        $cache[$key] = array_column($rows, 'Field');
    } catch (\Throwable $e) {
        return [];   // a failure is not cached: a broken view may be repaired within this request
    }
    return $cache[$key];
}

/** Returns a flipped column-name set (name => true) for quick isset() checks. */
function table_col_set(string $db, string $table): array
{
    return array_flip(table_columns($db, $table));
}

function run_insert(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) db()->lastInsertId();
}

/** True when a table exists in the current schema (cached per-request). */
function table_exists(string $table): bool
{
    static $cache = [];
    if (array_key_exists($table, $cache)) { return $cache[$table]; }
    $stmt = db()->prepare(
        'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t LIMIT 1'
    );
    $stmt->execute(['t' => $table]);
    return $cache[$table] = (bool) $stmt->fetchColumn();
}

/**
 * Resolve a lab test name (or id) to a lab_test_catalog id by EXACT match.
 * Returns null when the value is empty or no catalog row matches — planned labs
 * keep their free-text test_name in that case (we do NOT auto-promote speculative
 * future-visit labs into the catalog). Case-insensitive on name.
 */
function lab_catalog_id_by_name($nameOrId): ?int
{
    if (is_numeric($nameOrId)) {
        $r = db()->prepare('SELECT id FROM ncd_lab_test_catalog WHERE id = :i LIMIT 1');
        $r->execute(['i' => (int) $nameOrId]);
        $id = $r->fetchColumn();
        if ($id) { return (int) $id; }
    }
    $name = trim((string) $nameOrId);
    if ($name === '') { return null; }
    $byName = db()->prepare('SELECT id FROM ncd_lab_test_catalog WHERE name = :n LIMIT 1');
    $byName->execute(['n' => $name]);
    $id = $byName->fetchColumn();
    return $id ? (int) $id : null;
}

/** True when a column exists on a table (cached per-request). */
function column_exists(string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) { return $cache[$key]; }
    $stmt = db()->prepare(
        'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c LIMIT 1'
    );
    $stmt->execute(['t' => $table, 'c' => $column]);
    return $cache[$key] = (bool) $stmt->fetchColumn();
}

/** Weekday indexes (0=Sun..6=Sat) the clinic operates, from app_settings.schedule_days. */
function facility_working_days(): array
{
    static $days = null;
    if ($days !== null) { return $days; }
    $rows = run_select("SELECT setting_value FROM ncd_app_settings WHERE setting_key = 'schedule_days' LIMIT 1");
    $raw = $rows[0]['setting_value'] ?? '';
    if (trim((string) $raw) === '') { $raw = '1,2,3,4,5'; }
    $days = array_values(array_filter(array_map('intval', explode(',', (string) $raw)), fn($d) => $d >= 0 && $d <= 6));
    if (!$days) { $days = [1, 2, 3, 4, 5]; }
    return $days;
}

/**
 * Reason the clinic is closed on $date (Y-m-d), or null when it is open.
 * Considers configured working days + facility_off_periods (one-off ranges and
 * recurring monthly day-ranges). Public holidays are not enforced here because
 * their concrete dates are not stored in the database.
 */
function facility_closure_reason(string $date): ?string
{
    $ts = strtotime($date);
    if ($ts === false) { return null; }
    if (!in_array((int) date('w', $ts), facility_working_days(), true)) {
        return 'Non-working day (' . date('l', $ts) . ')';
    }
    if (table_exists('ncd_facility_off_periods')) {
        $dom = (int) date('j', $ts);
        $rows = run_select(
            "SELECT label FROM ncd_facility_off_periods
              WHERE is_active = 1
                AND ( (period_type = 'once' AND :d BETWEEN start_date AND end_date)
                   OR (period_type = 'monthly' AND (
                          (month_day_start <= month_day_end AND :da BETWEEN month_day_start AND month_day_end)
                       OR (month_day_start >  month_day_end AND (:db >= month_day_start OR :dc <= month_day_end))
                   )) )
              ORDER BY period_type LIMIT 1",
            ['d' => $date, 'da' => $dom, 'db' => $dom, 'dc' => $dom]
        );
        if (!empty($rows)) { return ($rows[0]['label'] ?? '') !== '' ? $rows[0]['label'] : 'Closure'; }
    }
    if (table_exists('ncd_facility_holidays')) {
        $rows = run_select(
            "SELECT name FROM ncd_facility_holidays WHERE is_observed = 1 AND holiday_date = :d LIMIT 1",
            ['d' => $date]
        );
        if (!empty($rows)) { return ($rows[0]['name'] ?? '') !== '' ? $rows[0]['name'] : 'Public holiday'; }
    }
    return null;
}

function ncd_normalize_sex_label($value): string
{
    $s = strtolower(trim((string) $value));
    if (in_array($s, ['1', 'm', 'male'], true)) { return 'Male'; }
    if (in_array($s, ['2', 'f', 'female'], true)) { return 'Female'; }
    if ($s === 'other') { return 'Other'; }
    return 'Unknown';
}

function patient_code_from_body(array $body): ?string
{
    $code = $body['patient_code'] ?? $body['patientCode'] ?? null;
    if (!is_string($code)) {
        return null;
    }

    $code = trim($code);
    return $code === '' ? null : $code;
}

function resolve_patient_id(array $body): ?int
{
    if (isset($body['patient_id']) && $body['patient_id'] !== '' && is_numeric($body['patient_id'])) {
        return (int) $body['patient_id'];
    }

    $code = patient_code_from_body($body);
    if (!$code) {
        return null;
    }

    $altCode = preg_match('/^\d+$/', $code) ? ('MS-' . $code) : preg_replace('/^MS-/i', '', $code);
    
    // Resolve against the local DB
    $rows = run_select(
        'SELECT id FROM ncd_patients WHERE patient_code = :code OR patient_code = :alt_code LIMIT 1',
        ['code' => $code, 'alt_code' => $altCode]
    );
    if (isset($rows[0]['id'])) {
        return (int) $rows[0]['id'];
    }

    // Auto-sync missing patient from Medisoft
    $medisoft_id = (int) preg_replace('/^MS-/i', '', $altCode);
    if ($medisoft_id > 0) {
        $ms = run_select("SELECT * FROM " . MEDISOFT_DB . ".view_ncd_clients WHERE patient_id = :mid", ['mid' => $medisoft_id]);
        if (!empty($ms[0])) {
            $m = $ms[0];
            $mpRows = run_select("SELECT sex FROM " . MEDISOFT_DB . ".patients WHERE patient_id = :mid LIMIT 1", ['mid' => $medisoft_id]);
            $m['sex'] = $mpRows[0]['sex'] ?? ($m['sex'] ?? null);
            $pdo = db();
            $stmt = $pdo->prepare("INSERT INTO ncd_patients (patient_code, full_name, sex, date_of_birth, phone, medisoft_patient_id, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([
                $altCode,
                $m['name'] ?? '',
                ncd_normalize_sex_label($m['sex'] ?? ($m['gender'] ?? '')),
                $m['date_of_birth'] ?? null,
                $m['phone'] ?? '',
                $medisoft_id
            ]);
            return (int) $pdo->lastInsertId();
        }
    }

    return null;
}

function query_patient_id(): int
{
    $id = query_param('patient_id');
    $code = query_param('patient_code');

    // If they provided a raw number as patient_id, trust it.
    if ($id && is_numeric($id)) {
        return (int) $id;
    }
    
    // If it's literally MS-something, it's definitely a code.
    if ($id && preg_match('/^MS-\d+$/i', $id)) {
        $code = $id;
        $id = null;
    }

    $resolved = resolve_patient_id(['patient_code' => $code]);
    if (!$resolved) {
        json_error('patient_id or patient_code is required', 422);
    }

    return $resolved;
}

function not_connected_fallback(string $resource, string $reason = ''): void
{
    json_response([
        'ok' => true,
        'source' => 'empty-backend-placeholder',
        'resource' => $resource,
        'data' => [],
        /* 2026-09-30: the reason travels with the placeholder, so a screen that refuses
           to paint a degraded answer (the facility dashboard) can say what failed and
           how to fix it instead of pointing the user at a server log. */
        'reason' => mb_substr($reason, 0, 400),
        'message' => 'Database connection or data is not available yet. The static frontend demo remains functional via assets/js/data.js.',
    ]);
}

/**
 * Decide how a caught DB error should be reported.
 *
 * Reads (GET) degrade gracefully to the static-demo fallback when the database
 * is unreachable. Writes (POST/PATCH/DELETE) must NEVER pretend to succeed — a
 * swallowed write error makes the UI show "Saved" while nothing was persisted
 * (e.g. an INSERT against a table missing a column). Those surface as real
 * errors so the client can react.
 */
function report_db_error(PDOException $e, string $resource): void
{
    error_log('[' . $resource . '] PDO error: ' . $e->getMessage());

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        not_connected_fallback($resource, $e->getMessage()); // reads degrade to demo data
    }

    // A genuine connection failure → 503; anything else (bad column, constraint,
    // etc.) → 422 with the driver message so the failure is visible while debugging.
    $connErrors = ['2002', '2003', '2005', '1045', '1044', '1049'];
    $code = (string) $e->getCode();
    $msg = strtolower($e->getMessage());
    $isConn = in_array($code, $connErrors, true)
        || str_contains($msg, 'connection refused')
        || str_contains($msg, 'could not find driver')
        || str_contains($msg, 'access denied')
        || str_contains($msg, 'unknown database')
        || str_contains($msg, 'server has gone away')
        || str_contains($msg, 'no route to host')
        || str_contains($msg, 'getaddrinfo')
        || str_contains($msg, 'name or service not known');
    json_error(
        $isConn ? 'Database unavailable' : ('Could not save ' . $resource . ': ' . $e->getMessage()),
        $isConn ? 503 : 422,
        ['resource' => $resource, 'sqlstate' => (string) $e->getCode()]
    );
}

function safe_endpoint(callable $callback, string $resource): void
{
    ncd_run_endpoint(static function () use ($callback): void { require_auth(); $callback(); }, $resource);
}

/**
 * Run an endpoint; when a database error turns out to be something the module can
 * fix by itself, fix it and - for a read - run the request once more, so the
 * screen gets its data and the user never sees the problem (2026-09-23):
 *   - a Medisoft NCD view that exists but cannot run on this server (its DEFINER
 *     account is missing, it points at another database name) - usual after
 *     copying a database from Windows to Ubuntu -, or one that is missing;
 *   - a module table (ncd_...) that is missing: re-created from migration 001.
 * A write is never run twice (it may have changed something before it failed);
 * its cause is still fixed, for the next attempt.
 */
function ncd_run_endpoint(callable $run, string $resource): void
{
    try {
        $run();
    } catch (PDOException $e) {
        /* also retry when something else in this request already fixed a view (the
           enrolment sync does, and columns read before that were stale) */
        $healedBefore = !empty($GLOBALS['ncd_healed_in_request']);
        $healed = ncd_try_self_heal($e, $resource) || $healedBefore;
        /* A write is retried only for the foreign key to the old users table, and
           only when the failed save was entirely rolled back and nothing was
           committed earlier in this request (with_transaction tracks both) - so
           a retry can never save anything twice. */
        $writeSafe = !empty($GLOBALS['ncd_heal_write_safe']) && !empty($GLOBALS['ncd_tx_rolled_back'])
                     && empty($GLOBALS['ncd_tx_committed']) && !db()->inTransaction();
        if ($healed && (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' || $writeSafe)) {
            $GLOBALS['ncd_heal_write_safe'] = false;
            $GLOBALS['ncd_healed_in_request'] = false;   // one retry only
            table_columns('', '', true);
            if (ob_get_level() > 0) { ob_clean(); }   // nothing of the failed attempt reaches the answer
            try { $run(); return; }
            catch (PDOException $e2) { report_db_error($e2, $resource); }
            catch (Throwable $e2) { report_crash($e2, $resource); }
        }
        report_db_error($e, $resource);
    } catch (Throwable $e) {
        report_crash($e, $resource);
    }
}

/** Fix what this database error points at, once per request; true when something was fixed. */
function ncd_try_self_heal(PDOException $e, string $resource): bool
{
    static $tried = false;
    if ($tried) { return false; }
    $tried = true;
    try {
        require_once __DIR__ . '/host_views.php';
        $fixed = [];
        if (ncd_is_host_view_error($e)) {
            foreach (ncd_host_views_repair(db()) as $v => $r) { if ($r['state'] === 'repaired') { $fixed[] = $v . ' repaired'; } }
            foreach (ncd_host_views_create(db())['views'] as $v => $r) { if ($r['state'] === 'created') { $fixed[] = $v . ' created'; } }
        } elseif ((int) ($e->errorInfo[1] ?? 0) === 1452 && stripos($e->getMessage(), 'ncd_legacy_users') !== false) {
            // a foreign key to the OLD module's users: drop it (see ncd_ai_drop_legacy_user_fks)
            require_once __DIR__ . '/auto_install.php';
            foreach (ncd_ai_drop_legacy_user_fks(db()) as $fk) { $fixed[] = 'foreign key ' . $fk . ' dropped'; }
            if ($fixed) { $GLOBALS['ncd_heal_write_safe'] = true; }
        } elseif (($t = ncd_is_module_table_error($e)) !== null) {
            require_once __DIR__ . '/auto_install.php';
            $r = ncd_ai_tables_heal(ncd_pdo(), true);
            if ($r === 'healed') { $fixed[] = 'module schema healed (' . $t . ' was missing)'; }
        }
        if ($fixed) {
            $GLOBALS['ncd_healed_in_request'] = true;
            table_columns('', '', true);   // column lists read before the fix are stale
            error_log('[' . $resource . '] self-heal: ' . implode(', ', $fixed) . ' - request retried');
        }
        return (bool) $fixed;
    } catch (Throwable $t) {
        error_log('[' . $resource . '] self-heal failed: ' . $t->getMessage());
        return false;
    }
}

/** @deprecated kept for callers written before ncd_try_self_heal() */
function ncd_try_view_repair(PDOException $e, string $resource): bool { return ncd_try_self_heal($e, $resource); }

/**
 * Anything that is not a PDO error (a mysqli_sql_exception - PHP 8.1+ throws them
 * by default -, a TypeError, a missing function). Always logged with file and
 * line. A read then degrades to the empty placeholder (200) like a failed query,
 * so no screen shows an error; a write answers 500 in JSON with the reason, so
 * the browser knows it was NOT saved.
 */
function report_crash(Throwable $e, string $resource): void
{
    error_log('[' . $resource . '] ' . get_class($e) . ': ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        not_connected_fallback($resource, get_class($e) . ': ' . $e->getMessage());   // reads degrade quietly, exactly like a failed query
    }
    json_error(
        'Server error in ' . $resource . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
        500,
        ['resource' => $resource, 'kind' => get_class($e), 'php' => PHP_VERSION]
    );
}

/**
 * Like safe_endpoint but restricts to specific roles (when auth enabled).
 */
function protected_endpoint(callable $callback, string $resource, array $roles): void
{
    ncd_run_endpoint(static function () use ($callback, $roles): void { require_role($roles); $callback(); }, $resource);
}

/**
 * Run a unit of work inside a transaction. Rolls back on any exception.
 */
function with_transaction(callable $work)
{
    $pdo = db();
    $inTransaction = $pdo->inTransaction();
    if (!$inTransaction) {
        $pdo->beginTransaction();
    }
    try {
        $result = $work($pdo);
        if (!$inTransaction) {
            $pdo->commit();
            $GLOBALS['ncd_tx_committed'] = true;    // see ncd_run_endpoint: never retry a write after a commit
        }
        return $result;
    } catch (Throwable $e) {
        if (!$inTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
            $GLOBALS['ncd_tx_rolled_back'] = true;
        }
        throw $e;
    }
}

/**
 * Append a row to audit_log. Never throws (audit must not break the request).
 */
function audit(string $action, ?string $entityType = null, ?int $entityId = null, ?int $patientId = null, array $metadata = []): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO ncd_audit_log (user_id, patient_id, action, entity_type, entity_id, metadata, created_at)
             VALUES (:user_id, :patient_id, :action, :entity_type, :entity_id, :metadata, NOW())'
        );
        $stmt->execute([
            'user_id' => function_exists('current_user_id') ? current_user_id() : null,
            'patient_id' => $patientId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata' => $metadata ? json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null,
        ]);
    } catch (Throwable $e) {
        error_log('audit failed: ' . $e->getMessage());
    }
}

/* ===========================================================================
   Server-side validation helpers
   =========================================================================== */

/** Ensure a value is one of an allowed set (else 422). */
function validate_enum(array $body, string $field, array $allowed, bool $required = false): void
{
    if (!array_key_exists($field, $body) || $body[$field] === null || $body[$field] === '') {
        if ($required) {
            json_error($field . ' is required', 422);
        }
        return;
    }
    if (!in_array($body[$field], $allowed, true)) {
        json_error('Invalid value for ' . $field, 422, ['allowed' => $allowed]);
    }
}

/** Ensure a numeric value sits within an inclusive range (else 422). */
function validate_range(array $body, string $field, float $min, float $max): void
{
    if (!array_key_exists($field, $body) || $body[$field] === null || $body[$field] === '') {
        return; // optional; presence checked separately
    }
    if (!is_numeric($body[$field])) {
        json_error($field . ' must be numeric', 422);
    }
    $v = (float) $body[$field];
    if ($v < $min || $v > $max) {
        json_error($field . ' out of range', 422, ['min' => $min, 'max' => $max]);
    }
}

/** Ensure a value is a valid Y-m-d date (else 422). */
function validate_date(array $body, string $field, bool $required = false): void
{
    if (!array_key_exists($field, $body) || $body[$field] === null || $body[$field] === '') {
        if ($required) {
            json_error($field . ' is required', 422);
        }
        return;
    }
    $d = DateTime::createFromFormat('Y-m-d', (string) $body[$field]);
    if (!$d || $d->format('Y-m-d') !== $body[$field]) {
        json_error($field . ' must be a valid date (YYYY-MM-DD)', 422);
    }
}

require_once __DIR__ . '/auth.php';
/**
 * Web root of the Medisoft install this module lives inside, as a URL path
 * (no trailing slash). hearts360 is deployed as a subfolder of Medisoft
 * (hie/medisoft/hearts360), so the default is simply the parent of the
 * module's own URL directory. Override with MEDISOFT_WEB_ROOT in .env if a
 * site ever lays things out differently. Added 2026-09-22 when the module
 * moved under medisoft/ - replaces hardcoded '/hie/medisoft' URLs.
 */
function medisoft_web_root(): string
{
    $env = getenv('MEDISOFT_WEB_ROOT');
    if ($env !== false && $env !== '') { return rtrim($env, '/'); }
    $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    // .../hearts360/api/x.php or .../hearts360/x.php -> everything before /hearts360/
    if (preg_match('#^(.*)/hearts360(/|$)#', $script, $m)) { return $m[1] === '' ? '' : $m[1]; }
    return dirname(dirname($script));
}

// Local snapshot of Medisoft's NCD vitals (performance plan step 2). Guarded so a
// partial deployment without the file still boots; readers fall back to the view.
if (is_file(__DIR__ . '/ms_vitals.php')) { require_once __DIR__ . '/ms_vitals.php'; }
if (is_file(__DIR__ . '/cohort_rules.php')) { require_once __DIR__ . '/cohort_rules.php'; }
