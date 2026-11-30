<?php
/* =============================================================================
   /api/followup-visit.php - one follow-up visit, saved when it is recorded
   -----------------------------------------------------------------------------
   GET  ?patient_id=..            -> this client's follow-up visits, newest first
   POST {patientId, id?, fields:{...}}
        -> insert a visit and return its id, or update the one `id` names.

   WHY THIS ENDPOINT EXISTS
   ------------------------
   "Save follow-up" used to add a ROW OF TEXT to a table and nothing else. The
   database saw it only when "Complete Consultation" was pressed, and saw it by
   re-parsing that text: weight scraped out of "62 kg", blood pressure out of
   "120/80", the whole gynaecological exam flattened into one string. Nine of
   the modal's twenty-one fields had no column to land in at all, so they were
   not even in the text. db/check-followups.php found fp_followups EMPTY.

   A follow-up visit is a complete clinical act - it has its own date, its own
   examination and its own conclusion. It is saved when the nurse saves it, not
   when some later step happens to succeed.

   THE CONSULTATION LINK
   ---------------------
   consultation_id stays nullable and is filled in later: api/consultations.php
   receives the row's id in the payload and UPDATES that row rather than
   inserting a second copy. A follow-up recorded in a consultation that is never
   completed simply keeps a null consultation_id - which is the truth.
   ============================================================================= */
require __DIR__ . '/config.php';

/* form field id => [column, kind]. `kind` decides validation; nothing is
   written that does not appear here. Caps match migration 014 exactly. */
const FU_FIELDS = [
    'fu-visit-date'     => ['visit_date',        'date'],
    'fua-visit-type'    => ['visit_type',        'text40'],
    'fu-prac-name'      => ['practitioner',      'text120'],
    'fua-practitioner'  => ['practitioner_code', 'text60'],
    'fua-complaints'    => ['complaints',        'long'],

    'fu-weight'         => ['weight_kg',         'decimal'],
    'fu-bp-sys'         => ['bp_sys',            'int'],
    'fu-bp-dia'         => ['bp_dia',            'int'],
    'fua-liver'         => ['exam_liver',        'text20'],
    'fua-breasts'       => ['exam_breasts',      'text20'],
    'fua-legs'          => ['exam_legs',         'text20'],

    'fu-vulva'          => ['gyn_vulva',         'text20'],
    'fu-cervical'       => ['gyn_cervical',      'text20'],
    'fu-uterus'         => ['gyn_uterus',        'text20'],
    'fu-gyn-others'     => ['gyn_others',        'text160'],

    'fu-observations'   => ['observations',      'long'],
    'fua-conclusion'    => ['conclusion',        'text60'],
    'fua-prev-method'   => ['previous_method',   'text80'],
    'fu-method-prov'    => ['method_provided',   'text80'],
    'fua-method-period' => ['method_period',     'text40'],
    'fu-next-appt'      => ['next_appt',         'date'],
];

function fu_ready(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'fp_followups'
               AND column_name = 'conclusion'");
        $st->execute();
        $ok = (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { $ok = false; }
    return $ok;
}

/** Normalise one value, or null when it should not be stored. */
function fu_clean(string $kind, $raw) {
    $v = trim((string)$raw);
    /* "-" is the selects' placeholder, not an answer. */
    if ($v === '' || $v === '-') return null;

    if ($kind === 'date')    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    if ($kind === 'int') {
        if (!preg_match('/^\d{1,3}$/', $v)) return null;
        $n = (int)$v;
        /* A systolic of 400 is a typo, not a reading. Reject rather than store. */
        return ($n >= 20 && $n <= 300) ? $n : null;
    }
    if ($kind === 'decimal') {
        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $v)) return null;
        $f = (float)$v;
        return ($f > 0 && $f < 400) ? $f : null;
    }
    if ($kind === 'long')   return mb_substr($v, 0, 2000);
    $cap = (int)filter_var($kind, FILTER_SANITIZE_NUMBER_INT);
    return mb_substr($v, 0, $cap > 0 ? $cap : 60);
}

/* The human-readable summary the register and the printed form already show.
   Built here, from the answers, rather than parsed back out of a table cell. */
