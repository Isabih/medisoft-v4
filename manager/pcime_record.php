<?php
/* manager/pcime_record.php - PCIME records (25 Nov 2026: the original page, organised on the Manager shell).
   Same form (Service = PCIME 2 Months - 5 Years / 7 Days - 2 Months / 0 - 7 Days, From, To, OK, Download PDF,
   Download Excel), same rule (OPD KIDS = service 7, age band on the visit day), same columns in the same order:
   No · CID · Beneficiary · Cell · Village · Sex · D.O.B · Age · Z/HZ/HD · Insurance · Date · Service ·
   [MUAC, 2 months-5 years] · Complaints · Diagnosis · Medicines · Exams · New/Old Case · Consultant.
   Fixes only: dates pasted into SQL (injection); ~10 queries per child - now one per column for the whole
   list; an exam showed the previous exam's result when it had none; New/Old Case said "NO PLAINTES";
   deleted orders/diagnoses were listed; the Download buttons did nothing; the login redirect pointed to
   manager/login.php. */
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
$p1 = $valid($_GET['p1'] ?? null) ? $_GET['p1'] : date('Y-m-d');
$p2 = $valid($_GET['p2'] ?? null) ? $_GET['p2'] : date('Y-m-d');
if ($p1 > $p2) { [$p1, $p2] = [$p2, $p1]; }
/* the three PCIME forms: age band in days on the visit day, and where each form keeps its evaluations */
$bands = [
    'white'  => ['label' => 'PCIME | 2 Moths - 5 Years',  'age' => 'DATEDIFF(o.date, p.age) > 60 AND DATEDIFF(o.date, p.age) <= 1825', 'table' => 'evaluations',        'complaint' => 215],
    'red'    => ['label' => 'PCIME | 7 Days - 2 Months',  'age' => 'DATEDIFF(o.date, p.age) > 7 AND DATEDIFF(o.date, p.age) <= 60',    'table' => 'evaluations_red',    'complaint' => 222],
    'yellow' => ['label' => 'PCIME | 0 - 7 Days',         'age' => 'DATEDIFF(o.date, p.age) <= 7',                                    'table' => 'evaluations_yellow', 'complaint' => 309],
];
$color = isset($bands[$_GET['color'] ?? '']) ? $_GET['color'] : '';
$ran = $color !== '';
$service = 7;   // OPD KIDS

$facilityName = '';
if ($r = mysqli_query($link, 'SELECT hc FROM address LIMIT 1')) {
    $hc = (string) (mysqli_fetch_row($r)[0] ?? '');
    if (trim($hc) !== '') $facilityName = trim($hc) . ' Health Center';
}

$run = function ($sql, $types = '', ...$args) use ($link) {   // prepared SELECT -> rows ([] on any error)
    $st = mysqli_prepare($link, $sql);
    if (!$st) { error_log('[manager/pcime_record] ' . mysqli_error($link)); return []; }
    if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$args);
    if (!mysqli_stmt_execute($st)) { error_log('[manager/pcime_record] ' . mysqli_stmt_error($st)); return []; }
    $res = mysqli_stmt_get_result($st);
    return $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
};

