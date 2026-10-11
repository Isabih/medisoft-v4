<?php
require __DIR__ . '/../includes/bootstrap.php';

function appointment_visit_types(): array
{
    return ['ncd_followup', 'ncd_followup_lab_review', 'bp_confirmation', 'bs_confirmation', 'lab_review', 'refill', 'urgent', 'transfer_review', 'counselling'];
}

/**
 * Appointments are the module's own (ncd_appointments) - since 2026-09-23 nothing is
 * mirrored into Medisoft's appointement table. The worklist, calendar, reports and
 * follow-up all read ncd_appointments; walk-ins still come from Medisoft's clientts.
 * Kept as a function so the call sites and the response shape ({medisoft_sync}) are
 * unchanged. Before this the module wrote its own row AND a copy into Medisoft's
 * table, then read the copy back - two records for one appointment.
 */
function appointment_sync_medisoft(int $patientId, string $appointmentDate, ?string $appointmentTime = null): array
{
    return ['status' => 'skip', 'reason' => 'module-owned-appointments'];
}

function ensure_combined_appointment_visit_type(): void
{
    static $done = false;
    if ($done || !table_exists('ncd_appointments') || !column_exists('ncd_appointments', 'visit_type')) { return; }
    $done = true;
    try {
        $row = run_select(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ncd_appointments' AND COLUMN_NAME = 'visit_type'
              LIMIT 1"
        );
        $type = $row[0]['COLUMN_TYPE'] ?? '';
        if (strpos($type, "'ncd_followup_lab_review'") !== false) { return; }
        db()->exec("ALTER TABLE ncd_appointments MODIFY visit_type ENUM('ncd_followup','ncd_followup_lab_review','bp_confirmation','bs_confirmation','lab_review','refill','urgent','transfer_review','counselling') NOT NULL DEFAULT 'ncd_followup'");
    } catch (Throwable $e) {
        // Validation will still protect the request; this only keeps older DBs smooth.
    }
}

function appointment_should_queue_labs(array $body): bool
{
    return !empty($body['planned_labs']) && is_array($body['planned_labs']);
}

