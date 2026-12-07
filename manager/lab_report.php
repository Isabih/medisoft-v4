<?php
/* manager/lab_report.php - Lab reports (25 Nov 2026: the original page, organised on the Manager shell).
   Same form (Service = lab test, From, To, OK), same heading ("<TEST> REPORT OF THE ... TO THE ..."), results
   grouped by day, and the same columns: Nº · Names · Client ID · D.O.B · Age · Sex · Order Time · Results ·
   Result Time · Lab Tech. · Clinician (consultant).
   Fixes only: the test and dates were pasted into SQL (injection) - now prepared; ~7 queries per row - now one;
   deleted lab results were listed - now left out; the clinician was the last lab order the patient ever had -
   now the order of that test that day; age is on the day of the test; the login redirect pointed to
   manager/login.php and the header said "NCDs records". */
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}
require '../link.php';   // $link (mysqli)
require __DIR__ . '/sections/shell.php';
mysqli_report(MYSQLI_REPORT_OFF);

$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$valid = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); };
$date1 = $valid($_GET['p1'] ?? null) ? $_GET['p1'] : date('Y-m-d');
$date2 = $valid($_GET['p2'] ?? null) ? $_GET['p2'] : date('Y-m-d');
if ($date1 > $date2) { [$date1, $date2] = [$date2, $date1]; }

$facilityName = '';
if ($r = mysqli_query($link, 'SELECT hc FROM address LIMIT 1')) {
    $hc = (string) (mysqli_fetch_row($r)[0] ?? '');
    if (trim($hc) !== '') $facilityName = trim($hc) . ' Health Center';
}

