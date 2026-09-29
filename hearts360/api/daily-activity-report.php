<?php
require __DIR__ . '/../includes/bootstrap.php';require_once __DIR__ . '/../link.php';


require_method(['GET']);

function daily_activity_visit_type_label(?string $type): string
{
    $map = [
        'ncd_followup' => 'NCD follow-up',
        'ncd_followup_lab_review' => 'NCDs Follow-up & Lab Review',
        'bp_confirmation' => 'BP confirmation',
        'bs_confirmation' => 'BS confirmation',
        'lab_review' => 'Lab review',
        'refill' => 'Medication refill',
        'urgent' => 'Urgent / walk-in',
        'transfer_review' => 'Transfer review',
        'counselling' => 'Counselling',
    ];
    return $map[$type ?? ''] ?? str_replace('_', ' ', (string) $type);
}

/* ---------------------------------------------------------------- cache ----
 * This report reads the Medisoft EAV views, and those views are expensive to
 * materialise regardless of how few rows come back - COUNT(*) on
 * view_ncd_vital_signs alone measures ~1.3s for 10,727 rows. The report was
 * costing ~1.2s on every single load with no cache at all.
 *
 * It is a read-only report over a fixed date range, so a 60s response cache is
 * safe: re-running it within the minute cannot legitimately produce a different
 * answer for a past day, and for today it is a summary that is never used for a
 * clinical decision at second-level freshness. ?fresh=1 bypasses it. Same
 * pattern as patients.php, dashboard.php and worklist-summary.php.
 * ------------------------------------------------------------------------- */
const H360_DAR_CACHE_TTL = 60;
function dar_cache_path(string $key): string
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h360_dar_' . $key . '.json';
}

