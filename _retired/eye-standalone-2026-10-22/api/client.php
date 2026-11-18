<?php
/* =============================================================================
   GET /api/client.php?patient_id=..[&date=YYYY-MM-DD]
   -----------------------------------------------------------------------------
   The client header of the consultation, all read only from Medisoft:
     client      names, sex, age, phone, UPID, insurance, whether the client is in today's Eye-care queue
     triage      the vital signs the triage nurse recorded that day (vital_sign), or null
     diagnoses   what the Medisoft consultation recorded for that day (diag_client), or null if unreadable
   Diagnoses, medicines, consumables, outcome and the bill stay in the Medisoft consultation
   (opd/opd-adult.php?service=3), which this module links to; it never writes them.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$pid = (int)($_GET['patient_id'] ?? 0);
if ($pid <= 0) json_error('patient_id required');
$date = date_param('date', date('Y-m-d'));
$pdo = db();

$st = $pdo->prepare(
    "SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary, p.age AS raw_age, p.sex AS raw_sex,
            p.tel AS contact, up.upid AS upid,
            COALESCE(i.insurance, d.insurance) AS insurance_name, ip.categorie, ip.percentage
     FROM patients p
     LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
     LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
     LEFT JOIN insurances i ON i.id = ip.insu_id
     LEFT JOIN insurances d ON d.id = p.insurance_id
     WHERE p.patient_id = ? LIMIT 1");
$st->execute([$pid]);
$p = $st->fetch();
if (!$p) json_error("Patient $pid not found in the register", 404);

$insurance = trim((string)($p['insurance_name'] ?? ''));
if ($insurance !== '') {
    if (!empty($p['categorie']) && (int)$p['categorie'] > 0) $insurance .= ' (cat ' . (int)$p['categorie'] . ')';
    elseif (!empty($p['percentage']) && (float)$p['percentage'] > 0) $insurance .= ' (' . rtrim(rtrim(number_format((float)$p['percentage'], 2, '.', ''), '0'), '.') . '%)';
}

$q = $pdo->prepare("SELECT 1 FROM clientts WHERE client_id = ? AND service_id = ? AND `date` = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1");
$q->execute([$pid, EYE_SERVICE_ID, $date]);

/* Triage vitals: the same vital_id map as fp/api/vitals.php (app/api/save_vitals.php is the source). */
$triage = null;
try {
    $v = $pdo->prepare("SELECT vital_id, value FROM vital_sign WHERE patient_id = ? AND date = ? ORDER BY created_at ASC");
    $v->execute([$pid, $date]);
    $by = [];
    foreach ($v as $r) $by[(int)$r['vital_id']] = (float)$r['value'];
    if ($by) {
        $triage = ['weight' => $by[3] ?? null, 'height' => $by[2] ?? null, 'bpSys' => $by[11] ?? null, 'bpDia' => $by[12] ?? null,
                   'temp' => $by[29] ?? null, 'pulse' => $by[30] ?? null, 'spo2' => $by[20] ?? null];
    }
} catch (Throwable $e) { $triage = null; }

$diagnoses = null;
try {
    $d = $pdo->prepare(
        "SELECT dg.english AS name FROM diag_client dc JOIN diags dg ON dg.id = dc.diag_id
         WHERE dc.client_id = ? AND dc.date = ? AND (dc.deleted IS NULL OR dc.deleted = 0) ORDER BY dc.id");
    $d->execute([$pid, $date]);
    $diagnoses = array_map(fn($r) => (string)$r['name'], $d->fetchAll());
} catch (Throwable $e) { $diagnoses = null; }

json_ok([
    'client' => [
        'patientId' => (int)$p['patient_id'],
        'upid'      => $p['upid'] ?: ('PID-' . $p['patient_id']),
        'name'      => patient_name($p),
        'sex'       => map_sex($p['raw_sex']),
        'age'       => age_int($p['raw_age']),
        'phone'     => $p['contact'],
        'insurance' => $insurance !== '' ? $insurance : null,
        'queued'    => (bool)$q->fetchColumn(),
    ],
    'date'      => $date,
    'triage'    => $triage,
    'diagnoses' => $diagnoses,
]);