function appointment_queue_planned_labs(int $appointmentId, array $body): array
{
    if (!appointment_should_queue_labs($body) || !table_exists('ncd_lab_orders') || !table_exists('ncd_lab_order_tests')) {
        return ['queued' => 0, 'medisoft' => []];
    }
    $hasAppointmentColumn = column_exists('ncd_lab_orders', 'appointment_id');
    if (!$hasAppointmentColumn) {
        try {
            db()->exec('ALTER TABLE ncd_lab_orders ADD COLUMN appointment_id BIGINT UNSIGNED NULL AFTER encounter_id, ADD INDEX idx_lab_orders_appt (appointment_id)');
            $hasAppointmentColumn = true;
        } catch (Throwable $e) {}
    }
    if (!$hasAppointmentColumn) {
        try {
            $row = run_select(
                "SELECT 1 FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ncd_lab_orders' AND COLUMN_NAME = 'appointment_id'
                  LIMIT 1"
            );
            $hasAppointmentColumn = !empty($row);
        } catch (Throwable $e) {}
    }
    $patientId = (int) ($body['patient_id'] ?? 0);
    $appointmentDate = (string) ($body['appointment_date'] ?? '');
    if ($patientId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $appointmentDate)) {
        return ['queued' => 0, 'medisoft' => []];
    }

    $queued = with_transaction(function (PDO $pdo) use ($appointmentId, $body, $patientId, $appointmentDate, $hasAppointmentColumn) {
        $orderedAt = $appointmentDate . ' ' . (($body['appointment_time'] ?? '') ?: '08:00:00');
        if ($hasAppointmentColumn) {
            $existing = $pdo->prepare(
                "SELECT id FROM ncd_lab_orders
                  WHERE patient_id = :p AND appointment_id = :a AND voided_at IS NULL
                  ORDER BY id DESC LIMIT 1"
            );
            $existing->execute(['p' => $patientId, 'a' => $appointmentId]);
        } else {
            $existing = $pdo->prepare(
                "SELECT id FROM ncd_lab_orders
                  WHERE patient_id = :p AND DATE(ordered_at) = :d
                    AND encounter_id IS NULL AND voided_at IS NULL
                    AND status <> 'cancelled'
                  ORDER BY id DESC LIMIT 1"
            );
            $existing->execute(['p' => $patientId, 'd' => $appointmentDate]);
        }
        $orderId = (int) ($existing->fetchColumn() ?: 0);
        if (!$orderId) {
            if ($hasAppointmentColumn) {
                $pdo->prepare('INSERT INTO ncd_lab_orders (patient_id, appointment_id, ordered_by, priority, status, ordered_at, created_at, updated_at)
                    VALUES (:p, :a, :by, "Routine", "ordered", :ordered_at, NOW(), NOW())')
                    ->execute(['p' => $patientId, 'a' => $appointmentId, 'by' => current_local_user_id(), 'ordered_at' => $orderedAt]);
            } else {
                $pdo->prepare('INSERT INTO ncd_lab_orders (patient_id, encounter_id, ordered_by, priority, status, ordered_at, created_at, updated_at)
                    VALUES (:p, NULL, :by, "Routine", "ordered", :ordered_at, NOW(), NOW())')
                    ->execute(['p' => $patientId, 'by' => current_local_user_id(), 'ordered_at' => $orderedAt]);
            }
            $orderId = (int) $pdo->lastInsertId();
        }

        $add = $pdo->prepare('INSERT IGNORE INTO ncd_lab_order_tests (lab_order_id, test_id, specimen_id, status, created_at) VALUES (:o, :t, :sp, "ordered", NOW())');
        $findSpecimen = $pdo->prepare('SELECT specimen_id FROM ncd_lab_test_catalog WHERE id = :id LIMIT 1');
        $lot = $pdo->prepare('SELECT id FROM ncd_lab_order_tests WHERE lab_order_id = :o AND test_id = :t LIMIT 1');
        $lotIds = [];
        foreach ($body['planned_labs'] as $lab) {
            $name = is_array($lab) ? ($lab['test_name'] ?? $lab['name'] ?? '') : (string) $lab;
            $name = trim((string) $name);
            $tid = is_array($lab) && !empty($lab['lab_test_id']) ? (int) $lab['lab_test_id'] : lab_catalog_id_by_name($name);
            if ($tid <= 0) { continue; }
            $findSpecimen->execute(['id' => $tid]);
            $spId = $findSpecimen->fetchColumn();
            $add->execute(['o' => $orderId, 't' => $tid, 'sp' => ($spId ?: null)]);
            $lot->execute(['o' => $orderId, 't' => $tid]);
            $lotId = (int) ($lot->fetchColumn() ?: 0);
            if ($lotId) { $lotIds[] = $lotId; }
        }
        return array_values(array_unique($lotIds));
    });

    $medisoft = [];
    if ($queued) {
        require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
        $pdo = db();
        ncd_ensure_lab_link_col($pdo);
        foreach ($queued as $lotId) {
            $r = push_lab_to_medisoft($pdo, (int) $lotId, $appointmentDate);
            $entry = ['lab_order_test_id' => (int) $lotId, 'status' => $r['status'] ?? 'unknown'];
            foreach (['order_ids', 'reason', 'message', 'client_id', 'acts'] as $k) {
                if (isset($r[$k])) { $entry[$k] = $r[$k]; }
            }
            $medisoft[] = $entry;
        }
    }

    return ['queued' => count($queued), 'medisoft' => $medisoft];
}

safe_endpoint(function (): void {
    $vncCols = run_select(
        "SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'view_ncd_clients'",
        ['db' => MEDISOFT_DB]
    );
    $vncColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vncCols)));
    $vncNameCol = isset($vncColSet['patient_name']) ? 'patient_name' : (isset($vncColSet['name']) ? 'name' : 'patient_name');
    $vncNameExpr = "COALESCE(NULLIF(TRIM(v." . $vncNameCol . "), ''), NULLIF(TRIM(mp.beneficiary), ''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), ''))";
    $vncView = "(SELECT patient_id, MAX(" . $vncNameCol . ") AS " . $vncNameCol . " FROM " . MEDISOFT_DB . ".view_ncd_clients GROUP BY patient_id)";

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Closed-day map for the Calendar grid: { day(int): reason } for the month,
        // derived from working days + facility off periods (Settings → off days).
        if (query_param('action') === 'closures') {
            $month = query_param('month', date('Y-m'));
            $firstTs = strtotime($month . '-01');
            $closures = [];
            if ($firstTs !== false) {
                $dim = (int) date('t', $firstTs);
                for ($d = 1; $d <= $dim; $d++) {
                    $reason = facility_closure_reason(sprintf('%s-%02d', $month, $d));
                    if ($reason !== null) { $closures[$d] = $reason; }
                }
            }
            json_response(['ok' => true, 'data' => ['month' => $month, 'closures' => $closures, 'working_days' => facility_working_days()]]);
        }

        // Roll a proposed date BACK to the latest OPEN clinic day on/before it, using
        // the SAME facility_closure_reason() the booking validator enforces. Backward
        // (not forward) so the review never lands after the medication supply runs out.
        // Never returns a past date; if the whole today..target window is closed it
        // falls back to the next open day after the target.
        if (query_param('action') === 'prev_open_day') {
            $target = strtotime((string) query_param('date', date('Y-m-d')));
            if ($target === false) { $target = strtotime('today'); }
            $todayTs = strtotime('today');
            $shifted = false; $skippedReason = null; $found = null; $guard = 0;
            $ts = $target;
            while ($guard < 120 && $ts >= $todayTs) {
                $reason = facility_closure_reason(date('Y-m-d', $ts));
                if ($reason === null) { $found = $ts; break; }
                if ($skippedReason === null) { $skippedReason = $reason; }
                $shifted = true; $ts = strtotime('-1 day', $ts); $guard++;
            }
            if ($found === null) { // today..target all closed → fall back to forward
                $ts = strtotime('+1 day', $target); $guard = 0; $shifted = true;
                while ($guard < 120) {
                    if (facility_closure_reason(date('Y-m-d', $ts)) === null) { $found = $ts; break; }
                    $ts = strtotime('+1 day', $ts); $guard++;
                }
                if ($found === null) { $found = $target; }
            }
            json_response(['ok' => true, 'data' => ['date' => date('Y-m-d', $found), 'shifted' => $shifted, 'reason' => $skippedReason]]);
        }

        // Per-patient lookup powers the Next Appointment tab on modal reopen:
        // return the latest upcoming (or most recent) appointment + its planned labs.
        $patientRef = query_param('patient_id') ?? query_param('patient_code');
        if ($patientRef) {
            $patientId = is_numeric($patientRef)
                ? (int) $patientRef
                : resolve_patient_id(['patient_code' => (string) $patientRef]);
            if (!$patientId) { json_response(['ok' => true, 'data' => null]); }
            $rows = run_select(
                'SELECT * FROM ncd_appointments
                 WHERE patient_id = :pid AND status NOT IN ("cancelled")
                 ORDER BY (appointment_date >= CURDATE()) DESC, appointment_date ASC
                 LIMIT 1',
                ['pid' => $patientId]
            );
            $appt = $rows[0] ?? null;
            if ($appt && table_exists('ncd_appointment_planned_labs')) {
                $appt['planned_labs'] = run_select(
                    'SELECT test_name, lab_test_id FROM ncd_appointment_planned_labs WHERE appointment_id = :aid ORDER BY id',
                    ['aid' => $appt['id']]
                );
            }
            json_response(['ok' => true, 'data' => $appt]);
        }

        // Month grid for the Calendar page. Join the patient so the day-detail
        // panel can render real names/codes; exclude cancelled so they drop off
        // the grid (missed visits stay — the KPIs count them).
        $month = query_param('month', date('Y-m'));
        $db = MEDISOFT_DB;
        $rows = run_select(
            "SELECT COALESCE(MAX(ma.id), 0) AS id,
                    p.id AS patient_id,
                base.client_id AS medisoft_patient_id,
                base.visit_date AS appointment_date,
                    COALESCE(MAX(ma.appointment_time), '08:00:00') AS appointment_time,
                CASE WHEN MAX(c.client_id) IS NOT NULL THEN 'arrived' ELSE COALESCE(MAX(ma.status), 'booked') END AS status,
                    COALESCE(MAX(ma.visit_type), 'ncd_followup') AS visit_type,
                    COALESCE(p.full_name, " . $vncNameExpr . ") AS full_name,
                    p.patient_code, p.sex, p.date_of_birth, p.phone,
                    (SELECT GROUP_CONCAT(cc.name SEPARATOR ', ')
                       FROM ncd_patient_conditions pc
                       JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
                      WHERE pc.patient_id = p.id AND pc.status = 'active') AS conditions_text
               FROM (
                SELECT client_id, date AS visit_date
                  FROM {$db}.clientts
                 WHERE service_id = 10 AND (deleted IS NULL OR deleted = 0)
                UNION
                SELECT p.medisoft_patient_id AS client_id, a.appointment_date AS visit_date
                  FROM ncd_appointments a
                  JOIN ncd_patients p ON p.id = a.patient_id
                 WHERE a.status <> 'cancelled'
                   AND p.medisoft_patient_id IS NOT NULL
                ) base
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
              WHERE DATE_FORMAT(base.visit_date, '%Y-%m') = :month
                -- Exclude patients who left cohort, if we have local patient record
                AND COALESCE((SELECT pe.care_status FROM ncd_program_enrollments pe
                               WHERE pe.patient_id = p.id AND pe.program = 'ncd'
                               ORDER BY pe.is_active DESC, pe.updated_at DESC LIMIT 1), 'active')
                    NOT IN ('deceased','transferred','dropped_out')
                    GROUP BY base.client_id, base.visit_date, p.id, p.full_name, v." . $vncNameCol . ", mp.beneficiary, mp.family_name, mp.given_name, p.patient_code, p.sex, p.date_of_birth, p.phone
                    ORDER BY base.visit_date",
            ['month' => $month]
        );
        json_response(['ok' => true, 'data' => $rows]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        ensure_combined_appointment_visit_type();
        $body = request_json();
        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id', 'appointment_date']);
        // Block scheduling for patients who have left the NCD cohort (a follow-up
        // for a deceased / transferred / dropped-out patient is invalid and would
        // never surface on the worklist anyway). v2 stores care_status on the NCD
        // program_enrollment (NOT on patients), matching worklist.php.
        $careRows = run_select(
            'SELECT COALESCE((SELECT pe.care_status FROM ncd_program_enrollments pe
                               WHERE pe.patient_id = :pid AND pe.program = "ncd"
                               ORDER BY pe.is_active DESC, pe.updated_at DESC LIMIT 1), "active") AS enroll_status',
            ['pid' => $body['patient_id']]
        );
        $leftCohort = ['deceased', 'transferred', 'dropped_out'];
        $enroll = $careRows[0]['enroll_status'] ?? 'active';
        if (in_array($enroll, $leftCohort, true)) {
            json_error('Cannot schedule an appointment for a patient who is ' . str_replace('_', ' ', $enroll) . '.', 422);
        }
        validate_date($body, 'appointment_date', true);
        // A next appointment must not be scheduled in the past.
        if ($body['appointment_date'] < date('Y-m-d')) {
            json_error('appointment_date cannot be in the past', 422);
        }
        // Block booking on a facility closure / non-working day (Settings → off days).
        $closedReason = facility_closure_reason((string) $body['appointment_date']);
        if ($closedReason !== null) {
            json_error('Clinic is closed on ' . $body['appointment_date'] . ' — ' . $closedReason . '.', 422, ['closed' => true, 'reason' => $closedReason]);
        }
        validate_enum($body, 'visit_type', appointment_visit_types());
        validate_enum($body, 'status', ['booked', 'arrived', 'missed', 'cancelled', 'completed', 'rescheduled']);

        // Only persist metadata columns that exist (graceful before migration 0030).
        $cols = ['patient_id', 'encounter_id', 'appointment_date', 'appointment_time', 'visit_type', 'reason', 'status', 'reminder_status'];
        foreach (['instructions', 'provider_id', 'facility_id', 'diagnosis_id'] as $meta) {
            if (column_exists('ncd_appointments', $meta)) { $cols[] = $meta; }
        }
        $params = payload_params($body, $cols, [
            'visit_type' => 'ncd_followup',
            'status' => 'booked',
            'reminder_status' => 'pending',
        ]);
        $colSql = implode(', ', $cols);
        $valSql = ':' . implode(', :', $cols);
        $id = run_insert("INSERT INTO ncd_appointments ($colSql, created_at, updated_at) VALUES ($valSql, NOW(), NOW())", $params);

        // Planned labs for the next visit (kept separate from today's lab orders).
        if (!empty($body['planned_labs']) && is_array($body['planned_labs']) && table_exists('ncd_appointment_planned_labs')) {
            $pl = db()->prepare('INSERT INTO ncd_appointment_planned_labs (appointment_id, lab_test_id, test_name, created_at) VALUES (:aid, :tid, :name, NOW())');
            foreach ($body['planned_labs'] as $lab) {
                $name = is_array($lab) ? ($lab['test_name'] ?? $lab['name'] ?? '') : (string) $lab;
                $name = trim((string) $name);
                if ($name === '') { continue; }
                $tid = is_array($lab) && !empty($lab['lab_test_id']) ? (int) $lab['lab_test_id'] : lab_catalog_id_by_name($name);
                $pl->execute(['aid' => $id, 'tid' => $tid, 'name' => $name]);
            }
        }

        $labQueue = appointment_queue_planned_labs((int) $id, $body);
        $medisoftSync = appointment_sync_medisoft((int) $body['patient_id'], (string) $body['appointment_date'], $body['appointment_time'] ?? null);
        audit('create_appointment', 'appointment', $id, (int) $body['patient_id']);
        json_response(['ok' => true, 'id' => $id, 'lab_queue' => $labQueue, 'medisoft_sync' => $medisoftSync], 201);
    }

    // Reschedule / change status / reminder.
    if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
        ensure_combined_appointment_visit_type();
        $body = request_json();
        require_payload_fields($body, ['id']);
        validate_date($body, 'appointment_date');
        // Block rescheduling into the past (status-only changes are unaffected).
        if (!empty($body['appointment_date']) && $body['appointment_date'] < date('Y-m-d')) {
            json_error('appointment_date cannot be in the past', 422);
        }
        // Block rescheduling onto a facility closure / non-working day.
        if (!empty($body['appointment_date'])) {
            $closedReason = facility_closure_reason((string) $body['appointment_date']);
            if ($closedReason !== null) {
                json_error('Clinic is closed on ' . $body['appointment_date'] . ' — ' . $closedReason . '.', 422, ['closed' => true, 'reason' => $closedReason]);
            }
        }
        validate_enum($body, 'visit_type', appointment_visit_types());
        validate_enum($body, 'status', ['booked', 'arrived', 'missed', 'cancelled', 'completed', 'rescheduled']);
        validate_enum($body, 'reminder_status', ['pending', 'auto_texted', 'manual_texted', 'called', 'chw_assigned', 'not_needed']);
        $fields = [];
        $params = ['id' => $body['id']];
        $patchable = ['appointment_date', 'appointment_time', 'visit_type', 'reason', 'status', 'reminder_status', 'encounter_id'];
        foreach (['instructions', 'provider_id', 'facility_id', 'diagnosis_id'] as $meta) {
            if (column_exists('ncd_appointments', $meta)) { $patchable[] = $meta; }
        }
        foreach ($patchable as $f) {
            if (array_key_exists($f, $body)) { $fields[] = "$f = :$f"; $params[$f] = $body[$f]; }
        }
        $hasPlanned = array_key_exists('planned_labs', $body) && is_array($body['planned_labs']);
        if (!$fields && !$hasPlanned) { json_error('No updatable fields supplied', 422); }
        if ($fields) {
            $stmt = db()->prepare('UPDATE ncd_appointments SET ' . implode(', ', $fields) . ', updated_at = NOW() WHERE id = :id');
            $stmt->execute($params);
        }
        // Replace-sync planned labs when supplied (mirrors the labs/complaints pattern).
        if ($hasPlanned && table_exists('ncd_appointment_planned_labs')) {
            db()->prepare('DELETE FROM ncd_appointment_planned_labs WHERE appointment_id = :id')->execute(['id' => $body['id']]);
            $pl = db()->prepare('INSERT INTO ncd_appointment_planned_labs (appointment_id, lab_test_id, test_name, created_at) VALUES (:aid, :tid, :name, NOW())');
            foreach ($body['planned_labs'] as $lab) {
                $name = is_array($lab) ? ($lab['test_name'] ?? $lab['name'] ?? '') : (string) $lab;
                $name = trim((string) $name);
                if ($name === '') { continue; }
                $tid = is_array($lab) && !empty($lab['lab_test_id']) ? (int) $lab['lab_test_id'] : lab_catalog_id_by_name($name);
                $pl->execute(['aid' => $body['id'], 'tid' => $tid, 'name' => $name]);
            }
        }
        $currentRows = run_select('SELECT patient_id, appointment_date, appointment_time, visit_type FROM ncd_appointments WHERE id = :id LIMIT 1', ['id' => $body['id']]);
        $queueBody = array_merge($currentRows[0] ?? [], $body);
        $labQueue = appointment_queue_planned_labs((int) $body['id'], $queueBody);
        $medisoftSync = ['status' => 'skip', 'reason' => 'no-date'];
        if (!empty($queueBody['patient_id']) && !empty($queueBody['appointment_date'])) {
            $medisoftSync = appointment_sync_medisoft((int) $queueBody['patient_id'], (string) $queueBody['appointment_date'], $queueBody['appointment_time'] ?? null);
        }
        audit('update_appointment', 'appointment', (int) $body['id']);
        json_response(['ok' => true, 'lab_queue' => $labQueue, 'medisoft_sync' => $medisoftSync]);
    }

    // Cancel.
    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $id = require_query_param('id');
        $stmt = db()->prepare('UPDATE ncd_appointments SET status = "cancelled", updated_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
        audit('cancel_appointment', 'appointment', (int) $id);
        json_response(['ok' => true]);
    }

    require_method(['GET', 'POST', 'PATCH', 'DELETE']);
}, 'appointments');
