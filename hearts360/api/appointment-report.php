<?php
require __DIR__ . '/../includes/bootstrap.php';

require_method(['GET', 'POST']);

function appointment_report_type_label(?string $type): string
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

/**
 * $mode = 'next'   — upcoming schedule: Medisoft NCD appointments plus same-day
 *                    walk-in attendances (the original UNION).
 * $mode = 'missed' — REAL missed bookings only: a past Medisoft NCD appointment
 *                    (service 10, not deleted) with NO attendance (clientts)
 *                    row on that date — the same rule the follow-up queue and
 *                    the Patients page use. The old version filtered the UNION
 *                    by "date < today", which counted every past visit-day —
 *                    attended ones included — as "missed".
 */
function appointment_report_base_select(string $where, array $params, string $order, string $mode = 'next'): array
{
    $db = MEDISOFT_DB;
  $vncCols = run_select(
    "SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'view_ncd_clients'",
    ['db' => MEDISOFT_DB]
  );
  $vncColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vncCols)));
  $vncNameCol = isset($vncColSet['patient_name']) ? 'patient_name' : (isset($vncColSet['name']) ? 'name' : 'patient_name');
  $vncPhoneCol = isset($vncColSet['telephone']) ? 'telephone' : (isset($vncColSet['phone']) ? 'phone' : 'telephone');
  $vncAgeCol = isset($vncColSet['age']) ? 'age' : null;
  $vncAgeExpr = $vncAgeCol ? ('v.' . $vncAgeCol) : 'NULL';
  $vncNameExpr = "COALESCE(NULLIF(TRIM(v." . $vncNameCol . "), ''), NULLIF(TRIM(mp.beneficiary), ''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), ''))";
  $vncPhoneExpr = "COALESCE(NULLIF(TRIM(v." . $vncPhoneCol . "), ''), NULLIF(TRIM(mp.tel), ''))";
  $vncView = "(SELECT patient_id, MAX(" . $vncNameCol . ") AS " . $vncNameCol . ", MAX(" . $vncPhoneCol . ") AS " . $vncPhoneCol . ($vncAgeCol ? (", MAX(" . $vncAgeCol . ") AS " . $vncAgeCol) : '') . " FROM " . MEDISOFT_DB . ".view_ncd_clients GROUP BY patient_id)";

    if ($mode === 'missed') {
        // Missed = a module appointment in the past with no attendance recorded
        // anywhere: not in Medisoft's queue (clientts) and no closed HEARTS360
        // encounter that day.
        $baseSql = "
            SELECT p0.medisoft_patient_id AS client_id, a.appointment_date AS visit_date
              FROM ncd_appointments a
              JOIN ncd_patients p0 ON p0.id = a.patient_id
              LEFT JOIN {$db}.clientts att
                     ON att.client_id = p0.medisoft_patient_id
                    AND att.date = a.appointment_date
                    AND att.service_id = 10
                    AND (att.deleted IS NULL OR att.deleted = 0)
             WHERE a.status NOT IN ('cancelled', 'completed', 'rescheduled')
               AND p0.medisoft_patient_id IS NOT NULL
               AND a.appointment_date < CURDATE()
               AND att.client_id IS NULL
               AND NOT EXISTS (SELECT 1 FROM ncd_encounters e0 WHERE e0.patient_id = a.patient_id AND e0.voided_at IS NULL
                                  AND e0.status = 'closed' AND DATE(e0.encounter_date) = a.appointment_date)
        ";
        $statusExpr = "'missed'";
        $reasonExpr = "'Scheduled appointment with no attendance'";
    } else {
        $baseSql = "
            SELECT p0.medisoft_patient_id AS client_id, a.appointment_date AS visit_date
              FROM ncd_appointments a
              JOIN ncd_patients p0 ON p0.id = a.patient_id
             WHERE a.status <> 'cancelled' AND p0.medisoft_patient_id IS NOT NULL
            UNION
            SELECT client_id, date AS visit_date
              FROM {$db}.clientts
             WHERE service_id = 10 AND (deleted IS NULL OR deleted = 0)
        ";
        $statusExpr = "CASE WHEN MAX(c.mouvement_id) IS NOT NULL THEN 'arrived' ELSE 'booked' END";
        $reasonExpr = "''";
    }

    $sql = "
        SELECT
          MAX(ma.id) AS appointment_id,
          base.visit_date AS appointment_date,
          COALESCE(MAX(ma.appointment_time), '08:00:00') AS appointment_time,
          COALESCE(MAX(ma.visit_type), 'ncd_followup') AS visit_type,
          $statusExpr AS appointment_status,
          $reasonExpr AS reason,
          'pending' AS reminder_status,
          p.id AS patient_id,
          p.patient_code,
          COALESCE(p.full_name, " . $vncNameExpr . ") AS full_name,
          p.sex,
          COALESCE(TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()), " . $vncAgeExpr . ") AS age,
          COALESCE(p.phone, " . $vncPhoneExpr . ") AS phone,
          (SELECT pi.id_value FROM ncd_patient_identifiers pi
            WHERE pi.patient_id = p.id AND pi.id_type = 'national_id'
            ORDER BY pi.is_primary DESC LIMIT 1) AS national_id,
          COALESCE((SELECT pe.care_status FROM ncd_program_enrollments pe
                    WHERE pe.patient_id = p.id AND pe.program = 'ncd'
                    ORDER BY pe.is_active DESC, pe.updated_at DESC LIMIT 1), 'active') AS care_status,
          '' AS facility_name,
          '' AS district,
          (SELECT GROUP_CONCAT(cc.name ORDER BY cc.name SEPARATOR ', ')
             FROM ncd_patient_conditions pc
             JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
            WHERE pc.patient_id = p.id AND pc.status = 'active') AS conditions_text,
          (SELECT MAX(DATE(e.encounter_date)) FROM ncd_encounters e
            WHERE e.patient_id = p.id AND e.voided_at IS NULL AND e.status = 'closed') AS last_attendance,
          (SELECT fe.outreach_status FROM ncd_followup_events fe
            WHERE fe.patient_id = p.id
            ORDER BY fe.updated_at DESC LIMIT 1) AS followup_status,
          NULL AS planned_labs
        FROM ( $baseSql ) base
        JOIN " . $vncView . " v ON base.client_id = v.patient_id
        LEFT JOIN ncd_patients p ON p.medisoft_patient_id = v.patient_id
        LEFT JOIN {$db}.patients mp ON mp.patient_id = v.patient_id
        LEFT JOIN ncd_appointments ma
               ON ma.patient_id = p.id
              AND ma.appointment_date = base.visit_date
              AND ma.status <> 'cancelled'
        LEFT JOIN {$db}.clientts c
               ON c.client_id = base.client_id
              AND c.date = base.visit_date
              AND c.service_id = 10
              AND (c.deleted IS NULL OR c.deleted = 0)
        WHERE 1=1
          -- Hide patients who explicitly left the cohort
          AND COALESCE((SELECT pe.care_status FROM ncd_program_enrollments pe
                        WHERE pe.patient_id = p.id AND pe.program = 'ncd'
                        ORDER BY pe.is_active DESC, pe.updated_at DESC LIMIT 1), 'active')
              NOT IN ('deceased','transferred','dropped_out')
          $where
        GROUP BY base.client_id, base.visit_date, p.id, p.patient_code, p.full_name, v." . $vncNameCol . ", mp.beneficiary, mp.family_name, mp.given_name, p.sex, p.date_of_birth, v." . ($vncAgeCol ?: $vncNameCol) . ", p.phone, v." . $vncPhoneCol . ", mp.tel
        " . $order;

    $rows = run_select($sql, $params);
    foreach ($rows as &$r) {
        $r['visit_type_label'] = appointment_report_type_label($r['visit_type'] ?? null);
        $apptDate = $r['appointment_date'] ?? null;
        $last = $r['last_attendance'] ?? null;
        $ref = $apptDate ?: $last;
        $r['days_since_due'] = $ref ? (int) floor((strtotime(date('Y-m-d')) - strtotime((string) $ref)) / 86400) : null;
    }
    return $rows;
}

