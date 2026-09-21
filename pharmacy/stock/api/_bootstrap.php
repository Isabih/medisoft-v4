<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function ok($data = null, $extra = [])
{
    echo json_encode(array_merge(['ok' => true, 'data' => $data], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}
function fail($msg, $http = 400, $extra = [])
{
    http_response_code($http);
    echo json_encode(array_merge(['ok' => false, 'error' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function body()
{
    static $b = null;
    if ($b === null) {
        $raw = file_get_contents('php://input');
        $j = $raw ? json_decode($raw, true) : null;
        $b = array_merge($_GET, is_array($j) ? $j : $_POST);
    }
    return $b;
}
function param($k, $default = null)
{
    $b = body();
    return array_key_exists($k, $b) ? $b[$k] : $default;
}

if (empty($_SESSION['valid_user'])) {
    fail('Not logged in', 401, ['code' => 'auth']);
}

ob_start();
require_once __DIR__ . '/../../../link.php';
ob_end_clean();

if (!isset($dbh) || !($dbh instanceof PDO)) {
    fail('Database connection failed', 500);
}
$pdo = $dbh;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$ME = [
    'id'     => isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0,
    'name'   => isset($_SESSION['name']) ? $_SESSION['name'] : '',
    'role'   => isset($_SESSION['post']) ? $_SESSION['post'] : '',
    'levels' => isset($_SESSION['levels']) ? (string) $_SESSION['levels'] : '0',
];
/* Nothing below writes to the session, so release the session file now. PHP holds it locked for the whole
   request, which makes the browser's other calls queue behind the slowest one. auth.php keeps its own. */
/* Touch the session so its file keeps a fresh timestamp. PHP only rewrites a session file when the data
   changed, and its garbage collector deletes files older than session.gc_maxlifetime by that timestamp, so a
   page that only reads the session (which is all this module does) can be logged out in the middle of a shift.
   One small write per call avoids that, and the lock is still released immediately afterwards. */
$_SESSION['_seen'] = time();
session_write_close();

/* A small on-disk cache for the dashboard figures, kept outside htdocs, one set per database.
   Any write to the stock (receiving, a requisition, a loss) clears it so the next read is fresh. */
function cache_file($key) {
    $db = defined('DB_NAME') ? DB_NAME : 'medisoft';
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'medisoft-pharmacy-' . preg_replace('/[^A-Za-z0-9_-]/', '', $db . '-' . $key) . '.json';
}
function cache_get($key, $ttlSeconds) {
    $f = cache_file($key);
    if (!is_file($f) || (time() - filemtime($f)) > $ttlSeconds) return null;
    $raw = @file_get_contents($f);
    return ($raw === false || $raw === '') ? null : $raw;
}
function cache_put($key, $raw) { @file_put_contents(cache_file($key), $raw, LOCK_EX); }
function cache_clear($key = 'overview') { $f = cache_file($key); if (is_file($f)) @unlink($f); }

function require_stock_manager()
{
    global $ME;
    if ($ME['levels'] !== '3') {
        fail('Stock management requires level-3 access', 403, ['code' => 'forbidden']);
    }
}

function last_stock_row(PDO $pdo, $prodId)
{
    $st = $pdo->prepare('SELECT stock_id, balance, batchno, expdate, date FROM stock WHERE prod_id = ? ORDER BY stock_id DESC LIMIT 1');
    $st->execute([(int) $prodId]);
    return $st->fetch() ?: null;
}

function store_threshold(array $p)
{
    return (int) $p['min_qty'] > 0 ? (int) $p['min_qty'] : 100;
}
function dist_threshold(array $p)
{
    return (int) $p['urg_qty'] > 0 ? (int) $p['urg_qty'] : 3;
}
