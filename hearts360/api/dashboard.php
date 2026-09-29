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

    $activeWhere = "COALESCE(pe.care_status, 'active') = 'active'";
    $dxCol = ($hasDx || $hasNcdTypeValues) ? "IFNULL(nd.ncd_diagnoses, '')" : "''";
    $genericNcdExistsExpr = "EXISTS(SELECT 1 FROM " . MEDISOFT_DB . ".ncds n0 WHERE n0.client_id = vnc.patient_id AND COALESCE(n0.deleted,0)=0)";
    $isHtnExpr = ($hasDx || $hasNcdTypeValues)
        ? "($dxCol LIKE '%Hypertension%')"
        : $genericNcdExistsExpr;
    $isDmExpr = ($hasDx || $hasNcdTypeValues)
        ? "($dxCol LIKE '%Diabetes%')"
        : "0";
    $dxWhere = ($hasDx || $hasNcdTypeValues)
        ? "(" . $dxCol . " LIKE '%Hypertension%' OR " . $dxCol . " LIKE '%Diabetes%')"
        : $genericNcdExistsExpr;
    $hasDxTextSource = ($hasDx || $hasNcdTypeValues);

    $today     = new DateTimeImmutable('today');
    $cutoff12  = $today->modify('-12 months')->format('Y-m-d');
    $cutoff6   = $today->modify('-6 months')->format('Y-m-d');
    $cutoff3   = $today->modify('-3 months')->format('Y-m-d');
    $thisMonth = $today->format('Y-m');

    $rows = run_select(
        "SELECT
            vnc.patient_id AS id,
            vnc.gender AS sex,
            $ageExpr AS age,
            $isHtnExpr AS is_htn,
            $isDmExpr AS is_dm,
            
            (SELECT CASE 
                     WHEN vs." . $vvsSysCol . " < 140 AND vs." . $vvsDiaCol . " < 90 THEN 'controlled'
                     WHEN vs." . $vvsSysCol . " IS NOT NULL THEN 'uncontrolled'
                ELSE 'unknown' END
             FROM " . ms_vitals_src() . " vs
             WHERE vs.patient_id = vnc.patient_id
                 ORDER BY vs." . $vvsDateCol . " DESC LIMIT 1) AS htn_control,
             
            (SELECT CASE 
                     WHEN vs." . $vvsGluCol . " < 126 THEN 'controlled'
                     WHEN vs." . $vvsGluCol . " IS NOT NULL THEN 'uncontrolled'
                ELSE 'unknown' END
             FROM " . ms_vitals_src() . " vs
             WHERE vs.patient_id = vnc.patient_id
                 ORDER BY vs." . $vvsDateCol . " DESC LIMIT 1) AS dm_control,

            CASE
                WHEN $daysSinceExpr IS NULL THEN 'active'
                WHEN $daysSinceExpr > 90 THEN 'lost_to_follow_up'
                ELSE 'active'
            END AS care_status,
            
            pe.enrollment_date AS enrollment_date,
            'Unassigned' AS sector,
            vnc." . $vncLastVisitCol . " AS last_visit
        FROM " . MEDISOFT_DB . ".view_ncd_clients vnc
        LEFT JOIN ncd_program_enrollments pe ON pe.patient_id = vnc.patient_id AND pe.program = 'ncd'
        $dxJoin
        WHERE $activeWhere AND $dxWhere"
    );

    $htnRegistered = 0; $htnUnderCare = 0; $htnControlled = 0; $htnUncontrolled = 0;
    $htnNoVisit3 = 0; $htnLtfuLifecycle = 0; $htnNoVisit12 = 0; $htnNewMonth = 0; $htnVisitsMonth = 0;
    $dmRegistered = 0; $dmUnderCare = 0; $dmControlled = 0; $dmUncontrolled = 0; $dmNoVisit3 = 0;
    $dmLtfuLifecycle = 0; $dmNewMonth = 0; $dmVisitsMonth = 0; $dmNoVisit6 = 0;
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
        $hasRecent = $lastVisit !== null && $lastVisit >= $cutoff12;
        $visit3    = $lastVisit !== null && $lastVisit >= $cutoff3;
        $visit6    = $lastVisit !== null && $lastVisit >= $cutoff6;
        $care      = $r['care_status'] ?: 'active';
        $underCare = ($care === 'active') && $hasRecent;
        $enrM      = $r['enrollment_date'] ? substr((string) $r['enrollment_date'], 0, 7) : null;
        $newMonth  = $enrM === $thisMonth;
        $visitMon  = $lastVisit !== null && substr($lastVisit, 0, 7) === $thisMonth;
        $sex       = strtoupper(substr((string) $r['sex'], 0, 1));
        $age       = $r['age'] !== null ? (int) $r['age'] : null;

        if ($isHtn) {
            $htnRegistered++;
            if ($underCare) $htnUnderCare++;
            if ($visit3 && $r['htn_control'] === 'controlled')   $htnControlled++;
            if ($visit3 && $r['htn_control'] === 'uncontrolled') $htnUncontrolled++;
            if (!$visit3)   $htnNoVisit3++;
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
            if ($visit3 && $r['dm_control'] === 'controlled') $dmControlled++;
            if ($visit3 && $r['dm_control'] === 'uncontrolled') $dmUncontrolled++;
            if (!$visit3)   $dmNoVisit3++;
            if (!$visit6)   $dmNoVisit6++;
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

    $overdueSummary = run_select(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM((CASE
                    WHEN vnc." . $vncLastVisitCol . " IS NULL THEN 0
                    ELSE TIMESTAMPDIFF(DAY, DATE(vnc." . $vncLastVisitCol . "), CURDATE()) > 30
                END)), 0) AS over_30d,
                0 AS no_phone
           FROM " . MEDISOFT_DB . ".view_ncd_clients vnc
           LEFT JOIN ncd_program_enrollments pe ON pe.patient_id = vnc.patient_id AND pe.program = 'ncd'
          WHERE COALESCE(pe.care_status, 'active') = 'active'
            AND COALESCE(TIMESTAMPDIFF(DAY, DATE(vnc." . $vncLastVisitCol . "), CURDATE()), 0) > 14"
    )[0] ?? ['total' => 0, 'over_30d' => 0, 'no_phone' => 0];

    $followupReview = 0;

    $overdueRows = run_select(
        "SELECT vnc.patient_id AS patient_code, vnc." . $vncNameCol . " AS full_name, '' AS phone,
                                vnc." . $vncLastVisitCol . " AS last_appt,
                                COALESCE(TIMESTAMPDIFF(DAY, DATE(vnc." . $vncLastVisitCol . "), CURDATE()), 0) AS days_overdue,
                 " . ($hasDxTextSource ? "IFNULL(nd.ncd_diagnoses, 'NCD')" : "'NCD'") . " AS codes,
                'Unassigned' AS sector
           FROM " . MEDISOFT_DB . ".view_ncd_clients vnc
                         LEFT JOIN ncd_program_enrollments pe ON pe.patient_id = vnc.patient_id AND pe.program = 'ncd'
             $dxJoin
                                                WHERE COALESCE(pe.care_status, 'active') = 'active'
                                                    AND COALESCE(TIMESTAMPDIFF(DAY, DATE(vnc." . $vncLastVisitCol . "), CURDATE()), 0) > 14
                        ORDER BY COALESCE(TIMESTAMPDIFF(DAY, DATE(vnc." . $vncLastVisitCol . "), CURDATE()), 0) DESC
          LIMIT 250"
    );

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

                $htnDxFilter = ($hasDxTextSource ? "(IFNULL(nd.ncd_diagnoses, '') LIKE '%Hypertension%')" : $genericNcdExistsExpr);
                $dmDxFilter = ($hasDxTextSource ? "(IFNULL(nd.ncd_diagnoses, '') LIKE '%Diabetes%')" : "0=1");

                $htnOverdue = (int) (run_select(
                 "SELECT COUNT(*) AS n FROM " . MEDISOFT_DB . ".view_ncd_clients vnc
                     LEFT JOIN ncd_program_enrollments pe ON pe.patient_id = vnc.patient_id AND pe.program = 'ncd'
                                         $dxJoin
                    WHERE COALESCE(pe.care_status, 'active') = 'active'
                      AND COALESCE(TIMESTAMPDIFF(DAY, DATE(vnc." . $vncLastVisitCol . "), CURDATE()), 0) > 14
                                                AND " . $htnDxFilter
        )[0]['n'] ?? 0);
        $dmMissed = (int) (run_select(
                 "SELECT COUNT(*) AS n FROM " . MEDISOFT_DB . ".view_ncd_clients vnc
                     LEFT JOIN ncd_program_enrollments pe ON pe.patient_id = vnc.patient_id AND pe.program = 'ncd'
                                         $dxJoin
                    WHERE COALESCE(pe.care_status, 'active') = 'active'
                      AND COALESCE(TIMESTAMPDIFF(DAY, DATE(vnc." . $vncLastVisitCol . "), CURDATE()), 0) > 14
                                                AND " . $dmDxFilter
        )[0]['n'] ?? 0);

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
    /* DELIBERATELY still the hospital-wide Medisoft view, not the NCD snapshot
       (2026-09-05, perf plan step 2). This series has NO patient filter: it
       counts every BP reading in the hospital - maternity, OPD, everyone - as
       an "NCD control" data point. That is almost certainly wrong for an NCD
       dashboard, but it is a number clinicians see, so it is preserved
       byte-for-byte until the user decides. Switching it to ms_vitals_src()
       makes it NCD-only AND removes the last 2 s view scan from this page.
       The two series were measured side by side; see claude/performance-step2.md. */
    $control = run_select(
        'SELECT DATE_FORMAT(vs.' . $vvsDateCol . ', "%Y-%m") AS ym,
                SUM(vs.' . $vvsSysCol . ' < 140 AND vs.' . $vvsDiaCol . ' < 90) AS controlled,
                COUNT(*) AS total
             FROM ' . MEDISOFT_DB . '.view_ncd_vital_signs vs
            WHERE vs.' . $vvsDateCol . ' >= DATE_SUB(DATE_FORMAT(CURDATE(), "%Y-%m-01"), INTERVAL ' . $monthsInt . ' MONTH)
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
                'control_pct'     => $pct($htnControlled, $htnRegistered),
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
                'control_pct'  => $pct($dmControlled, $dmRegistered),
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