function appointment_report_dropout_rows(): array
{
    /* 2026-09-30, one rule set (includes/cohort_rules.php): this tab is the same group the
       dashboard calls "no recent visit" and the register calls "No reading 3+ months" -
       under care (contact within 12 months), enrolled more than 3 months ago, no BP or
       glucose reading in the last 3 months. It used to be "no attendance for 3 months",
       a third definition nobody else used. */
    ncd_materialise_readings();
    $careExpr = ncd_care_status_expr('pe.care_status', 'lc.last_contact');
    $readingExpr = ncd_reading_status_expr('enr2.enrolled_on', 'lr.measured_at', 'lr.systolic_bp', 'lr.diastolic_bp', 'lr.blood_glucose', true);
    $rows = run_select("
        SELECT
          NULL AS appointment_id,
          NULL AS appointment_date,
          NULL AS appointment_time,
          'dropout' AS visit_type,
          'dropout' AS appointment_status,
          'No BP / glucose reading in the last 3 months' AS reason,
          NULL AS reminder_status,
          p.id AS patient_id,
          p.patient_code,
          p.full_name,
          p.sex,
          TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) AS age,
          p.phone,
          (SELECT pi.id_value FROM ncd_patient_identifiers pi
            WHERE pi.patient_id = p.id AND pi.id_type = 'national_id'
            ORDER BY pi.is_primary DESC LIMIT 1) AS national_id,
          ($careExpr) AS care_status,
          (SELECT f.name FROM ncd_facilities f WHERE f.id = pe.facility_id) AS facility_name,
          '' AS district,
          (SELECT GROUP_CONCAT(cc.name ORDER BY cc.name SEPARATOR ', ')
             FROM ncd_patient_conditions pc
             JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
            WHERE pc.patient_id = p.id AND pc.status = 'active') AS conditions_text,
          lc.last_contact AS last_attendance,
          lr.measured_at AS last_reading_at,
          (SELECT fe.outreach_status FROM ncd_followup_events fe
            WHERE fe.patient_id = p.id AND fe.issue_type IN ('no_reading','dropout','ltfu')
            ORDER BY fe.updated_at DESC LIMIT 1) AS followup_status,
          NULL AS planned_labs,
          ($readingExpr) AS reading_status
        FROM ncd_patients p
        JOIN ncd_program_enrollments pe ON pe.patient_id = p.id AND pe.program = 'ncd'
        LEFT JOIN (" . ncd_last_contact_sql() . ") lc ON lc.pid = p.medisoft_patient_id
        LEFT JOIN (" . ncd_latest_reading_sql() . ") lr ON lr.pid = p.medisoft_patient_id
        LEFT JOIN (" . ncd_enrolment_sql() . ") enr2 ON enr2.pid = p.medisoft_patient_id
        WHERE p.deleted_at IS NULL AND p.medisoft_patient_id IS NOT NULL
        HAVING care_status = 'active' AND reading_status = 'no_recent_reading'
        ORDER BY last_reading_at IS NULL DESC, last_reading_at ASC, full_name
        LIMIT 2000");

    foreach ($rows as &$r) {
        $r['visit_type_label'] = 'No reading 3+ months';
        $r['days_since_due'] = $r['last_reading_at'] ? (int) floor((strtotime(date('Y-m-d')) - strtotime((string) $r['last_reading_at'])) / 86400) : null;
    }
    return $rows;
}

