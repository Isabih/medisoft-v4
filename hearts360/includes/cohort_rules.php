<?php
/**
 * ONE set of cohort rules for every screen (2026-09-30, "Option A").
 *
 * Before this file the facility dashboard, the Patients register, the Excel
 * export, the follow-up queue and the nightly job each had their own idea of
 * who is registered, what a visit is, which reading is the latest, and what
 * "lost to follow-up" means (90 days on one page, 12 months on another). The
 * pages disagreed by design. Everything below is the district HEARTS360 /
 * WHO HEARTS vocabulary, which api/facility-dashboard.php already replicated:
 *
 *   registered      member of the condition cohort (see ncd_cohort_sql)
 *   contact         a reception check-in for NCD (clientts service 10), a closed
 *                   module encounter, or any BP/glucose reading, whichever source
 *   under care      last contact within NCD_UNDER_CARE_MONTHS (12)
 *   lost to f/u     no contact for NCD_UNDER_CARE_MONTHS (was "dropped out" on the register)
 *   newly enrolled  enrolled less than NCD_GRACE_MONTHS (3) ago: in care, not yet assessed
 *   no recent reading  under care, enrolled > 3 months, no reading in NCD_RECENT_MONTHS (3)
 *   controlled / uncontrolled  latest BP within 3 months, < 140/90 (BP only, the district rule;
 *                   glucose control is the Diabetes tab's own measure)
 *   missed appointment  a module booking in the last NCD_MISSED_WINDOW_MONTHS (3) with no
 *                   visit that day (Medisoft appointement.status = 1 is NOT attendance),
 *                   and no contact since (came back later = no longer missed)
 *   not seen 6+ months  under care but last contact 6-12 months ago (early warning before LTFU)
 *
 * Every function returns a derived-table SELECT keyed by the MEDISOFT patient id
 * (`pid`), to be LEFT JOINed; expressions take column references. Readings and
 * contacts come from all three stores: Medisoft's EAV (`ncds`), Medisoft's
 * `vital_sign`, and the module's own `ncd_vitals` / `ncd_encounters`.
 */
declare(strict_types=1);

const NCD_UNDER_CARE_MONTHS = 12;
const NCD_RECENT_MONTHS = 3;
const NCD_GRACE_MONTHS = 3;
const NCD_MISSED_WINDOW_MONTHS = 3;
const NCD_STALE_MONTHS = 6;   // "not seen 6+ months" early warning (under care, 6-12 months since last contact)

/** Medisoft vitael_sign ids and ncds diagnosis codes (the module assumes Medisoft's standard seeding). */
const NCD_VITAEL_SYS = 11;
const NCD_VITAEL_DIA = 12;
const NCD_VITAEL_GLU = 13;
const NCD_VITAEL_DIAG = 19;
const NCD_VITAEL_TTT = 26;
const NCD_ANTI_HTN_REGEX = 'amlodipin|nifedipin|captopril|hydrochlorothiazid|atenolol|methyldopa|losartan|lisinopril';

/** condition code => [ncds diagnosis value, catalog code, Medisoft diagnosis text fragment] */
function ncd_cohort_defs(): array
{
    return [
        'htn'    => ['4', 'htn',    'hypertension'],
        'dm'     => ['2', 'dm',     'diabet'],
        'asthma' => ['1', 'asthma', 'asthma'],
        'hf'     => ['3', 'hf',     'heart failure'],
    ];
}

/* Diagnosis display fallback for the register. Newly imported/enrolled patients
   often have the disease only in Medisoft's EAV diagnosis rows or in the visit's
   encounter diagnoses, not yet in ncd_patient_conditions. These derived tables
   surface the canonical NCD condition names without changing the clinical record. */
function ncd_medisoft_condition_sql(): string
{
    if (!ncd_host_has('ncds')) { return "SELECT NULL AS pid, NULL AS condition_text WHERE 0"; }
    $case = "CASE n.value
        WHEN 1 THEN 'Asthma / COPD'
        WHEN 2 THEN 'Type 2 Diabetes'
        WHEN 3 THEN 'Heart Failure'
        WHEN 4 THEN 'Hypertension'
        ELSE NULL END";
    return "SELECT n.client_id AS pid, GROUP_CONCAT(DISTINCT $case ORDER BY $case SEPARATOR ', ') AS condition_text
              FROM " . MEDISOFT_DB . ".ncds n
             WHERE n.vitael_id = " . NCD_VITAEL_DIAG . " AND n.value IN (1,2,3,4) AND COALESCE(n.deleted, 0) = 0
             GROUP BY n.client_id";
}

function ncd_encounter_condition_sql(): string
{
    if (!ncd_host_has('ncd_encounter_diagnoses') || !ncd_host_has('ncd_condition_catalog')) {
        return "SELECT NULL AS patient_id, NULL AS condition_text WHERE 0";
    }
    return "SELECT ed.patient_id, GROUP_CONCAT(DISTINCT cc.name ORDER BY cc.name SEPARATOR ', ') AS condition_text
              FROM ncd_encounter_diagnoses ed
              JOIN ncd_condition_catalog cc ON cc.id = ed.condition_id
             WHERE ed.voided_at IS NULL AND ed.diagnosis_status IN ('Active','Suspected')
             GROUP BY ed.patient_id";
}

