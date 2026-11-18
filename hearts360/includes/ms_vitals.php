<?php
/**
 * includes/ms_vitals.php - local, indexed snapshot of Medisoft's NCD vital signs.
 *
 * WHY (performance plan step 2, 2026-09-05 - see claude/performance-plan.md)
 * ---------------------------------------------------------------------------
 * <medisoft>.view_ncd_vital_signs is a GROUP BY pivot over ALL vital_sign rows
 * of the whole hospital (162,716 rows, 9,329 patients, every service) and the
 * base table has no index but its primary key. Every scan materialises an
 * ~81k-row temp table: 2.2 s, and because it is a TEMPTABLE view no outer
 * predicate is pushed inside (345 ms even for one patient). The landing pages
 * scanned it 2-4 times per request. That is the whole reason the app was slow.
 *
 * WHAT
 * ----
 * `ms_vitals` holds the SAME columns as the view, for NCD patients only
 * (those with a medisoft_patient_id in `patients`), keyed (patient_id,
 * measured_date). Endpoints read it through ms_vitals_src() in place of the
 * view name; column names are identical so their SQL is otherwise untouched.
 *
 * HOW IT STAYS CURRENT
 * --------------------
 *  - Incremental: rows with vital_sign_id greater than the last one seen - a
 *    primary-key range scan, milliseconds - merged in with the view's own MAX()
 *    semantics. Runs from the 45 s heartbeat (api/realtime-sync.php) and lazily
 *    from any reader when the snapshot is older than MS_VITALS_MAX_AGE_SEC.
 *  - Coverage: a patient who appears in `patients` after the last build (a new
 *    NCD client, a walk-in ingested just-in-time) is backfilled from the raw
 *    table on the next refresh, so no reader ever sees an empty history.
 *  - Full rebuild nightly (bin/recompute_status.php) FROM THE VIEW ITSELF, so
 *    parity with Medisoft is re-established every day and in-place edits or
 *    physical deletes in vital_sign (which the incremental path cannot see)
 *    are corrected within 24 h.
 *
 * FAIL-SAFE
 * ---------
 * ms_vitals_src() returns the snapshot only when the table exists AND a full
 * build has completed. Otherwise it returns the Medisoft view, and every
 * endpoint behaves exactly as before this file existed. A refresh failure is
 * logged and leaves the last good snapshot in place; it never throws into a
 * request. Rolling back is therefore: stop calling the refresh, or drop the
 * table - readers fall back on their own.
 *
 * Tables are self-provisioned (CREATE TABLE IF NOT EXISTS) because the
 * migration runner is CLI-only; sql/migrations/0060_ms_vitals_snapshot.sql
 * carries the same DDL for the schema record and fresh installs.
 */

const MS_VITALS_TABLE       = 'ncd_ms_vitals';
const MS_VITALS_STATE_TABLE = 'ncd_ms_vitals_state';
const MS_VITALS_COVER_TABLE = 'ncd_ms_vitals_patients';
const MS_VITALS_MAX_AGE_SEC = 60;
const MS_VITALS_LOCK        = 'h360_ms_vitals_refresh';

/** Column -> vitael_sign label, in the view's own order and spelling. */
function ms_vitals_measure_map(): array
{
    return [
        'systolic'    => 'Systolic',
        'diastolic'   => 'Diastolic',
        'blood_sugar' => 'BG',
        'weight'      => 'Poids',
        'height'      => 'Height',
        'bmi'         => 'BMI',
        'hba1c'       => 'HBA1C',
        'oxygen'      => 'Oxygene',
        'creatinine'  => 'Creatinine',
        'proteinuria' => 'Proteinuries',
        'pulse'       => 'Rate',
    ];
}

function ms_vitals_columns(): array
{
    return array_merge(['patient_id', 'measured_date'], array_keys(ms_vitals_measure_map()));
}

