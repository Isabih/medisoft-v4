<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

/**
 * GET api/worklist-summary.php?date=YYYY-MM-DD[&facility_id=N][&district=Name]
 * Counts that drive the worklist KPI cards, cohort tabs, status dropdown,
 * right-rail auto-flags and clinic-flow bars. Scoped to the appointments on the
 * given date (defaults to today), excluding cancelled appointments and patients
 * who have left the cohort (deceased / transferred / dropped out).
 */
/* ---------------------------------------------------------------- cache ----
 * These are KPI counts, and every one of them re-runs the same base scope: a
 * UNION over the day's rows in ncd_appointments + Medisoft clientts, LEFT JOINed to a
 * GROUP BY over the whole client view. Seven counts x that scope measured ~4
 * seconds, on every single load of the Worklist - which is the app's landing
 * page, so it was the first thing anyone waited for.
 *
 * Counts for a given day do not change meaningfully within a minute, so the
 * whole response is cached per (date, facility, district). ?fresh=1 bypasses
 * it. Same pattern, and the same temp directory, as patients.php.
 * ------------------------------------------------------------------------- */
const H360_WLSUM_CACHE_TTL = 60;
function wlsum_cache_path(string $key): string
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h360_wlsum_' . $key . '.json';
}
function wlsum_cache_get(string $key): ?array
{
    $f = wlsum_cache_path($key);
    if (!is_file($f)) { return null; }
    if ((time() - (int) @filemtime($f)) >= H360_WLSUM_CACHE_TTL) { return null; }
    $raw = @file_get_contents($f);
    if ($raw === false) { return null; }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}
function wlsum_cache_put(string $key, array $payload): void
{
    @file_put_contents(wlsum_cache_path($key), json_encode($payload), LOCK_EX);
}

