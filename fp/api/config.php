<?php
/* =============================================================================
   Medisoft FP API - shared config & helpers (integrated mode)
   -----------------------------------------------------------------------------
   Binds to the SAME database Medisoft uses: link.php (../../link.php) defines
   DB_HOST / DB_USER / DB_PASS / DB_NAME (zaza_445) and opens $dbh (PDO).
   This file never carries its own credentials.

   Session: attaches to the Medisoft PHP session so writes can be attributed
   to the logged-in user ($_SESSION['user_id'] / $_SESSION['name']).
   ============================================================================= */

declare(strict_types=1);

/* Buffering starts BEFORE link.php and session_start(), because a warning from
   either of those would otherwise be printed where nothing can catch it. See
   the long note under the headers below for why this matters. */
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');
error_reporting(E_ALL);
if (!headers_sent()) { ob_start(); }

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}

require_once __DIR__ . '/../../link.php';       /* DB_* constants + $dbh (PDO) */
require_once __DIR__ . '/site-constants.php';   /* FP_SERVICE_ID, FP_PRICE_COLUMN_MAP */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

/* -----------------------------------------------------------------------------
   NOTHING MAY BE PRINTED BEFORE THE JSON.
   -----------------------------------------------------------------------------
   Every endpoint here answers a fetch() that parses the body as JSON, so a
   single stray byte in front of it makes the whole response unreadable - and
   PHP is happy to print one. This module has been bitten twice: a fatal in
   diagnoses.php, and a "Constant FP_MATRIX_TO_METHOD already defined" WARNING
   in billing.php, which returned HTTP 200 with a perfectly good payload the
   browser could not parse because a warning sat in front of it.

   Two guards, both cheap:

   1. Warnings and notices are LOGGED, never displayed. They are still real -
      the PHP error log keeps them - but they no longer corrupt a response. In
      XAMPP, display_errors is on by default, which is why this must be set
      here rather than assumed from php.ini.

   2. An output buffer opened here is discarded by json_ok() / json_error()
      immediately before the JSON is written, so anything printed by accident
      (a debug echo, a warning that slips past the setting, stray whitespace
      after a closing tag in an included file) is thrown away rather than
      prefixed to the body.

   A FATAL error still ends the request without reaching json_ok(); the
   shutdown handler below turns that into a JSON error too, so the client sees
   a message instead of an HTML crash page. */
/** Throw away anything printed before the JSON. */
function fp_discard_stray_output(): void {
    while (ob_get_level() > 0) { @ob_end_clean(); }
}

register_shutdown_function(function (): void {
    $e = error_get_last();
    if (!$e || !in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) return;
    fp_discard_stray_output();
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
    fp_discard_stray_output();
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $code = 400): never {
    fp_discard_stray_output();
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function request_body(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    if (!is_array($data)) json_error('Invalid JSON body');
    return $data;
}

function require_method(string $method): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
        json_error('Method not allowed', 405);
    }
}

/* Validate "YYYY-MM" reporting-month strings */
function month_param(string $key = 'month'): string {
    $m = $_GET[$key] ?? date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $m)) json_error('Bad month format, expected YYYY-MM');
    return $m;
}

/* Validate "YYYY-MM-DD" date strings */
function date_param(string $key, ?string $default = null): ?string {
    $d = $_GET[$key] ?? $default;
    if ($d === null) return null;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) json_error('Bad date format, expected YYYY-MM-DD');
    return $d;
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

/* ---- session guard (T5.3) --------------------------------------------------
   Every FP endpoint requires a signed-in Medisoft session; patient data is
   never served to an anonymous request. session.php is the one exception -
   the front-end calls it to LEARN the login state, so it must answer without
   one (it returns nulls). The 401 body carries code:'auth' so the front-end
   can show its sign-in overlay instead of a generic error toast. */
