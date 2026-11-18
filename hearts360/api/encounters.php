<?php
require __DIR__ . '/../includes/bootstrap.php';

function ensure_encounter_combined_appointment_visit_type(): void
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
    } catch (Throwable $e) {}
}

function encounter_queue_next_appointment_labs(int $appointmentId, int $patientId, array $na): array
{
    if (empty($na['planned_labs']) || !is_array($na['planned_labs'])) {
        return ['queued' => 0, 'medisoft' => []];
    }
    if (!table_exists('ncd_lab_orders') || !table_exists('ncd_lab_order_tests')) { return ['queued' => 0, 'medisoft' => []]; }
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
    $appointmentDate = (string) ($na['appointment_date'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $appointmentDate)) { return ['queued' => 0, 'medisoft' => []]; }

    $lotIds = with_transaction(function (PDO $pdo) use ($appointmentId, $patientId, $na, $appointmentDate, $hasAppointmentColumn) {
        $orderedAt = $appointmentDate . ' ' . (($na['appointment_time'] ?? '') ?: '08:00:00');
        if ($hasAppointmentColumn) {
            $existing = $pdo->prepare("SELECT id FROM ncd_lab_orders WHERE patient_id=:p AND appointment_id=:a AND voided_at IS NULL ORDER BY id DESC LIMIT 1");
            $existing->execute(['p' => $patientId, 'a' => $appointmentId]);
        } else {
            $existing = $pdo->prepare("SELECT id FROM ncd_lab_orders WHERE patient_id=:p AND DATE(ordered_at)=:d AND encounter_id IS NULL AND voided_at IS NULL AND status<>'cancelled' ORDER BY id DESC LIMIT 1");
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

        $findSpecimen = $pdo->prepare('SELECT specimen_id FROM ncd_lab_test_catalog WHERE id = :id LIMIT 1');
        $add = $pdo->prepare('INSERT IGNORE INTO ncd_lab_order_tests (lab_order_id, test_id, specimen_id, status, created_at) VALUES (:o, :t, :sp, "ordered", NOW())');
        $lot = $pdo->prepare('SELECT id FROM ncd_lab_order_tests WHERE lab_order_id = :o AND test_id = :t LIMIT 1');
        $ids = [];
        foreach ($na['planned_labs'] as $lab) {
            $name = is_array($lab) ? ($lab['test_name'] ?? $lab['name'] ?? '') : (string) $lab;
            $name = trim((string) $name);
            $tid = is_array($lab) && !empty($lab['lab_test_id']) ? (int) $lab['lab_test_id'] : lab_catalog_id_by_name($name);
            if ($tid <= 0) { continue; }
            $findSpecimen->execute(['id' => $tid]);
            $spId = $findSpecimen->fetchColumn();
            $add->execute(['o' => $orderId, 't' => $tid, 'sp' => ($spId ?: null)]);
            $lot->execute(['o' => $orderId, 't' => $tid]);
            $lotId = (int) ($lot->fetchColumn() ?: 0);
            if ($lotId) { $ids[] = $lotId; }
        }
        return array_values(array_unique($ids));
    });

    $medisoft = [];
    if ($lotIds) {
        require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
        $pdo = db();
        ncd_ensure_lab_link_col($pdo);
        foreach ($lotIds as $lotId) {
            $r = push_lab_to_medisoft($pdo, (int) $lotId, $appointmentDate);
            $entry = ['lab_order_test_id' => (int) $lotId, 'status' => $r['status'] ?? 'unknown'];
            foreach (['order_ids', 'reason', 'message', 'client_id', 'acts'] as $k) {
                if (isset($r[$k])) { $entry[$k] = $r[$k]; }
            }
            $medisoft[] = $entry;
        }
    }
    return ['queued' => count($lotIds), 'medisoft' => $medisoft];
}

/**
 * v2-native encounters. Response shapes preserved (status aliased as
 * encounter_status; prescriptions returned as "medications").
 */
safe_endpoint(function (): void {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = query_param('action');

    if ($method === 'GET') {
        $id = query_param('id');
        if ($id) {
            $rows = run_select('SELECT e.*, e.status AS encounter_status FROM ncd_encounters e WHERE e.id = :id LIMIT 1', ['id' => $id]);
            if (!$rows) { json_response(['ok' => true, 'data' => null]); }
            $eid = (int) $rows[0]['id'];
            json_response(['ok' => true, 'data' => [
                'encounter'   => $rows[0],
                'vitals'      => run_select('SELECT * FROM ncd_vitals WHERE encounter_id=:e AND voided_at IS NULL ORDER BY measured_at', ['e' => $eid]),
                'complaints'  => run_select("SELECT es.id, es.encounter_id, es.symptom_id, es.role, es.other_text, ow.label AS onset, es.severity, (es.role='red_flag') AS is_red_flag, es.created_at, COALESCE(sc.name, es.other_text) AS complaint FROM ncd_encounter_symptoms es LEFT JOIN ncd_symptom_catalog sc ON sc.id=es.symptom_id LEFT JOIN ncd_onset_window ow ON ow.id=es.onset_id WHERE es.encounter_id=:e AND es.voided_at IS NULL", ['e' => $eid]),
                'diagnoses'   => run_select('SELECT * FROM ncd_encounter_diagnoses WHERE encounter_id=:e AND voided_at IS NULL ORDER BY diagnosed_at', ['e' => $eid]),
                'medications' => run_select('SELECT * FROM ncd_prescriptions WHERE encounter_id=:e AND voided_at IS NULL ORDER BY ordered_at', ['e' => $eid]),
                'labs'        => run_select('SELECT lo.*, lot.test_id FROM ncd_lab_orders lo LEFT JOIN ncd_lab_order_tests lot ON lot.lab_order_id=lo.id WHERE lo.encounter_id=:e AND lo.voided_at IS NULL', ['e' => $eid]),
            ]]);
        }
        $patientId = query_patient_id();
        $rows = run_select('SELECT e.*, e.status AS encounter_status FROM ncd_encounters e WHERE e.patient_id=:p AND e.voided_at IS NULL ORDER BY e.encounter_date DESC LIMIT 100', ['p' => $patientId]);
        json_response(['ok' => true, 'data' => $rows]);
    }

    if ($method === 'POST' && $action === 'close') { finalize_encounter(request_json()); }

    if ($method === 'POST') {
        $body = request_json();
        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id']);
        validate_enum($body, 'encounter_type', ['ncd_followup', 'confirmation', 'lab_review', 'refill', 'urgent', 'transfer']);
        validate_enum($body, 'control_status', ['controlled', 'uncontrolled', 'unknown']);
        $id = run_insert('INSERT INTO ncd_encounters (patient_id, facility_id, appointment_id, clinician_id, encounter_type, status, control_status, clinician_note, encounter_date, created_at, updated_at)
            VALUES (:patient_id,:facility_id,:appointment_id,:clinician_id,:encounter_type,:status,:control_status,:clinician_note,COALESCE(:encounter_date,NOW()),NOW(),NOW())', [
            'patient_id' => $body['patient_id'], 'facility_id' => $body['facility_id'] ?? current_facility_id(),
            'appointment_id' => $body['appointment_id'] ?? null, 'clinician_id' => current_user_id(),
            'encounter_type' => $body['encounter_type'] ?? 'ncd_followup', 'status' => $body['encounter_status'] ?? 'draft',
            'control_status' => $body['control_status'] ?? 'unknown', 'clinician_note' => $body['clinician_note'] ?? null,
            'encounter_date' => $body['encounter_date'] ?? null,
        ]);
        audit('open_encounter', 'encounter', $id, (int) $body['patient_id']);
        json_response(['ok' => true, 'id' => $id], 201);
    }

    if ($method === 'PATCH') {
        $body = request_json();
        require_payload_fields($body, ['id']);
        validate_enum($body, 'encounter_status', ['draft', 'open', 'closed', 'voided']);
        $fields = []; $params = ['id' => $body['id']];
        if (array_key_exists('encounter_status', $body)) { $fields[] = 'status = :status'; $params['status'] = $body['encounter_status']; }
        foreach (['control_status', 'clinician_note', 'closed_at'] as $f) {
            if (array_key_exists($f, $body)) { $fields[] = "$f = :$f"; $params[$f] = $body[$f]; }
        }
        if (!$fields) { json_error('No updatable fields supplied', 422); }
        db()->prepare('UPDATE ncd_encounters SET ' . implode(', ', $fields) . ', updated_at=NOW() WHERE id=:id')->execute($params);
        audit('update_encounter', 'encounter', (int) $body['id']);
        json_response(['ok' => true]);
    }

    if ($method === 'DELETE') {
        $id = require_query_param('id');
        db()->prepare('UPDATE ncd_encounters SET status="voided", voided_at=NOW(), voided_by=:by, void_reason=:r, updated_at=NOW() WHERE id=:id')
           ->execute(['id' => $id, 'by' => current_user_id(), 'r' => query_param('reason')]);
        audit('void_encounter', 'encounter', (int) $id, null, ['reason' => query_param('reason')]);
        json_response(['ok' => true]);
    }

    require_method(['GET', 'POST', 'PATCH', 'DELETE']);
}, 'encounters');

