<?php
/**
 * Administrative files: shared API bootstrap (same conventions as pharmacy/dispense/api/_bootstrap.php).
 *   - session guard on the host's $_SESSION['valid_user'] (401 JSON, code 'auth');
 *   - database through the host's link.php ($dbh PDO), no credentials and no database name here;
 *   - ok/fail/param helpers, the user, and the role gates from _resources.php (403, code 'role').
 * Host tables read: users (names for the optional staff link). Host tables written: none.
 * The module owns only adm_* tables (created by adm_ensure_schema()).
 */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/_resources.php';

function ok($data = null, $extra = []) { echo json_encode(array_merge(['ok' => true, 'data' => $data], $extra), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function fail($msg, $http = 400, $extra = []) { http_response_code($http); echo json_encode(array_merge(['ok' => false, 'error' => $msg], $extra), JSON_UNESCAPED_UNICODE); exit; }
function body() { static $b = null; if ($b === null) { $raw = file_get_contents('php://input'); $j = $raw ? json_decode($raw, true) : null; $b = array_merge($_GET, is_array($j) ? $j : $_POST); } return $b; }
function param($k, $default = null) { $b = body(); return array_key_exists($k, $b) ? $b[$k] : $default; }
function is_ymd($s) { return is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) === 1 && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4)); }
set_exception_handler(function ($e) { if (ob_get_level()) ob_end_clean(); fail('Something went wrong on the server: ' . $e->getMessage(), 500, ['code' => 'server']); });

if (empty($_SESSION['valid_user'])) fail('Not logged in', 401, ['code' => 'auth']);

ob_start(); require_once __DIR__ . '/../../link.php'; ob_end_clean();
if (!isset($dbh) || !($dbh instanceof PDO)) fail('Database connection failed', 500);
$pdo = $dbh;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
adm_ensure_schema($pdo);

$ME = [
    'id'   => isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0,
    'name' => isset($_SESSION['name']) ? $_SESSION['name'] : '',
    'role' => isset($_SESSION['post']) ? trim((string) $_SESSION['post']) : '',
];
/* nothing below writes to the session: keep it alive, then release the lock so calls run side by side */
$_SESSION['_seen'] = time();
session_write_close();

function require_editor() { global $ME; if (!adm_can_edit($ME['role'])) fail('Your role can look but not change administrative files', 403, ['code' => 'role']); }
function require_hr()     { global $ME; if (!adm_can_hr($ME['role']))   fail('Staff files are restricted to administration', 403, ['code' => 'role']); }
/* the gate for one resource: staff-office data needs the HR roles, everything else is read by all, changed by editors */
function gate_resource(array $r, $write) {
    if (!empty($r['hr'])) require_hr();
    if ($write) require_editor();
}
function rows(PDO $pdo, $sql, $args = []) { $st = $pdo->prepare($sql); $st->execute($args); return $st->fetchAll(); }
function scalar(PDO $pdo, $sql, $args = []) { $st = $pdo->prepare($sql); $st->execute($args); $v = $st->fetchColumn(); return $v === false || $v === null ? 0 : $v; }
