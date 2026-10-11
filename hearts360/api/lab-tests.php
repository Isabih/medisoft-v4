<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

/** Keep the HEARTS360 lab catalog aligned with active Medisoft laboratory acts. */
function lab_sync_medisoft_catalog(PDO $pdo): void
{
    static $done = false;
    if ($done || !table_exists('ncd_lab_test_catalog') || !column_exists('ncd_lab_test_catalog', 'act_id')) { return; }
    $done = true;

    $m = null;
    try {
        $m = @mysqli_connect(DB_HOST, DB_USER, DB_PASS);
    } catch (Exception $e) {}
    
    if (!$m) { return; }
    mysqli_query($m, "SET NAMES utf8mb4");
    $activeCol = mysqli_query($m, "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='" . DB_NAME . "' AND TABLE_NAME='acts' AND COLUMN_NAME='isActive' LIMIT 1");
    $activeWhere = ($activeCol && mysqli_fetch_row($activeCol)) ? " AND (isActive=1 OR isActive IS NULL)" : "";
    $q = mysqli_query($m, "SELECT act_id, act, code FROM " . MEDISOFT_DB . ".acts WHERE LOWER(COALESCE(type, '')) IN ('laboratoire','laboratory','lab'){$activeWhere} ORDER BY act");
    if (!$q) { mysqli_close($m); return; }

    $hasMapping = column_exists('ncd_lab_test_catalog', 'medisoft_mapping');
    $hasRhic = column_exists('ncd_lab_test_catalog', 'rhic_code');
    $findAct = $pdo->prepare('SELECT id FROM ncd_lab_test_catalog WHERE act_id = :act_id LIMIT 1');
    $findName = $pdo->prepare('SELECT id FROM ncd_lab_test_catalog WHERE LOWER(name) = LOWER(:name) LIMIT 1');
    $set = ['act_id = :act_id'];
    if ($hasMapping) { $set[] = "medisoft_mapping = 'Yes'"; }
    if ($hasRhic) { $set[] = "rhic_code = COALESCE(NULLIF(rhic_code, ''), :rhic)"; }
    $set[] = 'updated_at = NOW()';
    $update = $pdo->prepare('UPDATE ncd_lab_test_catalog SET ' . implode(', ', $set) . ' WHERE id = :id');

    $insertCols = ['code', 'name', 'is_active', 'act_id'];
    $insertVals = [':code', ':name', '1', ':act_id'];
    if ($hasMapping) { $insertCols[] = 'medisoft_mapping'; $insertVals[] = "'Yes'"; }
    if ($hasRhic) { $insertCols[] = 'rhic_code'; $insertVals[] = ':rhic'; }
    $insert = $pdo->prepare(
        'INSERT IGNORE INTO ncd_lab_test_catalog (' . implode(',', $insertCols) . ', created_at, updated_at)
         VALUES (' . implode(',', $insertVals) . ', NOW(), NOW())'
    );

    while ($row = mysqli_fetch_assoc($q)) {
        $actId = (int) ($row['act_id'] ?? 0);
        $name = trim((string) ($row['act'] ?? ''));
        if ($actId <= 0 || $name === '') { continue; }
        $rhic = trim((string) ($row['code'] ?? ''));
        $slug = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rhic !== '' ? $rhic : $name));
        if ($slug === '') { $slug = 'LAB'; }
        $code = substr($slug, 0, 36) . '_' . $actId;

        $findAct->execute(['act_id' => $actId]);
        if ($findAct->fetchColumn()) { continue; }

        $findName->execute(['name' => $name]);
        $existingId = $findName->fetchColumn();
        if ($existingId) {
            $params = ['act_id' => $actId, 'id' => $existingId];
            if ($hasRhic) { $params['rhic'] = ($rhic !== '' ? $rhic : null); }
            $update->execute($params);
            continue;
        }

        $params = ['code' => $code, 'name' => $name, 'act_id' => $actId];
        if ($hasRhic) { $params['rhic'] = ($rhic !== '' ? $rhic : null); }
        $insert->execute($params);
    }

    mysqli_close($m);
}

