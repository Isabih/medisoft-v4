<?php
/**
 * APIs/opd/internal_transfer_setup.php - back end of settings/internal_transfer_deployment.php (Settings > Internal Transfer,
 * 6 Nov 2026). Table setup and health of the "Internal Orientation / Internal transfer" feature:
 *
 *   GET  (default)         read-only summary (JSON): the internal_transfers table, service 20 (INTER-TRANSFER),
 *                          the migrations that create them, who is waiting in service 20, the latest transfers
 *   POST action=create_table  create internal_transfers when it is missing        (CREATE TABLE IF NOT EXISTS, same
 *                             statement as db/migrations/2026_11_02_internal_transfers.sql; never touches an existing table)
 *   POST action=add_service   add the INTER-TRANSFER row as id 20 when id 20 is free and the name is not used
 *                             (same rule as db/migrations/2026_11_06_service_inter_transfer.sql)
 *
 * Reading answers to localhost or an admin session; every POST needs an admin session AND the header
 * X-Requested-With: medisoft-settings (a plain cross-site form cannot send it). Nothing here deletes or edits a
 * transfer, a patient or a queue row. The patient's name is never read: transfers are listed by patient code.
 */
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$it_admin = !empty($_SESSION['valid_user']) && (string) ($_SESSION['post'] ?? '') === 'admin';
$_SESSION['_seen'] = time();
session_write_close();
$it_local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

function it_out(array $r, int $code = 200): void { http_response_code($code); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') {
    if (!$it_admin) it_out(['ok' => false, 'error' => 'Only an admin session may change the Internal Transfer set-up'], 403);
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'medisoft-settings') it_out(['ok' => false, 'error' => 'Request refused (missing header)'], 400);
} elseif (!$it_admin && !$it_local) {
    it_out(['ok' => false, 'error' => 'summary: localhost or an admin session is required'], 403);
}

ob_start();
require_once __DIR__ . '/../../link.php';
ob_end_clean();
if (!isset($dbh) || !($dbh instanceof PDO)) it_out(['ok' => false, 'error' => 'Database connection failed'], 500);
$pdo = $dbh;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
require_once __DIR__ . '/internal_transfer_lib.php';

const IT_SERVICE_ID   = 20;
const IT_SERVICE_NAME = 'INTER-TRANSFER';
const IT_COLUMNS      = ['id', 'client_id', 'from_service_id', 'to_service_id', 'transfer_date', 'transfer_reason', 'transferred_by', 'created_at'];
const IT_MIGRATIONS   = ['2026_11_02_internal_transfers.sql', '2026_11_06_service_inter_transfer.sql'];

function it_table_exists(PDO $pdo, string $t): bool
{
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $s->execute([$t]);
    return (int) $s->fetchColumn() > 0;
}

