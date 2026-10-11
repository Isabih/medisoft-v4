<?php
require __DIR__ . '/../includes/bootstrap.php';

/**
 * v2-native vitals endpoint.
 *
 * Vitals are always tied to an encounter (vitals.encounter_id is NOT NULL).
 * The facility and provider live on that encounter (encounters.facility_id /
 * clinician_id), so a vitals row is implicitly scoped to patient + encounter +
 * facility + provider + timestamp.
 *
 * Field names map 1:1 to vitals columns:
 *   systolic_bp, diastolic_bp, pulse, temperature_c, weight_kg, height_cm,
 *   spo2, fbs_mg_dl, rbs_mg_dl, respiratory_rate, waist_cm, measured_at
 * (bmi is a generated column — never written, always returned.)
 *
 * Endpoints:
 *   GET    ?patient_id=|patient_code=[&encounter_id=]  → vitals history (newest first)
 *   POST   {patient_id|patient_code, [encounter_id], <vitals…>}
 *            → upsert: one vitals row per encounter (re-saving edits it, no duplicate)
 *   PATCH  {id, <vitals…>}                              → edit a specific vitals row
 *   DELETE ?id=                                         → soft-void a vitals row
 */

/** Columns the client may set (bmi excluded — generated). */
const VITALS_FIELDS = [
    'systolic_bp', 'diastolic_bp', 'pulse', 'temperature_c', 'weight_kg', 'height_cm',
    'spo2', 'fbs_mg_dl', 'rbs_mg_dl', 'respiratory_rate', 'waist_cm', 'pain_score', 'clinical_note',
];

function vitals_void_clause(string $alias = ''): string
{
    if (!column_exists('ncd_vitals', 'voided_at')) {
        return '1=1';
    }
    $p = $alias !== '' ? ($alias . '.') : '';
    return $p . 'voided_at IS NULL';
}

function encounters_status_col(): string
{
    return column_exists('ncd_encounters', 'status') ? 'status' : 'encounter_status';
}

function encounters_void_clause(string $alias = ''): string
{
    if (!column_exists('ncd_encounters', 'voided_at')) {
        return '1=1';
    }
    $p = $alias !== '' ? ($alias . '.') : '';
    return $p . 'voided_at IS NULL';
}

/** Apply physiologic sanity ranges (rejects impossible values with 422). */
function validate_vitals_ranges(array $body): void
{
    validate_range($body, 'systolic_bp', 50, 300);
    validate_range($body, 'diastolic_bp', 30, 200);
    validate_range($body, 'pulse', 20, 300);
    validate_range($body, 'temperature_c', 30, 45);
    validate_range($body, 'weight_kg', 1, 400);
    validate_range($body, 'height_cm', 30, 250);
    validate_range($body, 'spo2', 50, 100);
    validate_range($body, 'fbs_mg_dl', 20, 900);
    validate_range($body, 'rbs_mg_dl', 20, 900);
    validate_range($body, 'respiratory_rate', 5, 80);
    validate_range($body, 'waist_cm', 30, 250);
    validate_range($body, 'pain_score', 1, 10);
}

/**
 * Return an existing open encounter for the patient, or create one so vitals can
 * be attached. Stamps facility + provider from the session when available.
 */
