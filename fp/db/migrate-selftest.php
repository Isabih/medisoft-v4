<?php
/* =============================================================================
   fp/db/migrate-selftest.php - prove a FRESH install works, without a fresh site
   -----------------------------------------------------------------------------
   The migration runner has one path that cannot be exercised on a centre that
   already has FP: installing from nothing. An untested fresh path is exactly
   the one that fails at a new health centre, in front of the client, with no
   way back.

   So this page builds a disposable database next to the real one, copies the
   STRUCTURE (never the data) of the host tables the migrations read, runs every
   migration against it from zero, checks the result, and drops it again.

   The real database is only ever READ - `CREATE TABLE ... LIKE` copies a
   definition, not rows.

   SAFETY - the scratch database name is derived, never supplied:
     * it is always <current database> . '_fpmig_test'
     * DROP is refused unless the name ends with that exact suffix
     * DROP is refused if the name equals the live database
   Nothing else on the server is touched.

   Local access only.
     (default)   explain, and show what it would do
     ?run=yes    build, migrate, verify, drop
     ?keep=1     with ?run=yes: leave the scratch database for inspection
   ============================================================================= */

error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(600);
header('Content-Type: text/html; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

const FP_TEST_SUFFIX = '_fpmig_test';

/* Host tables the migrations read. Structure only - no rows are copied, so
   migration 002 finds an empty `acts` and seeds zero billing rules. That is a
   faithful picture of a centre whose tarification has no contraceptive acts
   yet, and the migration must survive it. */
const FP_HOST_DEPS = ['acts', 'consommables', 'patients', 'upid_patients',
                      'maternity', 'maternal_records'];

$live = (string)$dbh->query('SELECT DATABASE()')->fetchColumn();
$test = $live . FP_TEST_SUFFIX;

echo "<h2>FP migrations - fresh-install self-test</h2><pre>";
printf("Live database    : %s   (read-only here)\n", htmlspecialchars($live));
printf("Scratch database : %s   (created and dropped by this page)\n\n", htmlspecialchars($test));

/* ---- the drop guard ------------------------------------------------------ */
function fp_test_drop(PDO $dbh, string $name, string $live): void {
    if ($name === $live)                             throw new RuntimeException('refusing to drop the live database');
    if (!str_ends_with($name, FP_TEST_SUFFIX))       throw new RuntimeException('refusing to drop a database without the test suffix');
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name))     throw new RuntimeException('refusing an unexpected database name');
    $dbh->exec("DROP DATABASE IF EXISTS `$name`");
}

if (($_GET['run'] ?? '') !== 'yes') {
    echo "What this does, in order:\n";
    echo "  1. CREATE DATABASE $test\n";
    echo "  2. CREATE TABLE ... LIKE for the host tables the migrations read:\n";
    echo "     " . implode(', ', FP_HOST_DEPS) . "\n";
    echo "     (definitions only - not one row of patient data is copied)\n";
    echo "  3. Run every migration in db/migrations/ against it, from zero\n";
    echo "  4. Verify: 18 fp_ objects, the seeds, the ledger, the 'lab' enum\n";
    echo "  5. DROP DATABASE $test\n\n";
    echo "The live database is never written to.\n\n";
    echo "Run it: ?run=yes        (add &keep=1 to leave the scratch database behind)\n";
    exit("</pre>");
}

$pass = 0; $fail = 0;
$check = function (bool $ok, string $what, string $info = '') use (&$pass, &$fail) {
    $ok ? $pass++ : $fail++;
    printf("  %-4s %-52s %s\n", $ok ? 'PASS' : 'FAIL', $what, htmlspecialchars($info));
};