function ncd_medisoft_diag_client_condition_sql(): string
{
    if (!ncd_host_has('diag_client') || !ncd_host_has('diags')) { return "SELECT NULL AS pid, NULL AS condition_text WHERE 0"; }
    /* Medisoft's insurance/clinical diagnosis file. Most legacy NCD patients were
       never given an ncds vitael diagnosis row, but the consultation diagnosis is
       here (207 hypertension, 97 type-2 diabetes, 40 asthma, ...). Resolve by the
       diagnosis text rather than those ids: ids are centre-specific. Hyperglycemia
       and renal failure are kept as their own labels - they are what the clinician
       recorded, and neither is proof enough to relabel as diabetes/CKD. */
    $labelCase = "CASE
        WHEN dg.txt LIKE '%heart failure%'
          OR dg.txt LIKE '%cardiac failure%'
          OR dg.txt LIKE '%insuffisance cardiaque%' THEN 'Heart Failure'
        WHEN dg.txt LIKE '%chronic kidney%'
          OR dg.txt LIKE '%kidney disease%' THEN 'Chronic Kidney Disease'
        WHEN dg.txt LIKE '%renal failure%'
          OR dg.txt LIKE '%insuffisance rénale%'
          OR dg.txt LIKE '%insuffisance renale%' THEN 'Renal failure'
        WHEN dg.txt LIKE '%diabet%type%1%'
          OR dg.txt LIKE '%type%1%diabet%' THEN 'Type 1 Diabetes'
        WHEN dg.txt LIKE '%diabet%type%2%'
          OR dg.txt LIKE '%type%2%diabet%' THEN 'Type 2 Diabetes'
        WHEN dg.txt LIKE '%hyperglycemia%'
          OR dg.txt LIKE '%hyperglycémie%'
          OR dg.txt LIKE '%hyperglycemie%' THEN 'Hyperglycemia'
        WHEN dg.txt LIKE '%asthma%'
          OR dg.txt LIKE '%asthme%'
          OR dg.txt LIKE '%copd%'
          OR dg.txt LIKE '%bpco%' THEN 'Asthma / COPD'
        WHEN dg.txt LIKE '%stroke%'
          OR dg.txt LIKE '%accident vasculaire%' THEN 'Stroke (follow-up)'
        WHEN dg.txt LIKE '%hypertension%' THEN 'Hypertension'
        ELSE NULL END";
    $relevant = "(dg.txt LIKE '%heart failure%' OR dg.txt LIKE '%cardiac failure%' OR dg.txt LIKE '%insuffisance cardiaque%'
        OR dg.txt LIKE '%chronic kidney%' OR dg.txt LIKE '%kidney disease%'
        OR dg.txt LIKE '%renal failure%' OR dg.txt LIKE '%insuffisance rénale%' OR dg.txt LIKE '%insuffisance renale%'
        OR dg.txt LIKE '%diabet%type%1%' OR dg.txt LIKE '%type%1%diabet%'
        OR dg.txt LIKE '%diabet%type%2%' OR dg.txt LIKE '%type%2%diabet%'
        OR dg.txt LIKE '%hyperglycemia%' OR dg.txt LIKE '%hyperglycémie%' OR dg.txt LIKE '%hyperglycemie%'
        OR dg.txt LIKE '%asthma%' OR dg.txt LIKE '%asthme%' OR dg.txt LIKE '%copd%' OR dg.txt LIKE '%bpco%'
        OR dg.txt LIKE '%stroke%' OR dg.txt LIKE '%accident vasculaire%' OR dg.txt LIKE '%hypertension%')";
    return "SELECT x.pid, GROUP_CONCAT(DISTINCT x.condition_label ORDER BY x.condition_label SEPARATOR ', ') AS condition_text
              FROM (
                  SELECT dc.client_id AS pid, $labelCase AS condition_label
                    FROM " . MEDISOFT_DB . ".diag_client dc
                    JOIN (
                        SELECT dg0.id, LOWER(CONVERT(CONCAT_WS(' ', COALESCE(dg0.english, ''), COALESCE(dg0.french, '')) USING utf8mb4)) AS txt
                          FROM " . MEDISOFT_DB . ".diags dg0
                    ) dg ON dg.id = dc.diag_id
                   WHERE COALESCE(dc.deleted, 0) = 0 AND $relevant
                         AND dc.client_id IN (SELECT regdx.pid FROM (" . ncd_register_pids_sql() . ") regdx)
              ) x
             WHERE x.condition_label IS NOT NULL
             GROUP BY x.pid";
}

