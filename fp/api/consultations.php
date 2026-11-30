<?php
/* =============================================================================
   /api/consultations.php (integrated mode)
   POST - save a completed consultation (FP_API.collectConsultationPayload()).
          Resolves the Medisoft patient by upid / patientId, writes the
          fp_ tables transactionally, upserts the FP enrollment, and books
          the next RDV in fp_appointments.
   GET ?upid=.. | ?patient_id=.. - consultation history
   ============================================================================= */
require __DIR__ . '/config.php';

/* Matrix key -> canonical fp_methods key, and the readable labels. Both maps
   now live in config.php (FP_MATRIX_TO_METHOD / FP_MATRIX_LABELS), because
   clients.php makes the same translation when the method is filed the moment
   it is picked - see fp_canonical_method() / fp_method_label() there. Local
   aliases keep the rest of this file unchanged. */
$FP_MATRIX_TO_METHOD = FP_MATRIX_TO_METHOD;
$FP_MATRIX_LABELS    = FP_MATRIX_LABELS;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $where = ''; $arg = null;
    if (!empty($_GET['patient_id'])) { $where = 'co.patient_id = ?'; $arg = (int)$_GET['patient_id']; }
    elseif (!empty($_GET['upid']))   { $where = 'co.upid = ?';       $arg = $_GET['upid']; }
    else json_error('patient_id or upid required');

    /* The history is what the Decision stage shows back to the nurse under
       "Method on file", so it carries the whole decision, not just the key:

       - chosen_method / method_offered are the CANONICAL families (pill,
         inject, iud, ...) because fp_enrollments and the HMIS report key on
         them. On their own they lose the clinical detail - "iud" cannot say
         whether the client is carrying a copper or a hormonal device.
       - form_data holds the exact matrix choice the nurse made (`chosen-method`
         = cu / lng / ...) and the product (`method-product`). That is the level
         the next visit needs, and it is also what lets the UI re-apply a
         previous decision into the selects without guessing.

       So resolve both: the canonical name from fp_methods for continuity with
       the register, and the matrix key + product from form_data for accuracy.
       form_data itself is not returned - it is the entire consultation. */
    $st = db()->prepare(
        "SELECT co.id, co.consult_date AS consultDate, co.consult_type AS consultType,
                co.pathway, co.chosen_method AS chosenMethod, co.method_offered AS methodOffered,
                co.method_init_date AS methodInitDate, co.first_appt_date AS firstApptDate,
                co.caution_note AS cautionNote, co.user_category AS userCategory, co.status, co.completed_at AS completedAt,
                mc.name AS chosenName, mo.name AS offeredName, co.form_data AS formData
         FROM fp_consultations co
         LEFT JOIN fp_methods mc ON mc.method_key = co.chosen_method
         LEFT JOIN fp_methods mo ON mo.method_key = co.method_offered
         WHERE $where
         ORDER BY co.consult_date DESC, co.id DESC");
    $st->execute([$arg]);
    $rows = $st->fetchAll();

    foreach ($rows as &$r) {
        $fd = [];
        if (!empty($r['formData'])) {
            $decoded = json_decode((string)$r['formData'], true);
            if (is_array($decoded)) $fd = $decoded;
        }
        unset($r['formData']);

        $mk = trim((string)($fd['chosen-method'] ?? ''));
        $mo = trim((string)($fd['method-offered'] ?? ''));
        $pr = trim((string)($fd['method-product'] ?? ''));

        $r['matrixChosen']  = $mk !== '' ? $mk : null;
        $r['matrixOffered'] = $mo !== '' ? $mo : null;
        $r['product']       = $pr !== '' ? $pr : null;
        /* Prefer the precise matrix label; fall back to the canonical family
           name for rows saved before the matrix key was carried in form_data. */
        $r['chosenLabel']  = $FP_MATRIX_LABELS[$mk] ?? ($r['chosenName']  ?: null);
        $r['offeredLabel'] = $FP_MATRIX_LABELS[$mo] ?? ($r['offeredName'] ?: null);
        if ($r['chosenLabel'] !== null && $pr !== '' && isset(FP_METHOD_PRODUCTS[$mk][$pr])) {
            $r['productLabel'] = FP_METHOD_PRODUCTS[$mk][$pr];
            $r['chosenLabel'] .= ' - ' . $r['productLabel'];
        }
        $r['period'] = trim((string)($fd['method-period'] ?? '')) ?: null;
    }
    unset($r);

    json_ok($rows);
}

