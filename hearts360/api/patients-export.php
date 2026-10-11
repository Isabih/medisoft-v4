<?php
require __DIR__ . '/../includes/bootstrap.php';

function px_label_status(string $careStatus, string $controlStatus): string
{
    $care = strtolower(trim($careStatus));
    $ctrl = strtolower(trim($controlStatus));
    if ($care === 'active') {
        if ($ctrl === 'controlled') return 'Active / Controlled';
        if ($ctrl === 'uncontrolled') return 'Active / Uncontrolled';
        if ($ctrl === 'unknown' || $ctrl === '') return 'Active / Under confirmation';
        return 'Active';
    }
    $map = [
        'lost_to_follow_up' => 'Lost to follow-up',
        'dropped_out' => 'Dropped out',
        'transferred' => 'Transferred',
        'deceased' => 'Deceased',
    ];
    return $map[$care] ?? ucfirst(str_replace('_', ' ', $care));
}

safe_endpoint(function (): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        require_method(['GET']);
    }

    $dx = strtolower(trim((string) query_param('dx', 'all')));
    $metric = strtolower(trim((string) query_param('metric', 'all')));
    $preview = query_param('preview', '0') === '1';

    /* 60s micro-cache for the stat-card preview lists: every card click cost a
       fresh ~2.7s Medisoft-view materialisation, every time. Keyed on
       dx|metric|calendar-date (the rules use CURDATE()); ?fresh=1 bypasses.
       The h360_patients_ prefix is deliberate - patients.php's
       patients_cache_clear() globs that prefix on every POST/PATCH, so a saved
       edit invalidates these previews together with the register itself.
       The CSV download path stays uncached. */
    $pxFresh = query_param('fresh', '0') === '1';
    $pxCacheFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR
        . 'h360_patients_export_' . md5($dx . '|' . $metric . '|' . date('Y-m-d')) . '.json';
    if ($preview && !$pxFresh && is_file($pxCacheFile)
            && (time() - (int) @filemtime($pxCacheFile)) < 60) {
        $pxCached = json_decode((string) @file_get_contents($pxCacheFile), true);
        if (is_array($pxCached) && ($pxCached['ok'] ?? false)) {
            header('X-H360-Cache: hit');
            json_response($pxCached);
        }
    }

    $medisoftHc = '';
    $medisoftDistrict = '';
    try {
        $addr = run_select('SELECT hc, district FROM ' . MEDISOFT_DB . '.address ORDER BY address_id ASC LIMIT 1');
        $medisoftHc = trim((string) ($addr[0]['hc'] ?? ''));
        $medisoftDistrict = trim((string) ($addr[0]['district'] ?? ''));
    } catch (Throwable $e) {
        $medisoftHc = '';
        $medisoftDistrict = '';
    }

    $vncCols = run_select(
        "SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'view_ncd_clients'",
        ['db' => MEDISOFT_DB]
    );
    $vncColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vncCols)));
    $vncNameCol = isset($vncColSet['patient_name']) ? 'patient_name' : (isset($vncColSet['name']) ? 'name' : 'patient_name');
    $vncPhoneCol = isset($vncColSet['telephone']) ? 'telephone' : (isset($vncColSet['phone']) ? 'phone' : 'telephone');
    $vncLastVisitCol = isset($vncColSet['last_ncd_visit']) ? 'last_ncd_visit' : (isset($vncColSet['last_visit_date']) ? 'last_visit_date' : null);
    $vncLastVisitExpr = $vncLastVisitCol ? ('v.' . $vncLastVisitCol) : 'NULL';
    $vncGenderCol = isset($vncColSet['gender']) ? 'gender' : (isset($vncColSet['sex']) ? 'sex' : null);
    $vncAgeCol = isset($vncColSet['age']) ? 'age' : null;
    $vncDobCol = isset($vncColSet['date_of_birth']) ? 'date_of_birth' : (isset($vncColSet['dob']) ? 'dob' : null);
    $vncAgeSrc = $vncAgeCol ? ('v.' . $vncAgeCol) : 'NULL';
    /* view_ncd_clients.age holds a DOB (see claude/followup-page doc); derive years. */
    $ageExpr = "COALESCE(
        CASE WHEN $vncAgeSrc REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}' THEN TIMESTAMPDIFF(YEAR, DATE($vncAgeSrc), CURDATE())
             WHEN $vncAgeSrc REGEXP '^[0-9]+$' THEN CAST($vncAgeSrc AS UNSIGNED) END,
        TIMESTAMPDIFF(YEAR, COALESCE(p.date_of_birth" . ($vncDobCol ? (", v." . $vncDobCol) : '') . "), CURDATE()))";
    $vncNameExpr = "COALESCE(NULLIF(TRIM(v." . $vncNameCol . "), ''), NULLIF(TRIM(mp.beneficiary), ''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), ''))";
    $vncPhoneExpr = "COALESCE(NULLIF(TRIM(v." . $vncPhoneCol . "), ''), NULLIF(TRIM(mp.tel), ''), p.phone)";
    $vncView = "(SELECT patient_id, MAX(" . $vncNameCol . ") AS " . $vncNameCol
        . ", MAX(" . $vncPhoneCol . ") AS " . $vncPhoneCol
        . ($vncGenderCol ? (", MAX(" . $vncGenderCol . ") AS " . $vncGenderCol) : '')
        . ($vncAgeCol ? (", MAX(" . $vncAgeCol . ") AS " . $vncAgeCol) : '')
        . ($vncDobCol ? (", MAX(" . $vncDobCol . ") AS " . $vncDobCol) : '')
        . ($vncLastVisitCol ? (", MAX(" . $vncLastVisitCol . ") AS " . $vncLastVisitCol) : '')
        . " FROM " . MEDISOFT_DB . ".view_ncd_clients GROUP BY patient_id)";

    $vvsCols = ms_vitals_cols_rows() /* snapshot-aware, see includes/ms_vitals.php */;
    $vvsColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vvsCols)));
    $vvsDateCol = isset($vvsColSet['visit_date']) ? 'visit_date' : (isset($vvsColSet['date']) ? 'date' : (isset($vvsColSet['measured_date']) ? 'measured_date' : 'visit_date'));
    $vvsSysCol = isset($vvsColSet['systolic_bp']) ? 'systolic_bp' : (isset($vvsColSet['systolic']) ? 'systolic' : 'systolic_bp');
    $vvsDiaCol = isset($vvsColSet['diastolic_bp']) ? 'diastolic_bp' : (isset($vvsColSet['diastolic']) ? 'diastolic' : 'diastolic_bp');
    $vvsGluCol = isset($vvsColSet['blood_glucose']) ? 'blood_glucose' : (isset($vvsColSet['blood_sugar']) ? 'blood_sugar' : 'blood_glucose');

    /* ------------------------------------------------------------------
       PARITY WITH patients.php. This endpoint feeds the stat-card previews
       and the CSV export, so every definition below must match the register
       page exactly - it used its own older rules until 2026-09-02, and 7 of
       the 10 cards loaded lists that disagreed with their own numbers
       (e.g. Missed appointments card 285, clicked list 0). Any future change
       to a rule in patients.php must be mirrored here. ------------------- */

    $hasMedisoftDx = (bool) (run_select(
        "SELECT 1 FROM information_schema.columns
          WHERE table_schema = :db AND table_name = 'ncd_diagnoses' AND column_name = 'ncd_diagnoses' LIMIT 1",
        ['db' => MEDISOFT_DB]
    )[0] ?? false);

    /* Medisoft text is utf8mb4_bin; the local catalog is utf8mb4_unicode_ci.
       COALESCE across the two then LIKE raises "illegal mix of collations",
       which safe_endpoint silently degrades - pin the Medisoft side. */
    $medisoftDxExpr = $hasMedisoftDx
        ? "NULLIF(TRIM(CONVERT(nd.ncd_diagnoses USING utf8mb4) COLLATE utf8mb4_unicode_ci), '')"
        : "NULL";
    $conditionExpr = "COALESCE(NULLIF(cond.condition_text, ''), " . $medisoftDxExpr . ", '')";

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

    $recentReading = "(lv.measured_at IS NOT NULL AND lv.measured_at >= (CURDATE() - INTERVAL 3 MONTH))";
    $recentlyEnrolledExpr = $enrJoin
        ? "(enr2.enrolled_on IS NOT NULL AND enr2.enrolled_on >= (CURDATE() - INTERVAL 3 MONTH))"
        : "0";
    $ctrlExpr = "CASE
        WHEN $recentlyEnrolledExpr THEN 'unknown'
        WHEN $recentReading AND (lv.systolic_bp >= 140 OR lv.diastolic_bp >= 90 OR lv.blood_glucose >= 200) THEN 'uncontrolled'
        WHEN $recentReading AND (lv.systolic_bp IS NOT NULL OR lv.diastolic_bp IS NOT NULL OR lv.blood_glucose IS NOT NULL) THEN 'controlled'
        ELSE 'unknown' END";

    $lastVisitDateExpr = $vncLastVisitCol ? ('DATE(v.' . $vncLastVisitCol . ')') : 'NULL';
    $effStatusExpr = "CASE
        WHEN e.care_status IN ('transferred','deceased','dropped_out','lost_to_follow_up') THEN e.care_status
        WHEN $lastVisitDateExpr IS NOT NULL AND $lastVisitDateExpr < (CURDATE() - INTERVAL 12 MONTH) THEN 'dropped_out'
        WHEN $lastVisitDateExpr IS NOT NULL AND $lastVisitDateExpr < (CURDATE() - INTERVAL 90 DAY) THEN 'lost_to_follow_up'
        ELSE 'active' END";

    $missedApptExpr = "(lam.has_missed IS NOT NULL)";

    $highRiskExpr = "(($effStatusExpr) = 'active' AND (
            $ctrlExpr = 'uncontrolled'
            OR (LENGTH(" . $conditionExpr . ") - LENGTH(REPLACE(" . $conditionExpr . ", ',', '')) + 1) >= 2
        ))";

    $where = ['1=1'];
    $params = [];

    $dxMap = [
        'htn' => 'Hypertension',
        'dm' => 'Diabetes',
        'asthma' => 'Asthma',
        'hf' => 'Heart failure',
    ];
    if ($dx !== '' && $dx !== 'all' && isset($dxMap[$dx])) {
        $where[] = $conditionExpr . ' LIKE :dx';
        $params['dx'] = '%' . $dxMap[$dx] . '%';
    }

    $metricWhere = [
        'all' => null,
        'active' => "($effStatusExpr) = 'active'",
        'controlled' => "($effStatusExpr) = 'active' AND $ctrlExpr = 'controlled'",
        'uncontrolled' => "($effStatusExpr) = 'active' AND $ctrlExpr = 'uncontrolled'",
        'lost_to_follow_up' => "($effStatusExpr) = 'lost_to_follow_up'",
        'dropped_out' => "($effStatusExpr) = 'dropped_out'",
        'transferred' => "($effStatusExpr) = 'transferred'",
        'deceased' => "($effStatusExpr) = 'deceased'",
        'under_confirmation' => "($effStatusExpr) = 'active' AND $ctrlExpr = 'unknown'",
        'missed_appointment' => "($effStatusExpr) = 'active' AND $missedApptExpr",
        'high_risk' => $highRiskExpr,
    ];
    if (isset($metricWhere[$metric]) && $metricWhere[$metric]) {
        $where[] = $metricWhere[$metric];
    }

    $rows = run_select(
        "SELECT
            p.id AS patient_id,
            COALESCE(p.patient_code, CONCAT('MS-', v.patient_id)) AS patient_code,
            COALESCE(p.full_name, " . $vncNameExpr . ") AS patient_name,
            " . $vncPhoneExpr . " AS phone,
            COALESCE(NULLIF(" . $conditionExpr . ", ''), '—') AS condition_text,
            COALESCE((SELECT f.name FROM ncd_facilities f WHERE f.id = e.facility_id), '—') AS facility_name,
            COALESCE((
                SELECT d.name
                FROM ncd_admin_units d
                WHERE d.level = 'district' AND (
                    d.id = au.id OR d.id = au.parent_id
                    OR d.id = (SELECT parent_id FROM ncd_admin_units WHERE id = au.parent_id)
                    OR d.id = (SELECT parent_id FROM ncd_admin_units WHERE id = (SELECT parent_id FROM ncd_admin_units WHERE id = au.parent_id))
                )
                LIMIT 1
            ), '—') AS district_name,
            COALESCE(NULLIF(TRIM(p.sex), '')" . ($vncGenderCol ? (", v." . $vncGenderCol) : '') . ") AS sex,
            ($ageExpr) AS age,
            " . ($enrJoin ? "enr2.enrolled_on" : "NULL") . " AS registered_on,
            lv.systolic_bp,
            lv.diastolic_bp,
            COALESCE(vlv.rbs_mg_dl, vlv.fbs_mg_dl, lv.blood_glucose) AS bs_value,
            ($effStatusExpr) AS care_status,
            ($ctrlExpr) AS control_status,
            " . $vncLastVisitExpr . " AS recent_visit_date,
            (SELECT MIN(a2.appointment_date) FROM ncd_appointments a2 WHERE a2.patient_id = p.id AND a2.status IN ('booked','arrived','rescheduled') AND a2.appointment_date >= CURDATE()) AS next_scheduled
         FROM " . $vncView . " v
         LEFT JOIN (
            SELECT medisoft_patient_id, MIN(id) AS id FROM ncd_patients WHERE medisoft_patient_id IS NOT NULL GROUP BY medisoft_patient_id
         ) p_map ON p_map.medisoft_patient_id = v.patient_id
         LEFT JOIN ncd_patients p ON p.id = p_map.id
         LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = v.patient_id
         LEFT JOIN ncd_program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
         LEFT JOIN ncd_admin_units au ON au.id = p.admin_unit_id
         LEFT JOIN (
            SELECT vs.patient_id, vs." . $vvsSysCol . " AS systolic_bp, vs." . $vvsDiaCol . " AS diastolic_bp, vs." . $vvsGluCol . " AS blood_glucose, vs." . $vvsDateCol . " AS measured_at
            FROM " . ms_vitals_src() . " vs
            INNER JOIN (
                SELECT patient_id, MAX(" . $vvsDateCol . ") AS max_date FROM " . ms_vitals_src() . " GROUP BY patient_id
            ) latest ON latest.patient_id = vs.patient_id AND latest.max_date = vs." . $vvsDateCol . "
         ) lv ON lv.patient_id = v.patient_id
         " . $enrJoin . "
         LEFT JOIN (
            SELECT pc.patient_id, GROUP_CONCAT(DISTINCT cc.name ORDER BY cc.name SEPARATOR ', ') AS condition_text
              FROM ncd_patient_conditions pc
              JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
             WHERE pc.status = 'active'
             GROUP BY pc.patient_id
         ) cond ON cond.patient_id = p.id
         LEFT JOIN (
            SELECT a.patient_id, 1 AS has_missed
              FROM ncd_appointments a
             WHERE (a.status = 'missed' OR (a.status = 'booked' AND a.appointment_date < CURDATE()
                        AND NOT EXISTS (SELECT 1 FROM ncd_encounters e0 WHERE e0.patient_id = a.patient_id AND e0.voided_at IS NULL AND e0.status = 'closed' AND DATE(e0.encounter_date) = a.appointment_date)))
               AND a.appointment_date >= (CURDATE() - INTERVAL 3 MONTH)
             GROUP BY a.patient_id
         ) lam ON lam.patient_id = p.id
         /* Missed appointments come from ncd_appointments only (lam) since 2026-09-23. */
         LEFT JOIN ncd_v_latest_vitals vlv ON vlv.patient_id = p.id
         " . ($hasMedisoftDx ? ("LEFT JOIN " . MEDISOFT_DB . ".ncd_diagnoses nd ON nd.patient_id = v.patient_id") : "") . "
         WHERE " . implode(' AND ', $where) . "
         ORDER BY patient_name",
        $params
    );

    if ($preview) {
        $out = [];
        foreach ($rows as $r) {
            $bp = ((int)($r['systolic_bp'] ?? 0) > 0 && (int)($r['diastolic_bp'] ?? 0) > 0)
                ? ((int)$r['systolic_bp'] . '/' . (int)$r['diastolic_bp'])
                : '—';
            $bsRaw = $r['bs_value'];
            $bs = ($bsRaw !== null && $bsRaw !== '' && is_numeric($bsRaw)) ? ((string) ((float) $bsRaw + 0)) : '—';
            $status = px_label_status((string)($r['care_status'] ?? ''), (string)($r['control_status'] ?? ''));
            $facilityName = $medisoftHc !== '' ? $medisoftHc : trim((string)($r['facility_name'] ?? '—'));
            $districtName = $medisoftDistrict !== '' ? $medisoftDistrict : trim((string)($r['district_name'] ?? '—'));
            $out[] = [
                'patient_id' => (int) ($r['patient_id'] ?? 0),
                'patient_code' => (string) ($r['patient_code'] ?? ''),
                'patient_name' => (string) ($r['patient_name'] ?? ''),
                'sex' => (string) ($r['sex'] ?? ''),
                'age' => ($r['age'] !== null && $r['age'] !== '') ? (string) $r['age'] : '',
                'registered_on' => (string) ($r['registered_on'] ?? ''),
                'phone' => (string) ($r['phone'] ?? ''),
                'condition' => (string) ($r['condition_text'] ?? '—'),
                'facility_name' => $facilityName,
                'district' => $districtName,
                'bp' => $bp,
                'bs' => $bs,
                'status' => $status,
                'recent_visit_date' => (string) ($r['recent_visit_date'] ?? ''),
                'next_scheduled' => (string) ($r['next_scheduled'] ?? ''),
            ];
        }
        $payload = ['ok' => true, 'data' => $out, 'total' => count($out), 'dx' => $dx, 'metric' => $metric];
        @file_put_contents($pxCacheFile, json_encode($payload), LOCK_EX);
        json_response($payload);
    }

    $metricSlug = preg_replace('/[^a-z0-9_\-]+/i', '_', $metric ?: 'all');
    $dxSlug = preg_replace('/[^a-z0-9_\-]+/i', '_', $dx ?: 'all');
    $filename = 'patients_export_' . $dxSlug . '_' . $metricSlug . '_' . date('Ymd_His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Patient name', 'Phone', 'Condition', 'Facility / District', 'BP', 'BS', 'Status', 'Recent Visit Date', 'Next Scheduled']);

    foreach ($rows as $r) {
        $bp = ((int)($r['systolic_bp'] ?? 0) > 0 && (int)($r['diastolic_bp'] ?? 0) > 0)
            ? ((int)$r['systolic_bp'] . '/' . (int)$r['diastolic_bp'])
            : '—';
        $bsRaw = $r['bs_value'];
        $bs = ($bsRaw !== null && $bsRaw !== '' && is_numeric($bsRaw)) ? ((string) ((float) $bsRaw + 0)) : '—';
        $status = px_label_status((string)($r['care_status'] ?? ''), (string)($r['control_status'] ?? ''));
        $facilityName = $medisoftHc !== '' ? $medisoftHc : trim((string)($r['facility_name'] ?? '—'));
        $districtName = $medisoftDistrict !== '' ? $medisoftDistrict : trim((string)($r['district_name'] ?? '—'));
        $facilityDistrict = $facilityName . ' / ' . $districtName;
        fputcsv($out, [
            (string) ($r['patient_name'] ?? ''),
            (string) ($r['phone'] ?? ''),
            (string) ($r['condition_text'] ?? '—'),
            $facilityDistrict,
            $bp,
            $bs,
            $status,
            (string) ($r['recent_visit_date'] ?? ''),
            (string) ($r['next_scheduled'] ?? ''),
        ]);
    }
    fclose($out);
    exit;
}, 'patients-export');
