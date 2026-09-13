<?php
/* =============================================================================
   /api/unfinished.php - consultations that were started and never completed
   -----------------------------------------------------------------------------
   GET ?limit=..  -> clients with FP work saved against them and no completed
                     consultation since that work was saved.

   WHY THIS EXISTS
   ---------------
   Almost everything in the consultation form is now filed the moment it is
   answered - standing details, the method, partner details, the obstetric
   history, the clinical screening, the WHO MEC matrix, the lab request framing,
   the method plan, follow-up visits. That was the point: a closed tab no longer
   loses a morning's work.

   But it creates a set nobody could see. A client whose consultation was
   started and abandoned now HAS a record - and she is invisible, because every
   list of the FP register deliberately excludes her. `fp_enrollments` rows with
   enrolled_date IS NULL are details-only rows and are filtered out of the
   register on purpose (claude/fp-details-only-enrollment.md), or picking a
   dropdown would inflate the active-client count. The note in that document
   said the orphan count was "worth knowing either way". This is that list.

   WHAT COUNTS AS UNFINISHED
   -------------------------
   There is saved work for the client, and no COMPLETED consultation at or after
   the moment that work was last touched. If she has been completed since, the
   work is finished and she is not here. Six places hold started work, and each
   is gated on its table existing - a centre part-way through the migrations is
   still a working installation.

   This is deliberately NOT part of clients.php. That endpoint is the register,
   and the register must keep excluding these rows; answering both questions
   from one query is how the leak this module already fixed would come back.
   ============================================================================= */
require __DIR__ . '/config.php';

function un_table_exists(string $table): bool {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?");
        $st->execute([$table]);
        $cache[$table] = (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { $cache[$table] = false; }
    return $cache[$table];
}

/* table => [label shown to the nurse, extra WHERE]. The label is what the list
   shows as "what was started", so it is phrased as the section the nurse
   recognises, not as the table name. */
const UN_SOURCES = [
    'fp_enrollments'         => ['Client details / method', 'enrolled_date IS NULL'],
    'fp_obstetric_history'   => ['Obstetric history',       ''],
    'fp_clinical_screening'  => ['Clinical screening',      ''],
    'fp_eligibility_working' => ['Eligibility matrix',      ''],
    'fp_lab_requests'        => ['Lab request',             ''],
    'fp_followups'           => ['Follow-up visit',         'consultation_id IS NULL'],
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET') json_error('Method not allowed', 405);

$limit = min(200, max(1, (int)($_GET['limit'] ?? 100)));

/* ---- 1. every scrap of started work, with when it was last touched -------- */
$parts = [];    /* patient_id => [label => last_at] */
$missing = [];
foreach (UN_SOURCES as $table => [$label, $extra]) {
    if (!un_table_exists($table)) { $missing[] = $table; continue; }
    $sql = "SELECT patient_id, MAX(updated_at) AS last_at FROM $table";
    if ($extra !== '') $sql .= " WHERE $extra";
    $sql .= ' GROUP BY patient_id';
    try {
        foreach (db()->query($sql)->fetchAll() as $r) {
            $pid = (int)$r['patient_id'];
            if ($pid <= 0) continue;
            $parts[$pid][$label] = (string)$r['last_at'];
        }
    } catch (Throwable $e) { $missing[] = $table; }
}

if (!$parts) {
    json_ok(['clients' => [], 'count' => 0, 'tablesMissing' => array_values(array_unique($missing))]);
}

/* ---- 2. when each of them was last COMPLETED ----------------------------- */
$ids = array_keys($parts);
$in  = implode(',', array_fill(0, count($ids), '?'));
$done = [];
try {
    $st = db()->prepare(
        "SELECT patient_id, MAX(COALESCE(completed_at, created_at)) AS done_at
           FROM fp_consultations
          WHERE status = 'completed' AND patient_id IN ($in)
          GROUP BY patient_id");
    $st->execute($ids);
    foreach ($st->fetchAll() as $r) $done[(int)$r['patient_id']] = (string)$r['done_at'];
} catch (Throwable $e) { /* no completions readable - everything stays unfinished */ }

/* ---- 3. keep only the work that no completion has caught up with --------- */
$open = [];
foreach ($parts as $pid => $bits) {
    $last = max(array_values($bits));
    /* Completed at or after the last edit: the work went into that consultation
       and there is nothing to go back to. */
    if (isset($done[$pid]) && $done[$pid] >= $last) continue;
    /* Only the pieces that are themselves newer than the last completion - so a
       client seen twice shows what is open NOW, not what she finished in June. */
    $since = $done[$pid] ?? '';
    $shown = [];
    foreach ($bits as $label => $at) if ($at > $since) $shown[] = $label;
    $open[$pid] = ['last' => $last, 'parts' => $shown];
}

if (!$open) {
    json_ok(['clients' => [], 'count' => 0, 'tablesMissing' => array_values(array_unique($missing))]);
}

/* ---- 4. who they are ----------------------------------------------------- */
$ids = array_keys($open);
$in  = implode(',', array_fill(0, count($ids), '?'));
$st = db()->prepare(
    "SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary,
            p.age AS raw_age, p.sex AS raw_sex, p.tel,
            up.upid
       FROM patients p
       LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
      WHERE p.patient_id IN ($in)");
$st->execute($ids);

$out = [];
foreach ($st->fetchAll() as $r) {
    $pid = (int)$r['patient_id'];
    $o = $open[$pid];
    $out[] = [
        'patientId'    => $pid,
        'id'           => $r['upid'] ?: ('PID-' . $pid),
        'upid'         => $r['upid'] ?: null,
        'name'         => patient_name($r),
        'age'          => age_int($r['raw_age']),
        'sex'          => map_sex($r['raw_sex']),
        'phone'        => $r['tel'],
        'parts'        => $o['parts'],
        'lastActivity' => $o['last'],
    ];
}

/* Most recently touched first: the visit she walked out of an hour ago is the
   one the nurse is most likely to be looking for. */
usort($out, fn($a, $b) => strcmp($b['lastActivity'], $a['lastActivity']));
$out = array_slice($out, 0, $limit);

json_ok([
    'clients'       => $out,
    'count'         => count($out),
    /* A centre part-way through the migrations still gets a list - it just
       cannot see the sections whose tables are not there yet. */
    'tablesMissing' => array_values(array_unique($missing)),
]);
