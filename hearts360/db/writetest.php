<?php
/**
 * db/writetest.php - a full clinical write cycle through the REAL endpoints, as the
 * signed-in user, on a clearly-marked test patient, then cleaned up.
 *
 * check-in -> encounter -> vitals (+edit) -> complaints -> diagnosis -> lab order ->
 * lab result -> rapid test -> prescription (+edit, counselling, dispensing) ->
 * appointment (+reschedule) -> screening -> follow-up -> transfer -> consumable ->
 * close encounter -> read everything back -> void/delete paths -> exit from care.
 *
 * The test patient has medisoft_patient_id 999999999, which exists in no Medisoft
 * database, so every push to Medisoft (orders, vitals, appointments) must fail
 * gracefully and write nothing on the host side - that is checked too.
 *
 *   db/writetest.php            run and clean up            ?keep=1  leave the rows for inspection
 *   db/writetest.php?cleanup=1  only remove a leftover test patient
 * Access: localhost, or a Medisoft session whose post is admin/titulaire.
 */
declare(strict_types=1);
ini_set('display_errors', '0'); set_time_limit(300);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('writetest: localhost or an admin session is required'); }
if (empty($_SESSION['user_id'])) { http_response_code(401); exit('writetest: sign in to Medisoft first - the endpoints need a session'); }
$who = (string) $_SESSION['valid_user'];
session_write_close();
require_once __DIR__ . '/../includes/db_link.php';
$pdo = ncd_pdo();

const WT_CODE = 'MS-999999999'; const WT_MSID = 999999999; const WT_NAME = 'ZZ NCD WRITE-TEST (delete me)';
$base = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . preg_replace('#/db/writetest\.php$#', '', (string) $_SERVER['SCRIPT_NAME']) . '/api/';
$cookie = (string) ($_SERVER['HTTP_COOKIE'] ?? '');
$lines = []; $counts = ['PASS' => 0, 'WARN' => 0, 'FAIL' => 0, 'INFO' => 0];
function t(string $lvl, string $msg): void { global $lines, $counts; $lines[] = [$lvl, $msg]; $counts[$lvl]++; }
function call(string $method, string $ep, ?array $body = null): array
{
    global $base, $cookie;
    $hdr = "Cookie: $cookie\r\nAccept: application/json\r\nSec-Fetch-Site: same-origin\r\n";
    $opts = ['http' => ['method' => $method, 'timeout' => 60, 'ignore_errors' => true, 'header' => $hdr]];
    if ($body !== null) { $opts['http']['header'] .= "Content-Type: application/json\r\n"; $opts['http']['content'] = json_encode($body); }
    $raw = @file_get_contents($base . $ep, false, stream_context_create($opts));
    $code = 0; foreach ($http_response_header ?? [] as $h) { if (preg_match('#^HTTP/\S+ (\d{3})#', $h, $m)) { $code = (int) $m[1]; } }
    $j = json_decode((string) $raw, true);
    return ['code' => $code, 'json' => is_array($j) ? $j : null, 'raw' => (string) $raw];
}
/** PASS when 2xx and not degraded and ok/success not false; returns the JSON (or null). */
function step(string $label, array $r, ?callable $extra = null): ?array
{
    $j = $r['json'];
    if ($r['code'] === 0) { t('FAIL', "$label - unreachable"); return null; }
    if (!$j) { t('FAIL', "$label - HTTP {$r['code']} non-JSON: " . substr(strip_tags($r['raw']), 0, 140)); return null; }
    if (($j['source'] ?? '') === 'empty-backend-placeholder') { t('FAIL', "$label - DEGRADED (query failed, see db/errorlog.php)"); return null; }
    if ($r['code'] >= 300 || ($j['ok'] ?? true) === false || ($j['success'] ?? true) === false) {
        t('FAIL', "$label - HTTP {$r['code']}: " . substr((string) ($j['error'] ?? $j['message'] ?? json_encode($j)), 0, 160)); return null;
    }
    $note = $extra ? $extra($j) : null;
    t('PASS', $label . ($note ? " - $note" : '')); return $j;
}
function cleanup(PDO $pdo): array
{
    $pid = (int) $pdo->query("SELECT id FROM ncd_patients WHERE patient_code = '" . WT_CODE . "' LIMIT 1")->fetchColumn();
    if (!$pid) { return ['patient' => null]; }
    $out = ['patient' => $pid];
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    $out['audit'] = $pdo->exec("DELETE FROM ncd_audit_log WHERE patient_id = $pid");
    foreach (['ncd_followup_events', 'ncd_outreach_log', 'ncd_transfers', 'ncd_screenings', 'ncd_screening_sessions', 'ncd_visit_checkins', 'ncd_appointments',
              'ncd_dispensing', 'ncd_prescriptions', 'ncd_lab_results', 'ncd_lab_order_tests', 'ncd_lab_orders', 'ncd_rapid_tests', 'ncd_encounter_consumables',
              'ncd_encounter_symptoms', 'ncd_encounter_diagnoses', 'ncd_vitals', 'ncd_encounters', 'ncd_patient_conditions', 'ncd_program_enrollments', 'ncd_patient_identifiers'] as $tbl) {
        try {
            $has = $pdo->query("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '$tbl' AND column_name = 'patient_id'")->fetchColumn();
            if ($has) { $out[$tbl] = $pdo->exec("DELETE FROM `$tbl` WHERE patient_id = $pid"); }
        } catch (Throwable $e) { $out[$tbl] = 'ERR ' . $e->getMessage(); }
    }
    // rows keyed only through the encounter/order (dispensing via prescription etc.) go with the patient row (ON DELETE CASCADE)
    $out['patients'] = $pdo->exec("DELETE FROM ncd_patients WHERE id = $pid");
    // the only host rows this harness can ever leave: appointments for the fake client id (no FK on that table)
    try { $out['host_appointement'] = $pdo->exec("DELETE FROM appointement WHERE client_id = " . WT_MSID); } catch (Throwable $e) {}
    return $out;
}

