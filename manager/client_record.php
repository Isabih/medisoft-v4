<?php
/* manager/client_record.php - Client's records (25 Nov 2026: the original page, organised on the Manager shell).
   Same form (Service = OPD ADULTS ... PHYSIOTHERAPY, From, To, OK, Download PDF, Download Excel), same rule
   (one row per client and visit day in the chosen service), same 22 columns in the same order:
   No · Client ID · Beneficiary · Cell · Village · Sex · D.O.B · Age · Z/HZ/HD · Insurance · Outcome [A,H,R,C,D] ·
   Date · Service · Complaints · Diagnostics · Second diagnostics · Medical acts · Medicines · Exams ·
   New/Old Case · Consultant · Records, and the same footer counts (M / F / n-S and Z / HZ / HD / n-Z).
   Fixes only: service and dates pasted into SQL (injection); ~12 queries per row - now one per column for the
   whole list; age was counted to today, now on the visit day; Complaints said "NO MUAC" when empty;
   deleted orders/diagnoses were listed; an exam showed the previous exam's result when it had none;
   the Download buttons did nothing; RECORDS opened histor.php, which does not exist (now the patient
   profile); the login redirect pointed to manager/login.php. */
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

/* the services of the original form (7 = OPD KIDS is not in the list but is named in the Service column) */
$services = [1 => 'OPD ADULTS', 2 => 'CPN', 3 => 'IPD', 4 => 'PF', 5 => 'MATERNITY', 6 => 'ARV', 8 => 'SURGERY',
             9 => 'DENTISTRY', 10 => 'NCDs', 11 => 'MENTAL HEALTH', 12 => 'BABYL', 13 => 'OPHTALMOLOGY',
             14 => 'ULTRA-SOUND', 15 => 'PHYSIOTHERAPY'];
$serviceNames = $services + [7 => 'OPD KIDS'];
$service = (int) ($_GET['service'] ?? 0);
$ran = isset($services[$service]);

$facilityName = '';
if ($r = mysqli_query($link, 'SELECT hc FROM address LIMIT 1')) {
    $hc = (string) (mysqli_fetch_row($r)[0] ?? '');
    if (trim($hc) !== '') $facilityName = trim($hc) . ' Health Center';
}

$run = function ($sql, $types = '', ...$args) use ($link) {   // prepared SELECT -> rows ([] on any error)
    $st = mysqli_prepare($link, $sql);
    if (!$st) { error_log('[manager/client_record] ' . mysqli_error($link)); return []; }
    if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$args);
    if (!mysqli_stmt_execute($st)) { error_log('[manager/client_record] ' . mysqli_stmt_error($st)); return []; }
    $res = mysqli_stmt_get_result($st);
    return $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
};

