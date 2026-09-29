<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

/**
 * Complaints / chief complaints for an encounter (encounter_symptoms).
 *
 *   GET   ?encounter_id=            → complaints for that encounter
 *   GET   ?patient_id=|patient_code=→ complaints for the patient's latest open
 *                                     encounter (+ resolved encounter_id, none flag)
 *   POST  ?action=replace {patient, [encounter_id], complaints:[…], no_complaints_today}
 *                                   → full sync: voids existing rows, inserts the
 *                                     supplied set, records the none flag. Idempotent
 *                                     (re-saving never duplicates). Ensures an
 *                                     encounter when one isn't supplied.
 *   POST  {encounter_id, complaint, …} → legacy single-add (preserved)
 */

const COMPLAINT_SEVERITIES = ['Mild', 'Moderate', 'Severe', 'Emergency', 'Not specified'];

/** Resolve the acting user for complaint operations (session user, then encounter clinician). */
function complaints_actor_user_id(?int $encounterId = null): ?int
{
    if ($encounterId && $encounterId > 0) {
        $r = run_select('SELECT clinician_id FROM ncd_encounters WHERE id = :e LIMIT 1', ['e' => $encounterId]);
        $cid = isset($r[0]['clinician_id']) ? (int) $r[0]['clinician_id'] : 0;
        if ($cid > 0) { return $cid; }
    }
    $uid = current_user_id();
    if ($uid && $uid > 0) { return $uid; }
    return null;
}

/** Best-effort actor identity for Medisoft syncs tied to complaints/consultations. */
function complaints_actor_identity(?int $encounterId = null): array
{
    $userId = complaints_actor_user_id($encounterId);
    if ($userId && $userId > 0) {
        $rows = run_select('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => $userId]);
        if ($rows) {
            $row = $rows[0];
            return [
                'user_id' => $userId,
                'full_name' => trim((string) ($row['full_name'] ?? $row['fullname'] ?? '')),
                'username' => trim((string) ($row['username'] ?? '')),
            ];
        }
    }

    $actor = function_exists('current_user') ? current_user() : null;
    return [
        'user_id' => $userId,
        'full_name' => trim((string) ($_SESSION['name'] ?? ($actor['full_name'] ?? ($actor['fullname'] ?? '')))),
        'username' => trim((string) ($_SESSION['valid_user'] ?? ($actor['username'] ?? ''))),
    ];
}

/** Resolve the Medisoft consultation act row from acts table using the actor education level. */
function consultation_act_row_for_education(PDO $pdo, ?string $educationLevel): ?array
{
    $ed = strtolower(trim((string) $educationLevel));
    $level = 'a1';
    $fallbackIds = [28, 26];

    if (preg_match('/\ba2\b/', $ed) || strpos($ed, 'enrolled nurse') !== false || strpos($ed, 'a2 nurse') !== false) {
        $level = 'a2';
        $fallbackIds = [27];
    } elseif (preg_match('/\ba0\b/', $ed) || strpos($ed, 'bachelor nurse') !== false || strpos($ed, 'a0 nurse') !== false || strpos($ed, 'bsc nurse') !== false) {
        $level = 'a0';
        $fallbackIds = [29];
    }

    $sql = "SELECT act_id, act, ta, tb, tc, td, te, insured
            FROM " . MEDISOFT_DB . ".acts
            WHERE LOWER(COALESCE(type, '')) = 'consultation'
              AND LOWER(COALESCE(act, '')) LIKE :level_like
            ORDER BY CASE
                WHEN LOWER(COALESCE(act, '')) = :exact_name THEN 0
                WHEN LOWER(COALESCE(act, '')) LIKE :nurse_like THEN 1
                WHEN LOWER(COALESCE(act, '')) LIKE :paramedical_like THEN 2
                ELSE 3
            END, act_id ASC
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':level_like' => '%' . $level . '%',
        ':exact_name' => 'consultation by nurse ' . $level,
        ':nurse_like' => '%nurse%' . $level . '%',
        ':paramedical_like' => '%paramedical%' . $level . '%',
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        return $row;
    }

    foreach ($fallbackIds as $fallbackId) {
        $fallbackStmt = $pdo->prepare(
            "SELECT act_id, act, ta, tb, tc, td, te, insured
             FROM " . MEDISOFT_DB . ".acts WHERE act_id = :act LIMIT 1"
        );
        $fallbackStmt->execute([':act' => $fallbackId]);
        $fallbackRow = $fallbackStmt->fetch(PDO::FETCH_ASSOC);
        if ($fallbackRow) {
            return $fallbackRow;
        }
    }

    return null;
}

