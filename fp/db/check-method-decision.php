<?php
/* =============================================================================
   fp/db/check-method-decision.php
   -----------------------------------------------------------------------------
   READ-ONLY. Answers, with real data rather than by reading code:

     of the Method decision and plan block - chosen method, method offered,
     product, initiation date, first appointment, the period the method will
     last, and the caution justification - which are actually reaching the
     database, and where does each one land?

   The block writes to two different places for two different reasons:

     fp_enrollments   the STANDING answer to "what is she on" - written the
                      moment the method is picked (api/clients.php PATCH)
     fp_consultations the DECISION taken at this visit - written once, when
                      the consultation is completed (api/consultations.php)

   So a field can be "saved" in one sense and not the other, and this separates
   them. It also prints the fp_enrollments column list, because a field can only
   be filed immediately if there is a column waiting for it.

   Changes nothing. Safe to run any number of times.

   Usage:  /hie/medisoft/fp/db/check-method-decision.php
           /hie/medisoft/fp/db/check-method-decision.php?patient_id=9594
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

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function cell($v) { return ($v === null || $v === '') ? '<i style="color:#94a3b8">empty</i>' : h($v); }

/* Form field  =>  [what it is, fp_enrollments column or null, fp_consultations column or null] */
const DECISION_FIELDS = [
    'chosen-method'       => ['Chosen method by client', 'current_method',       'chosen_method'],
    'method-product'      => ['Product',                 'current_method_label', null],
    'method-offered'      => ['Method offered',          null,                   'method_offered'],
    'method-init-date'    => ['Method initiation date',  null,                   'method_init_date'],
    'first-appt-date'     => ['First appointment date',  'next_visit',           'first_appt_date'],
    'method-period'       => ['The period the method will last', null,           null],
    'method-caution-note' => ['Caution justification',   null,                   'caution_note'],
];

echo '<meta charset="utf-8"><style>
body{font:14px system-ui,sans-serif;margin:24px;color:#1f2a37;max-width:1150px}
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

echo '<h2>FP - is the Method decision block reaching the database?</h2>';
echo '<p class="sub">Read-only check against <code>' . h(DB_NAME) . '</code>.</p>';

$has = function (string $t) use ($dbh): bool {
    $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.tables
                         WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$t]);
    return (int)$st->fetchColumn() > 0;
};
foreach (['fp_enrollments', 'fp_consultations'] as $t) {
    if (!$has($t)) { echo '<div class="box bad">Table <code>' . h($t) . '</code> does not exist.</div>'; exit; }
}

