<?php
/* =============================================================================
   /api/eligibility.php - the WHO MEC matrix, answered as it is answered
   -----------------------------------------------------------------------------
   GET  ?patient_id=..&date=YYYY-MM-DD  -> this visit's answers, plus `ready`.
   POST {patientId, date, answers:{CODE:{val,auto,source,overridden}}}
                                        -> replace this visit's whole answer set.

   AUTOSAVED, not button-saved - and that is a deliberate difference from the
   obstetric and clinical blocks. Those are a history taken as one act, where a
   half-entered block should not be filed as fact. This is 33 independent yes/no
   judgements answered over several minutes, each one complete on its own, and
   the cost of losing them is the reasoning behind the method that was offered.
   Nothing is gained by making the nurse remember a button.

   WHY THE WHOLE SET, NOT A DELTA
   -------------------------------
   An answer can be REMOVED as well as changed: clearing a clinical field
   retracts the auto answer it produced. A per-answer PATCH would have to
   express a deletion, and a dropped deletion would leave a stale criterion
   sitting in the record - the one failure mode that matters here, because a
   phantom "Y" on a past-history row is what makes a method look ineligible.
   Sending the whole set (33 rows at most) makes the stored set identical to
   what is on screen, by construction.

   THIS IS THE WORKING COPY, NOT THE ARCHIVE
   ------------------------------------------
   fp_consultation_eligibility is still written once at completion, joined to a
   consultation_id, and is what the register and any audit read. This table is
   what survives a closed tab.
   ============================================================================= */
require __DIR__ . '/config.php';

function elig_ready(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'fp_eligibility_working'");
        $st->execute();
        $ok = (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { $ok = false; }
    return $ok;
}

/** A consultation date, or '' when it is not one. */
function elig_date($raw): string {
    $v = trim((string)$raw);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
}

/* The matrix row numbers: a letter for the section and one or two digits.
   Anything else is not a criterion and is not stored - the set is replaced
   wholesale, so a malformed code must not be able to ride in. */
function elig_code($raw): string {
    $v = strtoupper(trim((string)$raw));
    return preg_match('/^[A-C]\d{1,2}$/', $v) ? $v : '';
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $pid  = (int)($_GET['patient_id'] ?? 0);
    $date = elig_date($_GET['date'] ?? '');
    if ($pid <= 0)     json_error('patient_id required');
    if ($date === '')  json_error('date (YYYY-MM-DD) required');

    $out = ['patientId' => $pid, 'date' => $date, 'ready' => elig_ready(),
            'answers' => [], 'count' => 0, 'updatedAt' => null];
    if (!$out['ready']) { $out['answers'] = new stdClass(); json_ok($out); }

    $st = db()->prepare(
        'SELECT criterion_code, answer, source, auto_source, overridden, updated_at
           FROM fp_eligibility_working
          WHERE patient_id = ? AND visit_date = ?
          ORDER BY criterion_code');
    $st->execute([$pid, $date]);

    $latest = null;
    foreach ($st->fetchAll() as $r) {
        $out['answers'][$r['criterion_code']] = [
            'val'        => (string)$r['answer'],
            'auto'       => $r['source'] === 'auto',
            'source'     => (string)($r['auto_source'] ?? ''),
            'overridden' => (int)$r['overridden'] === 1,
        ];
        if ($latest === null || $r['updated_at'] > $latest) $latest = $r['updated_at'];
    }
    $out['count']     = count($out['answers']);
    $out['updatedAt'] = $latest;
    /* An empty set must reach the browser as {} - json_encode turns an empty PHP array into [],
       which the page then had to special-case (an array cannot hold the answers it is given next). */
    $out['answers']   = (object)$out['answers'];
    json_ok($out);
}

if ($method !== 'POST') json_error('Method not allowed', 405);

$b    = request_body();
$pid  = (int)($b['patientId'] ?? 0);
$date = elig_date($b['date'] ?? '');
if ($pid <= 0)    json_error('patientId required');
if ($date === '') json_error('A consultation date is required before eligibility answers can be saved.', 422);

if (!elig_ready()) {
    json_error('The eligibility working table does not exist yet: run migration 013 '
             . '(db/migrate.php?action=up). Nothing was saved.', 422);
}

$st = db()->prepare('SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1');
$st->execute([$pid]);
if (!$st->fetchColumn()) json_error('Unknown patient_id', 404);

$st = db()->prepare('SELECT upid FROM upid_patients WHERE patient_id = ? LIMIT 1');
$st->execute([$pid]);
$upid = $st->fetchColumn() ?: null;

$in = is_array($b['answers'] ?? null) ? $b['answers'] : [];

/* Normalise first, write second: a malformed row must fail before anything is
   deleted, or a bad request would empty the visit's assessment. */
$clean = [];
$skipped = [];
foreach ($in as $rawCode => $a) {
    $code = elig_code($rawCode);
    if ($code === '')   { $skipped[] = (string)$rawCode; continue; }
    $val = strtoupper(trim((string)($a['val'] ?? '')));
    if ($val !== 'Y' && $val !== 'N') { $skipped[] = $code; continue; }
    $clean[$code] = [
        $code,
        $val,
        !empty($a['auto']) ? 'auto' : 'manual',
        isset($a['source']) && $a['source'] !== '' ? mb_substr((string)$a['source'], 0, 60) : null,
        !empty($a['overridden']) ? 1 : 0,
    ];
}

$pdo = db();
$pdo->beginTransaction();
try {
    /* Replace the set for this visit. An answer the nurse retracted has to
       disappear, and DELETE + INSERT inside one transaction is the only way to
       make "what is stored" and "what is on screen" identical without a
       per-row diff that could drop a deletion. */
    $del = $pdo->prepare('DELETE FROM fp_eligibility_working WHERE patient_id = ? AND visit_date = ?');
    $del->execute([$pid, $date]);

    if ($clean) {
        $ins = $pdo->prepare(
            'INSERT INTO fp_eligibility_working
                (patient_id, upid, visit_date, criterion_code, answer, source, auto_source, overridden, updated_by)
             VALUES (?,?,?,?,?,?,?,?,?)');
        $provider = current_provider_id();
        foreach ($clean as $row) {
            [$code, $val, $source, $autoSource, $overridden] = $row;
            $ins->execute([$pid, $upid, $date, $code, $val, $source, $autoSource, $overridden, $provider]);
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_error('The eligibility answers were not saved: ' . $e->getMessage(), 500);
}

/* Read back and return what was STORED, so the caller confirms from the
   database rather than from what it hoped it sent. */
$st = $pdo->prepare(
    'SELECT criterion_code, answer, source, auto_source, overridden, updated_at
       FROM fp_eligibility_working
      WHERE patient_id = ? AND visit_date = ?
      ORDER BY criterion_code');
$st->execute([$pid, $date]);

$stored = [];
$latest = null;
foreach ($st->fetchAll() as $r) {
    $stored[$r['criterion_code']] = [
        'val'        => (string)$r['answer'],
        'auto'       => $r['source'] === 'auto',
        'source'     => (string)($r['auto_source'] ?? ''),
        'overridden' => (int)$r['overridden'] === 1,
    ];
    if ($latest === null || $r['updated_at'] > $latest) $latest = $r['updated_at'];
}

json_ok([
    'patientId' => $pid,
    'date'      => $date,
    'ready'     => true,
    'answers'   => (object)$stored,
    'count'     => count($stored),
    /* Codes the server refused - the caller shows this rather than reporting a
       clean save for answers that were dropped. */
    'skipped'   => array_values(array_unique($skipped)),
    'updatedAt' => $latest,
]);
