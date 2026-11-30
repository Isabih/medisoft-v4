<?php
/* =============================================================================
   /api/dashboard.php?month=YYYY-MM  (Phase 6)
   Live numbers for the dashboard page: month KPIs, active method mix and
   6-month trends, all from the fp_ tables.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$month = month_param();
$start = $month . '-01';
$end   = date('Y-m-t', strtotime($start));

$one = function (string $sql, array $args = []): int {
    $st = db()->prepare($sql); $st->execute($args); return (int)$st->fetchColumn();
};

$newThisMonth = $one("SELECT COUNT(*) FROM fp_enrollments WHERE enrolled_date BETWEEN ? AND ?", [$start, $end]);
$removals     = $one("SELECT COUNT(*) FROM fp_consultations
                      WHERE status = 'completed' AND consult_type LIKE '%emoval%'
                        AND consult_date BETWEEN ? AND ?", [$start, $end]);
$visits       = $one("SELECT COUNT(*) FROM fp_consultations
                      WHERE status = 'completed' AND consult_date BETWEEN ? AND ?", [$start, $end]);

/* Active method mix */
$mix = [];
$st = db()->query(
    "SELECT e.current_method AS `key`, m.name AS label, COUNT(*) AS `count`
     FROM fp_enrollments e
     JOIN fp_methods m ON m.method_key = e.current_method
     /* enrolled_date IS NOT NULL excludes the details-only rows clients.php
        creates while a consultation is still being filled in: those now carry a
        current_method too (it is filed the moment it is picked), and without
        this guard picking a method in an unfinished consultation would show up
        in the register's method mix. */
     WHERE e.status = 'Active' AND e.current_method IS NOT NULL
       AND e.enrolled_date IS NOT NULL
     GROUP BY e.current_method, m.name
     ORDER BY `count` DESC, m.sort_order");
foreach ($st as $r) $mix[] = ['key' => $r['key'], 'label' => $r['label'], 'count' => (int)$r['count']];

/* 6-month trends (oldest first, ending on the requested month) */
$labels = []; $trendNew = []; $trendVisits = [];
for ($i = 5; $i >= 0; $i--) {
    $mStart = date('Y-m-01', strtotime("$start -$i months"));
    $mEnd   = date('Y-m-t',  strtotime($mStart));
    $labels[]      = date('M', strtotime($mStart));
    $trendNew[]    = $one("SELECT COUNT(*) FROM fp_enrollments WHERE enrolled_date BETWEEN ? AND ?", [$mStart, $mEnd]);
    $trendVisits[] = $one("SELECT COUNT(*) FROM fp_consultations
                           WHERE status = 'completed' AND consult_date BETWEEN ? AND ?", [$mStart, $mEnd]);
}

/* Active register + stewardship counts (live replacements for the demo cards) */
/* enrolled_date IS NOT NULL excludes details-only rows - see api/clients.php. */
$activeClients = $one("SELECT COUNT(*) FROM fp_enrollments WHERE status = 'Active' AND enrolled_date IS NOT NULL");
$today = date('Y-m-d');
$in7   = date('Y-m-d', strtotime('+7 days'));
$in60  = date('Y-m-d', strtotime('+60 days'));
$ago14 = date('Y-m-d', strtotime('-14 days'));
$priorities = [
    ['key' => 'inject_due',  'count' => $one("SELECT COUNT(*) FROM fp_appointments WHERE status = 'scheduled' AND method_key = 'inject' AND appt_date BETWEEN ? AND ?", [$today, $in7]),
     'label' => 'clients have an injectable re-injection due within 7 days', 'goto' => 'worklist:upcoming:inject'],
    ['key' => 'larc_due',    'count' => $one("SELECT COUNT(*) FROM fp_appointments WHERE status = 'scheduled' AND method_key IN ('implant','iud') AND appt_date BETWEEN ? AND ?", [$today, $in60]),
     'label' => 'implant / IUD clients have a follow-up due within 60 days', 'goto' => 'worklist:upcoming:implant'],
    ['key' => 'missed_14',   'count' => $one("SELECT COUNT(*) FROM fp_appointments WHERE status = 'missed' AND appt_date < ?", [$ago14]),
     'label' => 'clients missed a scheduled follow-up more than 14 days ago', 'goto' => 'worklist:missed'],
    ['key' => 'perm_active', 'count' => $one("SELECT COUNT(*) FROM fp_enrollments WHERE status = 'Active' AND current_method = 'perm' AND enrolled_date IS NOT NULL"),
     'label' => 'clients on a permanent method in the register', 'goto' => 'fplist:perm'],
];
/* Counselling summary for the month, from the saved form snapshots */
/* The consultation form stores this under the control's id, which is
   "accompanied-by" (index.html: <input id="accompanied-by">), NOT "accompanied".
   Reading the wrong key silently pinned "Couples counseled" to 0 forever.
   The dash needs quoting inside a JSON path. api/hmis.php reads the same key -
   keep the two in step. */
$couples   = $one("SELECT COUNT(*) FROM fp_consultations WHERE status = 'completed' AND consult_date BETWEEN ? AND ?
                   AND JSON_UNQUOTE(JSON_EXTRACT(form_data, '$.\"accompanied-by\"')) IN ('Yes','yes','true')", [$start, $end]);
$counselOnly = $one("SELECT COUNT(*) FROM fp_consultations WHERE status = 'completed' AND consult_type = 'Counseling only' AND consult_date BETWEEN ? AND ?", [$start, $end]);
$adolescent = 0;
$st = db()->prepare("SELECT p.age FROM fp_consultations c JOIN patients p ON p.patient_id = c.patient_id
                     WHERE c.status = 'completed' AND c.consult_date BETWEEN ? AND ?");
$st->execute([$start, $end]);
foreach ($st as $r) { $a = age_int($r['age']); if ($a !== null && $a < 20) $adolescent++; }
$ppFp = 0;
try { $ppFp = $one("SELECT COALESCE(SUM(fp_status <> 'none'),0) FROM fp_v_deliveries WHERE delivery_date BETWEEN ? AND ?", [$start, $end]); }
catch (Throwable $e) { /* view not linked yet */ }
/* Commodities: FP stock ledger.
   -----------------------------------------------------------------------------
   IMPORTANT - do not present these as counted stock unless the ledger is
   actually being kept. fp_stock_items ships with seed quantities from
   sql/fp_schema.sql, and no consultation decrements them: completing an IUD
   insertion does not move the ledger. Until something records a dispense, the
   quantities are setup values, and a "Stockout" badge on them is a fabricated
   clinical signal - a nurse could skip ordering copper IUDs because of a number
   nobody ever counted.

   The signal for "in use" is a dispense: at least one negative movement. A
   restock alone (positive delta) means someone loaded an opening balance, not
   that consumption is being tracked. The UI renders the panel read-only, with
   no status badges, until this turns true. */
$dispenses = 0;
try { $dispenses = $one("SELECT COUNT(*) FROM fp_stock_movements WHERE delta < 0"); }
catch (Throwable $e) { /* table absent on older installs */ }
$stockLive = $dispenses > 0;

$stock = [];
foreach (db()->query("SELECT name, current_qty, threshold FROM fp_stock_items ORDER BY (current_qty <= 0) DESC, (current_qty < threshold) DESC, current_qty / GREATEST(threshold,1) ASC LIMIT 6") as $r) {
    $q = (int)$r['current_qty']; $t = (int)$r['threshold'];
    $stock[] = ['name' => $r['name'], 'qty' => $q, 'threshold' => $t,
                /* null, not a guess, while the ledger is not being kept */
                'status' => $stockLive ? ($q <= 0 ? 'Stockout' : ($q < $t ? 'Low' : 'OK')) : null];
}
/* working days elapsed this month (Mon-Fri) for the visits/day note */
$workDays = 0;
for ($d = strtotime($start); $d <= min(time(), strtotime($end)); $d += 86400) { if ((int)date('N', $d) <= 5) $workDays++; }

json_ok([
    'activeClients'     => $activeClients,
    'priorities'        => $priorities,
    'counseling'        => ['couples' => $couples, 'adolescent' => $adolescent, 'postpartum' => $ppFp, 'counselingOnly' => $counselOnly],
    'stock'             => $stock,
    /* false => the quantities above are setup values, never counted. */
    'stockLive'         => $stockLive,
    'workDays'          => max(1, $workDays),
    'month'             => $month,
    'newThisMonth'      => $newThisMonth,
    'removalsThisMonth' => $removals,
    'monthlyVisits'     => $visits,
    'methodMix'         => $mix,
    'monthLabels'       => $labels,
    'trendNew'          => $trendNew,
    'trendVisits'       => $trendVisits,
]);
