<?php
/* =============================================================================
   GET /api/overview.php?patient_id=.. | ?upid=..   (integrated mode, read-only)
   -----------------------------------------------------------------------------
   Everything the client peek drawer shows in one round-trip:
     client        host register row + FP enrollment (clients.php shape) +
                   insurance name
     today         PF queue status (clientts), triage vitals (vital_sign),
                   FP consultation status for today
     appointments  next scheduled FP appointment, missed count (fp_appointments)
     consultations last 5 FP consultations (fp_consultations)
     orders        today's invoice lines for the patient (orders, any service)
                   - count, total, first labels
     labs          pending / resulted lab lines (today) + latest earlier results
   Every block is best-effort: a host table that differs on a site returns an
   empty block instead of failing the whole drawer.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$pdo = db();
$today = date('Y-m-d');

/* ---- resolve the patient ---------------------------------------------- */
$patientId = (int)($_GET['patient_id'] ?? 0);
$upid = trim((string)($_GET['upid'] ?? ''));
if ($patientId <= 0 && $upid !== '') {
    if (preg_match('/^PID-(\d+)$/', $upid, $m)) $patientId = (int)$m[1];
    else {
        $st = $pdo->prepare("SELECT patient_id FROM upid_patients WHERE upid = ? LIMIT 1");
        $st->execute([$upid]);
        $patientId = (int)($st->fetchColumn() ?: 0);
    }
}
if ($patientId <= 0) json_error('patient_id or upid required');

function ov_try(callable $fn, mixed $fallback) {
    try { return $fn(); } catch (Throwable $e) { return $fallback; }
}

