<?php
/* =============================================================================
   fp/db/selftest.php - live-deployment health check (Phase 6).
   Read-only: verifies the installed schema, the API's auth guard, the views,
   and the data invariants against the real database. Writes NOTHING.
   Run it any time; every line is PASS / WARN / FAIL with a summary at the end.
   Guarded: local access only.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$pass = 0; $warn = 0; $fail = 0;
function line(string $status, string $name, string $info = ''): void {
    global $pass, $warn, $fail;
    if ($status === 'PASS') $pass++; elseif ($status === 'WARN') $warn++; else $fail++;
    printf("%-4s %-58s %s\n", $status, $name, $info);
}

echo "<h2>FP module self-test</h2><pre>";
printf("Database: %s · %s\n\n", $dbh->query('SELECT DATABASE()')->fetchColumn(), date('Y-m-d H:i'));

/* ---- 1. schema objects ---- */
$TABLES = ['fp_methods','fp_enrollments','fp_consultations','fp_consultation_eligibility',
           'fp_consultation_rows','fp_appointments','fp_deliveries','fp_followups',
           'fp_followup_actions','fp_chw_assignments','fp_sms_queue','fp_stock_items','fp_stock_movements',
           'fp_method_acts','fp_billed_acts',
           /* One row per client, each behind its own endpoint. Both were absent
              from this list until 2026-09-11, so losing either would not have
              failed a single check - add every new table here. */
           'fp_obstetric_history',   /* migration 008 + 009 + 010 */
           'fp_clinical_screening',  /* migration 011 */
           'fp_lab_requests',        /* migration 012 - one row per VISIT */
           'fp_eligibility_working'  /* migration 013 - WHO MEC, autosaved */];
$VIEWS  = ['fp_v_deliveries','fp_v_pp_uptake_monthly','fp_v_missed_monthly'];
$missing = [];
foreach (array_merge($TABLES, $VIEWS) as $t) {
    $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$t]);
    if (!(int)$st->fetchColumn()) $missing[] = $t;
}
/* Counted, never written by hand: the old "All 18 ... 15 tables + 3 views" text
   stayed at 18 while the module grew to 20, so it read as a pass for objects it
   was no longer checking. */
line($missing ? 'FAIL' : 'PASS',
     'All ' . (count($TABLES) + count($VIEWS)) . ' fp_ objects installed',
     $missing ? 'missing: ' . implode(', ', $missing)
              : count($TABLES) . ' tables + ' . count($VIEWS) . ' views');

/* ---- 1b. schema is at the version the pulled code expects ----
   Files arrive at each centre by git pull; the database does not follow on its
   own. A centre running new code against an un-migrated database is the most
   likely failure after a deployment, and it does not announce itself - it shows
   up as one broken feature. Check it here so it fails loudly instead. */
$onDisk = array_values(array_filter(
    array_map('basename', glob(__DIR__ . '/migrations/*.php') ?: []),
    fn($f) => preg_match('/^\d{3}_/', $f)));
sort($onDisk);
if (!$onDisk) {
    line('WARN', 'Schema migrations', 'db/migrations/ is empty - nothing to check against');
} else {
    $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.tables
                         WHERE table_schema = DATABASE() AND table_name = 'fp_schema_migrations'");
    $st->execute();
    if (!(int)$st->fetchColumn()) {
        line('WARN', 'Schema migrations tracked', 'no ledger - run db/migrate.php?action=adopt');
    } else {
        $applied = $dbh->query("SELECT version FROM fp_schema_migrations")->fetchAll(PDO::FETCH_COLUMN);
        $pending = [];
        foreach ($onDisk as $f) {
            $v = substr($f, 0, 3);
            if (!in_array($v, $applied, true)) $pending[] = $v;
        }
        line($pending ? 'FAIL' : 'PASS', 'Database is at the code\'s schema version',
            $pending
                ? 'PENDING: ' . implode(', ', $pending) . ' - run db/migrate.php?action=up'
                : count($applied) . ' migration(s) applied');
    }
}

/* ---- 1c. this centre still matches the seeded base ----
   Every Medisoft install starts from the same seeded base, so FP ships one set
   of service / insurance ids to every centre by git rather than a per-centre
   config file. That is only safe while it stays true. A centre that adds an
   insurance scheme, or renumbers a service, gets no error - it gets silently
   wrong prices and an empty PF queue. Check it on every run instead. */
require_once __DIR__ . '/../api/site-constants.php';

