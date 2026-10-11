<?php
/**
 * db/sweep.php - call every read endpoint AS THE SIGNED-IN USER and report which
 * ones degrade (safe_endpoint turns a failed GET into ok:true + "empty-backend-
 * placeholder" - the silent-failure trap). Read-only. ?format=json
 * Access: localhost, or a Medisoft session whose post is admin/titulaire.
 */
declare(strict_types=1);
ini_set('display_errors', '0'); set_time_limit(300);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('sweep: localhost or an admin session is required'); }
session_write_close();   // release the session file so the self-requests below can read it

$pid = (int) ($_GET['patient_id'] ?? 0);
require_once __DIR__ . '/../includes/db_link.php';
if ($pid <= 0) { try { $pid = (int) ncd_pdo()->query('SELECT id FROM ncd_patients ORDER BY id DESC LIMIT 1')->fetchColumn(); } catch (Throwable $e) { $pid = 1; } }
$today = date('Y-m-d'); $m = date('Y-m'); $from = date('Y-m-01');
$eps = ['me.php', 'health.php', 'users.php', "patients.php?limit=5", 'worklist.php', 'worklist-summary.php', 'dashboard.php', 'facility-dashboard.php?fresh=1',
        'followup.php', "appointment-report.php?from=$from&to=$today", "daily-activity-report.php?date=$today", "reports-hmis.php?month=$m", 'settings.php',
        'medication-stock.php', 'catalogs.php?type=all', 'screenings.php?limit=5', 'screenings-unified.php', 'transfers.php', 'ms-vitals.php?action=status', 'facilities.php',
        "vitals-trends.php?patient_id=$pid", "patient-overview.php?patient_id=$pid", "encounters.php?patient_id=$pid", "medications.php?patient_id=$pid&nurse_only=1",
        "lab-tests.php?patient_id=$pid", "appointments.php?patient_id=$pid", "complaints.php?patient_id=$pid", "diagnoses.php?patient_id=$pid", "rapid-tests.php?patient_id=$pid",
        "vitals.php?patient_id=$pid", "ncd-diagnoses.php?patient_id=$pid", "visit-checkins.php?date=$today", 'medisoft-products.php?q=amlo', 'medisoft-acts.php', 'acts.php', 'locations.php'];
$base = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . preg_replace('#/db/sweep\.php$#', '', (string) $_SERVER['SCRIPT_NAME']) . '/api/';
$cookie = (string) ($_SERVER['HTTP_COOKIE'] ?? '');
$rows = [];
foreach ($eps as $ep) {
    $t0 = microtime(true);
    $ctx = stream_context_create(['http' => ['timeout' => 60, 'ignore_errors' => true, 'header' => "Cookie: $cookie\r\nAccept: application/json\r\n"]]);
    $body = @file_get_contents($base . $ep, false, $ctx);
    $code = 0; foreach ($http_response_header ?? [] as $h) { if (preg_match('#^HTTP/\S+ (\d{3})#', $h, $mm)) { $code = (int) $mm[1]; } }
    $ms = (int) round((microtime(true) - $t0) * 1000);
    $j = json_decode((string) $body, true);
    if ($body === false || $code === 0) { $lvl = 'FAIL'; $note = 'unreachable'; }
    elseif (!is_array($j)) { $lvl = 'FAIL'; $note = 'non-JSON: ' . substr(strip_tags((string) $body), 0, 120); }
    elseif (($j['source'] ?? '') === 'empty-backend-placeholder') { $lvl = 'FAIL'; $note = 'DEGRADED (query failed; see Apache error.log for "PDO error")'; }
    elseif (($j['ok'] ?? true) === false || ($j['success'] ?? true) === false) { $lvl = $code >= 500 ? 'FAIL' : 'WARN'; $note = 'error: ' . substr((string) ($j['error'] ?? $j['message'] ?? ''), 0, 110); }
    else { $d = $j['data'] ?? $j; $lvl = 'PASS'; $note = is_array($d) && array_is_list($d) ? 'rows=' . count($d) : 'keys=' . implode(',', array_slice(array_keys((array) $d), 0, 6)); }
    if ($lvl === 'PASS' && $ms > 4000) { $lvl = 'WARN'; $note .= ' - SLOW'; }
    $rows[] = [$lvl, sprintf('%-46s %3d %5dms  %s', $ep, $code, $ms, $note)];
}
/* One rule set (2026-09-30): the HTN facility dashboard and the register's Hypertension tab
   must give the same figures for the same concepts. */
