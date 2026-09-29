<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

function normalize_prescription_med_name(?string $value): string
{
    $text = strtolower(trim((string) $value));
    if ($text === '') {
        return '';
    }

    $text = preg_replace('/\([^)]*\)/', ' ', $text);
    // Fold the microgram spellings before stripping strengths, or "250 µg"
    // (stored as "250 ?g") keeps its number and reads as a different medicine.
    $text = preg_replace('/(\d+(?:\.\d+)?)\s*(?:\xc2\xb5g|\xce\xbcg|\?g|ug)\b/i', '$1mcg', $text);
    $text = preg_replace('/\b\d+(?:\.\d+)?\s*(?:mg|mcg|ug|g|ml|iu|units?)\b/i', ' ', $text);
    $text = preg_replace('/\b(?:od|bd|tid|qid|nocte|prn|daily|once daily|twice daily|three times daily|every\s*\d+\s*(?:h|hour|hours)|q\d+h)\b/i', ' ', $text);
    // Strip the dosage form too. This name is only used to recognise the SAME
    // medicine coming from two sources: the local prescription says
    // "Amlodipine" while the Medisoft view says "amlodipine 5mg tablet". The
    // strength was already removed but the form word was not, so the two never
    // matched and every medicine prescribed here was listed a second time as a
    // Medisoft row with no frequency, duration or quantity.
    $text = preg_replace('/\b(?:tablets?|tabs?|capsules?|caps?|syrup|suspension|solution|injections?|inj|ampoules?|amp|vials?|inhalers?|aerosol|nebules?|creams?|ointments?|drops?|patch(?:es)?|pessar(?:y|ies)|suppositor(?:y|ies)|powder|sachets?|b\/\d+)\b/i', ' ', $text);
    // Pack sizes are not part of the medicine's identity ("200doses", "b/28").
    $text = preg_replace('/\b\d+\s*(?:doses?|puffs?|actuations?|pcs)\b/i', ' ', $text);
    // The two systems spell some ingredients differently.
    $text = preg_replace(
        ['/\bmetformine\b/i', '/\bamoxycillin\b/i', '/\bfrusemide\b/i', '/\bacetylsalisylic\b/i', '/\bbeclometasone\b/i'],
        ['metformin', 'amoxicillin', 'furosemide', 'acetylsalicylic', 'beclomethasone'],
        $text);
    $text = preg_replace('/[^a-z0-9]+/', ' ', $text);
    $text = preg_replace('/\s+/', ' ', $text);

    return trim($text);
}

