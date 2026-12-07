<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

/**
 * Patient Overview aggregate (read-only clinical snapshot).
 *
 * GET api/patient-overview.php?patient_id=… | patient_code=MS-…
 *
 * Returns ONE payload assembled from every clinical table so the Care modal's
 * Overview tab can render a real-time snapshot without N round-trips:
 *   patient, conditions, active_diagnoses, latest_vitals, recent_labs,
 *   medications, next_appointment, missed_appointments, recent_encounters,
 *   transfer, complaints, and server-derived control_status / adherence / alerts.
 *
 * All reads are non-voided + newest-first and scoped to the resolved patient id,
 * so the Overview never mixes old encounters with the current snapshot.
 */

safe_endpoint(function (): void {
    require_method(['GET']);
    $pid = resolve_patient_id($_GET);
    if (!$pid) { json_error('patient_id or patient_code is required', 400); }

    // Sync lab results from Medisoft before retrieving
    require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
    ncd_sync_lab_results(db(), $pid);

    overview_build($pid);
}, 'patient-overview');

function overview_build(int $pid): void {

    /* ---- 1. Demographics --------------------------------------------------- */
    // Demographics. Some optional columns (emergency contact, address) were added
    // by later migrations that may not be applied on every install, so they are
    // feature-detected to keep the Overview resilient to schema drift.
    $optCols = '';
    foreach (['address_line', 'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation', 'pregnancy_status', 'on_contraception', 'smoking_status'] as $col) {
        if (column_exists('ncd_patients', $col)) { $optCols .= ", p.$col"; }
    }
    // view_ncd_clients column names differ per install (patient_name vs name,
    // last_ncd_visit vs last_visit_date, age vs date_of_birth …) — introspect
    // exactly as api/patients.php does. Hardcoding v.patient_name made THIS
    // WHOLE ENDPOINT throw "Unknown column" on installs whose view says `name`,
    // and safe_endpoint degraded every care-modal Overview to the demo data.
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
    $vncDobExpr = $vncDobCol ? ('v.' . $vncDobCol) : 'NULL';
    $vncAgeExpr = $vncAgeCol
        ? ("CASE
                WHEN v." . $vncAgeCol . " REGEXP '^[0-9]{4}-[0-9]{1,2}-[0-9]{1,2}$'
                    THEN TIMESTAMPDIFF(YEAR, STR_TO_DATE(v." . $vncAgeCol . ", '%Y-%m-%d'), CURDATE())
                ELSE v." . $vncAgeCol . "
           END")
        : ($vncDobCol ? ('TIMESTAMPDIFF(YEAR, v.' . $vncDobCol . ', CURDATE())') : 'NULL');
    $vncLastVisitExpr = $vncLastVisitCol ? ('v.' . $vncLastVisitCol) : 'NULL';

    $patientRows = run_select(
        "SELECT COALESCE(p.id, v.patient_id) AS id, COALESCE(p.patient_code, CONCAT('MS-', v.patient_id)) AS patient_code,
                COALESCE(NULLIF(TRIM(v." . $vncNameCol . "), ''), NULLIF(TRIM(mp.beneficiary), ''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), '')) AS full_name,
                v." . $vncGenderCol . " AS sex, " . $vncDobExpr . " AS date_of_birth,
                COALESCE(NULLIF(TRIM(v." . $vncPhoneCol . "), ''), NULLIF(TRIM(mp.tel), '')) AS phone,
                v.patient_id AS medisoft_patient_id,
                NULLIF(TRIM(mp.nida), '') AS nida,
                (SELECT MAX(up.upid) FROM " . MEDISOFT_DB . ".upid_patients up WHERE up.patient_id = v.patient_id) AS upid,
                COALESCE(p.is_active, 1) AS is_active,
                (" . $vncAgeExpr . ") AS age,
                COALESCE(e.care_status, 'active') AS care_status,
                " . $vncLastVisitExpr . " AS last_visit_at, e.enrollment_date, e.facility_id,
                f.name AS facility_name
           FROM " . MEDISOFT_DB . ".view_ncd_clients v
           LEFT JOIN (
               SELECT medisoft_patient_id, MIN(id) AS id FROM ncd_patients WHERE medisoft_patient_id IS NOT NULL GROUP BY medisoft_patient_id
           ) p_map ON p_map.medisoft_patient_id = v.patient_id
           LEFT JOIN ncd_patients p ON p.id = p_map.id
           LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = v.patient_id
           LEFT JOIN ncd_program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
           LEFT JOIN ncd_facilities f          ON f.id = e.facility_id
          WHERE (p.id = :pid OR v.patient_id = :pid2)
          LIMIT 1",
        ['pid' => $pid, 'pid2' => $pid]
    );
    if (!$patientRows) {
        json_error('Patient not found', 404, ['patient_id' => $pid]);
    }
    $patient = $patientRows[0];

    if (!empty($patient['medisoft_patient_id'])) {
        $enrolled = run_select("SELECT id FROM " . MEDISOFT_DB . ".ncds WHERE client_id = :mid LIMIT 1", ['mid' => $patient['medisoft_patient_id']]);
        $patient['is_medisoft_enrolled'] = !empty($enrolled);
    } else {
        $patient['is_medisoft_enrolled'] = false;
    }

    /* ---- 2. Problem list (conditions + cached control status) -------------- */
    $conditions = run_select(
        "SELECT pc.condition_id, pc.diagnosis_date, pc.status, pc.control_status,
                c.name AS condition_name, c.code AS condition_code
           FROM ncd_patient_conditions pc
           JOIN ncd_condition_catalog c ON c.id = pc.condition_id
          WHERE pc.patient_id = :pid AND pc.status = 'active'
          ORDER BY pc.diagnosis_date ASC, pc.id ASC",
        ['pid' => $pid]
    );

    /* ---- 3. Active diagnoses (encounter_diagnoses, dedup by title) --------- */
    $activeDiagnoses = run_select(
        "SELECT id, icd11_code, diagnosis_title, diagnosis_status, is_chronic,
                severity, onset_date, diagnosed_at
           FROM ncd_encounter_diagnoses
          WHERE patient_id = :pid AND voided_at IS NULL
            AND diagnosis_status IN ('Active','Suspected')
          ORDER BY (diagnosis_status='Active') DESC, diagnosed_at DESC",
        ['pid' => $pid]
    );
    // Dedup by title keeping the most clinically-relevant (Active first, newest).
    $seen = [];
    $activeDiagnoses = array_values(array_filter($activeDiagnoses, function ($d) use (&$seen) {
        $key = strtolower(trim($d['diagnosis_title']));
        if (isset($seen[$key])) { return false; }
        $seen[$key] = true;
        return true;
    }));

    /* ---- 4. Latest vitals -------------------------------------------------- */
    ncd_sync_vitals(db(), $pid);
    $vitalsRows = run_select(
        "SELECT id, encounter_id, systolic_bp, diastolic_bp, pulse, temperature_c,
                weight_kg, height_cm, bmi, spo2, fbs_mg_dl, rbs_mg_dl,
                respiratory_rate, waist_cm, clinical_note, measured_at
           FROM ncd_vitals
          WHERE patient_id = :pid AND voided_at IS NULL
          ORDER BY measured_at DESC, id DESC
          LIMIT 1",
        ['pid' => $pid]
    );
    $latestVitals = $vitalsRows[0] ?? null;

    /* ---- Last 2 visits (encounters) -- scope for meds + labs --------------- */
    // "Recent medications" and "Recent lab results" are limited to the patient's
    // two most recent non-voided encounters so the Overview reflects current care
    // rather than the entire history.
    $last2 = run_select(
        "SELECT id FROM ncd_encounters
          WHERE patient_id = :pid AND status <> 'voided'
          ORDER BY encounter_date DESC, id DESC
          LIMIT 2",
        ['pid' => $pid]
    );
    $encIds = array_map('intval', array_column($last2, 'id'));
    // Inline int list is safe (values are ints from our own query). '0' matches none.
    $encInList = $encIds ? implode(',', $encIds) : '0';

    /* ---- 5. Recent labs: formal results + POC rapid tests + pending orders */
    // Three sources merged into one newest-first list so the Overview shows the
    // full picture: resulted formal labs, point-of-care (nurse rapid) results,
    // AND ordered tests that are still awaiting a result.
    // Most recent formal results (newest first). NOTE: scoped by patient, NOT by
    // encounter — backfilled/real lab_orders often have encounter_id = NULL, so an
    // encounter-scoped filter would hide real results. "Recent" = newest by date.
    $labRows = [];
    if (table_exists('ncd_lab_results')) {
        $labRows = run_select(
            "SELECT lr.result_value, lr.result_numeric, lr.result_unit, lr.result_flag,
                    lr.resulted_at AS dt, t.name AS test_name, t.code AS test_code,
                    'lab' AS source, 'result_ready' AS test_status
               FROM ncd_lab_results lr
               JOIN ncd_lab_test_catalog t ON t.id = lr.test_id
              WHERE lr.patient_id = :pid AND DATE(lr.resulted_at) = CURDATE()
              ORDER BY lr.resulted_at DESC, lr.id DESC
              LIMIT 8",
            ['pid' => $pid]
        );
    }
    $pocRows = [];
    if (table_exists('ncd_rapid_tests')) {
        $pocRows = run_select(
            "SELECT r.result_value, NULL AS result_numeric, r.result_unit, r.result_flag,
                    r.performed_at AS dt, t.name AS test_name, t.code AS test_code,
                    'poc' AS source, 'result_ready' AS test_status
               FROM ncd_rapid_tests r
               LEFT JOIN ncd_lab_test_catalog t ON t.id = r.test_id
              WHERE r.patient_id = :pid AND DATE(r.performed_at) = CURDATE()
              ORDER BY r.performed_at DESC, r.id DESC
              LIMIT 8",
            ['pid' => $pid]
        );
    }
    $mpid = run_select("SELECT medisoft_patient_id FROM ncd_patients WHERE id = :p", ['p' => $pid])[0]['medisoft_patient_id'] ?? null;
    $medisoftLabRows = [];
    $medisoftLabRows = [];
    // Ordered lab tests still awaiting a result (no lab_results row, not cancelled).
    $pendingLabs = [];
    if (table_exists('ncd_lab_order_tests')) {
        $pendingLabs = run_select(
            "SELECT NULL AS result_value, NULL AS result_numeric, NULL AS result_unit,
                    'pending' AS result_flag, lo.ordered_at AS dt,
                    t.name AS test_name, t.code AS test_code,
                    'pending' AS source, lot.status AS test_status
               FROM ncd_lab_order_tests lot
               JOIN ncd_lab_orders lo           ON lo.id = lot.lab_order_id
               LEFT JOIN ncd_lab_test_catalog t ON t.id = lot.test_id
               LEFT JOIN (
                   SELECT r1.*
                   FROM ncd_lab_results r1
                   JOIN (
                       SELECT lab_order_test_id, MAX(id) AS max_id
                       FROM ncd_lab_results
                       GROUP BY lab_order_test_id
                   ) latest ON latest.max_id = r1.id
               ) lr ON lr.lab_order_test_id = lot.id
              WHERE lo.patient_id = :pid AND lo.voided_at IS NULL
                AND lot.status <> 'cancelled' AND lr.id IS NULL
                AND DATE(lo.ordered_at) = CURDATE()
              ORDER BY lo.ordered_at DESC, lot.id DESC
              LIMIT 8",
            ['pid' => $pid]
        );
        // No need to remove pending labs vs medisoft labs because ncd_sync_lab_results already marks them as result_ready
        $pendingLabs = array_values($pendingLabs);
    }
    $pendingLabCount = count($pendingLabs);
    // Merge newest-first; normalise the date alias to resulted_at used downstream.
    $recentLabs = array_merge($labRows, $pocRows, $pendingLabs);
    usort($recentLabs, function ($a, $b) {
        return strcmp((string) ($b['dt'] ?? ''), (string) ($a['dt'] ?? ''));
    });
    $recentLabs = array_slice($recentLabs, 0, 8);
    foreach ($recentLabs as &$labRow) { $labRow['resulted_at'] = $labRow['dt']; unset($labRow['dt']); }
    unset($labRow);

    /* ---- 6. Recent medications + dispensing status ------------------------ */
      $medications = [];
      if ($mpid) {
          $medView = run_select("SELECT current_medications, recent_medication_date FROM " . MEDISOFT_DB . ".view_ncd_medications WHERE patient_id = :mpid", ['mpid' => $mpid]);
          if (!empty($medView) && !empty($medView[0]['current_medications'])) {
              $medsStr = $medView[0]['current_medications'];
              $medsArr = array_filter(array_map('trim', explode(',', $medsStr)));
              foreach ($medsArr as $m) {
                  $medications[] = [
                      'id' => null,
                      'drug_name' => $m,
                      'medication_name' => $m,
                      'dose' => '',
                      'duration_days' => '',
                      'quantity' => '',
                      'instructions' => '',
                      'status' => 'dispensed', // Historical NCD Meds are considered dispensed
                      'action' => 'Continue',
                      'ordered_at' => $medView[0]['recent_medication_date'],
                      'frequency_name' => '',
                      'route_name' => '',
                      'dispensed_qty' => 0
                  ];
              }
          }
      }

    /* ---- 7. Appointments: next upcoming + missed count -------------------- */
    $nextAppointment = (run_select(
        "SELECT id, appointment_date, appointment_time, visit_type, reason, status
           FROM ncd_appointments
          WHERE patient_id = :pid
            AND status IN ('booked','rescheduled','arrived')
            AND appointment_date >= CURDATE()
          ORDER BY appointment_date ASC, appointment_time ASC
          LIMIT 1",
        ['pid' => $pid]
    ))[0] ?? null;

    $missedRow = run_select(
        "SELECT COUNT(*) AS missed_count,
                MAX(appointment_date) AS last_missed_date
           FROM ncd_appointments
          WHERE patient_id = :pid AND status = 'missed'",
        ['pid' => $pid]
    );
    $missedCount = (int) ($missedRow[0]['missed_count'] ?? 0);
    $lastMissedDate = $missedRow[0]['last_missed_date'] ?? null;

    // Attendance for adherence (last 12 months). Ground truth for "attended" is an
    // actual visit (a non-voided encounter / recorded vitals day), NOT the appointment
    // 'completed' flag — backfilled/real appointment statuses are unreliable (a kept
    // visit isn't always reflected as a 'completed' appointment, so status-only
    // counting scored patients with real visits as 0% attendance). "Missed" counts
    // only appointments marked missed on a day with NO visit (genuinely skipped).
    $attRow = run_select(
        "SELECT
            (SELECT COUNT(DISTINCT DATE(e.encounter_date))
               FROM ncd_encounters e
              WHERE e.patient_id = :p1 AND e.status <> 'voided'
                AND e.encounter_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                AND e.encounter_date < CURDATE()) AS attended,
            (SELECT COUNT(*)
               FROM ncd_appointments a
              WHERE a.patient_id = :p2 AND a.status = 'missed'
                AND a.appointment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                AND a.appointment_date < CURDATE()
                AND NOT EXISTS (SELECT 1 FROM ncd_encounters e2
                                 WHERE e2.patient_id = :p3 AND e2.status <> 'voided'
                                   AND DATE(e2.encounter_date) = a.appointment_date)) AS missed",
        ['p1' => $pid, 'p2' => $pid, 'p3' => $pid]
    );
    $attendance = [
        'completed'  => (int) ($attRow[0]['attended'] ?? 0),
        'missed'     => (int) ($attRow[0]['missed'] ?? 0),
        'total_past' => (int) ($attRow[0]['attended'] ?? 0) + (int) ($attRow[0]['missed'] ?? 0),
    ];

    // Medication collection (last 12 months) → adherence input. Only prescriptions
    // DUE for collection count — i.e. ordered before today, so a med prescribed at
    // today's visit and not yet dispensed is NOT treated as a refill miss. Drafts
    // and cancelled are excluded; partially_dispensed counts as half-collected.
    $rxRow = run_select(
        "SELECT
            COUNT(*) AS due,
            SUM(CASE WHEN status='dispensed' THEN 1
                     WHEN status='partially_dispensed' THEN 0.5 ELSE 0 END) AS collected
           FROM ncd_prescriptions
          WHERE patient_id = :pid AND voided_at IS NULL
            AND status NOT IN ('draft','cancelled')
            AND ordered_at < CURDATE()
            AND ordered_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)",
        ['pid' => $pid]
    );
    $refill = [
        'due'       => (int) ($rxRow[0]['due'] ?? 0),
        'collected' => (float) ($rxRow[0]['collected'] ?? 0),
    ];

    /* ---- 8. Recent encounters (follow-up history) ------------------------- */
    $recentEncounters = run_select(
        "SELECT e.id, e.encounter_type, e.status, e.control_status,
                e.clinician_note, e.encounter_date, e.closed_at,
                v.systolic_bp, v.diastolic_bp, v.fbs_mg_dl, v.rbs_mg_dl
           FROM ncd_encounters e
           LEFT JOIN ncd_vitals v ON v.id = (
                SELECT v2.id FROM ncd_vitals v2
                 WHERE v2.encounter_id = e.id AND v2.voided_at IS NULL
                 ORDER BY v2.measured_at DESC LIMIT 1)
          WHERE e.patient_id = :pid AND e.status <> 'voided'
          ORDER BY e.encounter_date DESC, e.id DESC
          LIMIT 5",
        ['pid' => $pid]
    );

    /* ---- 9. Transfer / referral (latest) ---------------------------------- */
    $transfer = null;
    if (table_exists('ncd_transfers')) {
        $hasTo = column_exists('ncd_transfers', 'to_facility_text');
        $destExpr = $hasTo ? 't.to_facility_text' : 'NULL';
        $transferRows = run_select(
            "SELECT t.id, t.status, t.transfer_date, t.reason, t.priority,
                    $destExpr AS destination_facility,
                    f.name AS to_facility_name
               FROM ncd_transfers t
               LEFT JOIN ncd_facilities f ON f.id = t.to_facility_id
              WHERE t.patient_id = :pid AND t.voided_at IS NULL
              ORDER BY t.transfer_date DESC, t.id DESC
              LIMIT 1",
            ['pid' => $pid]
        );
        $transfer = $transferRows[0] ?? null;
    }

    /* ---- 10. Complaints (latest encounter's chief/symptoms) --------------- */
    $complaints = [];
    if (table_exists('ncd_encounter_symptoms')) {
        $complaints = run_select(
            "SELECT es.role, es.severity, COALESCE(sc.name, es.other_text) AS complaint
               FROM ncd_encounter_symptoms es
               LEFT JOIN ncd_symptom_catalog sc ON sc.id = es.symptom_id
              WHERE es.encounter_id = (
                    SELECT id FROM ncd_encounters
                     WHERE patient_id = :pid AND status <> 'voided'
                     ORDER BY encounter_date DESC LIMIT 1)
                AND es.voided_at IS NULL
              ORDER BY FIELD(es.role,'chief','red_flag','symptom'), es.id",
            ['pid' => $pid]
        );
    }

    /* ---- 10b. Notes & assessments (consolidated, last 2 visits) ----------- */
    // Every per-visit note/assessment/counselling field the system captures —
    // clinician note, medication counselling, diagnosis impression, lab note,
    // complaint assessment and vitals note — gathered into one list so the
    // Overview surfaces them all instead of only the clinician note. Optional
    // columns/tables are feature-detected for schema-drift resilience.
    $notes = [];
    $hasCounsel = column_exists('ncd_encounters', 'counselling_note');
    $encNoteRows = run_select(
        "SELECT id, encounter_date, clinician_note" . ($hasCounsel ? ", counselling_note" : "") . "
           FROM ncd_encounters WHERE id IN ($encInList)",
        []
    );
    foreach ($encNoteRows as $e) {
        if (!empty($e['clinician_note'])) {
            $notes[] = ['source' => 'clinician', 'label' => 'Clinician note', 'note' => $e['clinician_note'], 'date' => $e['encounter_date']];
        }
        if ($hasCounsel && !empty($e['counselling_note'])) {
            $notes[] = ['source' => 'counselling', 'label' => 'Medication counselling', 'note' => $e['counselling_note'], 'date' => $e['encounter_date']];
        }
    }
    // Vitals clinical note (per measurement, within the last 2 encounters).
    foreach (run_select(
        "SELECT v.clinical_note, v.measured_at AS date
           FROM ncd_vitals v
          WHERE v.encounter_id IN ($encInList) AND v.voided_at IS NULL
            AND v.clinical_note IS NOT NULL AND v.clinical_note <> ''
          ORDER BY v.measured_at DESC", []) as $r) {
        $notes[] = ['source' => 'vitals', 'label' => 'Vitals note', 'note' => $r['clinical_note'], 'date' => $r['date']];
    }
    // Diagnosis impression (1:1 per encounter).
    if (table_exists('ncd_encounter_diagnosis_assessment')) {
        foreach (run_select(
            "SELECT a.impression_note, e.encounter_date AS date
               FROM ncd_encounter_diagnosis_assessment a JOIN ncd_encounters e ON e.id = a.encounter_id
              WHERE a.encounter_id IN ($encInList) AND a.impression_note IS NOT NULL AND a.impression_note <> ''", []) as $r) {
            $notes[] = ['source' => 'diagnosis', 'label' => 'Diagnosis impression', 'note' => $r['impression_note'], 'date' => $r['date']];
        }
    }
    // Lab note (1:1 per encounter).
    if (table_exists('ncd_encounter_lab_assessment')) {
        foreach (run_select(
            "SELECT a.lab_note, e.encounter_date AS date
               FROM ncd_encounter_lab_assessment a JOIN ncd_encounters e ON e.id = a.encounter_id
              WHERE a.encounter_id IN ($encInList) AND a.lab_note IS NOT NULL AND a.lab_note <> ''", []) as $r) {
            $notes[] = ['source' => 'lab', 'label' => 'Lab note', 'note' => $r['lab_note'], 'date' => $r['date']];
        }
    }
    // Complaint assessment (1:1 per encounter).
    if (table_exists('ncd_encounter_complaint_assessment')) {
        foreach (run_select(
            "SELECT a.assessment_note, e.encounter_date AS date
               FROM ncd_encounter_complaint_assessment a JOIN ncd_encounters e ON e.id = a.encounter_id
              WHERE a.encounter_id IN ($encInList) AND a.assessment_note IS NOT NULL AND a.assessment_note <> ''", []) as $r) {
            $notes[] = ['source' => 'complaint', 'label' => 'Complaint assessment', 'note' => $r['assessment_note'], 'date' => $r['date']];
        }
    }
    // Newest first.
    usort($notes, function ($a, $b) { return strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')); });

    /* =======================================================================
       DERIVED CLINICAL LOGIC (single source of truth — server side)
       ======================================================================= */
    $condWords = [];
    foreach ($conditions as $c) { $condWords[] = $c['condition_name']; }
    foreach ($activeDiagnoses as $d) { $condWords[] = $d['diagnosis_title']; }
    $conditionText = strtolower(implode(' ', $condWords));
    $hasHtn = strpos($conditionText, 'hypertens') !== false;
    $hasDm  = strpos($conditionText, 'diabet') !== false;

    $sys = $latestVitals['systolic_bp'] ?? null;
    $dia = $latestVitals['diastolic_bp'] ?? null;
    $fbs = $latestVitals['fbs_mg_dl'] ?? null;
    $rbs = $latestVitals['rbs_mg_dl'] ?? null;

    // Pull HbA1c from labs if present (better DM control marker than POC glucose).
    $hba1c = null;
    foreach ($recentLabs as $lab) {
        if (stripos($lab['test_name'], 'hba1c') !== false || stripos($lab['test_name'], 'a1c') !== false) {
            $hba1c = $lab['result_numeric'] !== null ? (float) $lab['result_numeric'] : null;
            break;
        }
    }

    $controlParts = [];
    $bpControlled = null;
    if ($hasHtn && $sys !== null && $dia !== null) {
        $bpControlled = ((int) $sys < 140 && (int) $dia < 90);
        $controlParts['hypertension'] = $bpControlled ? 'controlled' : 'uncontrolled';
    }
    $bsControlled = null;
    if ($hasDm) {
        if ($hba1c !== null) {
            $bsControlled = $hba1c < 7.0;
        } elseif ($fbs !== null) {
            $bsControlled = (float) $fbs < 126;
        } elseif ($rbs !== null) {
            $bsControlled = (float) $rbs < 200;
        }
        if ($bsControlled !== null) {
            $controlParts['diabetes'] = $bsControlled ? 'controlled' : 'uncontrolled';
        }
    }
    // Overall: uncontrolled if any tracked condition is uncontrolled; controlled
    // only if at least one is assessed and none uncontrolled; else unknown.
    $overallControl = 'unknown';
    if ($controlParts) {
        $overallControl = in_array('uncontrolled', $controlParts, true) ? 'uncontrolled' : 'controlled';
    }

    /* ---- Risk alerts (logical flags, prioritised) ------------------------- */
    $alerts = [];
    if ($bpControlled === false) {
        $alerts[] = ['level' => 'high', 'label' => 'Uncontrolled BP', 'detail' => "Latest {$sys}/{$dia} mmHg (≥140/90)"];
    }
    if ($bsControlled === false) {
        $bsDetail = $hba1c !== null ? "HbA1c {$hba1c}%" : ($fbs !== null ? "FBS {$fbs} mg/dL" : "RBS {$rbs} mg/dL");
        $alerts[] = ['level' => 'high', 'label' => 'Uncontrolled blood sugar', 'detail' => $bsDetail];
    }
    foreach ($recentLabs as $lab) {
        if (in_array($lab['result_flag'], ['critical', 'high', 'low', 'abnormal'], true)) {
            $kind = ($lab['source'] ?? 'lab') === 'poc' ? 'POC' : 'lab';
            $alerts[] = ['level' => $lab['result_flag'] === 'critical' ? 'high' : 'medium',
                'label' => 'Abnormal ' . $kind . ': ' . $lab['test_name'],
                'detail' => $lab['result_value'] . ' ' . ($lab['result_unit'] ?? '') . ' (' . $lab['result_flag'] . ')'];
            if (count($alerts) > 8) { break; }
        }
    }
    if ($pendingLabCount > 0) {
        $alerts[] = ['level' => 'medium', 'label' => $pendingLabCount . ' lab result' . ($pendingLabCount > 1 ? 's' : '') . ' pending',
            'detail' => 'Ordered test' . ($pendingLabCount > 1 ? 's' : '') . ' awaiting result'];
    }
    if ($missedCount > 0) {
        $alerts[] = ['level' => $missedCount >= 2 ? 'high' : 'medium',
            'label' => $missedCount . ' missed appointment' . ($missedCount > 1 ? 's' : ''),
            'detail' => $lastMissedDate ? ('Last missed ' . $lastMissedDate) : ''];
    }
    $pendingMeds = array_filter($medications, function ($m) {
        return in_array($m['status'], ['pending_dispensing', 'partially_dispensed'], true);
    });
    if ($pendingMeds) {
        $alerts[] = ['level' => 'medium', 'label' => 'Medication not fully dispensed',
            'detail' => count($pendingMeds) . ' prescription(s) pending'];
    }
    if ($transfer && in_array($transfer['status'], ['pending', 'sent'], true)) {
        $alerts[] = ['level' => 'medium', 'label' => 'Pending referral/transfer',
            'detail' => ($transfer['destination_facility'] ?: $transfer['to_facility_name'] ?: 'Referral') . ' · ' . $transfer['status']];
    }
    if (($patient['care_status'] ?? '') === 'lost_to_follow_up') {
        $alerts[] = ['level' => 'high', 'label' => 'Lost to follow-up', 'detail' => 'No contact > 90 days'];
    }

    /* ---- Adherence score (visit attendance + medication collection) ------- */
    $adherence = compute_adherence($attendance, $refill, $patient['care_status'] ?? 'active');

    /* ---- Patient lifecycle state (single label) --------------------------- */
    $lifecycle = derive_lifecycle($patient['care_status'] ?? 'active', $transfer, $overallControl, $missedCount, $nextAppointment, $activeDiagnoses);

    json_response([
        'ok'   => true,
        'data' => [
            'patient'            => $patient,
            'conditions'         => $conditions,
            'active_diagnoses'   => $activeDiagnoses,
            'latest_vitals'      => $latestVitals,
            'recent_labs'        => $recentLabs,
            'medications'        => $medications,
            'next_appointment'   => $nextAppointment,
            'missed_appointments'=> ['count' => $missedCount, 'last_date' => $lastMissedDate],
            'attendance'         => $attendance,
            'recent_encounters'  => $recentEncounters,
            'transfer'           => $transfer,
            'complaints'         => $complaints,
            'notes'              => $notes,
            'derived' => [
                'control_status'     => $overallControl,
                'control_breakdown'  => $controlParts,
                'has_hypertension'   => $hasHtn,
                'has_diabetes'       => $hasDm,
                'hba1c'              => $hba1c,
                'alerts'             => $alerts,
                'adherence'          => $adherence,
                'lifecycle'          => $lifecycle,
            ],
        ],
    ]);
}


/**
 * Adherence = visit attendance/retention + medication collection (last 12 months),
 * the two true patient-behaviour signals:
 *   - attendance %  = completed ÷ (completed + missed) scheduled visits
 *   - collection %  = collected ÷ due prescriptions (only meds ordered BEFORE today
 *                     count, so a same-day pending med isn't a refill miss;
 *                     partially_dispensed = half-collected)
 * Combined score = average of whichever components are available (50/50 when both).
 * Clinical control is intentionally excluded (it's an outcome, not a behaviour) and
 * remains a separate alert. Missed visits are reflected once (in the ratio).
 * Returns { score:int|null, label, reasons[], components{} }. Null for
 * transferred/deceased ("N/A") and when neither component is measurable ("No data").
 */
function compute_adherence(array $attendance, array $refill, string $careStatus): array
{
    if (in_array($careStatus, ['transferred', 'deceased'], true)) {
        return ['score' => null, 'label' => 'N/A', 'components' => [], 'reasons' => [
            $careStatus === 'deceased' ? 'Not applicable for deceased patient' : 'Follow-up continued at receiving facility',
        ]];
    }

    $reasons = [];
    $components = [];

    // 1) Visit attendance.
    $completed = (int) ($attendance['completed'] ?? 0);
    $missed    = (int) ($attendance['missed'] ?? 0);
    $scheduled = $completed + $missed;
    if ($scheduled > 0) {
        $attPct = (int) round(($completed / $scheduled) * 100);
        $components['attendance'] = $attPct;
        $reasons[] = $completed . '/' . $scheduled . ' visits attended' . ($missed > 0 ? ' (' . $missed . ' missed)' : '');
    }

    // 2) Medication collection.
    $due       = (int) ($refill['due'] ?? 0);
    $collected = (float) ($refill['collected'] ?? 0);
    if ($due > 0) {
        $refPct = (int) round(($collected / $due) * 100);
        $components['collection'] = $refPct;
        $reasons[] = $refPct . '% of due meds collected';
    }

    if (!$components) {
        return ['score' => null, 'label' => 'No data', 'components' => [],
            'reasons' => ['No past visits or due prescriptions in the last 12 months']];
    }

    // Combined = simple average of the available components (50/50 when both).
    $score = (int) round(array_sum($components) / count($components));
    $label = $score >= 80 ? 'Good' : ($score >= 60 ? 'Moderate' : 'Poor');
    return ['score' => $score, 'label' => $label, 'components' => $components, 'reasons' => $reasons];
}

/**
 * Single lifecycle label summarising where the patient sits in NCD care.
 * Priority: deceased > transferred > LTFU > inactive > under-confirmation >
 *           uncontrolled > missed > controlled > active.
 */
function derive_lifecycle(string $careStatus, ?array $transfer, string $control, int $missedCount, ?array $nextAppt, array $diagnoses): string
{
    if ($careStatus === 'deceased') { return 'Deceased'; }
    if ($careStatus === 'transferred' || ($transfer && in_array($transfer['status'], ['completed', 'accepted'], true))) {
        return 'Transferred';
    }
    if ($careStatus === 'lost_to_follow_up') { return 'Lost to follow-up'; }
    if ($careStatus === 'dropped_out') { return 'Inactive'; }

    // "Under confirmation" when only Suspected diagnoses exist.
    $hasActive = false; $hasSuspected = false;
    foreach ($diagnoses as $d) {
        if ($d['diagnosis_status'] === 'Active') { $hasActive = true; }
        if ($d['diagnosis_status'] === 'Suspected') { $hasSuspected = true; }
    }
    if (!$hasActive && $hasSuspected) { return 'Under confirmation'; }

    if ($control === 'uncontrolled') { return 'Uncontrolled'; }
    if ($missedCount > 0) { return 'Missed follow-up'; }
    if ($control === 'controlled') { return 'Controlled'; }
    return 'Active follow-up';
}