$get = static function (string $ep) use ($base, $cookie) {
    $ctx = stream_context_create(['http' => ['timeout' => 90, 'ignore_errors' => true, 'header' => "Cookie: $cookie\r\nAccept: application/json\r\n"]]);
    $j = json_decode((string) @file_get_contents($base . $ep, false, $ctx), true);
    return is_array($j) ? $j : [];
};
foreach (['all', 'htn', 'dm'] as $dx) {
    $fd = $get('facility-dashboard.php?fresh=1&dx=' . $dx); $reg = $get('patients.php?summary=1&dx=' . $dx . '&fresh=1');
    $k = $fd['kpis'] ?? []; $r = $reg['data'] ?? [];
    if ($k && $r) {
        $pairs = [
            ['registered', (int) ($k['registered'] ?? -1), (int) ($r['total'] ?? -2)],
            ['under care', (int) ($k['uc'] ?? -1), (int) ($r['active'] ?? -2)],
            ['lost to follow-up (12 mo)', (int) ($k['ltfu_n'] ?? -1), (int) ($r['lost'] ?? -2)],
            ['controlled', (int) ($k['ctrl_n'] ?? -1), (int) ($r['controlled'] ?? -2)],
            ['uncontrolled', (int) ($k['unc_n'] ?? -1), (int) ($r['uncontrolled'] ?? -2)],
            ['no reading 3+ months', (int) ($k['nv_n'] ?? -1), (int) ($r['no_recent_reading'] ?? -2)],
            ['missed appointments', (int) ($k['overdue_n'] ?? -1), (int) ($r['missed_appt'] ?? -2)],
            ['not seen 6+ months', (int) ($k['preltfu_n'] ?? -1), (int) ($r['not_seen_6m'] ?? -2)],
        ];
        foreach ($pairs as [$what, $a, $b]) {
            $rows[] = [$a === $b ? 'PASS' : 'FAIL', sprintf('%-46s dashboard %5d  register %-6s %5d', "consistency [$dx]: $what", $a, $dx, $b)];
        }
    } else {
        $rows[] = ['FAIL', "consistency [$dx]: could not load facility-dashboard.php and patients.php?summary=1 to compare"];
    }
    /* the disease-tab badge (cohort_counts, read by both pages' tabs) must equal that tab's own registered total */
    $cc = $reg['cohort_counts'][$dx] ?? null;
    if ($cc !== null && $r) {
        $rows[] = [(int) $cc === (int) ($r['total'] ?? -1) ? 'PASS' : 'FAIL', sprintf('%-46s tab %5d  cards %-6s %5d', "consistency [$dx]: tab badge = registered", (int) $cc, $dx, (int) ($r['total'] ?? -1))];
    } else {
        $rows[] = ['FAIL', "consistency [$dx]: patients.php?summary=1 did not return cohort_counts"];
    }
}
$counts = array_count_values(array_column($rows, 0)) + ['PASS' => 0, 'WARN' => 0, 'FAIL' => 0];
if (($_GET['format'] ?? '') === 'json') { header('Content-Type: application/json'); echo json_encode(['ok' => $counts['FAIL'] === 0, 'counts' => $counts, 'patient_id' => $pid, 'lines' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); exit; }
header('Content-Type: text/html; charset=utf-8');
$colors = ['PASS' => '#047857', 'WARN' => '#B45309', 'FAIL' => '#B91C1C'];
echo '<!doctype html><meta charset="utf-8"><title>HEARTS360 endpoint sweep</title><body style="font:14px/1.5 system-ui,sans-serif;max-width:1100px;margin:32px auto;padding:0 16px">';
echo '<h1 style="font-size:20px">Endpoint sweep <small style="color:#64748b;font-weight:400">as ' . htmlspecialchars((string) ($_SESSION['valid_user'] ?? 'localhost')) . ' - patient ' . $pid . '</small></h1><pre style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px;white-space:pre-wrap">';
foreach ($rows as [$lvl, $msg]) { echo '<b style="color:' . $colors[$lvl] . '">' . $lvl . '</b>  ' . htmlspecialchars($msg) . "\n"; }
echo '</pre><p style="font-weight:600">' . $counts['PASS'] . ' pass, ' . $counts['WARN'] . ' warn, ' . $counts['FAIL'] . ' fail</p></body>';
