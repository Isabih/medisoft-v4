<?php
/**
 * pharmacy/settings_api.php - back end of settings/pharmacy_deployment.php (the Pharmacy page of the Settings module).
 *
 * Reads the state of the pharmacy tables and of the RMS sending (daily consumption + stock levels) and,
 * for an admin session only, runs the four things that page offers:
 *   GET  (default)           read-only summary (JSON)
 *   POST action=toggle       switch the automatic sending on / off     (rms_settings.auto_sync_enabled)
 *   POST action=run          run the automatic sync once, now          (rms_auto_run, same as Stock > "Sync now")
 *   POST action=send_stock   send a stock-levels snapshot now          (rms_submit kind=stock)
 *   POST action=schema       create the missing pharmacy / RMS tables  (ensure_pharmacy_tables, idempotent)
 *
 * It reuses the pharmacy code as it is (setup_verification.php, stock/api/_rms_tables.php, _rms_sync_lib.php) and
 * adds no table, no column and no setting of its own.
 *
 * SECURITY: the RMS login and server address live in stock/api/_rms_config.php. They are loaded here only to be
 * handed to the sync code; the username, the password and the full server address are NEVER put in a response.
 * The summary shows only whether a login is set, the environment label and the host name.
 * Reading answers to localhost or an admin session; every POST needs an admin session.
 */
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$ps_admin = !empty($_SESSION['valid_user']) && (string) ($_SESSION['post'] ?? '') === 'admin';
$ps_name  = (string) ($_SESSION['name'] ?? '');
$_SESSION['_seen'] = time();
session_write_close();
$ps_local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

function ps_out(array $r, int $code = 200): void { http_response_code($code); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = (string) ($_GET['action'] ?? 'summary');
$raw = $method === 'POST' ? file_get_contents('php://input') : '';
$body = $raw !== '' ? (json_decode($raw, true) ?: []) : [];

if ($method === 'POST') {
    if (!$ps_admin) ps_out(['ok' => false, 'error' => 'Only an admin session may change the pharmacy / RMS settings'], 403);
} elseif (!$ps_admin && !$ps_local) {
    ps_out(['ok' => false, 'error' => 'summary: localhost or an admin session is required'], 403);
}

ob_start();
require_once __DIR__ . '/../link.php';
ob_end_clean();
if (!isset($dbh) || !($dbh instanceof PDO)) ps_out(['ok' => false, 'error' => 'Database connection failed'], 500);
$pdo = $dbh;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

require_once __DIR__ . '/setup_verification.php';
require_once __DIR__ . '/stock/api/_rms_tables.php';
require_once __DIR__ . '/stock/api/_rms_sync_lib.php';

/* every table the pharmacy directory uses (setup_verification.php) - the 'rms' group is the RMS integration */
const PS_CORE = ['products', 'stock', 'consommables', 'req', 'req_code', 'req_consum_rec', 'req_code_consum_rec', 'cons_req_code', 'perte', 'perte_consum',
    'internal', 'services', 'insurances', 'diags', 'address', 'posologies', 'purchase_orders', 'purchase_order_items', 'stock_suppliers',
    'stock_count_sessions', 'stock_count_lines', 'dist_count_sessions', 'dist_count_lines', 'delivery_confirmations', 'delivery_confirmation_items'];
const PS_RMS  = ['rms_products', 'rms_products_pending', 'rms_fetch_log', 'rms_settings', 'rms_product_map', 'rms_consumption_log', 'rms_sync_runs', 'rms_pharmacy_submission_log'];

function ps_present(PDO $pdo): array
{
    return $pdo->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN);
}
function ps_config(): array
{
    $f = __DIR__ . '/stock/api/_rms_config.php';
    if (!is_file($f)) return [null, ['exists' => false, 'complete' => false]];
    $c = require $f;
    if (!is_array($c)) return [null, ['exists' => true, 'complete' => false]];
    $login = trim((string) ($c['username'] ?? '')) !== '' && (string) ($c['password'] ?? '') !== '';
    $host = parse_url((string) ($c['base_url'] ?? ''), PHP_URL_HOST) ?: '';
    $port = parse_url((string) ($c['base_url'] ?? ''), PHP_URL_PORT);
    $complete = $login && $host !== '' && !empty($c['auth_path']) && !empty($c['submit_path']) && !empty($c['source_system']);
    return [$c, ['exists' => true, 'complete' => $complete, 'login_set' => $login, 'environment' => (string) ($c['environment'] ?? ''),
                 'host' => $host . ($port ? ':' . $port : ''), 'source_system' => (string) ($c['source_system'] ?? ''), 'unit' => (string) ($c['unit'] ?? ''),
                 'timeout' => (int) ($c['timeout'] ?? 0)]];
}
function ps_missing(PDO $pdo): array
{
    return array_values(array_diff(array_merge(PS_CORE, PS_RMS), ps_present($pdo)));
}