function ncd_inferred_condition_sql(): string
{
    if (!ncd_host_has('ncd_encounter_diagnoses')) { return "SELECT NULL AS patient_id, NULL AS condition_text WHERE 0"; }
    $labelCase = "CASE
        WHEN LOWER(ed.diagnosis_title) LIKE '%heart failure%'
          OR LOWER(ed.diagnosis_title) LIKE '%cardiac failure%'
          OR LOWER(ed.diagnosis_title) LIKE '%insuffisance cardiaque%' THEN 'Heart Failure'
        WHEN LOWER(ed.diagnosis_title) LIKE '%chronic kidney%'
          OR LOWER(ed.diagnosis_title) LIKE '%kidney disease%'
          OR LOWER(ed.diagnosis_title) LIKE '%insuffisance rénale%'
          OR LOWER(ed.diagnosis_title) LIKE '%insuffisance renale%' THEN 'Chronic Kidney Disease'
        WHEN LOWER(ed.diagnosis_title) LIKE '%diabet%type%2%'
          OR LOWER(ed.diagnosis_title) LIKE '%type%2%diabet%' THEN 'Type 2 Diabetes'
        WHEN LOWER(ed.diagnosis_title) LIKE '%asthma%'
          OR LOWER(ed.diagnosis_title) LIKE '%asthme%'
          OR LOWER(ed.diagnosis_title) LIKE '%copd%'
          OR LOWER(ed.diagnosis_title) LIKE '%bpco%' THEN 'Asthma / COPD'
        WHEN LOWER(ed.diagnosis_title) LIKE '%stroke%'
          OR LOWER(ed.diagnosis_title) LIKE '%accident vasculaire%' THEN 'Stroke (follow-up)'
        WHEN LOWER(ed.diagnosis_title) LIKE '%hypertension%' THEN 'Hypertension'
        ELSE NULL END";
    return "SELECT x.patient_id, GROUP_CONCAT(DISTINCT x.condition_label ORDER BY x.condition_label SEPARATOR ', ') AS condition_text
              FROM (
                  SELECT ed.patient_id, $labelCase AS condition_label
                    FROM ncd_encounter_diagnoses ed
                   WHERE ed.voided_at IS NULL AND ed.diagnosis_status IN ('Active','Suspected')
              ) x
             WHERE x.condition_label IS NOT NULL
             GROUP BY x.patient_id";
}

function ncd_condition_display_joins(string $localPatientRef, string $medisoftPatientRef): string
{
    return "
             LEFT JOIN (" . ncd_encounter_condition_sql() . ") encdx ON encdx.patient_id = $localPatientRef
             LEFT JOIN (" . ncd_medisoft_condition_sql() . ") msdx ON msdx.pid = $medisoftPatientRef
             LEFT JOIN (" . ncd_medisoft_diag_client_condition_sql() . ") msclaimdx ON msclaimdx.pid = $medisoftPatientRef
             LEFT JOIN (" . ncd_inferred_condition_sql() . ") infdx ON infdx.patient_id = $localPatientRef
            ";
}

function ncd_condition_display_expr(string $baseExpr, string $medisoftDxExpr = 'NULL'): string
{
    return "COALESCE(NULLIF($baseExpr, ''), NULLIF(encdx.condition_text, ''), NULLIF(msdx.condition_text, ''),
            " . $medisoftDxExpr . ", NULLIF(msclaimdx.condition_text, ''), NULLIF(infdx.condition_text, ''), '')";
}

function ncd_host_has(string $table): bool
{
    static $cache = [];
    if (!array_key_exists($table, $cache)) {
        $st = db()->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = :s AND table_name = :t LIMIT 1');
        $st->execute(['s' => MEDISOFT_DB, 't' => $table]);
        $cache[$table] = (bool) $st->fetchColumn();
    }
    return $cache[$table];
}

function ncd_host_has_col(string $table, string $col): bool
{
    static $cache = [];
    $k = "$table.$col";
    if (!array_key_exists($k, $cache)) {
        $st = db()->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema = :s AND table_name = :t AND column_name = :c LIMIT 1');
        $st->execute(['s' => MEDISOFT_DB, 't' => $table, 'c' => $col]);
        $cache[$k] = (bool) $st->fetchColumn();
    }
    return $cache[$k];
}

/**
 * Columns: pid. Members of one condition cohort: a Medisoft `ncds` diagnosis, an
 * active module problem-list entry, a Medisoft `ncd_diagnoses` text, and (HTN only,
 * the district rule) anti-hypertensives prescribed on >= 2 distinct dates.
 */
function ncd_cohort_sql(string $code): string
{
    $defs = ncd_cohort_defs();
    if (!isset($defs[$code])) { throw new InvalidArgumentException("unknown cohort $code"); }
    [$ncdsValue, $catalog, $text] = $defs[$code];
    $md = MEDISOFT_DB;
    $q = static fn(string $s): string => db()->quote($s);
    $arms = [];
    if (ncd_host_has('ncds')) {
        $arms[] = "SELECT n.client_id AS pid FROM $md.ncds n WHERE n.vitael_id = " . NCD_VITAEL_DIAG . " AND n.value = " . $q($ncdsValue) . " AND COALESCE(n.deleted, 0) = 0";
    }
    $arms[] = "SELECT np.medisoft_patient_id FROM ncd_patient_conditions pc
                 JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id AND LOWER(cc.code) = " . $q($catalog) . "
                 JOIN ncd_patients np ON np.id = pc.patient_id
                WHERE pc.status = 'active' AND np.medisoft_patient_id IS NOT NULL";
    if (ncd_host_has_col('ncd_diagnoses', 'ncd_diagnoses')) {
        $arms[] = "SELECT nd.patient_id FROM $md.ncd_diagnoses nd WHERE LOWER(CONVERT(nd.ncd_diagnoses USING utf8mb4)) LIKE " . $q('%' . $text . '%');
    }
    if ($code === 'htn' && ncd_host_has('ncds') && ncd_host_has('products')) {
        $arms[] = "SELECT n.client_id FROM $md.ncds n JOIN $md.products p ON p.prod_id = CAST(n.ttt AS UNSIGNED)
                    WHERE n.vitael_id = " . NCD_VITAEL_TTT . " AND COALESCE(n.deleted, 0) = 0 AND p.description REGEXP " . $q(NCD_ANTI_HTN_REGEX) . "
                    GROUP BY n.client_id HAVING COUNT(DISTINCT DATE(n.date)) >= 2";
    }
    return "SELECT DISTINCT pid FROM (" . implode(" UNION ALL ", $arms) . ") cohort_u WHERE pid IS NOT NULL";
}

