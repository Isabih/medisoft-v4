<?php
/* =============================================================================
   fp/db/check-enrollment-fields.php
   -----------------------------------------------------------------------------
   READ-ONLY. Answers one question with real data rather than by reading code:

     are Education level, Profession, Marital status and Catchment area
     actually reaching the database?

   Those four are captured on the consultation's "Client & Visit" stage and are
   written to fp_enrollments by api/consultations.php, from the form snapshot
   it stores verbatim in fp_consultations.form_data. Because BOTH sides are
   recorded, this can separate the two ways it can fail:

     form_data HAS the value, fp_enrollments does not  -> the write is broken
     form_data does NOT have it                        -> the form never sent it
     both empty                                        -> the nurse left it blank

   Changes nothing. Safe to run any number of times.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');

/* Only from this machine, like the other db/ scripts. */
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';   /* DB_* + $dbh (PDO) */
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

/* The four consultation field ids, and the fp_enrollments column each lands in.
   Keep in step with api/consultations.php's enrollment upsert. */
const FIELD_TO_COLUMN = [
    'edu-level'      => 'education_level',
    'profession'     => 'profession',
    'marital-status' => 'marital_status',
    'catchment'      => 'catchment_area',
];

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function cell($v) { return ($v === null || $v === '') ? '<i style="color:#94a3b8">empty</i>' : h($v); }