/** Resolve/create the patient's current encounter (latest non-voided, prefer open/draft). */
function rx_ensure_encounter(PDO $pdo, int $patientId, $given): int
{
    if (!empty($given) && is_numeric($given)) {
        $ok = $pdo->prepare('SELECT id FROM ncd_encounters WHERE id = :id AND voided_at IS NULL LIMIT 1');
        $ok->execute(['id' => $given]);
        if ($ok->fetchColumn()) { return (int) $given; }
    }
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

/** v2: prescriptions + medication_catalog. Response shapes preserved/extended with readable names. */
/**
 * Re-push every prescription on this encounter that has no Medisoft order yet.
 * push_rx_to_medisoft is idempotent (it returns early once medisoft_order_id is
 * set), so retrying is safe and costs one query per outstanding row.
 */
function rx_retry_unpushed(PDO $pdo, int $encounterId, int $skipId = 0): array
{
    if ($encounterId <= 0) { return []; }
    $out = [];
    try {
        $rows = run_select(
            'SELECT id FROM ncd_prescriptions
              WHERE encounter_id = :e AND voided_at IS NULL
                AND status NOT IN ("draft","cancelled")
                AND (medisoft_order_id IS NULL OR medisoft_order_id = 0)
                AND id <> :skip',
            ['e' => $encounterId, 'skip' => $skipId]);
        foreach ($rows as $r) {
            $res = push_rx_to_medisoft($pdo, (int) $r['id']);
            $out[] = ['prescription_id' => (int) $r['id'], 'status' => $res['status'] ?? '?',
                      'message' => $res['message'] ?? ($res['reason'] ?? null)];
        }
    } catch (\Throwable $e) { error_log('[medications] retry failed: ' . $e->getMessage()); }
    return $out;
}

safe_endpoint(function (): void {
    // Per-visit medication counselling note (stored on the encounter).
    if (query_param('action') === 'counselling') {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $pid = resolve_patient_id(['patient_id' => query_param('patient_id'), 'patient_code' => query_param('patient_code')]);
            $eid = null; $note = null;
            $given = query_param('encounter_id');
            if ($given && is_numeric($given)) {
                $eid = (int) $given;
            } elseif ($pid) {
                $row = run_select("SELECT id FROM ncd_encounters WHERE patient_id = :p AND voided_at IS NULL ORDER BY (status IN ('draft','open')) DESC, encounter_date DESC, id DESC LIMIT 1", ['p' => $pid]);
                $eid = isset($row[0]['id']) ? (int) $row[0]['id'] : null;
            }
            if ($eid) {
                $r = run_select('SELECT counselling_note FROM ncd_encounters WHERE id = :e LIMIT 1', ['e' => $eid]);
                $note = $r[0]['counselling_note'] ?? null;
            }
            json_response(['ok' => true, 'encounter_id' => $eid, 'counselling_note' => $note]);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $body = request_json();
            $pid = resolve_patient_id($body);
            if (!$pid) { json_error('patient_id or patient_code required', 422); }
            $eid = rx_ensure_encounter(db(), (int) $pid, $body['encounter_id'] ?? null);
            $note = array_key_exists('counselling_note', $body) ? trim((string) $body['counselling_note']) : '';
            db()->prepare('UPDATE ncd_encounters SET counselling_note = :n, updated_at = NOW() WHERE id = :e')
               ->execute(['n' => ($note === '' ? null : $note), 'e' => $eid]);
            audit('save_counselling_note', 'encounter', $eid, (int) $pid);
            json_response(['ok' => true, 'encounter_id' => $eid]);
        }
        require_method(['GET', 'POST']);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $patientId = query_param('patient_id');
        $nurseOnly = query_param('nurse_only') === '1';
        if (!$patientId && query_param('patient_code')) {
            $patientId = resolve_patient_id(['patient_code' => query_param('patient_code')]);
        }
        if ($patientId) {
            // The care modal always asks for nurse_only=1, so this filter decides
            // whether the Medication tab shows anything at all. It was written as
            // LOWER(COALESCE(mu.role, mu.post, "")) = "nurse", which broke twice
            // over: this schema has no users.role column (roles live in
            // user_roles/roles), so the query raised "Unknown column mu.role" and
            // safe_endpoint quietly degraded the failed GET to an empty list -
            // the tab looked like the patient had no prescriptions. And with
            // APP_AUTH off every prescription is written with prescriber_id NULL,
            // so even a valid expression would have matched nothing.
            //
            // Build the expression from columns that actually exist, and never
            // hide a row whose prescriber cannot be identified: the filter is
            // there to exclude OTHER departments' prescriptions, not this
            // module's own.
            // Medisoft users: post is the clinical role ('nurse', 'doctor' ...); role is a
            // free-text extra some sites fill. Both are checked, post first.
            $roleCols = [];
            foreach (['post', 'role'] as $roleCol) {
                if (column_exists('users', $roleCol)) { $roleCols[] = 'mu.' . $roleCol; }
            }
            $nurseOnly = $nurseOnly && $roleCols;   // unenforceable -> do not filter
            $roleExpr = $roleCols ? 'LOWER(COALESCE(' . implode(', ', $roleCols) . ', ""))' : '""';
            $nurseJoin = $nurseOnly ? ' LEFT JOIN users mu ON mu.id = p.prescriber_id ' : '';
            $nurseWhere = $nurseOnly ? ' AND (p.prescriber_id IS NULL OR ' . $roleExpr . ' = "nurse") ' : '';
            $nurseSubWhere = $nurseOnly ? ' AND (ncd_prescriptions.prescriber_id IS NULL OR EXISTS (SELECT 1 FROM users mu WHERE mu.id = ncd_prescriptions.prescriber_id AND ' . $roleExpr . ' = "nurse")) ' : '';
            // "Previous prescription" = the patient's current regimen: ONE row per
            // medicine (the most recent order for each drug), not every historical
            // refill. Drafts/cancelled are excluded. Group by catalog medication_id
            // when present, else by free-text drug name; keep the latest (MAX id) of
            // each. Pass include_all=1 for the full chronological history.
            if (query_param('include_all')) {
                $rows = run_select(
                    'SELECT p.*, mc.name AS catalog_name,
                            fc.name AS form_name, rc.name AS route_name, qc.name AS frequency_name
                       FROM ncd_prescriptions p
                       ' . $nurseJoin . '
                       LEFT JOIN ncd_medication_catalog  mc ON mc.id = p.medication_id
                       LEFT JOIN ncd_dosage_form_catalog fc ON fc.id = p.form_id
                       LEFT JOIN ncd_route_catalog       rc ON rc.id = p.route_id
                       LEFT JOIN ncd_frequency_catalog   qc ON qc.id = p.frequency_id
                      WHERE p.patient_id = :p AND p.voided_at IS NULL ' . $nurseWhere . '
                      ORDER BY p.ordered_at DESC',
                    ['p' => $patientId]
                );
            } else {
                $rows = run_select(
                    'SELECT p.*, mc.name AS catalog_name,
                            fc.name AS form_name, rc.name AS route_name, qc.name AS frequency_name
                       FROM ncd_prescriptions p
                       JOIN (
                            SELECT MAX(id) AS max_id
                              FROM ncd_prescriptions
                             WHERE patient_id = :p AND voided_at IS NULL
                               AND status NOT IN ("draft","cancelled")
                               ' . $nurseSubWhere . '
                             GROUP BY COALESCE(CAST(medication_id AS CHAR), drug_name)
                       ) latest ON latest.max_id = p.id
                       ' . $nurseJoin . '
                       LEFT JOIN ncd_medication_catalog  mc ON mc.id = p.medication_id
                       LEFT JOIN ncd_dosage_form_catalog fc ON fc.id = p.form_id
                       LEFT JOIN ncd_route_catalog       rc ON rc.id = p.route_id
                       LEFT JOIN ncd_frequency_catalog   qc ON qc.id = p.frequency_id
                       WHERE 1=1 ' . $nurseWhere . '
                      ORDER BY p.ordered_at DESC',
                    ['p' => $patientId]
                );
            }
            
            // Map previous recent NCDs medication from view_ncd_medications in medisoft DB
            $pQ = db()->prepare("SELECT medisoft_patient_id FROM ncd_patients WHERE id = :p LIMIT 1");
            $pQ->execute(['p' => $patientId]);
            $mpid = $pQ->fetchColumn();
            if ($mpid) {
                $medView = run_select("SELECT current_medications, recent_medication_date FROM " . MEDISOFT_DB . ".view_ncd_medications WHERE patient_id = :mpid", ['mpid' => $mpid]);
                if (!empty($medView) && !empty($medView[0]['current_medications'])) {
                    $seenMedicationNames = [];
                    foreach ($rows as $existing) {
                        foreach (['drug_name', 'catalog_name', 'medication_name'] as $nameKey) {
                            $normalized = normalize_prescription_med_name($existing[$nameKey] ?? null);
                            if ($normalized !== '') {
                                $seenMedicationNames[$normalized] = true;
                            }
                        }
                    }

                    $medsStr = $medView[0]['current_medications'];
                    $medsArr = array_filter(array_map('trim', preg_split('/\s*[,;]\s*/', $medsStr)));
                    foreach ($medsArr as $m) {
                        $normalized = normalize_prescription_med_name($m);
                        if ($normalized === '' || isset($seenMedicationNames[$normalized])) {
                            continue;
                        }

                        $seenMedicationNames[$normalized] = true;
                        $rows[] = [
                            'id' => null,
                            'drug_name' => $m,
                            'medication_name' => $m,
                            'catalog_name' => $m,
                            'action' => 'Continue',
                            'status' => 'dispensed',
                            'ordered_at' => $medView[0]['recent_medication_date'],
                            'dose' => '',
                            'duration_days' => '',
                            'quantity' => '',
                            'instructions' => '',
                            'frequency_name' => '',
                            'route_name' => '',
                            'form_name' => ''
                        ];
                    }
                }
            }
        } else {
            // Catalog (formulary) with default form/route/frequency names.
            // Medisoft's products table differs between centres: read stock and
            // insurance only when those columns are there (2026-09-23).
            $pc = array_flip(array_map('strtolower', table_columns(MEDISOFT_DB, 'products')));
            $stockSel = isset($pc['prod_id'], $pc['qtty']) ? 'p.qtty' : 'NULL';
            $insSel = isset($pc['prod_id'], $pc['insured']) ? 'p.insured' : 'NULL';
            $rows = run_select(
                'SELECT mc.id, mc.name AS medication_name, mc.default_dose, mc.pack_size, mc.is_active,
                        mc.prod_id, mc.medisoft_mapping,
                        fc.name AS default_form, rc.name AS default_route, qc.name AS default_frequency,
                        ' . $stockSel . ' AS medisoft_stock, ' . $insSel . ' AS medisoft_insured
                   FROM ncd_medication_catalog mc
                   LEFT JOIN ncd_dosage_form_catalog fc ON fc.id = mc.default_form_id
                   LEFT JOIN ncd_route_catalog       rc ON rc.id = mc.default_route_id
                   LEFT JOIN ncd_frequency_catalog   qc ON qc.id = mc.default_freq_id
                   ' . (isset($pc['prod_id']) ? 'LEFT JOIN ' . MEDISOFT_DB . '.products p ON p.prod_id = mc.prod_id' : '') . '
                  WHERE mc.is_active = 1 ORDER BY mc.name'
            );
        }
        json_response(['ok' => true, 'data' => $rows]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = request_json();
        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id']);
        validate_enum($body, 'action', ['start', 'continue', 'change', 'stop', 'refill']);
        validate_enum($body, 'order_status', ['draft', 'pending_dispensing', 'dispensed', 'partially_dispensed', 'cancelled']);

        // Always anchor the prescription to a real encounter (create one if needed),
        // mirroring the Diagnosis tab so a prescription is never orphaned.
        $eid = rx_ensure_encounter(db(), (int) $body['patient_id'], $body['encounter_id'] ?? null);

        // ---------------------------------------------------------------
        // One row per medicine per visit. Sending the plan to the pharmacy
        // re-posts every line, and a plan restored without its prescription ids
        // posted them as new - so one medicine ended up as several prescriptions
        // on the same encounter, and each of those became its own Medisoft
        // order. Update the existing line instead of adding another.
        // ---------------------------------------------------------------
        $dupId = 0;
        try {
            $needle = normalize_prescription_med_name((string) ($body['drug_name'] ?? ''));
            // The name alone is not the identity: normalisation strips the
            // strength, so amlodipine 5mg and 10mg would collapse into one line.
            // Two strengths of the same drug are a real (if uncommon)
            // prescription, so the strength is part of the key.
            $needleDose = strtolower(preg_replace('/\s+/', '', (string) ($body['dose'] ?? '')));
            $existing = run_select(
                'SELECT id, drug_name, medication_id, dose FROM ncd_prescriptions
                  WHERE patient_id = :p AND encounter_id = :e AND voided_at IS NULL
                    AND status NOT IN ("cancelled")
                    AND DATE(ordered_at) = DATE(COALESCE(:vd, NOW()))
                  ORDER BY id DESC',
                ['p' => $body['patient_id'], 'e' => $eid, 'vd' => visit_now()]);
            foreach ($existing as $ex) {
                $sameCatalog = !empty($body['medication_id']) && !empty($ex['medication_id'])
                    && (int) $ex['medication_id'] === (int) $body['medication_id'];
                $sameName = $needle !== '' && normalize_prescription_med_name((string) $ex['drug_name']) === $needle
                    && strtolower(preg_replace('/\s+/', '', (string) ($ex['dose'] ?? ''))) === $needleDose;
                if ($sameCatalog || $sameName) { $dupId = (int) $ex['id']; break; }
            }
        } catch (\Throwable $e) { $dupId = 0; }

        if ($dupId > 0) {
            db()->prepare('UPDATE ncd_prescriptions SET
                    medication_id = COALESCE(:med, medication_id),
                    drug_name     = COALESCE(:drug, drug_name),
                    action        = :action,
                    dose          = :dose,
                    form_id       = COALESCE((SELECT id FROM ncd_dosage_form_catalog WHERE name=:form LIMIT 1), form_id),
                    route_id      = COALESCE((SELECT id FROM ncd_route_catalog WHERE name=:route LIMIT 1), route_id),
                    frequency_id  = COALESCE((SELECT id FROM ncd_frequency_catalog WHERE name=:freq LIMIT 1), frequency_id),
                    duration_days = :dur,
                    quantity      = :qty,
                    instructions  = :instr,
                    status        = :status,
                    updated_at    = NOW()
                  WHERE id = :id')
               ->execute([
                'med' => $body['medication_id'] ?? null, 'drug' => $body['drug_name'] ?? null,
                'action' => $body['action'] ?? 'start', 'dose' => $body['dose'] ?? null,
                'form' => $body['form'] ?? null, 'route' => $body['route'] ?? null, 'freq' => $body['frequency'] ?? null,
                'dur' => $body['duration_days'] ?? null, 'qty' => $body['quantity'] ?? null,
                'instr' => $body['instructions'] ?? null,
                'status' => $body['order_status'] ?? 'pending_dispensing', 'id' => $dupId,
               ]);
            audit('update_prescription', 'prescription', $dupId, (int) $body['patient_id']);
            require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
            $medisoft = push_rx_to_medisoft(db(), $dupId);
            $retried  = rx_retry_unpushed(db(), $eid, $dupId);
            json_response(['ok' => true, 'id' => $dupId, 'encounter_id' => $eid, 'deduped' => true,
                'medisoft' => $medisoft, 'medisoft_retried' => $retried], 200);
        }

        $id = run_insert('INSERT INTO ncd_prescriptions (patient_id,encounter_id,medication_id,prescriber_id,drug_name,action,dose,form_id,route_id,frequency_id,duration_days,quantity,instructions,status,ordered_at,created_at,updated_at)
            VALUES (:p,:e,:med,:prescriber,:drug,:action,:dose,
              (SELECT id FROM ncd_dosage_form_catalog WHERE name=:form LIMIT 1),
              (SELECT id FROM ncd_route_catalog WHERE name=:route LIMIT 1),
              (SELECT id FROM ncd_frequency_catalog WHERE name=:freq LIMIT 1),
              :dur,:qty,:instr,:status,COALESCE(:vd,NOW()),NOW(),NOW())', [
            'p' => $body['patient_id'], 'e' => $eid, 'med' => $body['medication_id'] ?? null, 'vd' => visit_now(),
            'prescriber' => current_user_id(),
            'drug' => $body['drug_name'] ?? null, 'action' => $body['action'] ?? 'start', 'dose' => $body['dose'] ?? null,
            'form' => $body['form'] ?? null, 'route' => $body['route'] ?? null, 'freq' => $body['frequency'] ?? null,
            'dur' => $body['duration_days'] ?? null, 'qty' => $body['quantity'] ?? null, 'instr' => $body['instructions'] ?? null,
            'status' => $body['order_status'] ?? 'pending_dispensing',
        ]);
        audit('order_medication', 'prescription', $id, (int) $body['patient_id']);
        require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
        $medisoft = push_rx_to_medisoft(db(), (int) $id);   // push to kinyinya.orders (never breaks the save)
        // Retry anything on this visit that never reached Medisoft. A push that
        // failed (no session user, connection down, incomplete data) was otherwise
        // never attempted again, so the medicine stayed missing from orders forever.
        $retried = rx_retry_unpushed(db(), $eid, (int) $id);
        json_response(['ok' => true, 'id' => $id, 'encounter_id' => $eid,
            'medisoft' => $medisoft, 'medisoft_retried' => $retried], 201);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
        $body = request_json();
        require_payload_fields($body, ['id']);
        validate_enum($body, 'order_status', ['draft', 'pending_dispensing', 'dispensed', 'partially_dispensed', 'cancelled']);
        $fields = []; $params = ['id' => $body['id']];
        foreach (['action', 'dose', 'duration_days', 'quantity', 'instructions', 'non_dispense_reason'] as $f) {
            if (array_key_exists($f, $body)) { $fields[] = "$f = :$f"; $params[$f] = ($body[$f] === '' ? null : $body[$f]); }
        }
        // Allow re-resolving the normalized form/route/frequency from text on edit.
        if (array_key_exists('form', $body))      { $fields[] = 'form_id = (SELECT id FROM ncd_dosage_form_catalog WHERE name=:form LIMIT 1)'; $params['form'] = $body['form']; }
        if (array_key_exists('route', $body))     { $fields[] = 'route_id = (SELECT id FROM ncd_route_catalog WHERE name=:route LIMIT 1)'; $params['route'] = $body['route']; }
        if (array_key_exists('frequency', $body)) { $fields[] = 'frequency_id = (SELECT id FROM ncd_frequency_catalog WHERE name=:freq LIMIT 1)'; $params['freq'] = $body['frequency']; }
        if (array_key_exists('order_status', $body)) { $fields[] = 'status = :status'; $params['status'] = $body['order_status']; }
        if (!$fields) { json_error('No updatable fields supplied', 422); }
        db()->prepare('UPDATE ncd_prescriptions SET ' . implode(', ', $fields) . ', updated_at=NOW() WHERE id=:id')->execute($params);
        audit('update_prescription', 'prescription', (int) $body['id']);
        require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
        $medisoft = push_rx_to_medisoft(db(), (int) $body['id']);   // push to kinyinya.orders on finalize (idempotent)
        $encRow = run_select('SELECT encounter_id FROM ncd_prescriptions WHERE id = :i LIMIT 1', ['i' => (int) $body['id']]);
        $retried = rx_retry_unpushed(db(), (int) ($encRow[0]['encounter_id'] ?? 0), (int) $body['id']);
        json_response(['ok' => true, 'id' => (int) $body['id'],
            'encounter_id' => (int) ($encRow[0]['encounter_id'] ?? 0),
            'medisoft' => $medisoft, 'medisoft_retried' => $retried]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $id = require_query_param('id');
        require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
        $mOrder = run_select('SELECT medisoft_order_id FROM ncd_prescriptions WHERE id = :id LIMIT 1', ['id' => $id]);
        $medisoftOrderId = (int) ($mOrder[0]['medisoft_order_id'] ?? 0);
        db()->prepare('UPDATE ncd_prescriptions SET status="cancelled", voided_at=NOW(), voided_by=:by, void_reason=:r, updated_at=NOW() WHERE id=:id')
           ->execute(['id' => $id, 'by' => current_user_id(), 'r' => query_param('reason')]);
        if ($medisoftOrderId > 0 && function_exists('ncd_mark_medisoft_order_deleted')) { ncd_mark_medisoft_order_deleted($medisoftOrderId); }
        audit('void_prescription', 'prescription', (int) $id);
        json_response(['ok' => true]);
    }

    require_method(['GET', 'POST', 'PATCH', 'DELETE']);
}, 'medications');