function ensure_encounter_for_vitals(PDO $pdo, int $patientId, ?string $visitDt = null): int
{
    $statusCol = encounters_status_col();
    $encVoid = encounters_void_clause();
    // Reuse an open encounter only when it belongs to the SAME day the user is
    // working on. Without the date test, an encounter left open from an earlier
    // visit was reused for today's vitals, so today's reading landed on the old
    // visit and overwrote the vitals already recorded there.
    $open = run_select_via($pdo,
        "SELECT id FROM ncd_encounters
         WHERE patient_id = :p AND {$statusCol} IN ('draft','open') AND {$encVoid}
           AND DATE(encounter_date) = DATE(COALESCE(:vd, NOW()))
         ORDER BY encounter_date DESC LIMIT 1", ['p' => $patientId, 'vd' => $visitDt]);
    if ($open) {
        return (int) $open[0]['id'];
    }
    $facility = current_facility_id()
        ?? (run_select_via($pdo, "SELECT facility_id FROM ncd_program_enrollments WHERE patient_id = :p AND program='ncd' LIMIT 1", ['p' => $patientId])[0]['facility_id'] ?? null);
    $statusColInsert = encounters_status_col();
    // encounter_date follows the day the worklist is showing. This is where a
    // back-dated visit used to get today's date: the care modal autosaves vitals,
    // which creates the encounter, long before "Close encounter" is pressed.
    $stmt = $pdo->prepare(
        "INSERT INTO ncd_encounters (patient_id, facility_id, clinician_id, encounter_type, {$statusColInsert}, encounter_date, created_at, updated_at)
         VALUES (:p, :f, :c, 'ncd_followup', 'open', COALESCE(:vd, NOW()), NOW(), NOW())");
    $stmt->execute(['p' => $patientId, 'f' => $facility, 'c' => current_user_id(), 'vd' => $visitDt]);
    return (int) $pdo->lastInsertId();
}

/** run_select bound to a specific (transaction) handle. */
function run_select_via(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

safe_endpoint(function (): void {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $patientId = query_patient_id();
        try {
            require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
            ncd_sync_vitals(db(), $patientId);
        } catch (Throwable $e) {
            // Never block vitals loading when Medisoft sync is unavailable.
            error_log('[vitals] ncd_sync_vitals failed: ' . $e->getMessage());
        }
        $encounterId = query_param('encounter_id');
        $sql = 'SELECT * FROM ncd_vitals WHERE patient_id = :patient_id AND ' . vitals_void_clause();
        $params = ['patient_id' => $patientId];
        if ($encounterId && is_numeric($encounterId)) {
            $sql .= ' AND encounter_id = :encounter_id';
            $params['encounter_id'] = (int) $encounterId;
        }
        $sql .= ' ORDER BY measured_at DESC, id DESC LIMIT 200';
        json_response(['ok' => true, 'data' => run_select($sql, $params)]);
    }

    if ($method === 'POST') {
        $body = request_json();
        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id']);
        validate_vitals_ranges($body);

        $result = with_transaction(function (PDO $pdo) use ($body) {
            $patientId = (int) $body['patient_id'];
            $encounterId = (!empty($body['encounter_id']) && is_numeric($body['encounter_id']))
                ? (int) $body['encounter_id']
                : ensure_encounter_for_vitals($pdo, $patientId, visit_now());

            // Upsert: one active vitals row per encounter PER DAY. Re-saving edits
            // today's row instead of creating a duplicate (unless the client forces
            // a new row), but a row measured on another date is never touched — a
            // client sending a stale encounter_id can no longer overwrite an
            // earlier visit's reading.
            $forceNew = !empty($body['force_new']);
            $vVoid = vitals_void_clause();
            $existing = $forceNew ? [] : run_select_via($pdo,
                'SELECT id FROM ncd_vitals
                  WHERE encounter_id = :e AND ' . $vVoid . '
                    AND DATE(measured_at) = DATE(COALESCE(:vd, NOW()))
                  ORDER BY id DESC LIMIT 1',
                ['e' => $encounterId, 'vd' => (!empty($body['measured_at'])) ? $body['measured_at'] : visit_now()]);

            // Build only the field/measured_at params (native prepares reject extras).
            $fieldParams = [];
            foreach (VITALS_FIELDS as $f) {
                $fieldParams[$f] = (isset($body[$f]) && $body[$f] !== '') ? $body[$f] : null;
            }
            // measured_at follows, in order: an explicit value, the visit date the
            // user is working on, then NOW() (applied in SQL below).
            $fieldParams['measured_at'] = (!empty($body['measured_at'])) ? $body['measured_at'] : visit_now();

            if ($existing) {
                $id = (int) $existing[0]['id'];
                $assign = array_map(fn ($f) => "$f = :$f", VITALS_FIELDS);
                $assign[] = 'measured_at = COALESCE(:measured_at, measured_at)';
                $pdo->prepare('UPDATE ncd_vitals SET ' . implode(', ', $assign) . ' WHERE id = :id')
                    ->execute($fieldParams + ['id' => $id]);
                $mode = 'updated';
            } else {
                $cols = array_merge(['patient_id', 'encounter_id'], VITALS_FIELDS, ['measured_at', 'created_at']);
                $vals = array_map(fn ($c) => $c === 'created_at' ? 'NOW()'
                    : ($c === 'measured_at' ? 'COALESCE(:measured_at, NOW())' : ":$c"), $cols);
                $pdo->prepare('INSERT INTO ncd_vitals (' . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ')')
                    ->execute(['patient_id' => $patientId, 'encounter_id' => $encounterId] + $fieldParams);
                $id = (int) $pdo->lastInsertId();
                $mode = 'created';
            }

            $row = run_select_via($pdo, 'SELECT * FROM ncd_vitals WHERE id = :id', ['id' => $id]);
            
            // Sync vitals to Medisoft
            try {
                require_once __DIR__ . '/../includes/ncd_orders_bridge.php';
                if (!empty($row[0])) {
                    ncd_push_vitals_to_medisoft($pdo, $row[0]);
                }
            } catch (Throwable $e) {
                error_log('[vitals] ncd_push_vitals_to_medisoft failed: ' . $e->getMessage());
            }
            
            return ['id' => $id, 'encounter_id' => $encounterId, 'mode' => $mode, 'vitals' => $row[0] ?? null];
        });

        audit('record_vitals', 'vitals', $result['id'], (int) $body['patient_id']);
        json_response(['ok' => true] + $result, $result['mode'] === 'created' ? 201 : 200);
    }

    if ($method === 'PATCH') {
        $body = request_json();
        require_payload_fields($body, ['id']);
        validate_vitals_ranges($body);
        $set = [];
        $params = ['id' => (int) $body['id']];
        foreach (VITALS_FIELDS as $f) {
            if (array_key_exists($f, $body)) { $set[] = "$f = :$f"; $params[$f] = ($body[$f] === '') ? null : $body[$f]; }
        }
        if (array_key_exists('measured_at', $body) && $body['measured_at'] !== '') {
            $set[] = 'measured_at = :measured_at'; $params['measured_at'] = $body['measured_at'];
        }
        if (!$set) { json_error('No updatable vitals fields supplied', 422); }
        db()->prepare('UPDATE ncd_vitals SET ' . implode(', ', $set) . ' WHERE id = :id AND ' . vitals_void_clause())->execute($params);
        audit('update_vitals', 'vitals', (int) $body['id']);
        $row = run_select('SELECT * FROM ncd_vitals WHERE id = :id', ['id' => (int) $body['id']]);
        json_response(['ok' => true, 'vitals' => $row[0] ?? null]);
    }

    if ($method === 'DELETE') {
        $id = require_query_param('id');
        if (column_exists('ncd_vitals', 'voided_at')) {
            db()->prepare('UPDATE ncd_vitals SET voided_at = NOW(), voided_by = :by, void_reason = :reason WHERE id = :id')
                ->execute(['id' => $id, 'by' => current_user_id(), 'reason' => query_param('reason')]);
        } else {
            db()->prepare('DELETE FROM ncd_vitals WHERE id = :id')->execute(['id' => $id]);
        }
        audit('void_vitals', 'vitals', (int) $id);
        json_response(['ok' => true]);
    }

    require_method(['GET', 'POST', 'PATCH', 'DELETE']);
}, 'vitals');