/** Create the three tables if missing. Cached per request. Never throws. */
function ms_vitals_provision(): bool
{
    static $ok = null;
    if ($ok !== null) { return $ok; }
    try {
        $pdo = db();
        /* Not before the module is installed (2026-09-22). Creating these three
           tables on a database where migration 001 has not run yet left module
           tables without a ledger, and migrate.php then refused both a fresh
           install and the stand-alone import. Until 001 is recorded, readers use
           the Medisoft view - exactly what they do when the snapshot is not ready. */
        try {
            $installed = (bool) $pdo->query("SELECT 1 FROM `ncd_schema_migrations` WHERE version = '001' LIMIT 1")->fetchColumn();
        } catch (Throwable $e) { $installed = false; }
        if (!$installed) { return $ok = false; }
        $measures = '';
        foreach (array_keys(ms_vitals_measure_map()) as $c) { $measures .= "  `$c` DOUBLE NULL,\n"; }
        $pdo->exec("CREATE TABLE IF NOT EXISTS `" . MS_VITALS_TABLE . "` (
  patient_id INT NOT NULL,
  measured_date DATE NOT NULL,
$measures  PRIMARY KEY (patient_id, measured_date),
  KEY idx_msv_date (measured_date)
) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `" . MS_VITALS_STATE_TABLE . "` (
  k VARCHAR(32) NOT NULL PRIMARY KEY,
  v VARCHAR(64) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `" . MS_VITALS_COVER_TABLE . "` (
  medisoft_patient_id INT NOT NULL PRIMARY KEY,
  covered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");
        $ok = true;
    } catch (Throwable $e) {
        error_log('[ms_vitals] provision failed: ' . $e->getMessage());
        $ok = false;
    }
    return $ok;
}

function ms_vitals_state_get(string $k): ?string
{
    try {
        $st = db()->prepare('SELECT v FROM `' . MS_VITALS_STATE_TABLE . '` WHERE k = :k LIMIT 1');
        $st->execute(['k' => $k]);
        $v = $st->fetchColumn();
        return $v === false ? null : (string) $v;
    } catch (Throwable $e) { return null; }
}

function ms_vitals_state_set(string $k, ?string $v): void
{
    $st = db()->prepare('INSERT INTO `' . MS_VITALS_STATE_TABLE . '` (k, v) VALUES (:k, :v)
                         ON DUPLICATE KEY UPDATE v = VALUES(v)');
    $st->execute(['k' => $k, 'v' => $v]);
}

/** True once a full build has completed - the only state in which readers use the snapshot. */
function ms_vitals_ready(): bool
{
    static $ready = null;
    if ($ready !== null) { return $ready; }
    if (!ms_vitals_provision()) { return $ready = false; }
    return $ready = (ms_vitals_state_get('last_full_at') !== null);
}

/**
 * The table expression endpoints should read vitals from. Snapshot when ready,
 * otherwise the Medisoft view. Refreshes the snapshot lazily (once per request)
 * when it is older than MS_VITALS_MAX_AGE_SEC, so no reader can forget to.
 */
function ms_vitals_src(): string
{
    static $src = null;
    if ($src !== null) { return $src; }
    if (!ms_vitals_ready()) {
        return $src = MEDISOFT_DB . '.view_ncd_vital_signs';
    }
    ms_vitals_ensure_fresh();
    return $src = '`' . DB_NAME . '`.`' . MS_VITALS_TABLE . '`';
}

/**
 * Rows shaped like information_schema.columns for whichever source is active,
 * so endpoints that introspect the view's column names keep working unchanged.
 */
function ms_vitals_cols_rows(): array
{
    if (ms_vitals_ready()) {
        return array_map(static fn($c) => ['column_name' => $c, 'COLUMN_NAME' => $c], ms_vitals_columns());
    }
    return run_select(
        "SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'view_ncd_vital_signs'",
        ['db' => MEDISOFT_DB]
    );
}

/** The pivot SELECT, identical to the view's definition, over a WHERE the caller supplies. */
function ms_vitals_pivot_select(string $where): string
{
    $md = MEDISOFT_DB;
    $cols = '';
    foreach (ms_vitals_measure_map() as $col => $label) {
        $cols .= ",\n       MAX(CASE WHEN v.vitael = " . db()->quote($label) . " THEN vs.value END) AS `$col`";
    }
    $labels = implode(',', array_map(static fn($l) => db()->quote($l), array_values(ms_vitals_measure_map())));
    return "SELECT vs.patient_id, vs.date AS measured_date$cols
       FROM `$md`.`vital_sign` vs
       JOIN `$md`.`vitael_sign` v ON v.id = vs.vital_id
       WHERE v.vitael IN ($labels) AND vs.date IS NOT NULL AND ($where)
       GROUP BY vs.patient_id, vs.date";
}

/** ON DUPLICATE KEY clause that reproduces the view's MAX() per (patient, date). */
function ms_vitals_merge_clause(): string
{
    $parts = [];
    foreach (array_keys(ms_vitals_measure_map()) as $c) {
        $parts[] = "`$c` = IF(VALUES(`$c`) IS NULL, `$c`, IF(`$c` IS NULL, VALUES(`$c`), GREATEST(`$c`, VALUES(`$c`))))";
    }
    return implode(",\n  ", $parts);
}

function ms_vitals_insert_head(): string
{
    return 'INSERT INTO `' . MS_VITALS_TABLE . '` (`' . implode('`,`', ms_vitals_columns()) . '`)';
}

/**
 * Incremental refresh: new vital_sign rows since the last id seen, plus a
 * backfill for any NCD patient not yet covered. Cheap enough to run every
 * 45 s. Returns a small report; never throws.
 */
function ms_vitals_refresh_incremental(): array
{
    $rep = ['ran' => false];
    if (!ms_vitals_provision()) { return $rep + ['error' => 'not provisioned']; }
    $pdo = db();
    try {
        if (!(int) $pdo->query("SELECT GET_LOCK(" . $pdo->quote(MS_VITALS_LOCK) . ", 0)")->fetchColumn()) {
            return $rep + ['skipped' => 'another refresh is running'];
        }
        try {
            $t0 = microtime(true);
            $md = MEDISOFT_DB;

            // 1. New rows by primary-key range.
            $last = (int) (ms_vitals_state_get('last_vital_sign_id') ?? 0);
            $max  = (int) $pdo->query("SELECT COALESCE(MAX(vital_sign_id),0) FROM `$md`.`vital_sign`")->fetchColumn();
            $inserted = 0;
            if ($max > $last) {
                $sql = ms_vitals_insert_head() . "\n" . ms_vitals_pivot_select(
                    "vs.vital_sign_id > $last AND vs.vital_sign_id <= $max
                     AND vs.patient_id IN (SELECT medisoft_patient_id FROM ncd_patients WHERE medisoft_patient_id IS NOT NULL)"
                ) . "\nON DUPLICATE KEY UPDATE\n  " . ms_vitals_merge_clause();
                $inserted = $pdo->exec($sql);
                ms_vitals_state_set('last_vital_sign_id', (string) $max);
            }

            // 2. Coverage: patients that joined the register since the last build.
            $missing = $pdo->query(
                "SELECT DISTINCT p.medisoft_patient_id FROM ncd_patients p
                  LEFT JOIN `" . MS_VITALS_COVER_TABLE . "` c ON c.medisoft_patient_id = p.medisoft_patient_id
                 WHERE p.medisoft_patient_id IS NOT NULL AND c.medisoft_patient_id IS NULL LIMIT 200"
            )->fetchAll(PDO::FETCH_COLUMN);
            $backfilled = $missing ? ms_vitals_backfill(array_map('intval', $missing)) : 0;

            ms_vitals_state_set('last_incremental_at', date('Y-m-d H:i:s'));
            $rep = ['ran' => true, 'from_id' => $last, 'to_id' => $max, 'rows_merged' => $inserted,
                    'patients_backfilled' => $backfilled, 'ms' => (int) round((microtime(true) - $t0) * 1000)];
        } finally {
            $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote(MS_VITALS_LOCK) . ")");
        }
    } catch (Throwable $e) {
        error_log('[ms_vitals] incremental refresh failed: ' . $e->getMessage());
        $rep['error'] = $e->getMessage();
    }
    return $rep;
}

/** Pivot the full history of the given Medisoft patient ids into the snapshot. */
function ms_vitals_backfill(array $medisoftIds): int
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $medisoftIds))));
    if (!$ids) { return 0; }
    $pdo = db();
    $in = implode(',', $ids);
    $sql = ms_vitals_insert_head() . "\n" . ms_vitals_pivot_select("vs.patient_id IN ($in)")
         . "\nON DUPLICATE KEY UPDATE\n  " . ms_vitals_merge_clause();
    $pdo->exec($sql);
    $st = $pdo->prepare('INSERT IGNORE INTO `' . MS_VITALS_COVER_TABLE . '` (medisoft_patient_id) VALUES (:id)');
    foreach ($ids as $id) { $st->execute(['id' => $id]); }
    return count($ids);
}