try {
    /* ---- 1. scratch database -------------------------------------------- */
    fp_test_drop($dbh, $test, $live);                       /* clean any leftover */
    $dbh->exec("CREATE DATABASE `$test` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Created $test\n";

    /* A separate connection bound to the scratch database, using the SAME
       credentials link.php opened - the migrations run unqualified SQL, so
       they land wherever the connection points. */
    $t = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, $test),
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

    /* ---- 2. host table structures --------------------------------------- */
    $copied = [];
    foreach (FP_HOST_DEPS as $h) {
        $exists = (int)$dbh->prepare("SELECT COUNT(*) FROM information_schema.tables
                                      WHERE table_schema = ? AND table_name = ?")
            ->execute([$live, $h]);
        $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.tables
                             WHERE table_schema = ? AND table_name = ?");
        $st->execute([$live, $h]);
        if (!(int)$st->fetchColumn()) { printf("  host table %-18s absent here - skipped\n", $h); continue; }
        $t->exec("CREATE TABLE `$test`.`$h` LIKE `$live`.`$h`");
        $copied[] = $h;
    }
    printf("Copied %d host table definition(s): %s\n\n", count($copied), implode(', ', $copied));

    /* ---- 3. run the migrations ------------------------------------------ */
    echo "RUNNING MIGRATIONS FROM ZERO\n";

    /* Reuse the runner's own helpers so this tests the real code path. */
    require_once __DIR__ . '/fp-deliveries-view.php';
    $runner = (string)file_get_contents(__DIR__ . '/migrate.php');
    foreach (['fp_mig_table_exists', 'fp_mig_all_exist', 'fp_mig_enum_has',
              'fp_mig_ensure_ledger', 'fp_mig_split_sql', 'fp_mig_statement_allowed',
              'fp_mig_checksum'] as $fn) {
        if (function_exists($fn)) continue;
        if (preg_match('/\nfunction ' . $fn . '\(.*?\n\}/s', $runner, $m)) eval($m[0]);
    }

    $files = glob(__DIR__ . '/migrations/*.php') ?: [];
    sort($files, SORT_STRING);
    fp_mig_ensure_ledger($t);
    $ins = $t->prepare("INSERT INTO fp_schema_migrations (version, name, checksum, applied_by)
                        VALUES (?,?,?, 'migrate-selftest')");

    foreach ($files as $f) {
        if (!preg_match('/^(\d{3})_/', basename($f), $vm)) continue;
        $d = require $f;
        printf("\n  --- %s  %s ---\n", $vm[1], $d['name'] ?? '');
        $say = fn(string $l) => print('      ' . htmlspecialchars($l) . "\n");

        if (!empty($d['sql'])) {
            $n = 0;
            foreach (fp_mig_split_sql((string)file_get_contents($d['sql'])) as $s) {
                if ($s === '' || !fp_mig_statement_allowed($s)) continue;
                $t->exec($s);
                $n++;
            }
            $say("$n statement(s) executed.");
        }
        if (!empty($d['up']))    ($d['up'])($t, $say);
        if (!empty($d['after'])) ($d['after'])($t, $say);
        $ins->execute([$vm[1], (string)($d['name'] ?? ''), fp_mig_checksum($f, $d['sql'] ?? null)]);
    }

    /* ---- 4. verify the end state ---------------------------------------- */
    echo "\nVERIFY\n";
    $expect = ['fp_methods','fp_enrollments','fp_consultations','fp_consultation_eligibility',
               'fp_consultation_rows','fp_appointments','fp_deliveries','fp_followups',
               'fp_followup_actions','fp_chw_assignments','fp_sms_queue','fp_stock_items',
               'fp_stock_movements','fp_method_acts','fp_billed_acts',
               'fp_v_deliveries','fp_v_pp_uptake_monthly','fp_v_missed_monthly'];
    $missing = array_values(array_filter($expect, fn($o) => !fp_mig_table_exists($t, $o)));
    $check(!$missing, '18 FP objects created', $missing ? 'missing: ' . implode(', ', $missing) : '');

    $methods = (int)$t->query("SELECT COUNT(*) FROM fp_methods")->fetchColumn();
    $check($methods === 7, 'fp_methods seeded', "$methods rows (expect 7)");

    $stock = (int)$t->query("SELECT COUNT(*) FROM fp_stock_items")->fetchColumn();
    $check($stock === 12, 'fp_stock_items seeded', "$stock rows (expect 12)");

    $check(fp_mig_enum_has($t, 'fp_consultation_rows', 'row_type', 'lab'),
        "row_type accepts 'lab'");

    $ledger = (int)$t->query("SELECT COUNT(*) FROM fp_schema_migrations")->fetchColumn();
    $check($ledger === count($files), 'every migration recorded', "$ledger of " . count($files));

    /* the views must be queryable, not merely present */
    foreach (['fp_v_deliveries', 'fp_v_pp_uptake_monthly', 'fp_v_missed_monthly'] as $v) {
        try { $t->query("SELECT * FROM `$v` LIMIT 1")->fetchAll(); $check(true, "view $v is queryable"); }
        catch (Throwable $e) { $check(false, "view $v is queryable", $e->getMessage()); }
    }

    /* A consultation with a lab row must save - this is the bug that used to roll
       back an entire visit. consult_type is NOT NULL with no default (deliberate:
       the API always supplies it), so the fixture has to provide it too. */
    try {
        /* Every NOT NULL column without a default: consult_date, consult_type,
           pathway, form_data. */
        $t->exec("INSERT INTO fp_consultations
                    (patient_id, consult_date, consult_type, pathway, user_category, form_data, status)
                  VALUES (1, CURDATE(), 'New initiation', 'reversible', 'new_accepter', '{}', 'completed')");
        $cid = (int)$t->lastInsertId();
        $category = $t->query("SELECT user_category FROM fp_consultations WHERE id = $cid")->fetchColumn();
        $check($category === 'new_accepter', 'consultation user category is persisted', (string)$category);
        $t->prepare("INSERT INTO fp_consultation_rows (consultation_id, row_type, row_data) VALUES (?, 'lab', '[]')")
          ->execute([$cid]);
        $check(true, 'a lab row can be saved against a consultation');
    } catch (Throwable $e) {
        $check(false, 'a lab row can be saved against a consultation', $e->getMessage());
    }

    /* The Appointments page needs more than the table existing: it reads
       appt_type / method_key / missed_marked_at, moves rows between the four
       statuses, and pages by month on the (appt_date, status) index. Assert the
       shape here so a fresh centre cannot end up with a schema that installs
       cleanly but cannot run the page. */
    try {
        $cols = [];
        foreach ($t->query("SHOW COLUMNS FROM fp_appointments") as $c) $cols[$c['Field']] = $c['Type'];
        $need = ['appt_date', 'appt_type', 'method_key', 'status', 'missed_marked_at', 'consultation_id'];
        $absent = array_values(array_filter($need, fn($c) => !isset($cols[$c])));
        $check(!$absent, 'fp_appointments carries the appointment-book columns',
            $absent ? 'missing: ' . implode(', ', $absent) : count($need) . ' columns');

        $st = strtolower($cols['status'] ?? '');
        $states = ['scheduled', 'attended', 'missed', 'cancelled'];
        $missingStates = array_values(array_filter($states, fn($s) => strpos($st, "'$s'") === false));
        $check(!$missingStates, 'fp_appointments.status allows all four states',
            $missingStates ? 'missing: ' . implode(', ', $missingStates) : implode('/', $states));

        $idx = [];
        foreach ($t->query("SHOW INDEX FROM fp_appointments") as $i) $idx[$i['Key_name']] = true;
        $check(isset($idx['fp_idx_appt_date_status']),
            'fp_appointments has the month-query index', 'fp_idx_appt_date_status');
    } catch (Throwable $e) {
        $check(false, 'fp_appointments shape', $e->getMessage());
    }

    /* A booking can be made and rescheduled - the write path behind the
       Appointments page's Reschedule button. */
    try {
        $t->exec("INSERT INTO fp_appointments (patient_id, appt_date, appt_type, method_key, status)
                  VALUES (1, CURDATE(), 'Follow-up', 'inject', 'scheduled')");
        $aid = (int)$t->lastInsertId();
        $t->prepare("UPDATE fp_appointments
                     SET appt_date = DATE_ADD(CURDATE(), INTERVAL 7 DAY), status = 'scheduled',
                         missed_marked_at = NULL
                     WHERE id = ?")->execute([$aid]);
        $moved = $t->query("SELECT appt_date FROM fp_appointments WHERE id = $aid")->fetchColumn();
        $check($moved === date('Y-m-d', strtotime('+7 days')),
            'an appointment can be booked and rescheduled', (string)$moved);
    } catch (Throwable $e) {
        $check(false, 'an appointment can be booked and rescheduled', $e->getMessage());
    }

    /* no fp_ constraint may point at a host table */
    $cross = (int)$t->query(
        "SELECT COUNT(*) FROM information_schema.key_column_usage
         WHERE table_schema = DATABASE() AND table_name LIKE 'fp\\_%'
           AND referenced_table_name IS NOT NULL
           AND referenced_table_name NOT LIKE 'fp\\_%'")->fetchColumn();
    $check($cross === 0, 'no FK from fp_ into a host table', "$cross found");

    /* re-running must be safe */
    echo "\nRE-RUN SAFETY (applying migration 002 a second time)\n";
    try {
        $before = (int)$t->query("SELECT COUNT(*) FROM fp_method_acts")->fetchColumn();
        foreach (fp_mig_split_sql((string)file_get_contents(__DIR__ . '/migrations/002_billing_bridge.sql')) as $s) {
            if ($s === '' || !fp_mig_statement_allowed($s)) continue;
            $t->exec($s);
        }
        $after = (int)$t->query("SELECT COUNT(*) FROM fp_method_acts")->fetchColumn();
        $check($before === $after, 'billing rules are idempotent', "$before -> $after");
    } catch (Throwable $e) {
        $check(false, 'billing rules are idempotent', $e->getMessage());
    }

} catch (Throwable $e) {
    echo "\nERROR: " . htmlspecialchars($e->getMessage()) . "\n";
    $fail++;
} finally {
    if (($_GET['keep'] ?? '') === '1') {
        echo "\nScratch database kept: $test (drop it yourself when done)\n";
    } else {
        try { fp_test_drop($dbh, $test, $live); echo "\nDropped $test\n"; }
        catch (Throwable $e) { echo "\nCOULD NOT DROP $test: " . htmlspecialchars($e->getMessage()) . "\n"; }
    }
}

printf("\nSUMMARY: %d pass, %d fail\n", $pass, $fail);
echo $fail === 0
    ? "RESULT: a fresh centre installs cleanly from migrations alone.\n"
    : "RESULT: FRESH INSTALL IS BROKEN - fix before deploying to a new centre.\n";
echo "</pre>";
