<?php
require __DIR__ . '/../includes/bootstrap.php';

/** v2: transfers columns renamed (to_facility_text, priority, status, reason). Shapes preserved via aliases.
 *  0031: adds transfer_type, diagnosis_id, clinical_summary, receiving_contact, transport_mode,
 *  include_* / notify flags, referring_user_id and the sent/accepted/completed/returned lifecycle stamps.
 *  0032: e-Transfer — assemble a structured clinical bundle (clinical_payload) and track the outbound
 *  delivery lifecycle (delivery_status / delivered_at / acknowledged_at / delivery_reference).
 *
 *  Actions (query_param('action')):
 *    GET  ?action=payload&id=…   → assemble + return the bundle for preview (does not persist/send)
 *    POST ?action=send {id}      → assemble, persist the bundle, mark sent, attempt outbound delivery */

const TRANSFER_STATUSES = ['pending', 'sent', 'accepted', 'rejected', 'completed', 'cancelled', 'returned'];

// Status → lifecycle timestamp column that should be stamped (once) on entry.
const TRANSFER_STATUS_STAMP = [
    'sent' => 'sent_at', 'accepted' => 'accepted_at',
    'completed' => 'completed_at', 'returned' => 'returned_at',
];

/**
 * Assemble the structured clinical bundle that travels with a referral.
 * Sections are gated by the transfer's include_* flags. Shaped as a portable
 * JSON document (sections + a FHIR-ish summary) so it can be handed to another
 * EMR / HIE. Read-only — never mutates patient data.
 */
