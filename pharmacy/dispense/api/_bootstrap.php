<?php
/**
 * Pharmacy > Dispensing: shared API bootstrap.
 *
 * Every endpoint starts with:  require __DIR__ . '/_bootstrap.php';
 *   - session guard (401 JSON) on the host's $_SESSION['valid_user'];
 *   - database through the host's link.php ($dbh PDO); no credentials here, no database name;
 *   - helpers: ok/fail/param, patient identity (name, age, insurance label through the
 *     insurance_patients → insurances chain), the payment rule, role gate.
 *
 * Host tables read: patients, insurance_patients, insurances, orders, products, consommables,
 * posologies, diag_client, diags, users, services, address.
 * Host tables written (only by dispense.php, the same statements the legacy pointage ran):
 * orders.quantity / orders.done, products.qtty, consommables.qtty.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function ok($data = null, $extra = []) { echo json_encode(array_merge(['ok' => true, 'data' => $data], $extra), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function fail($msg, $http = 400, $extra = []) { http_response_code($http); echo json_encode(array_merge(['ok' => false, 'error' => $msg], $extra), JSON_UNESCAPED_UNICODE); exit; }
function body() { static $b = null; if ($b === null) { $raw = file_get_contents('php://input'); $j = $raw ? json_decode($raw, true) : null; $b = array_merge($_GET, is_array($j) ? $j : $_POST); } return $b; }
function param($k, $default = null) { $b = body(); return array_key_exists($k, $b) ? $b[$k] : $default; }
function is_ymd($s) { return is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) === 1; }
/* any uncaught error still answers JSON (a host-schema difference must read as a message, never as "Bad JSON") */
set_exception_handler(function ($e) { if (ob_get_level()) ob_end_clean(); fail('Something went wrong on the server: ' . $e->getMessage(), 500, ['code' => 'server']); });
/* which columns a host table really has on this site (schemas differ between centres) */
function table_columns(PDO $pdo, $table) {
    static $cache = [];
    if (!isset($cache[$table])) {
        $st = $pdo->prepare('SELECT COLUMN_NAME AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?');
        $st->execute([$table]);
        $cache[$table] = array_map('strtolower', array_column($st->fetchAll(), 'c'));
    }
    return $cache[$table];
}

if (empty($_SESSION['valid_user'])) fail('Not logged in', 401, ['code' => 'auth']);

ob_start(); require_once __DIR__ . '/../../../link.php'; ob_end_clean();
if (!isset($dbh) || !($dbh instanceof PDO)) fail('Database connection failed', 500);
$pdo = $dbh;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$ME = [
    'id'   => isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0,
    'name' => isset($_SESSION['name']) ? $_SESSION['name'] : '',
    'role' => isset($_SESSION['post']) ? trim((string) $_SESSION['post']) : '',
];
/* Nothing here writes to the session, so let go of the session file now. PHP keeps that file locked for
   the whole request, which makes every other call from the same browser wait its turn; releasing it lets
   the page load its panels side by side. auth.php does not use this bootstrap and keeps its own session. */
/* Touch the session so its file keeps a fresh timestamp. PHP only rewrites a session file when the data
   changed, and its garbage collector deletes files older than session.gc_maxlifetime by that timestamp, so a
   page that only reads the session (which is all this module does) can be logged out in the middle of a shift.
   One small write per call avoids that, and the lock is still released immediately afterwards. */
$_SESSION['_seen'] = time();
session_write_close();

/* Who may dispense: the same list the legacy screen showed the "Pointage de distribution" button to.
   Everyone else logged in can look. Mirrored in module.js (DISPENSE_ROLES). */
const DISPENSE_ROLES = ['pharmacist', 'nurse', 'accountant', 'titulaire', 'admin', 'Verification', 'manager'];
function can_dispense() { global $ME; return in_array($ME['role'], DISPENSE_ROLES, true); }
function require_dispenser() { if (!can_dispense()) fail('Your role is not allowed to dispense', 403, ['code' => 'role']); }

/* Item 288 is excluded from the waiting list and the payment rule by the host (lib/section/inservice.php,
   pharmacy/php/manage_pointage.php). Kept as one constant so the exclusion is visible. */
const EXCLUDED_ITEM = '288';

/* Payment rule (host inservice.php paid()): a visit is unpaid when it still has a patient-paid line
   (insured = 0) whose status is not 1. Returns the count of such lines. */
function unpaid_lines(PDO $pdo, $client, $date, $insurance = null) {
    /* 28 Sep 2026: a PRIVE patient pays every line, but the host writes those lines with
       insured = 1, so the host rule called a private visit "paid" before any receipt existed
       (seen live: PRIVE woman dispensed with no receipt while the laboratory said "not paid").
       For PRIVE, any unsettled line counts. */
    $private = $insurance !== null && strtoupper((string) $insurance) === 'PRIVE';
    $st = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE client_id = ? AND date = ? AND item <> ? AND status <> \'1\' AND (insured = 0 OR ?) AND unityp <> 0 AND deleted = 0');
    $st->execute([(string) $client, $date, EXCLUDED_ITEM, $private ? 1 : 0]);
    return (int) $st->fetchColumn();
}