echo '<meta charset="utf-8"><style>
body{font:14px system-ui,sans-serif;margin:24px;color:#1f2a37;max-width:1100px}
h2{margin:0 0 4px} h3{margin:26px 0 8px;font-size:15px}
p.sub{color:#6b7280;margin:0 0 18px}
table{border-collapse:collapse;width:100%;margin:8px 0 18px;font-size:13px}
th,td{border:1px solid #e4e7ec;padding:6px 9px;text-align:left;vertical-align:top}
th{background:#f5f7fa;font-weight:600}
.ok{color:#15803d;font-weight:600}.bad{color:#b91c1c;font-weight:600}.warn{color:#b45309;font-weight:600}
.box{padding:11px 14px;border-radius:8px;margin:14px 0;font-weight:600}
.box.ok{background:#e6f5eb}.box.bad{background:#fdecec}.box.warn{background:#fef3e2}
code{background:#f1f3f6;padding:1px 5px;border-radius:4px}
</style>';

echo '<h2>FP - are Education level / Profession / Marital status / Catchment saved?</h2>';
echo '<p class="sub">Read-only check against <code>' . h(DB_NAME) . '</code>. '
   . 'Compares what each consultation SENT (fp_consultations.form_data) with what is '
   . 'STORED for the client (fp_enrollments).</p>';

/* ---- 0. do the tables exist at all? ------------------------------------- */
$has = function (string $t) use ($dbh): bool {
    $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.tables
                         WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$t]);
    return (int)$st->fetchColumn() > 0;
};
foreach (['fp_enrollments', 'fp_consultations'] as $t) {
    if (!$has($t)) {
        echo '<div class="box bad">Table <code>' . h($t) . '</code> does not exist - run '
           . '<code>db/migrate.php?action=up</code> first.</div>';
        exit;
    }
}

/* ---- 1. the enrollment register, column by column ------------------------ */
echo '<h3>1. fp_enrollments - how many rows carry each value</h3>';
$total = (int)$dbh->query('SELECT COUNT(*) FROM fp_enrollments')->fetchColumn();
if ($total === 0) {
    echo '<div class="box warn">fp_enrollments is empty - no consultation has been completed yet, '
       . 'so there is nothing to check. Complete one and re-run this page.</div>';
} else {
    echo '<table><tr><th>Consultation field</th><th>fp_enrollments column</th>'
       . '<th>Rows with a value</th><th>Rows empty / NULL</th></tr>';
    foreach (FIELD_TO_COLUMN as $field => $col) {
        $filled = (int)$dbh->query("SELECT COUNT(*) FROM fp_enrollments
                                    WHERE `$col` IS NOT NULL AND `$col` <> ''")->fetchColumn();
        $empty  = $total - $filled;
        echo '<tr><td><code>' . h($field) . '</code></td><td><code>' . h($col) . '</code></td>'
           . '<td class="' . ($filled ? 'ok' : 'bad') . '">' . $filled . ' of ' . $total . '</td>'
           . '<td class="' . ($empty ? 'warn' : 'ok') . '">' . $empty . '</td></tr>';
    }
    echo '</table>';
}

/* ---- 2. sent vs stored, per recent consultation -------------------------- */
echo '<h3>2. The last 15 completed consultations - sent vs stored</h3>';
$rows = $dbh->query(
    "SELECT c.id, c.patient_id, c.consult_date, c.form_data,
            e.education_level, e.profession, e.marital_status, e.catchment_area
     FROM fp_consultations c
     LEFT JOIN fp_enrollments e ON e.patient_id = c.patient_id
     ORDER BY c.id DESC LIMIT 15")->fetchAll();

if (!$rows) {
    echo '<div class="box warn">No consultations recorded yet.</div>';
} else {
    $mismatch = 0; $neverSent = 0;
    echo '<table><tr><th>#</th><th>Date</th><th>Patient</th><th>Field</th>'
       . '<th>Sent by the form</th><th>Stored in fp_enrollments</th><th></th></tr>';
    foreach ($rows as $r) {
        $form = json_decode((string)$r['form_data'], true);
        if (!is_array($form)) $form = [];
        foreach (FIELD_TO_COLUMN as $field => $col) {
            $sent   = trim((string)($form[$field] ?? ''));
            $stored = trim((string)($r[$col] ?? ''));
            if ($sent === '' && $stored === '') { continue; }   /* nurse left it blank */
            $verdict = '<span class="ok">stored</span>';
            if ($sent !== '' && $stored === '') { $verdict = '<span class="bad">SENT BUT NOT STORED</span>'; $mismatch++; }
            elseif ($sent === '' && $stored !== '') { $verdict = '<span class="warn">stored earlier, not re-sent</span>'; $neverSent++; }
            elseif (strcasecmp($sent, $stored) !== 0) { $verdict = '<span class="warn">differs</span>'; }
            echo '<tr><td>' . (int)$r['id'] . '</td><td>' . h($r['consult_date']) . '</td>'
               . '<td>' . (int)$r['patient_id'] . '</td><td><code>' . h($field) . '</code></td>'
               . '<td>' . cell($sent) . '</td><td>' . cell($stored) . '</td><td>' . $verdict . '</td></tr>';
        }
    }
    echo '</table>';

    if ($mismatch > 0) {
        echo '<div class="box bad">' . $mismatch . ' value(s) were sent by the form but are NOT in '
           . 'fp_enrollments - the enrollment upsert in api/consultations.php is failing.</div>';
    } else {
        echo '<div class="box ok">Every value the form sent is stored. The save path works.</div>';
    }
}

/* ---- 3. the two things that would silently break the upsert -------------- */
echo '<h3>3. Preconditions for the upsert</h3>';
$uq = $dbh->query("SHOW INDEX FROM fp_enrollments WHERE Key_name = 'fp_uq_enroll_patient'")->fetchAll();
echo '<table><tr><th>Check</th><th>Result</th></tr>';
echo '<tr><td>UNIQUE key on fp_enrollments.patient_id<br>'
   . '<small style="color:#6b7280">without it, ON DUPLICATE KEY UPDATE inserts a second row '
   . 'instead of updating, and the register shows whichever it finds first</small></td><td class="'
   . ($uq ? 'ok">present' : 'bad">MISSING') . '</td></tr>';

$dupes = $dbh->query("SELECT patient_id, COUNT(*) n FROM fp_enrollments
                      GROUP BY patient_id HAVING n > 1")->fetchAll();
echo '<tr><td>Duplicate enrollment rows per patient</td><td class="'
   . ($dupes ? 'bad">' . count($dupes) . ' patient(s) with more than one row' : 'ok">none') . '</td></tr>';
echo '</table>';

/* ---- 4. clients that would have to re-answer ----------------------------- */
echo '<h3>4. Enrolled clients still missing these details</h3>';
$gaps = $dbh->query(
    "SELECT patient_id, upid, education_level, profession, marital_status, catchment_area
     FROM fp_enrollments
     WHERE COALESCE(education_level,'') = '' OR COALESCE(profession,'') = ''
        OR COALESCE(marital_status,'') = '' OR COALESCE(catchment_area,'') = ''
     ORDER BY patient_id DESC LIMIT 20")->fetchAll();
if (!$gaps) {
    echo '<div class="box ok">Every enrolled client has all four on file.</div>';
} else {
    echo '<p class="sub">These clients will show empty selects on their next consultation, '
       . 'because there is nothing stored to prefill from.</p>';
    echo '<table><tr><th>Patient</th><th>UPID</th><th>Education</th><th>Profession</th>'
       . '<th>Marital status</th><th>Catchment</th></tr>';
    foreach ($gaps as $g) {
        echo '<tr><td>' . (int)$g['patient_id'] . '</td><td>' . cell($g['upid']) . '</td>'
           . '<td>' . cell($g['education_level']) . '</td><td>' . cell($g['profession']) . '</td>'
           . '<td>' . cell($g['marital_status']) . '</td><td>' . cell($g['catchment_area']) . '</td></tr>';
    }
    echo '</table>';
}

echo '<p class="sub" style="margin-top:22px">Nothing on this page writes to the database.</p>';
