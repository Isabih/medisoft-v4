<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/cohort_rules.php';

/**
 * GET api/facility-dashboard.php
 *
 * Facility HTN dashboard fed by the REAL Medisoft EMR schema (default:
 * zaza_445) - the same tables and the same definitions the district
 * HEARTS360 dashboard's pipeline uses, so this page's headline numbers match
 * the facility's column on the district dashboard.
 *
 * Runs on the module's own MySQL connection (bootstrap db()); the EMR schema
 * just needs to live on the same server (it does under XAMPP).
 *
 * VERIFICATION HOOK: on the 27 Aug 2026 district run, Zaza showed
 * registered 383 - control 87% - this endpoint should reproduce those
 * (moving with the data as new visits arrive).
 */

/* ------------------------------- configuration ---------------------------
   PORTABLE: paste the nurse_dropin folder into ANY facility's Medisoft EMR
   (Gashanda, Remera, ...) and this endpoint configures itself:
     - schema      : auto-detected — the database on this MySQL server that
                     contains the Medisoft `ncds` table;
     - target      : looked up from the facility name (taken from the schema
                     prefix, e.g. gashanda_446 → "gashanda") in the official
                     district catchment-target table below.
   To pin anything by hand, copy nurse_dropin/facility-config.sample.php to
   api/facility-config.php — values in that file win over auto-detection.   */

$DISTRICT_TARGETS = [  /* official district treatment-cascade targets (Aug 2026 file) */
    'gasetsa' => 1177, 'gashanda' => 1672, 'gituku' => 2438, 'jarama' => 1617,
    'karembo' => 436,  'kazo' => 2451,     'kibungo' => 1802, 'kirwa' => 2121,
    'mutenderi' => 2147, 'nyange' => 2388, 'remera' => 725,  'rubona' => 908,
    'rukira' => 2756,  'sake' => 2484,     'rukumberi' => 3397, 'zaza' => 1976,
    'sangaza' => 2049,
];

$CFG = [];
foreach ([__DIR__ . '/facility-config.php'] as $cfgFile) {
    if (is_file($cfgFile)) { $c = require $cfgFile; if (is_array($c)) { $CFG = $c; } break; }
}
/* Schema resolution order (2026-09-10, re-applied 2026-09-22 after a redeploy
   reverted it): config file -> env var -> MEDISOFT_DB (the database this
   install is ALREADY configured against in .env, which every other endpoint
   uses, so on a real deployment it is correct by definition) -> 'auto'. This
   is what stops the dashboard needing a per-site config file. */
$EMR_SCHEMA = $CFG['schema'] ?? (getenv('FD_EMR_SCHEMA') ?: (defined('MEDISOFT_DB') && MEDISOFT_DB ? MEDISOFT_DB : 'auto'));
$FACILITY_NAME = $CFG['facility'] ?? null;                 // e.g. 'Gashanda'; null = infer from schema
$FACILITY_TARGET = array_key_exists('target', $CFG) ? $CFG['target'] : 'auto';   // number, null (hide), or 'auto'
$DRUG_REGEX = 'amlodipin|nifedipin|captopril|hydrochlorothiazid|atenolol|methyldopa|losartan|lisinopril';
$SYS = 11; $DIA = 12; $DIAG = 19; $HTNV = 4; $DMV = 2; $TTT = 26;

require_method(['GET']);

/* 120s response micro-cache: this endpoint runs a dozen heavy CTE queries over
   the Medisoft EAV (~6s). ?fresh=1 bypasses.
   Shape check (2026-09-20): a cache hit used to be trusted on "ok":true alone.
   A cached file left behind by a different code version (or any future
   payload shape change) could be ok:true but missing keys the frontend reads
   unconditionally (e.g. `kpis`) - serving that for up to 120s crashed the
   dashboard with "Cannot read properties of undefined (reading 'ctrl_pct')".
   Requiring every key the frontend actually dereferences makes a stale/short
   cache file fall through to a fresh recompute instead of being served. */
$FD_CACHE_FILE = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h360_fdash_' . md5('fd|' . $EMR_SCHEMA) . '.json';
$FD_REQUIRED_KEYS = ['kpis', 'cascade', 'protocol', 'series', 'queried', 'schema', 'facility'];
if ((($_GET['fresh'] ?? '') !== '1') && is_file($FD_CACHE_FILE) && (time() - (int) @filemtime($FD_CACHE_FILE)) < 120) {
    $fdCached = json_decode((string) @file_get_contents($FD_CACHE_FILE), true);
    $fdCacheValid = is_array($fdCached) && ($fdCached['ok'] ?? false)
        && !array_diff($FD_REQUIRED_KEYS, array_keys($fdCached));
    if ($fdCacheValid) { header('X-H360-Cache: hit'); json_response($fdCached); }
}