/* The "Service" list: lab tests that have results (same list as before) */
$tests = [];
if ($r = mysqli_query($link, "SELECT DISTINCT a.act_id, TRIM(a.act) AS act FROM acts a JOIN lab_results lr ON lr.exam_id = a.act_id
                                WHERE a.type = 'laboratoire' ORDER BY act")) {
    while ($row = mysqli_fetch_assoc($r)) $tests[(string) $row['act_id']] = $row['act'];
}
/* as before: the chosen test, or test 1 when the page first opens */
$choice = isset($_GET['item_id']) && ctype_digit((string) $_GET['item_id']) ? (string) $_GET['item_id'] : '1';
$ex = $tests[$choice] ?? '';
if ($ex === '' && ($r = mysqli_query($link, "SELECT TRIM(act) FROM acts WHERE act_id = " . (int) $choice . " AND type = 'laboratoire'"))) {
    $ex = (string) (mysqli_fetch_row($r)[0] ?? '');
}

$rows = []; $err = '';
$st = mysqli_prepare($link, "
    SELECT lr.test_id, lr.client_id, lr.date, lr.time AS result_time, lr.pos_neg_result, lr.comment,
           p.beneficiary, p.sex, p.age, ut.fullname AS lab_tech,
           (SELECT o.time FROM orders o
             WHERE o.client_id = lr.client_id AND o.item = lr.exam_id AND o.date = lr.date AND (o.deleted IS NULL OR o.deleted = 0)
             ORDER BY o.time LIMIT 1) AS order_time,
           (SELECT uc.fullname FROM orders o2 JOIN users uc ON uc.id = o2.user
             WHERE o2.client_id = lr.client_id AND o2.item = lr.exam_id AND o2.date = lr.date AND (o2.deleted IS NULL OR o2.deleted = 0)
             ORDER BY o2.order_id DESC LIMIT 1) AS clinician
      FROM lab_results lr
      JOIN patients p ON p.patient_id = lr.client_id
      LEFT JOIN users ut ON ut.id = lr.lab_tech
     WHERE lr.exam_id = ? AND lr.date BETWEEN ? AND ? AND (lr.deleted IS NULL OR lr.deleted = 0)
     ORDER BY lr.date, lr.time, lr.test_id");
if ($st) {
    mysqli_stmt_bind_param($st, 'sss', $choice, $date1, $date2);
    if (mysqli_stmt_execute($st)) {
        $res = mysqli_stmt_get_result($st);
        while ($res && ($row = mysqli_fetch_assoc($res))) $rows[] = $row;
    } else $err = mysqli_stmt_error($st);
} else $err = mysqli_error($link);
if ($err !== '') error_log('[manager/lab_report] ' . $err);

ms_shell_open([
    'title'    => 'Lab reports',
    'active'   => 'lab_report.php',
    'facility' => $facilityName,
    'css'      => ['assets/css/weekly.css', 'assets/css/hmis.css'],
]);
?>
            <section class="page" id="reportArea">

                <div class="page-header no-print">
                    <div class="page-title">
                        <h1>Lab reports</h1>
                        <p>Laboratory results by test<?= $facilityName !== '' ? ' · ' . $h($facilityName) : '' ?></p>
                    </div>
                    <div class="page-actions">
                        <button class="btn" id="btnExcel" type="button"><span class="h-icon" data-icon="download"></span> Export Excel</button>
                        <button class="btn" id="btnPrint" type="button"><span class="h-icon" data-icon="print"></span> Print / PDF</button>
                    </div>
                </div>

                <form class="period-bar mb-4 no-print" method="get" action="lab_report.php" autocomplete="off">
                    <span class="bar-title">Period</span>
                    <div class="date-wrap">
                        <span class="date-label">Select Exam</span>
                        <select name="item_id" class="hmis-month hmis-ind" aria-label="Select Exam">
                            <option value="">Select Exam...</option>
<?php foreach ($tests as $id => $name): ?>
                            <option value="<?= $h($id) ?>"<?= (string) $id === $choice ? ' selected' : '' ?>><?= $h($name) ?></option>
<?php endforeach; ?>
                        </select>
                        <span class="date-label">From</span>
                        <input type="date" name="p1" value="<?= $h($date1) ?>">
                        <span class="date-label">To</span>
                        <input type="date" name="p2" value="<?= $h($date2) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary small">OK</button>
                </form>

<?php if ($err !== ''): ?>
                <div class="alert-box warn no-print" role="alert">The report could not be loaded. The details are in the PHP error log.</div>
<?php endif; ?>

                <div class="panel report">
                    <div class="panel-header lab-title">
                        <h2><?= $h(strtoupper($ex)) ?> REPORT OF THE <u><i><?= $h(date('dS-m-Y', strtotime($date1))) ?></i></u> TO THE <u><i><?= $h(date('dS-m-Y', strtotime($date2))) ?></i></u></h2>
                    </div>
                    <div class="panel-body">
                        <div class="hmis-sheet hmis-ind-sheet lab-sheet lab-orig">
                            <table id="labTbl">
                                <thead>
                                    <tr>
                                        <th class="c-n">N<sup><u>o</u></sup></th><th>Names</th><th>Client ID</th><th>D.O.B</th><th>Age</th><th>Sex</th>
                                        <th>Order Time</th><th>Results</th><th>Result Time</th><th>Lab Tech.</th><th>Clinician (consultant)</th>
                                    </tr>
                                </thead>
                                <tbody>
<?php if (!$rows): ?>
                                    <tr><td colspan="11" class="hmis-empty">No results for this test in this period.</td></tr>
<?php endif;
$i = 0; $lastDay = null;
foreach ($rows as $row):
    if ($row['date'] !== $lastDay): $lastDay = $row['date']; ?>
                                    <tr class="day-row"><td colspan="11"><?= $h($row['date']) ?></td></tr>
<?php endif;
    $i++;
    $dob = substr((string) $row['age'], 0, 10);
    $years = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) ? date_diff(date_create($dob), date_create($row['date']))->y : '';
    $v = trim((string) $row['pos_neg_result']);
    if ($v === '3')     $result = '<span class="lr-neg">Negatif</span>';
    elseif ($v === '1') $result = '<span class="lr-pos">Positif</span>';
    elseif ($v === '2') $result = '<span class="lr-val">' . $h($row['comment']) . '</span>';
    else                $result = '<span class="lr-val">' . $h($v) . '</span>'; ?>
                                    <tr>
                                        <td class="c-n"><?= $i ?></td>
                                        <td><?= $h($row['beneficiary']) ?></td>
                                        <td><?= $h($row['client_id']) ?></td>
                                        <td><?= $h($dob) ?></td>
                                        <td><?= $h($years) ?></td>
                                        <td><?= (int) $row['sex'] === 1 ? 'Male' : 'Female' ?></td>
                                        <td class="c-time"><?= $h($row['order_time']) ?></td>
                                        <td class="c-res"><?= $result ?></td>
                                        <td class="c-time"><?= $h($row['result_time']) ?></td>
                                        <td><?= $h($row['lab_tech']) ?></td>
                                        <td><?= $h($row['clinician']) ?></td>
                                    </tr>
<?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
<?php ms_shell_close(); ?>
    <script>
    document.getElementById('btnPrint').addEventListener('click', function () { window.print(); });
    /* 30 Nov 2026: Export Excel - the report as shown (title, then one line per result with its day), opens in Excel */
    document.getElementById('btnExcel').addEventListener('click', function () {
        var q = function (v) { return '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"'; };
        var title = document.querySelector('.lab-title h2').textContent.replace(/\s+/g, ' ').trim();
        var lines = [[title], [<?= json_encode($facilityName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>], [],
                     ['No', 'Date', 'Names', 'Client ID', 'D.O.B', 'Age', 'Sex', 'Order Time', 'Results', 'Result Time', 'Lab Tech.', 'Clinician (consultant)']];
        var day = '';
        document.querySelectorAll('#labTbl tbody tr').forEach(function (tr) {
            if (tr.classList.contains('day-row')) { day = tr.textContent.trim(); return; }
            var td = tr.querySelectorAll('td');
            if (td.length < 11) return;
            var c = Array.prototype.map.call(td, function (x) { return x.textContent.trim(); });
            lines.push([c[0], day].concat(c.slice(1)));
        });
        var csv = '\uFEFF' + lines.map(function (l) { return l.map(q).join(','); }).join('\r\n');
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        a.download = <?= json_encode(preg_replace('/[^A-Za-z0-9]+/', '_', $ex !== '' ? $ex : 'lab') . '_' . $date1 . '_' . $date2 . '.csv', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
    });
    </script>
</body>

</html>
