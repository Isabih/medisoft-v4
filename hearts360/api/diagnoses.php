<?php
require __DIR__ . '/../includes/bootstrap.php';require_once __DIR__ . '/../link.php';


/** Resolve/create the patient's current encounter (latest non-voided, prefer open/draft). */
function dx_ensure_encounter(PDO $pdo, int $patientId, $given): int
{
    if (!empty($given) && is_numeric($given)) { return (int) $given; }
    // Prefer an encounter for the day being worked on. Without the date test an
    // encounter left open from an earlier visit gets reused, and today's
    // diagnosis lands on that old visit (the same fault that made February's
    // vitals load as "today's").
    $open = $pdo->prepare("SELECT id FROM ncd_encounters
                            WHERE patient_id = :p AND voided_at IS NULL
                              AND DATE(encounter_date) = DATE(COALESCE(:vd, NOW()))
                            ORDER BY (status IN ('draft','open')) DESC, encounter_date DESC, id DESC LIMIT 1");
    $open->execute(['p' => $patientId, 'vd' => visit_now()]);
    $eid = $open->fetchColumn();
    if ($eid) { return (int) $eid; }
    $pdo->prepare("INSERT INTO ncd_encounters (patient_id, facility_id, clinician_id, encounter_type, status, encounter_date, created_at, updated_at)
        VALUES (:p, :f, :c, 'ncd_followup', 'open', COALESCE(:vd2, NOW()), NOW(), NOW())")
        ->execute(['p' => $patientId, 'f' => current_facility_id(), 'c' => current_user_id(), 'vd2' => visit_now()]);
    return (int) $pdo->lastInsertId();
}

/* ---------------------------------------------------------------------------
 * Medisoft insurance link.
 *
 * The claim/insurance file is built from MEDISOFT_DB.diag_client, whose
 * diag_id points at a row in MEDISOFT_DB.diags — NOT an ICD-11 code. The
 * ids live in `diags`, so they are resolved from there (by the English name
 * the catalog uses, then the ICD-11 code) and cached on condition_catalog so
 * the lookup is stable afterwards and can be corrected by hand.
 * ------------------------------------------------------------------------- */

/** Add the cache column on first use (same runtime-DDL pattern as the Rx bridge). */
function dx_ensure_diag_map_col(PDO $pdo): void
{
    static $done = false; if ($done) { return; } $done = true;
    try {
        $c = $pdo->query("SELECT COUNT(*) FROM information_schema.columns
                           WHERE table_schema = DATABASE() AND table_name = 'ncd_condition_catalog'
                             AND column_name = 'medisoft_diag_id'")->fetchColumn();
        if (!$c) { $pdo->exec("ALTER TABLE ncd_condition_catalog ADD COLUMN medisoft_diag_id INT NULL"); }
    } catch (\Throwable $e) { /* non-fatal: resolution just won't cache */ }
}

/**
 * Medisoft diags.id for a condition_catalog row, or null when no match exists.
 * `diags.french` holds "English/French" pairs (e.g. "Diabetes - type 2/Diabète - type 2").
 */
function dx_medisoft_diag_id(PDO $pdo, ?int $conditionId): ?int
{
    if (!$conditionId) { return null; }
    static $cache = [];
    if (array_key_exists($conditionId, $cache)) { return $cache[$conditionId]; }
    dx_ensure_diag_map_col($pdo);

    $row = run_select('SELECT code, name, icd11_code, medisoft_diag_id FROM ncd_condition_catalog WHERE id = :i LIMIT 1',
        ['i' => $conditionId])[0] ?? null;
    if (!$row) { return $cache[$conditionId] = null; }
    if (!empty($row['medisoft_diag_id'])) { return $cache[$conditionId] = (int) $row['medisoft_diag_id']; }

    // Search terms, most specific first. "Type 2 Diabetes" must not match type 1.
    $name = (string) ($row['name'] ?? '');
    $terms = [$name];
    $byCode = [
        'htn' => ['Hypertension'],
        'dm' => ['Diabetes - type 2', 'Diabetes'],
        'asthma' => ['Asthma'],
        'hf' => ['Heart failure'],
        'ckd' => ['Other chronic kidney', 'chronic kidney'],
        'stroke' => ['Stroke'],
    ];
    if (!empty($byCode[$row['code']])) { $terms = array_merge($byCode[$row['code']], $terms); }

    $found = null;
    try {
        foreach ($terms as $t) {
            $t = trim((string) $t);
            if ($t === '') { continue; }
            /* english as well as french: the Medisoft catalogue holds Diabetes - type 2, Heart failure, Stroke... in english, so
               only Hypertension and Asthma were ever found by french alone and the other conditions never reached the claim file
               (16 Nov 2026: the e-transfer then asked for a diagnostic that the clinician had already entered) */
            $hit = run_select('SELECT id FROM ' . MEDISOFT_DB . '.diags WHERE french LIKE :q OR english LIKE :q2 ORDER BY id LIMIT 1',
                ['q' => $t . '%', 'q2' => $t . '%']);
            if (!empty($hit[0]['id'])) { $found = (int) $hit[0]['id']; break; }
        }
    } catch (\Throwable $e) { $found = null; }

    if ($found) {
        try { $pdo->prepare('UPDATE ncd_condition_catalog SET medisoft_diag_id = :d WHERE id = :i')
                  ->execute(['d' => $found, 'i' => $conditionId]); } catch (\Throwable $e) {}
    }
    return $cache[$conditionId] = $found;
}

/**
 * Put one diagnosis on the patient's Medisoft insurance file, ONCE per visit day.
 * Returns [ok(bool), note(string)] — never throws, but never fails silently
 * either: the caller reports the note so a missed claim line is visible.
 */
function dx_push_diag_client(int $patientId, ?int $diagId, ?string $visitDate = null): array
{
    if (!$diagId) { return [false, 'No Medisoft diagnosis code mapped for this condition']; }
    try {
        $client = run_select('SELECT medisoft_patient_id FROM ncd_patients WHERE id = :p LIMIT 1',
            ['p' => $patientId])[0]['medisoft_patient_id'] ?? null;
        if (!$client) { return [false, 'Patient is not linked to a Medisoft client']; }

        require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
        $msUid = resolve_medisoft_user_id(db());
        if ($msUid <= 0) { return [false, 'No Medisoft session user resolved']; }

        $m = new PDO('mysql:host=' . DB_HOST . ';dbname=' . MEDISOFT_DB, DB_USER, DB_PASS,
            [PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'", PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        // The claim date follows the day being worked on, not the typing date.
        $date = $visitDate ? substr($visitDate, 0, 10) : substr((string) visit_now(), 0, 10);

        // Once per client + diagnosis + visit day: every visit's claim carries the
        // diagnosis, but the insurance file never accumulates duplicates.
        $dupe = $m->prepare('SELECT id FROM diag_client
                              WHERE client_id = :c AND diag_id = :d AND DATE(date) = :dt LIMIT 1');
        $dupe->execute([':c' => $client, ':d' => $diagId, ':dt' => $date]);
        if ($dupe->fetchColumn()) { return [true, 'already on the insurance file for this visit']; }

        $m->prepare('INSERT INTO diag_client (client_id, diag_id, date, ref, user, time, service)
                     VALUES (:client, :diag, :dt, \'none\', :user, NOW(), 10)')
          ->execute([':client' => $client, ':diag' => $diagId, ':dt' => $date, ':user' => $msUid]);
        return [true, 'added to the insurance file'];
    } catch (\Throwable $e) {
        error_log('[diagnoses] diag_client push failed: ' . $e->getMessage());
        return [false, 'Medisoft rejected the diagnosis: ' . $e->getMessage()];
    }
}

/**
 * Map a problem-list label as Medisoft spells it onto a condition_catalog row.
 *
 * Plain name matching is not enough: Medisoft says "Diabetes" while the catalog
 * row is named "Type 2 Diabetes", so neither an exact match nor a prefix match
 * finds it (that is why diabetes alone failed to carry forward). Matching runs
 * most-specific first, and includes the French spellings because Medisoft is
 * bilingual.
 */
function dx_condition_from_label(string $label): ?array
{
    $label = trim($label);
    if ($label === '') { return null; }
    $key = strtolower($label);

    // Exact name, then catalog code (dm / htn / ...).
    $hit = run_select('SELECT id, name, icd11_code FROM ncd_condition_catalog
                        WHERE is_active = 1 AND (LOWER(name) = :n OR LOWER(code) = :c) LIMIT 1',
        ['n' => $key, 'c' => $key]);
    if (!empty($hit[0])) { return $hit[0]; }

    // Known synonyms -> catalog code.
    static $syn = [
        'diabetes' => 'dm', 'diabetes mellitus' => 'dm', 'diabete' => 'dm', 'diabetes type 2' => 'dm',
        'diabetes - type 2' => 'dm', 'type 2 diabetes' => 'dm', 't2dm' => 'dm', 'dm' => 'dm',
        'diabète' => 'dm', 'diabète - type 2' => 'dm', 'sugar' => 'dm',
        'hypertension' => 'htn', 'htn' => 'htn', 'high blood pressure' => 'htn', 'hta' => 'htn',
        'asthma' => 'asthma', 'asthme' => 'asthma', 'copd' => 'asthma', 'bpco' => 'asthma',
        'asthma / copd' => 'asthma', 'asthma/copd' => 'asthma',
        'heart failure' => 'hf', 'hf' => 'hf', 'insuffisance cardiaque' => 'hf', 'cardiac failure' => 'hf',
        'ckd' => 'ckd', 'chronic kidney disease' => 'ckd', 'kidney disease' => 'ckd',
        'insuffisance renale' => 'ckd', 'insuffisance rénale' => 'ckd',
        'stroke' => 'stroke', 'avc' => 'stroke', 'cva' => 'stroke',
    ];
    if (isset($syn[$key])) {
        $hit = run_select('SELECT id, name, icd11_code FROM ncd_condition_catalog
                            WHERE is_active = 1 AND code = :c LIMIT 1', ['c' => $syn[$key]]);
        if (!empty($hit[0])) { return $hit[0]; }
    }

    // Prefix ("Asthma" -> "Asthma / COPD"), then contains ("Diabetes" -> "Type 2 Diabetes").
    $hit = run_select('SELECT id, name, icd11_code FROM ncd_condition_catalog
                        WHERE is_active = 1 AND (LOWER(name) LIKE :pre OR LOWER(name) LIKE :has)
                        ORDER BY (LOWER(name) LIKE :pre2) DESC, id LIMIT 1',
        ['pre' => $key . '%', 'has' => '%' . $key . '%', 'pre2' => $key . '%']);
    if (!empty($hit[0])) { return $hit[0]; }

    error_log('[diagnoses] no condition_catalog match for Medisoft label: ' . $label);
    return null;
}

safe_endpoint(function (): void {
    $action = query_param('action');

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Per-visit clinical impression / assessment note.
        if ($action === 'assessment') {
            $pid = resolve_patient_id(['patient_id' => query_param('patient_id'), 'patient_code' => query_param('patient_code')]);
            $eid = null;
            $given = query_param('encounter_id');
            if ($given && is_numeric($given)) {
                $eid = (int) $given;
            } elseif ($pid) {
                $eid = visit_encounter_id(db(), (int) $pid);   // selected visit date
            }
            $note = null;
            if ($eid) {
                $a = run_select('SELECT impression_note FROM ncd_encounter_diagnosis_assessment WHERE encounter_id = :e', ['e' => $eid]);
                $note = $a[0]['impression_note'] ?? null;
            }
            json_response(['ok' => true, 'encounter_id' => $eid, 'impression_note' => $note]);
        }
        $patientId = query_patient_id();
        $encounterId = query_param('encounter_id');
        $todayOnly = (query_param('today') === '1');
        $sql = 'SELECT * FROM ncd_encounter_diagnoses WHERE patient_id = :patient_id AND voided_at IS NULL';
        $params = ['patient_id' => $patientId];
        if ($encounterId && is_numeric($encounterId)) {
            $sql .= ' AND encounter_id = :encounter_id';
            $params['encounter_id'] = (int) $encounterId;
        }
        if ($todayOnly) {
            $sql .= ' AND DATE(diagnosed_at) = :vday'; $params['vday'] = clinical_date();
        }
        $sql .= ' ORDER BY diagnosed_at DESC, id DESC';
        $rows = run_select($sql, $params);
        json_response(['ok' => true, 'data' => $rows]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        /* ---- Carry the patient's chronic NCD problem list into this visit ----
           A returning hypertensive is already diagnosed: the nurse should not
           re-type "Hypertension" every month. On the first open of the visit
           this records each active chronic condition against today's encounter
           and puts it on the Medisoft insurance file, then does nothing on
           later calls (idempotent per encounter and per visit day).

           The problem list is read locally first, then from Medisoft's
           ncd_diagnoses — most patients only have their conditions there — and
           anything found in Medisoft is backfilled into patient_conditions so
           the local list fills in over time. */
        if ($action === 'carry_forward') {
            $body = request_json();
            $pid = resolve_patient_id($body);
            if (!$pid) { json_error('patient_id or patient_code required', 422); }
            // GUARD: a visit only exists once vitals are taken. Without this,
            // merely opening a patient's chart would create an encounter, record
            // a diagnosis and put a line on their INSURANCE FILE for a visit that
            // never happened. Enforced server-side so no caller can bypass it.
            $hasVitalsToday = run_select(
                'SELECT v.id FROM ncd_vitals v
                   JOIN ncd_encounters e ON e.id = v.encounter_id
                  WHERE v.patient_id = :p AND v.voided_at IS NULL
                    AND DATE(v.measured_at) = DATE(COALESCE(:vd, NOW()))
                  LIMIT 1',
                ['p' => $pid, 'vd' => visit_now()]);
            if (!$hasVitalsToday) {
                json_response(['ok' => true, 'skipped' => 'no_vitals_today', 'carried' => [], 'warnings' => [],
                    'message' => "Today's vitals are not recorded yet — nothing carried forward."]);
            }

            $eid = dx_ensure_encounter(db(), $pid, $body['encounter_id'] ?? null);
            $visitDate = !empty($body['visit_date']) ? $body['visit_date'] : null;

            // 1. Active chronic conditions from the local problem list.
            $conditions = run_select(
                'SELECT cc.id, cc.name, cc.icd11_code
                   FROM ncd_patient_conditions pc
                   JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
                  WHERE pc.patient_id = :p AND pc.status = \'active\' AND cc.is_active = 1',
                ['p' => $pid]);

            // 2. Fallback/top-up from Medisoft's ncd_diagnoses (comma-separated
            //    names), mapped onto the local catalog and backfilled.
            $known = [];
            foreach ($conditions as $c) { $known[strtolower($c['name'])] = true; }
            try {
                $ms = run_select('SELECT nd.ncd_diagnoses FROM ' . MEDISOFT_DB . '.ncd_diagnoses nd
                                   JOIN ncd_patients p ON p.medisoft_patient_id = nd.patient_id
                                  WHERE p.id = :p LIMIT 1', ['p' => $pid]);
                $raw = $ms[0]['ncd_diagnoses'] ?? '';
                foreach (array_filter(array_map('trim', explode(',', (string) $raw))) as $label) {
                    if (isset($known[strtolower($label)])) { continue; }
                    $match = dx_condition_from_label($label);
                    if (!$match) { continue; }
                    if (isset($known[strtolower($match['name'])])) { continue; }   // already carried
                    $hit = [$match];
                    $conditions[] = $match;
                    $known[strtolower($match['name'])] = true;
                    // Backfill the local problem list so it stops being empty.
                    db()->prepare('INSERT INTO ncd_patient_conditions (patient_id, condition_id, diagnosis_date, status, control_status, created_at, updated_at)
                                   VALUES (:p, :c, CURDATE(), "active", "unknown", NOW(), NOW())
                                   ON DUPLICATE KEY UPDATE status = "active", updated_at = NOW()')
                        ->execute(['p' => $pid, 'c' => $hit[0]['id']]);
                }
            } catch (\Throwable $e) { error_log('[diagnoses] medisoft problem-list read failed: ' . $e->getMessage()); }

            // 3. Record each one against this encounter + the insurance file.
            $carried = [];
            $warnings = [];
            foreach ($conditions as $c) {
                // Match on the catalog link OR the title: a diagnosis added
                // earlier from the ICD picker has no condition_id and is titled
                // with Medisoft's "English/French" label (e.g.
                // "Hypertension/Hypertension"), which is the same condition and
                // must not be carried a second time.
                $already = run_select('SELECT id FROM ncd_encounter_diagnoses
                                        WHERE encounter_id = :e AND voided_at IS NULL
                                          AND (condition_id = :c
                                               OR LOWER(diagnosis_title) = LOWER(:n)
                                               OR LOWER(diagnosis_title) LIKE LOWER(CONCAT(:n2, \'/%\')))
                                        LIMIT 1',
                    ['e' => $eid, 'c' => $c['id'], 'n' => $c['name'], 'n2' => $c['name']]);
                $dxId = $already[0]['id'] ?? null;
                if (!$dxId) {
                    $dxId = run_insert(
                        'INSERT INTO ncd_encounter_diagnoses (patient_id, encounter_id, condition_id, icd11_code, diagnosis_title, diagnosis_status, is_chronic, diagnosed_at, created_at)
                         VALUES (:p, :e, :c, :i, :t, \'Active\', 1, COALESCE(:vd, NOW()), NOW())',
                        ['p' => $pid, 'e' => $eid, 'c' => $c['id'], 'i' => $c['icd11_code'],
                         't' => $c['name'], 'vd' => $visitDate]);
                    audit('carry_forward_diagnosis', 'encounter_diagnosis', $dxId, $pid);
                }
                [$ok, $note] = dx_push_diag_client($pid, dx_medisoft_diag_id(db(), (int) $c['id']), $visitDate);
                if (!$ok) { $warnings[] = $c['name'] . ': ' . $note; }
                $carried[] = ['id' => $dxId, 'condition_id' => (int) $c['id'], 'diagnosis_title' => $c['name'],
                              'icd11_code' => $c['icd11_code'], 'diagnosis_status' => 'Active',
                              'is_chronic' => 1, 'carried_forward' => 1, 'insurance_ok' => $ok, 'insurance_note' => $note];
            }
            json_response(['ok' => true, 'encounter_id' => $eid, 'carried' => $carried, 'warnings' => $warnings]);
        }

        // Save the per-visit clinical impression / assessment note (upsert).
        if ($action === 'assessment') {
            $body = request_json();
            $pid = resolve_patient_id($body);
            if (!$pid) { json_error('patient_id or patient_code required', 422); }
            $eid = dx_ensure_encounter(db(), $pid, $body['encounter_id'] ?? null);
            $note = array_key_exists('impression_note', $body) ? trim((string) $body['impression_note']) : null;
            db()->prepare('INSERT INTO ncd_encounter_diagnosis_assessment (encounter_id, impression_note) VALUES (:e, :n)
                ON DUPLICATE KEY UPDATE impression_note = VALUES(impression_note)')
                ->execute(['e' => $eid, 'n' => $note]);
            audit('save_diagnosis_assessment', 'encounter', $eid, $pid);
            json_response(['ok' => true, 'encounter_id' => $eid]);
        }
        $body = request_json();
        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id', 'diagnosis_title']);
        validate_enum($body, 'diagnosis_status', ['Active', 'Suspected', 'Resolved', 'Inactive']);
        // Keep diagnoses anchored to the same active encounter context used by
        // vitals/labs/medication so reopening the client restores today's entries.
        $body['encounter_id'] = dx_ensure_encounter(db(), (int) $body['patient_id'], $body['encounter_id'] ?? null);
        // A diagnosis must never fail to save because the encounter link is stale.
        // If encounter_id doesn't reference a real encounter, drop it (NULL) so the
        // diagnosis still persists against the patient (FK fk_diag_enc is nullable).
        if (!empty($body['encounter_id'])) {
            $encOk = run_select('SELECT id FROM ncd_encounters WHERE id = :id LIMIT 1', ['id' => $body['encounter_id']]);
            if (!$encOk) { $body['encounter_id'] = null; }
        }
        // NCD catalog link: when the ICD-11 code matches the condition catalog the
        // diagnosis is a chronic NCD by default and is promoted to the patient's
        // persistent problem list (so it recurs on every future visit). Acute /
        // non-NCD diagnoses have no catalog link and stay visit-scoped.
        $cid = null;
        if (!empty($body['icd11_code'])) {
            $hit = run_select('SELECT id FROM ncd_condition_catalog WHERE icd11_code = :i AND is_active = 1 LIMIT 1', ['i' => $body['icd11_code']]);
            $cid = $hit[0]['id'] ?? null;
        }
        // Chronic = explicit clinician override when supplied, else catalog match.
        $isChronic = array_key_exists('is_chronic', $body) ? (int) (bool) $body['is_chronic'] : ($cid ? 1 : 0);
        // If the clinician forced "acute", don't attach it to the NCD problem list.
        if (!$isChronic) { $cid = null; }
        $params = [
            'patient_id'       => $body['patient_id'],
            'encounter_id'     => $body['encounter_id'] ?? null,
            'condition_id'     => $cid,
            'icd11_code'       => $body['icd11_code'] ?? null,
            'diagnosis_title'  => $body['diagnosis_title'],
            'diagnosis_status' => $body['diagnosis_status'] ?? 'Active',
            'is_chronic'       => $isChronic,
            'severity'         => $body['severity'] ?? null,
            'onset_date'       => !empty($body['onset_date']) ? $body['onset_date'] : null,
        ];
        $id = run_insert('INSERT INTO ncd_encounter_diagnoses (patient_id, encounter_id, condition_id, icd11_code, diagnosis_title, diagnosis_status, is_chronic, severity, onset_date, diagnosed_at, created_at) VALUES (:patient_id, :encounter_id, :condition_id, :icd11_code, :diagnosis_title, :diagnosis_status, :is_chronic, :severity, :onset_date, NOW(), NOW())', $params);
        // Promote to the persistent NCD problem list (upsert; recurs next visit).
        if ($isChronic && $cid) {
            $pc = db()->prepare('INSERT INTO ncd_patient_conditions (patient_id, condition_id, diagnosis_date, status, control_status, created_at, updated_at)
                VALUES (:p, :c, CURDATE(), "active", "unknown", NOW(), NOW())
                ON DUPLICATE KEY UPDATE status = "active", updated_at = NOW()');
            $pc->execute(['p' => $body['patient_id'], 'c' => $cid]);
        }
        
        // Push to the Medisoft insurance file (diag_client). The picker returns a
        // numeric Medisoft diags.id in icd11_code; a catalog condition resolves
        // its id from `diags` instead. Deduped per visit day, and the outcome is
        // reported rather than swallowed — a missed claim line must be visible.
        $diagId = (!empty($body['icd11_code']) && is_numeric($body['icd11_code']))
            ? (int) $body['icd11_code']
            : dx_medisoft_diag_id(db(), $cid ? (int) $cid : null);
        [$insOk, $insNote] = dx_push_diag_client((int) $body['patient_id'], $diagId, $body['visit_date'] ?? null);

        audit('add_diagnosis', 'encounter_diagnosis', $id, (int) $body['patient_id']);
        json_response(['ok' => true, 'id' => $id, 'encounter_id' => (int) $body['encounter_id'],
            'is_chronic' => $isChronic, 'condition_id' => $cid,
            'insurance_ok' => $insOk, 'insurance_note' => $insNote], 201);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
        $body = request_json();
        require_payload_fields($body, ['id']);
        validate_enum($body, 'diagnosis_status', ['Active', 'Suspected', 'Resolved', 'Inactive']);
        $fields = [];
        $params = ['id' => $body['id']];
        foreach (['icd11_code', 'diagnosis_title', 'diagnosis_status', 'severity', 'onset_date'] as $f) {
            if (array_key_exists($f, $body)) { $fields[] = "$f = :$f"; $params[$f] = $body[$f]; }
        }
        // Toggle chronic <-> acute. Re-resolve the NCD catalog link and sync the
        // problem list so promoting an acute diagnosis makes it recur next visit.
        if (array_key_exists('is_chronic', $body)) {
            $chronic = (int) (bool) $body['is_chronic'];
            $fields[] = 'is_chronic = :is_chronic';
            $params['is_chronic'] = $chronic;
            $row = run_select('SELECT patient_id, icd11_code FROM ncd_encounter_diagnoses WHERE id = :id LIMIT 1', ['id' => $body['id']]);
            $cid = null;
            if ($chronic && !empty($row[0]['icd11_code'])) {
                $hit = run_select('SELECT id FROM ncd_condition_catalog WHERE icd11_code = :i AND is_active = 1 LIMIT 1', ['i' => $row[0]['icd11_code']]);
                $cid = $hit[0]['id'] ?? null;
            }
            $fields[] = 'condition_id = :condition_id';
            $params['condition_id'] = $cid;
            if ($chronic && $cid && !empty($row[0]['patient_id'])) {
                db()->prepare('INSERT INTO ncd_patient_conditions (patient_id, condition_id, diagnosis_date, status, control_status, created_at, updated_at)
                    VALUES (:p, :c, CURDATE(), "active", "unknown", NOW(), NOW())
                    ON DUPLICATE KEY UPDATE status = "active", updated_at = NOW()')
                   ->execute(['p' => $row[0]['patient_id'], 'c' => $cid]);
            }
        }
        if (!$fields) { json_error('No updatable fields supplied', 422); }
        $stmt = db()->prepare('UPDATE ncd_encounter_diagnoses SET ' . implode(', ', $fields) . ' WHERE id = :id');
        $stmt->execute($params);
        audit('update_diagnosis', 'encounter_diagnosis', (int) $body['id']);
        json_response(['ok' => true]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $id = require_query_param('id');
        $stmt = db()->prepare('UPDATE ncd_encounter_diagnoses SET voided_at = NOW(), voided_by = :by, void_reason = :reason WHERE id = :id');
        $stmt->execute(['id' => $id, 'by' => current_user_id(), 'reason' => query_param('reason')]);
        audit('void_diagnosis', 'encounter_diagnosis', (int) $id);
        json_response(['ok' => true]);
    }

    require_method(['GET', 'POST', 'PATCH', 'DELETE']);
}, 'diagnoses');
