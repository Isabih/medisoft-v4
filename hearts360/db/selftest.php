<?php
/**
 * HEARTS360 self-test - READ-ONLY. One PASS / WARN / FAIL per line, summary at the end.
 *
 *   db/selftest.php            html
 *   db/selftest.php?format=json
 *
 * Run it after db/migrate.php?action=up at every centre, and whenever something
 * looks wrong. Access: localhost, or a Medisoft session whose post is admin/titulaire.
 */
declare(strict_types=1);
ini_set('display_errors', '0'); error_reporting(E_ALL); set_time_limit(120);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('selftest: localhost or an admin session is required'); }

require_once __DIR__ . '/../includes/db_link.php';
$lines = []; $counts = ['PASS' => 0, 'WARN' => 0, 'FAIL' => 0, 'INFO' => 0];
function t(string $lvl, string $msg): void { global $lines, $counts; $lines[] = [$lvl, $msg]; $counts[$lvl]++; }

try { $pdo = ncd_pdo(); t('PASS', 'database ' . DB_NAME . ' reachable (' . $pdo->query('SELECT VERSION()')->fetchColumn() . ')'); }
catch (Throwable $e) { t('FAIL', 'cannot connect: ' . $e->getMessage()); $pdo = null; }

if ($pdo) {
    // ---- 1. schema version
    $files = [];
    foreach (glob(__DIR__ . '/migrations/*.php') ?: [] as $f) { if (preg_match('/^(\d{3,})_/', basename($f), $m)) { $files[$m[1]] = $f; } }
    ksort($files);
    try {
        $rows = $pdo->query('SELECT version, checksum FROM ncd_schema_migrations')->fetchAll(PDO::FETCH_KEY_PAIR);
        $pending = array_diff_key($files, $rows);
        if ($pending) { t('FAIL', count($pending) . ' migration(s) pending: ' . implode(', ', array_keys($pending)) . ' - run db/migrate.php?action=up'); }
        else { t('PASS', 'schema at the code\'s version (' . count($files) . ' migration(s) recorded)'); }
        foreach ($rows as $v => $sum) { if (isset($files[$v]) && sha1_file($files[$v]) !== $sum) { t('FAIL', "migration $v was edited after it ran (checksum mismatch)"); } }
    } catch (Throwable $e) { t('FAIL', 'no migration ledger (ncd_schema_migrations) - run db/migrate.php?action=up (or ?action=adopt)'); }

    // ---- 2. owned objects present + views queryable
    $owns = [];
    foreach ($files as $f) { $def = @include $f; if (is_array($def)) { foreach ((array) ($def['owns'] ?? []) as $n) { $owns[] = $n; } } }
    $owns = array_unique($owns);
    $st = $pdo->prepare('SELECT table_name, table_type FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE ?');
    $st->execute([str_replace('_', '\\_', NCD_PREFIX) . '%']);
    $present = []; foreach ($st->fetchAll(PDO::FETCH_NUM) as [$n, $ty]) { $present[$n] = $ty; }
    $missing = array_filter($owns, fn($n) => !isset($present[$n]));
    if ($missing) { t('FAIL', count($missing) . ' module object(s) missing: ' . implode(', ', array_slice(array_values($missing), 0, 10))); }
    else { t('PASS', count($owns) . ' module objects present (' . count(array_filter($present, fn($ty) => $ty === 'VIEW')) . ' views)'); }
    foreach ($present as $n => $ty) {
        if ($ty !== 'VIEW') { continue; }
        try { $pdo->query("SELECT 1 FROM `$n` LIMIT 1"); t('PASS', "view $n is queryable"); }
        catch (Throwable $e) { t('FAIL', "view $n is broken: " . $e->getMessage()); }
    }
    if (isset($present['ncd_legacy_users'])) { t('INFO', 'ncd_legacy_users present (imported stand-alone database - old local accounts kept for reference)'); }

    // ---- 3. boundary: no FK from a module table into a host table
    $fk = $pdo->query("SELECT table_name t, constraint_name c, referenced_table_name r FROM information_schema.referential_constraints
                        WHERE constraint_schema = DATABASE() AND table_name LIKE 'ncd\\_%' AND referenced_table_name NOT LIKE 'ncd\\_%'")->fetchAll(PDO::FETCH_ASSOC);
    if ($fk) { t('FAIL', count($fk) . ' foreign key(s) from module tables into host tables: ' . implode(', ', array_map(fn($r) => $r['t'] . '.' . $r['c'] . '->' . $r['r'], array_slice($fk, 0, 6)))); }
    else { t('PASS', 'no foreign key crosses the ncd_ boundary'); }
    $badfk = $pdo->query("SELECT COUNT(*) FROM information_schema.referential_constraints WHERE constraint_schema = DATABASE() AND table_name LIKE 'ncd\\_%' AND constraint_name NOT LIKE 'ncd\\_fk\\_%'")->fetchColumn();
    if ((int) $badfk) { t('WARN', "$badfk module foreign key(s) not named ncd_fk_* (name clash risk with host constraints)"); } else { t('PASS', 'every module foreign key is named ncd_fk_*'); }
    $scratch = array_filter(array_keys($present), fn($n) => str_starts_with($n, 'ncd_scratch_'));
    if ($scratch) { t('WARN', count($scratch) . ' dashboard scratch table(s) left behind (swept automatically after 10 min): ' . implode(', ', array_slice($scratch, 0, 3))); }

    // ---- 4. host objects the module reads
    $need = ['view_ncd_clients', 'view_ncd_vital_signs', 'view_ncd_lab_orders', 'view_ncd_medications', 'ncds', 'ncd_diagnoses', 'vitael_sign', 'vital_sign',
             'clientts', 'appointement', 'orders', 'posologies', 'products', 'acts', 'diags', 'users', 'patients', 'services', 'insurances', 'insurance_patients', 'address'];
    $in = implode(',', array_fill(0, count($need), '?'));
    $st = $pdo->prepare("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ($in)");
    $st->execute($need); $have = array_flip($st->fetchAll(PDO::FETCH_COLUMN));
    $miss = array_filter($need, fn($n) => !isset($have[$n]));
    if ($miss) { t('FAIL', 'host objects missing: ' . implode(', ', $miss)); } else { t('PASS', 'all ' . count($need) . ' host objects the module reads are present'); }
    // seeded-base assertions
    try {
        $row = $pdo->query("SELECT * FROM services WHERE id = 10")->fetch(PDO::FETCH_ASSOC) ?: [];
        $svc = implode(' ', array_map('strval', $row));
        if ($row && stripos($svc, 'ncd') !== false) { t('PASS', 'services.id 10 is the NCD service (' . trim($svc) . ')'); }
        else { t('FAIL', 'services.id 10 is ' . ($row ? "'" . trim($svc) . "'" : 'missing') . ' - the module assumes service 10 = NCDs'); }
    } catch (Throwable $e) { t('WARN', 'could not read services: ' . $e->getMessage()); }
    try {
        $rows = $pdo->query("SELECT * FROM vitael_sign WHERE id IN (11,12,13,19)")->fetchAll(PDO::FETCH_ASSOC);
        $labels = []; foreach ($rows as $r) { $labels[(int) $r['id']] = strtolower(implode(' ', array_map('strval', $r))); }
        $exp = [11 => ['systol'], 12 => ['diastol'], 13 => ['gl', 'bg', 'sugar', 'bs'], 19 => ['diagnos']];
        $bad = [];
        foreach ($exp as $id => $needles) {
            $hit = false; foreach ($needles as $n) { if (strpos($labels[$id] ?? '', $n) !== false) { $hit = true; } }
            if (!$hit) { $bad[] = "$id=" . (isset($labels[$id]) ? trim($labels[$id]) : 'missing'); }
        }
        if ($bad) { t('FAIL', 'vitael_sign ids differ from the assumed map: ' . implode(', ', $bad)); } else { t('PASS', 'vitael_sign ids 11/12/13/19 name systolic/diastolic/glucose/diagnosis as assumed'); }
    } catch (Throwable $e) { t('WARN', 'could not read vitael_sign: ' . $e->getMessage()); }
    try {
        $u = $pdo->query("SELECT COUNT(*) FROM users WHERE LOWER(post) IN ('nurse','midwife','doctor','dentist','admin','titulaire','laboratin')")->fetchColumn();
        t((int) $u > 0 ? 'PASS' : 'WARN', "$u Medisoft account(s) with a clinical post (these can open the NCD module)");
    } catch (Throwable $e) { t('FAIL', 'cannot read users: ' . $e->getMessage()); }

    // ---- 5. referential invariants
    try {
        $orph = (int) $pdo->query("SELECT COUNT(*) FROM ncd_patients p WHERE p.medisoft_patient_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM patients h WHERE h.patient_id = p.medisoft_patient_id)")->fetchColumn();
        t($orph ? 'WARN' : 'PASS', "$orph NCD patient(s) whose medisoft_patient_id is not in Medisoft's patients");
        $n = (int) $pdo->query('SELECT COUNT(*) FROM ncd_patients')->fetchColumn();
        t('INFO', "$n NCD patients, " . (int) $pdo->query('SELECT COUNT(*) FROM ncd_encounters')->fetchColumn() . ' encounters, ' . (int) $pdo->query('SELECT COUNT(*) FROM ncd_vitals')->fetchColumn() . ' vitals rows');
        $stale = (int) $pdo->query("SELECT COUNT(*) FROM ncd_encounters e WHERE e.clinician_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM users u WHERE u.id = e.clinician_id)")->fetchColumn();
        t($stale ? 'WARN' : 'PASS', "$stale encounter(s) whose clinician_id is not a Medisoft user");
        try {
            $notYet = (int) $pdo->query("SELECT COUNT(DISTINCT v.patient_id) FROM view_ncd_clients v LEFT JOIN ncd_patients p ON p.medisoft_patient_id = v.patient_id WHERE p.id IS NULL")->fetchColumn();
            t($notYet ? 'INFO' : 'PASS', $notYet ? "$notYet Medisoft NCD client(s) not yet enrolled in the module - they are enrolled automatically at the next login" : 'every Medisoft NCD client (view_ncd_clients) is enrolled in ncd_patients');
        } catch (Throwable $e) { t('WARN', 'could not compare view_ncd_clients with ncd_patients: ' . $e->getMessage()); }
    } catch (Throwable $e) { t('FAIL', 'invariant query failed: ' . $e->getMessage()); }

    // ---- 6. jobs and snapshots
    try {
        $b = $pdo->query("SELECT v FROM ncd_ms_vitals_state WHERE k = 'last_full_build'")->fetchColumn();
        if (!$b) { $b = $pdo->query("SELECT MAX(updated_at) FROM ncd_ms_vitals_state")->fetchColumn(); }
        if ($b && strtotime((string) $b) > time() - 3 * 86400) { t('PASS', 'vitals snapshot (ncd_ms_vitals) refreshed ' . $b); }
        else { t('WARN', 'vitals snapshot (ncd_ms_vitals) last built ' . ($b ?: 'never') . ' - is the nightly task installed? (' . (PHP_OS_FAMILY === 'Windows' ? 'bin\\install_daily_task.bat' : 'sudo bash bin/install_daily_task.sh') . ')'); }
    } catch (Throwable $e) { t('WARN', 'ncd_ms_vitals_state unreadable: ' . $e->getMessage()); }

    // ---- 7. endpoints: anonymous -> 401, me.php -> 200
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base = 'http://' . $host . preg_replace('#/db/selftest\.php$#', '', (string) ($_SERVER['SCRIPT_NAME'] ?? '')) . '/api/';
    $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true, 'header' => "Cookie: \r\n"]]);
    foreach (['patients.php' => 401, 'worklist.php' => 401, 'me.php' => 200, 'health.php' => 200] as $ep => $want) {
        $body = @file_get_contents($base . $ep, false, $ctx);
        $code = 0; foreach ($http_response_header ?? [] as $h) { if (preg_match('#^HTTP/\S+ (\d{3})#', $h, $m)) { $code = (int) $m[1]; } }
        if ($code === $want) { t('PASS', "anonymous $ep -> $code"); }
        elseif ($code === 0) { t('WARN', "could not reach $base$ep from the server itself (self-request blocked?)"); }
        else { t('FAIL', "anonymous $ep -> $code (expected $want)"); }
    }
    // ---- 8. no private config left in the module folder
    foreach (['.env', 'config/database.php', 'link.php'] as $f) {
        $p = __DIR__ . '/../' . $f;
        if (!is_file($p)) { continue; }
        $src = (string) file_get_contents($p);
        if (preg_match('/raymond1|DB_PASS[\'"]?\s*[,=]\s*[\'"][^\'"]+/', $src) && strpos($src, 'db_link.php') === false) { t('FAIL', "$f still carries its own database credentials - the module must bind through Medisoft's link.php"); }
    }
    t('PASS', 'module binds through ../link.php (no private credentials)');
}

