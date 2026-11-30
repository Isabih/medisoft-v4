<?php
/* =============================================================================
   GET /api/vitals-trends.php?patient_id=..
   -----------------------------------------------------------------------------
   Blood-pressure and blood-sugar series for the consultation's "Vitals & Trends"
   charts. Ported from hearts360/api/vitals-trends.php, but FP-native: FP runs
   INSIDE the Medisoft database, so patient_id IS the Medisoft patients.patient_id
   and there is no `patients.medisoft_patient_id` hop and no local `vitals` table.

   Sources (the same ones hearts360 verified live on 2026-09-05):

     BP     `vital_sign` rows, vital_id 11 = Systolic, 12 = Diastolic - the ids
            Medisoft's own app/api/save_vitals.php writes and
            app/api/get_vitals_history.php reads. One point per DATE: a patient
            weighed twice in a day gets the later reading, not two dots.

     SUGAR  `ncds` EAV rows where vitael_id = the `vitael_sign` row labelled BG.
            The id is resolved BY LABEL (13 in the seeded base) so a centre that
            numbered `vitael_sign` differently still charts. Deliberately NOT
            `vital_sign` - vital_id 13 holds no rows here.

   Response (FP envelope: {ok:true, data:{...}}):
     bp:    [{ visit_date, systolic_bp, diastolic_bp }, ...]  newest first
     sugar: [{ visit_date, sugar_level }, ...]                newest first
   The front-end reverses each array to plot oldest -> newest.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

/* Medisoft vital_sign ids - the same map save_vitals.php writes. */
const VT_VITAL_SYSTOLIC  = 11;
const VT_VITAL_DIASTOLIC = 12;

/* Windows the chart captions promise the nurse. */
const VT_BP_MONTHS    = 12;
const VT_SUGAR_MONTHS = 6;
const VT_BP_LIMIT     = 60;
const VT_SUGAR_LIMIT  = 30;

/* Physiologically impossible readings are excluded from the CHART only - they
   are not deleted and no count, cohort or clinical rule changes. One mistyped
   400/30 otherwise flattens the whole trend line into an unreadable stripe. */
function vt_plausible_bp(?float $sys, ?float $dia): bool {
    $okS = $sys === null || ($sys >= 40 && $sys <= 300);
    $okD = $dia === null || ($dia >= 20 && $dia <= 200);
    return ($sys !== null || $dia !== null) && $okS && $okD;
}

function vt_plausible_sugar(?float $v): bool {
    return $v !== null && $v >= 20 && $v <= 1000;
}

function vt_num(mixed $v): ?float {
    if ($v === null || $v === '') return null;
    return is_numeric($v) ? (float)$v : null;
}

/* 'YYYY-MM-DD' out of a DATE or DATETIME, without a timezone round trip. */
function vt_date_only(mixed $v): ?string {
    $s = trim((string)$v);
    if ($s === '' || str_starts_with($s, '0000-00-00')) return null;
    return substr($s, 0, 10);
}

/** True when $table exists in this database. */
function vt_table_exists(PDO $pdo, string $table): bool {
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    $st = $pdo->prepare(
        "SELECT 1 FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1");
    $st->execute([$table]);
    return $cache[$table] = (bool)$st->fetchColumn();
}

