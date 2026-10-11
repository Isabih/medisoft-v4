<?php
/**
 * GET api/patient-history.php?patient_id=N   (2026-09-29)
 * The "Historic" tab of the care modal: every past visit of the patient, newest
 * first, with what was recorded that day - vitals, complaints, diagnoses, lab
 * exams and results, medicines, nursing acts / consultations (Medisoft orders),
 * transfers and the next appointment booked. Read-only.
 * Includes everything Medisoft holds for the patient in every service (2026-09-29).
 * Vitals and lab results are pulled from Medisoft first, as the Vitals and Lab
 * Tests tabs do, so the history shows what Medisoft recorded too.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

safe_endpoint(function (): void {
    require_method(['GET']);
    $pid = query_patient_id();
    $pdo = db();
    try { ncd_sync_vitals($pdo, $pid); } catch (Throwable $e) { error_log('[patient-history] vitals sync: ' . $e->getMessage()); }
    try { ncd_sync_lab_results($pdo, $pid); } catch (Throwable $e) { error_log('[patient-history] lab sync: ' . $e->getMessage()); }
    $mid = (int) ($pdo->query('SELECT medisoft_patient_id FROM ncd_patients WHERE id = ' . (int) $pid)->fetchColumn() ?: 0);

    $days = [];
    $put = static function (string $day, string $key, array $item) use (&$days): void {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) { return; }
        $days[$day][$key][] = $item;
    };
    $safe = static function (callable $f, string $what): array {
        try { return $f(); } catch (Throwable $e) { error_log('[patient-history] ' . $what . ': ' . $e->getMessage()); return []; }
    };

    foreach ($safe(fn() => run_select(
        'SELECT DATE(measured_at) d, TIME_FORMAT(measured_at, "%H:%i") t, systolic_bp, diastolic_bp, pulse, temperature_c, weight_kg, height_cm, bmi,
                COALESCE(fbs_mg_dl, rbs_mg_dl) AS glucose, IF(fbs_mg_dl IS NOT NULL, "FBS", IF(rbs_mg_dl IS NOT NULL, "RBS", NULL)) AS glucose_type
           FROM ncd_vitals WHERE patient_id = :p AND voided_at IS NULL ORDER BY measured_at DESC LIMIT 200', ['p' => $pid]), 'vitals') as $r) {
        $put($r['d'], 'vitals', $r);
    }
    foreach ($safe(fn() => run_select(
        'SELECT DATE(e.encounter_date) d, COALESCE(sc.name, es.other_text) AS complaint, es.role, es.severity
           FROM ncd_encounter_symptoms es JOIN ncd_encounters e ON e.id = es.encounter_id
      LEFT JOIN ncd_symptom_catalog sc ON sc.id = es.symptom_id
          WHERE e.patient_id = :p AND e.voided_at IS NULL AND es.voided_at IS NULL ORDER BY e.encounter_date DESC LIMIT 300', ['p' => $pid]), 'complaints') as $r) {
        $put($r['d'], 'complaints', $r);
    }
    foreach ($safe(fn() => run_select(
        'SELECT DATE(diagnosed_at) d, diagnosis_title, diagnosis_status, is_chronic
           FROM ncd_encounter_diagnoses WHERE patient_id = :p AND voided_at IS NULL ORDER BY diagnosed_at DESC LIMIT 200', ['p' => $pid]), 'diagnoses') as $r) {
        $put($r['d'], 'diagnoses', $r);
    }
    foreach ($safe(fn() => run_select(
        "SELECT DATE(lo.ordered_at) d, COALESCE(lt.name, 'Lab test') AS test, lr.result_value, COALESCE(lr.result_unit, lt.unit) AS unit, lr.result_flag
           FROM ncd_lab_orders lo
      LEFT JOIN ncd_lab_order_tests lot ON lot.lab_order_id = lo.id
      LEFT JOIN ncd_lab_test_catalog lt ON lt.id = lot.test_id
      LEFT JOIN (SELECT r1.* FROM ncd_lab_results r1 JOIN (SELECT lab_order_test_id, MAX(id) m FROM ncd_lab_results GROUP BY lab_order_test_id) x ON x.m = r1.id) lr
             ON lr.lab_order_test_id = lot.id
          WHERE lo.patient_id = :p AND lo.voided_at IS NULL AND lo.status <> 'cancelled' ORDER BY lo.ordered_at DESC LIMIT 300", ['p' => $pid]), 'labs') as $r) {
        $put($r['d'], 'labs', $r);
    }
    foreach ($safe(fn() => run_select(
        "SELECT DATE(ordered_at) d, drug_name, dose, instructions, duration_days, quantity, action, status
           FROM ncd_prescriptions WHERE patient_id = :p AND voided_at IS NULL AND status <> 'cancelled' ORDER BY ordered_at DESC LIMIT 300", ['p' => $pid]), 'medications') as $r) {
        $put($r['d'], 'medications', $r);
    }
    /* 2026-09-29: EVERYTHING Medisoft holds for this patient, every service (OPD,
       NCDs, ANC ...): each billed line of `orders` - medicines with their
       posology and whether the pharmacy gave them, consumables, lab exams,
       nursing acts, consultations, hospitalisation, ambulance, ticket
       modérateur -, Medisoft lab results and Medisoft diagnoses. */
    if ($mid > 0) {
        $linked = array_flip(array_map('intval', array_column($safe(fn() => run_select(
            'SELECT medisoft_order_id FROM ncd_prescriptions WHERE patient_id = :p AND medisoft_order_id IS NOT NULL', ['p' => $pid]), 'linked'), 'medisoft_order_id')));
        $M = MEDISOFT_DB;
        $rows = $safe(fn() => run_select(
            "SELECT o.order_id, o.date d, LOWER(o.type) type, o.item, o.quantity, o.unityp, o.done, s.service AS service_name,
                    CASE LOWER(o.type)
                      WHEN 'med' THEN pr.description
                      WHEN 'consommable' THEN cs.name_consommable
                      WHEN 'tm' THEN 'Ticket modérateur'
                      ELSE ac.act END AS name,
                    po.posologie, po.duration
               FROM $M.orders o
          LEFT JOIN $M.products pr ON LOWER(o.type) = 'med' AND pr.prod_id = o.item
          LEFT JOIN $M.consommables cs ON LOWER(o.type) = 'consommable' AND cs.id = o.item
          LEFT JOIN $M.acts ac ON LOWER(o.type) NOT IN ('med', 'consommable', 'tm') AND ac.act_id = o.item
          LEFT JOIN $M.posologies po ON po.order_id = o.order_id AND COALESCE(po.deleted, 0) = 0
          LEFT JOIN $M.services s ON s.id = o.service
              WHERE o.client_id = :c AND COALESCE(o.deleted, 0) = 0
              ORDER BY o.date DESC, o.order_id DESC LIMIT 1500", ['c' => $mid]), 'medisoft orders');
        $seenOrder = [];
        foreach ($rows as $r) {
            $oid = (int) $r['order_id'];
            if (isset($seenOrder[$oid])) { continue; }   // one posology row is enough
            $seenOrder[$oid] = true;
            $d = substr((string) $r['d'], 0, 10);
            if ($r['service_name']) { $days[$d]['services'][$r['service_name']] = true; }
            $line = ['name' => $r['name'] ?: ('Item ' . $r['item']), 'quantity' => $r['quantity'], 'price' => $r['unityp'],
                     'total' => round((float) $r['quantity'] * (float) $r['unityp'], 2), 'service' => $r['service_name'], 'done' => (int) $r['done']];
            switch ($r['type']) {
                case 'med':
                    if (isset($linked[$oid])) { break; }   // already listed from the NCD prescription
                    $put($d, 'medications', ['drug_name' => $line['name'], 'dose' => null, 'instructions' => $r['posologie'],
                        'duration_days' => $r['duration'], 'quantity' => $r['quantity'], 'action' => null,
                        'status' => ((int) $r['done'] === 2 ? 'dispensed' : 'ordered'), 'service' => $r['service_name'], 'source' => 'medisoft']);
                    break;
                case 'consommable': $put($d, 'consumables', $line); break;
                case 'laboratoire': $put($d, 'lab_orders_ms', $line); break;
                case 'soins': case 'consultation': $put($d, 'acts', $line + ['type' => $r['type'], 'act' => $line['name']]); break;
                default: $put($d, 'other_items', $line + ['type' => $r['type']]); break;   // TM, hospitalisation, ambulance ...
            }
        }
        // Medisoft lab results (the laboratory module)
        foreach ($safe(fn() => run_select(
            "SELECT lr.date d, COALESCE(ac.act, lr.exam) AS test, lr.pos_neg_result, lr.comment
               FROM $M.lab_results lr LEFT JOIN $M.acts ac ON ac.act_id = lr.exam_id
              WHERE lr.client_id = :c AND COALESCE(lr.deleted, 0) = 0 ORDER BY lr.date DESC LIMIT 500", ['c' => $mid]), 'medisoft lab results') as $r) {
            $put(substr((string) $r['d'], 0, 10), 'lab_results_ms', $r);
        }
        // Medisoft diagnoses (diag_client), every service
        foreach ($safe(fn() => run_select(
            "SELECT dc.date d, COALESCE(dg.english, dg.french) AS diagnosis_title, s.service AS service_name
               FROM $M.diag_client dc LEFT JOIN $M.diags dg ON dg.id = dc.diag_id LEFT JOIN $M.services s ON s.id = dc.service
              WHERE dc.client_id = :c AND COALESCE(dc.deleted, 0) = 0 ORDER BY dc.date DESC LIMIT 300", ['c' => $mid]), 'medisoft diagnoses') as $r) {
            if (!$r['diagnosis_title']) { continue; }
            $put(substr((string) $r['d'], 0, 10), 'diagnoses', ['diagnosis_title' => $r['diagnosis_title'], 'diagnosis_status' => null, 'is_chronic' => 0, 'service' => $r['service_name'], 'source' => 'medisoft']);
        }
    }
    foreach ($safe(fn() => run_select(
        "SELECT t.transfer_date d, COALESCE(t.to_facility_text, f.name) AS destination, t.reason, t.status, t.transfer_type
           FROM ncd_transfers t LEFT JOIN ncd_facilities f ON f.id = t.to_facility_id
          WHERE t.patient_id = :p AND t.voided_at IS NULL ORDER BY t.transfer_date DESC LIMIT 50", ['p' => $pid]), 'transfers') as $r) {
        $put((string) $r['d'], 'transfers', $r);
    }
    // the appointment booked AT each visit (created that day), and the status of the appointments themselves
    foreach ($safe(fn() => run_select(
        "SELECT DATE(created_at) d, appointment_date, status, visit_type FROM ncd_appointments
          WHERE patient_id = :p AND status <> 'cancelled' AND appointment_date > DATE(created_at) ORDER BY created_at DESC LIMIT 100", ['p' => $pid]), 'next') as $r) {
        $put($r['d'], 'next_appointment', $r);
    }
    $enc = [];
    foreach ($safe(fn() => run_select(
        "SELECT DATE(encounter_date) d, status, control_status, clinician_note, counselling_note
           FROM ncd_encounters WHERE patient_id = :p AND voided_at IS NULL ORDER BY encounter_date DESC LIMIT 200", ['p' => $pid]), 'encounters') as $r) {
        $d = (string) $r['d'];
        if (!isset($enc[$d]) || $r['status'] === 'closed') { $enc[$d] = $r; }
    }
    foreach ($enc as $d => $r) {
        $empty = !isset($days[$d]);
        if ($empty && $r['status'] !== 'closed' && trim((string) $r['clinician_note']) === '' && trim((string) $r['counselling_note']) === '') { continue; }
        $days[$d]['encounter'] = $r;
    }

    foreach ($days as $d => &$v) {
        // one lab line per test: NCD lab orders + Medisoft lab orders + Medisoft results
        $labs = [];
        foreach ($v['labs'] ?? [] as $l) { $labs[strtolower(trim((string) $l['test']))] = $l; }
        foreach ($v['lab_orders_ms'] ?? [] as $l) {
            $k = strtolower(trim((string) $l['name']));
            if (!isset($labs[$k])) { $labs[$k] = ['test' => $l['name'], 'result_value' => null, 'unit' => null, 'result_flag' => null]; }
        }
        foreach ($v['lab_results_ms'] ?? [] as $l) {
            $k = strtolower(trim((string) $l['test']));
            $val = trim((string) ($l['pos_neg_result'] ?? '')) !== '' ? $l['pos_neg_result'] : $l['comment'];
            if (!isset($labs[$k]) || $labs[$k]['result_value'] === null || $labs[$k]['result_value'] === '') {
                $labs[$k] = ['test' => $l['test'], 'result_value' => $val, 'unit' => $labs[$k]['unit'] ?? null, 'result_flag' => $labs[$k]['result_flag'] ?? null];
            }
        }
        unset($v['lab_orders_ms'], $v['lab_results_ms']);
        if ($labs) { $v['labs'] = array_values($labs); }
        if (!empty($v['diagnoses'])) {
            $dx = [];
            foreach ($v['diagnoses'] as $x) { $k = strtolower(trim((string) $x['diagnosis_title'])); if (!isset($dx[$k])) { $dx[$k] = $x; } }
            $v['diagnoses'] = array_values($dx);
        }
        if (!empty($v['services'])) { $v['services'] = array_keys($v['services']); }
        $sum = 0.0;
        foreach (['consumables', 'acts', 'other_items'] as $k) { foreach ($v[$k] ?? [] as $x) { $sum += (float) ($x['total'] ?? 0); } }
        if ($sum > 0) { $v['billed_other_than_medicines'] = round($sum); }
    }
    unset($v);
    krsort($days);
    $visits = [];
    foreach ($days as $d => $v) { $visits[] = ['date' => $d] + $v; }
    json_response(['ok' => true, 'patient_id' => $pid, 'data' => array_slice($visits, 0, 120)]);
}, 'patient-history');