/**
 * v2: lab_orders → lab_order_tests → lab_results.
 *
 *   GET   (no patient)                  → lab_test_catalog (active tests)
 *   GET   ?patient_id=|patient_code=[&encounter_id=]
 *                                        → the patient's orders + tests + results
 *   POST  ?action=sync {patient, [encounter_id], priority, tests:[{name|lab_test_id, sample_type}]}
 *                                        → replace the encounter's open order's tests with this set
 *                                          (idempotent; auto-promotes unknown test names; keeps
 *                                          tests that already have a result)
 *   POST  {patient_id|code, lab_test_id, ...} → legacy single-test order (preserved)
 */

/** Resolve a lab test by name → catalog id, auto-promoting an unknown name. */
function lab_resolve_test_id(PDO $pdo, $nameOrId): ?int
{
    if (is_numeric($nameOrId)) {
        $r = $pdo->prepare('SELECT id FROM ncd_lab_test_catalog WHERE id = :i LIMIT 1');
        $r->execute(['i' => (int) $nameOrId]);
        $id = $r->fetchColumn();
        if ($id) { return (int) $id; }
    }
    $name = trim((string) $nameOrId);
    if ($name === '') { return null; }
    $byName = $pdo->prepare('SELECT id FROM ncd_lab_test_catalog WHERE name = :n LIMIT 1');
    $byName->execute(['n' => $name]);
    $id = $byName->fetchColumn();
    if ($id) { return (int) $id; }
    $slug = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $name));
    if ($slug === '') { $slug = 'TEST'; }
    $code = substr($slug, 0, 40) . '_' . substr(md5($name), 0, 6);
    
    // Attempt Medisoft acts auto-mapping
    $actId = null;
    $rhic = null;
    $medisoftDb = null;
    try {




        $medisoftDb = @mysqli_connect(DB_HOST, DB_USER, DB_PASS);
        if ($medisoftDb) {
            mysqli_select_db($medisoftDb, DB_NAME);
        }
    } catch (Exception $e) {}
    
    if ($medisoftDb) {
        $escName = mysqli_real_escape_string($medisoftDb, $name);
        $q = mysqli_query($medisoftDb, "SELECT act_id, code FROM acts WHERE LOWER(COALESCE(type, '')) IN ('laboratoire','laboratory','lab') AND LOWER(act) = LOWER('$escName') LIMIT 1");
        $actRow = $q ? mysqli_fetch_assoc($q) : null;
        if ($actRow) {
            $actId = $actRow['act_id'];
            $rhic = !empty($actRow['code']) ? $actRow['code'] : null;
        }
        mysqli_close($medisoftDb);
    }
    
    if ($actId) {
        $pdo->prepare("INSERT IGNORE INTO ncd_lab_test_catalog (code, name, is_active, act_id, medisoft_mapping, rhic_code) VALUES (:c, :n, 1, :aid, 'Yes', :rhic)")
            ->execute(['c' => $code, 'n' => $name, 'aid' => $actId, 'rhic' => $rhic]);
    } else {
        $pdo->prepare('INSERT IGNORE INTO ncd_lab_test_catalog (code, name, is_active) VALUES (:c, :n, 1)')->execute(['c' => $code, 'n' => $name]);
    }
    
    $byName->execute(['n' => $name]);
    $id = $byName->fetchColumn();
    return $id ? (int) $id : null;
}

/** Resolve a specimen name → specimen_type id, creating it if new. */
function lab_resolve_specimen_id(PDO $pdo, $name): ?int
{
    $name = trim((string) $name);
    if ($name === '') { return null; }
    $st = $pdo->prepare('SELECT id FROM ncd_specimen_type WHERE name = :n LIMIT 1');
    $st->execute(['n' => $name]);
    $id = $st->fetchColumn();
    if ($id) { return (int) $id; }
    $pdo->prepare('INSERT IGNORE INTO ncd_specimen_type (name) VALUES (:n)')->execute(['n' => $name]);
    $st->execute(['n' => $name]);
    $id = $st->fetchColumn();
    return $id ? (int) $id : null;
}

/** The encounter's current (non-voided, non-cancelled) lab order, or null. */
function lab_active_order(PDO $pdo, int $encounterId): ?int
{
    $r = $pdo->prepare("SELECT id FROM ncd_lab_orders WHERE encounter_id = :e AND voided_at IS NULL AND status <> 'cancelled' ORDER BY id DESC LIMIT 1");
    $r->execute(['e' => $encounterId]);
    $id = $r->fetchColumn();
    return $id ? (int) $id : null;
}