/** Column names of $table, lower-cased, as a set. Empty when the table is absent. */
function vt_columns(PDO $pdo, string $table): array {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    $st = $pdo->prepare(
        "SELECT LOWER(column_name) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$table]);
    return $cache[$table] = array_flip($st->fetchAll(PDO::FETCH_COLUMN));
}

/* The ncds attribute id for blood glucose, resolved by its label so a centre
   that numbered `vitael_sign` differently still charts. 13 = 'BG' in the base. */
function vt_bg_vitael_id(PDO $pdo): ?int {
    if (!vt_table_exists($pdo, 'vitael_sign')) return null;
    $cols = vt_columns($pdo, 'vitael_sign');
    if (!isset($cols['id'], $cols['vitael'])) return null;
    try {
        $id = $pdo->query(
            "SELECT id FROM vitael_sign
             WHERE UPPER(TRIM(vitael)) IN ('BG','GLUCOSE','BLOOD GLUCOSE','BLOOD SUGAR','SUGAR')
             ORDER BY id LIMIT 1")->fetchColumn();
        return $id !== false ? (int)$id : 13;
    } catch (Throwable $e) {
        return 13;
    }
}

$patientId = (int)($_GET['patient_id'] ?? 0);
if ($patientId <= 0) json_error('patient_id required');

$pdo = db();
$sources = [];

/* ------------------------------------------------------------------ BP ---- */
$bpByDate = [];
$vsCols = vt_columns($pdo, 'vital_sign');
if (isset($vsCols['patient_id'], $vsCols['vital_id'], $vsCols['value'], $vsCols['date'])) {
    $st = $pdo->prepare(
        "SELECT vs.date AS d,
                MAX(CASE WHEN vs.vital_id = :sys THEN vs.value END) AS systolic_bp,
                MAX(CASE WHEN vs.vital_id = :dia THEN vs.value END) AS diastolic_bp
         FROM vital_sign vs
         WHERE vs.patient_id = :pid
           AND vs.vital_id IN (:sys2, :dia2)
           AND vs.date >= DATE_SUB(CURDATE(), INTERVAL " . VT_BP_MONTHS . " MONTH)
         GROUP BY vs.date
         ORDER BY vs.date DESC");
    $st->execute([
        'pid'  => $patientId,
        'sys'  => VT_VITAL_SYSTOLIC, 'dia'  => VT_VITAL_DIASTOLIC,
        'sys2' => VT_VITAL_SYSTOLIC, 'dia2' => VT_VITAL_DIASTOLIC,
    ]);
    foreach ($st as $r) {
        $d   = vt_date_only($r['d']);
        $sys = vt_num($r['systolic_bp']);
        $dia = vt_num($r['diastolic_bp']);
        if ($d === null || !vt_plausible_bp($sys, $dia)) continue;
        $bpByDate[$d] = ['visit_date' => $d, 'systolic_bp' => $sys, 'diastolic_bp' => $dia];
    }
    $sources['bp_vital_sign'] = count($bpByDate);
}

krsort($bpByDate);
$bp = array_slice(array_values($bpByDate), 0, VT_BP_LIMIT);

/* --------------------------------------------------------------- SUGAR ---- */
$sugarByDate = [];
$bgId = vt_bg_vitael_id($pdo);
$ncdsCols = vt_table_exists($pdo, 'ncds') ? vt_columns($pdo, 'ncds') : [];
if ($bgId && isset($ncdsCols['client_id'], $ncdsCols['vitael_id'], $ncdsCols['value'], $ncdsCols['date'])) {
    $del = isset($ncdsCols['deleted']) ? ' AND n.deleted = 0' : '';
    $st = $pdo->prepare(
        "SELECT n.date AS d, n.value AS sugar_level
         FROM ncds n
         WHERE n.client_id = :pid
           AND n.vitael_id = :bg
           AND n.value IS NOT NULL
           AND n.date >= DATE_SUB(CURDATE(), INTERVAL " . VT_SUGAR_MONTHS . " MONTH)
           $del
         ORDER BY n.date ASC");          /* ASC: the day's last reading wins */
    $st->execute(['pid' => $patientId, 'bg' => $bgId]);
    foreach ($st as $r) {
        $d = vt_date_only($r['d']);
        $v = vt_num($r['sugar_level']);
        if ($d === null || !vt_plausible_sugar($v)) continue;
        $sugarByDate[$d] = ['visit_date' => $d, 'sugar_level' => $v];
    }
    $sources['sugar_ncds'] = count($sugarByDate);
}

krsort($sugarByDate);
$sugar = array_slice(array_values($sugarByDate), 0, VT_SUGAR_LIMIT);

json_ok([
    'bp'    => $bp,
    'sugar' => $sugar,
    'meta'  => [
        'patientId'   => $patientId,
        'bpMonths'    => VT_BP_MONTHS,
        'sugarMonths' => VT_SUGAR_MONTHS,
        'bgVitaelId'  => $bgId,
        'sources'     => $sources,
    ],
]);