function it_summary(PDO $pdo): array
{
    $out = ['ok' => true, 'database' => (string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'mysql' => (string) $pdo->query('SELECT VERSION()')->fetchColumn()];

    /* the log table */
    $t = ['exists' => it_table_exists($pdo, 'internal_transfers'), 'missing_columns' => [], 'rows' => 0, 'today' => 0, 'last7' => 0, 'last' => null, 'orphans' => 0];
    if ($t['exists']) {
        $c = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internal_transfers'")->fetchAll(PDO::FETCH_COLUMN);
        $t['missing_columns'] = array_values(array_diff(IT_COLUMNS, $c));
        if (!$t['missing_columns']) {
            $r = $pdo->query("SELECT COUNT(*) AS n, SUM(transfer_date = CURDATE()) AS d0, SUM(transfer_date >= CURDATE() - INTERVAL 6 DAY) AS d7, MAX(transfer_date) AS last FROM internal_transfers")->fetch();
            $t['rows'] = (int) $r['n']; $t['today'] = (int) $r['d0']; $t['last7'] = (int) $r['d7']; $t['last'] = $r['last'];
            try {
                $t['orphans'] = (int) $pdo->query('SELECT COUNT(*) FROM internal_transfers it LEFT JOIN services s ON s.id = it.to_service_id WHERE s.id IS NULL')->fetchColumn();
            } catch (Throwable $e) { /* services table unreadable: not an error of this table */ }
        }
    }
    $out['table'] = $t;

    /* service 20 */
    $svc = ['id' => IT_SERVICE_ID, 'name' => null, 'by_name' => null, 'state' => 'missing', 'catalogue' => 0];
    try {
        $s = $pdo->prepare('SELECT service FROM services WHERE id = ?'); $s->execute([IT_SERVICE_ID]);
        $n = $s->fetchColumn();
        $svc['name'] = $n === false ? null : (string) $n;
        $s = $pdo->prepare('SELECT id FROM services WHERE UPPER(TRIM(service)) = ? ORDER BY id LIMIT 1'); $s->execute([IT_SERVICE_NAME]);
        $b = $s->fetchColumn();
        $svc['by_name'] = $b === false ? null : (int) $b;
        $svc['catalogue'] = (int) $pdo->query('SELECT COUNT(*) FROM services')->fetchColumn();
        if ($svc['name'] !== null && in_array(strtoupper(trim($svc['name'])), [IT_SERVICE_NAME, 'DOCTORS&SPECIALIST'], true)) $svc['state'] = 'ok';
        elseif ($svc['name'] !== null) $svc['state'] = 'id_taken';          // id 20 holds another service
        elseif ($svc['by_name'] !== null) $svc['state'] = 'other_id';       // the name exists under another id: the code routes by id 20
    } catch (Throwable $e) { $svc['state'] = 'error'; $svc['error'] = 'services table not readable'; }
    $out['service'] = $svc;

    /* the queue of service 20 */
    $q = ['today' => 0, 'waiting' => 0, 'all_time' => 0];
    try {
        $s = $pdo->prepare('SELECT COUNT(*) AS n, SUM(token_end IS NULL) AS w FROM clientts WHERE service_id = ? AND `date` = CURDATE() AND (deleted IS NULL OR deleted = 0)');
        $s->execute([IT_SERVICE_ID]); $r = $s->fetch(); $q['today'] = (int) $r['n']; $q['waiting'] = (int) $r['w'];
        $s = $pdo->prepare('SELECT COUNT(*) FROM clientts WHERE service_id = ?'); $s->execute([IT_SERVICE_ID]); $q['all_time'] = (int) $s->fetchColumn();
    } catch (Throwable $e) { $q['error'] = 'clientts not readable'; }
    $out['queue'] = $q;

    /* migrations (db/auto_migrate.php ledger) */
    $m = [];
    try {
        if (it_table_exists($pdo, '_medisoft_sql_migrations')) {
            $in = implode(',', array_fill(0, count(IT_MIGRATIONS), '?'));
            $s = $pdo->prepare("SELECT filename, status, attempts FROM `_medisoft_sql_migrations` WHERE filename IN ($in)");
            $s->execute(IT_MIGRATIONS);
            foreach ($s->fetchAll() as $r) $m[$r['filename']] = $r['status'] . ((int) $r['attempts'] > 1 ? ' (' . (int) $r['attempts'] . ' attempts)' : '');
        } else {
            $m = null;   // no ledger at all: the automatic migration has never run on this database
        }
    } catch (Throwable $e) { $m = null; }
    $out['migrations'] = $m === null ? ['ledger' => false, 'files' => (object) []] : ['ledger' => true, 'files' => (object) $m];

    /* latest transfers: by patient code and service name only */
    $out['latest'] = [];
    if ($t['exists'] && !$t['missing_columns']) {
        try {
            $rows = $pdo->query("SELECT it.client_id, it.transfer_date, it.created_at, f.service AS from_name, tt.service AS to_name
                                 FROM internal_transfers it
                                 LEFT JOIN services f ON f.id = it.from_service_id
                                 LEFT JOIN services tt ON tt.id = it.to_service_id
                                 ORDER BY it.id DESC LIMIT 10")->fetchAll();
            foreach ($rows as $r) $out['latest'][] = ['patient' => (string) $r['client_id'], 'date' => (string) $r['transfer_date'], 'at' => (string) $r['created_at'],
                                                      'from' => $r['from_name'] !== null ? (string) $r['from_name'] : '-', 'to' => $r['to_name'] !== null ? (string) $r['to_name'] : '(unknown service)'];
        } catch (Throwable $e) { /* leave empty */ }
    }

    $out['access'] = ['blocked_roles' => HZ_XFER_BLOCKED_ROLES, 'excluded_services' => HZ_XFER_EXCLUDED_SERVICES];
    return $out;
}

if ($method === 'POST') {
    $action = (string) (json_decode((string) file_get_contents('php://input'), true)['action'] ?? $_GET['action'] ?? '');
    try {
        if ($action === 'create_table') {
            if (it_table_exists($pdo, 'internal_transfers')) it_out(['ok' => true, 'message' => 'The internal_transfers table already exists. Nothing was changed.', 'summary' => it_summary($pdo)]);
            hz_xfer_ensure_table($pdo);
            it_out(['ok' => true, 'message' => 'The internal_transfers table was created.', 'summary' => it_summary($pdo)]);
        }
        if ($action === 'add_service') {
            $s = $pdo->prepare('SELECT service FROM services WHERE id = ?'); $s->execute([IT_SERVICE_ID]);
            $n = $s->fetchColumn();
            if ($n !== false) {
                if (in_array(strtoupper(trim((string) $n)), [IT_SERVICE_NAME, 'DOCTORS&SPECIALIST'], true)) it_out(['ok' => true, 'message' => 'Service 20 is already INTER-TRANSFER. Nothing was changed.', 'summary' => it_summary($pdo)]);
                it_out(['ok' => false, 'error' => 'Service id 20 is already used by "' . $n . '". Nothing was written: the code routes Inter-transfer by id 20, so this centre needs a decision (see the page).'], 409);
            }
            $s = $pdo->prepare('SELECT id FROM services WHERE UPPER(TRIM(service)) = ? LIMIT 1'); $s->execute([IT_SERVICE_NAME]);
            if ($s->fetchColumn() !== false) it_out(['ok' => false, 'error' => 'A service called INTER-TRANSFER already exists under another id. Nothing was written (the code uses id 20).'], 409);
            $pdo->prepare('INSERT INTO services (id, service) VALUES (?, ?)')->execute([IT_SERVICE_ID, IT_SERVICE_NAME]);
            it_out(['ok' => true, 'message' => 'Service 20 (INTER-TRANSFER) was added.', 'summary' => it_summary($pdo)]);
        }
        it_out(['ok' => false, 'error' => 'Unknown action'], 400);
    } catch (Throwable $e) {
        it_out(['ok' => false, 'error' => 'Could not do it: ' . $e->getMessage()], 500);
    }
}

try {
    it_out(it_summary($pdo));
} catch (Throwable $e) {
    it_out(['ok' => false, 'error' => 'Could not read the Internal Transfer state: ' . $e->getMessage()], 500);
}