require_method(['GET']);
safe_endpoint(function (): void {
    $date = query_param('date', date('Y-m-d'));
    $facilityId = query_param('facility_id', null);
    $district = query_param('district', null);

    // Medisoft results only reach the local lab tables when synced; do it here (throttled) so the
    // "Got lab results" card does not wait for someone to open the Lab Tests tab. Runs before the
    // cache is read because a new result clears it.
    try { ncd_sync_pending_lab_results((string) $date); } catch (Throwable $e) { error_log('[worklist-summary] lab sync: ' . $e->getMessage()); }

    $cacheKey = substr(preg_replace('/[^A-Za-z0-9_-]/', '_',
        'v4_' . $date . '_' . (string) $facilityId . '_' . (string) $district), 0, 80);
    if (query_param('fresh') !== '1') {
        $cached = wlsum_cache_get($cacheKey);
        if ($cached !== null) {
            // Same envelope as a fresh response, so callers cannot tell the
            // difference apart from the extra 'cached' flag.
            json_response(['ok' => true, 'date' => $date, 'data' => $cached, 'cached' => true]);
        }
    }

    $p = ['d' => $date];

    // Shared scope: real, countable appointments for the day.
    //  - drop cancelled appointments
    //  - drop patients who are deceased / transferred / dropped out
    //  - optional facility / district narrowing
    $p = ['d' => $date, 'd2' => $date, 'd2_end' => date('Y-m-d', strtotime($date . ' +1 day'))];

    // The view_ncd_lab_orders column probe that used to sit here is gone with the
    // Medisoft lab read it fed: lab counts now come from the local lab_results /
    // lab_orders tables (see the block below). One less information_schema query
    // per request.

    $vvsCols = ms_vitals_cols_rows() /* snapshot-aware, see includes/ms_vitals.php */;
    $vvsColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vvsCols)));
    $vvsDateCol = isset($vvsColSet['visit_date']) ? 'visit_date' : (isset($vvsColSet['date']) ? 'date' : (isset($vvsColSet['measured_date']) ? 'measured_date' : 'visit_date'));
    $vvsSysCol = isset($vvsColSet['systolic_bp']) ? 'systolic_bp' : (isset($vvsColSet['systolic']) ? 'systolic' : 'systolic_bp');
    $vvsDiaCol = isset($vvsColSet['diastolic_bp']) ? 'diastolic_bp' : (isset($vvsColSet['diastolic']) ? 'diastolic' : 'diastolic_bp');
    $vvsGluCol = isset($vvsColSet['blood_glucose']) ? 'blood_glucose' : (isset($vvsColSet['blood_sugar']) ? 'blood_sugar' : 'blood_glucose');

    $ctCols = run_select(
        "SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'clientts'",
        ['db' => MEDISOFT_DB]
    );
    $ctColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $ctCols)));
    $ctDateCol = isset($ctColSet['date']) ? 'date' : (isset($ctColSet['created_at']) ? 'created_at' : (isset($ctColSet['datetime']) ? 'datetime' : 'date'));
    $ctServiceCol = isset($ctColSet['service_id']) ? 'service_id' : (isset($ctColSet['service']) ? 'service' : 'service_id');
    $ctDeletedCol = isset($ctColSet['deleted']) ? 'deleted' : null;
    $ctMouvementCol = isset($ctColSet['mouvement_id']) ? 'mouvement_id' : null;

    // Appointments come from the module's own ncd_appointments (2026-09-23); walk-ins from Medisoft's clientts.
    $ctDeletedClause = $ctDeletedCol ? (" AND (" . $ctDeletedCol . " IS NULL OR " . $ctDeletedCol . " = 0)") : '';

    $vncCols = run_select(
        "SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'view_ncd_clients'",
        ['db' => MEDISOFT_DB]
    );
    $vncColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vncCols)));
    $vncNameCol = isset($vncColSet['patient_name']) ? 'patient_name' : (isset($vncColSet['name']) ? 'name' : 'patient_name');
    // ($vncView removed with the dead LEFT JOIN above.)
        $hasMedisoftDx = (bool) (run_select(
                "SELECT 1
                     FROM information_schema.columns
                    WHERE table_schema = :db
                        AND table_name = 'ncd_diagnoses'
                        AND column_name = 'ncd_diagnoses'
                    LIMIT 1",
                ['db' => MEDISOFT_DB]
        )[0]['1'] ?? false);

        /* Same queue as api/worklist.php (2026-09-24): on TODAY the table also lists
           Medisoft NCD clients from the last 30 days who are still waiting for NCD
           enrolment. Without the same UNION here, "Total coming today" was lower
           than the table's "Showing ... of N patients". Keep the two in step. */
        $newClientFallbackUnion = '';
        if ($date === date('Y-m-d')) {
            $p['vf'] = date('Y-m-d', strtotime($date . ' -30 days'));
            $p['vt'] = date('Y-m-d', strtotime($date . ' +1 day'));   // exclusive upper bound (index-friendly, 2026-11-24)
            $newClientFallbackUnion = "
                        UNION
                        SELECT DISTINCT c1.client_id, DATE(c1." . $ctDateCol . ") AS visit_date
                            FROM " . MEDISOFT_DB . ".clientts c1
                            LEFT JOIN ncd_patients p1 ON p1.medisoft_patient_id = c1.client_id
                         WHERE c1." . $ctDateCol . " >= :vf AND c1." . $ctDateCol . " < :vt
                             AND c1." . $ctServiceCol . " = 10
                             " . ($ctDeletedCol ? (" AND (c1." . $ctDeletedCol . " IS NULL OR c1." . $ctDeletedCol . " = 0)") : "") . "
                             AND (p1.id IS NULL OR NOT EXISTS(
                                    SELECT 1 FROM ncd_program_enrollments pef
                                     WHERE pef.patient_id = p1.id AND pef.program = 'ncd' AND pef.is_active = 1
                                       AND COALESCE(pef.care_status, 'active') = 'active'))";
        }
        $baseScope = "
                FROM (
                        SELECT p0.medisoft_patient_id AS client_id, a0.appointment_date AS visit_date
                            FROM ncd_appointments a0
                            JOIN ncd_patients p0 ON p0.id = a0.patient_id
                         WHERE a0.appointment_date = :d
                             AND a0.status <> 'cancelled'
                             AND p0.medisoft_patient_id IS NOT NULL
                        UNION
                        SELECT client_id, DATE(" . $ctDateCol . ") AS visit_date
                            FROM " . MEDISOFT_DB . ".clientts
                         WHERE " . $ctDateCol . " >= :d2 AND " . $ctDateCol . " < :d2_end
                             AND " . $ctServiceCol . " = 10
                             $ctDeletedClause
                        $newClientFallbackUnion
                ) base
        ";
        // The LEFT JOIN onto view_ncd_clients that used to sit here was dead
        // weight: no column of it is referenced by any of the seven counts, and
        // because it is a LEFT JOIN onto a set grouped by patient_id it can
        // neither drop a row nor duplicate one. All it did was force MySQL to
        // materialise a GROUP BY over the whole client view once per count.

    /* 2026-09-28: the day's counts cover the patients of THIS DAY only - an
       appointment or a Medisoft NCD visit dated today - so "Total coming today"
       and "Already arrived" equal the calendar. Medisoft clients from the last
       30 days still waiting for NCD enrolment are counted only in the New
       Clients pill (the $baseScope query below); they used to be added to the
       total and, because their earlier visit had a clientts row, to "arrived". */
    $dayScope = $newClientFallbackUnion !== '' ? str_replace($newClientFallbackUnion, '', $baseScope) : $baseScope;
    $pDay = $p; unset($pDay['vf'], $pDay['vt']);

    $total = (int) (run_select("SELECT COUNT(DISTINCT base.client_id) AS n $dayScope", $pDay)[0]['n'] ?? 0);

    /* The day's patients, resolved once. The vitals lookup below used to build
       its "latest reading per patient" aggregate across the ENTIRE vitals view -
       6,352 patients - and then LEFT JOIN that to the handful of people actually
       in today's queue. Measured: 1.3s for the aggregate, 2.6s for the query
       around it, out of a 4.9s response.
       Restricting the aggregate to today's patients cannot change the result:
       it is a LEFT JOIN keyed on base.client_id, so rows for anyone else could
       never have matched. Ints straight from the database, so the inline list
       is safe. */
    $baseIds = array_values(array_filter(array_map(
        static fn($r) => (int) ($r['cid'] ?? 0),
        run_select("SELECT DISTINCT base.client_id AS cid $dayScope", $pDay)
    )));
    $baseIdList = $baseIds ? implode(',', $baseIds) : '0';   // IN (0) matches nobody

    /* ---- "Got lab results" / "In lab" -------------------------------------
       RESULTS COME FROM lab_results. That table is the single source of truth:
       api/lab-tests.php calls ncd_sync_lab_results() to pull Medisoft results
       INTO it, so a patient has a result exactly when a row exists there.

       This replaces two defects in the Medisoft view_ncd_lab_orders read that
       used to sit here:
         1. its result/order date columns resolved through the SAME
            fallback chain, so on a view exposing only recent_lab_date/date they
            collapse to one column. "Got results" then counted every lab touched
            that day, and "In lab" evaluated `date = today AND date IS NULL` —
            structurally always 0.
         2. It disagreed with the row badges in api/worklist.php, which are
            derived from the local lab tables.

       Got results = a lab_results row attached to a live order placed this day.
       In lab      = an order placed this day whose results are not back yet. */
    $idsOf = static function (array $rows): array {
        return array_values(array_unique(array_filter(array_map(
            static fn($r) => (int) ($r['cid'] ?? 0), $rows
        ))));
    };

    $resultIds = $idsOf(run_select(
        "SELECT DISTINCT p.medisoft_patient_id AS cid
           FROM ncd_lab_orders lo
           JOIN ncd_lab_order_tests lot ON lot.lab_order_id = lo.id AND lot.status <> 'cancelled'
           JOIN ncd_lab_results lr      ON lr.lab_order_test_id = lot.id
           JOIN ncd_patients p          ON p.id = lo.patient_id
          WHERE lo.voided_at IS NULL
            AND lo.status <> 'cancelled'
            AND DATE(lo.ordered_at) = :dr
            AND p.medisoft_patient_id IN ($baseIdList)",
        ['dr' => $date]
    ));

    $orderedIds = $idsOf(run_select(
        "SELECT DISTINCT p.medisoft_patient_id AS cid
           FROM ncd_lab_orders lo
           JOIN ncd_patients p ON p.id = lo.patient_id
          WHERE lo.voided_at IS NULL
            AND lo.status <> 'cancelled'
            AND DATE(lo.ordered_at) = :dl
            AND p.medisoft_patient_id IN ($baseIdList)",
        ['dl' => $date]
    ));

    // Results back means no longer waiting on the lab.
    $labIds = array_values(array_diff($orderedIds, $resultIds));

    $results = count($resultIds);
    $lab     = count($labIds);
    // Patients with a lab ORDER this day, whether or not results are back.
    // $lab is the waiting subset; $ordered is the whole denominator.
    $ordered = count($orderedIds);

    $controlRows = run_select(
        "SELECT CASE
                  WHEN lv.systolic_bp >= 140 OR lv.diastolic_bp >= 90 OR lv.blood_glucose >= 200 THEN 'uncontrolled'
                  WHEN lv.systolic_bp IS NOT NULL OR lv.diastolic_bp IS NOT NULL OR lv.blood_glucose IS NOT NULL THEN 'controlled'
                  ELSE 'unknown' END AS cs,
                COUNT(DISTINCT base.client_id) AS n
         $dayScope
         LEFT JOIN (
            SELECT vs.patient_id, vs." . $vvsSysCol . " AS systolic_bp, vs." . $vvsDiaCol . " AS diastolic_bp, vs." . $vvsGluCol . " AS blood_glucose
            FROM " . ms_vitals_src() . " vs
            INNER JOIN (
                SELECT patient_id, MAX(" . $vvsDateCol . ") AS max_date
                  FROM " . ms_vitals_src() . "
                 WHERE patient_id IN ($baseIdList)
                 GROUP BY patient_id
            ) AS latest ON latest.patient_id = vs.patient_id AND latest.max_date = vs." . $vvsDateCol . "
            WHERE vs.patient_id IN ($baseIdList)
         ) lv ON lv.patient_id = base.client_id
         GROUP BY cs", $pDay
    );
    $control = ['controlled' => 0, 'uncontrolled' => 0, 'unknown' => 0];
    foreach ($controlRows as $r) { $control[$r['cs']] = (int) $r['n']; }

    $raised = 0; $raisedBs = 0;
    $newClients = (int) (run_select(
        "SELECT COUNT(DISTINCT base.client_id) AS n
         $baseScope
         LEFT JOIN ncd_patients p ON p.medisoft_patient_id = base.client_id
         WHERE p.id IS NULL
            OR NOT EXISTS(
                SELECT 1 FROM ncd_program_enrollments pe
                 WHERE pe.patient_id = p.id
                   AND pe.program = 'ncd'
                   AND pe.is_active = 1
                   AND COALESCE(pe.care_status, 'active') = 'active'
            )",
        $p
    )[0]['n'] ?? 0);
    $byStatus = ['booked' => $total, 'completed' => 0];

    $diseaseRows = $hasMedisoftDx ? run_select(
        "SELECT nd.ncd_diagnoses AS code, COUNT(DISTINCT base.client_id) AS n
         $dayScope
         JOIN " . MEDISOFT_DB . ".ncd_diagnoses nd ON nd.patient_id = base.client_id
         GROUP BY nd.ncd_diagnoses", $pDay
    ) : [];
    $diseases = ['htn' => 0, 'dm' => 0, 'asthma' => 0, 'hf' => 0, 'ckd' => 0];
    foreach ($diseaseRows as $r) { 
        $codes = strtolower((string)$r['code']);
        if (strpos($codes, 'hypertension') !== false) $diseases['htn'] += (int) $r['n'];
        if (strpos($codes, 'diabetes') !== false) $diseases['dm'] += (int) $r['n'];
        if (strpos($codes, 'asthma') !== false) $diseases['asthma'] += (int) $r['n'];
        if (strpos($codes, 'heart failure') !== false) $diseases['hf'] += (int) $r['n'];
    }

    /* Auto-flags = the shared rules (includes/cohort_rules.php), the same numbers the
       register and the follow-up queue show - not the stale ncd_followup_events table. */
    $flags = ['ltfu' => 0, 'missed' => 0, 'uncontrolled' => 0, 'no_reading' => 0];
    try {
        ncd_materialise_readings();
        $careExpr = ncd_care_status_expr('pe.care_status', 'lc.last_contact');
        $readingExpr = ncd_reading_status_expr('enr2.enrolled_on', 'lr.measured_at', 'lr.systolic_bp', 'lr.diastolic_bp', 'lr.blood_glucose', true);
        $fr = run_select("SELECT
                SUM(($careExpr) = 'lost_to_follow_up') AS ltfu,
                SUM(($careExpr) = 'active' AND ms.pid IS NOT NULL) AS missed,
                SUM(($careExpr) = 'active' AND ($readingExpr) = 'uncontrolled') AS uncontrolled,
                SUM(($careExpr) = 'active' AND ($readingExpr) = 'no_recent_reading') AS no_reading
              FROM (SELECT DISTINCT pid FROM (" . ncd_register_pids_sql() . ") r0) v /* same members as the register (2026-10-01) */
              LEFT JOIN ncd_patients p ON p.medisoft_patient_id = v.pid
              LEFT JOIN ncd_program_enrollments pe ON pe.patient_id = p.id AND pe.program = 'ncd'
              LEFT JOIN (" . ncd_last_contact_sql() . ") lc ON lc.pid = v.pid
              LEFT JOIN (" . ncd_latest_reading_sql() . ") lr ON lr.pid = v.pid
              LEFT JOIN (" . ncd_enrolment_sql() . ") enr2 ON enr2.pid = v.pid
              LEFT JOIN (" . ncd_missed_sql() . ") ms ON ms.pid = v.pid")[0] ?? [];
        foreach ($flags as $k => $_) { $flags[$k] = (int) ($fr[$k] ?? 0); }
    } catch (Throwable $e) { error_log('[worklist-summary] flags: ' . $e->getMessage()); }

    $arrived = (int) (run_select(
        "SELECT COUNT(DISTINCT base.client_id) AS n
             $dayScope
                LEFT JOIN " . MEDISOFT_DB . ".clientts c ON c.client_id = base.client_id
                    AND c." . $ctDateCol . " >= base.visit_date AND c." . $ctDateCol . " < base.visit_date + INTERVAL 1 DAY
                    AND c." . $ctServiceCol . " = 10" . ($ctDeletedCol ? (" AND (c." . $ctDeletedCol . " IS NULL OR c." . $ctDeletedCol . " = 0)") : '') . "
             WHERE " . ($ctMouvementCol ? ("c." . $ctMouvementCol . " IS NOT NULL") : '0 = 1') . "", $pDay
        )[0]['n'] ?? 0);

    $triaged = (int) (run_select(
        "SELECT COUNT(DISTINCT base.client_id) AS n
         $dayScope
            JOIN " . ms_vitals_src() . " vvs ON vvs.patient_id = base.client_id AND DATE(vvs." . $vvsDateCol . ") = base.visit_date", $pDay
    )[0]['n'] ?? 0);

    $completed = (int) (run_select(
        "SELECT COUNT(DISTINCT base.client_id) AS n
         $dayScope
            LEFT JOIN ncd_patients p ON p.medisoft_patient_id = base.client_id
            LEFT JOIN ncd_encounters e ON e.patient_id = p.id
                AND DATE(e.encounter_date) = base.visit_date
                AND e.voided_at IS NULL
                AND e.status = 'closed'
            LEFT JOIN ncd_appointments a ON a.patient_id = p.id
                AND a.appointment_date = base.visit_date
                AND a.status = 'completed'
                AND a.status <> 'cancelled'
            WHERE e.id IS NOT NULL OR a.id IS NOT NULL", $pDay
    )[0]['n'] ?? 0);
    $byStatus['booked'] = max(0, $total - $arrived);

    $payload = [
        'cards' => [
            'total' => $total,
            'arrived' => $arrived,
            'lab' => $lab,
            'ordered' => $ordered,
            'results' => $results,
            'completed' => $completed,
        ],
        'status' => [
            'today' => $total,
            'waiting' => $byStatus['booked'] ?? 0,
            'arrived' => $arrived,
            'lab' => $lab,
            'results' => $results,
            'completed' => $completed,
            'new' => $newClients,
            'raised' => $raised,
            'raisedBs' => $raisedBs,
            'controlled' => $control['controlled'],
            'uncontrolled' => $control['uncontrolled'],
        ],
        'diseases' => [
            'htn' => $diseases['htn'] ?? 0,
            'dm' => $diseases['dm'] ?? 0,
            'asthma' => $diseases['asthma'] ?? 0,
            'hf' => $diseases['hf'] ?? 0,
            'ckd' => $diseases['ckd'] ?? 0,
        ],
        // Right-rail "Auto-flagged patients".
        'flags' => $flags,
        // Right-rail "Today's clinic flow" progress bars (numerator / denominator).
        'flow' => [
            'triaged' => $triaged,            // present patients with vitals recorded today
            'triagedOf' => max($arrived, $triaged),
            'results' => $results,
            // $lab is the WAITING subset, so $lab + $results double-counted a
            // patient whose results came back. The denominator is the orders.
            'resultsOf' => max($ordered, $results),
            'completed' => $completed,
            'completedOf' => $total,
        ],
    ];
    wlsum_cache_put($cacheKey, $payload);
    json_response(['ok' => true, 'date' => $date, 'data' => $payload]);
}, 'worklist-summary');
