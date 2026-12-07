<?php
/* =============================================================================
   /api/clinical.php - what the examination found, for one client
   -----------------------------------------------------------------------------
   GET  ?patient_id=..   -> the stored screening, or nulls, plus `ready` (has
                            migration 011 run?) and `updatedAt`.
   POST {patientId, fields:{...}} -> upsert the keys the request sent.

   Five sections of the form write to this one row - clinical examination,
   focused observations, clinical risk screening, relevant medical history, and
   counseling and referral - each with its own Save button. A save from one must
   not erase another's columns, so only the keys a request actually SENT are
   touched. Within that set the save is whole-block: a key sent BLANK clears its
   column, so a wrong answer can be corrected back to "unknown".

   Saved by a BUTTON, not autosave: a screening answered across several fields
   is one clinical act, and a nurse part-way through must not have half of it
   filed as fact. Same reasoning as vital signs and the obstetric history.

   This deliberately mirrors api/obstetric.php rather than sharing code with it.
   Two endpoints that each read plainly are worth more than one clever one while
   the module is still being extended; if a third arrives, extract then.
   ============================================================================= */
require __DIR__ . '/config.php';

/* form field id => [column, kind]. `kind` decides the length cap, and nothing
   is written that does not appear here.

   The caps match the column widths in migration 011 exactly - see clin_clean().

     pick  VARCHAR(40)   a select's answer
     text  VARCHAR(200)  a single-line input
     note  TEXT          a textarea */
const CLIN_FIELDS = [
    /* Clinical examination */
    'exam-general-condition'   => ['general_condition', 'note'],

    /* Focused observations */
    'exam-heart'               => ['obs_heart',         'pick'],
    'exam-abdomen'             => ['obs_abdomen',       'pick'],
    'exam-lungs'               => ['obs_lungs',         'pick'],
    'exam-breast'              => ['obs_breast',        'pick'],
    'exam-other'               => ['obs_other',         'note'],

    /* Clinical risk screening */
    'risk-heart'               => ['risk_heart',        'pick'],
    'risk-liver'               => ['risk_liver',        'pick'],
    'risk-cancer'              => ['risk_cancer',       'pick'],
    'risk-diabetes'            => ['risk_diabetes',     'pick'],
    'risk-kidney'              => ['risk_kidney',       'pick'],
    'risk-smoking'             => ['risk_smoking',      'pick'],
    'risk-hypertension'        => ['risk_hypertension', 'pick'],

    /* Relevant medical history */
    'mh-drug-allergies'        => ['mh_drug_allergies', 'text'],
    'mh-respiratory'           => ['mh_respiratory',    'text'],
    'mh-diabetes'              => ['mh_diabetes',       'text'],
    'mh-anemia'                => ['mh_anemia',         'text'],
    'mh-heart'                 => ['mh_heart',          'text'],
    'mh-genital'               => ['mh_genital',        'text'],
    'mh-hypertension'          => ['mh_hypertension',   'text'],
    'mh-medication'            => ['mh_medication',     'text'],
    'mh-other'                 => ['mh_other',          'note'],

    /* Counseling and referral */
    'mode-arrive'              => ['mode_arrive',       'text'],
    'mode-return'              => ['mode_return',       'text'],
    'reasons-nomore'           => ['reasons_nomore',    'text'],
    'concerns'                 => ['concerns',          'text'],
    'couns-knowledge'          => ['couns_knowledge',   'text'],
    'informed-by'              => ['informed_by',       'text'],
    'couns-rumors'             => ['couns_rumors',      'note'],
    'couns-referring-facility' => ['couns_referring_facility', 'text'],
];

const CLIN_CAPS = ['pick' => 40, 'text' => 200, 'note' => 2000];