/** Current encounter id for a patient: latest non-voided, preferring open/draft. */
function complaints_open_encounter(int $patientId): ?int
{
    $r = run_select(
        "SELECT id FROM ncd_encounters
         WHERE patient_id = :p AND voided_at IS NULL
         ORDER BY (status IN ('draft','open')) DESC, encounter_date DESC, id DESC LIMIT 1",
        ['p' => $patientId]
    );
    return $r ? (int) $r[0]['id'] : null;
}

/** Automatically charges a consultation fee to Medisoft based on the nurse's education level. */
function auto_consultation_order(int $patientId, ?int $encounterId = null): void
{
    try {
        $pdo = db();
        require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
        $identity = complaints_actor_identity($encounterId);
        $msUserId = resolve_medisoft_user_id(
            $pdo,
            $identity['full_name'] !== '' ? $identity['full_name'] : null,
            $identity['username'] !== '' ? $identity['username'] : null,
            true
        );
        if ($msUserId <= 0) {
            error_log('auto_consultation_order: no medisoft user resolved for actor "' . ($identity['full_name'] ?: $identity['username'] ?: 'unknown') . '"');
            return;
        }
        
        $m_stmt = $pdo->prepare("SELECT education_level FROM " . MEDISOFT_DB . ".users WHERE id = :id LIMIT 1");
        $m_stmt->execute([':id' => $msUserId]);
        $eduLevel = trim($m_stmt->fetchColumn() ?: '');
        $actRow = consultation_act_row_for_education($pdo, $eduLevel);

        if (!$actRow || empty($actRow['act_id'])) {
            error_log('auto_consultation_order: unsupported nurse level "' . $eduLevel . '" for user ' . ($identity['full_name'] ?: $identity['username'] ?: 'unknown'));
            return;
        }
        $actId = (int) $actRow['act_id'];

        // Get the medisoft patient id from hearts360
        $p = $pdo->prepare("SELECT medisoft_patient_id FROM ncd_patients WHERE id = :pid LIMIT 1");
        $p->execute([':pid' => $patientId]);
        $clientId = (int)$p->fetchColumn();
        if (!$clientId) return;

        // Get insurance id from Medisoft
        $ins = $pdo->prepare("SELECT insurance_id FROM " . MEDISOFT_DB . ".patients WHERE patient_id = :cid LIMIT 1");
        $ins->execute([':cid' => $clientId]);
        $insuId = (int)$ins->fetchColumn();

        $visitChk = $pdo->prepare("SELECT mouvement_id FROM " . MEDISOFT_DB . ".clientts WHERE client_id = :cid AND date = CURDATE() AND service_id = 10 AND (deleted IS NULL OR deleted = 0) ORDER BY time DESC LIMIT 1");
        $visitChk->execute([':cid' => $clientId]);
        if (!$visitChk->fetchColumn()) {
            $visitIns = $pdo->prepare("INSERT INTO " . MEDISOFT_DB . ".clientts (client_id, service_id, token, date, user_id) VALUES (:cid, 10, 1, CURDATE(), :user)");
            $visitIns->execute([':cid' => $clientId, ':user' => $msUserId]);
        }
        
        // Prevent duplicate order today for this patient and act
                $chk = $pdo->prepare("
                        SELECT order_id FROM " . MEDISOFT_DB . ".orders 
                        WHERE client_id = :cid AND item = :act AND type = 'consultation' 
                            AND service = 10 AND date = CURDATE() AND deleted = 0 
                        LIMIT 1
                ");
        $chk->execute([':cid' => $clientId, ':act' => $actId]);
        if ($chk->fetchColumn()) return; 

        $bill = ncd_act_billing($actRow, $insuId);
        $price = (float)$bill['unit'];
        $ins = (int)$bill['insured'];
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $period = date('F-Y');

        $insStmt = $pdo->prepare("
            INSERT INTO " . MEDISOFT_DB . ".orders 
            (client_id, item, type, quantity, unityp, service, period, time, date, status, insured, user, discharge, done)
            VALUES (:cid, :item, 'consultation', 1, :price, 10, :period, :now, :today, '1', :ins, :user, 0, 0)
        ");
        $insStmt->execute([
            ':cid' => $clientId,
            ':item' => $actId,
            ':price' => $price,
            ':period' => $period,
            ':now' => $now,
            ':today' => $today,
            ':ins' => $ins,
            ':user' => $msUserId
        ]);
        
    } catch (\Throwable $e) {
        error_log("auto_consultation_order error: " . $e->getMessage());
    }
}

safe_endpoint(function (): void {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = query_param('action');

    if ($method === 'GET') {
        $encounterId = query_param('encounter_id');
        if (!$encounterId || !is_numeric($encounterId)) {
            $pid = resolve_patient_id(['patient_id' => query_param('patient_id'), 'patient_code' => query_param('patient_code')]);
            $encounterId = $pid ? complaints_open_encounter($pid) : null;
        }
        if (!$encounterId) {
            json_response(['ok' => true, 'data' => [], 'encounter_id' => null, 'no_complaints_today' => null]);
        }
        // onset label comes from the lookup; is_red_flag is derived from role.
        $rows = run_select(
            "SELECT es.id, es.encounter_id, es.symptom_id, es.role, es.other_text,
                    ow.label AS onset, es.severity, (es.role = 'red_flag') AS is_red_flag,
                    es.created_at, COALESCE(sc.name, es.other_text) AS complaint
             FROM ncd_encounter_symptoms es
             LEFT JOIN ncd_symptom_catalog sc ON sc.id = es.symptom_id
             LEFT JOIN ncd_onset_window ow   ON ow.id = es.onset_id
             WHERE es.encounter_id = :e AND es.voided_at IS NULL ORDER BY es.created_at, es.id",
            ['e' => (int) $encounterId]
        );
        $a = run_select('SELECT no_complaints_today, assessment_note FROM ncd_encounter_complaint_assessment WHERE encounter_id = :e', ['e' => (int) $encounterId]);
        json_response([
            'ok' => true, 'data' => $rows, 'encounter_id' => (int) $encounterId,
            'no_complaints_today' => $a[0]['no_complaints_today'] ?? null,
            'assessment_note' => $a[0]['assessment_note'] ?? null,
        ]);
    }

    if ($method === 'POST' && $action === 'replace') {
        $body = request_json();
        $patientId = resolve_patient_id($body);
        if (!$patientId) { json_error('patient_id or patient_code is required', 422); }
        $complaints = (isset($body['complaints']) && is_array($body['complaints'])) ? $body['complaints'] : [];
        $none = !empty($body['no_complaints_today']) ? 1 : 0;

        $result = with_transaction(function (PDO $pdo) use ($body, $patientId, $complaints, $none) {
            // Resolve / ensure an encounter to attach complaints to.
            $eid = (!empty($body['encounter_id']) && is_numeric($body['encounter_id'])) ? (int) $body['encounter_id'] : null;
            if (!$eid) {
                $open = $pdo->prepare("SELECT id FROM ncd_encounters WHERE patient_id = :p AND voided_at IS NULL ORDER BY (status IN ('draft','open')) DESC, encounter_date DESC, id DESC LIMIT 1");
                $open->execute(['p' => $patientId]);
                $found = $open->fetchColumn();
                $eid = $found ? (int) $found : null;
            }
            if (!$eid) {
                $actorId = complaints_actor_user_id(null);
                // encounter_date follows the visit date the user is working on.
                $ins = $pdo->prepare("INSERT INTO ncd_encounters (patient_id, facility_id, clinician_id, encounter_type, status, encounter_date, created_at, updated_at)
                    VALUES (:p, :f, :c, 'ncd_followup', 'open', COALESCE(:vd,NOW()), NOW(), NOW())");
                $ins->execute(['p' => $patientId, 'f' => current_facility_id(), 'c' => $actorId, 'vd' => visit_now()]);
                $eid = (int) $pdo->lastInsertId();
            }

            // Onset label → onset_window id (controlled vocabulary).
            $onsetLookup = $pdo->prepare('SELECT id FROM ncd_onset_window WHERE label = :l LIMIT 1');
            $resolveOnset = function ($label) use ($onsetLookup) {
                $label = trim((string) $label);
                if ($label === '') { return null; }
                $onsetLookup->execute(['l' => $label]);
                $id = $onsetLookup->fetchColumn();
                return $id ? (int) $id : null;
            };

            // Diff-based replace keyed by role|complaint: update changed rows in place,
            // insert new ones, hard-delete removed ones — no duplicate accumulation.
            $curStmt = $pdo->prepare("SELECT es.id, es.role, COALESCE(sc.name, es.other_text) AS cname, es.onset_id, es.severity
                FROM ncd_encounter_symptoms es LEFT JOIN ncd_symptom_catalog sc ON sc.id = es.symptom_id
                WHERE es.encounter_id = :e AND es.voided_at IS NULL");
            $curStmt->execute(['e' => $eid]);
            $curMap = [];
            foreach ($curStmt->fetchAll() as $row) {
                $curMap[strtolower(($row['role'] ?: 'chief') . '|' . $row['cname'])] = $row;
            }

            $lookup = $pdo->prepare('SELECT id FROM ncd_symptom_catalog WHERE name = :n LIMIT 1');
            $promote = $pdo->prepare('INSERT IGNORE INTO ncd_symptom_catalog (name, is_red_flag, is_active) VALUES (:n, :rf, 1)');
            $insert = $pdo->prepare('INSERT INTO ncd_encounter_symptoms (encounter_id, symptom_id, role, other_text, onset_id, severity, created_at)
                VALUES (:e, :sid, :role, :other, :onset_id, :sev, NOW())');
            $update = $pdo->prepare('UPDATE ncd_encounter_symptoms SET onset_id = :onset_id, severity = :sev WHERE id = :id');
            $delete = $pdo->prepare('DELETE FROM ncd_encounter_symptoms WHERE id = :id');
            $validRoles = ['chief', 'symptom', 'red_flag'];
            $seen = [];
            $count = 0;
            foreach ($complaints as $c) {
                $name = trim((string) ($c['complaint'] ?? ''));
                if ($name === '') { continue; }
                $role = in_array($c['role'] ?? '', $validRoles, true) ? $c['role'] : 'chief';
                $key = strtolower($role . '|' . $name);
                if (isset($seen[$key])) { continue; } // de-dup within payload
                $seen[$key] = true;
                $count++;
                $sev = in_array($c['severity'] ?? '', COMPLAINT_SEVERITIES, true) ? $c['severity'] : 'Not specified';
                $oid = $resolveOnset($c['onset'] ?? null);
                if (isset($curMap[$key])) {
                    $row = $curMap[$key];
                    if ((int) $row['onset_id'] !== (int) $oid || $row['severity'] !== $sev) {
                        $update->execute(['onset_id' => $oid, 'sev' => $sev, 'id' => $row['id']]);
                    }
                    unset($curMap[$key]);
                } else {
                    $lookup->execute(['n' => $name]);
                    $sid = $lookup->fetchColumn();
                    if (!$sid) {
                        // Auto-promote a new term into the catalog so every complaint links to it.
                        $promote->execute(['n' => $name, 'rf' => ($role === 'red_flag' ? 1 : 0)]);
                        $lookup->execute(['n' => $name]);
                        $sid = $lookup->fetchColumn();
                    }
                    $insert->execute(['e' => $eid, 'sid' => $sid ?: null, 'role' => $role, 'other' => $sid ? null : $name, 'onset_id' => $oid, 'sev' => $sev]);
                }
            }
            // Anything left in curMap is no longer present → remove it.
            foreach ($curMap as $row) { $delete->execute(['id' => $row['id']]); }

            // Per-visit assessment → encounter_complaint_assessment (1:1 with the encounter).
            $note = array_key_exists('assessment_note', $body) ? trim((string) $body['assessment_note']) : null;
            $pdo->prepare('INSERT INTO ncd_encounter_complaint_assessment (encounter_id, no_complaints_today, assessment_note)
                VALUES (:e, :n, :note)
                ON DUPLICATE KEY UPDATE no_complaints_today = VALUES(no_complaints_today), assessment_note = VALUES(assessment_note)')
                ->execute(['e' => $eid, 'n' => $none, 'note' => (($note === null || $note === '') ? null : $note)]);
            return ['encounter_id' => $eid, 'count' => $count];
        });

        audit('sync_complaints', 'encounter', $result['encounter_id'], $patientId, ['count' => $result['count']]);
        if ((int) ($result['count'] ?? 0) > 0 && !$none) {
            auto_consultation_order($patientId, (int) $result['encounter_id']);
        }
        
        // --- SYNC TO MEDISOFT ---
        $pdo = db();
        $medisoftId = $pdo->query("SELECT medisoft_patient_id FROM ncd_patients WHERE id = " . (int)$patientId)->fetchColumn();
        if ($medisoftId) {
            $comments = [];
            foreach ($complaints as $c) {
                if (!empty($c['complaint'])) $comments[] = trim($c['complaint']);
            }
            $note = $body['assessment_note'] ?? '';
            if (!empty($note)) $comments[] = "Assessment: " . trim($note);
            
            if (!empty($comments)) {
                $combined = implode(" | ", $comments);
                $date = date('Y-m-d');
                require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
                $identity = complaints_actor_identity((int) $result['encounter_id']);
                $msUid = resolve_medisoft_user_id(
                    $pdo,
                    $identity['full_name'] !== '' ? $identity['full_name'] : null,
                    $identity['username'] !== '' ? $identity['username'] : null,
                    true
                );
                if ($msUid <= 0) { json_error('No Medisoft session user resolved', 401); }
                
                $check = $pdo->prepare("SELECT id FROM " . MEDISOFT_DB . ".evaluations_old WHERE client_id = ? AND date = ? AND comment = ?");
                $check->execute([$medisoftId, $date, $combined]);
                if (!$check->fetchColumn()) {
                    $ins = $pdo->prepare("INSERT INTO " . MEDISOFT_DB . ".evaluations_old 
                        (mensuel, journalier, client_id, page, indicator_id, value, comment, date, user_id, cache, service, online, rhie_status, time) 
                        VALUES (0, 0, ?, 0, 0, 0, ?, ?, ?, 0, 0, 0, 1, NOW())");
                    $ins->execute([$medisoftId, $combined, $date, $msUid]);
                }
            }
        }
        
        json_response(['ok' => true] + $result);
    }

    if ($method === 'POST') {
        $body = request_json();
        require_payload_fields($body, ['encounter_id', 'complaint']);
        $validRoles = ['chief', 'symptom', 'red_flag'];
        $role = in_array($body['role'] ?? '', $validRoles, true) ? $body['role'] : 'chief';
        $sid = run_select('SELECT id FROM ncd_symptom_catalog WHERE name = :n LIMIT 1', ['n' => $body['complaint']]);
        $symptomId = $sid[0]['id'] ?? null;
        if (!$symptomId) {
            db()->prepare('INSERT IGNORE INTO ncd_symptom_catalog (name, is_red_flag, is_active) VALUES (:n,:rf,1)')->execute(['n' => $body['complaint'], 'rf' => ($role === 'red_flag' ? 1 : 0)]);
            $sid = run_select('SELECT id FROM ncd_symptom_catalog WHERE name = :n LIMIT 1', ['n' => $body['complaint']]);
            $symptomId = $sid[0]['id'] ?? null;
        }
        $onsetRow = !empty($body['onset']) ? run_select('SELECT id FROM ncd_onset_window WHERE label = :l LIMIT 1', ['l' => $body['onset']]) : [];
        $onsetId = $onsetRow[0]['id'] ?? null;
        $id = run_insert('INSERT INTO ncd_encounter_symptoms (encounter_id,symptom_id,role,other_text,onset_id,severity,created_at)
            VALUES (:e,:sid,:role,:other,:onset_id,:sev,NOW())', [
            'e' => $body['encounter_id'], 'sid' => $symptomId, 'role' => $role, 'other' => $symptomId ? null : $body['complaint'],
            'onset_id' => $onsetId, 'sev' => $body['severity'] ?? 'Not specified',
        ]);
        audit('add_complaint', 'encounter_symptom', $id);

        $enc = run_select("SELECT patient_id FROM ncd_encounters WHERE id = :e LIMIT 1", ['e' => $body['encounter_id']]);
        if (!empty($enc[0]['patient_id'])) {
            $patientId = (int)$enc[0]['patient_id'];
            auto_consultation_order($patientId, (int) $body['encounter_id']);
            
            // --- SYNC TO MEDISOFT ---
            $pdo = db();
            $medisoftId = $pdo->query("SELECT medisoft_patient_id FROM ncd_patients WHERE id = " . $patientId)->fetchColumn();
            if ($medisoftId) {
                $combined = trim($body['complaint']);
                $date = date('Y-m-d');
                require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
                $identity = complaints_actor_identity((int) $body['encounter_id']);
                $msUid = resolve_medisoft_user_id(
                    $pdo,
                    $identity['full_name'] !== '' ? $identity['full_name'] : null,
                    $identity['username'] !== '' ? $identity['username'] : null,
                    true
                );
                if ($msUid <= 0) { json_error('No Medisoft session user resolved', 401); }
                $check = $pdo->prepare("SELECT id FROM " . MEDISOFT_DB . ".evaluations_old WHERE client_id = ? AND date = ? AND comment = ?");
                $check->execute([$medisoftId, $date, $combined]);
                if (!$check->fetchColumn()) {
                    $ins = $pdo->prepare("INSERT INTO " . MEDISOFT_DB . ".evaluations_old 
                        (mensuel, journalier, client_id, page, indicator_id, value, comment, date, user_id, cache, service, online, rhie_status, time) 
                        VALUES (0, 0, ?, 0, 0, 0, ?, ?, ?, 0, 0, 0, 1, NOW())");
                    $ins->execute([$medisoftId, $combined, $date, $msUid]);
                }
            }
        }

        json_response(['ok' => true, 'id' => $id], 201);
    }

    require_method(['GET', 'POST']);
}, 'complaints');




