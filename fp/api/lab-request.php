<?php
/* =============================================================================
   /api/lab-request.php - how this visit's lab request was framed
   -----------------------------------------------------------------------------
   GET  ?patient_id=..&date=YYYY-MM-DD  -> the stored priority / sample type /
                                           notes for that visit, plus `ready`.
   POST {patientId, date, fields:{...}} -> upsert that visit's row.

   Keyed by PATIENT AND DATE, not by patient alone. Priority, sample type and a
   note describe ONE request on ONE day; the obstetric and clinical tables hold
   a client's latest known state, and that would be the wrong shape here -
   "Urgent, blood" from March is not a fact about her today.

   What this endpoint is NOT
   -------------------------
   It does not tell the laboratory anything. A lab request in Medisoft is a row
   in `orders` (type='laboratoire'), and that table has no column for a note, a
   priority or a sample type - db/check-lab-request.php prints the real schema.
   Attaching them would mean altering a host table and the host's lab screens,
   which this module does not do. These three answers are part of the FP
   record: stored, shown back, and carried with the visit.
   ============================================================================= */
require __DIR__ . '/config.php';

/* form field id => [column, cap]. Caps match migration 012 exactly, so nothing
   is ever silently shortened. */
const LABREQ_FIELDS = [
    'lab-priority'    => ['priority',    20],
    'lab-sample-type' => ['sample_type', 20],
    'lab-notes'       => ['notes',       255],
];

function labreq_ready(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'fp_lab_requests'");
        $st->execute();
        $ok = (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { $ok = false; }
    return $ok;
}

/** A consultation date, or '' when it is not one. */
function labreq_date($raw): string {
    $v = trim((string)$raw);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
}

/** Normalise one incoming value, or null when it should not be stored. */
function labreq_clean(int $cap, $raw) {
    $v = trim((string)$raw);
    if ($v === '' || $v === '-') return null;
    /* Reject rather than truncate: half a note for the bench is worse than no
       note, because the reader cannot tell it was cut. The form's maxlength
       stops a nurse at the same boundary. */
    return (mb_strlen($v) > $cap) ? null : $v;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $pid  = (int)($_GET['patient_id'] ?? 0);
    $date = labreq_date($_GET['date'] ?? '');
    if ($pid <= 0) json_error('patient_id required');
    if ($date === '') json_error('date (YYYY-MM-DD) required');

    $out = ['patientId' => $pid, 'date' => $date, 'ready' => labreq_ready(),
            'fields' => [], 'updatedAt' => null];
    if (!$out['ready']) json_ok($out);

    $st = db()->prepare('SELECT * FROM fp_lab_requests WHERE patient_id = ? AND visit_date = ? LIMIT 1');
    $st->execute([$pid, $date]);
    $row = $st->fetch();

    foreach (LABREQ_FIELDS as $field => [$col, $cap]) {
        $v = $row[$col] ?? null;
        $out['fields'][$field] = ($v === null || $v === '') ? null : (string)$v;
    }
    $out['updatedAt'] = $row['updated_at'] ?? null;
    $out['exists']    = (bool)$row;
    json_ok($out);
}

if ($method !== 'POST') json_error('Method not allowed', 405);

$b    = request_body();
$pid  = (int)($b['patientId'] ?? 0);
$date = labreq_date($b['date'] ?? '');
if ($pid <= 0)     json_error('patientId required');
if ($date === '')  json_error('A consultation date is required before the lab request can be saved.', 422);

if (!labreq_ready()) {
    json_error('The lab request table does not exist yet: run migration 012 '
             . '(db/migrate.php?action=up). Nothing was saved.', 422);
}

$st = db()->prepare('SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1');
$st->execute([$pid]);
if (!$st->fetchColumn()) json_error('Unknown patient_id', 404);

$st = db()->prepare('SELECT upid FROM upid_patients WHERE patient_id = ? LIMIT 1');
$st->execute([$pid]);
$upid = $st->fetchColumn() ?: null;

$in = is_array($b['fields'] ?? null) ? $b['fields'] : [];

/* Only the keys this request sent. One section owns all three today, but the
   rule is the same one the shared-row endpoints use and costs nothing. */
$touched = [];
foreach (LABREQ_FIELDS as $field => $spec) {
    if (array_key_exists($field, $in)) $touched[$field] = $spec;
}
if (!$touched) json_error('No known fields were sent', 422);

$cols = ['patient_id', 'upid', 'visit_date', 'updated_by'];
$vals = [$pid, $upid, $date, current_provider_id()];
foreach ($touched as $field => [$col, $cap]) {
    $cols[] = $col;
    $vals[] = labreq_clean($cap, $in[$field] ?? '');
}

$place  = implode(',', array_fill(0, count($cols), '?'));
$update = [];
foreach ($cols as $c) {
    /* patient_id and visit_date ARE the key - never rewrite them. */
    if ($c === 'patient_id' || $c === 'visit_date') continue;
    $update[] = "$c = VALUES($c)";
}

db()->prepare('INSERT INTO fp_lab_requests (' . implode(',', $cols) . ') VALUES (' . $place . ')'
            . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $update))
    ->execute($vals);

/* Read back and return what was STORED, not what was sent. */
$st = db()->prepare('SELECT * FROM fp_lab_requests WHERE patient_id = ? AND visit_date = ? LIMIT 1');
$st->execute([$pid, $date]);
$row = $st->fetch() ?: [];

$stored   = [];
$rejected = [];
foreach (LABREQ_FIELDS as $field => [$col, $cap]) {
    $v = $row[$col] ?? null;
    $stored[$field] = ($v === null || $v === '') ? null : (string)$v;
    if (!array_key_exists($field, $touched)) continue;
    $sent = trim((string)($in[$field] ?? ''));
    if ($sent !== '' && $sent !== '-' && $stored[$field] === null) $rejected[] = $field;
}

json_ok([
    'patientId' => $pid,
    'date'      => $date,
    'ready'     => true,
    'fields'    => $stored,
    'rejected'  => $rejected,
    'notReady'  => [],
    'updatedAt' => $row['updated_at'] ?? null,
]);