safe_endpoint(function () use ($EMR_SCHEMA, $FACILITY_NAME, $FACILITY_TARGET, $DISTRICT_TARGETS, $DRUG_REGEX, $SYS, $DIA, $DIAG, $HTNV, $DMV, $TTT, $FD_CACHE_FILE): void {

    /* ---- resolve the schema (auto-detect unless pinned) ------------------ */
    $sysSchemas = "'information_schema','mysql','performance_schema','sys'";
    if ($EMR_SCHEMA === 'auto') {
        $cands = array_column(run_select(
            "SELECT table_schema s FROM information_schema.tables
              WHERE table_name = 'ncds' AND table_schema NOT IN ($sysSchemas)
              ORDER BY table_schema"), 's');
        if (count($cands) === 1) {
            $EMR_SCHEMA = $cands[0];
        } elseif (count($cands) === 0) {
            json_response(['ok' => false, 'error' =>
                'No Medisoft schema found on this MySQL server (no database has an `ncds` table). ' .
                'Set schema in api/facility-config.php (see nurse_dropin/facility-config.sample.php).']);
            return;
        } else {
            json_response(['ok' => false, 'error' =>
                'Several Medisoft schemas found (' . implode(', ', $cands) . '). ' .
                'Pick one: copy nurse_dropin/facility-config.sample.php to api/facility-config.php and set schema.']);
            return;
        }
    }
    $S = preg_replace('/[^A-Za-z0-9_]/', '', $EMR_SCHEMA);

    /* pinned schema sanity check → clear message instead of an SQL error */
    $chk = run_select("SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema = ? AND table_name = 'ncds'", [$S]);
    if ((int) ($chk[0]['n'] ?? 0) === 0) {
        json_response(['ok' => false, 'error' =>
            "Schema `$S` has no `ncds` table — is it really this facility's Medisoft database? " .
            'Fix schema in api/facility-config.php.']);
        return;
    }

    /* CAPABILITY DETECTION (2026-09-10, re-applied 2026-09-22). Medisoft schemas
       differ between facilities - `gashanda_new` has `ncds` but no `products`,
       `vital_sign`, `patients` or `stock`. Rather than throw (which
       safe_endpoint laundered into a fake empty success), each building block
       below is assembled from the tables that actually exist, and whatever
       cannot be derived is reported as unavailable instead of as a zero.
       `ncds` alone is enough for a register, enrolment curve and cohort trend. */
    $tbl = static function (string $t) use ($S): bool {
        static $cache = [];
        if (!isset($cache[$t])) {
            $cache[$t] = (bool) (run_select(
                "SELECT 1 FROM information_schema.tables WHERE table_schema = ? AND table_name = ? LIMIT 1",
                [$S, $t])[0] ?? false);
        }
        return $cache[$t];
    };
    $hasProducts   = $tbl('products');
    $hasVitalSign  = $tbl('vital_sign');
    $capabilities  = [
        'products' => $hasProducts, 'vital_sign' => $hasVitalSign,
        'patients' => $tbl('patients'), 'stock' => $tbl('stock'),
        'encounters' => $tbl('encounters'), 'appointement' => $tbl('appointement'),
    ];
    $notes = [];
    if (!$hasProducts) {
        $notes[] = 'No `products` table in this facility\'s Medisoft schema: the register counts recorded '
                 . 'hypertension diagnoses only (patients treated without a recorded diagnosis are not counted), '
                 . 'and the medication measures (therapeutic inertia, triple therapy, drug stock) are unavailable.';
    }
    if (!$hasVitalSign) {
        $notes[] = 'No `vital_sign` table in this facility\'s Medisoft schema: blood pressure is read from the '
                 . '`ncds` records only.';
    }

    /* ---- resolve the catchment target ------------------------------------ */
    $fname = $FACILITY_NAME !== null && $FACILITY_NAME !== ''
        ? $FACILITY_NAME
        : preg_replace('/_\d+$/', '', $S);                 /* gashanda_446 → gashanda */
    if ($FACILITY_TARGET === 'auto') {
        $FACILITY_TARGET = $DISTRICT_TARGETS[strtolower(trim((string) $fname))] ?? null;
    }
    $FACILITY_TARGET = is_numeric($FACILITY_TARGET) ? (int) $FACILITY_TARGET : null;
    $pc = static fn($n, $d) => $d > 0 ? (int) round(100 * $n / $d) : 0;
    $try = static function (callable $f) { try { return $f(); } catch (Throwable $e) { return null; } };

    /* ---- building blocks: EXACTLY the district pipeline's definitions ---- */
    /* Register: recorded HTN diagnosis OR anti-HTN prescriptions on >=2
       distinct dates (some centres treat without recording the diagnosis).
       products join is numeric: prod_id INT vs ncds.ttt VARCHAR.            */
    $HTN = "SELECT DISTINCT pid FROM ("
         . "SELECT client_id pid FROM $S.ncds WHERE vitael_id=$DIAG AND value=$HTNV AND COALESCE(deleted,0)=0 "
         . ($hasProducts
            ? ("UNION ALL SELECT n.client_id FROM $S.ncds n JOIN $S.products p ON p.prod_id = CAST(n.ttt AS UNSIGNED) "
             . "WHERE n.vitael_id=$TTT AND COALESCE(n.deleted,0)=0 AND p.description REGEXP '$DRUG_REGEX' "
             . "GROUP BY n.client_id HAVING COUNT(DISTINCT DATE(n.date)) >= 2")
            : '')
         . ") cohort_union";
    $BPD = "SELECT n.client_id pid, DATE(n.date) dt FROM $S.ncds n JOIN htn h ON h.pid=n.client_id WHERE n.vitael_id IN ($SYS,$DIA) AND COALESCE(n.deleted,0)=0 AND n.date<=CURDATE()"
         . ($hasVitalSign ? " UNION SELECT v.patient_id, DATE(v.date) FROM $S.vital_sign v JOIN htn h ON h.pid=v.patient_id WHERE v.vital_id IN ($SYS,$DIA) AND v.date<=CURDATE()" : '');
    $MERGED = "SELECT pid, dt, MAX(sys) sys, MAX(dia) dia FROM ("
        . "SELECT n.client_id pid, DATE(n.date) dt, MAX(CASE WHEN n.vitael_id=$SYS THEN n.value END) sys, MAX(CASE WHEN n.vitael_id=$DIA THEN n.value END) dia FROM $S.ncds n JOIN htn h ON h.pid=n.client_id WHERE n.vitael_id IN ($SYS,$DIA) AND COALESCE(n.deleted,0)=0 AND n.date<=CURDATE() GROUP BY 1,2 "
        . ($hasVitalSign ? "UNION ALL SELECT v.patient_id, DATE(v.date), MAX(CASE WHEN v.vital_id=$SYS THEN v.value END), MAX(CASE WHEN v.vital_id=$DIA THEN v.value END) FROM $S.vital_sign v JOIN htn h ON h.pid=v.patient_id WHERE v.vital_id IN ($SYS,$DIA) AND v.date<=CURDATE() GROUP BY 1,2" : '')
        . ") u WHERE sys IS NOT NULL GROUP BY pid, dt";
    $ENR = "SELECT n.client_id pid, MIN(COALESCE(n.date_erollement, DATE(n.date))) e FROM $S.ncds n JOIN htn h ON h.pid=n.client_id WHERE COALESCE(n.deleted,0)=0 GROUP BY n.client_id";

    /* ---- BUILD EACH BLOCK ONCE (perf plan step 3, 2026-09-05) ------------
       Before this, every query below re-derived `htn` (a REGEXP over 136k
       orders rows), `merged` (full scans of ncds + vital_sign, neither indexed
       on patient) and `enr` from scratch: htn ~14 times, merged ~9, enr ~7 per
       request, ~12 s cold. Each block is now materialised ONCE into a
       per-request scratch table and the CTE bodies are redefined to read from
       it, so the query texts below are byte-for-byte unchanged and their
       results identical. The shared scratch-table helper preserves inferred
       result types and uses a GTID-safe create-then-insert path when required.
       Regular tables, not TEMPORARY: MySQL 8.0 cannot open a TEMPORARY table
       twice in one statement ("Can't reopen table"), and `merged` alone
       references htn twice. Unique per request, dropped in finally; a sweeper
       removes anything a crashed request left behind. */
    $pdo = db();
    $sfx = substr(md5(uniqid('', true)), 0, 10);
    $LD = '`' . DB_NAME . '`';
    $T_HTN = "$LD.`ncd_scratch_htn_$sfx`";  $T_MERGED = "$LD.`ncd_scratch_merged_$sfx`";
    $T_ENR = "$LD.`ncd_scratch_enr_$sfx`";  $T_BPD = "$LD.`ncd_scratch_bpd_$sfx`";
    try {
        foreach (run_select("SELECT table_name t FROM information_schema.tables
                              WHERE table_schema = :db AND table_name LIKE 'ncd_scratch_%'
                                AND create_time < NOW() - INTERVAL 10 MINUTE", ['db' => DB_NAME]) as $stale) {
            try { $pdo->exec("DROP TABLE IF EXISTS $LD.`" . preg_replace('/[^A-Za-z0-9_]/', '', (string) ($stale['t'] ?? $stale['TABLE_NAME'] ?? '')) . '`'); } catch (Throwable $e) { /* ignore */ }
        }
    } catch (Throwable $e) { /* sweeper is best-effort */ }

    /* MEMORY engine: InnoDB scratch tables cost 30-280 ms EACH in file creation
       and fsync on this Windows box (measured: 1.2 s of DDL per request).
       Indexes are declared inline so there is no ALTER. The tables are tiny
       (hundreds to a few thousand rows), far below max_heap_table_size.
       `merged` and `bpd` are both derived from ONE raw pass over ncds +
       vital_sign: bpd is exactly the distinct (pid, dt) of that pass, merged is
       its MAX() per (pid, dt) where sys is present - the same two arms, the
       same filters, the same GROUP BY, read once instead of twice. */
    $T_RAW = "$LD.`ncd_scratch_raw_$sfx`";
    $RAW = "SELECT n.client_id pid, DATE(n.date) dt, MAX(CASE WHEN n.vitael_id=$SYS THEN n.value END) sys, MAX(CASE WHEN n.vitael_id=$DIA THEN n.value END) dia FROM $S.ncds n JOIN htn h ON h.pid=n.client_id WHERE n.vitael_id IN ($SYS,$DIA) AND COALESCE(n.deleted,0)=0 AND n.date<=CURDATE() GROUP BY 1,2 "
         . ($hasVitalSign ? "UNION ALL SELECT v.patient_id, DATE(v.date), MAX(CASE WHEN v.vital_id=$SYS THEN v.value END), MAX(CASE WHEN v.vital_id=$DIA THEN v.value END) FROM $S.vital_sign v JOIN htn h ON h.pid=v.patient_id WHERE v.vital_id IN ($SYS,$DIA) AND v.date<=CURDATE() GROUP BY 1,2" : '');
    try {
        ncd_create_scratch($pdo, $T_HTN, 'PRIMARY KEY (pid)', $HTN);
        $HTN = "SELECT pid FROM $T_HTN";

        ncd_create_scratch($pdo, $T_RAW, 'INDEX USING BTREE (pid, dt)', "WITH htn AS ($HTN) $RAW");

        ncd_create_scratch($pdo, $T_MERGED, 'INDEX USING BTREE (pid, dt), INDEX USING BTREE (dt)',
            "SELECT pid, dt, MAX(sys) sys, MAX(dia) dia FROM $T_RAW u WHERE sys IS NOT NULL GROUP BY pid, dt");
        $MERGED = "SELECT pid, dt, sys, dia FROM $T_MERGED";

        ncd_create_scratch($pdo, $T_BPD, 'INDEX USING BTREE (pid, dt)', "SELECT DISTINCT pid, dt FROM $T_RAW");
        $BPD = "SELECT pid, dt FROM $T_BPD";

        ncd_create_scratch($pdo, $T_ENR, 'INDEX USING BTREE (pid), INDEX USING BTREE (e)', "WITH htn AS ($HTN) $ENR");
        $ENR = "SELECT pid, e FROM $T_ENR";

    /* ---- Q1: register / under care / LTFU / denominator ------------------ */
    $q1 = run_select("WITH htn AS ($HTN), bpd AS ($BPD), enr AS ($ENR), lb AS (SELECT pid, MAX(dt) mx FROM bpd GROUP BY pid)
        SELECT COUNT(*) cohort,
               COALESCE(SUM(l.mx IS NULL OR l.mx < CURDATE()-INTERVAL 12 MONTH),0) ltfu,
               COALESCE(SUM(l.mx >= CURDATE()-INTERVAL 12 MONTH),0) under_care,
               COALESCE(SUM(e.e < CURDATE()-INTERVAL 3 MONTH AND l.mx >= CURDATE()-INTERVAL 12 MONTH),0) den
          FROM enr e LEFT JOIN lb l ON l.pid=e.pid")[0] ?? [];
    $reg = (int) ($q1['cohort'] ?? 0); $under = (int) ($q1['under_care'] ?? 0);
    $ltfu = (int) ($q1['ltfu'] ?? 0); $den = (int) ($q1['den'] ?? 0);

    /* ---- Q2: outcome trio (latest BP in the 3-month window) -------------- */
    $q2 = run_select("WITH htn AS ($HTN), enr AS ($ENR), merged AS ($MERGED),
        ranked AS (SELECT m.*, ROW_NUMBER() OVER (PARTITION BY m.pid ORDER BY m.dt DESC) rn FROM merged m WHERE m.dt >= CURDATE()-INTERVAL 3 MONTH),
        latest AS (SELECT * FROM ranked WHERE rn=1)
      SELECT COUNT(*) with_bp, COALESCE(SUM(l.sys<140 AND l.dia<90),0) ctrl, COALESCE(SUM(NOT(l.sys<140 AND l.dia<90)),0) unc
        FROM latest l JOIN enr e ON e.pid=l.pid AND e.e < CURDATE()-INTERVAL 3 MONTH")[0] ?? [];
    $ctrlN = (int) ($q2['ctrl'] ?? 0); $uncN = (int) ($q2['unc'] ?? 0);
    $nvN = $den - (int) ($q2['with_bp'] ?? 0);

    /* ---- Q3b: rolling 3-month cohort trend (chart last point == cards) --- */
    $q3b = run_select("WITH RECURSIVE mons (asof, i) AS (
          SELECT CURDATE(), 0
          UNION ALL SELECT LAST_DAY(DATE_SUB(asof, INTERVAL 1 MONTH)), i+1 FROM mons WHERE i < 13
        ),
        htn AS ($HTN), enr AS ($ENR), merged AS ($MERGED),
        base AS (SELECT mo.asof, e.pid, (e.e < DATE_SUB(mo.asof, INTERVAL 3 MONTH)) elig
                 FROM mons mo JOIN enr e ON e.e <= mo.asof),
        lb AS (SELECT mo.asof, b.pid, MAX(b.dt) mx FROM mons mo JOIN merged b ON b.dt <= mo.asof GROUP BY mo.asof, b.pid),
        l3 AS (SELECT mo.asof, b.pid, b.sys, b.dia,
                      ROW_NUMBER() OVER (PARTITION BY mo.asof, b.pid ORDER BY b.dt DESC) rn
               FROM mons mo JOIN merged b ON b.dt <= mo.asof AND b.dt >= DATE_SUB(mo.asof, INTERVAL 3 MONTH))
        SELECT DATE_FORMAT(ba.asof,'%Y-%m') m,
          COALESCE(SUM(l.mx >= DATE_SUB(ba.asof, INTERVAL 12 MONTH)),0) uc,
          COALESCE(SUM(ba.elig AND l.mx >= DATE_SUB(ba.asof, INTERVAL 12 MONTH)),0) den,
          COALESCE(SUM(ba.elig AND t.sys<140 AND t.dia<90),0) ctrl,
          COALESCE(SUM(ba.elig AND t.pid IS NOT NULL AND NOT (t.sys<140 AND t.dia<90)),0) unc
        FROM base ba
        LEFT JOIN lb l ON l.asof = ba.asof AND l.pid = ba.pid
        LEFT JOIN l3 t ON t.asof = ba.asof AND t.pid = ba.pid AND t.rn = 1
        GROUP BY 1 ORDER BY 1");

    /* ---- Q4: enrolment growth -------------------------------------------- */
    $q4 = run_select("WITH htn AS ($HTN), enr AS ($ENR) SELECT DATE_FORMAT(e,'%Y-%m') m, COUNT(*) n FROM enr GROUP BY 1 ORDER BY 1");

    /* ---- protocol: follow-up after an uncontrolled reading ---------------- */
    $proto = run_select("WITH htn AS ($HTN), merged AS ($MERGED),
        seq AS (SELECT m.*, LEAD(m.dt) OVER (PARTITION BY m.pid ORDER BY m.dt) nxt FROM merged m)
      SELECT COUNT(*) ep,
             COALESCE(SUM(DATEDIFF(nxt, dt) <= 45),0) ot,
             COALESCE(SUM(DATEDIFF(nxt, dt) BETWEEN 46 AND 90),0) lt,
             COALESCE(SUM(nxt IS NULL OR DATEDIFF(nxt, dt) > 90),0) ms
        FROM seq
       WHERE NOT (sys < 140 AND dia < 90)
         AND dt BETWEEN CURDATE()-INTERVAL 12 MONTH AND CURDATE()-INTERVAL 45 DAY")[0] ?? [];

    /* Therapeutic inertia: prescription-day pairs 21-120 d apart, first day
       uncontrolled, drug set unchanged on the second day. */
    $inert = (!$hasProducts) ? ['pairs' => 0, 'inert' => 0] : run_select("WITH htn AS ($HTN), merged AS ($MERGED),
        rxd AS (SELECT n.client_id pid, DATE(n.date) dt,
                       GROUP_CONCAT(DISTINCT p.description ORDER BY p.description SEPARATOR '|') sig
                  FROM $S.ncds n JOIN htn h ON h.pid=n.client_id
                  JOIN $S.products p ON p.prod_id = CAST(n.ttt AS UNSIGNED)
                 WHERE n.vitael_id=$TTT AND COALESCE(n.deleted,0)=0
                   AND n.date >= CURDATE()-INTERVAL 13 MONTH AND n.date <= CURDATE()
                 GROUP BY 1,2),
        seq AS (SELECT r.pid, r.dt, r.sig,
                       LEAD(r.dt)  OVER (PARTITION BY r.pid ORDER BY r.dt) ndt,
                       LEAD(r.sig) OVER (PARTITION BY r.pid ORDER BY r.dt) nsig,
                       b.sys, b.dia
                  FROM rxd r LEFT JOIN merged b ON b.pid = r.pid AND b.dt = r.dt)
      SELECT COUNT(*) pairs, COALESCE(SUM(sig = nsig),0) inert
        FROM seq
       WHERE ndt IS NOT NULL AND DATEDIFF(ndt, dt) BETWEEN 21 AND 120
         AND sys IS NOT NULL AND NOT (sys < 140 AND dia < 90)
         AND dt >= CURDATE()-INTERVAL 12 MONTH")[0] ?? ['pairs' => 0, 'inert' => 0];
    $inert = $inert ?: ['pairs' => 0, 'inert' => 0];

    /* ---- crisis: latest reading >= 180/110 -------------------------------- */
    $crisis = (int) (run_select("WITH htn AS ($HTN), merged AS ($MERGED),
        latest AS (SELECT m.*, ROW_NUMBER() OVER (PARTITION BY m.pid ORDER BY m.dt DESC) rn FROM merged m)
      SELECT COUNT(*) n FROM latest WHERE rn=1 AND (sys >= 180 OR dia >= 110)
         AND dt >= CURDATE()-INTERVAL 12 MONTH")[0]['n'] ?? 0);

    /* ---- optional blocks (tolerate schema variants) ----------------------- */
    $q8 = $try(fn() => run_select("SELECT
        (SELECT COUNT(DISTINCT client_id) FROM $S.ncds WHERE vitael_id=$DIAG AND value=$HTNV AND COALESCE(deleted,0)=0) htn,
        (SELECT COUNT(*) FROM (SELECT client_id FROM $S.ncds WHERE vitael_id=$DIAG AND value=$HTNV AND COALESCE(deleted,0)=0 GROUP BY client_id) a
          WHERE a.client_id IN (SELECT client_id FROM $S.ncds WHERE vitael_id=$DIAG AND value=$DMV AND COALESCE(deleted,0)=0)) both_")[0] ?? null);

    $q9 = $try(fn() => run_select("WITH htn AS ($HTN)
        SELECT p.sex, CASE WHEN TIMESTAMPDIFF(YEAR,STR_TO_DATE(LEFT(p.age,10),'%Y-%m-%d'),CURDATE())<30 THEN 0
                           WHEN TIMESTAMPDIFF(YEAR,STR_TO_DATE(LEFT(p.age,10),'%Y-%m-%d'),CURDATE())<50 THEN 1
                           WHEN TIMESTAMPDIFF(YEAR,STR_TO_DATE(LEFT(p.age,10),'%Y-%m-%d'),CURDATE())<70 THEN 2 ELSE 3 END band, COUNT(*) n
          FROM htn h JOIN $S.patients p ON p.patient_id=h.pid WHERE p.age REGEXP '^[0-9]{4}' GROUP BY p.sex, band"));

    $overdueN = $try(fn() => (int) (run_select("WITH htn AS ($HTN),
        la AS (SELECT pid, MAX(lastapp) lastapp FROM (
                SELECT ap.client_id pid, MAX(ap.app_date) lastapp FROM $S.appointement ap JOIN htn h ON h.pid=ap.client_id
                 WHERE COALESCE(ap.deleted,0)=0 AND ap.status=1 AND ap.app_date < CURDATE() GROUP BY ap.client_id
                " . (table_exists('ncd_appointments') ? "UNION ALL
                SELECT np.medisoft_patient_id pid, MAX(na.appointment_date) FROM ncd_appointments na JOIN ncd_patients np ON np.id = na.patient_id
                  JOIN htn h ON h.pid = np.medisoft_patient_id
                 WHERE na.status NOT IN ('cancelled','rescheduled') AND na.appointment_date < CURDATE() GROUP BY np.medisoft_patient_id" : "") . "
               ) lax GROUP BY pid),
        av AS (SELECT v.patient_id pid, MAX(DATE(v.date)) lastv FROM $S.vital_sign v WHERE v.date<=CURDATE() GROUP BY 1
               UNION ALL SELECT e.client_id, MAX(e.date) FROM $S.encounters e WHERE e.date<=CURDATE() GROUP BY 1),
        lv AS (SELECT pid, MAX(lastv) lastv FROM av GROUP BY pid)
      SELECT COALESCE(SUM(lv.lastv IS NULL OR lv.lastv < la.lastapp),0) n FROM la LEFT JOIN lv ON lv.pid=la.pid")[0]['n'] ?? 0));

    $preLtfuN = (int) ($try(fn() => run_select("WITH htn AS ($HTN), bpd AS ($BPD), lb AS (SELECT pid, MAX(dt) mx FROM bpd GROUP BY pid)
      SELECT COUNT(*) n FROM lb WHERE mx BETWEEN CURDATE()-INTERVAL 365 DAY AND CURDATE()-INTERVAL 240 DAY")[0]['n'] ?? 0) ?? 0);

    $stock = $try(fn() => run_select("SELECT x.description name, x.balance FROM (
        SELECT p.description, s.balance, ROW_NUMBER() OVER (PARTITION BY s.prod_id ORDER BY s.date DESC, s.stock_id DESC) rn
          FROM $S.stock s JOIN $S.products p ON p.prod_id=s.prod_id
         WHERE p.description REGEXP '$DRUG_REGEX') x WHERE x.rn=1 ORDER BY x.balance+0 ASC LIMIT 8"));

    $today = $try(fn() => run_select("WITH htn AS ($HTN), merged AS ($MERGED)
        SELECT (SELECT COUNT(DISTINCT e.client_id) FROM $S.encounters e JOIN htn h ON h.pid=e.client_id WHERE DATE(e.date)=CURDATE()) seen,
               (SELECT COUNT(*) FROM merged WHERE dt=CURDATE()) bp_taken")[0] ?? null);

    /* ---- ever on triple therapy (3+ distinct anti-HTN drugs in one day) --- */
    $triple = $try(fn() => run_select("WITH htn AS ($HTN),
        rxd AS (SELECT n.client_id pid, DATE(n.date) dt, COUNT(DISTINCT p.description) nd
                  FROM $S.ncds n JOIN htn h ON h.pid=n.client_id
                  JOIN $S.products p ON p.prod_id = CAST(n.ttt AS UNSIGNED)
                 WHERE n.vitael_id=$TTT AND COALESCE(n.deleted,0)=0 AND p.description REGEXP '$DRUG_REGEX'
                 GROUP BY 1,2)
      SELECT COUNT(DISTINCT pid) any_rx, COUNT(DISTINCT CASE WHEN nd >= 3 THEN pid END) triple FROM rxd")[0] ?? null);

    /* ---- quarterly cohorts ------------------------------------------------ */
    $cohorts = [];
    $qt = strtotime(date('Y') . '-' . (1 + 3 * (int) floor((date('n') - 1) / 3)) . '-01 -12 months');
    for ($i = 0; $i < 4; $i++) {
        $ft = strtotime('+3 months', $qt);
        $qs = date('Y-m-01', $qt); $qe = date('Y-m-t', strtotime('+2 months', $qt));
        $fs = date('Y-m-01', $ft); $fe = date('Y-m-t', strtotime('+2 months', $ft));
        $r = $try(fn() => run_select("WITH htn AS ($HTN), merged AS ($MERGED), enr AS ($ENR),
            coh AS (SELECT pid FROM enr WHERE e BETWEEN '$qs' AND '$qe'),
            lastq AS (SELECT b.pid, MAX(b.dt) md FROM merged b JOIN coh c ON c.pid=b.pid WHERE b.dt BETWEEN '$fs' AND '$fe' GROUP BY b.pid)
          SELECT (SELECT COUNT(*) FROM coh) n, COUNT(*) seen, COALESCE(SUM(b.sys<140 AND b.dia<90),0) ctrl
            FROM lastq l JOIN merged b ON b.pid=l.pid AND b.dt=l.md")[0] ?? null);
        if ($r && (int) $r['n'] > 0) {
            $cohorts[] = ['q' => 'Q' . (int) ceil((int) date('n', $qt) / 3) . ' ' . date('Y', $qt),
                          'n' => (int) $r['n'], 'seen' => (int) $r['seen'], 'ctrl' => (int) $r['ctrl']];
        }
        $qt = $ft;
    }

    /* ---- shape 12-month series (today = last point) ----------------------- */
    $byM = []; foreach ($q3b as $r) $byM[$r['m']] = $r;
    $months = [];
    for ($i = 11; $i >= 0; $i--) $months[] = date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
    $enrolBy = []; foreach ($q4 as $r) $enrolBy[$r['m']] = (int) $r['n'];
    $cum = 0; foreach ($enrolBy as $m => $n) if ($m < $months[0]) $cum += $n;
    $series = ['labels' => [], 'protected' => [], 'uc' => [], 'c' => [], 'u' => [], 'nv' => [], 'cum' => [], 'newM' => []];
    foreach ($months as $m) {
        $r = $byM[$m] ?? ['uc' => 0, 'den' => 0, 'ctrl' => 0, 'unc' => 0];
        $d2 = (int) $r['den'];
        $series['labels'][] = $m;
        $series['protected'][] = (int) $r['ctrl'];
        $series['uc'][] = (int) $r['uc'];
        $series['c'][] = $pc((int) $r['ctrl'], $d2);
        $series['u'][] = $pc((int) $r['unc'], $d2);
        $series['nv'][] = $pc($d2 - (int) $r['ctrl'] - (int) $r['unc'], $d2);
        $cum += $enrolBy[$m] ?? 0;
        $series['cum'][] = $cum;
        $series['newM'][] = $enrolBy[$m] ?? 0;
    }

    $ep = (int) ($proto['ep'] ?? 0);
    /* Say plainly what this facility can support, so the page can show "no data"
       instead of a fabricated 0%. `has_data` = anyone in the register at all;
       `has_bp` = at least one reading inside the 3-month control window. */
    $payload = [
        'ok' => true,
        'queried' => date('Y-m-d'),
        'schema' => $S,
        'capabilities' => $capabilities,
        'notes' => $notes,
        'has_data' => $reg > 0,
        'has_bp' => ((int) ($q2['with_bp'] ?? 0)) > 0,
        'facility' => ucfirst(strtolower(trim((string) $fname))),
        'kpis' => [
            'registered' => $reg, 'uc' => $under,
            'ctrl_pct' => $pc($ctrlN, $den), 'unc_pct' => $pc($uncN, $den), 'nv_pct' => $pc($nvN, $den),
            'ctrl_n' => $ctrlN, 'unc_n' => $uncN, 'nv_n' => $nvN, 'den' => $den,
            'ltfu_n' => $ltfu, 'ltfu_pct' => $reg > 0 ? round(100 * $ltfu / $reg, 1) : 0,
            'target' => $FACILITY_TARGET, 'target_pct' => $FACILITY_TARGET ? $pc($reg, $FACILITY_TARGET) : null,
            'crisis' => $crisis,
            'overdue_n' => $overdueN, 'preltfu_n' => $preLtfuN,
        ],
        'cascade' => ['target' => $FACILITY_TARGET, 'registered' => $reg, 'uc' => $under, 'ctrl' => $ctrlN],
        'protocol' => [
            'episodes' => $ep,
            'on_time' => (int) ($proto['ot'] ?? 0), 'late' => (int) ($proto['lt'] ?? 0), 'missed' => (int) ($proto['ms'] ?? 0),
            'action_pct' => $ep > 0 ? $pc((int) $proto['ot'] + (int) $proto['lt'], $ep) : null,
            'on_time_pct' => $ep > 0 ? $pc((int) $proto['ot'], $ep) : null,
            'pairs' => (int) ($inert['pairs'] ?? 0), 'inertia' => (int) ($inert['inert'] ?? 0),
            'inertia_pct' => ((int) ($inert['pairs'] ?? 0)) > 0 ? $pc((int) $inert['inert'], (int) $inert['pairs']) : null,
        ],
        'today' => $today ? ['seen' => (int) $today['seen'], 'bp_taken' => (int) $today['bp_taken']] : null,
        'series' => $series,
        'cohorts' => $cohorts,
        'comorbid' => $q8 ? ['htn' => (int) $q8['htn'], 'both' => (int) $q8['both_']] : null,
        'pyramid' => $q9 ? array_map(static fn($r) => [
            'band' => (int) $r['band'], 'sex' => ((string) $r['sex'] === '2' ? 'Female' : 'Male'), 'n' => (int) $r['n'],
        ], $q9) : null,
        'stock' => $stock ?: null,
        'triple' => $triple ? ['any_rx' => (int) $triple['any_rx'], 'triple' => (int) $triple['triple']] : null,
    ];
    } catch (Throwable $fdErr) {
        /* Report the real reason. If this propagated, safe_endpoint would turn
           it into a 200 with {"ok":true,"data":[]} and the page would render a
           blank "success" - the trap in claude/silent-get-failures.md. */
        error_log('[facility dashboard] query failed on schema ' . $S . ': ' . $fdErr->getMessage());
        foreach ([$T_HTN, $T_RAW, $T_MERGED, $T_ENR, $T_BPD] as $tbl) {
            try { $pdo->exec("DROP TABLE IF EXISTS $tbl"); } catch (Throwable $e) { /* ignore */ }
        }
        json_response(['ok' => false, 'error' =>
            "Could not build this facility's HTN figures from schema `$S`: " . $fdErr->getMessage()]);
        return;
    } finally {
        foreach ([$T_HTN, $T_RAW, $T_MERGED, $T_ENR, $T_BPD] as $tbl) {
            try { $pdo->exec("DROP TABLE IF EXISTS $tbl"); } catch (Throwable $e) { /* ignore */ }
        }
    }
    @file_put_contents($FD_CACHE_FILE, json_encode($payload), LOCK_EX);
    json_response($payload);
}, 'facility dashboard');