safe_endpoint(function (): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = request_json();
        $patientId = resolve_patient_id($body);
        if (!$patientId) { json_error('patient_id or patient_code is required', 422); }
        $issue = $body['issue_type'] ?? 'missed';
        if (!in_array($issue, ['missed', 'dropout', 'ltfu', 'no_reading'], true)) { $issue = 'missed'; }
        $payload = [
            'patient_id' => $patientId,
            'appointment_id' => $body['appointment_id'] ?? null,
            'issue_type' => $issue,
            'due_date' => $body['due_date'] ?? date('Y-m-d'),
            'risk_rank' => $body['risk_rank'] ?? 2,
            'outreach_status' => 'needs-human-action',
            'feedback' => $body['feedback'] ?? 'Created from Appointment Report.',
            'assigned_chw_id' => null,
        ];
        $id = run_insert('INSERT INTO ncd_followup_events (patient_id, appointment_id, issue_type, due_date, risk_rank, outreach_status, feedback, assigned_chw_id, created_at, updated_at)
            VALUES (:patient_id, :appointment_id, :issue_type, :due_date, :risk_rank, :outreach_status, :feedback, :assigned_chw_id, NOW(), NOW())', $payload);
        json_response(['ok' => true, 'id' => $id], 201);
    }

    $type = query_param('type', 'all');
    $from = query_param('from', date('Y-m-d'));
    $to = query_param('to', date('Y-m-d', strtotime('+90 days')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $from)) { $from = date('Y-m-d'); }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $to)) { $to = date('Y-m-d', strtotime('+90 days')); }

    $next = [];
    $missed = [];
    $dropout = [];
    if ($type === 'all' || $type === 'next') {
        $next = appointment_report_base_select(
        "AND base.visit_date BETWEEN :from AND :to",
            ['from' => $from, 'to' => $to],
        'ORDER BY base.visit_date, full_name LIMIT 2000'
        );
    }
    if ($type === 'all' || $type === 'missed') {
        // Real missed bookings only (appointment with no attendance that day),
        // limited to the last 90 days to match the follow-up queue and the
        // Patients page "missed appointment" card.
        $missed = appointment_report_base_select(
        "AND base.visit_date >= (CURDATE() - INTERVAL 90 DAY)",
            [],
        'ORDER BY base.visit_date DESC, full_name LIMIT 2000',
        'missed'
        );
    }
    if ($type === 'all' || $type === 'dropout') {
        $dropout = appointment_report_dropout_rows();
    }

    json_response([
        'ok' => true,
        'data' => [
            'next' => $next,
            'missed' => $missed,
            'dropout' => $dropout,
            'counts' => ['next' => count($next), 'missed' => count($missed), 'dropout' => count($dropout)],
            'filters' => ['from' => $from, 'to' => $to, 'type' => $type],
        ],
    ]);
}, 'appointment-report');