/** Resolve/create the patient's current encounter (latest non-voided, prefer open/draft). */
function lab_ensure_encounter(PDO $pdo, int $patientId, $given): int
{
    if (!empty($given) && is_numeric($given)) { return (int) $given; }
    $open = $pdo->prepare("SELECT id FROM ncd_encounters WHERE patient_id = :p AND voided_at IS NULL ORDER BY (status IN ('draft','open')) DESC, encounter_date DESC, id DESC LIMIT 1");
    $open->execute(['p' => $patientId]);
    $eid = $open->fetchColumn();
    if ($eid) { return (int) $eid; }
    // encounter_date follows the visit date the user is working on.
    $pdo->prepare("INSERT INTO ncd_encounters (patient_id, facility_id, clinician_id, encounter_type, status, encounter_date, created_at, updated_at)
        VALUES (:p, :f, :c, 'ncd_followup', 'open', COALESCE(:vd,NOW()), NOW(), NOW())")
        ->execute(['p' => $patientId, 'f' => current_facility_id(), 'c' => current_user_id(), 'vd' => visit_now()]);
    return (int) $pdo->lastInsertId();
}

safe_endpoint(function (): void {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = query_param('action');

    if ($method === 'GET') {
        $patientId = query_param('patient_id');
        $patientCode = query_param('patient_code');
        if ($patientId || $patientCode) {
            $pid = resolve_patient_id(['patient_id' => $patientId, 'patient_code' => $patientCode]);
            if (!$pid) { json_response(['ok' => true, 'data' => []]); }
            $encounterId = query_param('encounter_id');
            $sql = "SELECT lo.id AS lab_order_id, lo.patient_id, lo.encounter_id, lo.priority, lo.status AS order_status, lo.ordered_at,
                    lot.id AS order_test_id, lot.test_id, lt.name AS test_name, sp.name AS sample_type, lot.status AS test_status,
                    COALESCE(rr.ref_low, lt.ref_low) AS ref_low, COALESCE(rr.ref_high, lt.ref_high) AS ref_high,
                    COALESCE(rr.crit_low, lt.crit_low) AS crit_low, COALESCE(rr.crit_high, lt.crit_high) AS crit_high,
                    lr.result_value, COALESCE(lr.result_unit, lt.unit) AS result_unit, lr.result_flag, lr.resulted_at
                FROM ncd_lab_orders lo
                LEFT JOIN ncd_lab_order_tests lot ON lot.lab_order_id = lo.id
                LEFT JOIN ncd_lab_test_catalog lt ON lt.id = lot.test_id
                LEFT JOIN ncd_specimen_type    sp ON sp.id = lot.specimen_id
                LEFT JOIN ncd_patients         pt ON pt.id = lo.patient_id
                LEFT JOIN ncd_lab_reference_range rr ON rr.test_id = lot.test_id AND rr.sex = pt.sex
                LEFT JOIN (
                    SELECT r1.*
                    FROM ncd_lab_results r1
                    JOIN (
                        SELECT lab_order_test_id, MAX(id) AS max_id
                        FROM ncd_lab_results
                        GROUP BY lab_order_test_id
                    ) latest ON latest.max_id = r1.id
                ) lr ON lr.lab_order_test_id = lot.id
                WHERE lo.patient_id = :p AND lo.voided_at IS NULL";
            $params = ['p' => $pid];
            if ($encounterId && is_numeric($encounterId)) { $sql .= ' AND lo.encounter_id = :e'; $params['e'] = (int) $encounterId; }
            // today=1 → only this visit's labs: tests ordered today OR results recorded today
            // (uses the DB server's CURDATE() so "today" is consistent with how rows are stamped).
            if (query_param('today')) { $sql .= ' AND (DATE(lo.ordered_at) = CURDATE() OR DATE(lr.resulted_at) = CURDATE())'; }
            $sql .= ' ORDER BY lo.ordered_at DESC, lot.id';

            // Sync lab results from Medisoft BEFORE fetching, so they are read directly from lab_results
            require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
            ncd_sync_lab_results(db(), $pid);

            $data = run_select($sql, $params);
            
            // Add "Waiting for results" for tests that are ordered but don't have results yet
            foreach ($data as &$row) {
                if ($row['test_status'] === 'ordered' || $row['test_status'] === 'sample_received' || $row['test_status'] === 'processing') {
                    if (empty($row['result_value'])) {
                        $row['result_value'] = 'Waiting for results';
                        $row['result_flag'] = 'unknown';
                    }
                }
            }
            unset($row);

            $resp = ['ok' => true, 'data' => $data];
            if ($encounterId && is_numeric($encounterId)) {
                $a = run_select('SELECT no_labs_today, lab_note FROM ncd_encounter_lab_assessment WHERE encounter_id = :e', ['e' => (int) $encounterId]);
                $resp['no_labs_today'] = $a[0]['no_labs_today'] ?? null;
                $resp['lab_note'] = $a[0]['lab_note'] ?? null;
            }
            json_response($resp);
        }
        // Fetch HEARTS360 catalog, lazily mapped from Medisoft laboratory acts.
        // Supports action=catalog&q=... used by lab search in modals.js.
        lab_sync_medisoft_catalog(db());
        $hasActId = column_exists('ncd_lab_test_catalog', 'act_id');
        $hasMap = column_exists('ncd_lab_test_catalog', 'medisoft_mapping');
        $hasRhic = column_exists('ncd_lab_test_catalog', 'rhic_code');
        $hasSpecimen = column_exists('ncd_lab_test_catalog', 'specimen');
        $hasSpecimenId = column_exists('ncd_lab_test_catalog', 'specimen_id');
        $hasSpecimenTypeTable = table_exists('ncd_specimen_type');

        $cols = [
            'c.id',
            'c.code',
            'c.name AS display_name',
            'c.unit'
        ];
        if ($hasSpecimen) {
            $cols[] = 'c.specimen AS sample_type';
        } elseif ($hasSpecimenId && $hasSpecimenTypeTable) {
            $cols[] = 'sp.name AS sample_type';
        } else {
            $cols[] = 'NULL AS sample_type';
        }
        $cols[] = $hasActId ? 'c.act_id AS medisoft_act_id' : 'NULL AS medisoft_act_id';
        $cols[] = $hasActId ? 'c.name AS medisoft_act' : 'NULL AS medisoft_act';
        $cols[] = $hasActId ? 'CASE WHEN c.act_id IS NOT NULL THEN 1 ELSE 0 END AS is_mapped' : '0 AS is_mapped';
        if ($hasMap) { $cols[] = 'c.medisoft_mapping'; }
        if ($hasRhic) { $cols[] = 'c.rhic_code'; }

        $from = ' FROM ncd_lab_test_catalog c';
        if ($hasSpecimenId && $hasSpecimenTypeTable) {
            $from .= ' LEFT JOIN ncd_specimen_type sp ON sp.id = c.specimen_id';
        }

        $where = ' WHERE c.is_active = 1';
        $params = [];
        $q = trim((string) query_param('q', ''));
        if ($q !== '') {
            $where .= ' AND (c.name LIKE :q_name OR c.code LIKE :q_code';
            if ($hasRhic) { $where .= ' OR c.rhic_code LIKE :q_rhic'; }
            $where .= ')';
            $like = '%' . $q . '%';
            $params['q_name'] = $like;
            $params['q_code'] = $like;
            if ($hasRhic) { $params['q_rhic'] = $like; }
        }

        $order = $hasActId ? ' ORDER BY (c.act_id IS NULL), c.name' : ' ORDER BY c.name';
        $limit = ($action === 'catalog') ? ' LIMIT 100' : '';
        $catalog = run_select('SELECT ' . implode(', ', $cols) . $from . $where . $order . $limit, $params);
        
        json_response(['ok' => true, 'data' => $catalog]);
    }

    if ($method === 'POST' && $action === 'sync') {
        $body = request_json();
        $patientId = resolve_patient_id($body);
        if (!$patientId) { json_error('patient_id or patient_code is required', 422); }
        $tests = (isset($body['tests']) && is_array($body['tests'])) ? $body['tests'] : [];
        $priority = $body['priority'] ?? 'Routine';
        if (!in_array($priority, ['Routine', 'Urgent', 'STAT'], true)) { $priority = 'Routine'; }

        $result = with_transaction(function (PDO $pdo) use ($body, $patientId, $tests, $priority) {
            $eid = lab_ensure_encounter($pdo, $patientId, $body['encounter_id'] ?? null);
            $orderId = lab_active_order($pdo, $eid);
            if (!$orderId) {
                $pdo->prepare('INSERT INTO ncd_lab_orders (patient_id, encounter_id, ordered_by, priority, status, ordered_at, created_at, updated_at)
                    VALUES (:p, :e, :by, :pr, :st, COALESCE(:vd,NOW()), NOW(), NOW())')
                    ->execute(['p' => $patientId, 'e' => $eid, 'by' => current_local_user_id(), 'pr' => $priority, 'st' => 'ordered', 'vd' => visit_now()]);
                $orderId = (int) $pdo->lastInsertId();
            } else {
                $pdo->prepare('UPDATE ncd_lab_orders SET priority = :pr, updated_at = NOW() WHERE id = :id')->execute(['pr' => $priority, 'id' => $orderId]);
            }

            // ADDITIVE upsert: add the submitted tests to the order (idempotent via the
            // uq_order_test unique key). De-selecting a test is NOT a removal — saving
            // only ever ADDS what is ticked/added now; tests are removed solely via the
            // explicit per-row Remove control (DELETE ?order_test_id=). This keeps "tick 2
            // → save" deterministic and can never drop already-saved or resulted tests.
            $wantIds = [];
            $added = 0; // rows actually inserted (INSERT IGNORE → 0 when already present)
            // (lab_order_id, test_id) is UNIQUE, so a plain INSERT IGNORE silently did
            // NOTHING when the test was already on the order — including when it had
            // been cancelled. Re-ordering a deleted test therefore left it sitting at
            // status='cancelled' and, because its medisoft link was still set, the
            // push loop skipped it too: the test never came back. Re-ordering now
            // REACTIVATES the cancelled row and clears its stale Medisoft link so it
            // is pushed to the lab queue again.
            $hasLink = column_exists('ncd_lab_order_tests', 'medisoft_order_id');
            $findTest = $pdo->prepare('SELECT id, status' . ($hasLink ? ', medisoft_order_id' : '') .
                ' FROM ncd_lab_order_tests WHERE lab_order_id = :o AND test_id = :t LIMIT 1');
            $addTest = $pdo->prepare('INSERT IGNORE INTO ncd_lab_order_tests (lab_order_id, test_id, specimen_id, status, created_at) VALUES (:o, :t, :sp, :st, NOW())');
            $reviveSql = 'UPDATE ncd_lab_order_tests SET status = \'ordered\', specimen_id = COALESCE(:sp, specimen_id)'
                . ($hasLink ? ', medisoft_order_id = NULL, medisoft_note = NULL' : '') . ' WHERE id = :id';
            $reviveTest = $pdo->prepare($reviveSql);
            $revived = [];
            foreach ($tests as $t) {
                $nameOrId = is_array($t) ? ($t['lab_test_id'] ?? $t['name'] ?? '') : $t;
                $tid = lab_resolve_test_id($pdo, $nameOrId);
                if (!$tid) { continue; }
                $wantIds[$tid] = true;
                $spId = lab_resolve_specimen_id($pdo, is_array($t) ? ($t['sample_type'] ?? null) : null);
                $findTest->execute(['o' => $orderId, 't' => $tid]);
                $existing = $findTest->fetch();
                if (!$existing) {
                    $addTest->execute(['o' => $orderId, 't' => $tid, 'sp' => $spId, 'st' => 'ordered']);
                    $added += $addTest->rowCount();
                } elseif (strtolower((string) $existing['status']) === 'cancelled') {
                    $reviveTest->execute(['sp' => $spId, 'id' => $existing['id']]);
                    // The Medisoft order was flagged deleted when the test was removed:
                    // put it back in the lab queue instead of leaving a dead row there.
                    $revived[] = ['lot' => (int) $existing['id'],
                                  'medisoft_order_id' => (int) ($existing['medisoft_order_id'] ?? 0)];
                    $added += 1;
                }
            }

            // Only void the order if "no labs needed" is ticked AND nothing is on it.
            if (!empty($body['no_labs_today'])) {
                $cnt = (int) $pdo->query('SELECT COUNT(*) FROM ncd_lab_order_tests WHERE lab_order_id = ' . (int) $orderId)->fetchColumn();
                if ($cnt === 0) { $pdo->prepare('UPDATE ncd_lab_orders SET voided_at = NOW() WHERE id = :id')->execute(['id' => $orderId]); }
            }

            // Per-visit lab assessment: "no labs needed" flag + lab note.
            $noLabs = !empty($body['no_labs_today']) ? 1 : 0;
            $labNote = array_key_exists('lab_note', $body) ? trim((string) $body['lab_note']) : null;
            $pdo->prepare('INSERT INTO ncd_encounter_lab_assessment (encounter_id, no_labs_today, lab_note) VALUES (:e, :n, :note)
                ON DUPLICATE KEY UPDATE no_labs_today = VALUES(no_labs_today), lab_note = VALUES(lab_note)')
                ->execute(['e' => $eid, 'n' => $noLabs, 'note' => (($labNote === null || $labNote === '') ? null : $labNote)]);

            return ['encounter_id' => $eid, 'lab_order_id' => $orderId, 'count' => count($wantIds),
                    'added' => $added, 'revived' => $revived];
        });

        audit('sync_lab_order', 'lab_order', $result['lab_order_id'], $patientId, ['count' => $result['count']]);

        // Post each not-yet-pushed lab test on this order into Medisoft's lab queue
        // (kinyinya.orders, type='laboratoire'). Runs AFTER the local commit so the
        // cross-DB write is independent; idempotent via lab_order_tests.medisoft_order_id.
        // Skipped tests (no Medisoft act, or patient unlinked) get a note and aren't retried.
        $medisoft = [];
        if (empty($body['no_labs_today'])) {
            require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
            // Re-ordered tests: flip the Medisoft order back to active rather than
            // leaving it deleted (and creating a duplicate). Where that succeeds the
            // link is restored so the row is not pushed a second time.
            foreach (($result['revived'] ?? []) as $rev) {
                if ($rev['medisoft_order_id'] > 0 && ncd_mark_medisoft_order_active($rev['medisoft_order_id'])) {
                    db()->prepare('UPDATE ncd_lab_order_tests SET medisoft_order_id = :m WHERE id = :id')
                        ->execute(['m' => $rev['medisoft_order_id'], 'id' => $rev['lot']]);
                    $medisoft[] = ['lab_order_test_id' => $rev['lot'], 'status' => 'reactivated',
                                   'order_ids' => [$rev['medisoft_order_id']]];
                }
            }
            $pdo = db();
            ncd_ensure_lab_link_col($pdo);
            // Retry EVERY test that has not reached Medisoft yet, including ones
            // carrying a previous failure note. The old query skipped any row
            // with a note, so a test that failed once (unmapped act, no Medisoft
            // session, patient not linked) was never pushed again even after the
            // cause was fixed — orders stayed missing forever. push_lab_to_medisoft
            // is idempotent (guarded by medisoft_order_id), so retrying is safe.
            $lots = run_select("SELECT id FROM ncd_lab_order_tests WHERE lab_order_id = :o
                AND medisoft_order_id IS NULL", ['o' => $result['lab_order_id']]);
            foreach ($lots as $lt) {
                $r = push_lab_to_medisoft($pdo, (int) $lt['id']);
                $entry = ['lab_order_test_id' => (int) $lt['id'], 'status' => $r['status']];
                if (isset($r['order_ids'])) { $entry['order_ids'] = $r['order_ids']; }
                if (isset($r['reason']))    { $entry['reason'] = $r['reason']; }
                if (isset($r['message']))   { $entry['message'] = $r['message']; }
                $medisoft[] = $entry;
            }
        }
        json_response(['ok' => true] + $result + ['medisoft' => $medisoft]);
    }

    if ($method === 'POST') {
        $body = request_json();
        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id', 'lab_test_id']);
        $id = with_transaction(function (PDO $pdo) use ($body) {
            $tid = lab_resolve_test_id($pdo, $body['lab_test_id']);
            $pdo->prepare('INSERT INTO ncd_lab_orders (patient_id, encounter_id, ordered_by, priority, status, ordered_at, created_at, updated_at)
                VALUES (:p,:e,:by,:pr,:st,COALESCE(:vd,NOW()),NOW(),NOW())')
               ->execute(['p' => $body['patient_id'], 'e' => $body['encounter_id'] ?? null, 'by' => current_local_user_id(), 'pr' => $body['priority'] ?? 'Routine', 'st' => $body['status'] ?? 'ordered', 'vd' => visit_now()]);
            $loid = (int) $pdo->lastInsertId();
            $spId = lab_resolve_specimen_id($pdo, $body['sample_type'] ?? null);
            $pdo->prepare('INSERT IGNORE INTO ncd_lab_order_tests (lab_order_id, test_id, specimen_id, status, created_at) VALUES (:o,:t,:sp,:st,NOW())')
               ->execute(['o' => $loid, 't' => $tid, 'sp' => $spId, 'st' => $body['status'] ?? 'ordered']);
            return $loid;
        });
        audit('order_lab', 'lab_order', $id, (int) $body['patient_id']);
        json_response(['ok' => true, 'id' => $id], 201);
    }

    // Remove a single ordered test (only if it has no result yet).
    if ($method === 'DELETE') {
        $otId = require_query_param('order_test_id');
        $force  = query_param('force') === '1';
        $reason = trim((string) (query_param('reason') ?? ''));
        $has = run_select('SELECT COUNT(*) AS c FROM ncd_lab_results WHERE lab_order_test_id = :id', ['id' => $otId]);
        $hasResult = (int) ($has[0]['c'] ?? 0) > 0;

        // A resulted test is never hard-deleted: lab_results cascades on delete,
        // so removing the row would destroy the result itself. It is CANCELLED
        // instead — the request stops counting and the Medisoft charge is
        // reversed, while the result stays in the patient's record.
        if ($hasResult) {
            if (!$force) {
                json_error('This test already has a result. Cancel it instead — the result is kept.', 409,
                    ['can_cancel' => true, 'order_test_id' => (int) $otId]);
            }
            $ord = run_select('SELECT lab_order_id, medisoft_order_id FROM ncd_lab_order_tests WHERE id = :id', ['id' => $otId]);
            $medisoftOrderId = (int) ($ord[0]['medisoft_order_id'] ?? 0);
            db()->prepare("UPDATE ncd_lab_order_tests SET status = 'cancelled' WHERE id = :id")->execute(['id' => $otId]);
            if ($medisoftOrderId > 0) {
                require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
                ncd_mark_medisoft_order_deleted($medisoftOrderId);
            }
            audit('cancel_lab_test', 'lab_order_test', (int) $otId, null, ['reason' => ($reason ?: 'cancelled by user')]);
            json_response(['ok' => true, 'order_test_id' => (int) $otId, 'mode' => 'cancelled',
                'message' => 'Test cancelled; the recorded result was kept.']);
        }

        $ord = run_select('SELECT lab_order_id, medisoft_order_id FROM ncd_lab_order_tests WHERE id = :id', ['id' => $otId]);
        $orderId = $ord[0]['lab_order_id'] ?? null;
        $medisoftOrderId = (int) ($ord[0]['medisoft_order_id'] ?? 0);
        db()->prepare('DELETE FROM ncd_lab_order_tests WHERE id = :id')->execute(['id' => $otId]);
        if ($medisoftOrderId > 0) {
            require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
            ncd_mark_medisoft_order_deleted($medisoftOrderId);
        }
        if ($orderId) {
            $cnt = run_select('SELECT COUNT(*) AS c FROM ncd_lab_order_tests WHERE lab_order_id = :o', ['o' => $orderId]);
            if ((int) ($cnt[0]['c'] ?? 0) === 0) { db()->prepare('UPDATE ncd_lab_orders SET voided_at = NOW() WHERE id = :id')->execute(['id' => $orderId]); }
        }
        audit('remove_lab_test', 'lab_order_test', (int) $otId, null, ['reason' => ($reason ?: 'removed by user')]);
        json_response(['ok' => true, 'order_test_id' => (int) $otId, 'mode' => 'removed']);
    }

    require_method(['GET', 'POST', 'DELETE']);
}, 'lab-tests');

