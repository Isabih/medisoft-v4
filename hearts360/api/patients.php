<?php
require __DIR__ . '/../includes/bootstrap.php';

/**
 * v2-native. Response shapes preserved from v1 so the frontend/api.js are unchanged.
 * care_status now lives in program_enrollments; control_status is derived from
 * patient_conditions; national_id lives in patient_identifiers.
 */

/** Run a SELECT on a specific (transaction) PDO handle. */
function run_select_pdo(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Cache-checked column existence (lets new optional columns degrade gracefully). */
function table_has_column(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];
    $table = ncd_t($table);
    $key = $table . '.' . $column;
    if (!array_key_exists($key, $cache)) {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = :t AND column_name = :c LIMIT 1'
        );
        $stmt->execute(['t' => $table, 'c' => $column]);
        $cache[$key] = (bool) $stmt->fetchColumn();
    }
    return $cache[$key];
}

/* ---------------------------------------------------------------------------
 * 60-second response micro-cache for the register list/summary GETs.
 * The register queries join the Medisoft EAV views and cost seconds each;
 * within a minute the answer doesn't change. Search requests are never
 * cached, ?fresh=1 bypasses the cache, and any POST/PATCH through this
 * endpoint clears it. Files live in the system temp dir.
 * ------------------------------------------------------------------------- */