function clin_ready(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'fp_clinical_screening'");
        $st->execute();
        $ok = (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { $ok = false; }
    return $ok;
}

/* A column could be missing if a future migration adds one and has not run.
   Writing it would throw "Unknown column" and take the whole save down,
   including the fields that DO have columns. */
function clin_has_column(string $column): bool {
    static $cache = [];
    if (isset($cache[$column])) return $cache[$column];
    try {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'fp_clinical_screening'
               AND column_name = ?");
        $st->execute([$column]);
        $cache[$column] = (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { $cache[$column] = false; }
    return $cache[$column];
}

/** Normalise one incoming value, or null when it should not be stored. */
function clin_clean(string $kind, $raw) {
    $v = trim((string)$raw);
    /* The selects use "-" as their placeholder option; it is not an answer. */
    if ($v === '' || $v === '-') return null;

    /* REJECT rather than truncate. These are clinical notes: half a sentence
       stored as though it were the whole answer is worse than nothing stored,
       because the reader cannot tell it was cut. The form sets maxlength to the
       same caps, so a nurse is stopped at the boundary and never gets here. */
    $cap = CLIN_CAPS[$kind] ?? 200;
    return (mb_strlen($v) > $cap) ? null : $v;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $pid = (int)($_GET['patient_id'] ?? 0);
    if ($pid <= 0) json_error('patient_id required');

    $out = ['patientId' => $pid, 'ready' => clin_ready(), 'fields' => [], 'updatedAt' => null];
    if (!$out['ready']) json_ok($out);

    $st = db()->prepare('SELECT * FROM fp_clinical_screening WHERE patient_id = ? LIMIT 1');
    $st->execute([$pid]);
    $row = $st->fetch();

    foreach (CLIN_FIELDS as $field => [$col, $kind]) {
        $v = $row[$col] ?? null;
        $out['fields'][$field] = ($v === null || $v === '') ? null : (string)$v;
    }
    $out['updatedAt'] = $row['updated_at'] ?? null;
    $out['exists']    = (bool)$row;
    json_ok($out);
}

if ($method !== 'POST') json_error('Method not allowed', 405);

$b   = request_body();
$pid = (int)($b['patientId'] ?? 0);
if ($pid <= 0) json_error('patientId required');

if (!clin_ready()) {
    json_error('The clinical screening table does not exist yet: run migration 011 '
             . '(db/migrate.php?action=up). Nothing was saved.', 422);
}

/* The client must exist in the host register - this endpoint stores facts ABOUT
   a patient, it does not invent one. */
$st = db()->prepare('SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1');
$st->execute([$pid]);
if (!$st->fetchColumn()) json_error('Unknown patient_id', 404);

$st = db()->prepare('SELECT upid FROM upid_patients WHERE patient_id = ? LIMIT 1');
$st->execute([$pid]);
$upid = $st->fetchColumn() ?: null;

$in = is_array($b['fields'] ?? null) ? $b['fields'] : [];

$touched  = [];
$notReady = [];
foreach (CLIN_FIELDS as $field => $spec) {
    if (!array_key_exists($field, $in)) continue;
    if (!clin_has_column($spec[0])) { $notReady[] = $field; continue; }
    $touched[$field] = $spec;
}
if (!$touched) {
    json_error($notReady
        ? 'Those fields have no column yet: run the pending migrations '
          . '(db/migrate.php?action=up). Nothing was saved.'
        : 'No known fields were sent', 422);
}

$cols = ['patient_id', 'upid', 'updated_by'];
$vals = [$pid, $upid, current_provider_id()];
foreach ($touched as $field => [$col, $kind]) {
    $cols[] = $col;
    $vals[] = clin_clean($kind, $in[$field] ?? '');
}

$place  = implode(',', array_fill(0, count($cols), '?'));
$update = [];
foreach (array_slice($cols, 1) as $c) $update[] = "$c = VALUES($c)";

db()->prepare('INSERT INTO fp_clinical_screening (' . implode(',', $cols) . ') VALUES (' . $place . ')'
            . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $update))
    ->execute($vals);

/* Read back and return what was STORED, not what was sent: the caller shows
   this to the nurse as confirmation, and a value the validator rejected must
   not be echoed as though it had been kept. */
$st = db()->prepare('SELECT * FROM fp_clinical_screening WHERE patient_id = ? LIMIT 1');
$st->execute([$pid]);
$row = $st->fetch() ?: [];

$stored   = [];
$rejected = [];
foreach (CLIN_FIELDS as $field => [$col, $kind]) {
    $v = $row[$col] ?? null;
    $stored[$field] = ($v === null || $v === '') ? null : (string)$v;
    /* Only a field this request sent can have been rejected by it. */
    if (!array_key_exists($field, $touched)) continue;
    $sent = trim((string)($in[$field] ?? ''));
    if ($sent !== '' && $sent !== '-' && $stored[$field] === null) $rejected[] = $field;
}

json_ok([
    'patientId' => $pid,
    'ready'     => true,
    'fields'    => $stored,
    'rejected'  => $rejected,
    'notReady'  => $notReady,
    'updatedAt' => $row['updated_at'] ?? null,
]);
