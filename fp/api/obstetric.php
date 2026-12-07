<?php
/* =============================================================================
   /api/obstetric.php - the reproductive / obstetric context of one client
   -----------------------------------------------------------------------------
   GET  ?patient_id=..   -> the stored history, or nulls, plus `ready` (has
                            migration 008 run?) and `updatedAt`.
   POST {patientId, fields:{...}} -> upsert the whole block.

   Its own endpoint rather than seventeen more keys on clients.php: this is a
   different subject with its own table (fp_obstetric_history), and clients.php
   is already the standing-details / method / partner endpoint.

   The block is saved by a BUTTON, not by autosave. Seventeen fields answered
   together are one clinical act, and a nurse part-way through entering a
   history should not have half of it filed as fact - the same reasoning that
   put a Save button on vital signs.
   ============================================================================= */
require __DIR__ . '/config.php';

/* form field id => [column, kind]. `kind` decides validation, and nothing is
   written that does not appear here. */
const OBS_FIELDS = [
    'obs-gravidity'        => ['gravidity',        'count'],
    'obs-parity'           => ['parity',           'count'],
    'obs-children-alive'   => ['children_alive',   'count'],
    'obs-children-died'    => ['children_died',    'count'],
    'obs-desired-children' => ['desired_children', 'count'],
    'obs-complications'    => ['complications',    'text'],
    'pregnancy-status'     => ['pregnancy_status', 'text'],
    'breastfeeding'        => ['breastfeeding',    'text'],
    'obs-last-delivery'    => ['last_delivery',    'date'],
    /* The Yes/No answer is the fact; the date below is only meaningful when
       it is 'Yes', and the form hides it otherwise (migration 010). */
    'obs-had-abortion'     => ['had_abortion',     'text'],
    'obs-last-abortion'    => ['last_abortion',    'date'],
    'obs-lmp'              => ['lmp',              'date'],
    'regularity'           => ['cycle_regularity', 'text'],
    'obs-birth-spacing'    => ['birth_spacing',    'text'],
    'obs-birth-limitation' => ['birth_limitation', 'text'],
    'obs-desired-method'   => ['desired_method',   'text'],
    'obs-sexual-activity'  => ['sexual_activity',  'text'],
    'obs-sexual-partners'  => ['sexual_partners',  'count'],

    /* Previous family planning use (migration 009) - the same subject and the
       same row, saved from its own section of the form. */
    'prev-util'            => ['prev_utilization', 'text'],
    'prev-method'          => ['prev_method',      'text'],
    'prev-used-by'         => ['prev_used_by',     'text'],
    'prev-duration'        => ['prev_duration',    'text'],
    'prev-stopped'         => ['prev_stopped',     'date'],
    'prev-reason'          => ['prev_reason',      'long'],
];

/* A column may be missing because a later migration has not run: 008 creates
   the table, 009 adds the previous-FP-use columns. Writing one that is absent
   throws "Unknown column" and would take the whole save down, including the
   fields that DO have columns. */
function obs_has_column(string $column): bool {
    static $cache = [];
    if (isset($cache[$column])) return $cache[$column];
    try {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'fp_obstetric_history'
               AND column_name = ?");
        $st->execute([$column]);
        $cache[$column] = (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { $cache[$column] = false; }
    return $cache[$column];
}

function obs_ready(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'fp_obstetric_history'");
        $st->execute();
        $ok = (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { $ok = false; }
    return $ok;
}

/** Normalise one incoming value, or null when it should not be stored. */
function obs_clean(string $kind, $raw) {
    $v = trim((string)$raw);
    /* The selects use "-" as their placeholder option; it is not an answer. */
    if ($v === '' || $v === '-') return null;

    if ($kind === 'count') {
        if (!preg_match('/^\d{1,3}$/', $v)) return null;
        $n = (int)$v;
        /* TINYINT UNSIGNED tops out at 255, and a gravidity past ~50 is a
           mistyped year, not a pregnancy count. Reject rather than truncate:
           silently storing 50 for 1985 would be worse than storing nothing. */
        return ($n >= 0 && $n <= 50) ? $n : null;
    }
    if ($kind === 'date') {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
    if ($kind === 'long') return mb_substr($v, 0, 120);
    return mb_substr($v, 0, 60);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $pid = (int)($_GET['patient_id'] ?? 0);
    if ($pid <= 0) json_error('patient_id required');

    $out = ['patientId' => $pid, 'ready' => obs_ready(), 'fields' => [], 'updatedAt' => null];
    if (!$out['ready']) json_ok($out);

    $st = db()->prepare('SELECT * FROM fp_obstetric_history WHERE patient_id = ? LIMIT 1');
    $st->execute([$pid]);
    $row = $st->fetch();

    foreach (OBS_FIELDS as $field => [$col, $kind]) {
        /* A column added by a later migration simply reads as null. */
        $v = $row[$col] ?? null;
        $out['fields'][$field] = ($v === null || $v === '') ? null : (string)$v;
    }
    $out['prevReady'] = obs_has_column('prev_utilization');
    $out['updatedAt'] = $row['updated_at'] ?? null;
    $out['exists']    = (bool)$row;
    json_ok($out);
}

if ($method !== 'POST') json_error('Method not allowed', 405);

$b   = request_body();
$pid = (int)($b['patientId'] ?? 0);
if ($pid <= 0) json_error('patientId required');

if (!obs_ready()) {
    json_error('The obstetric history table does not exist yet: run migration 008 '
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

/* Which fields this request is responsible for: the keys it actually sent.
   The form has TWO sections writing to this row - the obstetric context and
   previous FP use - each with its own Save button, and a save from one must not
   erase the other's columns.

   Within that set the save is still whole-block: a key that was sent BLANK
   clears its column, so a wrong value can be corrected back to "unknown". Only
   keys that were not sent at all are left untouched. */
$touched = [];
$notReady = [];
foreach (OBS_FIELDS as $field => $spec) {
    if (!array_key_exists($field, $in)) continue;
    if (!obs_has_column($spec[0])) { $notReady[] = $field; continue; }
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
    $vals[] = obs_clean($kind, $in[$field] ?? '');
}

$place  = implode(',', array_fill(0, count($cols), '?'));
$update = [];
foreach (array_slice($cols, 1) as $c) $update[] = "$c = VALUES($c)";

db()->prepare('INSERT INTO fp_obstetric_history (' . implode(',', $cols) . ') VALUES (' . $place . ')'
            . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $update))
    ->execute($vals);

/* Read back and return what was STORED, not what was sent: the caller shows
   this to the nurse as confirmation, and a value the validator rejected must
   not be echoed as though it had been kept. */
$st = db()->prepare('SELECT * FROM fp_obstetric_history WHERE patient_id = ? LIMIT 1');
$st->execute([$pid]);
$row = $st->fetch() ?: [];

$stored = [];
$rejected = [];
foreach (OBS_FIELDS as $field => [$col, $kind]) {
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
    /* Sent, but with nowhere to go yet - the caller says which migration. */
    'notReady'  => $notReady,
    'updatedAt' => $row['updated_at'] ?? null,
]);
