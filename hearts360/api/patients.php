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
    $vncGenderCol = isset($vncColSet['gender']) ? 'gender' : (isset($vncColSet['sex']) ? 'sex' : 'gender');
    $vncAgeCol = isset($vncColSet['age']) ? 'age' : null;
    $vncDobCol = isset($vncColSet['date_of_birth']) ? 'date_of_birth' : (isset($vncColSet['dob']) ? 'dob' : null);
    $vncPhoneCol = isset($vncColSet['telephone']) ? 'telephone' : (isset($vncColSet['phone']) ? 'phone' : 'telephone');
    $vncLastVisitCol = isset($vncColSet['last_ncd_visit']) ? 'last_ncd_visit' : (isset($vncColSet['last_visit_date']) ? 'last_visit_date' : null);
        $vncAgeExpr = $vncAgeCol
                ? ("CASE
                            WHEN v." . $vncAgeCol . " REGEXP '^[0-9]{4}-[0-9]{1,2}-[0-9]{1,2}$'
                                THEN TIMESTAMPDIFF(YEAR, STR_TO_DATE(v." . $vncAgeCol . ", '%Y-%m-%d'), CURDATE())
                            ELSE v." . $vncAgeCol . "
                     END")
                : ($vncDobCol ? ('TIMESTAMPDIFF(YEAR, v.' . $vncDobCol . ', CURDATE())') : 'NULL');
    $vncDobExpr = $vncDobCol ? ('v.' . $vncDobCol) : 'NULL';
    $vncLastVisitExpr = $vncLastVisitCol ? ('v.' . $vncLastVisitCol) : 'NULL';
    $vncNameExpr = "COALESCE(NULLIF(TRIM(v." . $vncNameCol . "), ''), NULLIF(TRIM(mp.beneficiary), ''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), ''))";
    $vncPhoneExpr = "COALESCE(NULLIF(TRIM(v." . $vncPhoneCol . "), ''), NULLIF(TRIM(mp.tel), ''))";
    $vncView = "(SELECT patient_id, MAX(" . $vncNameCol . ") AS " . $vncNameCol . ", MAX(" . $vncGenderCol . ") AS " . $vncGenderCol
        . ($vncAgeCol ? (", MAX(" . $vncAgeCol . ") AS " . $vncAgeCol) : '')
        . ($vncDobCol ? (", MAX(" . $vncDobCol . ") AS " . $vncDobCol) : '')
        . ", MAX(" . $vncPhoneCol . ") AS " . $vncPhoneCol
        . ($vncLastVisitCol ? (", MAX(" . $vncLastVisitCol . ") AS " . $vncLastVisitCol) : '')
        . " FROM " . MEDISOFT_DB . ".view_ncd_clients GROUP BY patient_id)";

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
                    " . $vncNameExpr . " AS full_name, v." . $vncGenderCol . " AS sex, " . $vncAgeExpr . " AS age, " . $vncDobExpr . " AS date_of_birth, " . $vncPhoneExpr . " AS phone,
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
        $conditionExpr = "COALESCE(NULLIF(cond.condition_text, ''), " . $medisoftDxExpr . ", '')";
        $dxWhere = '';
        $dxParams = [];
        if ($dx && $dx !== 'all') {
            $dxMap = ['htn' => 'Hypertension', 'dm' => 'Diabetes', 'asthma' => 'Asthma', 'hf' => 'Heart failure'];
            if (isset($dxMap[$dx])) {
                $dxWhere = " AND " . $conditionExpr . " LIKE :dx ";
                $dxParams = ['dx' => '%' . $dxMap[$dx] . '%'];
            }
        }

        /* Enrolment date, the way the facility dashboard derives it: the
           earliest ncds record per client, preferring the explicit
           date_erollement when that column holds one. Both the table and the
           column are introspected first - this endpoint runs under
           safe_endpoint, and an unguarded reference to a missing column would
           silently blank the whole register (see claude/silent-get-failures). */
        $ncdsHasEnrolCol = (bool) (run_select(
            "SELECT 1 FROM information_schema.columns
              WHERE table_schema = :db AND table_name = 'ncds' AND column_name = 'date_erollement' LIMIT 1",
            ['db' => MEDISOFT_DB]
        )[0] ?? false);
        $ncdsExists = $ncdsHasEnrolCol || (bool) (run_select(
            "SELECT 1 FROM information_schema.tables
              WHERE table_schema = :db AND table_name = 'ncds' LIMIT 1",
            ['db' => MEDISOFT_DB]
        )[0] ?? false);
        $enrDateExpr = $ncdsHasEnrolCol ? "COALESCE(n.date_erollement, DATE(n.date))" : "DATE(n.date)";
        $enrJoin = $ncdsExists
            ? " LEFT JOIN (
                    SELECT n.client_id, MIN($enrDateExpr) AS enrolled_on
                      FROM " . MEDISOFT_DB . ".ncds n
                     WHERE COALESCE(n.deleted, 0) = 0
                     GROUP BY n.client_id
               ) enr2 ON enr2.client_id = v.patient_id "
            : "";

        /* Control status, aligned with the HTN facility dashboard's rules
           (api/facility-dashboard.php, which replicates the district pipeline):
             - only a reading from the LAST 3 MONTHS counts. The old version
               used the latest reading EVER, so a 125/80 taken ten months ago
               still showed "controlled" here while the dashboard filed the
               same patient under "No recent visit" - that is why the register
               said 92% controlled while the dashboard said 86%.
             - patients enrolled less than 3 months ago are not judged at all
               (same grace period as the dashboard's denominator): they have
               not had time to be titrated to target, so they sit in
               'unknown' / Under confirmation until their 3 months are up.
           One deliberate difference stays: glucose >= 200 still counts as
           uncontrolled. The dashboard is HTN-only so it has no glucose rule,
           but this register also holds the diabetic cohort, and dropping the
           glucose test would mark uncontrolled diabetics as controlled. */
        $recentReading = "(lv.measured_at IS NOT NULL AND lv.measured_at >= (CURDATE() - INTERVAL 3 MONTH))";
        $recentlyEnrolledExpr = $enrJoin
            ? "(enr2.enrolled_on IS NOT NULL AND enr2.enrolled_on >= (CURDATE() - INTERVAL 3 MONTH))"
            : "0";
        $ctrlExpr = "CASE
            WHEN $recentlyEnrolledExpr THEN 'unknown'
            WHEN $recentReading AND (lv.systolic_bp >= 140 OR lv.diastolic_bp >= 90 OR lv.blood_glucose >= 200) THEN 'uncontrolled'
            WHEN $recentReading AND (lv.systolic_bp IS NOT NULL OR lv.diastolic_bp IS NOT NULL OR lv.blood_glucose IS NOT NULL) THEN 'controlled'
            ELSE 'unknown' END";

        // Live/effective care status. Explicit exits (transferred/deceased) and
        // statuses already set by the nightly recompute win; otherwise derive
        // LTFU (not seen > 90 days) and dropped-out (no visit in 12 months)
        // from the last NCD visit date, so the stat cards stay real even when
        // bin/recompute_status.php has never run on this install. Patients with
        // no recorded visit yet are left 'active' (likely newly registered).
        $lastVisitDateExpr = $vncLastVisitCol ? ('DATE(v.' . $vncLastVisitCol . ')') : 'NULL';
        $effStatusExpr = "CASE
            WHEN e.care_status IN ('transferred','deceased','dropped_out','lost_to_follow_up') THEN e.care_status
            WHEN $lastVisitDateExpr IS NOT NULL AND $lastVisitDateExpr < (CURDATE() - INTERVAL 12 MONTH) THEN 'dropped_out'
            WHEN $lastVisitDateExpr IS NOT NULL AND $lastVisitDateExpr < (CURDATE() - INTERVAL 90 DAY) THEN 'lost_to_follow_up'
            ELSE 'active' END";

        // Real missed-appointment test: a locally recorded miss, a local booking
        // whose date has passed, or a Medisoft NCD appointment (service 10) in
        // the past with no attendance (clientts) row on that date — the same
        // rule the follow-up queue uses, limited to the last 3 months: beyond
        // that a patient is lost to follow-up, not merely missing appointments.
        // Both sources are
        // aggregated ONCE into derived tables (lam/mam in $baseJoins below)
        // instead of a correlated subquery per patient — much faster.
        $missedApptExpr = "(lam.has_missed IS NOT NULL)";

        $highRiskExpr = "(($effStatusExpr) = 'active' AND (
                $ctrlExpr = 'uncontrolled'
                OR (LENGTH(" . $conditionExpr . ") - LENGTH(REPLACE(" . $conditionExpr . ", ',', '')) + 1) >= 2
            ))";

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
             LEFT JOIN (
                SELECT vs.patient_id, vs." . $vvsSysCol . " AS systolic_bp, vs." . $vvsDiaCol . " AS diastolic_bp, vs." . $vvsGluCol . " AS blood_glucose, vs." . $vvsDateCol . " AS measured_at
                FROM " . ms_vitals_src() . " vs
                INNER JOIN (
                    SELECT patient_id, MAX(" . $vvsDateCol . ") AS max_date FROM " . ms_vitals_src() . " GROUP BY patient_id
                ) AS latest ON latest.patient_id = vs.patient_id AND latest.max_date = vs." . $vvsDateCol . "
             ) lv ON lv.patient_id = v.patient_id
             " . $enrJoin . "
             LEFT JOIN (
                SELECT a.patient_id, 1 AS has_missed
                  FROM ncd_appointments a
                 WHERE (a.status = 'missed' OR (a.status = 'booked' AND a.appointment_date < CURDATE()
                        AND NOT EXISTS (SELECT 1 FROM ncd_encounters e0 WHERE e0.patient_id = a.patient_id AND e0.voided_at IS NULL AND e0.status = 'closed' AND DATE(e0.encounter_date) = a.appointment_date)))
                   AND a.appointment_date >= (CURDATE() - INTERVAL 3 MONTH)
                 GROUP BY a.patient_id
             ) lam ON lam.patient_id = p.id
             /* Missed appointments come from ncd_appointments only (lam) since 2026-09-23. */
               " . ($hasMedisoftDx ? ("LEFT JOIN " . MEDISOFT_DB . ".ncd_diagnoses nd ON nd.patient_id = v.patient_id") : "") . "
        ";

        if (query_param('summary') === '1') {
            $rows = run_select(
                "SELECT
                    SUM(($effStatusExpr)='active') AS active,
                    SUM(($effStatusExpr)='dropped_out') AS inactive,
                    SUM(($effStatusExpr)='lost_to_follow_up') AS lost,
                    SUM(($effStatusExpr)='transferred') AS transferred,
                    SUM(($effStatusExpr)='deceased') AS deceased,
                    SUM(($effStatusExpr)='active' AND $ctrlExpr = 'controlled') AS controlled,
                    SUM(($effStatusExpr)='active' AND $ctrlExpr = 'uncontrolled') AS uncontrolled,
                    SUM(($effStatusExpr)='active' AND $ctrlExpr = 'unknown') AS under_confirmation,
                    SUM(($effStatusExpr)='active' AND $recentlyEnrolledExpr) AS recently_enrolled,
                    SUM(($effStatusExpr)='active' AND $missedApptExpr) AS missed_appt,
                    SUM($highRiskExpr) AS high_risk,
                    COUNT(*) AS total
                 $baseJoins
                 WHERE 1=1 $dxWhere", $dxParams);
            $s = $rows[0] ?? [];
            foreach ($s as $k => $v) { $s[$k] = (int) $v; }
            $payload = ['ok' => true, 'data' => $s];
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
           has_missed = $missedApptExpr, registered_on = enr2.enrolled_on,
           conditions_text = $conditionExpr. The ?summary=1 branch above is
           untouched for any other caller, and its output must stay identical
           to `stats` here - verified at deployment. Stats are only attached
           when there is no search term: the summary never took one. */
        $pdo = db();
        $tmp = 'h360_register_' . substr(md5(uniqid('', true)), 0, 8);
        $pdo->exec("DROP TEMPORARY TABLE IF EXISTS `$tmp`");
        $ins = $pdo->prepare(
            "CREATE TEMPORARY TABLE `$tmp` AS
             SELECT COALESCE(p.id, v.patient_id) AS id, COALESCE(p.patient_code, CONCAT('MS-', v.patient_id)) AS patient_code,
                          " . $vncNameExpr . " AS full_name, v." . $vncGenderCol . " AS gender, " . $vncAgeExpr . " AS age, " . $vncDobExpr . " AS date_of_birth, " . $vncPhoneExpr . " AS phone,
                          ($effStatusExpr) AS care_status, " . $vncLastVisitExpr . " AS last_visit_at, ($ctrlExpr) AS control_status,
                    (SELECT f.name FROM ncd_facilities f WHERE f.id = e.facility_id) AS facility_name,
                          " . $conditionExpr . " AS conditions_text,
                    v.patient_id AS medisoft_patient_id,
                    CASE WHEN $missedApptExpr THEN 1 ELSE 0 END AS has_missed,
                    " . ($enrJoin ? "enr2.enrolled_on" : "NULL") . " AS registered_on,
                    v." . $vncNameCol . " AS _sort_name
             $baseJoins
                      WHERE 1=1 $dxWhere"
        );
        $ins->execute($dxParams);
        try {
            $rows = $pdo->query(
                "SELECT id, patient_code, full_name, gender, age, date_of_birth, phone, care_status, last_visit_at,
                        control_status, facility_name, conditions_text, medisoft_patient_id, has_missed, registered_on
                   FROM `$tmp` ORDER BY _sort_name LIMIT 1000"
            )->fetchAll(PDO::FETCH_ASSOC);
            $payload = ['ok' => true, 'data' => $rows];
            if ($q === null || $q === '') {
                $s = $pdo->query(
                    "SELECT
                        SUM(care_status='active') AS active,
                        SUM(care_status='dropped_out') AS inactive,
                        SUM(care_status='lost_to_follow_up') AS lost,
                        SUM(care_status='transferred') AS transferred,
                        SUM(care_status='deceased') AS deceased,
                        SUM(care_status='active' AND control_status='controlled') AS controlled,
                        SUM(care_status='active' AND control_status='uncontrolled') AS uncontrolled,
                        SUM(care_status='active' AND control_status='unknown') AS under_confirmation,
                        SUM(care_status='active' AND registered_on IS NOT NULL AND registered_on >= (CURDATE() - INTERVAL 3 MONTH)) AS recently_enrolled,
                        SUM(care_status='active' AND has_missed = 1) AS missed_appt,
                        SUM(care_status='active' AND (control_status='uncontrolled'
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