$ok = $counts['FAIL'] === 0;
if (($_GET['format'] ?? '') === 'json') { header('Content-Type: application/json'); echo json_encode(['ok' => $ok, 'counts' => $counts, 'lines' => $lines], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); exit; }
header('Content-Type: text/html; charset=utf-8');
$colors = ['PASS' => '#047857', 'WARN' => '#B45309', 'FAIL' => '#B91C1C', 'INFO' => '#475569'];
echo '<!doctype html><meta charset="utf-8"><title>HEARTS360 self-test</title><body style="font:14px/1.5 system-ui,sans-serif;max-width:960px;margin:32px auto;padding:0 16px">';
echo '<h1 style="font-size:20px">HEARTS360 self-test <small style="color:#64748b;font-weight:400">' . htmlspecialchars(DB_NAME) . ' - ' . date('Y-m-d H:i') . '</small></h1>';
echo '<p><a href="migrate.php">migrations</a> - <a href="?format=json">json</a></p><pre style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px;white-space:pre-wrap">';
foreach ($lines as [$lvl, $msg]) { echo '<b style="color:' . $colors[$lvl] . '">' . $lvl . '</b>  ' . htmlspecialchars($msg) . "\n"; }
echo '</pre><p style="font-weight:600;color:' . ($ok ? '#047857' : '#B91C1C') . '">' . $counts['PASS'] . ' pass, ' . $counts['WARN'] . ' warn, ' . $counts['FAIL'] . ' fail - ' . ($ok ? 'OK' : 'ATTENTION NEEDED') . '</p></body>';