try {
    /* ---------------- actions (admin POST) ---------------- */
    if ($method === 'POST') {
        if ($action === 'schema') {
            $rep = ensure_pharmacy_tables($pdo);
            ensure_rms_tables($pdo);
            rms_cons_tables($pdo);
            $bad = array_filter($rep, function ($v) { return strpos((string) $v, 'error') === 0; });
            ps_out(['ok' => !$bad, 'report' => $rep, 'missing_now' => ps_missing($pdo), 'error' => $bad ? 'Some tables could not be created: ' . implode('; ', array_keys($bad)) : null]);
        }
        if (ps_missing($pdo)) ps_out(['ok' => false, 'error' => 'The pharmacy / RMS tables are not all there yet - create the missing tables first'], 409);
        rms_cons_tables($pdo);
        if ($action === 'toggle') {
            $on = (int) ($body['enabled'] ?? 1) === 1;
            rms_setting_put($pdo, 'auto_sync_enabled', $on ? '1' : '0', $ps_name);
            ps_out(['ok' => true, 'enabled' => $on, 'message' => $on ? 'Automatic sending switched on' : 'Automatic sending switched off']);
        }
        if ($action === 'run' || $action === 'send_stock') {
            list($CFG, $cfgInfo) = ps_config();
            if (!$cfgInfo['complete']) ps_out(['ok' => false, 'error' => 'The RMS login or server address is not complete in stock/api/_rms_config.php'], 409);
            ignore_user_abort(true); set_time_limit(300);
            if ($action === 'run') {
                $r = rms_auto_run($pdo, $CFG, 'manual:' . $ps_name, true);
                if (isset($r['skipped'])) ps_out(['ok' => false, 'error' => $r['skipped'] === 'running' ? 'A sync is already running - try again in a minute' : 'Automatic sending is switched off']);
                ps_out(['ok' => $r['errors'] === 0, 'message' => 'Sync finished: ' . $r['summary'], 'summary' => $r['summary'], 'actions' => $r['actions'], 'error' => $r['errors'] ? 'The sync finished with ' . $r['errors'] . ' error(s) - see the run below' : null]);
            }
            try {
                $r = rms_submit($pdo, $CFG, 'stock', '', '', $ps_name, null);
            } catch (RuntimeException $e) {
                ps_out(['ok' => false, 'error' => $e->getMessage()]);
            }
            if ($r['ok']) {   /* same bookkeeping as the automatic run, so it does not send the same snapshot again at once */
                rms_setting_put($pdo, 'auto_stock_fp', rms_stock_fingerprint($pdo), $ps_name);
                rms_setting_put($pdo, 'auto_stock_ts', (string) time(), $ps_name);
                rms_setting_put($pdo, 'auto_stock_at', date('Y-m-d H:i:s'), $ps_name);
            }
            ps_out(['ok' => $r['ok'], 'message' => $r['label'] . ' (' . $r['lines'] . ' line(s)' . ($r['reference'] ? ', ref ' . $r['reference'] : '') . ')', 'status' => $r['status'], 'error' => $r['ok'] ? null : ($r['message'] ?: $r['label'])]);
        }
        ps_out(['ok' => false, 'error' => 'Unknown action'], 400);
    }

    /* ---------------- summary (read-only) ---------------- */
    $missing = ps_missing($pdo);
    $present = count(PS_CORE) + count(PS_RMS) - count($missing);
    $out = ['ok' => true, 'database' => (string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'mysql' => (string) $pdo->query('SELECT VERSION()')->fetchColumn(),
            'php_tz' => date_default_timezone_get(), 'php_now' => date('Y-m-d H:i:s'), 'db_now' => (string) $pdo->query('SELECT NOW()')->fetchColumn(),
            'clock_skew_min' => (int) round(abs(strtotime((string) $pdo->query('SELECT NOW()')->fetchColumn()) - time()) / 60),
            'tables' => ['expected' => count(PS_CORE) + count(PS_RMS), 'present' => $present, 'missing' => $missing],
            'is_admin' => $ps_admin, 'state' => $missing ? 'schema' : 'ready'];

    list($CFG, $cfgInfo) = ps_config();
    $out['config'] = $cfgInfo;

    $rmsOk = !array_intersect(['rms_settings', 'rms_sync_runs', 'rms_product_map', 'rms_consumption_log', 'rms_products', 'products', 'stock', 'address'], $missing);
    $out['catalogue'] = null; $out['auto'] = null; $out['submissions'] = []; $out['last_ok'] = [];
    $out['facility'] = null; $out['scheduler'] = ['os' => PHP_OS_FAMILY, 'runs' => 0, 'last_run' => null, 'page_runs' => 0, 'last_page_run' => null];
    if ($rmsOk) {
        rms_cons_tables($pdo);
        $medsWhere = "(p.type = 'med' OR p.type IS NULL OR p.type = '')";
        $c = $pdo->query("SELECT COUNT(*) AS meds, SUM(m.prod_id IS NOT NULL) AS mapped, SUM(m.prod_id IS NULL AND p.qtty > 0) AS unmapped_with_stock
                          FROM products p LEFT JOIN rms_product_map m ON m.prod_id = p.prod_id WHERE $medsWhere")->fetch();
        $out['catalogue'] = ['meds' => (int) $c['meds'], 'mapped' => (int) $c['mapped'], 'unmapped_with_stock' => (int) $c['unmapped_with_stock'],
                             'rms_products' => (int) $pdo->query('SELECT COUNT(*) FROM rms_products')->fetchColumn()];
        $f = $pdo->query('SELECT fosaid, hospital, hc FROM address LIMIT 1')->fetch();
        $nm = $f ? trim((string) $f['hospital']) : '';
        if ($nm === '' || strtolower($nm) === 'not registered') $nm = $f ? trim((string) $f['hc']) : '';
        if (strtolower($nm) === 'not registered') $nm = '';
        $out['facility'] = $f ? ['fosaid' => trim((string) $f['fosaid']), 'name' => $nm] : ['fosaid' => '', 'name' => ''];

        $a = rms_auto_status($pdo);
        $lock = (int) $a['lock'];
        $last = $a['last_run'];
        $out['auto'] = ['enabled' => (bool) $a['enabled'], 'cons_through' => $a['cons_through'], 'days_pending' => (int) $a['days_pending'],
                        'stock_last_at' => $a['stock_last_at'], 'stock_changed' => (bool) $a['stock_changed'], 'running' => $lock > 0 && time() - $lock < 600,
                        'last_run' => $last ? ['id' => (int) $last['id'], 'started_at' => $last['started_at'], 'finished_at' => $last['finished_at'], 'trigger_by' => $last['trigger_by'],
                                               'sent' => (int) $last['sent'], 'errors' => (int) $last['errors'], 'summary' => $last['summary'], 'actions' => $last['actions']] : null,
                        'runs' => $a['runs']];
        try {
            $out['submissions'] = $pdo->query('SELECT id, kind, period_start, period_end, status, rms_reference, http_code, total_lines, accepted_lines, rejected_lines, message, sent_at
                                               FROM rms_consumption_log ORDER BY id DESC LIMIT 10')->fetchAll();
            foreach ($pdo->query("SELECT kind, MAX(sent_at) AS at FROM rms_consumption_log WHERE status IN ('ACCEPTED','PARTIALLY_ACCEPTED','DUPLICATE') GROUP BY kind") as $r) $out['last_ok'][$r['kind']] = $r['at'];
        } catch (Throwable $e) { /* an older log without the kind column: leave the lists empty */ }
        /* ages are worked out by the database itself (NOW() wrote started_at), so a database clock that differs from PHP's cannot skew them */
        $s = $pdo->query("SELECT COUNT(*) AS n, MAX(started_at) AS last, TIMESTAMPDIFF(HOUR, MAX(started_at), NOW()) AS hrs FROM rms_sync_runs WHERE trigger_by = 'scheduler'")->fetch();
        $p = $pdo->query("SELECT COUNT(*) AS n, MAX(started_at) AS last, TIMESTAMPDIFF(HOUR, MAX(started_at), NOW()) AS hrs FROM rms_sync_runs WHERE trigger_by = 'page'")->fetch();
        $out['scheduler'] = ['os' => PHP_OS_FAMILY, 'runs' => (int) $s['n'], 'last_run' => $s['last'], 'last_run_hours' => $s['last'] === null ? null : (int) $s['hrs'],
                             'page_runs' => (int) $p['n'], 'last_page_run' => $p['last'], 'last_page_run_hours' => $p['last'] === null ? null : (int) $p['hrs'],
                             'cron_installed' => PHP_OS_FAMILY === 'Linux' ? (is_file('/etc/cron.d/medisoft-rms-sync') && strpos((string) @file_get_contents('/etc/cron.d/medisoft-rms-sync'), 'rms_sync_run.php') !== false) : null];
    }
    ps_out($out);
} catch (Throwable $e) {
    error_log('[pharmacy settings_api] ' . $e->getMessage());
    ps_out(['ok' => false, 'error' => 'Could not complete: ' . $e->getMessage()], 500);
}