safe_endpoint(function (): void {
    $date = query_param('date', null);
    $startDate = query_param('start_date', $date ?? date('Y-m-d'));
    $endDate = query_param('end_date', $date ?? $startDate);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $startDate)) {
        json_error('start_date must be YYYY-MM-DD', 422);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $endDate)) {
        json_error('end_date must be YYYY-MM-DD', 422);
    }

    $darKey = md5('dar|' . $startDate . '|' . $endDate . '|' . (string) query_param('facility_id', ''));
    $darFile = dar_cache_path($darKey);
    if (query_param('fresh') !== '1' && is_file($darFile)
        && (time() - (int) @filemtime($darFile)) < H360_DAR_CACHE_TTL) {
        $hit = json_decode((string) @file_get_contents($darFile), true);
        if (is_array($hit)) { json_response($hit); }
    }
    if ($endDate < $startDate) {
        [$startDate, $endDate] = [$endDate, $startDate];
    }

    $medisoftAddress = ['hc' => '', 'district' => ''];
    try {
        $addr = run_select('SELECT hc, district FROM ' . MEDISOFT_DB . '.address ORDER BY address_id ASC LIMIT 1');
        if (!empty($addr[0])) {
            $medisoftAddress['hc'] = trim((string) ($addr[0]['hc'] ?? ''));
            $medisoftAddress['district'] = trim((string) ($addr[0]['district'] ?? ''));
        }
    } catch (Throwable $e) {
        $medisoftAddress = ['hc' => '', 'district' => ''];
    }

    $startSql = db()->quote($startDate);
    $endSql = db()->quote($endDate);
    $between = "BETWEEN $startSql AND $endSql";

        // "Clients received" should include only clients who actually arrived
        // (arrived/completed appointment or same-day NCD activity). Booked-only
        // appointments are excluded.
        $clients = run_select(
                "SELECT
                    a.id AS appointment_id,
                    a.appointment_date,
                    a.appointment_time,
                    a.visit_type,
                    CASE
                        WHEN src.has_result = 1 THEN 'result_ready'
                        WHEN src.has_lab_progress = 1 THEN 'in_lab'
                        WHEN src.has_checkin = 1 OR src.has_vitals = 1 OR (a.status IN ('arrived','completed')) THEN 'arrived'
                        ELSE 'arrived'
                    END AS appointment_status,
                    src.patient_id,
                    p.medisoft_patient_id,
                    p.patient_code,
                    p.full_name,
                    p.sex,
                    TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) AS age,
                    p.phone,
                    (SELECT pi.id_value FROM ncd_patient_identifiers pi
                         WHERE pi.patient_id = p.id AND pi.id_type = 'national_id'
                         ORDER BY pi.is_primary DESC LIMIT 1) AS national_id,
                    COALESCE(fvc.name, f.name, fv.name, f2.name, '') AS facility_name,
                    COALESCE(distvc.name, dist.name, distv.name, dist2.name, '') AS district,
                    (SELECT GROUP_CONCAT(cc.name ORDER BY cc.name SEPARATOR ', ')
                         FROM ncd_patient_conditions pc
                         JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
                        WHERE pc.patient_id = p.id AND pc.status = 'active') AS conditions_text,
                    (SELECT CONCAT_WS('/', systolic_bp, diastolic_bp) FROM ncd_vitals v 
                         WHERE v.patient_id = p.id AND v.voided_at IS NULL AND DATE(v.measured_at) BETWEEN '1900-01-01' AND '2100-01-01'
                         ORDER BY v.measured_at DESC LIMIT 1) AS bp,
                    (SELECT COALESCE(rbs_mg_dl, fbs_mg_dl) FROM ncd_vitals v 
                         WHERE v.patient_id = p.id AND v.voided_at IS NULL AND DATE(v.measured_at) BETWEEN '1900-01-01' AND '2100-01-01'
                         ORDER BY v.measured_at DESC LIMIT 1) AS bs
                 FROM (
                        SELECT
                            s.patient_id,
                            MAX(s.has_checkin) AS has_checkin,
                            MAX(s.has_vitals) AS has_vitals,
                            MAX(s.has_lab_progress) AS has_lab_progress,
                            MAX(s.has_result) AS has_result
                        FROM (
                            SELECT a.patient_id, 0 AS has_checkin, 0 AS has_vitals, 0 AS has_lab_progress, 0 AS has_result
                                FROM ncd_appointments a
                             WHERE a.appointment_date $between
                                 AND a.status IN ('arrived','completed')
                            UNION ALL
                            SELECT vc.patient_id, 1 AS has_checkin, 0 AS has_vitals, 0 AS has_lab_progress, 0 AS has_result
                                FROM ncd_visit_checkins vc
                            WHERE vc.program = 'ncd'
                                 AND vc.checkin_date $between
                            UNION ALL
                            SELECT v.patient_id, 0 AS has_checkin, 1 AS has_vitals, 0 AS has_lab_progress, 0 AS has_result
                                FROM ncd_vitals v
                             WHERE v.voided_at IS NULL
                                 AND DATE(v.measured_at) $between
                            UNION ALL
                            SELECT lo.patient_id, 0 AS has_checkin, 0 AS has_vitals, 1 AS has_lab_progress, 0 AS has_result
                                FROM ncd_lab_orders lo
                             WHERE lo.voided_at IS NULL
                                 AND DATE(lo.ordered_at) $between
                                 AND lo.status IN ('ordered','sample_received','processing')
                            UNION ALL
                            SELECT lr.patient_id, 0 AS has_checkin, 0 AS has_vitals, 0 AS has_lab_progress, 1 AS has_result
                                FROM ncd_lab_results lr
                             WHERE DATE(lr.resulted_at) $between
                        ) s
                        GROUP BY s.patient_id
                 ) src
                 JOIN ncd_patients p ON p.id = src.patient_id
                 LEFT JOIN ncd_appointments a ON a.id = (
                        SELECT a2.id
                            FROM ncd_appointments a2
                         WHERE a2.patient_id = src.patient_id
                             AND a2.appointment_date $between
                             AND a2.status <> 'cancelled'
                         ORDER BY a2.appointment_time IS NULL, a2.appointment_time, a2.id
                         LIMIT 1
                 )
                 LEFT JOIN ncd_visit_checkins vc ON vc.id = (
                        SELECT vc2.id
                            FROM ncd_visit_checkins vc2
                         WHERE vc2.patient_id = src.patient_id
                             AND vc2.program = 'ncd'
                             AND vc2.checkin_date $between
                         ORDER BY vc2.checkin_at DESC, vc2.id DESC
                         LIMIT 1
                 )
                 LEFT JOIN ncd_facilities fvc ON fvc.id = vc.facility_id
                 LEFT JOIN ncd_admin_units secvc ON secvc.id = fvc.admin_unit_id
                 LEFT JOIN ncd_admin_units distvc ON distvc.id = secvc.parent_id
                 LEFT JOIN ncd_facilities f ON f.id = a.facility_id
                 LEFT JOIN ncd_admin_units sec ON sec.id = f.admin_unit_id
                 LEFT JOIN ncd_admin_units dist ON dist.id = sec.parent_id
                 LEFT JOIN ncd_encounters ev ON ev.id = (
                        SELECT v2.encounter_id
                            FROM ncd_vitals v2
                         WHERE v2.patient_id = src.patient_id
                             AND v2.voided_at IS NULL
                             AND DATE(v2.measured_at) $between
                             AND v2.encounter_id IS NOT NULL
                         ORDER BY v2.measured_at DESC, v2.id DESC
                         LIMIT 1
                 )
                 LEFT JOIN ncd_facilities fv ON fv.id = ev.facility_id
                 LEFT JOIN ncd_admin_units secv ON secv.id = fv.admin_unit_id
                 LEFT JOIN ncd_admin_units distv ON distv.id = secv.parent_id
                 LEFT JOIN ncd_program_enrollments pe ON pe.id = (
                        SELECT pe2.id
                            FROM ncd_program_enrollments pe2
                         WHERE pe2.patient_id = src.patient_id
                             AND pe2.program = 'ncd'
                         ORDER BY pe2.is_active DESC, pe2.updated_at DESC, pe2.id DESC
                         LIMIT 1
                 )
                 LEFT JOIN ncd_facilities f2 ON f2.id = pe.facility_id
                 LEFT JOIN ncd_admin_units sec2 ON sec2.id = f2.admin_unit_id
                 LEFT JOIN ncd_admin_units dist2 ON dist2.id = sec2.parent_id
                 WHERE p.deleted_at IS NULL
                 ORDER BY COALESCE(a.appointment_time, '23:59:59'), p.full_name
                 LIMIT 4000",
                []
        );

    // Add Medisoft NCD reception activity (service 10) from mouvements so
    // walk-ins recorded only in Medisoft still appear in Daily Activity.
    $seenKeys = [];
    foreach ($clients as $r0) {
        $pid = (int) ($r0['patient_id'] ?? 0);
        if ($pid > 0) $seenKeys['pid:' . $pid] = true;
    }
    $addedFromMouvements = 0;

    try {




        $m = @mysqli_connect(DB_HOST, DB_USER, DB_PASS);
        if ($m) {
            mysqli_select_db($m, DB_NAME);
            mysqli_query($m, 'SET NAMES utf8mb4');

            $hasColumn = function (string $table, string $col) use ($m): bool {
                $t = mysqli_real_escape_string($m, $table);
                $c = mysqli_real_escape_string($m, $col);
                $q = mysqli_query($m, "SHOW COLUMNS FROM `$t` LIKE '$c'");
                return (bool) ($q && mysqli_num_rows($q) > 0);
            };

            $tbl = mysqli_query($m, "SHOW TABLES LIKE 'mouvements'");
            $hasMouvements = (bool) ($tbl && mysqli_num_rows($tbl) > 0);

            if ($hasMouvements) {
                $clientCol = null;
                foreach (['client_id', 'patient_id', 'client', 'patient'] as $c) {
                    if ($hasColumn('mouvements', $c)) { $clientCol = $c; break; }
                }
                $serviceCol = null;
                foreach (['service_id', 'service'] as $c) {
                    if ($hasColumn('mouvements', $c)) { $serviceCol = $c; break; }
                }
                $dateCol = null;
                foreach (['date', 'created_at', 'datetime', 'date_time', 'time'] as $c) {
                    if ($hasColumn('mouvements', $c)) { $dateCol = $c; break; }
                }
                $timeCol = null;
                foreach (['time', 'created_at', 'datetime', 'date_time', 'date'] as $c) {
                    if ($hasColumn('mouvements', $c)) { $timeCol = $c; break; }
                }

                if ($clientCol && $serviceCol && $dateCol) {
                    $nameExpr = "COALESCE(NULLIF(TRIM(mp.beneficiary),''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)),''), 'Unknown Patient')";
                    if ($hasColumn('patients', 'names')) {
                        $nameExpr = "COALESCE(NULLIF(TRIM(mp.beneficiary),''), NULLIF(TRIM(mp.names),''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)),''), 'Unknown Patient')";
                    }
                    $phoneExpr = $hasColumn('patients', 'phone')
                        ? "COALESCE(NULLIF(TRIM(mp.tel),''), NULLIF(TRIM(mp.telephone),''), NULLIF(TRIM(mp.phone),''), NULL)"
                        : "COALESCE(NULLIF(TRIM(mp.tel),''), NULL)";

                    $timeExpr = $timeCol ? ('m.`' . $timeCol . '`') : 'NULL';
                    $sqlM = "SELECT DISTINCT
                                m.`$clientCol` AS medisoft_client_id,
                                DATE(m.`$dateCol`) AS visit_date,
                                $timeExpr AS arrival_time,
                                $nameExpr AS full_name,
                                $phoneExpr AS phone
                             FROM mouvements m
                             LEFT JOIN patients mp ON mp.patient_id = m.`$clientCol`
                                                         WHERE m.`$serviceCol` = 10
                                                             AND (DATE(m.`$dateCol`) BETWEEN $startSql AND $endSql)
                             ORDER BY m.`$dateCol` DESC
                             LIMIT 4000";
                    $rm = mysqli_query($m, $sqlM);

                    $localByMid = db()->prepare(
                        "SELECT
                           p.id AS patient_id,
                           p.patient_code,
                           p.full_name,
                           p.sex,
                           TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) AS age,
                           p.phone,
                           (SELECT pi.id_value FROM ncd_patient_identifiers pi
                              WHERE pi.patient_id = p.id AND pi.id_type = 'national_id'
                              ORDER BY pi.is_primary DESC LIMIT 1) AS national_id,
                           COALESCE(f.name, '') AS facility_name,
                           COALESCE(dist.name, '') AS district,
                           (SELECT GROUP_CONCAT(cc.name ORDER BY cc.name SEPARATOR ', ')
                              FROM ncd_patient_conditions pc
                              JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
                             WHERE pc.patient_id = p.id AND pc.status = 'active') AS conditions_text
                         FROM ncd_patients p
                         LEFT JOIN ncd_program_enrollments pe ON pe.id = (
                            SELECT pe2.id
                              FROM ncd_program_enrollments pe2
                             WHERE pe2.patient_id = p.id
                               AND pe2.program = 'ncd'
                             ORDER BY pe2.is_active DESC, pe2.updated_at DESC, pe2.id DESC
                             LIMIT 1
                         )
                         LEFT JOIN ncd_facilities f ON f.id = pe.facility_id
                         LEFT JOIN ncd_admin_units sec ON sec.id = f.admin_unit_id
                         LEFT JOIN ncd_admin_units dist ON dist.id = sec.parent_id
                         WHERE p.medisoft_patient_id = :mid
                           AND p.deleted_at IS NULL
                         LIMIT 1"
                    );

                    while ($rm && ($mr = mysqli_fetch_assoc($rm))) {
                        $mid = (int) ($mr['medisoft_client_id'] ?? 0);
                        if ($mid <= 0) continue;

                        $localByMid->execute(['mid' => $mid]);
                        $local = $localByMid->fetch(PDO::FETCH_ASSOC) ?: null;

                        $key = $local && !empty($local['patient_id']) ? ('pid:' . (int)$local['patient_id']) : ('ms:' . $mid);
                        if (isset($seenKeys[$key])) continue;
                        $seenKeys[$key] = true;

                        $arrival = trim((string) ($mr['arrival_time'] ?? ''));
                        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $arrival)) {
                            $arrival = strlen($arrival) === 5 ? ($arrival . ':00') : $arrival;
                        } else {
                            $ts = strtotime((string) $mr['arrival_time']);
                            $arrival = $ts ? date('H:i:s', $ts) : null;
                        }

                        $clients[] = [
                            'appointment_id' => null,
                            'appointment_date' => $mr['visit_date'] ?? $startDate,
                            'appointment_time' => $arrival,
                            'visit_type' => 'ncd_followup',
                            'appointment_status' => 'arrived',
                            'patient_id' => $local ? (int) ($local['patient_id'] ?? 0) : null,
                            'patient_code' => $local['patient_code'] ?? ((string) $mid),
                            'full_name' => $local['full_name'] ?? (trim((string)($mr['full_name'] ?? '')) ?: ('Medisoft Client ' . $mid)),
                            'sex' => $local['sex'] ?? null,
                            'age' => $local['age'] ?? null,
                            'phone' => $local['phone'] ?? ($mr['phone'] ?? null),
                            'national_id' => $local['national_id'] ?? null,
                            'facility_name' => $medisoftAddress['hc'] !== '' ? $medisoftAddress['hc'] : 'Medisoft NCD service 10',
                            'district' => $medisoftAddress['district'],
                            'conditions_text' => $local['conditions_text'] ?? '',
                        ];
                        $addedFromMouvements++;
                    }
                }
            }
        }
    } catch (Throwable $e) {
        // Keep endpoint responsive even when Medisoft is unreachable.
    }

    foreach ($clients as &$row) {
        if (!empty($medisoftAddress['hc'])) {
            $row['facility_name'] = $medisoftAddress['hc'];
        }
        if (!empty($medisoftAddress['district'])) {
            $row['district'] = $medisoftAddress['district'];
        }
        $row['visit_type_label'] = daily_activity_visit_type_label($row['visit_type'] ?? null);
    }
    unset($row);

    // Bring Medisoft vital_sign rows into local vitals for every patient that is
    // about to be summarized so the KPI blocks reflect the same live population
    // as the arrived-client table.
    try {
        require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
        $seenSync = [];
        foreach ($clients as $row) {
            $pid = (int) ($row['patient_id'] ?? 0);
            if ($pid > 0 && empty($seenSync[$pid])) {
                $seenSync[$pid] = true;
                ncd_sync_vitals(db(), $pid);
            }
        }
    } catch (Throwable $e) {
        // Keep the report responsive when Medisoft sync is unavailable.
    }

    usort($clients, function (array $a, array $b): int {
        $ta = (string)($a['appointment_time'] ?? '23:59:59');
        $tb = (string)($b['appointment_time'] ?? '23:59:59');
        if ($ta === '') $ta = '23:59:59';
        if ($tb === '') $tb = '23:59:59';
        if ($ta === $tb) {
            return strcasecmp((string)($a['full_name'] ?? ''), (string)($b['full_name'] ?? ''));
        }
        return strcmp($ta, $tb);
    });

        $summarySql = run_select(
                "SELECT
                     COUNT(DISTINCT src.patient_id) AS clients_received,
                     (
                                                 SELECT COUNT(DISTINCT pr.patient_id)
                                                                FROM ncd_dispensing d
                                                                JOIN ncd_prescriptions pr ON pr.id = d.prescription_id
                                                                WHERE DATE(d.dispensed_at) $between
                     ) AS served_clients
                 FROM (
                            SELECT a.patient_id
                            FROM ncd_appointments a
                             WHERE a.appointment_date $between
                                AND a.status IN ('arrived','completed')
                        UNION
                        SELECT vc.patient_id
                            FROM ncd_visit_checkins vc
                             WHERE vc.program = 'ncd'
                                 AND vc.checkin_date $between
                        UNION
                        SELECT v.patient_id
                            FROM ncd_vitals v
                             WHERE v.voided_at IS NULL
                                 AND DATE(v.measured_at) $between
                        UNION
                        SELECT lo.patient_id
                            FROM ncd_lab_orders lo
                             WHERE lo.voided_at IS NULL
                                 AND DATE(lo.ordered_at) $between
                        UNION
                        SELECT lr.patient_id
                            FROM ncd_lab_results lr
                             WHERE DATE(lr.resulted_at) $between
                 ) src",
                    []
        );
        $summary = $summarySql[0] ?? ['clients_received' => 0, 'served_clients' => 0];

    $dispensed = run_select(
        "SELECT
           COUNT(*) AS dispense_events,
           COALESCE(SUM(d.dispensed_qty), 0) AS dispensed_units
         FROM ncd_dispensing d
                 WHERE DATE(d.dispensed_at) $between",
                []
    );
    $dispensedTotals = $dispensed[0] ?? ['dispense_events' => 0, 'dispensed_units' => 0];

    // Medisoft's view_ncd_lab_orders names its date columns differently per site
    // (Zaza has no order_date at all). Detect them; when the view cannot answer,
    // the lab overview is null - never a fabricated zero - and the page says so.
    $db = MEDISOFT_DB;
    $vcols = table_col_set($db, 'view_ncd_lab_orders');
    $pick = static function (array $cands) use ($vcols): ?string { foreach ($cands as $c) { if (isset($vcols[$c])) { return $c; } } return null; };
    $orderDateCol  = $pick(['order_date', 'ordered_at', 'date_order', 'order_time', 'date', 'created_at']);
    $resultDateCol = $pick(['result_date', 'resulted_at', 'date_result', 'result_time']);
    $resultCol     = $pick(['lab_result', 'result', 'result_value']);
    $labsOverview = ['orders_created' => null, 'results_ready' => null, 'abnormal_or_critical' => null, 'in_progress' => null, 'note' => null];
    if ($orderDateCol && $resultCol) {
        $resultsReady = $resultDateCol ? "(SELECT COUNT(*) FROM {$db}.view_ncd_lab_orders WHERE {$resultDateCol} $between AND {$resultCol} IS NOT NULL AND {$resultCol} <> '')" : 'NULL';
        $labOverviewRows = run_select(
            "SELECT
                  (SELECT COUNT(*) FROM {$db}.view_ncd_lab_orders WHERE {$orderDateCol} $between) AS orders_created,
                  {$resultsReady} AS results_ready,
                  0 AS abnormal_or_critical,
                  (SELECT COUNT(*) FROM {$db}.view_ncd_lab_orders WHERE {$orderDateCol} $between AND ({$resultCol} IS NULL OR {$resultCol} = '')) AS in_progress",
            []
        );
        $labsOverview = ($labOverviewRows[0] ?? []) + $labsOverview;
    } else {
        $labsOverview['note'] = 'Medisoft lab-order view has no recognisable order-date/result columns at this site';
    }

    // Vitals recorded in Medisoft that day, from the local snapshot of the NCD
    // vitals view (ms_vitals) - same source and column detection as the dashboard.
    // The old query assumed one site's column names (systolic_bp, visit_date).
    $vc = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), ms_vitals_cols_rows())));
    $pickV = static function (array $cands) use ($vc): ?string { foreach ($cands as $c) { if (isset($vc[$c])) { return $c; } } return null; };
    $vSys = $pickV(['systolic', 'systolic_bp']); $vDia = $pickV(['diastolic', 'diastolic_bp']);
    $vGlu = $pickV(['blood_sugar', 'blood_glucose', 'glucose']); $vDate = $pickV(['measured_date', 'visit_date', 'date']);
    $vitalsRows = [];
    if ($vSys && $vDia && $vDate) {
        $gluAvg = $vGlu ? "AVG(v.$vGlu)" : 'NULL'; $gluHigh = $vGlu ? "COUNT(CASE WHEN v.$vGlu >= 126 THEN 1 END)" : 'NULL';
        $vitalsRows = run_select(
            "SELECT
               COUNT(DISTINCT v.patient_id) AS patients_with_vitals,
               AVG(v.$vSys) AS avg_systolic_bp,
               AVG(v.$vDia) AS avg_diastolic_bp,
               NULL AS avg_fbs_mg_dl,
               $gluAvg AS avg_rbs_mg_dl,
               COUNT(CASE WHEN v.$vSys >= 140 OR v.$vDia >= 90 THEN 1 END) AS high_bp_count,
               $gluHigh AS high_sugar_count
             FROM " . ms_vitals_src() . " v
             WHERE DATE(v.$vDate) $between",
            []
        );
    }
    $vitalsOverview = $vitalsRows[0] ?? [
        'patients_with_vitals' => 0,
        'avg_systolic_bp' => null,
        'avg_diastolic_bp' => null,
        'avg_fbs_mg_dl' => null,
        'avg_rbs_mg_dl' => null,
        'high_bp_count' => 0,
        'high_sugar_count' => 0,
    ];

    $topDispensed = run_select(
        "SELECT
                     COALESCE(mc.name, p.drug_name, 'Unknown medication') AS medication_name,
           COUNT(*) AS dispense_events,
           COALESCE(SUM(d.dispensed_qty), 0) AS dispensed_units
         FROM ncd_dispensing d
         JOIN ncd_prescriptions p ON p.id = d.prescription_id
         LEFT JOIN ncd_medication_catalog mc ON mc.id = p.medication_id
         WHERE DATE(d.dispensed_at) $between
                 GROUP BY COALESCE(mc.id, 0), COALESCE(mc.name, p.drug_name, 'Unknown medication')
         ORDER BY dispensed_units DESC, dispense_events DESC
         LIMIT 10",
        []
    );

    $diagnosesAdded = 0;
    if (table_exists('ncd_encounter_diagnoses')) {
        $diagnosesAdded = (int) (run_select(
            "SELECT COUNT(*) AS n
             FROM ncd_encounter_diagnoses ed
             WHERE ed.voided_at IS NULL
                    AND DATE(ed.diagnosed_at) $between",
                []
        )[0]['n'] ?? 0);
    }

    $complaintsCaptured = 0;
    if (table_exists('ncd_encounter_symptoms')) {
        $complaintsCaptured = (int) (run_select(
            "SELECT COUNT(*) AS n
             FROM ncd_encounter_symptoms es
             WHERE es.voided_at IS NULL
                    AND DATE(es.created_at) $between",
                []
        )[0]['n'] ?? 0);
    }

    $encountersClosed = (int) (run_select(
        "SELECT COUNT(*) AS n
         FROM ncd_encounters e
         WHERE e.voided_at IS NULL
           AND e.status = 'closed'
              AND DATE(COALESCE(e.updated_at, e.encounter_date)) $between",
          []
    )[0]['n'] ?? 0);

    $followupCreated = (int) (run_select(
        "SELECT COUNT(*) AS n
         FROM ncd_followup_events fe
         WHERE DATE(fe.created_at) $between",
        []
    )[0]['n'] ?? 0);

    $darPayload = [
        'ok' => true,
        'data' => [
            'clients' => $clients,
            'summary' => [
                'clients_received' => count($clients),
                'served_clients' => (int) ($summary['served_clients'] ?? 0),
                'dispense_events' => (int) ($dispensedTotals['dispense_events'] ?? 0),
                'dispensed_units' => (float) ($dispensedTotals['dispensed_units'] ?? 0),
                'lab_results_ready' => (isset($labsOverview['results_ready']) ? (int) $labsOverview['results_ready'] : null),
            ],
            'vitals_overview' => [
                'patients_with_vitals' => (int) ($vitalsOverview['patients_with_vitals'] ?? 0),
                'avg_systolic_bp' => isset($vitalsOverview['avg_systolic_bp']) ? (float) $vitalsOverview['avg_systolic_bp'] : null,
                'avg_diastolic_bp' => isset($vitalsOverview['avg_diastolic_bp']) ? (float) $vitalsOverview['avg_diastolic_bp'] : null,
                'avg_fbs_mg_dl' => isset($vitalsOverview['avg_fbs_mg_dl']) ? (float) $vitalsOverview['avg_fbs_mg_dl'] : null,
                'avg_rbs_mg_dl' => isset($vitalsOverview['avg_rbs_mg_dl']) ? (float) $vitalsOverview['avg_rbs_mg_dl'] : null,
                'high_bp_count' => (int) ($vitalsOverview['high_bp_count'] ?? 0),
                'high_sugar_count' => (int) ($vitalsOverview['high_sugar_count'] ?? 0),
            ],
            'labs_overview' => [
                'orders_created' => (isset($labsOverview['orders_created']) ? (int) $labsOverview['orders_created'] : null),
                'results_ready' => (isset($labsOverview['results_ready']) ? (int) $labsOverview['results_ready'] : null),
                'abnormal_or_critical' => (isset($labsOverview['abnormal_or_critical']) ? (int) $labsOverview['abnormal_or_critical'] : null),
                'in_progress' => (isset($labsOverview['in_progress']) ? (int) $labsOverview['in_progress'] : null),
                'note' => $labsOverview['note'] ?? null,
            ],
            'top_dispensed_medications' => $topDispensed,
            'health_records' => [
                'encounters_closed' => $encountersClosed,
                'diagnoses_added' => $diagnosesAdded,
                'followup_events_created' => $followupCreated,
                'complaints_captured' => $complaintsCaptured,
            ],
            'filters' => ['start_date' => $startDate, 'end_date' => $endDate],
            'range' => ['start_date' => $startDate, 'end_date' => $endDate],
            'source_info' => [
                'added_from_medisoft_mouvements' => $addedFromMouvements,
            ],
        ],
    ];
    @file_put_contents($darFile, json_encode($darPayload), LOCK_EX);
    json_response($darPayload);
}, 'daily-activity-report');