/* ---- client ------------------------------------------------------------ */
$st = $pdo->prepare(
    "SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary,
            p.age AS raw_age, p.sex AS raw_sex, p.tel, p.department_aff, p.insurance_id,
            up.upid,
            e.current_method, e.current_method_label, e.status AS enr_status,
            e.enrolled_date, e.last_visit, e.next_visit,
            e.education_level, e.profession, e.marital_status, e.catchment_area,
            pr.province AS res_province, dc.district AS res_district,
            sc.sector AS res_sector, cc.cell AS res_cell, vg.village AS res_village
     FROM patients p
     LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
     LEFT JOIN fp_enrollments e ON e.patient_id = p.patient_id
     LEFT JOIN districts_client dc ON dc.district_id = p.district
     LEFT JOIN provinces pr        ON pr.province_id = dc.province_id
     LEFT JOIN sectors_client sc   ON sc.sector_id   = p.sector
     LEFT JOIN cells_client cc     ON cc.cell_id     = p.cellule
     LEFT JOIN villages vg         ON vg.village_id  = p.village
     WHERE p.patient_id = ? LIMIT 1");
$st->execute([$patientId]);
$r = $st->fetch();
if (!$r) json_error('Patient not found', 404);

$insu = ov_try(fn() => fp_insurance_for_patient($pdo, $patientId), null);
$insurance = $insu ? fp_insurance_label($insu) : null;

$client = [
    'patientId'   => (int)$r['patient_id'],
    'id'          => $r['upid'] ?: ('PID-' . $r['patient_id']),
    'upid'        => $r['upid'] ?: null,
    'name'        => patient_name($r),
    'age'         => age_int($r['raw_age']),
    'sex'         => map_sex($r['raw_sex']),
    'phone'       => $r['tel'] ?: null,
    /* The real residence, not patients.department_aff - that column holds short
       internal codes ("HZ"), never an address. */
    'address'     => (function () use ($r) {
        $parts = array_filter(array_map(
            fn($k) => trim((string)($r[$k] ?? '')),
            ['res_village', 'res_cell', 'res_sector', 'res_district', 'res_province']
        ), fn($v) => $v !== '');
        return $parts ? implode(', ', $parts) : null;
    })(),
    'insurance'   => $insurance,
    'enrolled'    => $r['enrolled_date'] ?: null,
    'isEnrolled'  => $r['enr_status'] !== null,
    /* Derived, so the drawer never says "Active" while the FP List says
       "Overdue" for the same client - see fp_enrollment_status(). */
    'status'      => $r['enr_status'] !== null
                        ? fp_enrollment_status($r['enr_status'], $r['next_visit'] ?? null)
                        : null,
    'method'      => $r['current_method'] ?: null,
    'methodLabel' => $r['current_method_label'] ?: null,
    'lastVisit'   => $r['last_visit'] ?: null,
    'nextVisit'   => $r['next_visit'] ?: null,
    'educationLevel' => $r['education_level'] ?: null,
    'profession'  => $r['profession'] ?: null,
    'maritalStatus' => $r['marital_status'] ?: null,
    'catchment'   => $r['catchment_area'] ?: null,
];

/* ---- today: queue, triage, consultation --------------------------------- */
$queue = ov_try(function () use ($pdo, $patientId, $today) {
    $s = $pdo->prepare(
        "SELECT c.token, DATE_FORMAT(c.time, '%H:%i') AS t, c.service_id, s.service
         FROM clientts c LEFT JOIN services s ON s.id = c.service_id
         WHERE c.client_id = ? AND c.date = ? AND c.deleted = 0
         ORDER BY c.time DESC LIMIT 1");
    $s->execute([$patientId, $today]);
    $q = $s->fetch();
    return $q ? ['inQueue' => true, 'token' => (int)$q['token'], 'time' => $q['t'],
                 'service' => (string)($q['service'] ?: ''), 'isFp' => (int)$q['service_id'] === FP_SERVICE_ID] : ['inQueue' => false];
}, ['inQueue' => false]);

$vitals = ov_try(function () use ($pdo, $patientId, $today) {
    $s = $pdo->prepare("SELECT vital_id, value FROM vital_sign WHERE patient_id = ? AND date = ? ORDER BY created_at ASC");
    $s->execute([$patientId, $today]);
    $by = [];
    foreach ($s as $v) $by[(int)$v['vital_id']] = (float)$v['value'];
    if (!$by) return ['hasVitals' => false];
    return ['hasVitals' => true, 'weight' => $by[3] ?? null, 'height' => $by[2] ?? null, 'bmi' => $by[1] ?? null,
            'bpSys' => $by[11] ?? null, 'bpDia' => $by[12] ?? null, 'temp' => $by[29] ?? null,
            'pulse' => $by[30] ?? null, 'spo2' => $by[20] ?? null];
}, ['hasVitals' => false]);

$consultToday = ov_try(function () use ($pdo, $patientId, $today) {
    $s = $pdo->prepare("SELECT id, status, consult_type FROM fp_consultations WHERE patient_id = ? AND consult_date = ? ORDER BY id DESC LIMIT 1");
    $s->execute([$patientId, $today]);
    $c = $s->fetch();
    return $c ? ['status' => (string)$c['status'], 'consultType' => (string)$c['consult_type']] : null;
}, null);

/* ---- appointments -------------------------------------------------------- */
$appointments = ov_try(function () use ($pdo, $patientId) {
    $s = $pdo->prepare(
        "SELECT appt_date, appt_type, method_key FROM fp_appointments
         WHERE patient_id = ? AND status = 'scheduled' ORDER BY appt_date ASC LIMIT 1");
    $s->execute([$patientId]);
    $n = $s->fetch();
    $m = $pdo->prepare("SELECT COUNT(*) FROM fp_appointments WHERE patient_id = ? AND status = 'missed'");
    $m->execute([$patientId]);
    $a = $pdo->prepare("SELECT COUNT(*) FROM fp_appointments WHERE patient_id = ? AND status = 'attended'");
    $a->execute([$patientId]);
    return ['next' => $n ? ['date' => $n['appt_date'], 'type' => (string)($n['appt_type'] ?: 'Follow-up'), 'methodKey' => $n['method_key']] : null,
            'missed' => (int)$m->fetchColumn(), 'attended' => (int)$a->fetchColumn()];
}, ['next' => null, 'missed' => 0, 'attended' => 0]);

/* ---- consultation history ------------------------------------------------ */
$consultations = ov_try(function () use ($pdo, $patientId) {
    $s = $pdo->prepare(
        "SELECT id, consult_date AS date, consult_type AS type, chosen_method AS method,
                method_offered AS offered, first_appt_date AS nextDate, status
         FROM fp_consultations WHERE patient_id = ? ORDER BY consult_date DESC, id DESC LIMIT 5");
    $s->execute([$patientId]);
    $out = [];
    foreach ($s as $c) $out[] = ['id' => (int)$c['id'], 'date' => $c['date'], 'type' => (string)$c['type'],
                                  'method' => (string)($c['method'] ?: ''), 'nextDate' => $c['nextDate'], 'status' => (string)$c['status']];
    $t = $pdo->prepare("SELECT COUNT(*) FROM fp_consultations WHERE patient_id = ?");
    $t->execute([$patientId]);
    return ['rows' => $out, 'total' => (int)$t->fetchColumn()];
}, ['rows' => [], 'total' => 0]);

/* ---- today's invoice ----------------------------------------------------- */
$orders = ov_try(function () use ($pdo, $patientId, $today) {
    $s = $pdo->prepare(
        "SELECT o.order_id, o.item, o.type, o.quantity, o.unityp, o.done,
                CASE WHEN o.type = 'consommable' THEN c.name_consommable
                     WHEN o.type = 'med' THEN p.description
                     ELSE a.act END AS label
         FROM orders o
         LEFT JOIN acts a ON a.act_id = o.item AND a.type = o.type AND o.type NOT IN ('consommable','med')
         LEFT JOIN consommables c ON c.id = o.item AND o.type = 'consommable'
         LEFT JOIN products p ON p.prod_id = o.item AND o.type = 'med'
         WHERE o.client_id = ? AND o.date = ? AND o.deleted = 0
         ORDER BY o.order_id");
    $s->execute([$patientId, $today]);
    $rows = []; $total = 0.0;
    foreach ($s as $o) {
        $line = (float)$o['unityp'] * max(1, (int)$o['quantity']);
        $total += $line;
        $rows[] = ['label' => (string)($o['label'] ?: ('#' . $o['item'])), 'type' => (string)$o['type'],
                   'quantity' => (int)$o['quantity'], 'amount' => $line];
    }
    return ['count' => count($rows), 'total' => $total, 'rows' => array_slice($rows, 0, 6)];
}, ['count' => 0, 'total' => 0, 'rows' => []]);

/* ---- labs ---------------------------------------------------------------- */
$labs = ov_try(function () use ($pdo, $patientId, $today) {
    $s = $pdo->prepare(
        "SELECT o.item, o.done, a.act, r.pos_neg_result, r.comment
         FROM orders o JOIN acts a ON a.act_id = o.item AND a.type = 'laboratoire'
         LEFT JOIN lab_results r ON r.client_id = o.client_id AND r.exam_id = o.item AND r.date = o.date
         WHERE o.client_id = ? AND o.date = ? AND o.type = 'laboratoire' AND o.deleted = 0
         ORDER BY o.order_id");
    $s->execute([$patientId, $today]);
    $pending = []; $resulted = [];
    foreach ($s as $l) {
        $v = trim((string)($l['pos_neg_result'] ?? ''));
        if ($l['pos_neg_result'] === null && (int)$l['done'] === 0) { $pending[] = (string)$l['act']; continue; }
        $label = $v === '1' ? 'Positive' : ($v === '3' ? 'Negative' : ($v === '2' ? 'See comment' : ($v !== '' ? $v : 'Recorded')));
        $resulted[] = ['test' => (string)$l['act'], 'result' => $label, 'tone' => $v === '1' ? 'bad' : ($v === '3' ? 'ok' : 'info')];
    }
    $e = $pdo->prepare(
        "SELECT r.date, r.pos_neg_result, a.act
         FROM lab_results r JOIN acts a ON a.act_id = r.exam_id AND a.type = 'laboratoire'
         WHERE r.client_id = ? AND r.date < ? ORDER BY r.date DESC LIMIT 4");
    $e->execute([$patientId, $today]);
    $earlier = [];
    foreach ($e as $l) {
        $v = trim((string)$l['pos_neg_result']);
        $earlier[] = ['date' => $l['date'], 'test' => (string)$l['act'],
                      'result' => $v === '1' ? 'Positive' : ($v === '3' ? 'Negative' : ($v === '2' ? 'See comment' : ($v !== '' ? $v : 'Recorded'))),
                      'tone' => $v === '1' ? 'bad' : ($v === '3' ? 'ok' : 'info')];
    }
    return ['pending' => $pending, 'resulted' => $resulted, 'earlier' => $earlier];
}, ['pending' => [], 'resulted' => [], 'earlier' => []]);

json_ok([
    'today'         => $today,
    'client'        => $client,
    'queue'         => $queue,
    'vitals'        => $vitals,
    'consultToday'  => $consultToday,
    'appointments'  => $appointments,
    'consultations' => $consultations,
    'orders'        => $orders,
    'labs'          => $labs,
]);
