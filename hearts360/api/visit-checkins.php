<?php
require __DIR__ . '/../includes/bootstrap.php';

/**
 * Reception orientation / arrival check-ins.
 *
 *  POST api/visit-checkins.php   { patient_id, appointment_id?, source? }
 *      Marks a patient as present and routed to NCD for today. Idempotent per
 *      patient/day (UNIQUE uq_checkin_day). source: reception | walk_in | self.
 *
 *  GET  api/visit-checkins.php?date=YYYY-MM-DD
 *      Patient IDs checked in that day (handy for debugging / counts).
 */
safe_endpoint(function (): void {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'POST') {
        $body = request_json();
        require_payload_fields($body, ['patient_id']);
        $pid = (int) $body['patient_id'];
        if ($pid <= 0) { json_error('A valid patient_id is required', 422); }

        $apptId = (isset($body['appointment_id']) && $body['appointment_id'] !== '' && ctype_digit((string) $body['appointment_id']))
            ? (int) $body['appointment_id'] : null;
        $source = in_array(($body['source'] ?? 'reception'), ['reception', 'walk_in', 'self'], true)
            ? $body['source'] : 'reception';

        // Idempotent: one check-in per patient/program/day. Re-checking-in just
        // refreshes updated_at. facility_id is taken from the appointment if given.
        run_insert(
            "INSERT INTO ncd_visit_checkins
                (patient_id, appointment_id, facility_id, program, routed_to, source, checkin_date, checkin_at, created_at, updated_at)
             VALUES
                (:pid, :appt,
                 (SELECT a.facility_id FROM ncd_appointments a WHERE a.id = :appt2),
                 'ncd', 'ncd', :src, COALESCE(:vdate,CURDATE()), COALESCE(:vdt,NOW()), NOW(), NOW())
             ON DUPLICATE KEY UPDATE updated_at = NOW()",
            ['pid' => $pid, 'appt' => $apptId, 'appt2' => $apptId, 'src' => $source,
             // Check-in belongs to the day being worked on, not the server's today.
             'vdate' => visit_today(), 'vdt' => visit_now()]
        );
        audit('checkin_patient', 'patient', $pid);
        json_response(['ok' => true, 'patient_id' => $pid, 'arrived' => true]);
        return;
    }

    if ($method === 'GET') {
        $date = query_param('date', date('Y-m-d'));
        $rows = run_select(
            'SELECT patient_id, appointment_id, source, checkin_at FROM ncd_visit_checkins WHERE checkin_date = :d ORDER BY checkin_at',
            ['d' => $date]
        );
        json_response(['ok' => true, 'date' => $date, 'data' => $rows]);
        return;
    }

    require_method(['POST', 'GET']);
}, 'visit-checkins');