/* Patient identity through the correct insurance chain.
   Rows already fetched in this request are kept, so a list of patients costs one query, not one each. */
const PATIENT_SELECT = 'SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary, p.age, p.sex, p.tel, p.famille, p.insurance_code, p.insurance_id,
                               ip.categorie, ip.percentage, i.id AS insu_id, i.insurance
                        FROM patients p
                        LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
                        LEFT JOIN insurances i ON i.id = ip.insu_id
                        WHERE p.patient_id ';
function &patient_cache() { static $c = []; return $c; }
/* Load a whole list of patients in one go (in blocks, so the statement stays a sane size). */
function prefetch_patients(PDO $pdo, array $clients) {
    $cache = &patient_cache();
    $todo = [];
    foreach ($clients as $c) { $c = (string) $c; if ($c !== '' && !array_key_exists($c, $cache)) $todo[$c] = true; }
    $todo = array_keys($todo);
    foreach (array_chunk($todo, 300) as $block) {
        $in = implode(',', array_fill(0, count($block), '?'));
        $st = $pdo->prepare(PATIENT_SELECT . 'IN (' . $in . ')');
        $st->execute($block);
        foreach ($st->fetchAll() as $row) $cache[(string) $row['patient_id']] = shape_patient($row);
        foreach ($block as $c) if (!array_key_exists($c, $cache)) $cache[$c] = null;   // unknown patient, remembered as such
    }
}
function patient_row(PDO $pdo, $client) {
    $client = (string) $client;
    $cache = &patient_cache();
    if (!array_key_exists($client, $cache)) prefetch_patients($pdo, [$client]);
    return $cache[$client];
}
function shape_patient(array $p) {
    $name = trim(trim((string) ($p['given_name'] ?? '')) . ' ' . trim((string) ($p['family_name'] ?? '')));
    if ($name === '') $name = trim((string) ($p['beneficiary'] ?? ''));
    if ($name === '') $name = 'Patient #' . $p['patient_id'];
    return [
        'patient_id'     => (string) $p['patient_id'],
        'name'           => $name,
        'sex'            => (string) $p['sex'] === '1' ? 'M' : ((string) $p['sex'] === '2' ? 'F' : ''),
        'age'            => age_text($p['age'] ?? null),
        'dob'            => $p['age'] ?? null,
        'tel'            => $p['tel'] ?? '',
        'famille'        => $p['famille'] ?? '',
        'insurance_code' => $p['insurance_code'] ?? '',
        'insurance'      => $p['insurance'] ?? '',
        'insu_id'        => isset($p['insu_id']) ? (int) $p['insu_id'] : null,
        'categorie'      => $p['categorie'] ?? null,
        'percentage'     => $p['percentage'] ?? null,
        'insurance_label'=> insurance_label($p),
        'is_musa'        => strtoupper((string) ($p['insurance'] ?? '')) === 'MUSA',
    ];
}
/* "MUSA (cat 3)", "RSSB (10%)", "PRIVE", or "No insurance" when the chain is broken. */
function insurance_label(array $p) {
    $ins = trim((string) ($p['insurance'] ?? ''));
    if ($ins === '') return 'No insurance';
    $cat = (string) ($p['categorie'] ?? ''); $pct = (string) ($p['percentage'] ?? '');
    if ($cat !== '' && $cat !== '0') return $ins . ' (cat ' . $cat . ')';
    if ($pct !== '' && $pct !== '0') return $ins . ' (' . $pct . '%)';
    return $ins;
}
/* patients.age is VARCHAR: a date of birth, an age, or garbage. */
function age_text($v) {
    $v = trim((string) $v);
    if ($v === '' || $v === '0000-00-00') return '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && $v > '1900-01-01') {
        try { $d = new DateTime($v); $n = new DateTime(); if ($d > $n) return ''; $diff = $n->diff($d); return $diff->y >= 2 ? $diff->y . ' yrs' : (($diff->y * 12 + $diff->m) . ' mo'); } catch (Exception $e) { return ''; }
    }
    if (ctype_digit($v)) return $v . ' yrs';
    return '';
}

/* Host service names (services table when present, else the seeded list). */
function service_names(PDO $pdo) {
    static $m = null;
    if ($m !== null) return $m;
    $m = [0 => 'Reception'];
    try { foreach ($pdo->query('SELECT id, service FROM services') as $r) $m[(int) $r['id']] = $r['service']; } catch (Exception $e) {}
    return $m;
}

/* The centre this Medisoft is running for; some host rules depend on it (remerakgl). */
function current_db(PDO $pdo) { try { return (string) $pdo->query('SELECT DATABASE()')->fetchColumn(); } catch (Exception $e) { return ''; } }