/**
 * Full rebuild FROM THE VIEW (parity by construction), inside a transaction so
 * readers never observe an empty table. ~2.5 s. Nightly, or on first install.
 */
function ms_vitals_rebuild_full(): array
{
    $rep = ['ran' => false];
    if (!ms_vitals_provision()) { return $rep + ['error' => 'not provisioned']; }
    $pdo = db();
    try {
        if (!(int) $pdo->query("SELECT GET_LOCK(" . $pdo->quote(MS_VITALS_LOCK) . ", 5)")->fetchColumn()) {
            return $rep + ['skipped' => 'another refresh is running'];
        }
        try {
            $t0 = microtime(true);
            $md = MEDISOFT_DB; $ld = DB_NAME;
            // Read the high-water mark BEFORE the copy so rows written during the
            // copy are picked up by the next incremental pass, never skipped.
            $max = (int) $pdo->query("SELECT COALESCE(MAX(vital_sign_id),0) FROM `$md`.`vital_sign`")->fetchColumn();
            $cols = '`' . implode('`,`', ms_vitals_columns()) . '`';
            $pdo->beginTransaction();
            $pdo->exec('DELETE FROM `' . MS_VITALS_TABLE . '`');
            $pdo->exec('DELETE FROM `' . MS_VITALS_COVER_TABLE . '`');
            $n = $pdo->exec(ms_vitals_insert_head() . "
                SELECT $cols FROM `$md`.`view_ncd_vital_signs`
                 WHERE measured_date IS NOT NULL AND patient_id IN (SELECT medisoft_patient_id FROM ncd_patients WHERE medisoft_patient_id IS NOT NULL)");
            $pdo->exec('INSERT IGNORE INTO `' . MS_VITALS_COVER_TABLE . "` (medisoft_patient_id)
                SELECT DISTINCT medisoft_patient_id FROM ncd_patients WHERE medisoft_patient_id IS NOT NULL");
            ms_vitals_state_set('last_vital_sign_id', (string) $max);
            ms_vitals_state_set('last_full_at', date('Y-m-d H:i:s'));
            ms_vitals_state_set('last_incremental_at', date('Y-m-d H:i:s'));
            $pdo->commit();
            $rep = ['ran' => true, 'rows' => $n, 'high_water_id' => $max,
                    'ms' => (int) round((microtime(true) - $t0) * 1000)];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        } finally {
            $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote(MS_VITALS_LOCK) . ")");
        }
    } catch (Throwable $e) {
        error_log('[ms_vitals] full rebuild failed: ' . $e->getMessage());
        $rep['error'] = $e->getMessage();
    }
    return $rep;
}

/** Refresh incrementally if the snapshot is older than the freshness window. Once per request. */
function ms_vitals_ensure_fresh(int $maxAgeSec = MS_VITALS_MAX_AGE_SEC): void
{
    static $done = false;
    if ($done) { return; }
    $done = true;
    try {
        $at = ms_vitals_state_get('last_incremental_at');
        if ($at !== null && (time() - strtotime($at)) < $maxAgeSec) { return; }
        ms_vitals_refresh_incremental();
    } catch (Throwable $e) {
        error_log('[ms_vitals] ensure_fresh: ' . $e->getMessage());
    }
}

/** Read-only status for diagnostics. */
function ms_vitals_status(): array
{
    $out = ['provisioned' => ms_vitals_provision(), 'ready' => ms_vitals_ready(), 'src' => null];
    if (!$out['provisioned']) { return $out; }
    try {
        $pdo = db();
        $out['src'] = ms_vitals_src();
        $out['rows'] = (int) $pdo->query('SELECT COUNT(*) FROM `' . MS_VITALS_TABLE . '`')->fetchColumn();
        $out['patients_covered'] = (int) $pdo->query('SELECT COUNT(*) FROM `' . MS_VITALS_COVER_TABLE . '`')->fetchColumn();
        foreach (['last_vital_sign_id', 'last_incremental_at', 'last_full_at'] as $k) { $out[$k] = ms_vitals_state_get($k); }
    } catch (Throwable $e) { $out['error'] = $e->getMessage(); }
    return $out;
}

/* ---------------------------------------------------------------------------
 * 2026-09-30: the register-source helpers that lived here moved to
 * includes/cohort_rules.php (one rule set for every screen). These wrappers keep
 * the old names working.
 * ------------------------------------------------------------------------- */
function ncd_module_last_visit_sql(): string
{
    return "SELECT pid AS medisoft_patient_id, last_contact AS last_module_visit FROM (" . ncd_last_contact_sql() . ") mlv0";
}
function ncd_last_visit_expr(string $hostDateExpr, string $moduleAlias = 'mlv'): string
{
    /* the module-side table now already contains the host check-ins, so the later of the two is itself */
    $h = "(CASE WHEN DATE($hostDateExpr) <= CURDATE() THEN DATE($hostDateExpr) END)"; $m = "$moduleAlias.last_module_visit";
    return "CASE WHEN $m IS NULL THEN $h WHEN $h IS NULL THEN $m WHEN $m > $h THEN $m ELSE $h END";
}