/**
 * Columns: pid, dt, sys, dia, glu - one row per patient-day, merged across the three
 * stores (module wins on the same day: it has time of day and is the system of record).
 * Only rows with at least one value; dates up to today.
 */
function ncd_readings_sql(): string
{
    if (!empty($GLOBALS['__ncd_rd_table'])) { return "SELECT pid, dt, sys, dia, glu FROM " . $GLOBALS['__ncd_rd_table']; }
    return ncd_readings_sql_build();
}
function ncd_readings_sql_build(): string
{
    $md = MEDISOFT_DB;
    $arms = [];
    if (ncd_host_has('ncds')) {
        $arms[] = "SELECT n.client_id AS pid, DATE(n.date) AS dt,
                          MAX(CASE WHEN n.vitael_id = " . NCD_VITAEL_SYS . " THEN n.value + 0 END) AS sys,
                          MAX(CASE WHEN n.vitael_id = " . NCD_VITAEL_DIA . " THEN n.value + 0 END) AS dia,
                          MAX(CASE WHEN n.vitael_id = " . NCD_VITAEL_GLU . " THEN n.value + 0 END) AS glu, 2 AS pri
                     FROM $md.ncds n
                    WHERE n.vitael_id IN (" . NCD_VITAEL_SYS . "," . NCD_VITAEL_DIA . "," . NCD_VITAEL_GLU . ") AND COALESCE(n.deleted, 0) = 0 AND n.date <= NOW()
                    GROUP BY 1, 2";
    }
    if (ncd_host_has('vital_sign')) {
        $arms[] = "SELECT v.patient_id, DATE(v.date),
                          MAX(CASE WHEN v.vital_id = " . NCD_VITAEL_SYS . " THEN v.value END),
                          MAX(CASE WHEN v.vital_id = " . NCD_VITAEL_DIA . " THEN v.value END),
                          MAX(CASE WHEN v.vital_id = " . NCD_VITAEL_GLU . " THEN v.value END), 1
                     FROM $md.vital_sign v
                    WHERE v.vital_id IN (" . NCD_VITAEL_SYS . "," . NCD_VITAEL_DIA . "," . NCD_VITAEL_GLU . ") AND v.date <= CURDATE()
                    GROUP BY 1, 2";
    }
    $arms[] = "SELECT np.medisoft_patient_id, DATE(x.measured_at), MAX(x.systolic_bp), MAX(x.diastolic_bp), MAX(COALESCE(x.fbs_mg_dl, x.rbs_mg_dl)), 0
                 FROM ncd_vitals x JOIN ncd_patients np ON np.id = x.patient_id
                WHERE x.voided_at IS NULL AND x.measured_at > '2000-01-01' AND x.measured_at <= NOW() AND np.medisoft_patient_id IS NOT NULL
                GROUP BY 1, 2";
    return "SELECT pid, dt,
                   NULLIF(SUBSTRING_INDEX(GROUP_CONCAT(sys ORDER BY pri SEPARATOR ','), ',', 1), '') + 0 AS sys,
                   NULLIF(SUBSTRING_INDEX(GROUP_CONCAT(dia ORDER BY pri SEPARATOR ','), ',', 1), '') + 0 AS dia,
                   NULLIF(SUBSTRING_INDEX(GROUP_CONCAT(glu ORDER BY pri SEPARATOR ','), ',', 1), '') + 0 AS glu
              FROM (" . implode(" UNION ALL ", $arms) . ") r
             WHERE pid IS NOT NULL AND dt IS NOT NULL AND (sys IS NOT NULL OR dia IS NOT NULL OR glu IS NOT NULL)
             GROUP BY pid, dt";
}

/**
 * Build a scratch table from a SELECT - on EVERY kind of MySQL server (2026-09-30).
 *
 * The fast way is CREATE TABLE ... AS SELECT. A server with GTID replication /
 * enforce_gtid_consistency = ON (common on Ubuntu field servers with binary logging)
 * refuses that statement: "1786 Statement violates GTID consistency: CREATE TABLE
 * ... SELECT". There the table is built in two GTID-safe steps instead: read the
 * column types of the SELECT (LIMIT 0, nothing is computed), CREATE TABLE with those
 * columns, then INSERT ... SELECT. Same rows, same columns, either way.
 * MEMORY is tried first (fast); InnoDB when MEMORY is refused (table full, TEXT
 * columns, GTID servers - MEMORY is not transactional).
 *
 * @param string $keys   index clause, e.g. "PRIMARY KEY (pid)" or "INDEX USING BTREE (pid, dt)" ('' = none)
 * @param bool   $temporary CREATE TEMPORARY TABLE (per-connection) instead of a regular one
 */