if ($method !== 'POST') json_error('Method not allowed', 405);

$b = request_body();
$meta = $b['meta'] ?? [];
$upid = trim((string)($b['client']['upid'] ?? ''));
$patientId = (int)($b['client']['patientId'] ?? 0);

$fp_method_key = function ($raw) use ($FP_MATRIX_TO_METHOD) {
    $raw = trim((string)$raw);
    if ($raw === '') return null;
    if (isset($FP_MATRIX_TO_METHOD[$raw])) return $FP_MATRIX_TO_METHOD[$raw];
    /* already canonical? keep it; anything unknown becomes NULL so the FK
       cannot reject the whole save (the raw pick stays in form_data) */
    static $canonical = null;
    if ($canonical === null) {
        $canonical = db()->query("SELECT method_key FROM fp_methods")->fetchAll(PDO::FETCH_COLUMN);
    }
    return in_array($raw, $canonical, true) ? $raw : null;
};
$chosenRaw   = trim((string)($meta['chosenMethod'] ?? ''));
$offeredRaw  = trim((string)($meta['methodOffered'] ?? ''));
$chosenKey   = $fp_method_key($chosenRaw);
$offeredKey  = $fp_method_key($offeredRaw);
$chosenLabel = $FP_MATRIX_LABELS[$chosenRaw] ?? null;
/* Product-level label when the form captured one ("Injectables - Jadelle" is
   what the FP List, the drawer and the appointment book show; the HMIS report
   reads the raw product code from form_data). Unknown codes are ignored. */
$productRaw = trim((string)(($b['fields'] ?? [])['method-product'] ?? ''));
if ($chosenLabel !== null && $productRaw !== '' && isset(FP_METHOD_PRODUCTS[$chosenRaw][$productRaw])) {
    $chosenLabel .= ' - ' . FP_METHOD_PRODUCTS[$chosenRaw][$productRaw];
}

$pdo = db();

/* ---- resolve the Medisoft patient ---- */
if ($patientId <= 0 && $upid !== '') {
    $st = $pdo->prepare("SELECT patient_id FROM upid_patients WHERE upid = ? LIMIT 1");
    $st->execute([$upid]);
    $patientId = (int)$st->fetchColumn();
    if ($patientId <= 0 && preg_match('/^PID-(\d+)$/', $upid, $m)) {
        $patientId = (int)$m[1];   /* fallback ids the API itself hands out */
    }
}
if ($patientId <= 0) json_error('Cannot resolve the patient - open the consultation from the worklist so it carries the Medisoft patient id.', 422);

$st = $pdo->prepare("SELECT patient_id FROM patients WHERE patient_id = ?");
$st->execute([$patientId]);
if (!$st->fetchColumn()) json_error("Patient $patientId not found in the register", 404);