$FP_NO_AUTH = ['session.php'];
if (!in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), $FP_NO_AUTH, true)
    && current_provider_id() === null) {
    fp_discard_stray_output();   /* the 401 must be parseable too */
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not signed in to Medisoft', 'code' => 'auth'],
        JSON_UNESCAPED_UNICODE);
    exit;
}

/* Release the session lock NOW. PHP holds an exclusive flock() on the session
   file for the whole request by default, so the worklist's five parallel API
   calls (kpis/postpartum/upcoming/missed/stock) would otherwise queue behind
   each other - each one waiting seconds while the previous holds the lock.
   Everything the API needs (user_id, name, post) is already in $_SESSION and
   stays readable in memory after the close; the idle-timer refresh already
   happened in link.php before this point. Nothing below writes the session. */
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

/* ---- role rules (Phase 6, "simple clinical rule") --------------------------
   $_SESSION['post'] comes from the Medisoft users table:
     full access  : nurse, midwife, doctor, admin, titulaire
     stock only   : pharmacist (stock endpoint + the worklist stock view)
     reports only : manager, accountant (HMIS numbers)
     anyone else  : no FP access
   403 carries code:'role' so the front-end can explain rather than error. */
function fp_role(): string {
    $post = strtolower(trim((string)($_SESSION['post'] ?? '')));
    if (in_array($post, ['nurse', 'midwife', 'doctor', 'admin', 'titulaire'], true)) return 'full';
    if ($post === 'pharmacist') return 'stock';
    if (in_array($post, ['manager', 'accountant'], true)) return 'reports';
    return 'none';
}

(function (): void {
    $role = fp_role();
    if ($role === 'full') return;

    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($script === 'session.php') return;

    $allowed = false;
    if ($role === 'stock') {
        $allowed = $script === 'stock.php'
                || ($script === 'worklist.php' && ($_GET['view'] ?? '') === 'stock');
    } elseif ($role === 'reports') {
        $allowed = $script === 'hmis.php'
                || $script === 'hiv-positive.php'
                || ($script === 'worklist.php' && ($_GET['view'] ?? '') === 'kpis');
    }
    if ($allowed) return;

    http_response_code(403);
    echo json_encode([
        'ok' => false,
        'error' => 'Your Medisoft account (' . ($_SESSION['post'] ?? 'no post') . ') does not have access to this part of the FP module',
        'code' => 'role',
    ], JSON_UNESCAPED_UNICODE);
    exit;
})();

/* =============================================================================
   Insurance -> price column (SINGLE SOURCE OF TRUTH for the whole module)
   -----------------------------------------------------------------------------
   IMPORTANT, and easy to get wrong: `patients.insurance_id` is NOT a foreign
   key into `insurances`. It points at `insurance_patients.id`, the row that
   carries the insurance PLUS the member category / co-payment percentage
   (e.g. MUSA categorie 1|2|3, RSSB 10|15|20 %). The host resolves it in two
   hops - the reception header, the consultation screen and the cashier all do

       patients.insurance_id -> insurance_patients.id
                             -> insurance_patients.insu_id -> insurances.id

   and then price acts by that final insurances.id (app/models/Consult.php
   getPriceColumn()). Joining patients.insurance_id straight to insurances
   silently prices every line in the wrong column - for a MUSA member it
   returned the PRIVE tariff (2.5x the real price).

   Price columns: ta = MUSA, tb = RSSB, tc = MMI, td = private insurers,
   te = cash / private. Mirrors getPriceColumn(); change both together.
   ============================================================================= */
/* The map itself, plus FP_SERVICE_ID, live in api/site-constants.php so that
   db/selftest.php can read the same values and assert this centre still matches
   the seeded base. Required at the top of this file. */

/**
 * The patient's insurance as the HOST sees it.
 * Returns: id (insurances.id or null), name, priceColumn, categorie, percentage.
 * Falls back to treating patients.insurance_id as an insurances.id when no
 * insurance_patients row matches, so a differently-seeded site still prices.
 */
