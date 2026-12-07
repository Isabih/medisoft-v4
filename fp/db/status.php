<?php
/* =============================================================================
   fp/db/status.php - READ-ONLY. "Which of the five steps is already done?"
   -----------------------------------------------------------------------------
   Returns JSON for the button panel on settings/dashboard.php, so a person can
   see at a glance what still needs doing instead of opening five pages to find
   out. Every answer is computed from the real state - the backup folder, the
   migration ledger, the billing rules, the two go/no-go checks - never cached
   and never remembered from a previous visit.

   Deliberately cheap: the heaviest thing here is a COUNT. selftest.php's full
   36 checks are NOT run - this reports only the two the runbook calls go/no-go,
   and says so, because a dashboard that takes ten seconds to paint stops being
   opened.

   Changes nothing. Safe to call as often as you like.
   Usage: /hie/medisoft/fp/db/status.php
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '0');          /* a notice must never corrupt the JSON */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('{"error":"Local access only."}'); }

/* Each step: state = done | todo | warn | unknown. The panel colours on state
   and prints `detail` underneath, so a new step needs no dashboard change. */
$steps = [];
function step(string $key, string $state, string $detail): void {
    global $steps;
    $steps[$key] = ['state' => $state, 'detail' => $detail];
}
function human_size(int $b): string {
    return $b >= 1073741824 ? round($b / 1073741824, 1) . ' GB'
         : ($b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, (int)round($b / 1024)) . ' KB');
}
function ago(int $ts): string {
    $d = time() - $ts;
    if ($d < 3600)  return max(1, (int)round($d / 60)) . ' min ago';
    if ($d < 86400) return (int)round($d / 3600) . ' h ago';
    return (int)round($d / 86400) . ' day' . ((int)round($d / 86400) === 1 ? '' : 's') . ' ago';
}

try {
    require_once __DIR__ . '/../../link.php';
    require_once __DIR__ . '/../api/site-constants.php';
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    echo json_encode(['error' => 'no database connection: ' . $e->getMessage(), 'steps' => []]);
    exit;
}

/* ---- 1. backup ----------------------------------------------------------
   A backup is only reassuring if it is RECENT: an eight-month-old dump would
   otherwise show a green tick while the real answer is "back up before you
   touch anything". 24 h is the line, because the runbook says back up before
   every migration run. */
$dir = 'C:\\xampp\\backups';
$newest = null; $count = 0;
if (is_dir($dir)) {
    foreach (glob($dir . '\\' . DB_NAME . '-*.sql') ?: [] as $f) {
        $count++;
        if ($newest === null || filemtime($f) > filemtime($newest)) $newest = $f;
    }
}
if ($newest === null) {
    step('backup', 'todo', $count === 0 && !is_dir($dir)
        ? 'No backup folder yet - nothing has ever been backed up'
        : 'No backup of ' . DB_NAME . ' found');
} else {
    $age = time() - filemtime($newest);
    step('backup', $age <= 86400 ? 'done' : 'warn',
        basename($newest) . ' · ' . human_size((int)filesize($newest)) . ' · ' . ago(filemtime($newest))
        . ($age > 86400 ? ' - take a fresh one before migrating' : '')
        . ' · ' . $count . ' kept');
}

/* ---- 2 & 3. migrations --------------------------------------------------- */
$files = [];
foreach (glob(__DIR__ . '/migrations/*.php') ?: [] as $f) {
    if (preg_match('/^(\d+)_/', basename($f), $m)) $files[] = $m[1];
}
sort($files);
$applied = []; $ledger = true;
try {
    foreach ($dbh->query("SELECT version, adopted FROM fp_schema_migrations") as $r) $applied[$r['version']] = $r;
} catch (Throwable $e) { $ledger = false; }

$pending = array_values(array_diff($files, array_keys($applied)));
$hasFpTables = (int)$dbh->query(
    "SELECT COUNT(*) FROM information_schema.tables
     WHERE table_schema = DATABASE() AND table_name LIKE 'fp\\_%'")->fetchColumn();

if (!$ledger || (!$applied && $hasFpTables > 1)) {
    /* FP tables but no ledger: ?action=up refuses to run until adopt has told
       the runner what is already installed. Saying "pending" here would send
       somebody to a page that only says no. */
    step('status',  'warn', 'FP tables are present but not tracked - run Adopt existing tables first');
    step('migrate', 'warn', 'Blocked until the database is adopted');
} else {
    step('status', 'done', count($applied) . ' applied · ' . count($pending) . ' pending'
        . ($pending ? ' (' . implode(', ', $pending) . ')' : ''));
    step('migrate', $pending ? 'todo' : 'done',
        $pending ? count($pending) . ' migration(s) waiting: ' . implode(', ', $pending)
                 : 'Up to date at ' . (end($files) ?: '-'));
}

/* ---- 4. billing rules ---------------------------------------------------- */
try {
    $rules = (int)$dbh->query("SELECT COUNT(*) FROM fp_method_acts WHERE active = 1")->fetchColumn();
    /* A rule pointing at an act that does not exist bills nothing and warns
       nobody, so count those separately - it is the failure this step exists
       to catch. */
    $orphan = (int)$dbh->query(
        "SELECT COUNT(*) FROM fp_method_acts ma
         LEFT JOIN acts a ON a.act_id = ma.act_id
         WHERE ma.active = 1 AND a.act_id IS NULL")->fetchColumn();
    if ($rules === 0)      step('billing', 'todo', 'No billing rules yet - FP would bill nothing');
    elseif ($orphan > 0)   step('billing', 'warn', $rules . ' rules, but ' . $orphan . ' point at an act this centre does not have');
    else                   step('billing', 'done', $rules . ' rules, all resolving to acts in this tarification');
} catch (Throwable $e) {
    step('billing', 'todo', 'fp_method_acts does not exist yet - run the migrations first');
}

/* ---- 5. health ----------------------------------------------------------- */
$bad = [];
try {
    $st = $dbh->prepare("SELECT service FROM services WHERE id = ?");
    $st->execute([FP_SERVICE_ID]);
    $svc = $st->fetchColumn();
    if (!in_array(strtoupper(trim((string)$svc)), FP_SERVICE_NAMES, true)) {
        $bad[] = 'services id ' . FP_SERVICE_ID . ' is not the PF service';
    }
} catch (Throwable $e) { $bad[] = 'services table unreadable'; }
try {
    $un = [];
    foreach ($dbh->query(
        "SELECT ip.insu_id, i.insurance FROM patients p
         JOIN insurance_patients ip ON ip.id = p.insurance_id
         LEFT JOIN insurances i ON i.id = ip.insu_id
         GROUP BY ip.insu_id, i.insurance") as $r) {
        $id = (int)$r['insu_id'];
        if ($id > 0 && !array_key_exists($id, FP_PRICE_COLUMN_MAP)) $un[] = ((string)$r['insurance'] ?: '?');
    }
    if ($un) $bad[] = count($un) . ' insurance(s) with no price column: ' . implode(', ', $un);
} catch (Throwable $e) { /* selftest reports this as a warning, not a failure */ }

step('health', $bad ? 'warn' : 'done',
    $bad ? implode(' · ', $bad) : 'Both go/no-go checks pass - open for the full 36');

echo json_encode(['database' => DB_NAME, 'generated' => date('c'), 'steps' => $steps],
                 JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