$svc = null;
try {
    $st = $dbh->prepare("SELECT service FROM services WHERE id = ?");
    $st->execute([FP_SERVICE_ID]);
    $svc = $st->fetchColumn();
} catch (Throwable $e) { /* reported below */ }
$svcName = strtoupper(trim((string)$svc));
line(in_array($svcName, FP_SERVICE_NAMES, true) ? 'PASS' : 'FAIL',
     'services id ' . FP_SERVICE_ID . ' is the PF service',
     $svc === false || $svc === null ? 'no services row with that id'
        : ('"' . $svc . '"' . (in_array($svcName, FP_SERVICE_NAMES, true) ? '' : ' - FP would queue and bill the wrong service')));

/* Any insurance a real patient carries that the price map does not know falls
   back to the 'td' column in fp_insurance_for_patient() - wrong prices, no
   warning. This is the check that catches drift after go-live. */
try {
    $unmapped = [];
    $st = $dbh->query(
        "SELECT ip.insu_id, i.insurance, COUNT(*) AS n
         FROM patients p
         JOIN insurance_patients ip ON ip.id = p.insurance_id
         LEFT JOIN insurances i ON i.id = ip.insu_id
         GROUP BY ip.insu_id, i.insurance");
    foreach ($st as $r) {
        $id = (int)$r['insu_id'];
        if ($id > 0 && !array_key_exists($id, FP_PRICE_COLUMN_MAP)) {
            $unmapped[] = sprintf('%s (id %d, %s patients)', (string)$r['insurance'] ?: '?', $id, $r['n']);
        }
    }
    line($unmapped ? 'FAIL' : 'PASS', 'Every insurance in use has a price column',
        $unmapped
            ? 'unmapped: ' . implode('; ', $unmapped) . ' - add to FP_PRICE_COLUMN_MAP in api/site-constants.php'
            : count(FP_PRICE_COLUMN_MAP) . ' ids mapped');
} catch (Throwable $e) {
    line('WARN', 'Every insurance in use has a price column', $e->getMessage());
}

/* A renamed scheme keeps its id but changes meaning - report it rather than
   fail, since the price column may still be right. */
try {
    $renamed = [];
    $st = $dbh->query("SELECT id, insurance FROM insurances");
    foreach ($st as $r) {
        $id = (int)$r['id'];
        $expect = FP_INSURANCE_NAMES[$id] ?? null;
        if ($expect !== null && strcasecmp(trim((string)$r['insurance']), $expect) !== 0) {
            $renamed[] = sprintf('id %d: "%s" (seeded as "%s")', $id, $r['insurance'], $expect);
        }
    }
    line($renamed ? 'WARN' : 'PASS', 'Insurance names match the seeded base',
        $renamed ? implode('; ', $renamed) : count(FP_INSURANCE_NAMES) . ' names as seeded');
} catch (Throwable $e) {
    line('WARN', 'Insurance names match the seeded base', $e->getMessage());
}

/* ---- 2. views are queryable ---- */
foreach ($VIEWS as $v) {
    try { $n = (int)$dbh->query("SELECT COUNT(*) FROM `$v`")->fetchColumn(); line('PASS', "View $v queryable", "$n rows"); }
    catch (Throwable $e) { line('FAIL', "View $v queryable", $e->getMessage()); }
}

/* ---- 3. delivery view is linked to every maternity source ----
   Medisoft records births in two places - `maternity` (the maternity module's
   Delivery tab, what midwives actually use) and `maternal_records` (the
   standalone labour form). fp_v_deliveries must union whichever exist, or the
   postpartum tab, KPI A and the HMIS PPFP column silently read zero. */
try {
    $def = $dbh->query("SHOW CREATE VIEW fp_v_deliveries")->fetch();
    $sql = $def['Create View'] ?? '';
    $present = [];
    foreach (['maternity' => 'date_time_delivery', 'maternal_records' => 'delivery_datetime'] as $t => $col) {
        $q = $dbh->prepare("SELECT COUNT(*) FROM information_schema.columns
                            WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $q->execute([$t, $col]);
        if ((int)$q->fetchColumn() > 0) $present[] = $t;
    }
    $linked = array_values(array_filter($present, fn($t) => stripos($sql, $t) !== false));
    $missing = array_values(array_diff($present, $linked));
    if (!$present) {
        line('WARN', 'fp_v_deliveries reads the maternity sources', 'no maternity table on this database');
    } else {
        line($missing ? 'WARN' : 'PASS', 'fp_v_deliveries reads the maternity sources',
             $missing ? 'NOT reading: ' . implode(', ', $missing) . ' - run db/maternity-link.php?run=yes'
                      : 'linked: ' . implode(' + ', $linked) . ' (manual fallback kept)');
    }
    line(stripos($sql, 'discharge_date') !== false ? 'PASS' : 'WARN',
         'fp_v_deliveries carries discharge_date (HMIS PPFP needs it)',
         stripos($sql, 'discharge_date') !== false ? 'present' : 'missing - re-run db/maternity-link.php?run=yes');
} catch (Throwable $e) { line('FAIL', 'fp_v_deliveries definition readable', $e->getMessage()); }

/* ---- 4. API auth guard is live (HTTP loopback, no session cookie) ---- */
function probe(string $url): array {
    $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 8]]);
    $body = @file_get_contents($url, false, $ctx);
    $code = 0;
    foreach ($http_response_header ?? [] as $h) { if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) $code = (int)$m[1]; }
    return [$code, (string)$body];
}
/* Built from where this page is running (<root>/fp/db/selftest.php -> <root>/fp/api), so it
   is right under /hie/medisoft/fp, /rhie-medisoft-v-2026/fp or any other install path.
   Falls back to the old fixed address when the script path is not available. */