function ncd_create_scratch(PDO $pdo, string $table, string $keys, string $select, array $params = [], bool $temporary = false): void
{
    static $gtid = null;
    if ($gtid === null) {
        try {
            $v = strtoupper((string) $pdo->query('SELECT @@GLOBAL.enforce_gtid_consistency')->fetchColumn());
            $gtid = in_array($v, ['ON', '1', 'WARN', '2'], true);
        } catch (Throwable $e) { $gtid = false; }   // MariaDB and old servers: no such variable
    }
    $kind = $temporary ? 'TEMPORARY TABLE' : 'TABLE';
    $run = static function (string $sql) use ($pdo, $params): void {
        if ($params) { $st = $pdo->prepare($sql); $st->execute($params); } else { $pdo->exec($sql); }
    };
    $innoKeys = str_replace(' USING BTREE', '', $keys);

    /* 1. the fast path: CREATE ... AS SELECT (not on a GTID server) */
    if (!$gtid) {
        /* a TEMPORARY table keeps the server's default engine (InnoDB), as before */
        foreach (($temporary ? ['InnoDB' => $innoKeys] : ['MEMORY' => $keys, 'InnoDB' => $innoKeys]) as $engine => $k) {
            try {
                $pdo->exec("DROP " . ($temporary ? 'TEMPORARY ' : '') . "TABLE IF EXISTS $table");
                $run("CREATE $kind $table " . ($k !== '' ? "($k) " : '') . "ENGINE=$engine AS $select");
                return;
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), '1786') !== false || stripos($e->getMessage(), 'GTID') !== false) { $gtid = true; break; }
                if ($engine === 'InnoDB') { throw $e; }
                error_log('[scratch] ' . $table . ': MEMORY refused, trying InnoDB: ' . $e->getMessage());
            }
        }
    }

    /* 2. GTID-safe path: column types from a zero-row run, CREATE, then INSERT ... SELECT */
    $probe = $pdo->prepare("SELECT * FROM ($select) ncd_z LIMIT 0");
    $probe->execute($params);
    $cols = []; $hasText = false; $sel = [];
    $pkCols = [];   /* columns of a PRIMARY KEY must be NOT NULL */
    if (preg_match('/PRIMARY\s+KEY\s*\(([^)]*)\)/i', $keys, $pm)) {
        foreach (explode(',', $pm[1]) as $c) { $pkCols[strtolower(trim($c, " `"))] = true; }
    }
    for ($i = 0, $n = $probe->columnCount(); $i < $n; $i++) {
        $m = $probe->getColumnMeta($i) ?: [];
        $name = str_replace('`', '', (string) ($m['name'] ?? ('c' . $i)));
        $nt = strtoupper((string) ($m['native_type'] ?? ''));
        $len = (int) ($m['len'] ?? 0);
        switch ($nt) {
            case 'TINY': case 'SHORT': case 'INT24': case 'LONG': case 'LONGLONG': case 'YEAR': case 'BIT':
                $type = 'BIGINT'; break;
            case 'NEWDECIMAL': case 'DECIMAL':
                /* keep the expression's own scale - DECIMAL(40,10) turned an age of 43 into 43.0000000000 */
                $sc = isset($m['precision']) ? max(0, min(20, (int) $m['precision'])) : 10;
                $type = 'DECIMAL(40,' . $sc . ')'; break;
            case 'FLOAT': case 'DOUBLE':       $type = 'DOUBLE'; break;
            case 'DATE':                       $type = 'DATE'; break;
            case 'DATETIME': case 'TIMESTAMP': $type = 'DATETIME'; break;
            case 'TIME':                       $type = 'TIME'; break;
            case 'BLOB': case 'JSON': case 'GEOMETRY':
                $type = 'LONGTEXT'; $hasText = true; break;
            default:                           /* VAR_STRING, STRING, NULL, unknown */
                $type = 'VARCHAR(' . max(32, min(4096, $len > 0 ? $len : 255)) . ')';
        }
        $cols[] = "`$name` $type " . (isset($pkCols[strtolower($name)]) ? 'NOT NULL' : 'NULL');
        /* A date column can carry '' or a zero date from Medisoft (e.g. COALESCE(date, ''));
           CREATE ... SELECT used to store those as text, a typed column in strict mode
           refuses them (1292 Incorrect datetime value: ''). They mean "no date": NULL. */
        $sel[] = in_array($type, ['DATE', 'DATETIME', 'TIME'], true)
            ? "CASE WHEN CAST(ncd_z.`$name` AS CHAR) IN ('', '0000-00-00', '0000-00-00 00:00:00', '00:00:00') THEN NULL ELSE ncd_z.`$name` END"
            : "ncd_z.`$name`";
    }
    $probe->closeCursor();
    $engines = ($gtid || $hasText || $temporary) ? ['InnoDB'] : ['MEMORY', 'InnoDB'];
    $last = null;
    foreach ($engines as $engine) {
        $k = $engine === 'MEMORY' ? $keys : $innoKeys;
        try {
            $pdo->exec("DROP " . ($temporary ? 'TEMPORARY ' : '') . "TABLE IF EXISTS $table");
            $pdo->exec("CREATE $kind $table (" . implode(', ', $cols) . ($k !== '' ? ", $k" : '') . ") ENGINE=$engine DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            /* Strict mode turns every conversion WARNING inside an INSERT ... SELECT into an
               ERROR (a plain SELECT only warns): a Medisoft '' compared with a date became
               "1292 Incorrect datetime value: ''". The rows must be exactly what the SELECT
               returns, so this one statement runs with the SELECT's tolerance. */
            $mode = (string) $pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn();
            $loose = implode(',', array_filter(explode(',', $mode), static fn($m) =>
                !in_array(strtoupper(trim($m)), ['STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES', 'NO_ZERO_DATE', 'NO_ZERO_IN_DATE', 'TRADITIONAL'], true)));
            $pdo->exec('SET SESSION sql_mode = ' . $pdo->quote($loose));
            try {
                $run("INSERT INTO $table SELECT " . implode(', ', $sel) . " FROM ($select) ncd_z");
            } finally {
                $pdo->exec('SET SESSION sql_mode = ' . $pdo->quote($mode));
            }
            return;
        } catch (PDOException $e) {
            $last = $e;
            error_log('[scratch] ' . $table . ' (' . $engine . ', two-step) failed: ' . $e->getMessage());
        }
    }
    throw $last;
}