function assemble_transfer_payload(array $transfer): array
{
    $patientId = (int) $transfer['patient_id'];
    $incVitals = (int) ($transfer['include_vitals'] ?? 1) === 1;
    $incMeds   = (int) ($transfer['include_medications'] ?? 1) === 1;
    $incLabs   = (int) ($transfer['include_labs'] ?? 1) === 1;

    $patient = run_select('SELECT p.id, p.patient_code, p.full_name, p.sex, p.date_of_birth, p.phone,
            p.address_line, p.emergency_contact_name, p.emergency_contact_phone, p.emergency_contact_relation,
            au.name AS residence
        FROM ncd_patients p LEFT JOIN ncd_admin_units au ON au.id = p.admin_unit_id
        WHERE p.id = :p LIMIT 1', ['p' => $patientId])[0] ?? null;

    // Active problem list (chronic NCDs + anything still Active/Suspected).
    $diagnoses = run_select("SELECT id, diagnosis_title, icd11_code, diagnosis_status, is_chronic, severity, onset_date, diagnosed_at
        FROM ncd_encounter_diagnoses
        WHERE patient_id = :p AND voided_at IS NULL AND diagnosis_status IN ('Active','Suspected')
        ORDER BY is_chronic DESC, diagnosed_at DESC", ['p' => $patientId]);

    $vitals = [];
    if ($incVitals) {
        $vitals = run_select('SELECT systolic_bp, diastolic_bp, pulse, temperature_c, weight_kg, height_cm, bmi,
                spo2, fbs_mg_dl, rbs_mg_dl, respiratory_rate, measured_at
            FROM ncd_vitals WHERE patient_id = :p AND voided_at IS NULL
            ORDER BY measured_at DESC LIMIT 3', ['p' => $patientId]);
    }

    $medications = [];
    if ($incMeds) {
        $medications = run_select("SELECT rx.drug_name, rx.dose, rx.duration_days, rx.instructions, rx.action, rx.status,
                rx.ordered_at, fr.name AS frequency, rt.name AS route, df.name AS form
            FROM ncd_prescriptions rx
            LEFT JOIN ncd_frequency_catalog fr   ON fr.id = rx.frequency_id
            LEFT JOIN ncd_route_catalog rt       ON rt.id = rx.route_id
            LEFT JOIN ncd_dosage_form_catalog df ON df.id = rx.form_id
            WHERE rx.patient_id = :p AND rx.voided_at IS NULL AND rx.action <> 'stop'
              AND rx.status <> 'cancelled'
            ORDER BY rx.ordered_at DESC LIMIT 25", ['p' => $patientId]);
    }

    $labs = [];
    if ($incLabs) {
        $labs = run_select('SELECT lt.name AS test_name, lr.result_value, COALESCE(lr.result_unit, lt.unit) AS result_unit,
                lr.result_flag, lo.ordered_at
            FROM ncd_lab_orders lo
            JOIN ncd_lab_order_tests lot   ON lot.lab_order_id = lo.id
            LEFT JOIN ncd_lab_test_catalog lt ON lt.id = lot.test_id
            JOIN (
                SELECT r1.*
                FROM ncd_lab_results r1
                JOIN (
                    SELECT lab_order_test_id, MAX(id) AS max_id
                    FROM ncd_lab_results
                    GROUP BY lab_order_test_id
                ) latest ON latest.max_id = r1.id
            ) lr ON lr.lab_order_test_id = lot.id
            WHERE lo.patient_id = :p
            ORDER BY lo.ordered_at DESC LIMIT 25', ['p' => $patientId]);
    }

    $appointments = run_select("SELECT appointment_date, appointment_time, visit_type, status, reason
        FROM ncd_appointments WHERE patient_id = :p
        ORDER BY appointment_date DESC LIMIT 10", ['p' => $patientId]);

    return [
        'document_type' => 'ncd_transfer_summary',
        'version'       => '1.0',
        'generated_at'  => date('c'),
        'source'        => ['system' => 'HEARTS360', 'facility_id' => $transfer['from_facility_id'] ?? null],
        'referral' => [
            'transfer_id'   => (int) $transfer['id'],
            'transfer_type' => $transfer['transfer_type'] ?? null,
            'priority'      => $transfer['priority'] ?? 'Routine',
            'reason'        => $transfer['reason'] ?? null,
            'handover'      => $transfer['handover_summary'] ?? null,
            'destination'   => $transfer['to_facility_text'] ?? null,
            'destination_facility_id' => $transfer['to_facility_id'] ?? null,
            'receiving_contact' => $transfer['receiving_contact'] ?? null,
            'transport_mode'    => $transfer['transport_mode'] ?? null,
            'transfer_date'     => $transfer['transfer_date'] ?? null,
        ],
        'patient'      => $patient,
        'diagnoses'    => $diagnoses,
        'vitals'       => $vitals,
        'medications'  => $medications,
        'lab_results'  => $labs,
        'appointments' => $appointments,
        'included'     => ['vitals' => $incVitals, 'medications' => $incMeds, 'lab_results' => $incLabs],
    ];
}

/** Load one transfer row (raw columns) by id, or null. */
function load_transfer(int $id): ?array
{
    $rows = run_select('SELECT * FROM ncd_transfers WHERE id = :id LIMIT 1', ['id' => $id]);
    return $rows[0] ?? null;
}

/**
 * Best-effort outbound delivery to a configured e-Transfer endpoint.
 * Endpoint URL comes from app_settings key `etransfer_endpoint`. When not
 * configured the bundle is simply queued for pickup (no network call), so the
 * feature degrades gracefully in environments without an HIE.
 * Returns [delivery_status, delivery_reference|null].
 */
function deliver_transfer_payload(array $transfer, array $payload): array
{
    $cfg = run_select("SELECT setting_value FROM ncd_app_settings WHERE setting_key = 'etransfer_endpoint' LIMIT 1");
    $url = $cfg[0]['setting_value'] ?? '';
    if (!$url || !filter_var($url, FILTER_VALIDATE_URL) || !function_exists('curl_init')) {
        return ['queued', null];
    }
    try {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Source: HEARTS360'],
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code >= 200 && $code < 300) {
            $ref = null;
            $decoded = json_decode((string) $resp, true);
            if (is_array($decoded)) { $ref = $decoded['id'] ?? $decoded['reference'] ?? $decoded['message_id'] ?? null; }
            return ['delivered', $ref ? (string) $ref : ('ACK-' . $transfer['id'] . '-' . date('YmdHis'))];
        }
        return ['failed', 'HTTP ' . $code];
    } catch (\Throwable $e) {
        return ['failed', null];
    }
}

safe_endpoint(function (): void {
    $action = query_param('action');

    // Preview the assembled e-Transfer bundle without persisting or sending it.
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'payload') {
        $id = (int) require_query_param('id');
        $transfer = load_transfer($id);
        if (!$transfer) { json_error('Transfer not found', 404); }
        json_response(['ok' => true, 'data' => assemble_transfer_payload($transfer)]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $patientId = query_param('patient_id');
        $where = $patientId ? 'WHERE t.patient_id = :patient_id' : '';
        $rows = run_select("SELECT t.*,
                t.to_facility_text AS destination_facility, t.to_facility_id AS destination_facility_id,
                t.priority AS transfer_priority, t.reason AS transfer_reason, t.status AS transfer_status,
                f.name AS to_facility_name, dx.diagnosis_title AS diagnosis_title,
                u.fullname AS referring_user_name
            FROM ncd_transfers t
            LEFT JOIN ncd_facilities f           ON f.id  = t.to_facility_id
            LEFT JOIN ncd_encounter_diagnoses dx ON dx.id = t.diagnosis_id
            LEFT JOIN users u                ON u.id  = t.referring_user_id
            $where ORDER BY t.transfer_date DESC, t.id DESC",
            $patientId ? ['patient_id' => $patientId] : []);
        // The assembled bundle can be large; the list view doesn't need it
        // (the row's "View bundle" action fetches it on demand via ?action=payload).
        foreach ($rows as &$r) { unset($r['clinical_payload']); }
        unset($r);
        json_response(['ok' => true, 'data' => $rows]);
    }

    // Assemble + persist the bundle, mark the referral sent, and attempt delivery.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'send') {
        $body = request_json();
        require_payload_fields($body, ['id']);
        $transfer = load_transfer((int) $body['id']);
        if (!$transfer) { json_error('Transfer not found', 404); }

        $payload = assemble_transfer_payload($transfer);
        [$deliveryStatus, $deliveryRef] = deliver_transfer_payload($transfer, $payload);

        // sent_at stamped once; delivered_at when the receiver accepted the bundle.
        $sql = 'UPDATE ncd_transfers SET
                  clinical_payload = :payload,
                  status = CASE WHEN status = \'pending\' THEN \'sent\' ELSE status END,
                  sent_at = COALESCE(sent_at, NOW()),
                  delivery_status = :dstatus,
                  delivery_reference = :dref,
                  delivered_at = CASE WHEN :dstatus2 = \'delivered\' THEN COALESCE(delivered_at, NOW()) ELSE delivered_at END,
                  updated_at = NOW()
                WHERE id = :id';
        db()->prepare($sql)->execute([
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'dstatus' => $deliveryStatus, 'dstatus2' => $deliveryStatus,
            'dref' => $deliveryRef, 'id' => $transfer['id'],
        ]);
        audit('send_transfer', 'transfer', (int) $transfer['id'], (int) $transfer['patient_id'],
            ['delivery_status' => $deliveryStatus]);
        json_response(['ok' => true, 'delivery_status' => $deliveryStatus,
            'delivery_reference' => $deliveryRef, 'data' => $payload]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = request_json();
        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id', 'destination_facility']);
        validate_enum($body, 'transfer_priority', ['Routine', 'Urgent', 'Emergency']);
        validate_enum($body, 'transfer_status', TRANSFER_STATUSES);

        $status = $body['transfer_status'] ?? 'pending';
        // Stamp the matching lifecycle column if the transfer is created already past "pending".
        $stampCol = TRANSFER_STATUS_STAMP[$status] ?? null;

        $cols = ['patient_id', 'encounter_id', 'transfer_type', 'from_facility_id', 'to_facility_text', 'to_facility_id',
            'receiving_contact', 'transport_mode', 'priority', 'reason', 'diagnosis_id',
            'handover_summary', 'clinical_summary', 'include_vitals', 'include_medications',
            'include_labs', 'notify_facility', 'referring_user_id', 'status', 'transfer_date',
            'created_at', 'updated_at'];
        $vals = [':p', ':e', ':ttype', ':fromfac', ':dest', ':destid', ':contact', ':transport', ':prio', ':reason',
            ':dxid', ':handover', ':summary', ':incv', ':incm', ':incl', ':notify', ':ruser', ':status',
            'COALESCE(:tdate,CURDATE())', 'NOW()', 'NOW()'];
        if ($stampCol) { $cols[] = $stampCol; $vals[] = 'NOW()'; }

        $params = [
            'p' => $body['patient_id'], 'e' => $body['encounter_id'] ?? null,
            'ttype' => $body['transfer_type'] ?? null,
            'fromfac' => $body['from_facility_id'] ?? (function_exists('current_facility_id') ? current_facility_id() : null),
            'dest' => $body['destination_facility'] ?? null, 'destid' => $body['destination_facility_id'] ?? null,
            'contact' => $body['receiving_contact'] ?? null, 'transport' => $body['transport_mode'] ?? null,
            'prio' => $body['transfer_priority'] ?? 'Routine', 'reason' => $body['transfer_reason'] ?? null,
            'dxid' => $body['diagnosis_id'] ?? null,
            'handover' => $body['handover_summary'] ?? null, 'summary' => $body['clinical_summary'] ?? null,
            'incv' => isset($body['include_vitals']) ? (int) (bool) $body['include_vitals'] : 1,
            'incm' => isset($body['include_medications']) ? (int) (bool) $body['include_medications'] : 1,
            'incl' => isset($body['include_labs']) ? (int) (bool) $body['include_labs'] : 1,
            'notify' => isset($body['notify_facility']) ? (int) (bool) $body['notify_facility'] : 0,
            'ruser' => $body['referring_user_id'] ?? (function_exists('current_user_id') ? current_user_id() : null),
            'status' => $status, 'tdate' => $body['transfer_date'] ?? null,
        ];
        $id = run_insert('INSERT INTO ncd_transfers (' . implode(', ', $cols) . ') VALUES (' . implode(',', $vals) . ')', $params);
        audit('create_transfer', 'transfer', $id, (int) $body['patient_id']);
        json_response(['ok' => true, 'id' => $id], 201);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
        $body = request_json();
        require_payload_fields($body, ['id']);
        validate_enum($body, 'transfer_status', TRANSFER_STATUSES);
        $map = ['transfer_status' => 'status', 'transfer_priority' => 'priority', 'transfer_reason' => 'reason',
                'transfer_type' => 'transfer_type', 'handover_summary' => 'handover_summary',
                'clinical_summary' => 'clinical_summary', 'receiving_contact' => 'receiving_contact',
                'transport_mode' => 'transport_mode', 'diagnosis_id' => 'diagnosis_id',
                'destination_facility' => 'to_facility_text', 'destination_facility_id' => 'to_facility_id',
                'include_vitals' => 'include_vitals', 'include_medications' => 'include_medications',
                'include_labs' => 'include_labs', 'notify_facility' => 'notify_facility'];
        $fields = []; $params = ['id' => $body['id']];
        foreach ($map as $in => $col) {
            if (array_key_exists($in, $body)) { $fields[] = "$col = :$col"; $params[$col] = $body[$in]; }
        }
        // Stamp the lifecycle timestamp the first time a status transition is recorded.
        if (array_key_exists('transfer_status', $body)) {
            $stampCol = TRANSFER_STATUS_STAMP[$body['transfer_status']] ?? null;
            if ($stampCol) { $fields[] = "$stampCol = COALESCE($stampCol, NOW())"; }
        }
        if (!$fields) { json_error('No updatable fields supplied', 422); }
        db()->prepare('UPDATE ncd_transfers SET ' . implode(', ', $fields) . ', updated_at=NOW() WHERE id=:id')->execute($params);
        audit('update_transfer', 'transfer', (int) $body['id']);
        json_response(['ok' => true]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $id = require_query_param('id');
        db()->prepare('UPDATE ncd_transfers SET status="cancelled", voided_at=NOW(), updated_at=NOW() WHERE id=:id')->execute(['id' => $id]);
        audit('void_transfer', 'transfer', (int) $id);
        json_response(['ok' => true]);
    }

    require_method(['GET', 'POST', 'PATCH', 'DELETE']);
}, 'transfers');