$rows = [];
$d = ['outcome' => [], 'complaints' => [], 'diag' => [], 'diag2' => [], 'acts' => [], 'meds' => [], 'exams' => [], 'case' => [], 'consultant' => []];
$count = ['M' => 0, 'F' => 0, 'nS' => 0, 'Z' => 0, 'HZ' => 0, 'HD' => 0, 'nZ' => 0];
if ($ran) {
    $rows = $run("SELECT DISTINCT o.client_id, o.date, o.service, p.beneficiary, p.age, p.sex, p.department_aff,
                         i.insurance, v.village, c.cell
                    FROM orders o
                    JOIN patients p ON p.patient_id = o.client_id
                    LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
                    LEFT JOIN insurances i ON i.id = ip.insu_id
                    LEFT JOIN villages v ON v.village_id = p.village
                    LEFT JOIN cells_client c ON c.cell_id = v.cell_id
                   WHERE o.service = ? AND o.date BETWEEN ? AND ? AND (o.deleted IS NULL OR o.deleted = 0)
                   ORDER BY o.date, o.client_id", 'iss', $service, $p1, $p2);

    if ($rows) {
        $in = implode(',', array_values(array_unique(array_map('intval', array_column($rows, 'client_id')))));
        $k = function ($cid, $date) { return (int) $cid . '|' . substr((string) $date, 0, 10); };
        $letters = [21 => 'A', 22 => 'H', 23 => 'R', 24 => 'C', 25 => 'D'];

        foreach ($run("SELECT client_id, date, indicator_id, comment FROM evaluations_old
                        WHERE client_id IN ($in) AND indicator_id IN (2, 3, 9, 21, 22, 23, 24, 25) AND date BETWEEN ? AND ?", 'ss', $p1, $p2) as $x) {
            $key = $k($x['client_id'], $x['date']);
            $ind = (int) $x['indicator_id'];
            if (isset($letters[$ind]))  $d['outcome'][$key][$letters[$ind]] = 1;
            elseif ($ind === 9)         $d['complaints'][$key][] = $x['comment'];
            else                        $d['case'][$key][$ind === 2 ? 'NC' : 'AC'] = 1;
        }
        foreach ($run("SELECT dc.client_id, dc.date, dg.english, dc.user FROM diag_client dc JOIN diags dg ON dg.id = dc.diag_id
                        WHERE dc.client_id IN ($in) AND dc.date BETWEEN ? AND ? AND (dc.deleted IS NULL OR dc.deleted = 0)", 'ss', $p1, $p2) as $x) {
            $key = $k($x['client_id'], $x['date']);
            $d['diag'][$key][$x['english']] = 1;
            if (trim((string) $x['user']) !== '') $d['consultant'][$key][$x['user']] = 1;
        }
        foreach ($run("SELECT ds.client_id, ds.date, dn.diagnostic FROM diag_client_s ds JOIN diagnostic dn ON dn.id = ds.diag_id
                        WHERE ds.client_id IN ($in) AND ds.date BETWEEN ? AND ?", 'ss', $p1, $p2) as $x)
            $d['diag2'][$k($x['client_id'], $x['date'])][$x['diagnostic']] = 1;
        foreach ($run("SELECT o.client_id, o.date, a.act, o.quantity FROM orders o JOIN acts a ON a.act_id = o.item
                        WHERE o.client_id IN ($in) AND o.type = 'soins' AND o.date BETWEEN ? AND ?
                          AND (o.deleted IS NULL OR o.deleted = 0) ORDER BY o.item", 'ss', $p1, $p2) as $x)
            $d['acts'][$k($x['client_id'], $x['date'])][] = $x;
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
    /* footer: client-visits by sex and by zone (as the original counted them) */
    foreach ($rows as $row) {
        $sx = strtoupper(trim((string) $row['sex']));
        if ($sx === 'M' || $sx === '1') $count['M']++; elseif ($sx === 'F' || $sx === '2') $count['F']++; elseif ($sx === '') $count['nS']++;
        $z = strtoupper(trim((string) $row['department_aff']));
        if ($z === 'Z') $count['Z']++; elseif ($z === 'HZ') $count['HZ']++; elseif ($z === 'HD') $count['HD']++; elseif ($z === '') $count['nZ']++;
    }
}

ms_shell_open([
    'title'    => 'Client\'s records',
    'active'   => 'client_record.php',
    'facility' => $facilityName,
    'css'      => ['assets/css/weekly.css', 'assets/css/hmis.css'],
]);
?>
            <section class="page" id="reportArea">

                <div class="page-header no-print">
                    <div class="page-title">
                        <h1>Client's records</h1>
                        <p>Clients seen in a service, by visit day<?= $facilityName !== '' ? ' · ' . $h($facilityName) : '' ?></p>
                    </div>
                </div>

                <div class="ncd-forms no-print">
                    <form class="period-bar" method="get" action="client_record.php" autocomplete="off">
                        <span class="bar-title">Period</span>
                        <div class="date-wrap">
                            <span class="date-label">Service</span>
                            <select name="service" class="hmis-month hmis-ind" required>
                                <option value="">Select Service...</option>
<?php foreach ($services as $val => $name): ?>
                                <option value="<?= $val ?>"<?= $val === $service ? ' selected' : '' ?>><?= $h($name) ?></option>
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
                            <h2><?= $ran ? $h($services[$service]) : 'Client\'s records' ?></h2>
                            <div class="sub"><?= $ran ? 'From ' . $h(date('d/m/Y', strtotime($p1))) . ' to ' . $h(date('d/m/Y', strtotime($p2))) . ' · ' . count($rows) . ' record' . (count($rows) === 1 ? '' : 's') : 'Select the service and the period, then OK' ?></div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="hmis-sheet hmis-ind-sheet lab-sheet ncd-sheet pcime-sheet client-sheet">
                            <table id="clientTbl">
                                <thead>
<?php if ($ran): ?>
                                    <tr><th colspan="22" class="c-period">From <?= $h($p1) ?> Au <?= $h($p2) ?></th></tr>
<?php endif; ?>
                                    <tr>
                                        <th class="c-n">No</th><th>Client ID</th><th>Beneficiary</th><th>Cell</th><th>Village</th><th>Sex</th><th>D.O.B</th><th>Age</th>
                                        <th>Z/HZ/HD</th><th>Insurance</th><th>Outcome<br>[A,H,R,C,D]</th><th>Date</th><th>Service</th>
                                        <th>Complaints</th><th>Diagnostics</th><th>Second diagnostics</th><th>Medical acts</th><th>Medicines</th><th>Exams</th>
                                        <th>New/Old Case</th><th>Consultant</th><th class="no-xls">Records</th>
                                    </tr>
                                </thead>
                                <tbody>
<?php if (!$ran): ?>
                                    <tr><td colspan="22" class="hmis-empty">Select the service and the period, then OK.</td></tr>
<?php elseif (!$rows): ?>
                                    <tr><td colspan="22" class="hmis-empty">No records in this period.</td></tr>
<?php endif;
$miss = function ($t) { return '<span class="res res-miss">' . $t . '</span>'; };
$list = function (array $items) use ($h) { return implode('', array_map(function ($x) use ($h) { return '<div>- ' . $h($x) . '</div>'; }, $items)); };
$qtyList = function (array $items, $field) use ($h) {
    return implode('', array_map(function ($m) use ($h, $field) { return '<div>- ' . $h($m[$field]) . ' <span class="qty">(Qtty = ' . (int) $m['quantity'] . ')</span></div>'; }, $items));
};
$i = 0;
foreach ($rows as $row):
    $i++;
    $key = (int) $row['client_id'] . '|' . $row['date'];
    $dob = substr((string) $row['age'], 0, 10);
    $age = '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) && $dob !== '0000-00-00') {
        $a = date_diff(date_create($dob), date_create($row['date']));
        $age = $a->y > 0 ? $a->y . ' Years' : ($a->m > 0 ? $a->m . ' Months' : $a->d . ' Days');
    }
    $sx = strtoupper(trim((string) $row['sex']));
    $sex = $sx === '1' ? 'M' : ($sx === '2' ? 'F' : $sx);
    $zone = ($row['insurance'] ?? '') === 'MUSA' ? (string) $row['department_aff'] : ''; ?>
                                    <tr>
                                        <td class="c-n"><?= $i ?></td>
                                        <td><?= $h($row['client_id']) ?></td>
                                        <td><?= $h($row['beneficiary']) ?></td>
                                        <td><?= $h($row['cell']) ?></td>
                                        <td><?= $h($row['village']) ?></td>
                                        <td><?= $h($sex) ?></td>
                                        <td><?= $h($dob) ?></td>
                                        <td><?= $h($age) ?></td>
                                        <td><?= $h($zone) ?></td>
                                        <td><?= $h($row['insurance']) ?></td>
                                        <td class="c-outcome"><?= $h(implode(' ', array_keys($d['outcome'][$key] ?? []))) ?></td>
                                        <td><?= $h($row['date']) ?></td>
                                        <td><?= $h($serviceNames[(int) $row['service']] ?? '') ?></td>
                                        <td class="c-list"><?= !empty($d['complaints'][$key]) ? $list($d['complaints'][$key]) : $miss('NO COMPLAINTS') ?></td>
                                        <td class="c-list"><?= $list(array_keys($d['diag'][$key] ?? [])) ?></td>
                                        <td class="c-list"><?= $list(array_keys($d['diag2'][$key] ?? [])) ?></td>
                                        <td class="c-list"><?= $qtyList($d['acts'][$key] ?? [], 'act') ?></td>
                                        <td class="c-list"><?= $qtyList($d['meds'][$key] ?? [], 'description') ?></td>
                                        <td class="c-list"><?php foreach ($d['exams'][$key] ?? [] as $e):
                                            $res = trim((string) $e['result']);
                                            $lab = $res === '1' ? '<span class="lr-pos">Positive</span>' : ($res === '3' ? '<span class="lr-neg">Negative</span>'
                                                 : ($res === '4' ? '<span class="lr-pos">Not Done</span>' : ($res === '2' ? '<span class="lr-val">' . $h($e['comment']) . '</span>'
                                                 : ($res !== '' ? '<span class="lr-pos">' . $h($res) . '</span>' : '<span class="na">no result</span>')))); ?>
                                            <div class="exam"><b>- <?= $h($e['act']) ?></b> (<?= $lab ?>)</div>
<?php endforeach; ?></td>
                                        <td><?= !empty($d['case'][$key]) ? $list(array_keys($d['case'][$key])) : $miss('NO CASE') ?></td>
                                        <td class="c-list"><?= $list(array_keys($d['consultant'][$key] ?? [])) ?></td>
                                        <td class="no-xls"><a class="rec-link" href="../care/patient-profile.php?client_id=<?= (int) $row['client_id'] ?>" target="_blank" rel="noopener">RECORDS</a></td>
                                    </tr>
<?php endforeach; ?>
                                </tbody>
<?php if ($ran && $rows): ?>
                                <tfoot>
                                    <tr class="c-foot">
                                        <th colspan="5"></th>
                                        <th>M: <?= $count['M'] ?><br>F: <?= $count['F'] ?><br>n-S: <?= $count['nS'] ?></th>
                                        <th colspan="2"></th>
                                        <th>Z: <?= $count['Z'] ?><br>HZ: <?= $count['HZ'] ?><br>HD: <?= $count['HD'] ?><br>n-Z: <?= $count['nZ'] ?></th>
                                        <th colspan="13"></th>
                                    </tr>
                                </tfoot>
<?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
<?php ms_shell_close(); ?>
    <script>
    (function () {
        'use strict';
        var tbl = document.getElementById('clientTbl');
        document.getElementById('btnPdf').addEventListener('click', function () { window.print(); });   // "Save as PDF" in the print dialog
        document.getElementById('btnExcel').addEventListener('click', function () {
            var copy = tbl.cloneNode(true);
            Array.prototype.forEach.call(copy.querySelectorAll('.no-xls'), function (c) { c.remove(); });
            Array.prototype.forEach.call(copy.querySelectorAll('th.c-period'), function (c) { c.colSpan = 21; });
            Array.prototype.forEach.call(copy.querySelectorAll('tfoot th[colspan="13"]'), function (c) { c.colSpan = 12; });
            var html = '<html><head><meta charset="utf-8"></head><body><h3>' + <?= json_encode('Client\'s records - ' . ($ran ? $services[$service] : '') . ' - ' . $p1 . ' to ' . $p2 . ($facilityName !== '' ? ' - ' . $facilityName : ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + '</h3>' + copy.outerHTML + '</body></html>';
            var a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob(['﻿' + html], { type: 'application/vnd.ms-excel' }));
            a.download = 'Client_records_' + <?= json_encode(($ran ? preg_replace('/[^A-Za-z0-9]+/', '-', $services[$service]) : '') . '_' . $p1 . '_' . $p2) ?> + '.xls';
            document.body.appendChild(a); a.click(); a.remove();
        });
    })();
    </script>
</body>

</html>