/**
 * The NCD register's members (2026-10-01): every Medisoft NCD client (view_ncd_clients)
 * PLUS every member of a disease cohort (ncd_cohort_sql). One definition for the
 * Patients register, its Excel export and the dashboard's "All patients" tab, so a
 * patient who qualifies for a cohort (e.g. HTN by diagnosis or by prescriptions) but
 * is missing from Medisoft's NCD view is counted - and listed - everywhere or nowhere.
 * Before this, the register used the view alone and the dashboard the cohorts:
 * HTN 543 on one page, 601 on the other, for the same centre.
 */
function ncd_register_pids_sql(): string
{
    $parts = ["SELECT patient_id AS pid FROM " . MEDISOFT_DB . ".view_ncd_clients"];
    foreach (array_keys(ncd_cohort_defs()) as $c) { $parts[] = "SELECT pid FROM (" . ncd_cohort_sql($c) . ") c_$c"; }
    return "SELECT DISTINCT pid FROM (" . implode(' UNION ', $parts) . ") reg WHERE pid IS NOT NULL";
}

/**
 * The readings pass scans Medisoft's EAV; contacts, enrolment and latest-reading all
 * build on it. A request that needs more than one of them materialises it ONCE into a
 * per-request MEMORY table (dropped at shutdown; a stale one is swept by the facility
 * dashboard's 10-minute sweeper since it carries the ncd_scratch_ prefix).
 */
function ncd_materialise_readings(): void
{
    if (!empty($GLOBALS['__ncd_rd_table'])) { return; }
    $pdo = db();
    $t = '`' . DB_NAME . '`.`ncd_scratch_rd_' . substr(md5(uniqid('', true)), 0, 10) . '`';
    $sql = ncd_readings_sql_raw();
    /* 2026-09-30: MEMORY first (fast); if this server refuses it - table full
       (max_heap_table_size), a TEXT column (MariaDB MEMORY has no TEXT), or no
       permission - try InnoDB; if even that fails, run without the scratch table:
       ncd_readings_sql() then inlines the readings query. Slower, never an error. */
    try {
        ncd_create_scratch($pdo, $t, 'INDEX USING BTREE (pid, dt)', $sql);
    } catch (Throwable $e) {
        error_log('[cohort rules] readings scratch table not created, reading inline: ' . $e->getMessage());
        try { $pdo->exec("DROP TABLE IF EXISTS $t"); } catch (Throwable $e2) { /* ignore */ }
        return;
    }
    $GLOBALS['__ncd_rd_table'] = $t;
    register_shutdown_function(static function () use ($t) { try { db()->exec("DROP TABLE IF EXISTS $t"); } catch (Throwable $e) { /* ignore */ } });
}
function ncd_readings_sql_raw(): string { return ncd_readings_sql_build(); }

/**
 * Columns: pid, patient_id (same), systolic_bp, diastolic_bp, blood_glucose, measured_at (DATE):
 * the latest BLOOD-PRESSURE reading per patient (a glucose-only day never hides an older BP;
 * a patient with no BP at all gets the latest glucose row). Control is a BP measure
 * everywhere (district HEARTS rule); glucose control is the Diabetes tab's own measure.
 */
function ncd_latest_reading_sql(): string
{
    return "SELECT r.pid, r.pid AS patient_id, r.sys AS systolic_bp, r.dia AS diastolic_bp, r.glu AS blood_glucose, r.dt AS measured_at
              FROM (SELECT z.*, ROW_NUMBER() OVER (PARTITION BY z.pid ORDER BY (z.sys IS NULL OR z.dia IS NULL) ASC, z.dt DESC) AS rn FROM (" . ncd_readings_sql() . ") z) r
             WHERE r.rn = 1";
}

/**
 * Columns: pid, dt - every contact date: NCD reception check-in (view_ncd_clients /
 * clientts service 10), closed module encounter, any reading. Dates up to today only
 * (Zaza has check-ins dated in the future).
 */
function ncd_contacts_sql(): string
{
    $md = MEDISOFT_DB;
    $arms = [];
    $lv = null;
    foreach (['last_ncd_visit', 'last_visit_date'] as $c) { if (ncd_host_has_col('view_ncd_clients', $c)) { $lv = $c; break; } }
    if ($lv !== null) {
        $arms[] = "SELECT v.patient_id AS pid, DATE(v.$lv) AS dt FROM $md.view_ncd_clients v WHERE v.$lv IS NOT NULL";
    }
    $arms[] = "SELECT np.medisoft_patient_id, DATE(e.encounter_date) FROM ncd_encounters e JOIN ncd_patients np ON np.id = e.patient_id
                WHERE e.voided_at IS NULL AND e.status = 'closed' AND np.medisoft_patient_id IS NOT NULL";
    $arms[] = "SELECT pid, dt FROM (" . ncd_readings_sql() . ") rd";
    return "SELECT DISTINCT pid, dt FROM (" . implode(" UNION ALL ", $arms) . ") c WHERE pid IS NOT NULL AND dt IS NOT NULL AND dt <= CURDATE()";
}