/* ---- 1. what columns exist to hold this at all? -------------------------- */
$cols = function (string $t) use ($dbh): array {
    /* MySQL 8 returns information_schema column names in UPPERCASE, MariaDB in
       lower - alias them so the fetch keys are the same on both. */
    $st = $dbh->prepare("SELECT COLUMN_NAME AS col, COLUMN_TYPE AS typ, IS_NULLABLE AS nullable
                         FROM information_schema.columns
                         WHERE table_schema = DATABASE() AND table_name = ?
                         ORDER BY ORDINAL_POSITION");
    $st->execute([$t]);
    $out = [];
    foreach ($st as $r) $out[$r['col']] = $r['typ'] . ($r['nullable'] === 'NO' ? ' NOT NULL' : '');
    return $out;
};
$enrolCols = $cols('fp_enrollments');
$consCols  = $cols('fp_consultations');

echo '<h3>1. Where each field can be stored</h3>';
echo '<table><tr><th>Field</th><th>Standing record (fp_enrollments)</th>'
   . '<th>This visit (fp_consultations)</th><th>Saved as soon as it is picked?</th></tr>';
foreach (DECISION_FIELDS as $field => [$label, $eCol, $cCol]) {
    $eOk = $eCol !== null && isset($enrolCols[$eCol]);
    $cOk = $cCol !== null && isset($consCols[$cCol]);
    echo '<tr><td>' . h($label) . '<br><code>' . h($field) . '</code></td>'
       . '<td>' . ($eCol === null ? '<i style="color:#94a3b8">no column</i>'
                  : '<code>' . h($eCol) . '</code> ' . ($eOk ? '<span class="ok">exists</span>'
                                                             : '<span class="bad">MISSING</span>')) . '</td>'
       . '<td>' . ($cCol === null ? '<i style="color:#94a3b8">form_data only</i>'
                  : '<code>' . h($cCol) . '</code> ' . ($cOk ? '<span class="ok">exists</span>'
                                                             : '<span class="bad">MISSING</span>')) . '</td>'
       . '<td>' . ($eOk ? '<span class="ok">yes</span>'
                        : '<span class="warn">only on Complete Consultation</span>') . '</td></tr>';
}
echo '</table>';

echo '<h3>1b. fp_enrollments columns, as they really are</h3><table><tr><th>Column</th><th>Type</th></tr>';
foreach ($enrolCols as $c => $t) echo '<tr><td><code>' . h($c) . '</code></td><td>' . h($t) . '</td></tr>';
echo '</table>';

/* ---- 2. one client, in full ---------------------------------------------- */
$pid = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
if ($pid > 0) {
    echo '<h3>2. Patient ' . $pid . ' - the standing record</h3>';
    $st = $dbh->prepare('SELECT * FROM fp_enrollments WHERE patient_id = ?');
    $st->execute([$pid]);
    $row = $st->fetch();
    if (!$row) {
        echo '<div class="box warn">No fp_enrollments row for patient ' . $pid . ' - nothing has been '
           . 'filed for her yet (not even a details-only row).</div>';
    } else {
        echo '<table><tr><th>Column</th><th>Value</th></tr>';
        foreach ($row as $k => $v) echo '<tr><td><code>' . h($k) . '</code></td><td>' . cell($v) . '</td></tr>';
        echo '</table>';
        if (($row['enrolled_date'] ?? null) === null) {
            echo '<div class="box warn">enrolled_date is NULL: this is a details-only row. Correct while the '
               . 'consultation is unfinished - she is not in the register, and every register count '
               . 'excludes her.</div>';
        }
    }

    echo '<h3>3. Patient ' . $pid . ' - completed consultations</h3>';
    $st = $dbh->prepare(
        "SELECT id, consult_date, consult_type, pathway, chosen_method, method_offered,
                method_init_date, first_appt_date, caution_note, status, created_at
         FROM fp_consultations WHERE patient_id = ? ORDER BY id DESC LIMIT 10");
    $st->execute([$pid]);
    $rows = $st->fetchAll();
    if (!$rows) {
        echo '<div class="box warn">No consultation rows for patient ' . $pid . '. The method decision is '
           . 'only written here by "Complete Consultation".</div>';
    } else {
        echo '<table><tr>';
        foreach (array_keys($rows[0]) as $k) echo '<th>' . h($k) . '</th>';
        echo '</tr>';
        foreach ($rows as $r) {
            echo '<tr>';
            foreach ($r as $v) echo '<td>' . cell($v) . '</td>';
            echo '</tr>';
        }
        echo '</table>';

        /* what the form actually sent, for the newest one */
        $st = $dbh->prepare('SELECT id, form_data FROM fp_consultations WHERE patient_id = ? ORDER BY id DESC LIMIT 1');
        $st->execute([$pid]);
        $last = $st->fetch();
        $form = json_decode((string)($last['form_data'] ?? ''), true);
        echo '<h3>4. Consultation #' . h($last['id'] ?? '-') . ' - sent vs stored</h3>';
        if (!is_array($form)) {
            echo '<div class="box bad">form_data is not readable JSON.</div>';
        } else {
            echo '<table><tr><th>Field</th><th>Sent by the form</th><th>Stored</th><th></th></tr>';
            $st2 = $dbh->prepare('SELECT * FROM fp_consultations WHERE id = ?');
            $st2->execute([$last['id']]);
            $cons = $st2->fetch() ?: [];
            foreach (DECISION_FIELDS as $field => [$label, $eCol, $cCol]) {
                $sent = trim((string)($form[$field] ?? ''));
                $stored = $cCol !== null ? trim((string)($cons[$cCol] ?? '')) : '';
                $verdict = $cCol === null
                    ? '<span class="warn">kept in form_data only</span>'
                    : ($sent === '' && $stored === '' ? '<i style="color:#94a3b8">blank</i>'
                      : ($stored !== '' ? '<span class="ok">stored</span>' : '<span class="bad">LOST</span>'));
                echo '<tr><td>' . h($label) . '</td><td>' . cell($sent) . '</td>'
                   . '<td>' . cell($stored) . '</td><td>' . $verdict . '</td></tr>';
            }
            echo '</table>';
        }
    }
} else {
    echo '<div class="box warn">Add <code>?patient_id=9594</code> to the URL to check one client.</div>';
}

/* ---- 5. the register at a glance ----------------------------------------- */
echo '<h3>5. fp_enrollments at a glance</h3>';
$one = fn(string $sql) => (int)$dbh->query($sql)->fetchColumn();
echo '<table><tr><th>Rows</th><th>Count</th></tr>'
   . '<tr><td>total</td><td>' . $one('SELECT COUNT(*) FROM fp_enrollments') . '</td></tr>'
   . '<tr><td>enrolled (enrolled_date NOT NULL)</td><td>'
   . $one('SELECT COUNT(*) FROM fp_enrollments WHERE enrolled_date IS NOT NULL') . '</td></tr>'
   . '<tr><td>details-only (enrolled_date NULL)</td><td>'
   . $one('SELECT COUNT(*) FROM fp_enrollments WHERE enrolled_date IS NULL') . '</td></tr>'
   . '<tr><td>with a current_method</td><td>'
   . $one('SELECT COUNT(*) FROM fp_enrollments WHERE current_method IS NOT NULL') . '</td></tr>'
   . '<tr><td>completed consultations</td><td>'
   . $one("SELECT COUNT(*) FROM fp_consultations WHERE status = 'completed'") . '</td></tr>'
   . '</table>';