$pdo->beginTransaction();
try {
    /* Insert the consultation */
    $pdo->prepare(
        "INSERT INTO fp_consultations
           (patient_id, upid, visit_code, provider_id, consult_date, consult_type, pathway,
            pregnancy_status, breastfeeding, chosen_method, method_offered,
            method_init_date, first_appt_date, caution_note, user_category, bmi, bp_sys, bp_dia,
            status, form_data, completed_at)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'completed', ?, NOW())")
        ->execute([
            $patientId,
            $upid ?: null,
            $b['visitCode'] ?? null,
            current_provider_id(),
            $meta['consultDate'] ?? date('Y-m-d'),
            $meta['consultType'] ?? 'Unknown',
            $meta['pathway'] ?? 'reversible',
            $meta['pregnancyStatus'] ?? null,
            $meta['breastfeeding'] ?: null,
            $chosenKey,
            $offeredKey,
            $meta['methodInitDate'] ?: null,
            $meta['firstApptDate'] ?: null,
            $meta['cautionNote'] ?? null,
            in_array($meta['userCategory'] ?? '', ['new_user', 'new_accepter', 'active_user'], true) ? $meta['userCategory'] : null,
            $meta['bmi'] ?: null,
            $meta['bpSys'] ?: null,
            $meta['bpDia'] ?: null,
            json_encode($b['fields'] ?? [], JSON_UNESCAPED_UNICODE),
        ]);
    $consId = (int)$pdo->lastInsertId();

    /* Acts already billed for this patient on the consultation date (through
       api/billing.php "Confirm & bill") get attached to this consultation.
       Tolerant: an FP install without the billing bridge tables just skips. */
    try {
        $pdo->prepare(
            "UPDATE fp_billed_acts SET consultation_id = ?
             WHERE patient_id = ? AND bill_date = ? AND consultation_id IS NULL")
            ->execute([$consId, $patientId, $meta['consultDate'] ?? date('Y-m-d')]);
    } catch (PDOException $e) { /* fp_billed_acts not installed yet */ }

    /* Eligibility answers */
    if (!empty($b['eligibility'])) {
        $ins = $pdo->prepare(
            "INSERT INTO fp_consultation_eligibility
               (consultation_id, criterion_code, answer, source, auto_source, overridden)
             VALUES (?,?,?,?,?,?)");
        foreach ($b['eligibility'] as $code => $a) {
            $ins->execute([
                $consId, $code, $a['val'] ?? 'N',
                !empty($a['auto']) ? 'auto' : 'manual',
                $a['source'] ?? null,
                !empty($a['overridden']) ? 1 : 0,
            ]);
        }
    }

    /* Repeater rows */
    if (!empty($b['rows'])) {
        $ins = $pdo->prepare(
            "INSERT INTO fp_consultation_rows (consultation_id, row_type, row_data) VALUES (?,?,?)");
        $knownTypes = ['diagnosis', 'drug', 'consumable', 'exam_result', 'lab'];
        foreach ($b['rows'] as $type => $rows) {
            if (!in_array($type, $knownTypes, true)) continue;   /* never let an unknown row type roll the save back */
            foreach ((array)$rows as $row) {
                $ins->execute([$consId, $type, json_encode($row, JSON_UNESCAPED_UNICODE)]);
            }
        }
    }

    /* Follow-up visit rows scheduled inside the consultation.

       Since 2026-09-11 each row is written to fp_followups the moment the nurse
       presses "Save follow-up" (api/followup-visit.php) and carries its `id`
       here. In that case the row already exists in full - all twenty-one fields,
       not the nine that survived being flattened into table text - so this only
       LINKS it to the consultation. Inserting again would give the client two
       follow-up visits for one examination.

       A row with no id is an older draft restored from the browser, and is
       inserted the way it always was. */
    foreach ((array)($b['followups'] ?? []) as $fu) {
        if (!is_array($fu)) continue;
        $fuId = (int)($fu['id'] ?? 0);
        if ($fuId > 0) {
            $pdo->prepare(
                "UPDATE fp_followups SET consultation_id = ?
                  WHERE id = ? AND patient_id = ? AND consultation_id IS NULL")
                ->execute([$consId, $fuId, $patientId]);
            continue;
        }
        /* row cells from the Follow-ups table: [no, date, practitioner, weight, bp, gyn, observations, method, next] */
        $cell = fn($k, $i) => trim((string)($fu[$k] ?? ($fu[$i] ?? '')));
        $dash = fn(string $v) => ($v === '-' || $v === '') ? null : $v;
        $visitDate = $cell('visitDate', 1);
        $bp = $dash($cell('bp', 4));
        $bpSys = $bpDia = null;
        if ($bp && preg_match('/^(\d{2,3})\s*\/\s*(\d{2,3})$/', $bp, $m)) { $bpSys = (int)$m[1]; $bpDia = (int)$m[2]; }
        $weight = $dash($cell('weight', 3));
        $next = $dash($cell('next', 8));
        $pdo->prepare(
            "INSERT INTO fp_followups
               (patient_id, consultation_id, visit_date, practitioner, weight_kg, bp_sys, bp_dia,
                gyn_exam, observations, method_provided, next_appt)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([
                $patientId, $consId,
                $visitDate && strtotime($visitDate) ? date('Y-m-d', strtotime($visitDate)) : date('Y-m-d'),
                $dash($cell('practitioner', 2)),
                $weight !== null && preg_match('/([\d.]+)/', $weight, $w) ? (float)$w[1] : null,
                $bpSys, $bpDia,
                $dash($cell('gyn', 5)), $dash($cell('observations', 6)), $dash($cell('method', 7)),
                $next && strtotime($next) ? date('Y-m-d', strtotime($next)) : null,
            ]);
    }

    /* Next RDV -> the FP appointment book */
    if (!empty($b['nextAppointment'])) {
        $pdo->prepare(
            "INSERT INTO fp_appointments (patient_id, upid, consultation_id, appt_date, method_key, status)
             VALUES (?,?,?,?,?, 'scheduled')")
            ->execute([$patientId, $upid ?: null, $consId, $b['nextAppointment'], $chosenKey]);
    }

    /* Upsert the FP enrollment register row.
       Label: the precise matrix choice when known, else the family name. */
    $methodLabel = $chosenLabel;
    if ($methodLabel === null && $chosenKey !== null) {
        $st = $pdo->prepare("SELECT name FROM fp_methods WHERE method_key = ?");
        $st->execute([$chosenKey]);
        $methodLabel = $st->fetchColumn() ?: null;
    }
    $f = $b['fields'] ?? [];
    $pdo->prepare(
        "INSERT INTO fp_enrollments
            (patient_id, upid, education_level, profession, marital_status, catchment_area,
             current_method, current_method_label, status, enrolled_date, last_visit, next_visit)
         VALUES (?,?,?,?,?,?,?,?, 'Active', ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            upid            = COALESCE(VALUES(upid), upid),
            education_level = COALESCE(VALUES(education_level), education_level),
            profession      = COALESCE(VALUES(profession), profession),
            marital_status  = COALESCE(VALUES(marital_status), marital_status),
            catchment_area  = COALESCE(VALUES(catchment_area), catchment_area),
            current_method  = COALESCE(VALUES(current_method), current_method),
            current_method_label = COALESCE(VALUES(current_method_label), current_method_label),
            status          = 'Active',
            /* A details-only row (created by clients.php PATCH so the four
               standing details were not lost mid-visit) carries enrolled_date
               NULL and is deliberately invisible to the register. Completing
               the consultation is what enrols her, so stamp it here - COALESCE
               so a genuine enrolment date is never rewritten by a later visit. */
            enrolled_date   = COALESCE(enrolled_date, VALUES(enrolled_date)),
            last_visit      = VALUES(last_visit),
            next_visit      = VALUES(next_visit)")
        ->execute([
            $patientId, $upid ?: null,
            $f['edu-level'] ?? null, $f['profession'] ?? null,
            $f['marital-status'] ?? null, $f['catchment'] ?? null,
            $chosenKey, $methodLabel,
            $meta['consultDate'] ?? date('Y-m-d'),
            $meta['consultDate'] ?? date('Y-m-d'),
            $b['nextAppointment'] ?: null,
        ]);

    $pdo->commit();
    json_ok(['consultationId' => $consId, 'patientId' => $patientId]);
} catch (Throwable $e) {
    $pdo->rollBack();
    json_error('Save failed: ' . $e->getMessage(), 500);
}