$fpUrlPath = rtrim(str_replace('\\', '/', dirname(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '')))), '/');
$fpPort    = (int)($_SERVER['SERVER_PORT'] ?? 80);
$base = 'http://127.0.0.1' . (($fpPort && $fpPort !== 80) ? ':' . $fpPort : '')
      . ($fpUrlPath !== '' ? $fpUrlPath : '/hie/medisoft/fp') . '/api';
[$code, $body] = probe("$base/worklist.php?view=today");
line($code === 401 && strpos($body, '"auth"') !== false ? 'PASS' : 'FAIL',
     'Anonymous request to worklist.php is rejected', "HTTP $code");
[$code, ] = probe("$base/clients.php");
line($code === 401 ? 'PASS' : 'FAIL', 'Anonymous request to clients.php is rejected', "HTTP $code");
[$code, $body] = probe("$base/session.php");
line($code === 200 && strpos($body, '"ok":true') !== false ? 'PASS' : 'FAIL',
     'session.php answers without a session (login-state probe)', "HTTP $code");

/* ---- 5. referential sanity (API-enforced - verify nothing slipped) ---- */
$checks = [
    ['fp_consultations rows with unknown patient',
     "SELECT COUNT(*) FROM fp_consultations c LEFT JOIN patients p ON p.patient_id = c.patient_id WHERE p.patient_id IS NULL"],
    ['fp_appointments rows with unknown patient',
     "SELECT COUNT(*) FROM fp_appointments a LEFT JOIN patients p ON p.patient_id = a.patient_id WHERE p.patient_id IS NULL"],
    ['fp_enrollments rows with unknown patient',
     "SELECT COUNT(*) FROM fp_enrollments e LEFT JOIN patients p ON p.patient_id = e.patient_id WHERE p.patient_id IS NULL"],
    ['completed consultations missing form_data',
     "SELECT COUNT(*) FROM fp_consultations WHERE status = 'completed' AND (form_data IS NULL OR JSON_LENGTH(form_data) = 0)"],
    ['scheduled appointments already in the past (missed rollover)',
     "SELECT COUNT(*) FROM fp_appointments WHERE status = 'scheduled' AND appt_date < CURDATE()"],
    ['stock items with negative quantity',
     "SELECT COUNT(*) FROM fp_stock_items WHERE current_qty < 0"],
];
foreach ($checks as [$name, $sql]) {
    $n = (int)$dbh->query($sql)->fetchColumn();
    line($n === 0 ? 'PASS' : ($name === 'scheduled appointments already in the past (missed rollover)' ? 'WARN' : 'FAIL'),
         $name, $n === 0 ? 'none' : "$n rows" . ($name === 'scheduled appointments already in the past (missed rollover)' ? ' (rolls over on next worklist load)' : ''));
}

