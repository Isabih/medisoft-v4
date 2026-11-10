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
