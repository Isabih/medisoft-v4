<?php
require __DIR__ . '/../includes/bootstrap.php';

function px_label_status(string $careStatus, string $controlStatus): string
{
    /* 2026-09-30: $controlStatus may be a reading status (new | no_recent_reading | controlled | uncontrolled). */
    $care = strtolower(trim($careStatus));
    $ctrl = strtolower(trim($controlStatus));
    if ($care === 'active') {
        if ($ctrl === 'controlled') return 'Under care / Controlled';
        if ($ctrl === 'uncontrolled') return 'Under care / Uncontrolled';
        if ($ctrl === 'new') return 'Under care / Newly enrolled';
        if ($ctrl === 'no_recent_reading' || $ctrl === 'unknown' || $ctrl === '') return 'Under care / No reading 3+ months';
        return 'Under care';
    }
    $map = [
        'lost_to_follow_up' => 'Lost to follow-up',
        'dropped_out' => 'Lost to follow-up',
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
    $vncLastVisitExpr = ncd_last_visit_expr($vncLastVisitCol ? ('v.' . $vncLastVisitCol) : 'NULL');   /* host + module, see includes/ms_vitals.php */
    $mlvJoin = " LEFT JOIN (" . ncd_module_last_visit_sql() . ") mlv ON mlv.medisoft_patient_id = v.patient_id ";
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
    $vncViewSexExpr = $vncGenderCol
        ? ("CASE LOWER(TRIM(v." . $vncGenderCol . "))
             WHEN '1' THEN 'Male' WHEN 'm' THEN 'Male' WHEN 'male' THEN 'Male'
             WHEN '2' THEN 'Female' WHEN 'f' THEN 'Female' WHEN 'female' THEN 'Female'
           END")
        : 'NULL';
    $vncSexExpr = "COALESCE(CASE mp.sex WHEN 1 THEN 'Male' WHEN 2 THEN 'Female' END, " . $vncViewSexExpr . ", NULLIF(TRIM(p.sex), ''))";
    /* Register members = Medisoft NCD view + every disease cohort (ncd_register_pids_sql, 2026-10-01). */
    $vncView = "(SELECT r.pid AS patient_id, MAX(x." . $vncNameCol . ") AS " . $vncNameCol
        . ", MAX(x." . $vncPhoneCol . ") AS " . $vncPhoneCol
        . ($vncGenderCol ? (", MAX(x." . $vncGenderCol . ") AS " . $vncGenderCol) : '')
        . ($vncAgeCol ? (", MAX(x." . $vncAgeCol . ") AS " . $vncAgeCol) : '')
        . ($vncDobCol ? (", MAX(x." . $vncDobCol . ") AS " . $vncDobCol) : '')
        . ($vncLastVisitCol ? (", MAX(x." . $vncLastVisitCol . ") AS " . $vncLastVisitCol) : '')
        . " FROM (" . ncd_register_pids_sql() . ") r LEFT JOIN " . MEDISOFT_DB . ".view_ncd_clients x ON x.patient_id = r.pid GROUP BY r.pid)";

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
    $conditionExpr = ncd_condition_display_expr('cond.condition_text', $medisoftDxExpr);

    /* ONE RULE SET (2026-09-30): includes/cohort_rules.php - the same SQL as patients.php
       and the facility dashboard, so a card's list equals the card's number. */
    ncd_materialise_readings();
    $effStatusExpr = ncd_care_status_expr('e.care_status', 'lc.last_contact');
    $readingExpr = ($dx === 'dm')
        ? ncd_reading_status_expr('enr2.enrolled_on', 'gl.dt', 'lv.systolic_bp', 'lv.diastolic_bp', 'gl.glu', 'glucose')
        : ncd_reading_status_expr('enr2.enrolled_on', 'lv.measured_at', 'lv.systolic_bp', 'lv.diastolic_bp', 'lv.blood_glucose', true);
    $ctrlExpr = ncd_control_status_expr($readingExpr);
    $missedApptExpr = "(lam.pid IS NOT NULL)";
    $highRiskExpr = "(($effStatusExpr) = 'active' AND (
            ($readingExpr) = 'uncontrolled'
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
    if ($dx !== '' && $dx !== 'all' && isset(ncd_cohort_defs()[$dx])) {
        $where[] = 'v.patient_id IN (SELECT pid FROM (' . ncd_cohort_sql($dx) . ') coh)';
    }

    $metricWhere = [
        'all' => null,
        'active' => "($effStatusExpr) = 'active'",
        'controlled' => "($effStatusExpr) = 'active' AND $ctrlExpr = 'controlled'",
        'uncontrolled' => "($effStatusExpr) = 'active' AND $ctrlExpr = 'uncontrolled'",
        'lost_to_follow_up' => "($effStatusExpr) = 'lost_to_follow_up'",
        'dropped_out' => "($effStatusExpr) = 'lost_to_follow_up'",
        'transferred' => "($effStatusExpr) = 'transferred'",
        'deceased' => "($effStatusExpr) = 'deceased'",
        'under_confirmation' => "($effStatusExpr) = 'active' AND ($readingExpr) IN ('no_recent_reading','new')",
        'no_recent_reading' => "($effStatusExpr) = 'active' AND ($readingExpr) = 'no_recent_reading'",
        'recently_enrolled' => "($effStatusExpr) = 'active' AND ($readingExpr) = 'new'",
        'missed_appointment' => "($effStatusExpr) = 'active' AND $missedApptExpr",
        'not_seen_6_months' => "($effStatusExpr) = 'active' AND lc.last_contact IS NOT NULL AND lc.last_contact >= CURDATE() - INTERVAL 12 MONTH AND lc.last_contact < CURDATE() - INTERVAL 6 MONTH",
        'crisis' => "lv.measured_at IS NOT NULL AND lv.measured_at >= CURDATE() - INTERVAL 12 MONTH AND (lv.systolic_bp >= 180 OR lv.diastolic_bp >= 110)",
        'high_risk' => $highRiskExpr,
    ];
    if (isset($metricWhere[$metric]) && $metricWhere[$metric]) {
        $where[] = $metricWhere[$metric];
    }

    $rows = run_select(
        "SELECT
            p.id AS patient_id,
            COALESCE(p.patient_code, CONCAT('MS-', v.patient_id)) AS patient_code,
            COALESCE(NULLIF(TRIM(p.full_name), ''), " . $vncNameExpr . ") AS patient_name,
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
            " . $vncSexExpr . " AS sex,
            ($ageExpr) AS age,
            enrdisp.enrolled_on AS registered_on,
            lv.systolic_bp,
            lv.diastolic_bp,
            COALESCE(vlv.rbs_mg_dl, vlv.fbs_mg_dl, lv.blood_glucose) AS bs_value,
            ($effStatusExpr) AS care_status,
            ($ctrlExpr) AS control_status,
            ($readingExpr) AS reading_status,
            lc.last_contact AS recent_visit_date,
            lv.measured_at AS latest_reading_date,
            lam.missed_date AS missed_appointment_date,
            DATEDIFF(CURDATE(), lc.last_contact) AS days_since_contact,
            DATEDIFF(CURDATE(), lam.missed_date) AS days_since_missed,
            (SELECT MIN(a2.appointment_date) FROM ncd_appointments a2 WHERE a2.patient_id = p.id AND a2.status IN ('booked','arrived','rescheduled') AND a2.appointment_date >= CURDATE()) AS next_scheduled
         FROM " . $vncView . " v
         LEFT JOIN (
            SELECT medisoft_patient_id, MIN(id) AS id FROM ncd_patients WHERE medisoft_patient_id IS NOT NULL GROUP BY medisoft_patient_id
         ) p_map ON p_map.medisoft_patient_id = v.patient_id
         LEFT JOIN ncd_patients p ON p.id = p_map.id
         LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = v.patient_id
         LEFT JOIN ncd_program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
         LEFT JOIN ncd_admin_units au ON au.id = p.admin_unit_id
         LEFT JOIN (" . ncd_latest_reading_sql() . ") lv ON lv.pid = v.patient_id
         LEFT JOIN (" . ncd_latest_glucose_sql() . ") gl ON gl.pid = v.patient_id
         LEFT JOIN (" . ncd_last_contact_sql() . ") lc ON lc.pid = v.patient_id
         LEFT JOIN (" . ncd_enrolment_sql() . ") enr2 ON enr2.pid = v.patient_id
         LEFT JOIN (" . ncd_enrolment_display_sql() . ") enrdisp ON enrdisp.pid = v.patient_id
         LEFT JOIN (" . ncd_missed_sql() . ") lam ON lam.pid = v.patient_id
         LEFT JOIN (
            SELECT pc.patient_id, GROUP_CONCAT(DISTINCT cc.name ORDER BY cc.name SEPARATOR ', ') AS condition_text
              FROM ncd_patient_conditions pc
              JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
             WHERE pc.status = 'active'
             GROUP BY pc.patient_id
         ) cond ON cond.patient_id = p.id
         LEFT JOIN (
            SELECT patient_id, MAX(fbs_mg_dl) AS fbs_mg_dl, MAX(rbs_mg_dl) AS rbs_mg_dl
              FROM ncd_v_latest_vitals
             GROUP BY patient_id
         ) vlv ON vlv.patient_id = p.id
         " . ($hasMedisoftDx ? ("LEFT JOIN " . MEDISOFT_DB . ".ncd_diagnoses nd ON nd.patient_id = v.patient_id") : "") . "
         " . ncd_condition_display_joins('p.id', 'v.patient_id') . "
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
            $status = px_label_status((string)($r['care_status'] ?? ''), (string)($r['reading_status'] ?? $r['control_status'] ?? ''));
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
                'latest_reading_date' => (string) ($r['latest_reading_date'] ?? ''),
                'missed_appointment_date' => (string) ($r['missed_appointment_date'] ?? ''),
                'days_since_contact' => ($r['days_since_contact'] !== null && $r['days_since_contact'] !== '') ? (int) $r['days_since_contact'] : null,
                'days_since_missed' => ($r['days_since_missed'] !== null && $r['days_since_missed'] !== '') ? (int) $r['days_since_missed'] : null,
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
    fputcsv($out, ['Patient name', 'Phone', 'Condition', 'Facility / District', 'BP', 'BS', 'Status', 'Recent Visit Date', 'Enrollment Date', 'Next Scheduled'], ',', '"', '\\');

    foreach ($rows as $r) {
        $bp = ((int)($r['systolic_bp'] ?? 0) > 0 && (int)($r['diastolic_bp'] ?? 0) > 0)
            ? ((int)$r['systolic_bp'] . '/' . (int)$r['diastolic_bp'])
            : '—';
        $bsRaw = $r['bs_value'];
        $bs = ($bsRaw !== null && $bsRaw !== '' && is_numeric($bsRaw)) ? ((string) ((float) $bsRaw + 0)) : '—';
        $status = px_label_status((string)($r['care_status'] ?? ''), (string)($r['reading_status'] ?? $r['control_status'] ?? ''));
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
            (string) ($r['registered_on'] ?? ''),
            (string) ($r['next_scheduled'] ?? ''),
        ], ',', '"', '\\');
    }
    fclose($out);
    exit;
}, 'patients-export');