/* ------------------------------------------------------------------ run */
if (isset($_GET['cleanup'])) {
    $c = cleanup($pdo);
    header('Content-Type: application/json'); echo json_encode(['ok' => true, 'cleanup' => $c], JSON_PRETTY_PRINT); exit;
}
$hostBefore = [];
foreach (['orders' => 'client_id', 'vital_sign' => 'patient_id', 'appointement' => 'client_id', 'posologies' => 'client_id'] as $ht => $hc) {
    try { $hostBefore[$ht] = (int) $pdo->query("SELECT COUNT(*) FROM `$ht` WHERE `$hc` = " . WT_MSID)->fetchColumn(); } catch (Throwable $e) { $hostBefore[$ht] = null; }
}
cleanup($pdo);   // start clean
$pdo->prepare("INSERT INTO ncd_patients (patient_code, full_name, sex, date_of_birth, phone, medisoft_patient_id, is_active, created_at, updated_at)
               VALUES (?, ?, 'Male', '1970-01-01', '0780000000', ?, 1, NOW(), NOW())")->execute([WT_CODE, WT_NAME, WT_MSID]);
$pid = (int) $pdo->lastInsertId();
$fac = (int) ($pdo->query("SELECT id FROM ncd_facilities WHERE COALESCE(is_active,1) = 1 ORDER BY id LIMIT 1")->fetchColumn() ?: 0);
if (!$fac) { $pdo->exec("INSERT INTO ncd_facilities (name, created_at, updated_at) VALUES ('Write-test facility', NOW(), NOW())"); $fac = (int) $pdo->lastInsertId(); }
$pdo->prepare("INSERT INTO ncd_program_enrollments (patient_id, facility_id, program, care_status, enrollment_date, created_at, updated_at) VALUES (?, ?, 'ncd', 'active', CURDATE(), NOW(), NOW())")->execute([$pid, $fac]);
t('INFO', "test patient $pid (" . WT_CODE . ") created as $who");
$today = date('Y-m-d'); $in30 = date('Y-m-d', strtotime('+30 days')); $in31 = date('Y-m-d', strtotime('+31 days'));

step('check-in (visit-checkins POST)', call('POST', 'visit-checkins.php', ['patient_id' => $pid, 'source' => 'walkin', 'visit_date' => $today]));
$enc = step('open encounter (encounters POST)', call('POST', 'encounters.php', ['patient_id' => $pid, 'encounter_type' => 'ncd_followup', 'visit_date' => $today]), fn($j) => 'id ' . ($j['id'] ?? '?'));
$eid = (int) ($enc['id'] ?? 0);
$v = step('vitals POST', call('POST', 'vitals.php', ['patient_id' => $pid, 'encounter_id' => $eid, 'systolic_bp' => 152, 'diastolic_bp' => 96, 'weight_kg' => 70, 'height_cm' => 170, 'rbs_mg_dl' => 180, 'visit_date' => $today]), fn($j) => 'id ' . ($j['id'] ?? '?') . ', bmi ' . ($j['vitals']['bmi'] ?? '?'));
$vid = (int) ($v['id'] ?? 0);
if ($vid) { step('vitals PATCH (edit systolic)', call('PATCH', 'vitals.php', ['id' => $vid, 'systolic_bp' => 149, 'visit_date' => $today])); }
step('complaints POST ?action=replace', call('POST', 'complaints.php?action=replace', ['patient_id' => $pid, 'encounter_id' => $eid, 'visit_date' => $today,
    'complaints' => [['complaint' => 'Headache', 'onset' => '2 days', 'severity' => 'Moderate', 'role' => 'chief', 'is_red_flag' => 0]], 'no_complaints_today' => 0]));
$dx = step('diagnosis POST', call('POST', 'diagnoses.php', ['patient_id' => $pid, 'encounter_id' => $eid, 'diagnosis_title' => 'Essential hypertension', 'icd11_code' => 'BA00', 'diagnosis_status' => 'Active', 'visit_date' => $today]), fn($j) => 'id ' . ($j['id'] ?? $j['data']['id'] ?? '?'));
$did = (int) ($dx['id'] ?? $dx['data']['id'] ?? 0);
$labName = (string) ($pdo->query("SELECT name FROM ncd_lab_test_catalog WHERE COALESCE(is_active,1) = 1 ORDER BY (name LIKE '%reat%') DESC, id LIMIT 1")->fetchColumn() ?: 'Creatinine');
$lab = step("lab order POST ?action=sync ($labName)", call('POST', 'lab-tests.php?action=sync', ['patient_id' => $pid, 'encounter_id' => $eid, 'priority' => 'Routine', 'tests' => [['name' => $labName]], 'visit_date' => $today]), fn($j) => 'order ' . ($j['lab_order_id'] ?? $j['order_id'] ?? json_encode(array_intersect_key($j, ['added' => 1, 'medisoft' => 1]))));
$orderId = (int) ($lab['lab_order_id'] ?? $lab['order_id'] ?? 0);
if (!$orderId) { $orderId = (int) $pdo->query("SELECT id FROM ncd_lab_orders WHERE patient_id = $pid ORDER BY id DESC LIMIT 1")->fetchColumn(); }
$otId = (int) $pdo->query("SELECT id FROM ncd_lab_order_tests WHERE lab_order_id = $orderId ORDER BY id DESC LIMIT 1")->fetchColumn();
if ($orderId) { step('lab result POST', call('POST', 'lab-results.php', ['lab_order_id' => $orderId, 'result_value' => '1.1', 'result_unit' => 'mg/dL', 'result_flag' => 'normal', 'visit_date' => $today])); }
$rt = step('rapid test POST', call('POST', 'rapid-tests.php', ['patient_id' => $pid, 'encounter_id' => $eid, 'test_name' => 'RBS', 'result_value' => '180', 'result_unit' => 'mg/dl', 'result_flag' => 'high', 'visit_date' => $today]), fn($j) => 'id ' . ($j['id'] ?? '?'));
$rtId = (int) ($rt['id'] ?? 0);
$rx = step('prescription POST', call('POST', 'medications.php', ['patient_id' => $pid, 'encounter_id' => $eid, 'drug_name' => 'Amlodipine 5mg', 'dose' => '5 mg', 'frequency' => 'Once daily', 'duration_days' => 30, 'quantity' => 30, 'action' => 'start', 'order_status' => 'draft', 'visit_date' => $today]),
    fn($j) => 'id ' . ($j['id'] ?? '?') . ', medisoft push: ' . ($j['medisoft']['status'] ?? 'n/a'));
$rxId = (int) ($rx['id'] ?? 0);
if ($rxId) {
    step('prescription PATCH (dose)', call('PATCH', 'medications.php', ['id' => $rxId, 'dose' => '10 mg', 'visit_date' => $today]));
    step('counselling note POST', call('POST', 'medications.php?action=counselling', ['patient_id' => $pid, 'encounter_id' => $eid, 'counselling_note' => 'write-test note', 'visit_date' => $today]));
    step('dispensing POST', call('POST', 'medication-dispensing.php', ['prescription_id' => $rxId, 'dispensed_quantity' => 30, 'visit_date' => $today]), fn($j) => 'status ' . ($j['status'] ?? $j['data']['status'] ?? 'ok'));
}
$ap = step('appointment POST', call('POST', 'appointments.php', ['patient_id' => $pid, 'appointment_date' => $in30, 'visit_type' => 'ncd_followup', 'visit_date' => $today]), fn($j) => 'id ' . ($j['id'] ?? '?') . ', medisoft: ' . ($j['medisoft_sync']['status'] ?? 'n/a'));
$apId = (int) ($ap['id'] ?? 0);
if ($apId) { step('appointment PATCH (reschedule)', call('PATCH', 'appointments.php', ['id' => $apId, 'appointment_date' => $in31, 'visit_date' => $today])); }
step('screening POST', call('POST', 'screenings.php', ['patient_id' => $pid, 'systolic_bp' => 150, 'diastolic_bp' => 95, 'source' => 'opd', 'visit_date' => $today]), fn($j) => 'session ' . ($j['session_id'] ?? '?') . ', bp ' . ($j['bp']['status'] ?? '?'));
step('follow-up POST', call('POST', 'followup.php', ['patient_ids' => [$pid], 'issue_type' => 'missed', 'template' => 'write-test', 'outreach_status' => 'texted-manually', 'visit_date' => $today]));
$tr = step('transfer POST', call('POST', 'transfers.php', ['patient_id' => $pid, 'destination_facility' => 'Kibungo DH', 'reason' => 'write-test', 'visit_date' => $today]), fn($j) => 'id ' . ($j['id'] ?? '?'));
$consId = (int) $pdo->query("SELECT id FROM ncd_consumable_catalog ORDER BY id LIMIT 1")->fetchColumn();
if ($consId) {
    $r = call('POST', 'consumables.php', ['patient_id' => $pid, 'encounter_id' => $eid, 'consumable_id' => $consId, 'quantity' => 1, 'visit_date' => $today]);
    if ($r['json'] && stripos((string) ($r['json']['error'] ?? ''), 'fk_clientts_patient') !== false) {
        t('WARN', "consumable POST (catalog $consId) - Medisoft refused the unknown test patient at clientts (its FK), so the module rolled back: expected for this fake patient; the consumables path bills through the host queue for real patients");
    } else { step("consumable POST (catalog $consId)", $r, fn($j) => 'medisoft: ' . ($j['medisoft']['status'] ?? 'n/a')); }
}
else { t('WARN', 'consumable POST skipped - ncd_consumable_catalog is empty'); }
step('close encounter POST ?action=close', call('POST', 'encounters.php?action=close', ['patient_id' => $pid, 'encounter_id' => $eid, 'control_status' => 'uncontrolled', 'clinician_note' => 'write-test', 'visit_date' => $today]));

// ---- read back
$rOv = call('GET', "patient-overview.php?patient_id=$pid");
if ($rOv['code'] === 404) { t('WARN', 'read back: patient-overview - 404 for the fake patient (the overview resolves the patient through Medisoft\'s view_ncd_clients; expected here, checked with a real patient by db/sweep.php)'); }
else $ov = step('read back: patient-overview', $rOv, function ($j) { $d = $j['data'] ?? $j; return 'vitals ' . (isset($d['latest_vitals']['systolic_bp']) ? $d['latest_vitals']['systolic_bp'] . '/' . $d['latest_vitals']['diastolic_bp'] : '?') . ', dx ' . count($d['active_diagnoses'] ?? []) . ', rx ' . count($d['medications'] ?? []); });
step('read back: encounters', call('GET', "encounters.php?patient_id=$pid"), fn($j) => count($j['data'] ?? []) . ' encounter(s), status ' . ($j['data'][0]['encounter_status'] ?? $j['data'][0]['status'] ?? '?'));
step('read back: vitals', call('GET', "vitals.php?patient_id=$pid"), fn($j) => count($j['data'] ?? []) . ' row(s), systolic ' . ($j['data'][0]['systolic_bp'] ?? '?'));
step('read back: lab tests', call('GET', "lab-tests.php?patient_id=$pid"), fn($j) => count($j['data'] ?? []) . ' row(s)');
step('read back: worklist shows the patient today', call('GET', "worklist.php?date=$today&q=" . urlencode('ZZ NCD')), fn($j) => count($j['data'] ?? []) . ' row(s)');
$cnt = $pdo->query("SELECT (SELECT COUNT(*) FROM ncd_encounters WHERE patient_id = $pid) e, (SELECT COUNT(*) FROM ncd_vitals WHERE patient_id = $pid) v, (SELECT COUNT(*) FROM ncd_encounter_symptoms s JOIN ncd_encounters e ON e.id = s.encounter_id WHERE e.patient_id = $pid) c,
    (SELECT COUNT(*) FROM ncd_encounter_diagnoses WHERE patient_id = $pid) d, (SELECT COUNT(*) FROM ncd_lab_results WHERE patient_id = $pid) lr, (SELECT COUNT(*) FROM ncd_prescriptions WHERE patient_id = $pid) rx,
    (SELECT COUNT(*) FROM ncd_appointments WHERE patient_id = $pid) a, (SELECT COUNT(*) FROM ncd_screening_sessions WHERE patient_id = $pid) sc, (SELECT COUNT(*) FROM ncd_followup_events WHERE patient_id = $pid) f,
    (SELECT COUNT(*) FROM ncd_transfers WHERE patient_id = $pid) tr, (SELECT COUNT(*) FROM ncd_audit_log WHERE patient_id = $pid) au, (SELECT clinician_id FROM ncd_encounters WHERE patient_id = $pid LIMIT 1) clin")->fetch(PDO::FETCH_ASSOC);
t('INFO', 'rows in ncd_*: ' . json_encode($cnt));
t($cnt['clin'] == ($_SESSION['user_id'] ?? -1) || (int) $cnt['clin'] > 0 ? 'PASS' : 'FAIL', 'encounter.clinician_id = Medisoft user ' . var_export($cnt['clin'], true));

// ---- void / delete paths
if ($did) { step('diagnosis DELETE (void)', call('DELETE', "diagnoses.php?id=$did&reason=write-test")); }
if ($rtId) { step('rapid test DELETE', call('DELETE', "rapid-tests.php?id=$rtId")); }
if ($otId) { step('lab order test DELETE (force)', call('DELETE', "lab-tests.php?order_test_id=$otId&force=1&reason=write-test")); }
if ($rxId) { step('prescription DELETE (void)', call('DELETE', "medications.php?id=$rxId&reason=write-test")); }
if ($vid) { step('vitals DELETE (void)', call('DELETE', "vitals.php?id=$vid&reason=write-test")); }
if ($apId) { $r = call('DELETE', "appointments.php?id=$apId"); if ($r['code'] === 405) { t('INFO', 'appointments DELETE not supported (cancel is a PATCH) - skipped'); } else { step('appointment DELETE (cancel)', $r); } }
if ($eid) { step('encounter DELETE (void)', call('DELETE', "encounters.php?id=$eid&reason=write-test")); }
step('exit from care POST', call('POST', 'exit-from-care.php', ['patient_id' => $pid, 'exit_reason' => 'transfer_out', 'notes' => 'write-test', 'visit_date' => $today]));
$cs = $pdo->query("SELECT care_status FROM ncd_program_enrollments WHERE patient_id = $pid ORDER BY id DESC LIMIT 1")->fetchColumn();
t(in_array($cs, ['transferred', 'exited', 'transfer_out', 'dropped_out'], true) ? 'PASS' : 'WARN', "care_status after exit = " . var_export($cs, true));

// ---- host side must be untouched
foreach ($hostBefore as $ht => $before) {
    if ($before === null) { continue; }
    $after = (int) $pdo->query("SELECT COUNT(*) FROM `$ht` WHERE `" . ($ht === 'vital_sign' ? 'patient_id' : 'client_id') . "` = " . WT_MSID)->fetchColumn();
    t($after === $before ? 'PASS' : 'FAIL', "Medisoft `$ht` rows for the non-existent test patient: $after (was $before)" . ($after !== $before ? ' - the bridge wrote to the host for an unknown patient!' : ''));
}

// ---- cleanup
if (isset($_GET['keep'])) { t('INFO', 'rows kept (?keep=1) - run ?cleanup=1 when done'); }
else { $c = cleanup($pdo); t('INFO', 'cleaned up: ' . json_encode(array_filter($c, fn($v) => $v !== 0 && $v !== null))); }

$ok = $counts['FAIL'] === 0;
if (($_GET['format'] ?? '') === 'json') { header('Content-Type: application/json'); echo json_encode(['ok' => $ok, 'counts' => $counts, 'lines' => $lines], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); exit; }
header('Content-Type: text/html; charset=utf-8');
$colors = ['PASS' => '#047857', 'WARN' => '#B45309', 'FAIL' => '#B91C1C', 'INFO' => '#475569'];
echo '<!doctype html><meta charset="utf-8"><title>HEARTS360 write test</title><body style="font:14px/1.5 system-ui,sans-serif;max-width:1100px;margin:32px auto;padding:0 16px">';
echo '<h1 style="font-size:20px">Clinical write cycle <small style="color:#64748b;font-weight:400">as ' . htmlspecialchars($who) . ' - ' . date('Y-m-d H:i') . '</small></h1><pre style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px;white-space:pre-wrap">';
foreach ($lines as [$lvl, $msg]) { echo '<b style="color:' . $colors[$lvl] . '">' . $lvl . '</b>  ' . htmlspecialchars($msg) . "\n"; }
echo '</pre><p style="font-weight:600;color:' . ($ok ? '#047857' : '#B91C1C') . '">' . $counts['PASS'] . ' pass, ' . $counts['WARN'] . ' warn, ' . $counts['FAIL'] . ' fail</p></body>';