/* ---- 6. stock ledger consistency (informational) ---- */
foreach ($dbh->query(
    "SELECT i.code, i.current_qty, COALESCE(SUM(m.delta),0) AS moved
     FROM fp_stock_items i LEFT JOIN fp_stock_movements m ON m.item_code = i.code
     GROUP BY i.code HAVING moved <> 0") as $r) {
    line('PASS', "Stock ledger {$r['code']}", "qty {$r['current_qty']}, movements sum {$r['moved']}");
}

/* ---- 7. attribution ---- */
$anon = (int)$dbh->query("SELECT COUNT(*) FROM fp_followup_actions WHERE done_by IS NULL")->fetchColumn();
line($anon === 0 ? 'PASS' : 'WARN', 'Follow-up actions carry a user id', $anon === 0 ? 'all attributed' : "$anon rows without done_by");
$anonC = (int)$dbh->query("SELECT COUNT(*) FROM fp_consultations WHERE provider_id IS NULL AND status = 'completed'")->fetchColumn();
line($anonC === 0 ? 'PASS' : 'WARN', 'Completed consultations carry a provider id', $anonC === 0 ? 'all attributed' : "$anonC rows without provider_id (pre-guard saves)");

/* ---- 8b. billing bridge ---- */
$hasBilling = (int)$dbh->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('fp_method_acts','fp_billed_acts')")->fetchColumn() === 2;
if (!$hasBilling) {
    line('WARN', 'Billing bridge installed (fp_method_acts, fp_billed_acts)', 'not installed - run db/install-billing.php?action=install');
} else {
    $rules = (int)$dbh->query("SELECT COUNT(*) FROM fp_method_acts WHERE active = 1")->fetchColumn();
    line($rules > 0 ? 'PASS' : 'WARN', 'Billing rules present', "$rules active rules");
    $dangling = (int)$dbh->query("SELECT COUNT(*) FROM fp_method_acts m LEFT JOIN acts a ON a.act_id = m.act_id WHERE m.active = 1 AND a.act_id IS NULL")->fetchColumn();
    line($dangling === 0 ? 'PASS' : 'WARN', 'Billing rules point at existing acts', $dangling === 0 ? 'all resolve' : "$dangling rules reference an act deleted from Tarification");
    $orphan = (int)$dbh->query("SELECT COUNT(*) FROM fp_billed_acts b LEFT JOIN orders o ON o.order_id = b.order_id WHERE o.order_id IS NULL")->fetchColumn();
    line($orphan === 0 ? 'PASS' : 'WARN', 'Billed acts log matches orders', $orphan === 0 ? 'every logged line exists in orders' : "$orphan logged lines no longer in orders");
    [$code, ] = probe("$base/billing.php?view=suggest&patient_id=1");
    line($code === 401 ? 'PASS' : 'FAIL', 'Anonymous request to billing.php is rejected', "HTTP $code");
}

/* ---- 8c. overview / paper form endpoints + lab row type ---- */
foreach (['overview.php?patient_id=1', 'paperform.php?patient_id=1', 'labs.php?view=catalog&patient_id=1',
          /* Reproductive history and medical history - the most sensitive data
             the module holds, and the last two endpoints without this check. */
          'obstetric.php?patient_id=1', 'clinical.php?patient_id=1',
          'lab-request.php?patient_id=1&date=2026-01-01',
          'eligibility.php?patient_id=1&date=2026-01-01',
          'followup-visit.php?patient_id=1', 'unfinished.php'] as $ep) {
    [$code, ] = probe("$base/$ep");
    line($code === 401 ? 'PASS' : 'FAIL', 'Anonymous request to ' . strtok($ep, '?') . ' is rejected', "HTTP $code");
}
$rowType = (string)$dbh->query("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'fp_consultation_rows' AND column_name = 'row_type'")->fetchColumn();
line(stripos($rowType, "'lab'") !== false ? 'PASS' : 'FAIL', "fp_consultation_rows.row_type accepts 'lab' rows",
     stripos($rowType, "'lab'") !== false ? 'ok' : 'missing - a consultation saved with lab requests would roll back; run db/install-billing.php?action=install');

/* ---- 8. host tables untouched by fp_ constraints ---- */
$fk = (int)$dbh->query(
    "SELECT COUNT(*) FROM information_schema.referential_constraints
     WHERE constraint_schema = DATABASE()
       AND constraint_name LIKE 'fp_%'
       AND referenced_table_name NOT LIKE 'fp_%'")->fetchColumn();
line($fk === 0 ? 'PASS' : 'FAIL', 'No fp_ foreign keys into host tables', $fk === 0 ? 'clean separation' : "$fk constraints");

printf("\nSUMMARY: %d pass, %d warn, %d fail\n", $pass, $warn, $fail);
echo $fail ? "STATUS: ATTENTION NEEDED" : ($warn ? "STATUS: OK (with warnings)" : "STATUS: HEALTHY");
echo "</pre>";