/** Columns: pid, last_contact (DATE). */
function ncd_last_contact_sql(): string
{
    return "SELECT pid, MAX(dt) AS last_contact FROM (" . ncd_contacts_sql() . ") lc GROUP BY pid";
}

/**
 * Columns: pid, enrolled_on (DATE): the earliest of Medisoft's enrolment
 * (ncds.date_erollement / first ncds record), the module enrolment, the first reading.
 */
function ncd_enrolment_sql(): string
{
    $md = MEDISOFT_DB;
    $arms = [];
    if (ncd_host_has('ncds')) {
        $e = ncd_host_has_col('ncds', 'date_erollement') ? "COALESCE(n.date_erollement, DATE(n.date))" : "DATE(n.date)";
        $arms[] = "SELECT n.client_id AS pid, MIN($e) AS e FROM $md.ncds n WHERE COALESCE(n.deleted, 0) = 0 GROUP BY 1";
    }
    $arms[] = "SELECT np.medisoft_patient_id, MIN(pe.enrollment_date) FROM ncd_program_enrollments pe JOIN ncd_patients np ON np.id = pe.patient_id
                WHERE pe.enrollment_date > '2000-01-01' AND np.medisoft_patient_id IS NOT NULL GROUP BY 1";
    $arms[] = "SELECT pid, MIN(dt) FROM (" . ncd_readings_sql() . ") r0 GROUP BY 1";
    /* 2026-10-01: and the first known contact (check-in, closed encounter). A patient who
       is under care but has no enrolment record and no reading used to have NO enrolment
       date at all: the register judged them ("no reading") while the dashboard left them
       out of its denominator - 380 vs 377 on the same day. Every patient under care now
       has an enrolment date, so both pages put them in the same place. */
    $arms[] = "SELECT pid, MIN(dt) FROM (" . ncd_contacts_sql() . ") c0 GROUP BY 1";
    return "SELECT pid, MIN(e) AS enrolled_on FROM (" . implode(" UNION ALL ", $arms) . ") en WHERE pid IS NOT NULL AND e IS NOT NULL AND e <= CURDATE() GROUP BY pid";
}

/**
 * Columns: pid, enrolled_on - the date to DISPLAY as the patient's enrolment date.
 * ncd_enrolment_sql deliberately takes the earliest clinical trace because the
 * control rules need a conservative grace-period start. Display is different: an
 * explicit program enrolment wins even when the patient had NCD contacts before it;
 * legacy Medisoft enrolment/record dates are only fallbacks, then first reading,
 * then first contact for view-only legacy patients.
 */
function ncd_enrolment_display_sql(): string
{
    $md = MEDISOFT_DB;
    $arms = [];
    $arms[] = "SELECT np.medisoft_patient_id AS pid, MIN(pe.enrollment_date) AS e, 1 AS pri
                 FROM ncd_program_enrollments pe JOIN ncd_patients np ON np.id = pe.patient_id
                WHERE pe.enrollment_date IS NOT NULL AND pe.enrollment_date > DATE('2000-01-01')
                  AND np.medisoft_patient_id IS NOT NULL
                GROUP BY np.medisoft_patient_id";
    if (ncd_host_has('ncds')) {
        if (ncd_host_has_col('ncds', 'date_erollement')) {
            $arms[] = "SELECT n.client_id AS pid, MIN(n.date_erollement) AS e, 2 AS pri
                         FROM $md.ncds n
                        WHERE COALESCE(n.deleted, 0) = 0 AND n.date_erollement IS NOT NULL AND n.date_erollement > DATE('2000-01-01')
                        GROUP BY n.client_id";
        }
        $arms[] = "SELECT n.client_id AS pid, MIN(DATE(n.date)) AS e, 3 AS pri
                     FROM $md.ncds n
                    WHERE COALESCE(n.deleted, 0) = 0
                    GROUP BY n.client_id";
    }
    $arms[] = "SELECT pid, MIN(dt) AS e, 4 AS pri FROM (" . ncd_readings_sql() . ") rdisp GROUP BY pid";
    $arms[] = "SELECT pid, MIN(dt) AS e, 5 AS pri FROM (" . ncd_contacts_sql() . ") cdisp GROUP BY pid";
    return "SELECT x.pid,
                   COALESCE(
                       MIN(CASE WHEN x.pri = 1 THEN x.e END),
                       MIN(CASE WHEN x.pri = 2 THEN x.e END),
                       MIN(CASE WHEN x.pri = 3 THEN x.e END),
                       MIN(CASE WHEN x.pri = 4 THEN x.e END),
                       MIN(CASE WHEN x.pri = 5 THEN x.e END)
                   ) AS enrolled_on
              FROM (" . implode(" UNION ALL ", $arms) . ") x
             WHERE x.pid IS NOT NULL AND x.e IS NOT NULL AND x.e <= CURDATE()
             GROUP BY x.pid";
}

/**
 * Columns: pid, patient_id (module id), missed_date - patients with a module booking in
 * the last NCD_MISSED_WINDOW_MONTHS that passed without a visit that day (no reception
 * check-in, no closed encounter, no reading), status not cancelled/rescheduled/completed,
 * AND who have not been seen since (no contact after the latest missed booking - the WHO
 * HEARTS / Simple "overdue" meaning, chosen 2026-09-30: a patient who missed a date but came
 * back later is no longer a missed appointment to chase).
 */