function fu_gyn_summary(array $stored): ?string {
    $parts = [];
    foreach (['gyn_vulva' => 'Vulva', 'gyn_cervical' => 'Cervical', 'gyn_uterus' => 'Uterus'] as $col => $label) {
        if (!empty($stored[$col])) $parts[] = $label . ': ' . $stored[$col];
    }
    if (!empty($stored['gyn_others'])) $parts[] = $stored['gyn_others'];
    return $parts ? mb_substr(implode(' · ', $parts), 0, 255) : null;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $pid = (int)($_GET['patient_id'] ?? 0);
    if ($pid <= 0) json_error('patient_id required');

    $out = ['patientId' => $pid, 'ready' => fu_ready(), 'visits' => []];
    if (!$out['ready']) json_ok($out);

    $st = db()->prepare(
        'SELECT * FROM fp_followups WHERE patient_id = ? ORDER BY visit_date DESC, id DESC LIMIT 50');
    $st->execute([$pid]);
    foreach ($st->fetchAll() as $row) {
        $fields = [];
        foreach (FU_FIELDS as $field => [$col, $kind]) {
            $v = $row[$col] ?? null;
            $fields[$field] = ($v === null || $v === '') ? null : (string)$v;
        }
        $out['visits'][] = [
            'id'             => (int)$row['id'],
            'consultationId' => $row['consultation_id'] !== null ? (int)$row['consultation_id'] : null,
            'fields'         => $fields,
        ];
    }
    json_ok($out);
}

if ($method !== 'POST') json_error('Method not allowed', 405);

$b   = request_body();
$pid = (int)($b['patientId'] ?? 0);
$id  = isset($b['id']) ? (int)$b['id'] : 0;
if ($pid <= 0) json_error('patientId required');

if (!fu_ready()) {
    json_error('The follow-up visit columns do not exist yet: run migration 014 '
             . '(db/migrate.php?action=up). Nothing was saved.', 422);
}

$st = db()->prepare('SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1');
$st->execute([$pid]);
if (!$st->fetchColumn()) json_error('Unknown patient_id', 404);

$st = db()->prepare('SELECT upid FROM upid_patients WHERE patient_id = ? LIMIT 1');
$st->execute([$pid]);
$upid = $st->fetchColumn() ?: null;

$in = is_array($b['fields'] ?? null) ? $b['fields'] : [];

$stored = [];
$rejected = [];
foreach (FU_FIELDS as $field => [$col, $kind]) {
    $val = fu_clean($kind, $in[$field] ?? '');
    $stored[$col] = $val;
    $sent = trim((string)($in[$field] ?? ''));
    if ($sent !== '' && $sent !== '-' && $val === null) $rejected[] = $field;
}

/* visit_date is NOT NULL on this table and is the one thing a visit cannot be
   without - a visit with no date cannot be placed in the client's history. */
if ($stored['visit_date'] === null) {
    json_error('A visiting date is required before the follow-up can be saved.', 422);
}

$stored['gyn_exam'] = fu_gyn_summary($stored);

$cols = array_keys($stored);
$vals = array_values($stored);

$pdo = db();
if ($id > 0) {
    /* Only ever update THIS client's row - an id from elsewhere must not be a
       way to write into another patient's record. */
    $chk = $pdo->prepare('SELECT id FROM fp_followups WHERE id = ? AND patient_id = ? LIMIT 1');
    $chk->execute([$id, $pid]);
    if (!$chk->fetchColumn()) json_error('That follow-up visit does not belong to this client', 404);

    $set = implode(', ', array_map(fn($c) => "$c = ?", $cols));
    $pdo->prepare("UPDATE fp_followups SET $set, upid = ?, created_by = COALESCE(created_by, ?) WHERE id = ?")
        ->execute(array_merge($vals, [$upid, current_provider_id(), $id]));
} else {
    $cols[] = 'patient_id'; $vals[] = $pid;
    $cols[] = 'upid';       $vals[] = $upid;
    $cols[] = 'created_by'; $vals[] = current_provider_id();
    $place = implode(',', array_fill(0, count($cols), '?'));
    $pdo->prepare('INSERT INTO fp_followups (' . implode(',', $cols) . ') VALUES (' . $place . ')')
        ->execute($vals);
    $id = (int)$pdo->lastInsertId();
}

/* Read back and return what was STORED, not what was sent. */
$st = $pdo->prepare('SELECT * FROM fp_followups WHERE id = ? LIMIT 1');
$st->execute([$id]);
$row = $st->fetch() ?: [];

$out = [];
foreach (FU_FIELDS as $field => [$col, $kind]) {
    $v = $row[$col] ?? null;
    $out[$field] = ($v === null || $v === '') ? null : (string)$v;
}

json_ok([
    'id'        => $id,
    'patientId' => $pid,
    'ready'     => true,
    'fields'    => $out,
    'gynExam'   => $row['gyn_exam'] ?? null,
    /* Sent, but refused by the validator - never reported as a clean save. */
    'rejected'  => $rejected,
    'updatedAt' => $row['updated_at'] ?? null,
]);
