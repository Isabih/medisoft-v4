<?php
require __DIR__ . '/../includes/bootstrap.php';

/* 120s response micro-cache: the dashboard aggregates the whole Medisoft EAV
   per request (~4s). Numbers a couple of minutes old are fine for a dashboard;
   ?fresh=1 bypasses. */
function dash_cache_path(string $key): string
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h360_dash_' . $key . '.json';
}

safe_endpoint(function (): void {
    require_method(['GET']);
    $action = strtolower(trim((string) query_param('action', '')));

    /* Appointments overview tab: open demand (due/overdue) plus what happened in
       the current week. Module appointments are the source of truth (see
       api/appointments.php); Medisoft is only used to fill in patient identity. */
    if ($action === 'appointments_overview') {
        $today = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd = date('Y-m-d', strtotime('sunday this week'));
        $in30 = date('Y-m-d', strtotime('+30 days'));

        /* The unresolved/due logic below uses the register's full contact definition
           (reception check-in, closed encounter, or any reading), but only for the
           patients who actually have an appointment in this overview. Scoping the
           patient list keeps this operational tab fast; the rule itself is unchanged. */
        $apptPids = array_values(array_unique(array_filter(array_map('intval', array_column(run_select(
            "SELECT DISTINCT p.medisoft_patient_id AS pid
               FROM ncd_appointments a
               JOIN ncd_patients p ON p.id = a.patient_id
              WHERE a.status <> 'cancelled'
                AND p.medisoft_patient_id IS NOT NULL
                AND (
                     (a.status IN ('booked','rescheduled') AND a.appointment_date <= :in30p)
                     OR (a.appointment_date BETWEEN :week_startp AND :week_endp)
                )",
            ['in30p' => $in30, 'week_startp' => $weekStart, 'week_endp' => $weekEnd]
        ), 'pid')))));
        $apptPidIn = $apptPids ? implode(',', $apptPids) : '0';
        $lastContactScoped = "SELECT pid, last_contact FROM (" . ncd_last_contact_sql() . ") lc_all WHERE lc_all.pid IN ($apptPidIn)";
        $counts = run_select(
            "SELECT
                SUM(a.status IN ('booked','rescheduled') AND NOT (lc.last_contact IS NOT NULL AND lc.last_contact >= a.appointment_date) AND a.appointment_date = :today1) AS due_today,
                SUM(a.status IN ('booked','rescheduled') AND NOT (lc.last_contact IS NOT NULL AND lc.last_contact >= a.appointment_date) AND a.appointment_date BETWEEN :today2 AND :week_end1) AS due_this_week,
                SUM(a.status IN ('booked','rescheduled') AND NOT (lc.last_contact IS NOT NULL AND lc.last_contact >= a.appointment_date) AND a.appointment_date < :today3) AS overdue_open,
                SUM((a.status = 'arrived' OR lc.last_contact = a.appointment_date) AND a.appointment_date = :today4) AS arrived_today,
                SUM(a.status = 'completed' AND a.appointment_date BETWEEN :week_start1 AND :week_end2) AS completed_this_week,
                SUM(a.status = 'missed' AND NOT (lc.last_contact IS NOT NULL AND lc.last_contact >= a.appointment_date) AND a.appointment_date BETWEEN :week_start2 AND :week_end3) AS missed_this_week,
                SUM(a.status IN ('booked','rescheduled') AND NOT (lc.last_contact IS NOT NULL AND lc.last_contact >= a.appointment_date) AND a.appointment_date BETWEEN :today5 AND :in30b) AS upcoming_30d
             FROM ncd_appointments a
             LEFT JOIN ncd_patients p ON p.id = a.patient_id
             LEFT JOIN (" . $lastContactScoped . ") lc ON lc.pid = p.medisoft_patient_id
             WHERE a.status <> 'cancelled'",
            [
                'today1' => $today, 'today2' => $today, 'today3' => $today, 'today4' => $today, 'today5' => $today,
                'week_start1' => $weekStart, 'week_start2' => $weekStart,
                'week_end1' => $weekEnd, 'week_end2' => $weekEnd, 'week_end3' => $weekEnd,
                'in30b' => $in30,
            ]
        );

        $rows = run_select(
            "SELECT a.id,
                    a.appointment_date,
                    COALESCE(a.appointment_time, '08:00:00') AS appointment_time,
                    a.visit_type,
                    a.status,
                    a.reason,
                    DATEDIFF(CURDATE(), a.appointment_date) AS days_overdue,
                    (lc.last_contact IS NOT NULL AND lc.last_contact = a.appointment_date) AS served_same_day,
                    (lc.last_contact IS NOT NULL AND lc.last_contact >= a.appointment_date) AS contacted_since,
                    lc.last_contact,
                    p.id AS patient_id,
                    COALESCE(p.patient_code, CONCAT('MS-', p.medisoft_patient_id)) AS patient_code,
                    p.medisoft_patient_id,
                    COALESCE(NULLIF(TRIM(p.full_name), ''), NULLIF(TRIM(mp.beneficiary), ''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), ''), CONCAT('MS-', p.medisoft_patient_id)) AS patient_name,
                    COALESCE(NULLIF(TRIM(p.phone), ''), NULLIF(TRIM(mp.tel), ''), '') AS phone,
                    COALESCE(cond.conditions_text, '') AS conditions_text
             FROM ncd_appointments a
             LEFT JOIN ncd_patients p ON p.id = a.patient_id
             LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = p.medisoft_patient_id
             LEFT JOIN (" . $lastContactScoped . ") lc ON lc.pid = p.medisoft_patient_id
             LEFT JOIN (
                SELECT pc.patient_id, GROUP_CONCAT(DISTINCT cc.name ORDER BY cc.name SEPARATOR ', ') AS conditions_text
                  FROM ncd_patient_conditions pc
                  JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
                 WHERE pc.status = 'active'
                 GROUP BY pc.patient_id
             ) cond ON cond.patient_id = p.id
             WHERE a.status <> 'cancelled'
               AND (
                    (a.status IN ('booked','rescheduled') AND a.appointment_date <= :in30)
                    OR (a.appointment_date BETWEEN :week_start AND :week_end)
               )
             ORDER BY a.appointment_date ASC, a.appointment_time ASC, patient_name ASC
             LIMIT 500",
            ['in30' => $in30, 'week_start' => $weekStart, 'week_end' => $weekEnd]
        );

        json_response(['ok' => true, 'data' => [
            'today' => $today,
            'week_start' => $weekStart,
            'week_end' => $weekEnd,
            'summary' => array_map(static fn($v) => (int) $v, $counts[0] ?? []),
            'rows' => $rows,
        ]]);
    }

    /* Client movement tab: entries into the NCD program and explicit exits from it.
       Enrolment is the module enrollment_date; an exit is only counted when exited_at
       was stamped (automatic LTFU status is a care state, not an exit event). */
    if ($action === 'client_movement') {
        $months = max(3, min(24, (int) query_param('months', '12')));
        $monthStart = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));

        $summary = run_select(
            "SELECT
                SUM(enrollment_date = CURDATE()) AS enrolled_today,
                SUM(enrollment_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)) AS enrolled_this_week,
                SUM(DATE_FORMAT(enrollment_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')) AS enrolled_this_month,
                SUM(enrollment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)) AS enrolled_12m,
                SUM(exited_at IS NOT NULL AND DATE(exited_at) = CURDATE()) AS exited_today,
                SUM(exited_at IS NOT NULL AND DATE(exited_at) >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)) AS exited_this_week,
                SUM(exited_at IS NOT NULL AND DATE_FORMAT(exited_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')) AS exited_this_month,
                SUM(exited_at IS NOT NULL AND exited_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)) AS exited_12m,
                SUM(care_status = 'active' AND exited_at IS NULL) AS active_current,
                SUM(care_status = 'transferred') AS transferred_current,
                SUM(care_status = 'deceased') AS deceased_current,
                SUM(exited_at IS NOT NULL) AS exited_total
             FROM ncd_program_enrollments
             WHERE program = 'ncd'"
        );

        $monthly = run_select(
            "SELECT x.ym,
                    SUM(x.movement_type = 'enrolled') AS enrolled,
                    SUM(x.movement_type = 'exited') AS exited
             FROM (
                SELECT DATE_FORMAT(enrollment_date, '%Y-%m') AS ym, 'enrolled' AS movement_type
                  FROM ncd_program_enrollments
                 WHERE program = 'ncd' AND enrollment_date >= :month_start1
                UNION ALL
                SELECT DATE_FORMAT(exited_at, '%Y-%m') AS ym, 'exited' AS movement_type
                  FROM ncd_program_enrollments
                 WHERE program = 'ncd' AND exited_at IS NOT NULL AND exited_at >= :month_start2
             ) x
             GROUP BY x.ym
             ORDER BY x.ym",
            ['month_start1' => $monthStart, 'month_start2' => $monthStart]
        );

        $personSelect = "COALESCE(NULLIF(TRIM(p.full_name), ''), NULLIF(TRIM(mp.beneficiary), ''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), ''), CONCAT('MS-', p.medisoft_patient_id))";
        $enrollEvents = run_select(
            "SELECT 'enrolled' AS movement_type,
                    pe.enrollment_date AS movement_date,
                    'Enrolled in NCD program' AS movement_reason,
                    CASE WHEN pe.exited_at IS NOT NULL THEN 'exited' ELSE pe.care_status END AS current_status,
                    p.id AS patient_id,
                    COALESCE(p.patient_code, CONCAT('MS-', p.medisoft_patient_id)) AS patient_code,
                    p.medisoft_patient_id,
                    $personSelect AS patient_name,
                    COALESCE(NULLIF(TRIM(p.phone), ''), NULLIF(TRIM(mp.tel), ''), '') AS phone
               FROM ncd_program_enrollments pe
               LEFT JOIN ncd_patients p ON p.id = pe.patient_id
               LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = p.medisoft_patient_id
              WHERE pe.program = 'ncd' AND pe.enrollment_date IS NOT NULL"
        );
        $exitEvents = run_select(
            "SELECT 'exited' AS movement_type,
                    DATE(pe.exited_at) AS movement_date,
                    COALESCE(NULLIF(TRIM(pe.exit_reason), ''), pe.care_status, 'Exited') AS movement_reason,
                    CASE WHEN pe.exited_at IS NOT NULL THEN 'exited' ELSE pe.care_status END AS current_status,
                    p.id AS patient_id,
                    COALESCE(p.patient_code, CONCAT('MS-', p.medisoft_patient_id)) AS patient_code,
                    p.medisoft_patient_id,
                    $personSelect AS patient_name,
                    COALESCE(NULLIF(TRIM(p.phone), ''), NULLIF(TRIM(mp.tel), ''), '') AS phone
               FROM ncd_program_enrollments pe
               LEFT JOIN ncd_patients p ON p.id = pe.patient_id
               LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = p.medisoft_patient_id
              WHERE pe.program = 'ncd' AND pe.exited_at IS NOT NULL"
        );
        $events = array_merge($enrollEvents, $exitEvents);
        usort($events, static function (array $a, array $b): int {
            $cmp = strcmp((string) ($b['movement_date'] ?? ''), (string) ($a['movement_date'] ?? ''));
            return $cmp !== 0 ? $cmp : strcasecmp((string) ($a['patient_name'] ?? ''), (string) ($b['patient_name'] ?? ''));
        });
        $events = array_slice($events, 0, 150);

        json_response(['ok' => true, 'data' => [
            'today' => date('Y-m-d'),
            'months' => $months,
            'summary' => array_map(static fn($v) => (int) $v, $summary[0] ?? []),
            'monthly' => $monthly,
            'events' => $events,
        ]]);
    }
    $months = max(1, min(36, (int) (query_param('months', '12'))));

    $cacheKey = md5('dashboard|' . $months);
    $cacheFile = dash_cache_path($cacheKey);
    if (query_param('fresh') !== '1' && is_file($cacheFile) && (time() - (int) @filemtime($cacheFile)) < 120) {
        $cached = json_decode((string) @file_get_contents($cacheFile), true);
        if (is_array($cached)) { header('X-H360-Cache: hit'); json_response($cached); }
    }

    // Ubuntu deployments often have schema variants. Detect columns at runtime.
    $vncCols = run_select(
        "SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'view_ncd_clients'",
        ['db' => MEDISOFT_DB]
    );
    $vncColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vncCols)));
    $vncNameCol = isset($vncColSet['patient_name']) ? 'patient_name' : (isset($vncColSet['name']) ? 'name' : null);
    $vncPhoneCol = isset($vncColSet['phone']) ? 'phone' : (isset($vncColSet['tel']) ? 'tel' : null);
    $vncLastVisitCol = isset($vncColSet['last_ncd_visit']) ? 'last_ncd_visit' : (isset($vncColSet['last_visit_date']) ? 'last_visit_date' : (isset($vncColSet['last_visit']) ? 'last_visit' : 'last_ncd_visit'));
    $vncFirstVisitCol = isset($vncColSet['first_ncd_visit']) ? 'first_ncd_visit' : (isset($vncColSet['first_visit_date']) ? 'first_visit_date' : null);

    $daysSinceExpr = "CASE
        WHEN vnc." . $vncLastVisitCol . " IS NULL THEN NULL
        ELSE TIMESTAMPDIFF(DAY, DATE(vnc." . $vncLastVisitCol . "), CURDATE())
    END";
    $hasDobCol = isset($vncColSet['date_of_birth']);
    $dobExpr = $hasDobCol ? 'vnc.date_of_birth' : "NULL";

    $ageExpr = "CASE
        WHEN " . $dobExpr . " REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
            THEN TIMESTAMPDIFF(YEAR, " . $dobExpr . ", CURDATE())
        ELSE NULL
    END";

    $vvsCols = ms_vitals_cols_rows() /* snapshot-aware, see includes/ms_vitals.php */;
    $vvsColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vvsCols)));
    $vvsDateCol = isset($vvsColSet['visit_date']) ? 'visit_date' : (isset($vvsColSet['date']) ? 'date' : (isset($vvsColSet['measured_date']) ? 'measured_date' : 'visit_date'));
    $vvsSysCol = isset($vvsColSet['systolic_bp']) ? 'systolic_bp' : (isset($vvsColSet['systolic']) ? 'systolic' : 'systolic_bp');
    $vvsDiaCol = isset($vvsColSet['diastolic_bp']) ? 'diastolic_bp' : (isset($vvsColSet['diastolic']) ? 'diastolic' : 'diastolic_bp');
    $vvsGluCol = isset($vvsColSet['blood_glucose']) ? 'blood_glucose' : (isset($vvsColSet['blood_sugar']) ? 'blood_sugar' : 'blood_glucose');

    $dxMeta = run_select(
        "SELECT COUNT(*) AS n
           FROM information_schema.columns
          WHERE table_schema = :db
            AND table_name = 'ncd_diagnoses'
            AND column_name = 'ncd_diagnoses'",
        ['db' => MEDISOFT_DB]
    );
    $hasDx = ((int) ($dxMeta[0]['n'] ?? 0)) > 0;

    $ncdsTypeMeta = run_select(
        "SELECT COUNT(*) AS n
           FROM information_schema.columns
          WHERE table_schema = :db
            AND table_name = 'ncds'
            AND column_name = 'type'",
        ['db' => MEDISOFT_DB]
    );
    $hasNcdTypeCol = ((int) ($ncdsTypeMeta[0]['n'] ?? 0)) > 0;
    $hasNcdTypeValues = false;
    if (!$hasDx && $hasNcdTypeCol) {
        $typeCount = run_select(
            "SELECT COUNT(*) AS n FROM " . MEDISOFT_DB . ".ncds WHERE COALESCE(deleted,0)=0 AND type IS NOT NULL AND TRIM(type) <> ''"
        );
        $hasNcdTypeValues = ((int) ($typeCount[0]['n'] ?? 0)) > 0;
    }

    if ($hasDx) {
        $dxJoin = "LEFT JOIN " . MEDISOFT_DB . ".ncd_diagnoses nd ON nd.patient_id = vnc.patient_id";
    } elseif ($hasNcdTypeValues) {
        $dxJoin = "LEFT JOIN (
                        SELECT client_id AS patient_id, GROUP_CONCAT(DISTINCT type ORDER BY type SEPARATOR ', ') AS ncd_diagnoses
                        FROM " . MEDISOFT_DB . ".ncds
                        WHERE COALESCE(deleted,0)=0 AND type IS NOT NULL AND TRIM(type) <> ''
                        GROUP BY client_id
                    ) nd ON nd.patient_id = vnc.patient_id";
    } else {
        $dxJoin = '';
    }

    /* ONE RULE SET (2026-09-30, includes/cohort_rules.php). One row per patient of the
       union of the register (view_ncd_clients) and the HTN / DM cohorts; every column
       comes from the shared helpers, so the Diabetes and Overdue tabs agree with the
       HTN facility dashboard and the Patients register. */
    ncd_materialise_readings();
    $today     = new DateTimeImmutable('today');
    $cutoff12  = $today->modify('-12 months')->format('Y-m-d');
    $cutoff6   = $today->modify('-6 months')->format('Y-m-d');
    $cutoff3   = $today->modify('-3 months')->format('Y-m-d');
    $thisMonth = $today->format('Y-m');
    $careExpr = ncd_care_status_expr('pe.care_status', 'lc.last_contact');
    $bpStatus = ncd_reading_status_expr('enr2.enrolled_on', 'lr.measured_at', 'lr.systolic_bp', 'lr.diastolic_bp', 'lr.blood_glucose', true);
    $rows = run_select(
        "SELECT
            u.pid AS id,
            vnc.gender AS sex,
            $ageExpr AS age,
            (ch.pid IS NOT NULL) AS is_htn,
            (cd.pid IS NOT NULL) AS is_dm,
            ($bpStatus) AS bp_status,
            CASE WHEN ($bpStatus) IN ('controlled','uncontrolled') THEN ($bpStatus) ELSE 'unknown' END AS htn_control,
            (" . ncd_reading_status_expr('enr2.enrolled_on', 'gl.dt', 'lr.systolic_bp', 'lr.diastolic_bp', 'gl.glu', 'glucose') . ") AS dm_status,
            gl.dt AS glucose_at,
            ($careExpr) AS care_status,
            enr2.enrolled_on AS enrollment_date,
            'Unassigned' AS sector,
            lc.last_contact AS last_visit,
            lr.measured_at AS last_reading,
            (ms.pid IS NOT NULL) AS has_missed
        FROM (SELECT patient_id AS pid FROM " . MEDISOFT_DB . ".view_ncd_clients GROUP BY patient_id
              UNION SELECT pid FROM (" . ncd_cohort_sql('htn') . ") c1
              UNION SELECT pid FROM (" . ncd_cohort_sql('dm') . ") c2) u
        LEFT JOIN (SELECT patient_id, MAX(gender) AS gender" . ($hasDobCol ? ", MAX(date_of_birth) AS date_of_birth" : "") . " FROM " . MEDISOFT_DB . ".view_ncd_clients GROUP BY patient_id) vnc ON vnc.patient_id = u.pid
        LEFT JOIN (" . ncd_cohort_sql('htn') . ") ch ON ch.pid = u.pid
        LEFT JOIN (" . ncd_cohort_sql('dm') . ") cd ON cd.pid = u.pid
        LEFT JOIN ncd_patients p ON p.medisoft_patient_id = u.pid
        LEFT JOIN ncd_program_enrollments pe ON pe.patient_id = p.id AND pe.program = 'ncd'
        LEFT JOIN (" . ncd_last_contact_sql() . ") lc ON lc.pid = u.pid
        LEFT JOIN (" . ncd_latest_reading_sql() . ") lr ON lr.pid = u.pid
        LEFT JOIN (" . ncd_enrolment_sql() . ") enr2 ON enr2.pid = u.pid
        LEFT JOIN (" . ncd_latest_glucose_sql() . ") gl ON gl.pid = u.pid
        LEFT JOIN (" . ncd_missed_sql() . ") ms ON ms.pid = u.pid
        WHERE (ch.pid IS NOT NULL OR cd.pid IS NOT NULL)
          AND ($careExpr) NOT IN ('transferred','deceased')"
    );

    $htnRegistered = 0; $htnUnderCare = 0; $htnControlled = 0; $htnUncontrolled = 0;
    $htnNoVisit3 = 0; $htnLtfuLifecycle = 0; $htnNoVisit12 = 0; $htnNewMonth = 0; $htnVisitsMonth = 0;
    $dmRegistered = 0; $dmUnderCare = 0; $dmControlled = 0; $dmUncontrolled = 0; $dmNoVisit3 = 0;
    $dmLtfuLifecycle = 0; $dmNewMonth = 0; $dmVisitsMonth = 0; $dmNoVisit6 = 0; $dmMissedShared = 0; $dmNew3 = 0; $htnNew3 = 0;
    $como = [
        'htn_only' => ['registered' => 0, 'under_care' => 0],
        'dm_only'  => ['registered' => 0, 'under_care' => 0],
        'both'     => ['registered' => 0, 'under_care' => 0],
    ];
    $ageBands = ['18-39' => ['F' => 0, 'M' => 0], '40-49' => ['F' => 0, 'M' => 0],
                 '50-59' => ['F' => 0, 'M' => 0], '60-69' => ['F' => 0, 'M' => 0],
                 '70+'   => ['F' => 0, 'M' => 0]];
    $sectors = [];

    foreach ($rows as $r) {
        $isHtn = ((int) $r['is_htn']) === 1;
        $isDm  = ((int) $r['is_dm']) === 1;
        $lastVisit = $r['last_visit'] ? substr((string) $r['last_visit'], 0, 10) : null;
        $lastRead  = $r['last_reading'] ? substr((string) $r['last_reading'], 0, 10) : null;
        $hasRecent = $lastVisit !== null && $lastVisit >= $cutoff12;
        $visit3    = $lastRead !== null && $lastRead >= $cutoff3;      /* reading in 3 months, like the facility dashboard */
        $visit6    = $lastVisit !== null && $lastVisit >= $cutoff6;
        $care      = $r['care_status'] ?: 'active';
        $underCare = ($care === 'active');
        $enrM      = $r['enrollment_date'] ? substr((string) $r['enrollment_date'], 0, 7) : null;
        $newMonth  = $enrM === $thisMonth;
        $visitMon  = $lastVisit !== null && substr($lastVisit, 0, 7) === $thisMonth;
        $sex       = strtoupper(substr((string) $r['sex'], 0, 1));
        $age       = $r['age'] !== null ? (int) $r['age'] : null;

        if ($isHtn) {
            $htnRegistered++;
            if ($underCare) $htnUnderCare++;
            if ($underCare && $r['bp_status'] === 'new') $htnNew3++;
            if ($r['bp_status'] === 'controlled')   $htnControlled++;
            if ($r['bp_status'] === 'uncontrolled') $htnUncontrolled++;
            if ($r['bp_status'] === 'no_recent_reading') $htnNoVisit3++;
            if (!$hasRecent) $htnNoVisit12++;
            if ($care === 'lost_to_follow_up') $htnLtfuLifecycle++;
            if ($newMonth)  $htnNewMonth++;
            if ($visitMon)  $htnVisitsMonth++;

            if ($underCare) {
                if ($age !== null && ($sex === 'F' || $sex === 'M')) {
                    $band = $age < 40 ? '18-39' : ($age < 50 ? '40-49' : ($age < 60 ? '50-59' : ($age < 70 ? '60-69' : '70+')));
                    $ageBands[$band][$sex]++;
                }
                $secName = $r['sector'] !== null && $r['sector'] !== '' ? $r['sector'] : 'Unassigned';
                if (!isset($sectors[$secName])) {
                    $sectors[$secName] = ['under_care' => 0, 'controlled' => 0, 'uncontrolled' => 0, 'no_visit' => 0];
                }
                $sectors[$secName]['under_care']++;
                if ($visit3 && $r['htn_control'] === 'controlled')   $sectors[$secName]['controlled']++;
                if ($visit3 && $r['htn_control'] === 'uncontrolled') $sectors[$secName]['uncontrolled']++;
                if (!$visit3) $sectors[$secName]['no_visit']++;
            }
        }
        if ($isDm) {
            $dmRegistered++;
            if ($underCare) $dmUnderCare++;
            if ($underCare && $r['dm_status'] === 'new') $dmNew3++;
            if ($underCare && $r['dm_status'] === 'controlled') $dmControlled++;
            if ($underCare && $r['dm_status'] === 'uncontrolled') $dmUncontrolled++;
            if ($underCare && $r['dm_status'] === 'no_recent_reading') $dmNoVisit3++;
            if ($underCare && !empty($r['has_missed'])) $dmMissedShared++;
            if ($underCare && !$visit6) $dmNoVisit6++;
            if ($care === 'lost_to_follow_up') $dmLtfuLifecycle++;
            if ($newMonth)  $dmNewMonth++;
            if ($visitMon)  $dmVisitsMonth++;
        }

        $bucket = $isHtn && $isDm ? 'both' : ($isHtn ? 'htn_only' : 'dm_only');
        $como[$bucket]['registered']++;
        if ($underCare) $como[$bucket]['under_care']++;
    }

    $sectorList = [];
    foreach ($sectors as $name => $s) {
        $uc = $s['under_care'];
        $sectorList[] = [
            'sector'         => $name,
            'under_care'     => $uc,
            'controlled'     => $s['controlled'],
            'controlled_pct' => $uc ? round($s['controlled'] / $uc * 100) : 0,
            'uncontrolled'   => $s['uncontrolled'],
            'uncontrolled_pct' => $uc ? round($s['uncontrolled'] / $uc * 100) : 0,
            'no_visit'       => $s['no_visit'],
            'no_visit_pct'   => $uc ? round($s['no_visit'] / $uc * 100) : 0,
        ];
    }
    usort($sectorList, fn ($a, $b) => $b['under_care'] <=> $a['under_care']);

    $ageSex = [];
    foreach ($ageBands as $band => $g) {
        $ageSex[] = ['group' => $band, 'female' => $g['F'], 'male' => $g['M'], 'total' => $g['F'] + $g['M']];
    }

    $pct = fn (int $n, int $d): int => $d > 0 ? (int) round($n / $d * 100) : 0;

    /* Overdue tab = the shared missed-appointment rule (ncd_missed_sql): module bookings in
       the last 3 months that passed with no visit that day - the same list the register's
       "Missed appointment" card and the follow-up queue show. */
    $overdueRows = run_select(
        "SELECT m.pid AS patient_code,
                COALESCE(NULLIF(TRIM(p.full_name), ''), CONCAT('MS-', m.pid)) AS full_name,
                COALESCE(p.phone, '') AS phone,
                m.missed_date AS last_appt,
                DATEDIFF(CURDATE(), m.missed_date) AS days_overdue,
                COALESCE((SELECT GROUP_CONCAT(DISTINCT cc.name ORDER BY cc.name SEPARATOR ', ') FROM ncd_patient_conditions pc JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id WHERE pc.patient_id = p.id AND pc.status = 'active'), 'NCD') AS codes,
                'Unassigned' AS sector
           FROM (" . ncd_missed_sql() . ") m
           JOIN ncd_patients p ON p.id = m.patient_id
           LEFT JOIN ncd_program_enrollments pe ON pe.patient_id = p.id AND pe.program = 'ncd'
          WHERE COALESCE(pe.care_status, 'active') NOT IN ('transferred','deceased')
          ORDER BY days_overdue DESC"
    );
    $overdueSummary = ['total' => count($overdueRows), 'over_30d' => 0, 'no_phone' => 0];
    foreach ($overdueRows as $r) { if ((int) $r['days_overdue'] > 30) { $overdueSummary['over_30d']++; } if ($r['phone'] === '') { $overdueSummary['no_phone']++; } }
    $overdueRows = array_slice($overdueRows, 0, 250);   /* the list is capped, the counts are not */
    $followupReview = 0;

    $progLabel = function (?string $codes): string {
        $set = array_filter(array_map('trim', explode(',', (string) $codes)));
        $htn = false;
        $dm = false;
        foreach ($set as $c) {
            if (stripos($c, 'Hypertension') !== false) $htn = true;
            if (stripos($c, 'Diabetes') !== false) $dm = true;
        }
        if ($htn && $dm) return 'HTN + DM';
        if ($htn) return 'HTN';
        if ($dm)  return 'Diabetes';
        return $set ? strtoupper(implode(' + ', $set)) : 'NCD';
    };
    $overdueList = array_map(function ($r) use ($progLabel) {
        $days = (int) $r['days_overdue'];
        if ($days > 30)      { $statusKey = 'danger';  $statusLabel = 'High risk'; }
        elseif ($days > 14)  { $statusKey = 'warn';    $statusLabel = 'Call patient'; }
        else                 { $statusKey = 'neutral'; $statusLabel = 'Pending call'; }
        return [
            'patient_code' => $r['patient_code'],
            'full_name'    => $r['full_name'],
            'program'      => $progLabel($r['codes']),
            'sector'       => $r['sector'] ?: '—',
            'phone'        => $r['phone'] ?: '—',
            'last_visit'   => $r['last_appt'],
            'days_overdue' => $days,
            'status_key'   => $statusKey,
            'status_label' => $statusLabel,
        ];
    }, $overdueRows);

    $htnOverdue = 0; foreach ($rows as $r) { if ((int) $r['is_htn'] === 1 && $r['care_status'] === 'active' && !empty($r['has_missed'])) { $htnOverdue++; } }
    $dmMissed = $dmMissedShared;

    $dmTx = ['on_insulin' => 0, 'on_oral' => 0];
    $dmNoHba1c6 = 0;
    $dmMissedRefill = $dmMissed;

    $monthsInt = (int) $months;
    $enroll = run_select(
        'SELECT DATE_FORMAT(pe.enrollment_date, "%Y-%m") AS ym, COUNT(*) AS total
           FROM ncd_program_enrollments pe
          WHERE pe.program = "ncd"
            AND pe.enrollment_date >= DATE_SUB(DATE_FORMAT(CURDATE(), "%Y-%m-01"), INTERVAL ' . $monthsInt . ' MONTH)
          GROUP BY ym ORDER BY ym'
    );
    /* Monthly control rate over the HTN cohort's own readings (shared rule set):
       share of patient-days with BP < 140/90. Until 2026-09-30 this counted every
       BP reading in the hospital (maternity, OPD...) - not an NCD figure. */
    $control = run_select(
        'SELECT DATE_FORMAT(r.dt, "%Y-%m") AS ym,
                SUM(r.sys < 140 AND r.dia < 90) AS controlled,
                COUNT(*) AS total
           FROM (' . ncd_readings_sql() . ') r
           JOIN (' . ncd_cohort_sql('htn') . ') h ON h.pid = r.pid
          WHERE r.sys IS NOT NULL AND r.dia IS NOT NULL
            AND r.dt >= DATE_SUB(DATE_FORMAT(CURDATE(), "%Y-%m-01"), INTERVAL ' . $monthsInt . ' MONTH)
          GROUP BY ym ORDER BY ym'
    );

    $controlSeries = array_map(function ($r) {
        $t = (int) $r['total'];
        return ['ym' => $r['ym'], 'controlled' => (int) $r['controlled'], 'total' => $t,
                'pct' => $t > 0 ? (int) round($r['controlled'] / $t * 100) : 0];
    }, $control);
    $controlDelta = null;
    $n = count($controlSeries);
    if ($n >= 2) { $controlDelta = $controlSeries[$n - 1]['pct'] - $controlSeries[$n - 2]['pct']; }

    $totals = [
        'appts_today' => 0,
        'missed_open' => 0,
        'open_followups' => 0
    ];

    $payload = ['ok' => true, 'data' => [
        'updated_at' => $today->format('Y-m-d'),
        'htn' => [
            'kpis' => [
                'enrolled'        => $htnUnderCare,
                'enrolled_new'    => $htnNewMonth,
                'enrolled_dm'     => $dmRegistered,
                'control_pct'     => $pct($htnControlled, max(0, $htnUnderCare - $htnNew3)),   /* of under care, enrolled > 3 months - the register's denominator */
                'control_delta'   => $controlDelta,
                'missed'          => $htnNoVisit3,
                'missed_pct'      => $pct($htnNoVisit3, $htnRegistered),
                'ltfu'            => $htnLtfuLifecycle,
                'ltfu_pct'        => $pct($htnLtfuLifecycle, $htnRegistered),
                'visits_month'    => $htnVisitsMonth,
            ],
            'protected'  => $htnControlled,
            'cascade'    => [
                'registered'     => $htnRegistered,
                'under_care'     => $htnUnderCare,
                'under_care_pct' => $pct($htnUnderCare, $htnRegistered),
                'controlled'     => $htnControlled,
                'controlled_pct' => $pct($htnControlled, $htnRegistered),
            ],
            'outcomes'   => [
                'controlled'       => $htnControlled,
                'controlled_pct'   => $pct($htnControlled, $htnRegistered),
                'uncontrolled'     => $htnUncontrolled,
                'uncontrolled_pct' => $pct($htnUncontrolled, $htnRegistered),
                'no_visit'         => $htnNoVisit3,
                'no_visit_pct'     => $pct($htnNoVisit3, $htnRegistered),
            ],
            'under_care' => ['count' => $htnUnderCare, 'new_month' => $htnNewMonth,
                             'month' => $thisMonth, 'registered' => $htnRegistered],
            'ltfu12'     => ['count' => $htnNoVisit12, 'pct' => $pct($htnNoVisit12, $htnRegistered),
                             'registered' => $htnRegistered],
            'overdue'    => $htnOverdue,
            'comorbidity'=> $como,
            'age_sex'    => $ageSex,
            'sectors'    => $sectorList,
        ],
        'dm' => [
            'kpis' => [
                'enrolled'     => $dmUnderCare,
                'enrolled_new' => $dmNewMonth,
                'under_care'   => $dmUnderCare,
                'under_care_pct' => $pct($dmUnderCare, $dmRegistered),
                'control_pct'  => $pct($dmControlled, max(0, $dmUnderCare - $dmNew3)),   /* of under care, enrolled > 3 months - the register's denominator */
                'assessable'   => max(0, $dmUnderCare - $dmNew3),
                'controlled'   => $dmControlled,
                'uncontrolled' => $dmUncontrolled,
                'no_reading'   => $dmNoVisit3,
                'new'          => $dmNew3,
                'missed'       => $dmMissed,
                'missed_pct'   => $pct($dmMissed, $dmRegistered),
                'ltfu'         => $dmLtfuLifecycle,
                'ltfu_pct'     => $pct($dmLtfuLifecycle, $dmRegistered),
            ],
            'summary' => [
                'on_oral'      => (int) $dmTx['on_oral'],
                'on_insulin'   => (int) $dmTx['on_insulin'],
                'both_htn_dm'  => $como['both']['registered'],
                'visits_month' => $dmVisitsMonth,
            ],
            'care_priorities' => [
                ['count' => $dmNoHba1c6,     'text' => 'have no HbA1c recorded in the last 6 months'],
                ['count' => $dmMissedRefill, 'text' => 'missed their last scheduled medication refill'],
                ['count' => $dmUncontrolled, 'text' => 'are uncontrolled at their latest review'],
                ['count' => $dmNoVisit6,     'text' => 'have no clinic visit in the past 6 months'],
            ],
        ],
        'overdue' => [
            'summary' => [
                'total'           => (int) $overdueSummary['total'],
                'over_30d'        => (int) $overdueSummary['over_30d'],
                'no_phone'        => (int) $overdueSummary['no_phone'],
                'followup_review' => $followupReview,
            ],
            'rows' => $overdueList,
        ],
        'trend' => [
            'months'       => array_map(fn ($r) => $r['ym'], $controlSeries),
            'enrollment'   => $enroll,
            'control_rate' => $controlSeries,
            'control_delta'=> $controlDelta,
        ],
        'totals' => $totals,
    ]];
    @file_put_contents($cacheFile, json_encode($payload), LOCK_EX);
    json_response($payload);
}, 'dashboard');
