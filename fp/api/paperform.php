<?php
/* =============================================================================
   GET /api/paperform.php?id=<fp_consultations.id>        (saved consultation)
   GET /api/paperform.php?patient_id=<n> | ?upid=<..>      (client + context only,
                                                            the page supplies
                                                            the live answers)
   -----------------------------------------------------------------------------
   Everything needed to print the MoH "Consultation Form for Family Planning"
   for one client: facility header, client identification (residence resolved
   through the host's districts_client / sectors_client / cells_client /
   villages lookups), the saved consultation (form_data fields, eligibility
   answers, repeater rows, lab results), the provider (users.fullname / post),
   and every follow-up visit of the client for section 11. Read-only.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

/* Facility header. Leave these empty and the form fills itself from the host's
   own `address` row (address_id = 1) - the same row the cashier invoice header
   uses, so the printed FP form and the printed invoice always agree:
       address.province  -> Province
       address.hospital  -> District Hospital   (falls back to reference_hospital.name)
       address.hc        -> Health facility
   Set a value here only to override what the host holds. */
const FP_FORM_FACILITY = [
    'province'         => '',
    'districtHospital' => '',
    'healthFacility'   => '',
];

$pdo = db();
function pf_try(callable $fn, mixed $fallback) { try { return $fn(); } catch (Throwable $e) { return $fallback; } }

/* ---- resolve the consultation / patient -------------------------------- */
$consId = (int)($_GET['id'] ?? 0);
$patientId = (int)($_GET['patient_id'] ?? 0);
$upid = trim((string)($_GET['upid'] ?? ''));
$cons = null;

if ($consId > 0) {
    $st = $pdo->prepare("SELECT * FROM fp_consultations WHERE id = ? LIMIT 1");
    $st->execute([$consId]);
    $cons = $st->fetch();
    if (!$cons) json_error('Consultation not found', 404);
    $patientId = (int)$cons['patient_id'];
}
if ($patientId <= 0 && $upid !== '') {
    if (preg_match('/^PID-(\d+)$/', $upid, $m)) $patientId = (int)$m[1];
    else {
        $st = $pdo->prepare("SELECT patient_id FROM upid_patients WHERE upid = ? LIMIT 1");
        $st->execute([$upid]);
        $patientId = (int)($st->fetchColumn() ?: 0);
    }
}
if ($patientId <= 0) json_error('id, patient_id or upid required');