function fp_insurance_for_patient(PDO $pdo, int $patientId): array {
    $st = $pdo->prepare(
        "SELECT p.insurance_id AS raw_id,
                ip.insu_id     AS insu_id,
                ip.categorie   AS categorie,
                ip.percentage  AS percentage,
                i.insurance    AS via_ip,
                d.insurance    AS direct
         FROM patients p
         LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
         LEFT JOIN insurances i          ON i.id  = ip.insu_id
         LEFT JOIN insurances d          ON d.id  = p.insurance_id
         WHERE p.patient_id = ? LIMIT 1");
    $st->execute([$patientId]);
    $row = $st->fetch();
    if (!$row) return ['id' => null, 'name' => 'No insurance (private)', 'priceColumn' => 'td',
                       'categorie' => null, 'percentage' => null];

    if ($row['insu_id'] !== null && $row['insu_id'] !== '') {
        $id   = (int)$row['insu_id'];
        $name = (string)($row['via_ip'] ?: 'Insurance #' . $id);
        $cat  = ($row['categorie'] !== null && (int)$row['categorie'] > 0) ? (int)$row['categorie'] : null;
        $pct  = ($row['percentage'] !== null && (float)$row['percentage'] > 0) ? (float)$row['percentage'] : null;
    } elseif ($row['raw_id'] !== null && $row['raw_id'] !== '' && $row['direct'] !== null) {
        $id = (int)$row['raw_id']; $name = (string)$row['direct']; $cat = null; $pct = null;
    } else {
        return ['id' => null, 'name' => 'No insurance (private)', 'priceColumn' => 'td',
                'categorie' => null, 'percentage' => null];
    }
    return ['id' => $id, 'name' => $name, 'priceColumn' => FP_PRICE_COLUMN_MAP[$id] ?? 'td',
            'categorie' => $cat, 'percentage' => $pct];
}

/** Insurance label for display: "MUSA (cat 3)" / "RSSB (15%)" / "PRIVE". */
function fp_insurance_label(array $insu): string {
    $l = $insu['name'];
    if (!empty($insu['categorie'])) $l .= ' (cat ' . $insu['categorie'] . ')';
    elseif (!empty($insu['percentage'])) $l .= ' (' . rtrim(rtrim(number_format((float)$insu['percentage'], 2, '.', ''), '0'), '.') . '%)';
    return $l;
}

/* ---- method products -------------------------------------------------------
   The HMIS Family Planning table (form XVIII, version 2025_02) reports three
   method families at PRODUCT level: injectables split into Depo-Provera /
   DMPA-SC / Noristerat, implants into Implanon NXT / Jadelle, condoms into
   male / female. The eligibility matrix only knows the family, so the
   consultation asks for the product separately (form field `method-product`)
   and this is the one list of what it may hold. Mirrored in data.js
   (FP_REF.products) for the select and the on-screen report - change both. */
const FP_METHOD_PRODUCTS = [
    'inj' => ['depo' => 'Depo-Provera', 'dmpasc' => 'DMPA-SC (Sayana Press)', 'nor' => 'Noristerat'],
    'imp' => ['implanon' => 'Implanon NXT', 'jadelle' => 'Jadelle'],
    'bar' => ['male' => 'Male condoms', 'female' => 'Female condoms'],
];

/* The consultation's method selects use the eligibility-matrix columns
   (pc, pp, inj, ...), while fp_methods - which fp_consultations.chosen_method,
   .method_offered and fp_enrollments.current_method all reference by foreign
   key - keys the 7 canonical families (pill, inject, ...). Both consultations.php
   (on completion) and clients.php (the immediate method PATCH) have to make the
   same translation, so the maps live here rather than in either of them: two
   copies of this table drifting apart would put two different methods on the
   same client's record. */
const FP_MATRIX_TO_METHOD = [
    'pc'  => 'pill',    'pp'   => 'pill',    'inj' => 'inject',
    'imp' => 'implant', 'cu'   => 'iud',     'lng' => 'iud',
    'mao' => 'natural', 'mama' => 'natural', 'col' => 'natural',
    'bar' => 'condom',  'ccv'  => 'perm',
];
const FP_MATRIX_LABELS = [
    'pc'   => 'Combined Pills',  'pp'  => 'Progestin-only Pills',
    'inj'  => 'Injectables',     'imp' => 'Implants',
    'cu'   => 'Copper IUD',      'lng' => 'Hormonal IUD (LNG)',
    'mao'  => 'Observation method',
    'mama' => 'Lactational Amenorrhea method (LAM)',
    'col'  => 'CycleBeads / Standard Days Method',
    'bar'  => 'Barrier methods', 'ccv' => 'Vasectomy / Tubal ligation',
];

/** Matrix key -> canonical fp_methods.method_key, or null if unknown. */
function fp_canonical_method(?string $matrixKey): ?string {
    $k = trim((string)$matrixKey);
    return $k !== '' && isset(FP_MATRIX_TO_METHOD[$k]) ? FP_MATRIX_TO_METHOD[$k] : null;
}

/** Readable label for a matrix key, with the product appended when there is one. */
function fp_method_label(?string $matrixKey, ?string $product = null): ?string {
    $k = trim((string)$matrixKey);
    if ($k === '' || !isset(FP_MATRIX_LABELS[$k])) return null;
    $label = FP_MATRIX_LABELS[$k];
    $p = trim((string)$product);
    if ($p !== '' && isset(FP_METHOD_PRODUCTS[$k][$p])) $label .= ' - ' . FP_METHOD_PRODUCTS[$k][$p];
    return $label;
}

/**
 * Does a column exist on a table?
 *
 * Columns added by a migration cannot be assumed: a centre that has not run
 * `db/migrate.php?action=up` yet is still a working installation, and an
 * endpoint that blindly writes a missing column throws "Unknown column", which
 * for clients.php would take the WORKING fields down with it - picking an
 * education level would start failing because a partner column is absent.
 *
 * Cached per request; information_schema is not free.
 */
function fp_table_has_column(string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (isset($cache[$key])) return $cache[$key];
    try {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $st->execute([$table, $column]);
        $cache[$key] = (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) {
        $cache[$key] = false;
    }
    return $cache[$key];
}

/* ---- shared mappers ---- */

/**
 * Registry status of an FP enrollment.
 *
 * fp_enrollments.status only ever holds a state a human sets: 'Active' on
 * enrollment, 'Discharged' when a client is phased out, transferred out or
 * lost to follow-up. 'Overdue' is NOT stored - it is purely a function of
 * today's date against the next appointment, so persisting it would need a
 * nightly job and would silently go stale the first day nobody ran it.
 * Every endpoint that reports a client's status derives it through here, so
 * the FP List, the peek drawer and the worklist can never disagree.
 *
 * Discharged always wins: a discharged client is not "overdue", she is out
 * of the register.
 *
 * @param string|null $stored     fp_enrollments.status
 * @param string|null $nextVisit  fp_enrollments.next_visit (Y-m-d) or null
 */
function fp_enrollment_status(?string $stored, ?string $nextVisit): string {
    $stored = trim((string)$stored) ?: 'Active';
    if ($stored === 'Discharged') return 'Discharged';
    $next = trim((string)$nextVisit);
    /* MySQL zero-dates and blanks are "no appointment", not "long overdue". */
    if ($next !== '' && $next > '1970-01-01' && $next < date('Y-m-d')) return 'Overdue';
    return 'Active';
}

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
        return ($years > 0 && $years < 130) ? $years : null;
    }
    return null;
}

/** Display name from a patients row. */
function patient_name(array $p): string {
    $n = trim(($p['given_name'] ?? '') . ' ' . ($p['family_name'] ?? ''));
    if ($n !== '') return $n;
    return trim((string)($p['beneficiary'] ?? '')) ?: ('Patient #' . ($p['patient_id'] ?? '?'));
}