/** Transactional visit finalize (v2). Same payload contract as before. */
function finalize_encounter(array $body): void
{
    $patientId = resolve_patient_id($body);
    if (!$patientId) { json_error('patient_id or patient_code is required', 422); }
    $cs = in_array($body['control_status'] ?? 'unknown', ['controlled', 'uncontrolled', 'unknown'], true) ? $body['control_status'] : 'unknown';
    $vd = visit_now();   // shared helper in includes/bootstrap.php

    $result = with_transaction(function (PDO $pdo) use ($body, $patientId, $cs, $vd) {
        // 1. Encounter
        $eid = isset($body['encounter_id']) && is_numeric($body['encounter_id']) ? (int) $body['encounter_id'] : null;
        if ($eid) {
            // encounter_date is realigned too: the row is usually created by the
            // vitals autosave when the modal opens, so on a back-dated visit it
            // would otherwise keep the date it was created on.
            $pdo->prepare('UPDATE ncd_encounters SET status="closed", control_status=:cs, clinician_note=COALESCE(:n,clinician_note), counselling_note=COALESCE(:cn,counselling_note), encounter_date=COALESCE(:vd0,encounter_date), closed_at=COALESCE(:vd,NOW()), updated_at=NOW() WHERE id=:id')
               ->execute(['cs' => $cs, 'n' => $body['clinician_note'] ?? null, 'cn' => $body['counselling_note'] ?? null, 'vd0' => $vd, 'vd' => $vd, 'id' => $eid]);
            // Vitals already attached to this encounter by the live autosave.
            if ($vd) {
                $pdo->prepare('UPDATE ncd_vitals SET measured_at=:vd WHERE encounter_id=:e AND voided_at IS NULL AND DATE(measured_at)=CURDATE()')
                   ->execute(['vd' => $vd, 'e' => $eid]);
            }
        } else {
            $pdo->prepare('INSERT INTO ncd_encounters (patient_id,facility_id,appointment_id,clinician_id,encounter_type,status,control_status,clinician_note,counselling_note,encounter_date,closed_at,created_at,updated_at)
                VALUES (:p,:f,:a,:c,:t,"closed",:cs,:n,:cn,COALESCE(:vd,NOW()),COALESCE(:vd2,NOW()),NOW(),NOW())')
               ->execute(['p' => $patientId, 'f' => current_facility_id(), 'a' => $body['appointment_id'] ?? null, 'c' => current_user_id(),
                          't' => $body['encounter_type'] ?? 'ncd_followup', 'cs' => $cs, 'n' => $body['clinician_note'] ?? null, 'cn' => $body['counselling_note'] ?? null,
                          'vd' => $vd, 'vd2' => $vd]);
            $eid = (int) $pdo->lastInsertId();
        }

        // 1b. Propagate the visit's control assessment to the patient's active
        // problem list, so the Patients-page cohort cards (Controlled / Uncontrolled /
        // Under-confirmation) reflect the most recent visit. Only applied when an
        // explicit controlled/uncontrolled was recorded — never 'unknown', so a
        // routine close can't wipe a clinician-set value. NOTE: with multiple active
        // conditions this sets them all to the visit value (single per-visit input).
        if ($cs === 'controlled' || $cs === 'uncontrolled') {
            $pdo->prepare("UPDATE ncd_patient_conditions SET control_status = :cs, updated_at = NOW()
                           WHERE patient_id = :p AND status = 'active'")
               ->execute(['cs' => $cs, 'p' => $patientId]);
        }

        // 2. Vitals (point-of-care BS kept on vitals)
        if (!empty($body['vitals']) && is_array($body['vitals'])) {
            $v = $body['vitals'];
            $pdo->prepare('INSERT INTO ncd_vitals (patient_id,encounter_id,systolic_bp,diastolic_bp,pulse,temperature_c,weight_kg,height_cm,spo2,fbs_mg_dl,rbs_mg_dl,respiratory_rate,waist_cm,pain_score,measured_at,created_at)
                VALUES (:p,:e,:sys,:dia,:pulse,:temp,:wt,:ht,:spo2,:fbs,:rbs,:rr,:waist,:pain,COALESCE(:vd,NOW()),NOW())')
               ->execute(['p' => $patientId, 'e' => $eid, 'vd' => $vd, 'sys' => $v['systolic_bp'] ?? null, 'dia' => $v['diastolic_bp'] ?? null,
                 'pulse' => $v['pulse'] ?? null, 'temp' => $v['temperature_c'] ?? null, 'wt' => $v['weight_kg'] ?? null, 'ht' => $v['height_cm'] ?? null,
                 'spo2' => $v['spo2'] ?? null, 'fbs' => $v['fbs_mg_dl'] ?? null, 'rbs' => $v['rbs_mg_dl'] ?? null,
                 'rr' => $v['respiratory_rate'] ?? null, 'waist' => $v['waist_cm'] ?? null, 'pain' => $v['pain_score'] ?? null]);
            /* 16 Nov 2026: the same reading is also written to Medisoft's vital_sign, like a save from the vitals form */
            try {
                require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
                $vrow = $pdo->prepare('SELECT * FROM ncd_vitals WHERE id = :id');
                $vrow->execute(['id' => (int) $pdo->lastInsertId()]);
                $vr = $vrow->fetch(PDO::FETCH_ASSOC);
                if ($vr) ncd_push_vitals_to_medisoft($pdo, $vr);
            } catch (Throwable $e) {
                error_log('[encounters] ncd_push_vitals_to_medisoft failed: ' . $e->getMessage());
            }
        }

        // 3. Complaints → encounter_symptoms.
        // Normally managed live via api/complaints.php (replace sync), so the close
        // payload omits them and we leave the synced rows untouched. Only when a
        // non-empty set is explicitly supplied do we replace (void existing first)
        // so re-closing can never duplicate rows.
        if (!empty($body['complaints']) && is_array($body['complaints'])) {
            $pdo->prepare('UPDATE ncd_encounter_symptoms SET voided_at=NOW() WHERE encounter_id=:e AND voided_at IS NULL')->execute(['e' => $eid]);
            $symStmt = $pdo->prepare('INSERT INTO ncd_encounter_symptoms (encounter_id,symptom_id,role,other_text,onset_id,severity,created_at) VALUES (:e,:sid,:role,:other,:onset_id,:sev,NOW())');
            $symLookup = $pdo->prepare('SELECT id FROM ncd_symptom_catalog WHERE name=:n LIMIT 1');
            $symPromote = $pdo->prepare('INSERT IGNORE INTO ncd_symptom_catalog (name, is_red_flag, is_active) VALUES (:n,:rf,1)');
            $onsetLookup = $pdo->prepare('SELECT id FROM ncd_onset_window WHERE label=:l LIMIT 1');
            foreach ($body['complaints'] as $c) {
                if (empty($c['complaint'])) { continue; }
                $role = in_array($c['role'] ?? '', ['chief', 'symptom', 'red_flag'], true) ? $c['role'] : 'chief';
                $symLookup->execute(['n' => $c['complaint']]); $sid = $symLookup->fetchColumn();
                if (!$sid) {
                    $symPromote->execute(['n' => $c['complaint'], 'rf' => ($role === 'red_flag' ? 1 : 0)]);
                    $symLookup->execute(['n' => $c['complaint']]); $sid = $symLookup->fetchColumn();
                }
                $oid = null;
                if (!empty($c['onset'])) { $onsetLookup->execute(['l' => $c['onset']]); $oid = $onsetLookup->fetchColumn() ?: null; }
                $symStmt->execute(['e' => $eid, 'sid' => $sid ?: null, 'role' => $role, 'other' => $sid ? null : $c['complaint'],
                    'onset_id' => $oid, 'sev' => $c['severity'] ?? 'Not specified']);
            }
        }

        // 4. Diagnoses (+ problem-list sync)
        // Only replace when a non-empty set is supplied. Void this encounter's
        // existing diagnoses first so re-closing the same encounter can never
        // duplicate rows (mirrors the complaints replace-sync above).
        if (!empty($body['diagnoses']) && is_array($body['diagnoses'])) {
            $pdo->prepare('UPDATE ncd_encounter_diagnoses SET voided_at=NOW() WHERE encounter_id=:e AND voided_at IS NULL')->execute(['e' => $eid]);
        }
        $dxStmt = $pdo->prepare('INSERT INTO ncd_encounter_diagnoses (patient_id,encounter_id,condition_id,icd11_code,diagnosis_title,diagnosis_status,is_chronic,severity,onset_date,diagnosed_at,created_at)
            VALUES (:p,:e,:cid,:icd,:title,:st,:chronic,:sev,:onset,COALESCE(:vd,NOW()),NOW())');
        $dxStatuses = ['Active', 'Suspected', 'Resolved', 'Inactive'];
        foreach (($body['diagnoses'] ?? []) as $d) {
            if (empty($d['diagnosis_title'])) { continue; }
            $cid = condition_id_by_icd($pdo, $d['icd11_code'] ?? null);
            // Chronic = explicit override when supplied, else NCD catalog match.
            $chronic = array_key_exists('is_chronic', $d) ? (int) (bool) $d['is_chronic'] : ($cid ? 1 : 0);
            if (!$chronic) { $cid = null; }
            // Whitelist status against the column ENUM so an unexpected value can
            // never abort the whole close transaction (which would strand the encounter).
            $st = in_array($d['diagnosis_status'] ?? '', $dxStatuses, true) ? $d['diagnosis_status'] : 'Active';
            $onset = !empty($d['onset_date']) ? $d['onset_date'] : null;
            $dxStmt->execute(['p' => $patientId, 'e' => $eid, 'cid' => $cid, 'icd' => $d['icd11_code'] ?? null, 'title' => $d['diagnosis_title'],
                'st' => $st, 'chronic' => $chronic, 'sev' => $d['severity'] ?? null, 'onset' => $onset, 'vd' => $vd]);
            if ($chronic && $cid) { sync_patient_condition($pdo, $patientId, $cid, $cs, $vd); }
        }

        // 5. Prescriptions (replace-sync; mirrors the diagnoses block above).
        // Closing an encounter must be idempotent: re-closing the same encounter, or
        // closing after meds were added live via api/medications.php, previously
        // re-INSERTed the whole set every time and duplicated rows. Fix:
        //   (a) when a non-empty set is supplied, void this encounter's prior
        //       NON-dispensed prescriptions first (dispensed rows are preserved —
        //       they represent medicine already given);
        //   (b) skip inserting a medication that already exists on this encounter
        //       (same medication/drug + dose), which also de-dupes within the payload.
        if (!empty($body['medications']) && is_array($body['medications'])) {
            $pdo->prepare("UPDATE ncd_prescriptions SET status='cancelled', voided_at=NOW(), voided_by=:by,
                            void_reason='superseded at encounter close', updated_at=NOW()
                            WHERE encounter_id=:e AND voided_at IS NULL
                              AND status NOT IN ('dispensed','partially_dispensed')")
                ->execute(['e' => $eid, 'by' => current_user_id()]);
        }
        $rxExists = $pdo->prepare("SELECT id FROM ncd_prescriptions
            WHERE encounter_id=:e AND voided_at IS NULL
              AND COALESCE(medication_id,0)=COALESCE(:med,0)
              AND COALESCE(drug_name,'')=COALESCE(:drug,'')
              AND COALESCE(dose,'')=COALESCE(:dose,'') LIMIT 1");
        $rxStmt = $pdo->prepare('INSERT INTO ncd_prescriptions (patient_id,encounter_id,medication_id,prescriber_id,drug_name,action,dose,form_id,route_id,frequency_id,duration_days,quantity,instructions,status,ordered_at,created_at,updated_at)
            VALUES (:p,:e,:med,:prescriber,:drug,:action,:dose,:form,:route,:freq,:dur,:qty,:instr,:status,COALESCE(:vd,NOW()),NOW(),NOW())');
        foreach (($body['medications'] ?? []) as $m) {
            $med = $m['medication_id'] ?? null;
            $drug = $m['drug_name'] ?? ($m['instructions'] ?? null);
            $dose = $m['dose'] ?? null;
            // Skip if an identical prescription is already on this encounter (e.g. a
            // dispensed row preserved above, or a duplicate entry within the payload).
            $rxExists->execute(['e' => $eid, 'med' => $med, 'drug' => $drug, 'dose' => $dose]);
            if ($rxExists->fetchColumn()) { continue; }
            $rxStmt->execute(['p' => $patientId, 'e' => $eid, 'med' => $med, 'vd' => $vd,
                'prescriber' => current_user_id(),
                'drug' => $drug, 'action' => $m['action'] ?? 'start', 'dose' => $dose,
                'form' => lookup_id($pdo, 'dosage_form_catalog', $m['form'] ?? null), 'route' => lookup_id($pdo, 'route_catalog', $m['route'] ?? null),
                'freq' => lookup_id($pdo, 'frequency_catalog', $m['frequency'] ?? null), 'dur' => $m['duration_days'] ?? null,
                'qty' => $m['quantity'] ?? null, 'instr' => $m['instructions'] ?? null, 'status' => $m['order_status'] ?? 'pending_dispensing']);
        }

        // 6. Lab orders → order tests (idempotent; mirrors api/lab-tests.php sync).
        // Previously each close INSERTed a fresh lab_order per test, so re-closing the
        // same encounter duplicated orders/tests. Fix: reuse this encounter's open
        // order (create one if none) and INSERT IGNORE each test — the
        // uq_order_test (lab_order_id, test_id) unique key makes re-close a no-op.
        $labItems = array_filter((array) ($body['labs'] ?? []), function ($l) { return !empty($l['lab_test_id']); });
        if ($labItems) {
            $loRow = $pdo->prepare("SELECT id FROM ncd_lab_orders WHERE encounter_id=:e AND voided_at IS NULL AND status<>'cancelled' ORDER BY id DESC LIMIT 1");
            $loRow->execute(['e' => $eid]);
            $loid = (int) $loRow->fetchColumn();
            if (!$loid) {
                $firstPrio = 'Routine';
                foreach ($labItems as $l0) { if (!empty($l0['priority'])) { $firstPrio = $l0['priority']; break; } }
                     $pdo->prepare('INSERT INTO ncd_lab_orders (patient_id,encounter_id,ordered_by,priority,status,ordered_at,created_at,updated_at) VALUES (:p,:e,:by,:pr,:st,COALESCE(:vd,NOW()),NOW(),NOW())')
                         ->execute(['p' => $patientId, 'e' => $eid, 'by' => current_local_user_id(), 'pr' => $firstPrio, 'st' => 'ordered', 'vd' => $vd]);
                $loid = (int) $pdo->lastInsertId();
            }
            $lotStmt = $pdo->prepare('INSERT IGNORE INTO ncd_lab_order_tests (lab_order_id,test_id,specimen_id,status,created_at) VALUES (:o,:t,:sp,:st,NOW())');
            foreach ($labItems as $l) {
                $spId = null;
                if (!empty($l['sample_type'])) {
                    $sp = run_select('SELECT id FROM ncd_specimen_type WHERE name = :n LIMIT 1', ['n' => $l['sample_type']]);
                    $spId = $sp[0]['id'] ?? null;
                }
                $lotStmt->execute(['o' => $loid, 't' => $l['lab_test_id'], 'sp' => $spId, 'st' => $l['status'] ?? 'ordered']);
            }
        }

        // 7. Complete source appointment
        if (!empty($body['appointment_id'])) {
            $pdo->prepare('UPDATE ncd_appointments SET status="completed", encounter_id=:e, updated_at=NOW() WHERE id=:id')->execute(['e' => $eid, 'id' => $body['appointment_id']]);
        }

        // 8. Next appointment (date + visit type + reason + instructions + planned labs)
        $nextId = null;
        $nextLabQueue = ['queued' => 0, 'medisoft' => []];
        if (!empty($body['next_appointment']['appointment_date'])) {
            ensure_encounter_combined_appointment_visit_type();
            $na = $body['next_appointment'];
            $hasInstr = column_exists('ncd_appointments', 'instructions');
            $sql = $hasInstr
                ? 'INSERT INTO ncd_appointments (patient_id,appointment_date,appointment_time,visit_type,reason,instructions,status,reminder_status,created_at,updated_at)
                   VALUES (:p,:d,:t,:vt,:r,:instr,"booked","pending",NOW(),NOW())'
                : 'INSERT INTO ncd_appointments (patient_id,appointment_date,appointment_time,visit_type,reason,status,reminder_status,created_at,updated_at)
                   VALUES (:p,:d,:t,:vt,:r,"booked","pending",NOW(),NOW())';
            $args = [
                'p' => $patientId,
                'd' => $na['appointment_date'],
                't' => $na['appointment_time'] ?? null,
                'vt' => $na['visit_type'] ?? 'ncd_followup',
                'r' => $na['reason'] ?? null,
            ];
            if ($hasInstr) { $args['instr'] = $na['instructions'] ?? null; }
            $pdo->prepare($sql)->execute($args);
            $nextId = (int) $pdo->lastInsertId();

            // Planned labs for the next visit (separate from today's lab_orders).
            if ($nextId && !empty($na['planned_labs']) && is_array($na['planned_labs']) && table_exists('ncd_appointment_planned_labs')) {
                $pl = $pdo->prepare('INSERT INTO ncd_appointment_planned_labs (appointment_id,lab_test_id,test_name,created_at) VALUES (:aid,:tid,:name,NOW())');
                foreach ($na['planned_labs'] as $lab) {
                    $name = is_array($lab) ? ($lab['test_name'] ?? $lab['name'] ?? '') : (string) $lab;
                    $name = trim((string) $name);
                    if ($name === '') { continue; }
                    $tid = is_array($lab) && !empty($lab['lab_test_id']) ? (int) $lab['lab_test_id'] : lab_catalog_id_by_name($name);
                    $pl->execute(['aid' => $nextId, 'tid' => $tid, 'name' => $name]);
                }
            }
            $nextLabQueue = encounter_queue_next_appointment_labs($nextId, $patientId, $na);
        }

        // 9. Follow-up
        if (!empty($body['followup']['issue_type'])) {
            $f = $body['followup'];
            $pdo->prepare('INSERT INTO ncd_followup_events (patient_id,appointment_id,issue_type,due_date,risk_rank,outreach_status,created_at,updated_at)
                VALUES (:p,:a,:i,:due,:risk,"needs-human-action",NOW(),NOW())')
               ->execute(['p' => $patientId, 'a' => $nextId, 'i' => $f['issue_type'], 'due' => $f['due_date'] ?? null, 'risk' => $f['risk_rank'] ?? 1]);
        }

        // 10. Derived patient state: enrollment last visit + reactivation; condition control
        // GREATEST, not a plain assignment: closing a back-dated visit must never
        // drag last_visit_at backwards past a more recent real visit.
        $pdo->prepare('UPDATE ncd_program_enrollments
                SET last_visit_at=GREATEST(COALESCE(last_visit_at, "1000-01-01 00:00:00"), COALESCE(:vd,NOW())),
              care_status=CASE WHEN care_status IN ("dropped_out","lost_to_follow_up") THEN "active" ELSE care_status END, updated_at=NOW()
            WHERE patient_id=:id AND program="ncd"')->execute(['id' => $patientId, 'vd' => $vd]);
        $pdo->prepare('UPDATE ncd_patient_conditions SET control_status=:cs, updated_at=NOW() WHERE patient_id=:id AND status="active"')->execute(['cs' => $cs, 'id' => $patientId]);

        return ['encounter_id' => $eid, 'next_appointment_id' => $nextId, 'lab_queue' => $nextLabQueue];
    });

    audit('close_encounter', 'encounter', $result['encounter_id'], $patientId, ['control_status' => $cs]);
    json_response(['ok' => true, 'data' => $result], 201);
}

function condition_id_by_icd(PDO $pdo, ?string $icd): ?int
{
    if (!$icd) { return null; }
    $s = $pdo->prepare('SELECT id FROM ncd_condition_catalog WHERE icd11_code=:i LIMIT 1');
    $s->execute(['i' => $icd]); $v = $s->fetchColumn();
    return $v ? (int) $v : null;
}
function lookup_id(PDO $pdo, string $table, ?string $name): ?int
{
    if (!$name) { return null; }
    $table = ncd_t($table);
    $s = $pdo->prepare("SELECT id FROM `$table` WHERE name=:n LIMIT 1");
    $s->execute(['n' => $name]); $v = $s->fetchColumn();
    return $v ? (int) $v : null;
}
function sync_patient_condition(PDO $pdo, int $patientId, ?int $conditionId, string $cs, ?string $vd = null): void
{
    if (!$conditionId) { return; }
    $pdo->prepare('INSERT INTO ncd_patient_conditions (patient_id,condition_id,diagnosis_date,status,control_status,created_at,updated_at)
        VALUES (:p,:c,COALESCE(DATE(:vd),CURDATE()),"active",:cs,NOW(),NOW())
        ON DUPLICATE KEY UPDATE control_status=VALUES(control_status), status="active", updated_at=NOW()')
       ->execute(['p' => $patientId, 'c' => $conditionId, 'cs' => $cs, 'vd' => $vd]);
}