/* ---- client -------------------------------------------------------------- */
$st = $pdo->prepare(
    "SELECT p.*, up.upid AS upid_code,
            e.current_method, e.current_method_label, e.status AS enr_status, e.enrolled_date,
            e.education_level, e.profession, e.marital_status AS enr_marital, e.catchment_area
     FROM patients p
     LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
     LEFT JOIN fp_enrollments e ON e.patient_id = p.patient_id
     WHERE p.patient_id = ? LIMIT 1");
$st->execute([$patientId]);
$p = $st->fetch();
if (!$p) json_error('Patient not found', 404);

$lookup = function (string $sql, $arg) use ($pdo) {
    return pf_try(function () use ($pdo, $sql, $arg) {
        if ($arg === null || $arg === '' || (int)$arg === 0) return null;
        $s = $pdo->prepare($sql); $s->execute([(int)$arg]);
        $v = $s->fetchColumn();
        return $v !== false ? trim((string)$v) : null;
    }, null);
};
$district = $lookup("SELECT district FROM districts_client WHERE district_id = ? LIMIT 1", $p['district'] ?? null);
$province = $lookup("SELECT pr.province FROM districts_client d JOIN provinces pr ON pr.province_id = d.province_id WHERE d.district_id = ? LIMIT 1", $p['district'] ?? null);
$sector   = $lookup("SELECT sector FROM sectors_client WHERE sector_id = ? LIMIT 1", $p['sector'] ?? null);
$cell     = $lookup("SELECT cell FROM cells_client WHERE cell_id = ? LIMIT 1", $p['cellule'] ?? null);
$village  = $lookup("SELECT village FROM villages WHERE village_id = ? LIMIT 1", $p['village'] ?? null);
$insurance = pf_try(fn() => fp_insurance_label(fp_insurance_for_patient($pdo, $patientId)), null);

$rawAge = trim((string)($p['age'] ?? ''));
$birthDate = null;
if ($rawAge !== '' && !ctype_digit($rawAge) && ($ts = strtotime($rawAge)) !== false) $birthDate = date('Y-m-d', $ts);

$client = [
    'patientId'  => (int)$p['patient_id'],
    'upid'       => $p['upid_code'] ?: null,
    'name'       => patient_name($p),
    'sex'        => map_sex($p['sex']),
    'age'        => age_int($p['age']),
    'birthDate'  => $birthDate,
    'phone'      => $p['tel'] ?: null,
    'insurance'  => $insurance,
    'residence'  => ['province' => $province, 'district' => $district, 'sector' => $sector, 'cell' => $cell, 'village' => $village,
                     'address' => trim((string)($p['department_aff'] ?? '')) ?: null],
    'educationLevel' => $p['education_level'] ?: null,
    'profession'     => $p['profession'] ?: null,
    'maritalStatus'  => $p['enr_marital'] ?: null,
    'catchment'      => $p['catchment_area'] ?: null,
    'method'         => $p['current_method'] ?: null,
    'methodLabel'    => $p['current_method_label'] ?: null,
    'enrolled'       => $p['enrolled_date'] ?: null,
];

/* ---- facility ------------------------------------------------------------ */
$facility = FP_FORM_FACILITY;
$addr = pf_try(fn() => $pdo->query("SELECT province, district, hospital, hc FROM address WHERE address_id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC), null) ?: [];
if ($facility['province'] === '')         $facility['province'] = trim((string)($addr['province'] ?? ''));
if ($facility['healthFacility'] === '')   $facility['healthFacility'] = trim((string)($addr['hc'] ?? ''));
if ($facility['districtHospital'] === '') $facility['districtHospital'] = trim((string)($addr['hospital'] ?? ''));
if ($facility['districtHospital'] === '') {
    /* older installs keep only the referral hospital */
    $facility['districtHospital'] = pf_try(fn() => trim((string)$pdo->query("SELECT name FROM reference_hospital LIMIT 1")->fetchColumn()), '') ?: '';
}
$facility['district'] = trim((string)($addr['district'] ?? ''));

/* ---- provider (session, or the consultation's provider) ------------------ */
$providerId = $cons ? (int)($cons['provider_id'] ?? 0) : (int)(current_provider_id() ?? 0);
$provider = pf_try(function () use ($pdo, $providerId) {
    if ($providerId <= 0) return null;
    $s = $pdo->prepare("SELECT id, fullname, post, education_level FROM users WHERE id = ? LIMIT 1");
    $s->execute([$providerId]);
    $u = $s->fetch();
    return $u ? ['id' => (int)$u['id'], 'name' => (string)$u['fullname'], 'post' => (string)($u['post'] ?? ''),
                 'qualification' => (string)($u['education_level'] ?: $u['post'] ?: '')] : null;
}, null);
/* No users row: the open page is attributed to the signed-in user; a saved
   consultation without a provider stays blank rather than naming whoever
   prints it. */
if (!$provider) {
    $provider = $cons
        ? ['id' => null, 'name' => '', 'post' => '', 'qualification' => '']
        : ['id' => $providerId ?: null, 'name' => current_provider_name() ?: '', 'post' => (string)($_SESSION['post'] ?? ''), 'qualification' => (string)($_SESSION['post'] ?? '')];
}

/* ---- saved consultation -------------------------------------------------- */
$consultation = null;
if ($cons) {
    $fields = json_decode((string)$cons['form_data'], true) ?: [];
    $elig = [];
    $s = $pdo->prepare("SELECT criterion_code, answer FROM fp_consultation_eligibility WHERE consultation_id = ?");
    $s->execute([$consId]);
    foreach ($s as $r) $elig[$r['criterion_code']] = $r['answer'];
    $rows = [];
    $s = $pdo->prepare("SELECT row_type, row_data FROM fp_consultation_rows WHERE consultation_id = ? ORDER BY id");
    $s->execute([$consId]);
    foreach ($s as $r) $rows[$r['row_type']][] = json_decode((string)$r['row_data'], true);
    $consultation = [
        'id'             => (int)$cons['id'],
        'date'           => $cons['consult_date'],
        'type'           => $cons['consult_type'],
        'pathway'        => $cons['pathway'],
        'chosenMethod'   => $cons['chosen_method'],
        'methodOffered'  => $cons['method_offered'],
        'methodInitDate' => $cons['method_init_date'],
        'firstApptDate'  => $cons['first_appt_date'],
        'cautionNote'    => $cons['caution_note'],
        'bmi'            => $cons['bmi'], 'bpSys' => $cons['bp_sys'], 'bpDia' => $cons['bp_dia'],
        'status'         => $cons['status'],
        'fields'         => $fields,
        'eligibility'    => $elig,
        'rows'           => $rows,
    ];
}

/* ---- lab results of that day (from the host) for section 9 --------------- */
$labDate = $cons ? $cons['consult_date'] : date('Y-m-d');
$labs = pf_try(function () use ($pdo, $patientId, $labDate) {
    $s = $pdo->prepare(
        "SELECT o.date, a.act, r.pos_neg_result, r.comment
         FROM orders o JOIN acts a ON a.act_id = o.item AND a.type = 'laboratoire'
         LEFT JOIN lab_results r ON r.client_id = o.client_id AND r.exam_id = o.item AND r.date = o.date
         WHERE o.client_id = ? AND o.date = ? AND o.type = 'laboratoire' AND o.deleted = 0 ORDER BY o.order_id");
    $s->execute([$patientId, $labDate]);
    $out = [];
    foreach ($s as $l) {
        $v = trim((string)($l['pos_neg_result'] ?? '')); $c = trim((string)($l['comment'] ?? ''));
        if ($l['pos_neg_result'] === null) $res = '';
        elseif ($v === '1') $res = 'Positive'; elseif ($v === '3') $res = 'Negative';
        elseif ($v === '2') $res = $c !== '' ? $c : 'See comment'; else $res = $v !== '' ? $v : ($c ?: 'Recorded');
        $out[] = ['date' => $l['date'], 'exam' => (string)$l['act'], 'result' => $res];
    }
    return $out;
}, []);

/* ---- follow-up visits (section 11) - all of them for the client ---------- */
$followups = pf_try(function () use ($pdo, $patientId) {
    $s = $pdo->prepare(
        "SELECT f.visit_date, f.practitioner, f.weight_kg, f.bp_sys, f.bp_dia, f.gyn_exam, f.observations,
                f.method_provided, f.next_appt
         FROM fp_followups f WHERE f.patient_id = ? ORDER BY f.visit_date, f.id");
    $s->execute([$patientId]);
    $out = [];
    foreach ($s as $f) $out[] = [
        'date' => $f['visit_date'], 'practitioner' => (string)($f['practitioner'] ?? ''),
        'weight' => $f['weight_kg'] !== null ? (float)$f['weight_kg'] : null,
        'bp' => ($f['bp_sys'] && $f['bp_dia']) ? $f['bp_sys'] . '/' . $f['bp_dia'] : '',
        'gyn' => (string)($f['gyn_exam'] ?? ''), 'observations' => (string)($f['observations'] ?? ''),
        'method' => (string)($f['method_provided'] ?? ''), 'next' => $f['next_appt'],
    ];
    return $out;
}, []);

json_ok([
    'facility'     => $facility,
    'client'       => $client,
    'provider'     => $provider,
    'consultation' => $consultation,
    'labs'         => $labs,
    'followups'    => $followups,
    'printedAt'    => date('Y-m-d H:i'),
]);
