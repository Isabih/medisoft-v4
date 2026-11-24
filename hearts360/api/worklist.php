<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

/**
 * GET api/worklist.php?date=YYYY-MM-DD[&facility_id=N][&district=Name]
 * GET api/worklist.php?q=<text>   -- register-wide search, NOT scoped to any date
 *
 * Today's NCD appointment queue. Built directly from the v2 base tables (the
 * same sources as the Patients page) instead of the legacy v_worklist view, so
 * it can:
 *   - attach the real active problem list (conditions_text) + facility/district,
 *   - derive control_status with the same priority the summary uses,
 *   - EXCLUDE patients who have left the cohort (deceased / transferred /
 *     dropped out) and cancelled appointments,
 *   - optionally scope to one facility or district.
 */
require_method(['GET']);
safe_endpoint(function (): void {
    $vncColSet = table_col_set(MEDISOFT_DB, 'view_ncd_clients');
    $vncNameCol   = isset($vncColSet['patient_name']) ? 'patient_name' : (isset($vncColSet['name']) ? 'name' : 'patient_name');
    $vncGenderCol = isset($vncColSet['gender']) ? 'gender' : (isset($vncColSet['sex']) ? 'sex' : 'gender');
    $vncDobCol    = isset($vncColSet['date_of_birth']) ? 'date_of_birth' : (isset($vncColSet['dob']) ? 'dob' : null);
    $vncPhoneCol  = isset($vncColSet['telephone']) ? 'telephone' : (isset($vncColSet['phone']) ? 'phone' : 'telephone');
    $vncDobExpr   = $vncDobCol ? ('v.' . $vncDobCol) : 'NULL';
    $vncNameExpr  = "COALESCE(NULLIF(TRIM(v." . $vncNameCol . "), ''), NULLIF(TRIM(mp.beneficiary), ''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), ''))";
    $vncPhoneExpr = "COALESCE(NULLIF(TRIM(v." . $vncPhoneCol . "), ''), NULLIF(TRIM(mp.tel), ''))";
    $vncView      = "(SELECT patient_id, MAX(" . $vncNameCol . ") AS " . $vncNameCol . ", MAX(" . $vncGenderCol . ") AS " . $vncGenderCol
        . ($vncDobCol ? (", MAX(" . $vncDobCol . ") AS " . $vncDobCol) : '')
        . ", MAX(" . $vncPhoneCol . ") AS " . $vncPhoneCol . " FROM " . MEDISOFT_DB . ".view_ncd_clients GROUP BY patient_id)";

    // Vital signs + lab status use local indexed tables (much faster than cross-DB views).

    $ctColSet      = table_col_set(MEDISOFT_DB, 'clientts');
    $ctDateCol     = isset($ctColSet['date']) ? 'date' : (isset($ctColSet['created_at']) ? 'created_at' : (isset($ctColSet['datetime']) ? 'datetime' : 'date'));
    $ctServiceCol  = isset($ctColSet['service_id']) ? 'service_id' : (isset($ctColSet['service']) ? 'service' : 'service_id');
    $ctDeletedCol  = isset($ctColSet['deleted']) ? 'deleted' : null;
    $ctTimeCol     = isset($ctColSet['time']) ? 'time' : null;
    $ctMouvementCol = isset($ctColSet['mouvement_id']) ? 'mouvement_id' : null;

    // Appointments are the module's own (ncd_appointments) since 2026-09-23; Medisoft's
    // appointement table is no longer read or written for the NCD queue. Walk-ins
    // still come from Medisoft's clientts, which reception writes.

    $ctDeletedClause     = $ctDeletedCol ? (' AND (c.' . $ctDeletedCol . ' IS NULL OR c.' . $ctDeletedCol . ' = 0)') : '';
    $ctJoinDeletedClause = $ctDeletedCol ? (' AND (c.' . $ctDeletedCol . ' IS NULL OR c.' . $ctDeletedCol . ' = 0)') : '';

    $hasMedisoftDx = in_array('ncd_diagnoses', table_columns(MEDISOFT_DB, 'ncd_diagnoses'), true);

    // ---- Register-wide search (any date) ------------------------------------
    // When ?q= is supplied, search the whole patient register. This is NOT
    // scoped to today's (or the selected day's) appointments, so a patient can
    // be found whatever date they were last seen or are next booked for.
    // Each row carries last_visit_date / last_appointment_date /
    // next_appointment_date so the UI can show WHEN the patient belongs rather
    // than just flagging them "not booked today".
    // Returns the same row shape as the daily queue. Capped for safety.
    $q = query_param('q', null);
    if ($q !== null && trim($q) !== '') {
        $like = '%' . trim($q) . '%';
        $rows = run_select(
            "SELECT
                NULL AS visit_date,
                NULL AS scheduled_at,
                NULL AS appointment_status,
                NULL AS visit_type,
                NULL AS facility_id,
                NULL AS facility_name,
                NULL AS district,
                p.id AS patient_id,
                p.patient_code,
                p.full_name,
                p.sex,
                p.date_of_birth,
                p.phone,
                p.medisoft_patient_id,
                -- When this patient was last actually seen / is next expected.
                (SELECT MAX(DATE(e0.encounter_date)) FROM ncd_encounters e0
                  WHERE e0.patient_id = p.id) AS last_visit_date,
                (SELECT MAX(a0.appointment_date) FROM ncd_appointments a0
                  WHERE a0.patient_id = p.id AND a0.status <> 'cancelled'
                    AND a0.appointment_date <= CURDATE()) AS last_appointment_date,
                (SELECT MIN(a1.appointment_date) FROM ncd_appointments a1
                  WHERE a1.patient_id = p.id AND a1.status <> 'cancelled'
                    AND a1.appointment_date > CURDATE()) AS next_appointment_date,
                COALESCE((SELECT pe.care_status FROM ncd_program_enrollments pe
                           WHERE pe.patient_id = p.id AND pe.program = 'ncd'
                           ORDER BY pe.is_active DESC, pe.updated_at DESC LIMIT 1), 'active') AS care_status,
                CASE
                  WHEN EXISTS(SELECT 1 FROM ncd_patient_conditions x WHERE x.patient_id=p.id AND x.status='active' AND x.control_status='uncontrolled') THEN 'uncontrolled'
                  WHEN EXISTS(SELECT 1 FROM ncd_patient_conditions x WHERE x.patient_id=p.id AND x.status='active' AND x.control_status='controlled') THEN 'controlled'
                  ELSE 'unknown'
                END AS control_status,
                p.is_active,
                /* This schema is normalized: conditions carry condition_id ->
                   condition_catalog, and there is no patient_diagnoses table.
                   The old identifiers threw, and safe_endpoint degraded every
                   ?q= search to the empty placeholder - so patient search
                   silently returned nothing (found while porting the screening
                   modal, which searches through this branch). */
                (SELECT GROUP_CONCAT(cc.name SEPARATOR ', ')
                   FROM ncd_patient_conditions pc
                   JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
                  WHERE pc.patient_id = p.id AND pc.status = 'active') AS conditions_text,
                NULL AS diagnoses_text,
                EXISTS(SELECT 1 FROM " . MEDISOFT_DB . ".ncds WHERE client_id = p.medisoft_patient_id) AS is_medisoft_enrolled,
                lv.systolic_bp, lv.diastolic_bp, lv.measured_at AS latest_vital_at,
                NULL AS appointment_id,
                -- Walk-in stage detection (same pipeline as the daily queue).
                CASE
                  WHEN EXISTS(SELECT 1 FROM ncd_lab_results lr
                               JOIN ncd_lab_order_tests lot ON lot.id = lr.lab_order_test_id
                               JOIN ncd_lab_orders lo2 ON lo2.id = lot.lab_order_id AND lo2.voided_at IS NULL
                              WHERE lr.patient_id = p.id AND DATE(lr.resulted_at) = CURDATE()) THEN 'result_ready'
                  WHEN EXISTS(SELECT 1 FROM ncd_lab_orders lo3
                              WHERE lo3.patient_id = p.id AND lo3.voided_at IS NULL
                                AND lo3.status <> 'cancelled'
                                AND DATE(lo3.ordered_at) = CURDATE()) THEN 'in_lab'
                  WHEN EXISTS(SELECT 1 FROM ncd_visit_checkins vc WHERE vc.patient_id=p.id AND vc.program='ncd' AND vc.checkin_date = CURDATE()) THEN 'arrived'
                  WHEN EXISTS(SELECT 1 FROM ncd_vitals v WHERE v.patient_id=p.id AND v.voided_at IS NULL AND DATE(v.measured_at) = CURDATE()) THEN 'arrived'
                  ELSE NULL
                END AS effective_status
             FROM ncd_patients p
             LEFT JOIN ncd_v_latest_vitals lv ON lv.patient_id = p.id
             WHERE p.deleted_at IS NULL
                             AND COALESCE(p.is_active, 1) = 1
               AND (
                 p.full_name LIKE :like1
                 OR p.phone LIKE :like2
                 OR p.patient_code LIKE :like3
                 OR EXISTS(SELECT 1 FROM ncd_patient_identifiers pi WHERE pi.patient_id = p.id AND pi.id_value LIKE :like4)
                 OR CAST(p.medisoft_patient_id AS CHAR) LIKE :like5
               )
             ORDER BY p.full_name
             LIMIT 25",
            ['like1' => $like, 'like2' => $like, 'like3' => $like, 'like4' => $like, 'like5' => $like]
        );
        json_response(['ok' => true, 'mode' => 'search', 'q' => trim($q), 'data' => $rows]);
        return;
    }

    $date = query_param('date', date('Y-m-d'));

    // pull results the lab has already entered, so the row badges (In lab / Results ready) are current
    try { ncd_sync_pending_lab_results((string) $date); } catch (Throwable $e) { error_log('[worklist] lab sync: ' . $e->getMessage()); }

    $facilityId = query_param('facility_id', null);
    $district = query_param('district', null);

    // ---- JIT Sync: Medisoft Reception (Service 10) to Hearts360 Walk-ins ----
    // 2026-11-24 (perf): the page re-polls every 15 s and every open tab used to re-run this whole
    // per-client sync (a new MySQL connection + 2-4 queries + a log write per walk-in) on every
    // load. Run it at most once per 20 s per day, shared by all users; the stamp is written first so
    // concurrent requests skip it. ?fresh=1 forces it.
    $jitStamp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h360_jitsync_' . date('Y-m-d') . '.stamp';
    $jitDue = query_param('fresh') === '1'
        || !is_file($jitStamp) || (time() - (int) @filemtime($jitStamp)) >= 20;
    if ($date === date('Y-m-d') && $jitDue) {
        @touch($jitStamp);
        try {
            // Ensure any brand new NCD clients mapped in Medisoft today are pulled down FIRST
            if (function_exists('sync_new_ncd_clients')) {
                sync_new_ncd_clients();
            }

            $mConn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
            if ($mConn) {
                @mysqli_select_db($mConn, MEDISOFT_DB);
                $today = date('Y-m-d');
                $jitSql = "SELECT DISTINCT client_id FROM " . MEDISOFT_DB . ".clientts"
                    . " WHERE " . $ctDateCol . " >= '" . mysqli_real_escape_string($mConn, $today) . "'"
                    . " AND " . $ctDateCol . " < '" . date('Y-m-d', strtotime($today . ' +1 day')) . "'"
                    . " AND " . $ctServiceCol . " = 10"
                    . ($ctDeletedCol ? (" AND (" . $ctDeletedCol . " IS NULL OR " . $ctDeletedCol . " = 0)") : "");
                $q = mysqli_query($mConn, $jitSql);
                if ($q) {
                    $pdo = db();
                    while ($row = mysqli_fetch_assoc($q)) {
                        $clientId = (int)$row['client_id'];
                        if ($clientId > 0) {
                            $stmt = $pdo->query("SELECT id FROM ncd_patients WHERE medisoft_patient_id = $clientId LIMIT 1");
                            $pId = $stmt ? $stmt->fetchColumn() : null;
                            
                            if (!$pId) {
                                $cQuery = mysqli_query($mConn, "SELECT * FROM patients WHERE patient_id = $clientId LIMIT 1");
                                if ($cQuery && $cRow = mysqli_fetch_assoc($cQuery)) {
                                    $code = 'MS-' . $clientId;
                                    $name = $cRow['beneficiary'] ?? $cRow['names'] ?? $cRow['name'] ?? $cRow['patient_name'] ?? 'Unknown Patient';
                                    $sex = 'Unknown';
                                    if (isset($cRow['sex'])) { $sex = ($cRow['sex'] == 1 || $cRow['sex'] == 'Male' || $cRow['sex'] == 'M') ? 'Male' : 'Female'; }
                                    elseif (stripos($cRow['gender'] ?? '', 'Male') !== false) { $sex = 'Male'; }
                                    elseif (stripos($cRow['gender'] ?? '', 'Female') !== false) { $sex = 'Female'; }
                                    $dob = ($cRow['age'] ?? $cRow['date_of_birth'] ?? null);
                                    if (!$dob || !strtotime($dob)) $dob = null;
                                    $phone = $cRow['tel'] ?? $cRow['telephone'] ?? $cRow['phone'] ?? null;
                                    
                                    $ins = $pdo->prepare("INSERT INTO ncd_patients (patient_code, full_name, sex, date_of_birth, phone, medisoft_patient_id, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
                                    $ins->execute([$code, $name, $sex, $dob, $phone, $clientId]);
                                    $pId = $pdo->lastInsertId();
                                    
                                }
                            }

                            if ($pId) {
                                $appStmt = $pdo->query("SELECT id FROM ncd_appointments WHERE patient_id = $pId AND appointment_date = '$today'");
                                $exists = $appStmt ? $appStmt->fetchColumn() : null;
                                if (!$exists) {
                                    $fac = 1;
                                    // Some deployments do not have a `settings` table.
                                    // Use default_facility_id when available, else fall back to
                                    // the first active facility (or 1 as a last resort).
                                    try {
                                        $facStmt = $pdo->query("SELECT default_facility_id FROM settings LIMIT 1");
                                        $facVal = $facStmt ? $facStmt->fetchColumn() : null;
                                        if ($facVal) { $fac = (int) $facVal; }
                                    } catch (Throwable $e) {
                                        try {
                                            $fac2 = $pdo->query("SELECT id FROM ncd_facilities WHERE COALESCE(is_active,1)=1 ORDER BY id LIMIT 1");
                                            $facVal2 = $fac2 ? $fac2->fetchColumn() : null;
                                            if ($facVal2) { $fac = (int) $facVal2; }
                                        } catch (Throwable $e2) { /* keep fallback=1 */ }
                                    }
                                    try {
                                        $pdo->exec("INSERT INTO ncd_appointments (patient_id, facility_id, appointment_date, appointment_time, visit_type, status, source_key) VALUES ($pId, $fac, '$today', '08:00:00', 'ncd_followup', 'arrived', 'medisoft_walkin:{$clientId}:{$today}')");
                                    } catch (Exception $e) {
                                        file_put_contents(__DIR__ . '/sync.log', "Error inserting appt for $pId: " . $e->getMessage() . "\n", FILE_APPEND);
                                    }
                                } else {
                                    $pdo->exec("UPDATE ncd_appointments SET status = 'arrived' WHERE patient_id = $pId AND appointment_date = '$today' AND status = 'booked'");
                                }
                            }
                        }
                    }
                }
                mysqli_close($mConn);
            }
        } catch (Throwable $e) {
            error_log("Hearts360 JIT Sync Error: " . $e->getMessage());
            file_put_contents(__DIR__ . '/sync.log', "JIT sync fatal: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
    // -------------------------------------------------------------------------

    $dateEnd = date('Y-m-d', strtotime($date . ' +1 day'));
    $params = ['visit_date2_end' => $dateEnd, 'visit_date_bk' => $date, 'visit_date' => $date, 'visit_date2' => $date, 'd_c' => $date, 'd_c2' => $date, 'd_v' => $date, 'd_r' => $date, 'd_l' => $date];
    $scope = '';
    if ($facilityId !== null && $facilityId !== '' && ctype_digit((string) $facilityId)) {
        // Keep Medisoft-only/new clients visible even when local appointment is missing.
        $scope .= ' AND (a.facility_id = :facility_id OR a.facility_id IS NULL)';
        $params['facility_id'] = (int) $facilityId;
    }
    if ($district !== null && $district !== '') {
        $scope .= ' AND dist.name = :district';
        $params['district'] = $district;
    }
    
    // Add :d_v3 for the vitals fallback check
    $params['d_v3'] = $date;
        $newClientFallbackUnion = '';
        if ($date === date('Y-m-d')) {
                $params['visit_from'] = date('Y-m-d', strtotime($date . ' -30 days'));
            $params['visit_to_new'] = date('Y-m-d', strtotime($date . ' +1 day'));   // exclusive upper bound
                $newClientFallbackUnion = "
                        UNION
                        SELECT DISTINCT c1.client_id, DATE(c1." . $ctDateCol . ") AS visit_date
                        FROM " . MEDISOFT_DB . ".clientts c1
                        LEFT JOIN ncd_patients p1 ON p1.medisoft_patient_id = c1.client_id
                WHERE c1." . $ctDateCol . " >= :visit_from AND c1." . $ctDateCol . " < :visit_to_new
                            AND c1." . $ctServiceCol . " = 10
                            " . ($ctDeletedCol ? (" AND (c1." . $ctDeletedCol . " IS NULL OR c1." . $ctDeletedCol . " = 0)") : "") . "
                            AND (
                                        p1.id IS NULL
                                        OR NOT EXISTS(
                                                SELECT 1 FROM ncd_program_enrollments pef
                                                WHERE pef.patient_id = p1.id
                                                    AND pef.program = 'ncd'
                                                    AND pef.is_active = 1
                                                    AND COALESCE(pef.care_status, 'active') = 'active'
                                        )
                            )";
        }

    /* 2026-11-24 (perf): with 2 patients in the queue the page still took seconds, because three
       derived tables below were built over EVERY patient before being joined to the queue:
         - a GROUP BY over Medisoft's whole view_ncd_clients (cross-database view),
         - the "latest vitals" aggregate over all of ncd_vitals,
         - the active-conditions GROUP_CONCAT over all patients.
       Resolve the queue's Medisoft ids (and local ids) first - a cheap, indexed query - and
       restrict those derived tables to them. The rows returned are unchanged. */
    $baseIdSql = "SELECT p0.medisoft_patient_id AS client_id
                    FROM ncd_appointments a0 JOIN ncd_patients p0 ON p0.id = a0.patient_id
                   WHERE a0.appointment_date = :visit_date AND a0.status <> 'cancelled' AND p0.medisoft_patient_id IS NOT NULL
                  UNION
                  SELECT c0.client_id FROM " . MEDISOFT_DB . ".clientts c0
                   WHERE c0." . $ctDateCol . " >= :visit_date2 AND c0." . $ctDateCol . " < :visit_date2_end
                     AND c0." . $ctServiceCol . " = 10 " . str_replace('c.', 'c0.', $ctDeletedClause)
        . ($newClientFallbackUnion !== ''
            ? " UNION SELECT c1.client_id FROM " . MEDISOFT_DB . ".clientts c1
                 WHERE c1." . $ctDateCol . " >= :visit_from AND c1." . $ctDateCol . " < :visit_to_new
                   AND c1." . $ctServiceCol . " = 10"
                . ($ctDeletedCol ? (" AND (c1." . $ctDeletedCol . " IS NULL OR c1." . $ctDeletedCol . " = 0)") : '')
            : '');
    $idParams = ['visit_date' => $date, 'visit_date2' => $date, 'visit_date2_end' => $dateEnd];
    if ($newClientFallbackUnion !== '') { $idParams['visit_from'] = $params['visit_from']; $idParams['visit_to_new'] = $params['visit_to_new']; }
    $clientIds = array_values(array_unique(array_filter(array_map('intval',
        array_column(run_select($baseIdSql, $idParams), 'client_id')))));
    $clientIdList = $clientIds ? implode(',', $clientIds) : '0';
    $localIds = $clientIds
        ? array_map('intval', array_column(run_select("SELECT id FROM ncd_patients WHERE medisoft_patient_id IN ($clientIdList)"), 'id'))
        : [];
    $localIdList = $localIds ? implode(',', $localIds) : '0';
    $vncView = "(SELECT patient_id, MAX(" . $vncNameCol . ") AS " . $vncNameCol . ", MAX(" . $vncGenderCol . ") AS " . $vncGenderCol
        . ($vncDobCol ? (", MAX(" . $vncDobCol . ") AS " . $vncDobCol) : '')
        . ", MAX(" . $vncPhoneCol . ") AS " . $vncPhoneCol . " FROM " . MEDISOFT_DB . ".view_ncd_clients"
        . " WHERE patient_id IN (" . $clientIdList . ") GROUP BY patient_id)";

    $rows = run_select(
        "SELECT
            COALESCE(a.appointment_date, DATE(c." . $ctDateCol . "), base.visit_date) AS visit_date,
            '08:00' AS scheduled_at,
            COALESCE(
                " . ($ctTimeCol ? ("NULLIF(TIME(c." . $ctTimeCol . "), '00:00:00')") : "NULL") . ",
                (SELECT DATE_FORMAT(vc.created_at, '%H:%i')
                     FROM ncd_visit_checkins vc
                    WHERE vc.patient_id=p.id AND vc.program='ncd' AND vc.checkin_date = :d_c2
                    ORDER BY vc.created_at DESC LIMIT 1),
                (SELECT DATE_FORMAT(MIN(vit.measured_at), '%H:%i')
                     FROM ncd_vitals vit 
                    WHERE vit.patient_id=p.id AND vit.voided_at IS NULL AND DATE(vit.measured_at) = :d_v3),
                'Not yet arrived'
            ) AS arrival_time,
            COALESCE(a.status, 'booked') AS appointment_status,
            'ncd_followup' AS visit_type,
            1 AS facility_id,
            COALESCE((SELECT NULLIF(TRIM(ad.hc), '') FROM " . MEDISOFT_DB . ".address ad ORDER BY ad.address_id LIMIT 1), (SELECT NULLIF(TRIM(ad.hospital), '') FROM " . MEDISOFT_DB . ".address ad ORDER BY ad.address_id LIMIT 1), 'Health centre') AS facility_name,  /* was hard-coded 'Kinyinya Health Center' (2026-09-23) */
            (SELECT NULLIF(TRIM(ad.district), '') FROM " . MEDISOFT_DB . ".address ad ORDER BY ad.address_id LIMIT 1) AS district,
            p.id AS patient_id,
            COALESCE(
                NULLIF(CASE WHEN p.patient_code LIKE 'MS-%' THEN SUBSTRING(p.patient_code, 4) ELSE p.patient_code END, ''),
                CAST(base.client_id AS CHAR)
            ) AS patient_code,
            " . $vncNameExpr . " AS full_name,
            v." . $vncGenderCol . " AS gender,
            " . $vncDobExpr . " AS date_of_birth,
            " . $vncPhoneExpr . " AS phone,
                        CASE
                            WHEN p.id IS NULL THEN 'pending'
                            WHEN EXISTS(
                                SELECT 1 FROM ncd_program_enrollments pe0
                                 WHERE pe0.patient_id = p.id
                                     AND pe0.program = 'ncd'
                                     AND pe0.is_active = 1
                                     AND COALESCE(pe0.care_status, 'active') = 'active'
                            ) THEN COALESCE((SELECT pe.care_status FROM ncd_program_enrollments pe
                                                                WHERE pe.patient_id = p.id AND pe.program = 'ncd'
                                                                ORDER BY pe.is_active DESC, pe.updated_at DESC LIMIT 1), 'active')
                            ELSE 'pending'
                        END AS care_status,
                        CASE
                            WHEN p.id IS NULL THEN 0
                            WHEN EXISTS(
                                SELECT 1 FROM ncd_program_enrollments pe1
                                 WHERE pe1.patient_id = p.id
                                     AND pe1.program = 'ncd'
                                     AND pe1.is_active = 1
                                     AND COALESCE(pe1.care_status, 'active') = 'active'
                            ) THEN 1
                            ELSE 0
                        END AS has_local_enrollment,
            CASE
              WHEN lv.systolic_bp >= 140 OR lv.diastolic_bp >= 90 OR lv.blood_glucose >= 200 THEN 'uncontrolled'
              WHEN lv.systolic_bp IS NOT NULL OR lv.diastolic_bp IS NOT NULL OR lv.blood_glucose IS NOT NULL THEN 'controlled'
              ELSE 'unknown'
            END AS control_status,
            lv.systolic_bp,
            lv.diastolic_bp,
            lv.blood_glucose,
            cond.condition_text AS conditions_text,
                        " . ($hasMedisoftDx ? 'nd.ncd_diagnoses' : 'NULL') . " AS ncd_diagnoses,
            (SELECT pi.id_value FROM ncd_patient_identifiers pi
              WHERE pi.patient_id = p.id AND pi.id_type = 'national_id'
              ORDER BY pi.is_primary DESC LIMIT 1) AS national_id,
            EXISTS(SELECT 1 FROM " . MEDISOFT_DB . ".ncds WHERE client_id = p.medisoft_patient_id) AS is_medisoft_enrolled,
            a.id AS appointment_id,
                        base.client_id AS medisoft_patient_id,
                        -- 2026-09-28: 1 = a Medisoft client from an EARLIER day still waiting for NCD
                        -- enrolment (the 30-day list), not a patient of this day
                        (base.visit_date < :visit_date_bk) AS is_backlog,
            CASE
              WHEN EXISTS(SELECT 1 FROM ncd_encounters e WHERE e.patient_id=p.id AND DATE(e.encounter_date)=base.visit_date AND e.status='closed') THEN 'completed'
              WHEN a.status = 'completed' THEN 'completed'
              -- Results ready is decided by lab_results, not by an order's
              -- status field: lab_results is where results actually land
              -- (Medisoft results are synced into it by ncd_sync_lab_results),
              -- and it is the same source the KPI card and the walk-in search
              -- branch above both read.
              WHEN EXISTS(SELECT 1 FROM ncd_lab_results lr
                            JOIN ncd_lab_order_tests lot ON lot.id = lr.lab_order_test_id
                            JOIN ncd_lab_orders lo ON lo.id = lot.lab_order_id AND lo.voided_at IS NULL
                           WHERE lr.patient_id = p.id AND DATE(lr.resulted_at) = :d_r) THEN 'result_ready'
              WHEN EXISTS(SELECT 1 FROM ncd_lab_orders lo WHERE lo.patient_id = p.id AND lo.voided_at IS NULL AND lo.status <> 'cancelled' AND DATE(lo.ordered_at) = :d_l) THEN 'in_lab'
                            WHEN " . ($ctMouvementCol ? ("c." . $ctMouvementCol . " IS NOT NULL") : "0=1") . " THEN 'arrived'
              WHEN EXISTS(SELECT 1 FROM ncd_visit_checkins vc WHERE vc.patient_id=p.id AND vc.program='ncd' AND vc.checkin_date = :d_c) THEN 'arrived'
              WHEN EXISTS(SELECT 1 FROM ncd_vitals vit WHERE vit.patient_id=p.id AND vit.voided_at IS NULL AND DATE(vit.measured_at) = :d_v) THEN 'arrived'
              WHEN a.status = 'arrived' THEN 'arrived'
              ELSE COALESCE(a.status, 'booked')
            END AS effective_status
        FROM (
                        SELECT p0.medisoft_patient_id AS client_id, a0.appointment_date AS visit_date
                            FROM ncd_appointments a0
                            JOIN ncd_patients p0 ON p0.id = a0.patient_id
                         WHERE a0.appointment_date = :visit_date
                             AND a0.status <> 'cancelled'
                             AND p0.medisoft_patient_id IS NOT NULL
            UNION
                        SELECT c0.client_id, DATE(c0." . $ctDateCol . ") AS visit_date
                            FROM " . MEDISOFT_DB . ".clientts c0
                         WHERE c0." . $ctDateCol . " >= :visit_date2 AND c0." . $ctDateCol . " < :visit_date2_end
                             AND c0." . $ctServiceCol . " = 10
                             " . str_replace('c.', 'c0.', $ctDeletedClause) . "
                        $newClientFallbackUnion
        ) base
        LEFT JOIN " . $vncView . " v ON base.client_id = v.patient_id
        LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = base.client_id
                LEFT JOIN " . MEDISOFT_DB . ".clientts c ON c.client_id = base.client_id AND c." . $ctDateCol . " >= base.visit_date AND c." . $ctDateCol . " < base.visit_date + INTERVAL 1 DAY AND c." . $ctServiceCol . " = 10 $ctJoinDeletedClause
        LEFT JOIN ncd_patients p ON p.medisoft_patient_id = base.client_id
        LEFT JOIN ncd_appointments a ON a.patient_id = p.id AND a.appointment_date = base.visit_date AND a.status <> 'cancelled'
        LEFT JOIN (
            SELECT vit.patient_id, vit.systolic_bp, vit.diastolic_bp, COALESCE(vit.fbs_mg_dl, vit.rbs_mg_dl) AS blood_glucose
            FROM ncd_vitals vit
            INNER JOIN (
                SELECT patient_id, MAX(measured_at) AS max_ts FROM ncd_vitals
                 WHERE voided_at IS NULL AND patient_id IN (" . $localIdList . ") GROUP BY patient_id
            ) lv_latest ON lv_latest.patient_id = vit.patient_id AND lv_latest.max_ts = vit.measured_at
            WHERE vit.voided_at IS NULL AND vit.patient_id IN (" . $localIdList . ")
        ) lv ON lv.patient_id = p.id
        LEFT JOIN (
            SELECT pc.patient_id, GROUP_CONCAT(DISTINCT cc.name ORDER BY cc.name SEPARATOR ', ') AS condition_text
            FROM ncd_patient_conditions pc
            JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
            WHERE pc.status = 'active' AND pc.patient_id IN (" . $localIdList . ")
            GROUP BY pc.patient_id
        ) cond ON cond.patient_id = p.id
        " . ($hasMedisoftDx ? ("LEFT JOIN " . MEDISOFT_DB . ".ncd_diagnoses nd ON nd.patient_id = base.client_id") : "") . "
        WHERE 1=1 $scope
        ORDER BY arrival_time ASC, full_name",
        $params
    );

    $unique = [];
    foreach ($rows as $row) {
        $pid = $row['patient_code'];
        // One row per patient. When a patient is both on this day and on the
        // 30-day enrolment list, keep THIS DAY's row (its visit, time, status).
        if (!isset($unique[$pid]) || (!empty($unique[$pid]['is_backlog']) && empty($row['is_backlog']))) {
            $unique[$pid] = $row;
        }
    }
    $rows = array_values($unique);

    if (empty($rows)) {
        // Fallback shape: if stricter joins produce no rows, return the raw
        // service-10 queue mapped to the same output columns.
        $rows = run_select(
            "SELECT
                base.visit_date,
                '08:00' AS scheduled_at,
                'Not yet arrived' AS arrival_time,
                'booked' AS appointment_status,
                'ncd_followup' AS visit_type,
                1 AS facility_id,
                COALESCE((SELECT NULLIF(TRIM(ad.hc), '') FROM " . MEDISOFT_DB . ".address ad ORDER BY ad.address_id LIMIT 1), (SELECT NULLIF(TRIM(ad.hospital), '') FROM " . MEDISOFT_DB . ".address ad ORDER BY ad.address_id LIMIT 1), 'Health centre') AS facility_name,
                (SELECT NULLIF(TRIM(ad.district), '') FROM " . MEDISOFT_DB . ".address ad ORDER BY ad.address_id LIMIT 1) AS district,
                p.id AS patient_id,
                COALESCE(NULLIF(p.patient_code, ''), CAST(base.client_id AS CHAR)) AS patient_code,
                " . $vncNameExpr . " AS full_name,
                v." . $vncGenderCol . " AS gender,
                " . $vncDobExpr . " AS date_of_birth,
                " . $vncPhoneExpr . " AS phone,
                CASE
                    WHEN p.id IS NULL THEN 'pending'
                    WHEN EXISTS(
                        SELECT 1 FROM ncd_program_enrollments pe0
                        WHERE pe0.patient_id = p.id
                          AND pe0.program = 'ncd'
                          AND pe0.is_active = 1
                          AND COALESCE(pe0.care_status, 'active') = 'active'
                    ) THEN 'active'
                    ELSE 'pending'
                END AS care_status,
                CASE
                    WHEN p.id IS NULL THEN 0
                    WHEN EXISTS(
                        SELECT 1 FROM ncd_program_enrollments pe1
                        WHERE pe1.patient_id = p.id
                          AND pe1.program = 'ncd'
                          AND pe1.is_active = 1
                          AND COALESCE(pe1.care_status, 'active') = 'active'
                    ) THEN 1
                    ELSE 0
                END AS has_local_enrollment,
                'unknown' AS control_status,
                NULL AS systolic_bp,
                NULL AS diastolic_bp,
                NULL AS blood_glucose,
                COALESCE(cond.condition_text, '') AS conditions_text,
                " . ($hasMedisoftDx ? 'nd.ncd_diagnoses' : 'NULL') . " AS ncd_diagnoses,
                (SELECT pi.id_value FROM ncd_patient_identifiers pi
                  WHERE pi.patient_id = p.id AND pi.id_type = 'national_id'
                  ORDER BY pi.is_primary DESC LIMIT 1) AS national_id,
                EXISTS(SELECT 1 FROM " . MEDISOFT_DB . ".ncds WHERE client_id = p.medisoft_patient_id) AS is_medisoft_enrolled,
                NULL AS appointment_id,
                'booked' AS effective_status,
                base.client_id AS medisoft_patient_id
             FROM (
                SELECT p0.medisoft_patient_id AS client_id, a0.appointment_date AS visit_date
                  FROM ncd_appointments a0
                  JOIN ncd_patients p0 ON p0.id = a0.patient_id
                 WHERE a0.appointment_date = :visit_date
                   AND a0.status <> 'cancelled'
                   AND p0.medisoft_patient_id IS NOT NULL
                UNION
                SELECT c0.client_id, DATE(c0." . $ctDateCol . ") AS visit_date
                  FROM " . MEDISOFT_DB . ".clientts c0
                 WHERE c0." . $ctDateCol . " >= :visit_date2 AND c0." . $ctDateCol . " < :visit_date2_end
                   AND c0." . $ctServiceCol . " = 10
                   " . str_replace('c.', 'c0.', $ctDeletedClause) . "
             ) base
             LEFT JOIN " . $vncView . " v ON v.patient_id = base.client_id
             LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = base.client_id
             LEFT JOIN ncd_patients p ON p.medisoft_patient_id = base.client_id
             LEFT JOIN (
                SELECT pc.patient_id, GROUP_CONCAT(DISTINCT cc.name ORDER BY cc.name SEPARATOR ', ') AS condition_text
                FROM ncd_patient_conditions pc
                JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
                WHERE pc.status = 'active' AND pc.patient_id IN (" . $localIdList . ")
                GROUP BY pc.patient_id
             ) cond ON cond.patient_id = p.id
             " . ($hasMedisoftDx ? ("LEFT JOIN " . MEDISOFT_DB . ".ncd_diagnoses nd ON nd.patient_id = base.client_id") : "") . "
             ORDER BY full_name",
            ['visit_date' => $date, 'visit_date2' => $date, 'visit_date2_end' => $dateEnd]
        );
    }

    json_response(['ok' => true, 'date' => $date, 'data' => $rows]);
}, 'worklist');