$rows = []; $d = ['muac' => [], 'complaints' => [], 'diag' => [], 'meds' => [], 'exams' => [], 'case' => [], 'consultant' => []];
if ($ran) {
    $b = $bands[$color];
    $rows = $run("SELECT DISTINCT o.client_id, o.date, o.service, p.beneficiary, p.age, p.sex, p.department_aff,
                         i.insurance, v.village, c.cell, s.service AS service_name
                    FROM orders o
                    JOIN patients p ON p.patient_id = o.client_id
                    LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
                    LEFT JOIN insurances i ON i.id = ip.insu_id
                    LEFT JOIN villages v ON v.village_id = p.village
                    LEFT JOIN cells_client c ON c.cell_id = v.cell_id
                    LEFT JOIN services s ON s.id = o.service
                   WHERE o.service = ? AND o.date BETWEEN ? AND ? AND (o.deleted IS NULL OR o.deleted = 0)
                     AND {$b['age']}
                   ORDER BY o.date, o.client_id", 'iss', $service, $p1, $p2);

    if ($rows) {
        $in = implode(',', array_values(array_unique(array_map('intval', array_column($rows, 'client_id')))));
        $k = function ($cid, $date) { return (int) $cid . '|' . substr((string) $date, 0, 10); };
        $t = $b['table'];
        if ($color === 'white') {
            foreach ($run("SELECT client_id, date, value FROM evaluations WHERE client_id IN ($in) AND pcmid = 75 AND date BETWEEN ? AND ?", 'ss', $p1, $p2) as $x)
                $d['muac'][$k($x['client_id'], $x['date'])][] = $x['value'];
        }
        foreach ($run("SELECT client_id, date, comment FROM `$t` WHERE client_id IN ($in) AND pcmid = ? AND date BETWEEN ? AND ?", 'iss', $b['complaint'], $p1, $p2) as $x)
            $d['complaints'][$k($x['client_id'], $x['date'])][] = $x['comment'];
        foreach ($run("SELECT client_id, date, pcmid FROM `$t` WHERE client_id IN ($in) AND pcmid IN (213, 214) AND date BETWEEN ? AND ?", 'ss', $p1, $p2) as $x)
            $d['case'][$k($x['client_id'], $x['date'])][(int) $x['pcmid'] === 214 ? 'NC' : 'AC'] = 1;
        foreach ($run("SELECT dc.client_id, dc.date, dg.french, dc.user FROM diag_client dc JOIN diags dg ON dg.id = dc.diag_id
                        WHERE dc.client_id IN ($in) AND dc.date BETWEEN ? AND ? AND (dc.deleted IS NULL OR dc.deleted = 0)
                        ORDER BY dg.french DESC", 'ss', $p1, $p2) as $x) {
            $key = $k($x['client_id'], $x['date']);
            $d['diag'][$key][$x['french']] = 1;
            if (trim((string) $x['user']) !== '') $d['consultant'][$key][$x['user']] = 1;
        }
        foreach ($run("SELECT o.client_id, o.date, pr.description, o.quantity FROM orders o JOIN products pr ON pr.prod_id = o.item
                        WHERE o.client_id IN ($in) AND o.type = 'med' AND o.service = ? AND o.date BETWEEN ? AND ?
                          AND (o.deleted IS NULL OR o.deleted = 0) ORDER BY o.item", 'iss', $service, $p1, $p2) as $x)
            $d['meds'][$k($x['client_id'], $x['date'])][] = $x;
        foreach ($run("SELECT o.client_id, o.date, a.act,
                              (SELECT lr.pos_neg_result FROM lab_results lr WHERE lr.exam_id = o.item AND lr.client_id = o.client_id AND lr.date = o.date
                                  AND (lr.deleted IS NULL OR lr.deleted = 0) ORDER BY lr.test_id DESC LIMIT 1) AS result,
                              (SELECT lr.comment FROM lab_results lr WHERE lr.exam_id = o.item AND lr.client_id = o.client_id AND lr.date = o.date
                                  AND (lr.deleted IS NULL OR lr.deleted = 0) ORDER BY lr.test_id DESC LIMIT 1) AS comment
                         FROM orders o JOIN acts a ON a.act_id = o.item
                        WHERE o.client_id IN ($in) AND o.type = 'laboratoire' AND o.date BETWEEN ? AND ? AND (o.deleted IS NULL OR o.deleted = 0)", 'ss', $p1, $p2) as $x)
            $d['exams'][$k($x['client_id'], $x['date'])][] = $x;
    }
}
$cols = $color === 'white' ? 19 : 18;

ms_shell_open([
    'title'    => 'PCIME records',
    'active'   => 'pcime_record.php',
    'facility' => $facilityName,
    'css'      => ['assets/css/weekly.css', 'assets/css/hmis.css'],
]);
?>
            <section class="page" id="reportArea">

                <div class="page-header no-print">
                    <div class="page-title">
                        <h1>PCIME records</h1>
                        <p>Children seen at OPD KIDS, by PCIME age group<?= $facilityName !== '' ? ' · ' . $h($facilityName) : '' ?></p>
                    </div>
                </div>

                <div class="ncd-forms no-print">
                    <form class="period-bar" method="get" action="pcime_record.php" autocomplete="off">
                        <span class="bar-title">Period</span>
                        <div class="date-wrap">
                            <span class="date-label">Service</span>
                            <select name="color" class="hmis-month hmis-ind" required>
                                <option value="">Select Service...</option>
<?php foreach ($bands as $val => $bb): ?>
                                <option value="<?= $val ?>"<?= $val === $color ? ' selected' : '' ?>><?= $h($bb['label']) ?></option>
<?php endforeach; ?>
                            </select>
                            <span class="date-label">From</span>
                            <input type="date" name="p1" value="<?= $h($p1) ?>">
                            <span class="date-label">To</span>
                            <input type="date" name="p2" value="<?= $h($p2) ?>">
                        </div>
                        <button type="submit" class="btn btn-primary small">OK</button>
                    </form>
                    <div class="period-bar">
                        <span class="bar-title">File Download</span>
                        <button class="btn small" id="btnPdf" type="button"<?= $rows ? '' : ' disabled' ?>><span class="h-icon" data-icon="print"></span> Download PDF</button>
                        <button class="btn small" id="btnExcel" type="button"<?= $rows ? '' : ' disabled' ?>><span class="h-icon" data-icon="download"></span> Download Excel</button>
                    </div>
                </div>

                <div class="panel report">
                    <div class="panel-header">
                        <div>
                            <h2><?= $ran ? $h($bands[$color]['label']) : 'PCIME records' ?></h2>
                            <div class="sub"><?= $ran ? 'From ' . $h(date('d/m/Y', strtotime($p1))) . ' to ' . $h(date('d/m/Y', strtotime($p2))) . ' · ' . count($rows) . ' record' . (count($rows) === 1 ? '' : 's') : 'Select the service and the period, then OK' ?></div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="hmis-sheet hmis-ind-sheet lab-sheet ncd-sheet pcime-sheet">
                            <table id="pcimeTbl">
                                <thead>
<?php if ($ran): ?>
                                    <tr><th colspan="<?= $cols ?>" class="c-period">From <?= $h($p1) ?> To <?= $h($p2) ?></th></tr>
<?php endif; ?>
                                    <tr>
                                        <th class="c-n">No</th><th>CID</th><th>Beneficiary</th><th>Cell</th><th>Village</th><th>Sex</th><th>D.O.B</th><th>Age</th>
                                        <th>Z/HZ/HD</th><th>Insurance</th><th>Date</th><th>Service</th>
<?php if ($color === 'white'): ?>                                        <th>MUAC</th>
<?php endif; ?>
                                        <th>Complaints</th><th>Diagnosis</th><th>Medicines</th><th>Exams</th><th>New/Old Case</th><th>Consultant</th>
                                    </tr>
                                </thead>
                                <tbody>
<?php if (!$ran): ?>
                                    <tr><td colspan="<?= $cols ?>" class="hmis-empty">Select the service and the period, then OK.</td></tr>
<?php elseif (!$rows): ?>
                                    <tr><td colspan="<?= $cols ?>" class="hmis-empty">No records in this period.</td></tr>
<?php endif;
$miss = function ($t) { return '<span class="res res-miss">' . $t . '</span>'; };
$list = function (array $items) use ($h) { return implode('', array_map(function ($x) use ($h) { return '<div>- ' . $h($x) . '</div>'; }, $items)); };
$i = 0;
foreach ($rows as $row):
    $i++;
    $key = (int) $row['client_id'] . '|' . $row['date'];
    $dob = substr((string) $row['age'], 0, 10);
    $age = '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        $a = date_diff(date_create($dob), date_create($row['date']));
        $age = $a->y > 0 ? $a->y . ' Years' : ($a->m > 0 ? $a->m . ' Months' : $a->d . ' Days');
    }
    $zone = ($row['insurance'] ?? '') === 'MUSA' ? (string) $row['department_aff'] : 'Z'; ?>
                                    <tr>
                                        <td class="c-n"><?= $i ?></td>
                                        <td><?= $h($row['client_id']) ?></td>
                                        <td><?= $h($row['beneficiary']) ?></td>
                                        <td><?= $h($row['cell']) ?></td>
                                        <td><?= $h($row['village']) ?></td>
                                        <td><?= (int) $row['sex'] === 1 ? 'M' : ((int) $row['sex'] === 2 ? 'F' : '') ?></td>
                                        <td><?= $h($dob) ?></td>
                                        <td><?= $h($age) ?></td>
                                        <td><?= $h($zone) ?></td>
                                        <td><?= $h($row['insurance']) ?></td>
                                        <td><?= $h($row['date']) ?></td>
                                        <td><?= $h($row['service_name'] ?? 'OPD KIDS') ?></td>
<?php if ($color === 'white'): ?>
                                        <td><?= !empty($d['muac'][$key]) ? $list($d['muac'][$key]) : $miss('NO MUAC') ?></td>
<?php endif; ?>
                                        <td class="c-list"><?= !empty($d['complaints'][$key]) ? $list($d['complaints'][$key]) : $miss('NO PLAINTES') ?></td>
                                        <td class="c-list"><?= $list(array_keys($d['diag'][$key] ?? [])) ?></td>
                                        <td class="c-list"><?= implode('', array_map(function ($m) use ($h) { return '<div>- ' . $h($m['description']) . ' <span class="qty">(Qtty = ' . (int) $m['quantity'] . ')</span></div>'; }, $d['meds'][$key] ?? [])) ?></td>
                                        <td class="c-list"><?php foreach ($d['exams'][$key] ?? [] as $e):
                                            $res = trim((string) $e['result']);
                                            $lab = $res === '1' ? '<span class="lr-pos">Positive</span>' : ($res === '3' ? '<span class="lr-neg">Negative</span>'
                                                 : ($res === '4' ? '<span class="lr-pos">Not Done</span>' : ($res === '2' ? '<span class="lr-val">' . $h($e['comment']) . '</span>'
                                                 : ($res !== '' ? '<span class="lr-pos">' . $h($res) . '</span>' : '<span class="na">no result</span>')))); ?>
                                            <div class="exam"><b>- <?= $h($e['act']) ?></b> (<?= $lab ?>)</div>
<?php endforeach; ?></td>
                                        <td><?= !empty($d['case'][$key]) ? $list(array_keys($d['case'][$key])) : $miss('NO NC/AC') ?></td>
                                        <td class="c-list"><?= $list(array_keys($d['consultant'][$key] ?? [])) ?></td>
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
    (function () {
        'use strict';
        var tbl = document.getElementById('pcimeTbl');
        document.getElementById('btnPdf').addEventListener('click', function () { window.print(); });   // "Save as PDF" in the print dialog
        document.getElementById('btnExcel').addEventListener('click', function () {
            var html = '<html><head><meta charset="utf-8"></head><body><h3>' + <?= json_encode('PCIME records - ' . ($ran ? $bands[$color]['label'] : '') . ' - ' . $p1 . ' to ' . $p2 . ($facilityName !== '' ? ' - ' . $facilityName : ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + '</h3>' + tbl.outerHTML + '</body></html>';
            var a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob(['﻿' + html], { type: 'application/vnd.ms-excel' }));
            a.download = 'PCIME_records_' + <?= json_encode($color . '_' . $p1 . '_' . $p2) ?> + '.xls';
            document.body.appendChild(a); a.click(); a.remove();
        });
    })();
    </script>
</body>

</html>
