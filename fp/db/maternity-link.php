<?php
/* =============================================================================
   fp/db/maternity-link.php - point fp_v_deliveries at the real Maternity data.

   The FP module reads deliveries ONLY through the fp_v_deliveries view
   (postpartum worklist tab + KPI A "Postpartum contraception uptake" +
   fp_v_pp_uptake_monthly). This script re-creates that view over every place
   Medisoft can record a delivery:

     1. `maternity`.date_time_delivery      - the Delivery tab of the maternity
                                              module (labour-guide/delivery.php).
                                              THIS is what midwives use here.
     2. `maternal_records`.delivery_datetime - the standalone labour form
                                              (maternity/labor_delivery.php ->
                                              app/api/maternity/save_maternity_record.php).
     3. `fp_deliveries`                     - FP's own manual fallback, for home
                                              deliveries / CHW reports that never
                                              reach either maternity form.

   A mother recorded in more than one source, or twice in the same source (the
   delivery forms save one row per visit and often write twice), appears ONCE
   per patient + delivery date.

   fp_status semantics: she counts as "started FP" when a COMPLETED FP
   consultation with a chosen method exists ON OR AFTER her delivery date -
   a method chosen before the delivery is not postpartum uptake. The value is
   her current method key, or 'started' when the enrollment has none yet.

   Pages:
     (default)     preflight - which sources exist, row counts, and a preview of
                   what the new view would return. Changes NOTHING.
     ?run=yes      re-creates the view (CREATE OR REPLACE VIEW - no table is
                   touched, instantly reversible).
     ?rollback=yes restores the original fp_deliveries-only definition.

   Guarded: local access only. Only the view is (re)defined - never a table.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';   /* DB_* constants + $dbh (PDO) */
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<h2>FP: maternity delivery feed (fp_v_deliveries)</h2><pre>";
printf("Database: %s\n\n", $dbh->query('SELECT DATABASE()')->fetchColumn());

/* ---- which sources does this site actually have? -----------------------
   Table/column detection and the view SQL both live in fp-deliveries-view.php,
   shared with migration 004, so this page and the installer can never disagree
   about what fp_v_deliveries means. */
require_once __DIR__ . '/fp-deliveries-view.php';
$LIVE    = FP_LIVE_DATE;
$sources = FP_DELIVERY_SOURCES;
$available = [];
foreach ($sources as $table => $s) {
    if (!fp_has_column($dbh, $table, $s['col'])) { printf("  %-17s : table/column missing - skipped\n", $table); continue; }
    $n = (int)$dbh->query("SELECT COUNT(DISTINCT `{$s['id']}`, DATE(`{$s['col']}`)) FROM `$table` WHERE `{$s['col']}` $LIVE")->fetchColumn();
    printf("  %-17s : %3d deliveries  (%s)\n", $table, $n, $s['label']);
    $available[$table] = $s;
}
$manual = (int)$dbh->query("SELECT COUNT(*) FROM fp_deliveries")->fetchColumn();
printf("  %-17s : %3d rows        (FP manual fallback)\n\n", 'fp_deliveries', $manual);

if (!$available) {
    echo "No maternity source on this database - the view stays as it is.\n</pre>";
    exit;
}

/* ---- the view definitions (assembled by fp-deliveries-view.php) -------- */
$built          = fp_deliveries_view_sql($dbh);
$VIEW_MATERNITY = $built['sql'];
$VIEW_ORIGINAL  = fp_deliveries_view_manual_only();

if (($_GET['rollback'] ?? '') === 'yes') {
    $dbh->exec($VIEW_ORIGINAL);
    echo "ROLLED BACK: fp_v_deliveries reads only the manual fp_deliveries table again.\n</pre>";
    exit;
}

$body = preg_replace('/^\s*CREATE OR REPLACE VIEW fp_v_deliveries AS/i', '', $VIEW_MATERNITY);

if (($_GET['run'] ?? '') !== 'yes') {
    echo "PREVIEW of the linked view (nothing changed yet) - latest 10 deliveries:\n\n";
    try {
        foreach ($dbh->query("SELECT * FROM ($body) x ORDER BY x.delivery_date DESC LIMIT 10") as $r) {
            printf("  %-6s %-24s %-12s age %-4s %-16s fp: %s\n",
                $r['patient_id'], mb_substr((string)$r['name'], 0, 24), $r['delivery_date'],
                $r['age_years'] ?? '-', $r['upid'] ?? '-', $r['fp_status']);
        }
        echo "\nDeliveries per month (what KPI A will see):\n";
        foreach ($dbh->query(
            "SELECT DATE_FORMAT(x.delivery_date, '%Y-%m') AS m, COUNT(*) AS n,
                    SUM(x.fp_status <> 'none') AS started
             FROM ($body) x GROUP BY 1 ORDER BY 1 DESC LIMIT 8") as $r) {
            printf("  %s : %d deliveries, %d started FP\n", $r['m'], $r['n'], $r['started']);
        }
    } catch (Throwable $e) {
        echo "  Preview failed: " . $e->getMessage() . "\n";
    }
    echo "\nRun with ?run=yes to link. Rollback any time with ?rollback=yes.\n</pre>";
    exit;
}

/* ---- apply ------------------------------------------------------------ */
$dbh->exec($VIEW_MATERNITY);
$n = (int)$dbh->query("SELECT COUNT(*) FROM fp_v_deliveries")->fetchColumn();
echo "LINKED. fp_v_deliveries now reads " . implode(' + ', array_keys($available)) . " (+ manual fallback).\n";
printf("View row count: %d\n", $n);
echo "The postpartum worklist tab and KPI A follow automatically.\n";
echo "Rollback: ?rollback=yes\n</pre>";