function ncd_missed_sql(): string
{
    return "SELECT m.pid, m.patient_id, m.missed_date
              FROM (" . ncd_missed_bookings_sql() . ") m
              LEFT JOIN (" . ncd_last_contact_sql() . ") lc0 ON lc0.pid = m.pid
             WHERE lc0.last_contact IS NULL OR lc0.last_contact < m.missed_date";
}

/** Same columns, without the "not seen since" condition: every patient whose latest booking in the window was missed. */
function ncd_missed_bookings_sql(): string
{
    $md = MEDISOFT_DB;
    $ct = '';
    if (ncd_host_has('clientts')) {
        $del = ncd_host_has_col('clientts', 'deleted') ? "AND (c.deleted IS NULL OR c.deleted = 0)" : '';
        $ct = "AND NOT EXISTS (SELECT 1 FROM $md.clientts c WHERE c.client_id = np.medisoft_patient_id AND c.service_id = 10 AND c.date = a.appointment_date $del)";
    }
    return "SELECT np.medisoft_patient_id AS pid, a.patient_id, MAX(a.appointment_date) AS missed_date
              FROM ncd_appointments a JOIN ncd_patients np ON np.id = a.patient_id
             WHERE a.status NOT IN ('cancelled', 'rescheduled', 'completed')
               AND a.appointment_date < CURDATE() AND a.appointment_date >= CURDATE() - INTERVAL " . NCD_MISSED_WINDOW_MONTHS . " MONTH
               AND np.medisoft_patient_id IS NOT NULL
               $ct
               AND NOT EXISTS (SELECT 1 FROM ncd_encounters e0 WHERE e0.patient_id = a.patient_id AND e0.voided_at IS NULL AND e0.status = 'closed' AND DATE(e0.encounter_date) = a.appointment_date)
               AND NOT EXISTS (SELECT 1 FROM ncd_vitals v0 WHERE v0.patient_id = a.patient_id AND v0.voided_at IS NULL AND DATE(v0.measured_at) = a.appointment_date)
             GROUP BY np.medisoft_patient_id, a.patient_id";
}

/**
 * Care status expression. $explicit = stored ncd_program_enrollments.care_status column
 * reference (may be NULL), $lastContact = DATE column reference.
 * Values: transferred | deceased | lost_to_follow_up | active. A stored 'dropped_out'
 * (old nightly job) reads as lost_to_follow_up.
 */
function ncd_care_status_expr(string $explicit, string $lastContact): string
{
    return "CASE
        WHEN $explicit IN ('transferred', 'deceased') THEN $explicit
        WHEN $lastContact IS NULL OR $lastContact < (CURDATE() - INTERVAL " . NCD_UNDER_CARE_MONTHS . " MONTH) THEN 'lost_to_follow_up'
        ELSE 'active' END";
}

/** Columns: pid, glu, dt - the latest glucose reading per patient (the Diabetes measure). */
function ncd_latest_glucose_sql(): string
{
    return "SELECT r.pid, r.glu, r.dt FROM (SELECT z.pid, z.glu, z.dt, ROW_NUMBER() OVER (PARTITION BY z.pid ORDER BY z.dt DESC) AS rn
                                              FROM (" . ncd_readings_sql() . ") z WHERE z.glu IS NOT NULL) r WHERE r.rn = 1";
}

/**
 * Reading status among patients under care: new | no_recent_reading | uncontrolled | controlled.
 * $mode: true / 'bp' = the HTN rule (latest BP within 3 months, < 140/90 - the district rule);
 *        'glucose' = the Diabetes rule (latest glucose within 3 months, < 126 mg/dL; $sys/$dia unused);
 *        false = legacy mixed rule (BP, or glucose >= 200).
 */
function ncd_reading_status_expr(string $enrolledOn, string $rdDate, string $sys, string $dia, string $glu, $mode = true): string
{
    $recent = "($rdDate IS NOT NULL AND $rdDate >= (CURDATE() - INTERVAL " . NCD_RECENT_MONTHS . " MONTH))";
    if ($mode === 'glucose') {
        return "CASE
        WHEN $enrolledOn IS NOT NULL AND $enrolledOn >= (CURDATE() - INTERVAL " . NCD_GRACE_MONTHS . " MONTH) THEN 'new'
        WHEN NOT $recent OR $glu IS NULL THEN 'no_recent_reading'
        WHEN $glu >= 126 THEN 'uncontrolled'
        ELSE 'controlled' END";
    }
    $bpOnly = ($mode === true || $mode === 'bp');
    $unc = "($sys >= 140 OR $dia >= 90" . ($bpOnly ? '' : " OR $glu >= 200") . ")";
    $has = $bpOnly ? "($sys IS NOT NULL AND $dia IS NOT NULL)" : "($sys IS NOT NULL OR $dia IS NOT NULL OR $glu IS NOT NULL)";
    return "CASE
        WHEN $enrolledOn IS NOT NULL AND $enrolledOn >= (CURDATE() - INTERVAL " . NCD_GRACE_MONTHS . " MONTH) THEN 'new'
        WHEN NOT $recent THEN 'no_recent_reading'
        WHEN $has AND $unc THEN 'uncontrolled'
        WHEN $has THEN 'controlled'
        ELSE 'no_recent_reading' END";
}

/** Backward-compatible control_status (controlled | uncontrolled | unknown) from a reading status expression. */
function ncd_control_status_expr(string $readingStatusExpr): string
{
    return "CASE WHEN ($readingStatusExpr) IN ('controlled', 'uncontrolled') THEN ($readingStatusExpr) ELSE 'unknown' END";
}