const H360_PATIENTS_CACHE_TTL = 60;
function patients_cache_path(string $key): string
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h360_patients_' . $key . '.json';
}
function patients_cache_get(string $key): ?array
{
    $f = patients_cache_path($key);
    if (!is_file($f)) { return null; }
    if ((time() - (int) @filemtime($f)) >= H360_PATIENTS_CACHE_TTL) { return null; }
    $raw = @file_get_contents($f);
    if ($raw === false) { return null; }
    $d = json_decode($raw, true);
    return is_array($d) ? $d : null;
}
function patients_cache_put(?string $key, array $payload): void
{
    if ($key === null) { return; }
    @file_put_contents(patients_cache_path($key), json_encode($payload), LOCK_EX);
}
function patients_cache_clear(): void
{
    foreach ((glob(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h360_patients_*.json') ?: []) as $f) {
        @unlink($f);
    }
}

/**
 * Find-or-create the admin_units hierarchy from text levels and return the id of
 * the deepest non-empty unit (village > cell > sector > district > province),
 * or null when no location was supplied.
 */
function resolve_admin_unit(PDO $pdo, array $levels): ?int
{
    $order = ['province', 'district', 'sector', 'cell', 'village'];
    $parentId = null;
    $deepest = null;
    foreach ($order as $level) {
        $name = isset($levels[$level]) ? trim((string) $levels[$level]) : '';
        if ($name === '') { continue; }
        $sel = $pdo->prepare(
            'SELECT id FROM ncd_admin_units WHERE level = :lvl AND name = :name
             AND ((parent_id IS NULL AND :pid IS NULL) OR parent_id = :pid2) LIMIT 1'
        );
        $sel->execute(['lvl' => $level, 'name' => $name, 'pid' => $parentId, 'pid2' => $parentId]);
        $id = $sel->fetchColumn();
        if (!$id) {
            $ins = $pdo->prepare(
                'INSERT INTO ncd_admin_units (parent_id, level, name, is_active, created_at, updated_at)
                 VALUES (:pid, :lvl, :name, 1, NOW(), NOW())'
            );
            $ins->execute(['pid' => $parentId, 'lvl' => $level, 'name' => $name]);
            $id = (int) $pdo->lastInsertId();
        }
        $parentId = (int) $id;
        $deepest = (int) $id;
    }
    return $deepest;
}

safe_endpoint(function (): void {
    $vncCols = run_select(
        "SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'view_ncd_clients'",
        ['db' => MEDISOFT_DB]
    );
    $vncColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vncCols)));
    $vncNameCol = isset($vncColSet['patient_name']) ? 'patient_name' : (isset($vncColSet['name']) ? 'name' : 'patient_name');
    $vncGenderCol = isset($vncColSet['gender']) ? 'gender' : (isset($vncColSet['sex']) ? 'sex' : null);
    $vncAgeCol = isset($vncColSet['age']) ? 'age' : null;
    $vncDobCol = isset($vncColSet['date_of_birth']) ? 'date_of_birth' : (isset($vncColSet['dob']) ? 'dob' : null);
    $vncPhoneCol = isset($vncColSet['telephone']) ? 'telephone' : (isset($vncColSet['phone']) ? 'phone' : 'telephone');
    $vncLastVisitCol = isset($vncColSet['last_ncd_visit']) ? 'last_ncd_visit' : (isset($vncColSet['last_visit_date']) ? 'last_visit_date' : null);
        $vncAgeExprView = $vncAgeCol
                ? ("CASE
                            WHEN v." . $vncAgeCol . " REGEXP '^[0-9]{4}-[0-9]{1,2}-[0-9]{1,2}$'
                                THEN TIMESTAMPDIFF(YEAR, STR_TO_DATE(v." . $vncAgeCol . ", '%Y-%m-%d'), CURDATE())
                            ELSE v." . $vncAgeCol . "
                     END")
                : ($vncDobCol ? ('TIMESTAMPDIFF(YEAR, v.' . $vncDobCol . ', CURDATE())') : 'NULL');
    $vncDobExpr = $vncDobCol ? ('v.' . $vncDobCol) : 'NULL';
    /* 2026-10-01: register members that are not in Medisoft's NCD view (they qualify
       by a cohort only) have no view row - sex and age then come from Medisoft's own
       patients record (sex 1 = M, 2 = F; age holds an age or a date of birth). */
    $vncAgeExpr = "COALESCE(" . $vncAgeExprView . ", CASE
            WHEN mp.age REGEXP '^[0-9]{4}-[0-9]{1,2}-[0-9]{1,2}' THEN TIMESTAMPDIFF(YEAR, STR_TO_DATE(LEFT(mp.age, 10), '%Y-%m-%d'), CURDATE())
            WHEN mp.age REGEXP '^[0-9]{1,3}$' THEN CAST(mp.age AS UNSIGNED) END)";
    $vncViewSexExpr = $vncGenderCol
        ? ("CASE LOWER(TRIM(v." . $vncGenderCol . "))
             WHEN '1' THEN 'Male' WHEN 'm' THEN 'Male' WHEN 'male' THEN 'Male'
             WHEN '2' THEN 'Female' WHEN 'f' THEN 'Female' WHEN 'female' THEN 'Female'
           END")
        : 'NULL';
    $vncSexExpr = "COALESCE(CASE mp.sex WHEN 1 THEN 'Male' WHEN 2 THEN 'Female' END, " . $vncViewSexExpr . ", NULLIF(TRIM(p.sex), ''))";
    /* Last visit = the later of Medisoft's reception check-in (view_ncd_clients) and the
       module's own record (closed encounter / vitals / attended appointment) - see
       ncd_module_last_visit_sql() in includes/ms_vitals.php. Host-only made 82 Zaza patients
       "lost to follow-up" who had been consulted in the module within 90 days. */
    $vncLastVisitExpr = ncd_last_visit_expr($vncLastVisitCol ? ('v.' . $vncLastVisitCol) : 'NULL');
    $mlvJoin = " LEFT JOIN (" . ncd_module_last_visit_sql() . ") mlv ON mlv.medisoft_patient_id = v.patient_id ";
    $vncNameExpr = "COALESCE(NULLIF(TRIM(v." . $vncNameCol . "), ''), NULLIF(TRIM(mp.beneficiary), ''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), ''))";
    $vncPhoneExpr = "COALESCE(NULLIF(TRIM(v." . $vncPhoneCol . "), ''), NULLIF(TRIM(mp.tel), ''))";
    /* Register members = Medisoft NCD view + every disease cohort (ncd_register_pids_sql, 2026-10-01). */
    $vncView = "(SELECT r.pid AS patient_id, MAX(x." . $vncNameCol . ") AS " . $vncNameCol
        . ($vncGenderCol ? (", MAX(x." . $vncGenderCol . ") AS " . $vncGenderCol) : '')
        . ($vncAgeCol ? (", MAX(x." . $vncAgeCol . ") AS " . $vncAgeCol) : '')
        . ($vncDobCol ? (", MAX(x." . $vncDobCol . ") AS " . $vncDobCol) : '')
        . ", MAX(x." . $vncPhoneCol . ") AS " . $vncPhoneCol
        . ($vncLastVisitCol ? (", MAX(x." . $vncLastVisitCol . ") AS " . $vncLastVisitCol) : '')
        . " FROM (" . ncd_register_pids_sql() . ") r LEFT JOIN " . MEDISOFT_DB . ".view_ncd_clients x ON x.patient_id = r.pid GROUP BY r.pid)";

    $vvsCols = ms_vitals_cols_rows() /* snapshot-aware, see includes/ms_vitals.php */;
    $vvsColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vvsCols)));
    $vvsDateCol = isset($vvsColSet['visit_date']) ? 'visit_date' : (isset($vvsColSet['date']) ? 'date' : (isset($vvsColSet['measured_date']) ? 'measured_date' : 'visit_date'));
    $vvsSysCol = isset($vvsColSet['systolic_bp']) ? 'systolic_bp' : (isset($vvsColSet['systolic']) ? 'systolic' : 'systolic_bp');
    $vvsDiaCol = isset($vvsColSet['diastolic_bp']) ? 'diastolic_bp' : (isset($vvsColSet['diastolic']) ? 'diastolic' : 'diastolic_bp');
    $vvsGluCol = isset($vvsColSet['blood_glucose']) ? 'blood_glucose' : (isset($vvsColSet['blood_sugar']) ? 'blood_sugar' : 'blood_glucose');
        $hasMedisoftDx = (bool) (run_select(
                "SELECT 1
                     FROM information_schema.columns
                    WHERE table_schema = :db
                        AND table_name = 'ncd_diagnoses'
                        AND column_name = 'ncd_diagnoses'
                    LIMIT 1",
                ['db' => MEDISOFT_DB]
        )[0]['1'] ?? false);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $id = query_param('id');
        $patientCode = query_param('patient_code');
        if ($id && preg_match('/^MS-\d+$/i', $id)) { $patientCode = $id; $id = null; }

        // Single patient + problem list (+ flattened care/control for compatibility)
        if ($id || $patientCode) {
            $where = $id ? '(p.id = :id OR v.patient_id = :id2)' : '(p.patient_code = :patient_code OR CONCAT(\'MS-\', v.patient_id) = :patient_code2)';
            $params = $id ? ['id' => $id, 'id2' => $id] : ['patient_code' => $patientCode, 'patient_code2' => $patientCode];
            // Include death-detail columns when migration 0039 has been applied,
            // plus the recorder's name, so the profile can show them read-only.
            $deathSel = '';
            foreach (['date_of_death', 'death_cause', 'death_report_source', 'exited_at', 'exit_reason'] as $c) {
                if (table_has_column(db(), 'program_enrollments', $c)) { $deathSel .= ", e.$c"; }
            }
            $recorderSel = table_has_column(db(), 'program_enrollments', 'death_recorded_by')
                ? ", (SELECT u.fullname FROM users u WHERE u.id = e.death_recorded_by) AS death_recorded_by_name"
                : '';
            $rows = run_select(
                "SELECT COALESCE(p.id, v.patient_id) AS id, COALESCE(p.patient_code, CONCAT('MS-', v.patient_id)) AS patient_code, 
                    " . $vncNameExpr . " AS full_name, " . $vncSexExpr . " AS sex, " . $vncAgeExpr . " AS age, " . $vncDobExpr . " AS date_of_birth, " . $vncPhoneExpr . " AS phone,
                    COALESCE(e.care_status, 'active') AS care_status, " . $vncLastVisitExpr . " AS last_visit_at,
                        e.facility_id $deathSel $recorderSel,
                        (SELECT id_value FROM ncd_patient_identifiers pi WHERE pi.patient_id = p.id AND pi.id_type='national_id' LIMIT 1) AS national_id,
                        v.patient_id AS medisoft_patient_id
                 FROM " . $vncView . " v
                 LEFT JOIN (
                     SELECT medisoft_patient_id, MIN(id) AS id FROM ncd_patients WHERE medisoft_patient_id IS NOT NULL GROUP BY medisoft_patient_id
                 ) p_map ON p_map.medisoft_patient_id = v.patient_id
                 LEFT JOIN ncd_patients p ON p.id = p_map.id
                 LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = v.patient_id
                 LEFT JOIN ncd_program_enrollments e ON e.patient_id = p.id AND e.program='ncd'
                 $mlvJoin
                 WHERE $where LIMIT 1", $params);
            if (!$rows) { json_response(['ok' => true, 'data' => null]); }
            
            $localConditions = run_select(
                "SELECT cc.name AS display_name
                   FROM ncd_patient_conditions pc
                   JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
                  WHERE pc.patient_id = :pid AND pc.status = 'active'
                  ORDER BY cc.name",
                ['pid' => (int) ($rows[0]['id'] ?? 0)]
            );
            $conditions = [];
            if (!empty($localConditions)) {
                foreach ($localConditions as $dx) {
                    if (!empty($dx['display_name'])) {
                        $conditions[] = ['display_name' => $dx['display_name']];
                    }
                }
            } else {
                $medisoftPid = (int) $rows[0]['medisoft_patient_id'];
                if ($hasMedisoftDx && $medisoftPid > 0) {
                    $conditionsRaw = run_select(
                        "SELECT ncd_diagnoses FROM " . MEDISOFT_DB . ".ncd_diagnoses WHERE patient_id = :pid",
                        ['pid' => $medisoftPid]
                    );
                    if ($conditionsRaw && !empty($conditionsRaw[0]['ncd_diagnoses'])) {
                        $dxList = array_map('trim', explode(',', $conditionsRaw[0]['ncd_diagnoses']));
                        foreach ($dxList as $dx) {
                            if ($dx !== '') { $conditions[] = ['display_name' => $dx]; }
                        }
                    }
                }
            }
            json_response(['ok' => true, 'data' => ['patient' => $rows[0], 'conditions' => $conditions]]);
        }

        $dx = query_param('dx', 'all');

        // ---- Cache check (list + summary only; searches are always live) ----
        $cacheKey = query_param('q') ? null
            : md5('patients|' . $dx . '|' . (query_param('summary') === '1' ? 'summary' : 'list'));
        if ($cacheKey !== null && query_param('fresh') !== '1') {
            $cached = patients_cache_get($cacheKey);
            if ($cached !== null) {
                header('X-H360-Cache: hit');
                json_response($cached);
            }
        }

        /* Pin the Medisoft side's collation: nd.ncd_diagnoses is utf8mb4_bin while
           the local catalog text is utf8mb4_unicode_ci, and COALESCE across the two
           then LIKE :dx raised "illegal mix of collations" - safe_endpoint degraded
           every server-side ?dx= list and ?summary=1&dx= to the empty placeholder,
           which the diagnosis tabs papered over with a client-side fallback. */
        $medisoftDxExpr = $hasMedisoftDx ? "NULLIF(TRIM(CONVERT(nd.ncd_diagnoses USING utf8mb4) COLLATE utf8mb4_unicode_ci), '')" : "NULL";
        $conditionExpr = ncd_condition_display_expr('cond.condition_text', $medisoftDxExpr);
        $dxWhere = '';
        $dxParams = [];
        if ($dx && $dx !== 'all' && isset(ncd_cohort_defs()[$dx])) {
            /* Cohort membership = the shared rule (includes/cohort_rules.php): Medisoft ncds
               diagnosis, module problem list, Medisoft diagnosis text, and for HTN the district's
               "anti-hypertensives on >= 2 dates" rule - identical to the facility dashboard. */
            $dxWhere = " AND v.patient_id IN (SELECT pid FROM (" . ncd_cohort_sql($dx) . ") coh) ";
        }

        /* ONE RULE SET (2026-09-30, includes/cohort_rules.php). Readings, contacts,
           enrolment, missed bookings and the status expressions are the same SQL the
           facility dashboard, the export, the follow-up queue and the nightly job use,
           so this page's cards equal the dashboard's for the same cohort. The readings
           pass is materialised once per request (MEMORY table) because contacts,
           enrolment and latest-reading all derive from it. */
        ncd_materialise_readings();
        $effStatusExpr = ncd_care_status_expr('e.care_status', 'lc.last_contact');
        /* The Diabetes tab is assessed on glucose (latest glucose within 3 months, < 126), every
           other view on BP - the same two measures the dashboard's HTN and Diabetes tabs use. */
        $readingExpr = ($dx === 'dm')
            ? ncd_reading_status_expr('enr2.enrolled_on', 'gl.dt', 'lv.systolic_bp', 'lv.diastolic_bp', 'gl.glu', 'glucose')
            : ncd_reading_status_expr('enr2.enrolled_on', 'lv.measured_at', 'lv.systolic_bp', 'lv.diastolic_bp', 'lv.blood_glucose', true);
        $ctrlExpr = ncd_control_status_expr($readingExpr);
        $recentlyEnrolledExpr = "(($readingExpr) = 'new')";
        $missedApptExpr = "(lam.pid IS NOT NULL)";
        $highRiskExpr = "(($effStatusExpr) = 'active' AND (
                ($readingExpr) = 'uncontrolled'
                OR (LENGTH(" . $conditionExpr . ") - LENGTH(REPLACE(" . $conditionExpr . ", ',', '')) + 1) >= 2
            ))";
        $lastContactExpr = 'lc.last_contact';
        $enrJoin = true;

        $baseJoins = "
             FROM " . $vncView . " v
             LEFT JOIN (
                 SELECT medisoft_patient_id, MIN(id) AS id FROM ncd_patients WHERE medisoft_patient_id IS NOT NULL GROUP BY medisoft_patient_id
             ) p_map ON p_map.medisoft_patient_id = v.patient_id
             LEFT JOIN ncd_patients p ON p.id = p_map.id
             LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = v.patient_id
             LEFT JOIN ncd_program_enrollments e ON e.patient_id=p.id AND e.program='ncd'
             LEFT JOIN (
                 SELECT pc.patient_id, GROUP_CONCAT(DISTINCT cc.name ORDER BY cc.name SEPARATOR ', ') AS condition_text
                 FROM ncd_patient_conditions pc
                 JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
                 WHERE pc.status = 'active'
                 GROUP BY pc.patient_id
             ) cond ON cond.patient_id = p.id
             LEFT JOIN (" . ncd_last_contact_sql() . ") lc ON lc.pid = v.patient_id
             LEFT JOIN (" . ncd_latest_reading_sql() . ") lv ON lv.pid = v.patient_id
             LEFT JOIN (" . ncd_latest_glucose_sql() . ") gl ON gl.pid = v.patient_id
             LEFT JOIN (" . ncd_enrolment_sql() . ") enr2 ON enr2.pid = v.patient_id
             LEFT JOIN (" . ncd_enrolment_display_sql() . ") enrdisp ON enrdisp.pid = v.patient_id
             LEFT JOIN (" . ncd_missed_sql() . ") lam ON lam.pid = v.patient_id
               " . ($hasMedisoftDx ? ("LEFT JOIN " . MEDISOFT_DB . ".ncd_diagnoses nd ON nd.patient_id = v.patient_id") : "") . "
               " . ncd_condition_display_joins('p.id', 'v.patient_id') . "
        ";

        /* Registered per cohort, for the disease tabs of BOTH the register and the dashboard
           (2026-09-30): the same COUNT each ?dx= view reports as `total`, so a tab badge can
           never disagree with the cards under it. The register's badges used to be a client-side
           word match on the diagnosis text ("hypertens…"), which missed the cohort members that
           qualify by prescription or by a Medisoft diagnosis code alone (380 vs 384 at Zaza). */
        $cohortCounts = ['all' => (int) (run_select("SELECT COUNT(*) AS n FROM " . $vncView . " v")[0]['n'] ?? 0)];
        foreach (array_keys(ncd_cohort_defs()) as $code) {
            $cohortCounts[$code] = (int) (run_select(
                "SELECT COUNT(*) AS n FROM " . $vncView . " v WHERE v.patient_id IN (SELECT pid FROM (" . ncd_cohort_sql($code) . ") coh)"
            )[0]['n'] ?? 0);
        }

        if (query_param('summary') === '1') {
            $rows = run_select(
                "SELECT
                    SUM(($effStatusExpr)='active') AS active,
                    0 AS inactive,
                    SUM(($effStatusExpr)='lost_to_follow_up') AS lost,
                    SUM(($effStatusExpr)='transferred') AS transferred,
                    SUM(($effStatusExpr)='deceased') AS deceased,
                    SUM(($effStatusExpr)='active' AND ($readingExpr) = 'controlled') AS controlled,
                    SUM(($effStatusExpr)='active' AND ($readingExpr) = 'uncontrolled') AS uncontrolled,
                    SUM(($effStatusExpr)='active' AND ($readingExpr) = 'no_recent_reading') AS no_recent_reading,
                    SUM(($effStatusExpr)='active' AND ($readingExpr) = 'new') AS recently_enrolled,
                    SUM(($effStatusExpr)='active' AND ($readingExpr) IN ('no_recent_reading','new')) AS under_confirmation,
                    SUM(($effStatusExpr)='active' AND $missedApptExpr) AS missed_appt,
                    SUM(($effStatusExpr)='active' AND lc.last_contact < (CURDATE() - INTERVAL " . NCD_STALE_MONTHS . " MONTH)) AS not_seen_6m,
                    SUM($highRiskExpr) AS high_risk,
                    COUNT(*) AS total
                 $baseJoins
                 WHERE 1=1 $dxWhere", $dxParams);
            $s = $rows[0] ?? [];
            foreach ($s as $k => $v) { $s[$k] = (int) $v; }
            $payload = ['ok' => true, 'data' => $s, 'cohort_counts' => $cohortCounts];
            patients_cache_put($cacheKey, $payload);
            json_response($payload);
        }

        $q = query_param('q');
        if ($q !== null && $q !== '') {
            $dxWhere .= " AND (" . $vncNameExpr . " LIKE :q1 OR " . $vncPhoneExpr . " LIKE :q2 OR p.patient_code LIKE :q3) ";
            $dxParams['q1'] = '%' . $q . '%';
            $dxParams['q2'] = '%' . $q . '%';
            $dxParams['q3'] = '%' . $q . '%';
        }

        /* ONE PASS FOR LIST + STATS (2026-09-05, performance plan step 1).
           The register page used to make two sequential requests - this list,
           then ?summary=1 - and each one materialised the Medisoft vitals view
           three times (~5 s each, cold). The summary is nothing but the same
           joined rows aggregated, so the rows are built ONCE into a session
           temporary table and both the page of rows and the stat-card counts
           are read from it. The aggregate expressions below are the summary
           branch's expressions restated over the row columns they produce:
           care_status = $effStatusExpr, control_status = $ctrlExpr,
           has_missed = $missedApptExpr, registered_on = enrdisp.enrolled_on,
           conditions_text = $conditionExpr. The ?summary=1 branch above is
           untouched for any other caller, and its output must stay identical
           to `stats` here - verified at deployment. Stats are only attached
           when there is no search term: the summary never took one. */
        $pdo = db();
        $tmp = 'h360_register_' . substr(md5(uniqid('', true)), 0, 8);
        $pdo->exec("DROP TEMPORARY TABLE IF EXISTS `$tmp`");
        /* GTID-safe (2026-09-30): ncd_create_scratch() instead of CREATE ... AS SELECT. */
        $regSelect = (
            "SELECT COALESCE(p.id, v.patient_id) AS id, COALESCE(p.patient_code, CONCAT('MS-', v.patient_id)) AS patient_code,
                          " . $vncNameExpr . " AS full_name, " . $vncSexExpr . " AS gender, " . $vncAgeExpr . " AS age, " . $vncDobExpr . " AS date_of_birth, " . $vncPhoneExpr . " AS phone,
                          ($effStatusExpr) AS care_status, $lastContactExpr AS last_visit_at, ($ctrlExpr) AS control_status, ($readingExpr) AS reading_status,
                    (SELECT f.name FROM ncd_facilities f WHERE f.id = e.facility_id) AS facility_name,
                          " . $conditionExpr . " AS conditions_text,
                    v.patient_id AS medisoft_patient_id,
                    CASE WHEN $missedApptExpr THEN 1 ELSE 0 END AS has_missed,
                    enrdisp.enrolled_on AS registered_on,
                    lv.systolic_bp, lv.diastolic_bp, lv.blood_glucose, lv.measured_at AS reading_at,
                    v." . $vncNameCol . " AS _sort_name
             $baseJoins
                      WHERE 1=1 $dxWhere"
        );
        ncd_create_scratch($pdo, "`$tmp`", '', $regSelect, $dxParams, true);
        try {
            $rows = $pdo->query(
                "SELECT id, patient_code, full_name, gender, age, date_of_birth, phone, care_status, last_visit_at,
                        control_status, reading_status, facility_name, conditions_text, medisoft_patient_id, has_missed, registered_on,
                        systolic_bp, diastolic_bp, blood_glucose, reading_at
                   FROM `$tmp` ORDER BY _sort_name LIMIT 1000"
            )->fetchAll(PDO::FETCH_ASSOC);
            $payload = ['ok' => true, 'data' => $rows, 'cohort_counts' => $cohortCounts];
            if ($q === null || $q === '') {
                $s = $pdo->query(
                    "SELECT
                        SUM(care_status='active') AS active,
                        0 AS inactive,
                        SUM(care_status='lost_to_follow_up') AS lost,
                        SUM(care_status='transferred') AS transferred,
                        SUM(care_status='deceased') AS deceased,
                        SUM(care_status='active' AND reading_status='controlled') AS controlled,
                        SUM(care_status='active' AND reading_status='uncontrolled') AS uncontrolled,
                        SUM(care_status='active' AND reading_status='no_recent_reading') AS no_recent_reading,
                        SUM(care_status='active' AND reading_status='new') AS recently_enrolled,
                        SUM(care_status='active' AND reading_status IN ('no_recent_reading','new')) AS under_confirmation,
                        SUM(care_status='active' AND has_missed = 1) AS missed_appt,
                        SUM(care_status='active' AND last_visit_at < (CURDATE() - INTERVAL " . NCD_STALE_MONTHS . " MONTH)) AS not_seen_6m,
                        SUM(care_status='active' AND (reading_status='uncontrolled'
                            OR (LENGTH(conditions_text) - LENGTH(REPLACE(conditions_text, ',', '')) + 1) >= 2)) AS high_risk,
                        COUNT(*) AS total
                     FROM `$tmp`"
                )->fetch(PDO::FETCH_ASSOC) ?: [];
                foreach ($s as $k => $v) { $s[$k] = (int) $v; }
                $payload['stats'] = $s;
            }
        } finally {
            $pdo->exec("DROP TEMPORARY TABLE IF EXISTS `$tmp`");
        }
        patients_cache_put($cacheKey, $payload);
        json_response($payload);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = request_json();

        // ---- Validation (required fields, enums, dates, numeric ranges) ----
        require_payload_fields($body, ['full_name']);
        validate_enum($body, 'sex', ['Female', 'Male', 'Other', 'Unknown']);
        validate_enum($body, 'care_status', ['active', 'lost_to_follow_up', 'transferred', 'dropped_out', 'deceased']);
        validate_date($body, 'date_of_birth');
        validate_date($body, 'enrollment_date');
        validate_date($body, 'next_appointment_date');

        // ---- Duplicate identifier guards (clear 409 instead of raw SQL error) ----
        if (!empty($body['patient_code'])) {
            $dupe = run_select('SELECT id FROM ncd_patients WHERE patient_code = :c LIMIT 1', ['c' => $body['patient_code']]);
            if ($dupe) { json_error('Patient code already exists', 409, ['field' => 'patient_code']); }
        }
        if (!empty($body['national_id'])) {
            $dupe = run_select('SELECT id FROM ncd_patient_identifiers WHERE id_type = "national_id" AND id_value = :v LIMIT 1', ['v' => $body['national_id']]);
            if ($dupe) { json_error('National ID already registered', 409, ['field' => 'national_id']); }
        }

        $id = with_transaction(function (PDO $pdo) use ($body) {
            // -- Geography: find-or-create province>district>sector>cell>village --
            $adminUnitId = resolve_admin_unit($pdo, [
                'province' => $body['province'] ?? null,
                'district' => $body['district'] ?? null,
                'sector'   => $body['sector'] ?? null,
                'cell'     => $body['cell'] ?? null,
                'village'  => $body['village'] ?? null,
            ]);
            $addressLine = trim(implode(', ', array_filter([
                $body['village'] ?? null, $body['cell'] ?? null,
                $body['sector'] ?? null, $body['district'] ?? null,
            ]))) ?: null;

            // -- Patient demographics (emergency-contact cols added only if present) --
            $cols = ['patient_code', 'full_name', 'sex', 'date_of_birth', 'phone', 'admin_unit_id', 'address_line'];
            $vals = [':code', ':name', ':sex', ':dob', ':phone', ':admin', ':addr'];
            $args = [
                'code'  => $body['patient_code'] ?? ('MS-' . random_int(100000, 999999)),
                'name'  => $body['full_name'],
                'sex'   => $body['sex'] ?? 'Unknown',
                'dob'   => $body['date_of_birth'] ?? null,
                'phone' => $body['phone'] ?? null,
                'admin' => $adminUnitId,
                'addr'  => $addressLine,
            ];
            $ecMap = [
                'emergency_contact_name'     => 'emergency_contact_name',
                'emergency_contact_phone'    => 'emergency_contact_phone',
                'emergency_contact_relation' => 'emergency_contact_relation',
            ];
            foreach ($ecMap as $in => $col) {
                if (!empty($body[$in]) && table_has_column($pdo, 'patients', $col)) {
                    $cols[] = $col; $vals[] = ':' . $col; $args[$col] = $body[$in];
                }
            }
            $cols = array_merge($cols, ['is_active', 'created_at', 'updated_at']);
            $vals = array_merge($vals, ['1', 'NOW()', 'NOW()']);
            $pdo->prepare('INSERT INTO ncd_patients (' . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ')')
                ->execute($args);
            $pid = (int) $pdo->lastInsertId();

            // -- Program enrollment (facility, registration date, care status) --
            $fac = $body['facility_id'] ?? current_facility_id() ?? ($pdo->query('SELECT MIN(id) FROM ncd_facilities')->fetchColumn() ?: null);
            if ($fac) {
                $pdo->prepare('INSERT INTO ncd_program_enrollments (patient_id,facility_id,program,enrollment_date,care_status,is_active,created_at,updated_at)
                    VALUES (:p,:f,"ncd",:dt,:st,1,NOW(),NOW())')
                    ->execute([
                        'p'  => $pid, 'f' => $fac,
                        'dt' => $body['enrollment_date'] ?? date('Y-m-d'),
                        'st' => $body['care_status'] ?? 'active',
                    ]);
            }

            // -- National ID / UPI identifier --
            if (!empty($body['national_id'])) {
                $pdo->prepare('INSERT IGNORE INTO ncd_patient_identifiers (patient_id,id_type,id_value,is_primary,created_at) VALUES (:p,"national_id",:v,1,NOW())')
                    ->execute(['p' => $pid, 'v' => $body['national_id']]);
            }

            // -- Problem list: link one or more diagnoses (by catalog code) --
            $dxCodes = [];
            if (!empty($body['conditions']) && is_array($body['conditions'])) {
                $dxCodes = $body['conditions'];
            } elseif (!empty($body['primary_diagnosis'])) {
                $dxCodes = [$body['primary_diagnosis']];
            }
            $dxCodes = array_values(array_unique(array_filter(array_map('strval', $dxCodes))));
            if ($dxCodes) {
                $dxDate = $body['enrollment_date'] ?? date('Y-m-d');
                $find = $pdo->prepare('SELECT id FROM ncd_condition_catalog WHERE code = :c LIMIT 1');
                $link = $pdo->prepare('INSERT IGNORE INTO ncd_patient_conditions (patient_id,condition_id,diagnosis_date,status,control_status,created_at,updated_at)
                    VALUES (:p,:c,:dt,"active","unknown",NOW(),NOW())');
                foreach ($dxCodes as $code) {
                    $find->execute(['c' => $code]);
                    $cid = $find->fetchColumn();
                    if ($cid) { $link->execute(['p' => $pid, 'c' => (int) $cid, 'dt' => $dxDate]); }
                }
            }

            // -- Next appointment (follow-up booking) --
            if (!empty($body['next_appointment_date'])) {
                $pdo->prepare('INSERT INTO ncd_appointments (patient_id,facility_id,appointment_date,visit_type,reason,status,reminder_status,created_at,updated_at)
                    VALUES (:p,:f,:dt,"ncd_followup","Initial NCD follow-up","booked","pending",NOW(),NOW())')
                    ->execute(['p' => $pid, 'f' => $fac ?: null, 'dt' => $body['next_appointment_date']]);
            }

            return $pid;
        });
        audit('create_patient', 'patient', $id, $id);
        patients_cache_clear();
        json_response(['ok' => true, 'id' => $id], 201);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
        $body = request_json();
        validate_enum($body, 'sex', ['Female', 'Male', 'Other', 'Unknown']);
        validate_enum($body, 'care_status', ['active', 'dropped_out', 'lost_to_follow_up', 'transferred', 'deceased']);
        validate_date($body, 'date_of_death');

        // Target by numeric id or by MS- patient_code (the patient profile modal
        // only carries the code, not the internal id). Resolve code → id here.
        $pid = null;
        if (!empty($body['id'])) {
            $pid = (int) $body['id'];
        } elseif (!empty($body['patient_code'])) {
            $pid = (int) (run_select('SELECT id FROM ncd_patients WHERE patient_code = :c LIMIT 1', ['c' => $body['patient_code']])[0]['id'] ?? 0);
        }
        if (!$pid) { json_error('Patient not found (id or patient_code required)', 404, ['field' => 'id']); }

        $fields = []; $params = ['id' => $pid];
        foreach (['full_name', 'sex', 'date_of_birth', 'phone', 'address_line'] as $f) {
            if (array_key_exists($f, $body)) { $fields[] = "$f = :$f"; $params[$f] = $body[$f]; }
        }
        // Pregnancy / contraception (migration 0045) — guarded so PATCH still works pre-migration.
        if (array_key_exists('pregnancy_status', $body) && table_has_column(db(), 'patients', 'pregnancy_status')) {
            validate_enum($body, 'pregnancy_status', ['unknown', 'not_pregnant', 'pregnant']);
            $fields[] = 'pregnancy_status = :pregnancy_status';
            $params['pregnancy_status'] = $body['pregnancy_status'];
        }
        if (array_key_exists('on_contraception', $body) && table_has_column(db(), 'patients', 'on_contraception')) {
            $fields[] = 'on_contraception = :on_contraception';
            $params['on_contraception'] = !empty($body['on_contraception']) ? 1 : 0;
        }
        if (array_key_exists('smoking_status', $body) && table_has_column(db(), 'patients', 'smoking_status')) {
            validate_enum($body, 'smoking_status', ['unknown', 'non_smoker', 'smoker']);
            $fields[] = 'smoking_status = :smoking_status';
            $params['smoking_status'] = $body['smoking_status'];
        }
        if ($fields) {
            $stmt = db()->prepare('UPDATE ncd_patients SET ' . implode(', ', $fields) . ', updated_at=NOW() WHERE id=:id');
            $stmt->execute($params);
        }

        if (!empty($body['care_status'])) {
            $status = $body['care_status'];
            $pdo = db();

            // Base care_status update on the NCD enrollment.
            $sets = ['care_status = :c', 'updated_at = NOW()'];
            $eParams = ['c' => $status, 'id' => $pid];

            if ($status === 'deceased') {
                // Death is a lifecycle exit: stamp exited_at/exit_reason (baseline
                // columns) plus the detail columns from migration 0039 when present.
                $dod = !empty($body['date_of_death']) ? $body['date_of_death'] : date('Y-m-d');
                if (table_has_column($pdo, 'program_enrollments', 'exited_at')) {
                    $sets[] = 'exited_at = :exited'; $eParams['exited'] = $dod . ' 00:00:00';
                }
                if (table_has_column($pdo, 'program_enrollments', 'exit_reason')) {
                    $sets[] = 'exit_reason = :ereason'; $eParams['ereason'] = 'Deceased';
                }
                if (table_has_column($pdo, 'program_enrollments', 'date_of_death')) {
                    $sets[] = 'date_of_death = :dod'; $eParams['dod'] = $dod;
                }
                if (table_has_column($pdo, 'program_enrollments', 'death_cause')) {
                    $sets[] = 'death_cause = :cause'; $eParams['cause'] = $body['death_cause'] ?? null;
                }
                if (table_has_column($pdo, 'program_enrollments', 'death_report_source')) {
                    $sets[] = 'death_report_source = :src'; $eParams['src'] = $body['death_report_source'] ?? null;
                }
                if (table_has_column($pdo, 'program_enrollments', 'death_recorded_by')) {
                    $sets[] = 'death_recorded_by = :recby'; $eParams['recby'] = current_user_id();
                }
            } else {
                // Reverting away from deceased (correction): clear the death detail.
                foreach (['exited_at', 'exit_reason', 'date_of_death', 'death_cause', 'death_report_source', 'death_recorded_by'] as $col) {
                    if (table_has_column($pdo, 'program_enrollments', $col)) { $sets[] = "$col = NULL"; }
                }
            }

            $pdo->prepare('UPDATE ncd_program_enrollments SET ' . implode(', ', $sets) . ' WHERE patient_id = :id AND program = "ncd"')
                ->execute($eParams);

            // A deceased patient has no future visits: cancel any pending bookings
            // dated today or later so they drop off the worklist and follow-up sweeps.
            if ($status === 'deceased') {
                $pdo->prepare("UPDATE ncd_appointments SET status='cancelled', updated_at=NOW()
                               WHERE patient_id = :id AND status IN ('booked','rescheduled')
                                 AND appointment_date >= CURDATE()")
                    ->execute(['id' => $pid]);
            }
        }

        audit('update_patient', 'patient', $pid, $pid,
            !empty($body['care_status']) ? ['care_status' => $body['care_status']] : []);
        patients_cache_clear();
        json_response(['ok' => true, 'id' => $pid]);
    }

    require_method(['GET', 'POST', 'PATCH']);
}, 'patients');
