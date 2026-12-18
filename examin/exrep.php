<?php
/* LAB / EXAM REPORTS, re-organised 18 Dec 2026.
   Same report as before (for one exam and a period: No, names, client ID, D.O.B, age, sex, order time, result,
   result time, lab tech, clinician), now on this page (was a new tab), with "All exams", summary, the tests still
   waiting for a result, search, Excel and print.
   Fixes: the client ID was always empty (read from a column the query did not select), so order time, result,
   result time and clinician were looked up with an empty ID; the clinician was the last lab order of the patient on
   any day (now: who ordered this exam that day); deleted results are left out; age on the day of the test (was to
   today); sex shown as M / F; one query instead of ~8 per line. exrep2.php / exrep3.php are left in place.
   Previous version: exrep.php.2026-12-18a.bak */
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}
include(__DIR__ . '/../link.php');
mysqli_set_charset($link, 'utf8mb4');
@set_time_limit(120);

$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$valid_day = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false; };
$q_all = function ($sql) use ($link) { $o = []; if ($r = @mysqli_query($link, $sql)) while ($x = mysqli_fetch_assoc($r)) $o[] = $x; return $o; };

$d1 = (string) ($_GET['date1'] ?? ($_POST['date1'] ?? date('Y-m-d')));
$d2 = (string) ($_GET['date2'] ?? ($_POST['date2'] ?? date('Y-m-d')));
if (!$valid_day($d1)) $d1 = date('Y-m-d');
if (!$valid_day($d2)) $d2 = date('Y-m-d');
if ($d1 > $d2) { $t = $d1; $d1 = $d2; $d2 = $t; }
$exam = (string) ($_GET['item_id'] ?? ($_POST['item_id'] ?? 'all'));
if ($exam !== 'all' && !ctype_digit($exam)) $exam = 'all';
$show = (string) ($_GET['show'] ?? 'results');                    // results | waiting
if (!in_array($show, ['results', 'waiting'], true)) $show = 'results';

// exams that have results (same list as before)
$exams = [];
foreach ($q_all("SELECT a.act_id, a.act FROM acts a WHERE a.type = 'laboratoire' AND a.act_id IN (SELECT DISTINCT exam_id FROM lab_results) ORDER BY a.act") as $x) $exams[(string) $x['act_id']] = trim($x['act']);
$exam_sql = $exam === 'all' ? '' : " AND r.exam_id = '" . (int) $exam . "'";
$exam_sql_o = $exam === 'all' ? '' : " AND o.item = '" . (int) $exam . "'";

$ord_ix = '';
if ($ixr = @mysqli_query($link, "SHOW INDEX FROM orders WHERE Column_name = 'date' AND Seq_in_index = 1")) {
    $best = '';
    while ($ixrow = mysqli_fetch_assoc($ixr)) { if ($best === '' || $ixrow['Key_name'] === 'idx_order_date') $best = $ixrow['Key_name']; }
    if ($best !== '') $ord_ix = ' FORCE INDEX (`' . str_replace('`', '', $best) . '`)';
}

/* ---- results (not deleted), one line per patient, day and exam (latest result wins) ---- */
$results = $q_all("SELECT r.test_id, r.client_id, r.exam_id, r.`date`, r.`time`, r.pos_neg_result, r.comment, r.lab_tech,
                          p.beneficiary, p.age AS birth, p.sex, p.district AS a_d, p.sector AS a_s, p.cellule AS a_c, p.village AS a_v
                   FROM lab_results r
                   JOIN (SELECT client_id, `date`, exam_id, MAX(test_id) AS last_id FROM lab_results r
                         WHERE r.`date` BETWEEN '$d1' AND '$d2' AND COALESCE(r.deleted, 0) = 0 $exam_sql
                         GROUP BY client_id, `date`, exam_id) l ON l.last_id = r.test_id
                   LEFT JOIN patients p ON p.patient_id = r.client_id
                   ORDER BY r.`date` ASC, r.`time` ASC");

/* ---- lab orders of the period (not deleted): order time + who ordered; those without a result = waiting ---- */
$orders = $q_all("SELECT o.client_id, o.`date`, o.item, MIN(o.`time`) AS t, MAX(o.`user`) AS u, MAX(p.beneficiary) AS beneficiary, MAX(p.age) AS birth, MAX(p.sex) AS sex,
                         MAX(p.district) AS a_d, MAX(p.sector) AS a_s, MAX(p.cellule) AS a_c, MAX(p.village) AS a_v
                  FROM orders o{$ord_ix} LEFT JOIN patients p ON p.patient_id = o.client_id
                  WHERE o.`date` BETWEEN '$d1' AND '$d2' AND o.type = 'laboratoire' AND o.deleted = 0 $exam_sql_o
                  GROUP BY o.client_id, o.`date`, o.item");
$order_of = [];
foreach ($orders as $o) $order_of[$o['client_id'] . '|' . $o['date'] . '|' . $o['item']] = $o;
$has_result = [];
foreach ($results as $r) $has_result[$r['client_id'] . '|' . $r['date'] . '|' . $r['exam_id']] = true;
$waiting = [];
foreach ($orders as $o) {
    if (!isset($has_result[$o['client_id'] . '|' . $o['date'] . '|' . $o['item']]) && (isset($exams[(string) $o['item']]) || $exam !== 'all')) $waiting[] = $o;
}

// names of lab techs and clinicians
$uids = [];
foreach ($results as $r) if (ctype_digit((string) $r['lab_tech'])) $uids[(int) $r['lab_tech']] = true;
foreach ($orders as $o) if (ctype_digit((string) $o['u'])) $uids[(int) $o['u']] = true;
$users = [];
if ($uids) foreach ($q_all("SELECT id, fullname, username FROM users WHERE id IN (" . implode(',', array_keys($uids)) . ")") as $x) $users[(int) $x['id']] = trim((string) $x['fullname']) !== '' ? $x['fullname'] : $x['username'];
/* 18 Dec 2026: patient address = village, cell, sector, district (names from the location tables) */
$place = ['d' => [], 's' => [], 'c' => [], 'v' => []]; $codes = ['d' => [], 's' => [], 'c' => [], 'v' => []];
foreach (array_merge($results, $orders) as $x) foreach (['d', 's', 'c', 'v'] as $k) if ((int) ($x['a_' . $k] ?? 0) > 0) $codes[$k][(int) $x['a_' . $k]] = true;
foreach (['d' => ['districts_client', 'district_id', 'district'], 's' => ['sectors_client', 'sector_id', 'sector'],
          'c' => ['cells_client', 'cell_id', 'cell'], 'v' => ['villages', 'village_id', 'village']] as $k => [$t, $idc, $nc]) {
    if (!$codes[$k]) continue;
    foreach ($q_all("SELECT `$idc` AS id, `$nc` AS nm FROM `$t` WHERE `$idc` IN (" . implode(',', array_keys($codes[$k])) . ")") as $x) $place[$k][(int) $x['id']] = $x['nm'];
}
$address = function ($x) use ($place) {
    $parts = [];
    foreach (['v', 'c', 's', 'd'] as $k) { $nm = $place[$k][(int) ($x['a_' . $k] ?? 0)] ?? ''; if ($nm !== '') $parts[] = $nm; }
    return implode(', ', $parts);
};
$uname = function ($u) use ($users) { return ctype_digit((string) $u) ? ($users[(int) $u] ?? '') : (string) $u; };
// exam names also for exams outside the list (orders)
$all_names = $exams;
$missing = [];
foreach ($waiting as $o) if (!isset($all_names[(string) $o['item']])) $missing[(int) $o['item']] = true;
if ($missing) foreach ($q_all("SELECT act_id, act FROM acts WHERE act_id IN (" . implode(',', array_keys($missing)) . ")") as $x) $all_names[(string) $x['act_id']] = trim($x['act']);

$age_label = function ($birth, $on) {
    if (!$birth || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $birth) || $birth === '0000-00-00') return '';
    try { $d = (new DateTime($birth))->diff(new DateTime($on)); } catch (Exception $e) { return ''; }
    if ($d->invert) return '';
    return $d->y >= 1 ? $d->y . ' y' : ($d->m >= 1 ? $d->m . ' m' : $d->d . ' d');
};
$dob_label = function ($birth) { return ($birth && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $birth) && $birth !== '0000-00-00') ? date('d/m/Y', strtotime($birth)) : ''; };
$sex_label = function ($s) { return (int) $s === 1 ? 'M' : ((int) $s === 2 ? 'F' : ''); };
$res_info = function ($r) {
    $c = (string) $r['pos_neg_result'];
    if ($c === '1') return ['Positive', 'pos', trim((string) $r['comment'])];
    if ($c === '3') return ['Negative', 'neg', trim((string) $r['comment'])];
    if ($c === '4') return ['Not done', 'nd', trim((string) $r['comment'])];
    return ['', 'txt', trim((string) $r['comment']) !== '' ? trim((string) $r['comment']) : $c];
};

/* ---- summary ---- */
$sum = ['pos' => 0, 'neg' => 0, 'nd' => 0, 'txt' => 0];
$by_exam = [];
foreach ($results as $r) {
    [, $k] = $res_info($r);
    $sum[$k]++;
    $nm = $all_names[(string) $r['exam_id']] ?? ('Exam ' . $r['exam_id']);
    $by_exam[$nm] = $by_exam[$nm] ?? ['n' => 0, 'pos' => 0];
    $by_exam[$nm]['n']++;
    if ($k === 'pos') $by_exam[$nm]['pos']++;
}
uasort($by_exam, function ($a, $b) { return $b['n'] <=> $a['n']; });

/* ---- Excel (CSV) ---- */
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="Lab_' . ($show === 'waiting' ? 'waiting_' : '') . $d1 . '_' . $d2 . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $n = 0;
    if ($show === 'waiting') {
        fputcsv($out, ['No', 'Date', 'Exam', 'Names', 'Client ID', 'D.O.B', 'Age', 'Sex', 'Address', 'Order time', 'Clinician']);
        foreach ($waiting as $o) fputcsv($out, [++$n, $o['date'], $all_names[(string) $o['item']] ?? $o['item'], $o['beneficiary'], $o['client_id'], $dob_label($o['birth']), $age_label($o['birth'], $o['date']), $sex_label($o['sex']), $address($o), $o['t'] ? date('H:i', strtotime($o['t'])) : '', $uname($o['u'])]);
    } else {
        fputcsv($out, ['No', 'Date', 'Exam', 'Names', 'Client ID', 'D.O.B', 'Age', 'Sex', 'Address', 'Order time', 'Result', 'Result time', 'Lab tech', 'Clinician']);
        foreach ($results as $r) {
            $o = $order_of[$r['client_id'] . '|' . $r['date'] . '|' . $r['exam_id']] ?? null;
            [$lbl, , $txt] = $res_info($r);
            fputcsv($out, [++$n, $r['date'], $all_names[(string) $r['exam_id']] ?? $r['exam_id'], $r['beneficiary'], $r['client_id'], $dob_label($r['birth']), $age_label($r['birth'], $r['date']), $sex_label($r['sex']), $address($r),
                           $o && $o['t'] ? date('H:i', strtotime($o['t'])) : '', trim($lbl . ($lbl !== '' && $txt !== '' ? ' - ' : '') . $txt), $r['time'] ? date('H:i', strtotime($r['time'])) : '', $uname($r['lab_tech']), $o ? $uname($o['u']) : '']);
        }
    }
    fclose($out);
    exit;
}
$qs = function (array $over = []) use ($d1, $d2, $exam, $show) {
    return '?' . http_build_query(array_merge(['item_id' => $exam, 'date1' => $d1, 'date2' => $d2, 'show' => $show], $over));
};
$title_exam = $exam === 'all' ? 'All exams' : ($all_names[$exam] ?? 'Exam ' . $exam);
$facility = '';
if (is_file(__DIR__ . '/../config/facility_name.php')) { require_once __DIR__ . '/../config/facility_name.php'; if (function_exists('medisoft_facility_label')) $facility = medisoft_facility_label(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <title>Lab Reports - Medisoft</title>
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <style>
        :root { --blue: #1D5FC4; --line: #e2e8f0; --muted: #64748b; --ink: #0f172a; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 14px; background: #F3F6FB; font-family: "Segoe UI", system-ui, -apple-system, Arial, sans-serif; font-size: 13.5px; color: var(--ink); }
        .head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 12px 16px; border-radius: 12px; color: #fff;
                background: linear-gradient(135deg, #1F3B70 0%, #1D5FC4 60%, #2C7BE5 100%); box-shadow: 0 8px 20px rgba(27, 59, 111, .18); margin-bottom: 12px; }
        .head h1 { margin: 0; font-size: 19px; font-weight: 800; }
        .head p { margin: 2px 0 0; font-size: 12px; opacity: .9; }
        .filters { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; background: #fff; padding: 6px 8px; border-radius: 10px; color: var(--ink); }
        .filters label { color: var(--muted); font-size: 11.5px; font-weight: 800; text-transform: uppercase; }
        .filters select { max-width: 260px; }
        select, input[type=date], input[type=text] { padding: 6px 9px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-family: inherit; background: #fff; color: var(--ink); }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: var(--ink);
               font-size: 12.5px; font-weight: 700; cursor: pointer; text-decoration: none; }
        .btn-primary { background: var(--blue); border-color: var(--blue); color: #fff; }
        .dash { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)) 1.7fr; gap: 10px; margin-bottom: 12px; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        a.card { text-decoration: none; color: inherit; display: block; }
        a.card:hover { border-color: #93c5fd; }
        .card.on { border-color: var(--blue); box-shadow: 0 0 0 2px #bfdbfe; }
        .card .t { font-size: 10.5px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: .3px; }
        .card .v { font-size: 20px; font-weight: 800; margin-top: 2px; }
        .card .s { font-size: 11px; color: var(--muted); margin-top: 2px; }
        .top .br { display: grid; grid-template-columns: minmax(0, 1fr) 80px 40px; gap: 8px; align-items: center; font-size: 12px; margin: 3px 0; }
        .top .bl { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #334155; font-weight: 600; }
        .top .bt { height: 8px; background: #f1f5f9; border-radius: 5px; overflow: hidden; }
        .top .bf { display: block; height: 100%; background: #06b6d4; border-radius: 5px; }
        .top .bv { text-align: right; font-weight: 800; }
        .panel { background: #fff; border: 1px solid var(--line); border-radius: 10px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; padding: 10px 14px; border-bottom: 1px solid var(--line); }
        .tools .l { font-size: 14.5px; font-weight: 800; }
        .tools .r { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .tools input[type=text] { width: 220px; }
        .wrap { overflow-x: auto; }
        table.lr { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        table.lr th, table.lr td { border: 1px solid #94a3b8; padding: 5px 7px; vertical-align: top; }
        table.lr thead th { background: #e8eef8; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .2px; text-align: left; white-space: nowrap; }
        table.lr tr.day td { background: #1F3B70; color: #fff; font-weight: 800; text-align: center; letter-spacing: .3px; }
        table.lr tbody tr:not(.day):hover td { background: #f8fbff; }
        table.lr td.c { text-align: center; white-space: nowrap; }
        .sub { font-size: 11px; color: var(--muted); }
        .rs { display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 800; text-transform: uppercase; }
        .rs.pos { background: #fee2e2; color: #b91c1c; } .rs.neg { background: #dcfce7; color: #15803d; } .rs.nd { background: #fef3c7; color: #92400e; }
        .rt { color: #1e3a8a; font-weight: 600; }
        .ex { font-weight: 700; color: #0e7490; }
        table.lr td.ad { font-size: 11.5px; color: #334155; min-width: 130px; max-width: 170px; }
        .wait { display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 800; background: #fef3c7; color: #92400e; }
        .empty { padding: 30px; text-align: center; color: var(--muted); }
        .print-head { display: none; }
        @media (max-width: 1050px) { .dash { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media print {
            body { background: #fff; padding: 0; font-size: 10.5px; }
            .head, .dash, .tools .r, .no-print { display: none !important; }
            .print-head { display: block; text-align: center; margin-bottom: 8px; }
            .print-head h2 { margin: 4px 0; font-size: 15px; }
            .panel { border: 0; box-shadow: none; }
            .rs, table.lr tr.day td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { size: A4 landscape; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="head">
        <div>
            <h1><i class="fas fa-microscope"></i> Lab Reports</h1>
            <p><?= $h($title_exam) ?> &middot; <b><?= $h(date('d M Y', strtotime($d1))) ?><?= $d1 !== $d2 ? ' &ndash; ' . $h(date('d M Y', strtotime($d2))) : '' ?></b></p>
        </div>
        <form class="filters" method="get" action="exrep.php">
            <label for="item_id">Exam</label>
            <select name="item_id" id="item_id">
                <option value="all" <?= $exam === 'all' ? 'selected' : '' ?>>All exams</option>
                <?php foreach ($exams as $id => $nm): ?><option value="<?= $h($id) ?>" <?= (string) $id === $exam ? 'selected' : '' ?>><?= $h($nm) ?></option><?php endforeach; ?>
            </select>
            <label>From</label><input type="date" name="date1" value="<?= $h($d1) ?>">
            <label>To</label><input type="date" name="date2" value="<?= $h($d2) ?>">
            <input type="hidden" name="show" value="<?= $h($show) ?>">
            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Show</button>
        </form>
    </div>

    <div class="dash">
        <a class="card<?= $show === 'results' ? ' on' : '' ?>" href="<?= $h($qs(['show' => 'results'])) ?>"><div class="t">Results</div><div class="v"><?= number_format(count($results)) ?></div><div class="s">Tests with a result</div></a>
        <div class="card"><div class="t">Positive</div><div class="v" style="color:#b91c1c"><?= number_format($sum['pos']) ?></div><div class="s"><?php $pn = $sum['pos'] + $sum['neg']; echo $pn ? round($sum['pos'] / $pn * 100, 1) . '% of positive / negative' : '&nbsp;'; ?></div></div>
        <div class="card"><div class="t">Negative</div><div class="v" style="color:#15803d"><?= number_format($sum['neg']) ?></div><div class="s">&nbsp;</div></div>
        <div class="card"><div class="t">Written results</div><div class="v" style="color:#1e3a8a"><?= number_format($sum['txt']) ?></div><div class="s">Values / comments<?= $sum['nd'] ? ' &middot; ' . $sum['nd'] . ' not done' : '' ?></div></div>
        <a class="card<?= $show === 'waiting' ? ' on' : '' ?>" href="<?= $h($qs(['show' => 'waiting'])) ?>"><div class="t">Waiting for result</div><div class="v" style="color:#b45309"><?= number_format(count($waiting)) ?></div><div class="s">Ordered, no result yet &middot; click to see</div></a>
        <div class="card top"><div class="t">Most requested</div>
            <?php $mx = $by_exam ? reset($by_exam)['n'] : 0; foreach (array_slice($by_exam, 0, 5, true) as $nm => $v): ?>
                <div class="br"><span class="bl" title="<?= $h($nm) ?>"><?= $h($nm) ?></span><span class="bt"><span class="bf" style="width:<?= $mx ? max(3, round($v['n'] / $mx * 100)) : 0 ?>%"></span></span><span class="bv"><?= $v['n'] ?></span></div>
            <?php endforeach; ?>
            <?php if (!$by_exam): ?><div class="s">No result in this period.</div><?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="print-head">
            <div><?= $h(mb_strtoupper($facility)) ?></div>
            <h2><?= $h(mb_strtoupper($title_exam)) ?> <?= $show === 'waiting' ? '&ndash; WAITING FOR RESULT' : 'REPORT' ?> OF THE <?= $h(date('d/m/Y', strtotime($d1))) ?> TO THE <?= $h(date('d/m/Y', strtotime($d2))) ?></h2>
        </div>
        <div class="tools">
            <div class="l"><?= $show === 'waiting' ? 'Waiting for result' : 'Results' ?> &middot; <?= $h($title_exam) ?></div>
            <div class="r">
                <input type="text" id="q" placeholder="Search name, ID, address, result" autocomplete="off">
                <a class="btn" href="<?= $h($qs(['export' => 'csv'])) ?>"><i class="fas fa-file-excel" style="color:#16a34a"></i> Excel</a>
                <button class="btn" type="button" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
        <div class="wrap">
        <?php if ($show === 'waiting'): ?>
            <table class="lr">
                <thead><tr><th style="width:40px">No</th><?php if ($exam === 'all'): ?><th>Exam</th><?php endif; ?><th>Names</th><th>Client ID</th><th>D.O.B</th><th>Age</th><th>Sex</th><th>Address</th><th>Order time</th><th>Status</th><th>Clinician</th></tr></thead>
                <tbody id="tb">
                <?php $n = 0; $last = null; $cols = $exam === 'all' ? 11 : 10; foreach ($waiting as $o): if ($o['date'] !== $last): $last = $o['date']; ?>
                    <tr class="day"><td colspan="<?= $cols ?>"><?= $h(date('l d/m/Y', strtotime($o['date']))) ?></td></tr>
                <?php endif; $n++; ?>
                    <tr data-q="<?= $h(mb_strtolower($o['beneficiary'] . ' ' . $o['client_id'] . ' ' . $address($o) . ' ' . ($all_names[(string) $o['item']] ?? ''))) ?>">
                        <td class="c"><?= $n ?></td>
                        <?php if ($exam === 'all'): ?><td class="ex"><?= $h($all_names[(string) $o['item']] ?? $o['item']) ?></td><?php endif; ?>
                        <td><b><?= $h($o['beneficiary']) ?></b></td>
                        <td class="c"><?= $h($o['client_id']) ?></td>
                        <td class="c"><?= $h($dob_label($o['birth'])) ?></td>
                        <td class="c"><?= $h($age_label($o['birth'], $o['date'])) ?></td>
                        <td class="c"><?= $sex_label($o['sex']) ?></td>
                        <td class="ad"><?= $h($address($o)) ?: '<span class="sub">-</span>' ?></td>
                        <td class="c"><?= $o['t'] ? $h(date('H:i', strtotime($o['t']))) : '' ?></td>
                        <td class="c"><span class="wait">No result yet</span></td>
                        <td><?= $h($uname($o['u'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$waiting): ?><tr><td colspan="<?= $cols ?>" class="empty">No test waiting for a result in this period.</td></tr><?php endif; ?>
                </tbody>
            </table>
        <?php else: ?>
            <table class="lr">
                <thead><tr><th style="width:40px">No</th><?php if ($exam === 'all'): ?><th>Exam</th><?php endif; ?><th>Names</th><th>Client ID</th><th>D.O.B</th><th>Age</th><th>Sex</th><th>Address</th><th>Order time</th><th>Results</th><th>Result time</th><th>Lab tech.</th><th>Clinician (consultant)</th></tr></thead>
                <tbody id="tb">
                <?php $n = 0; $last = null; $cols = $exam === 'all' ? 13 : 12; foreach ($results as $r): if ($r['date'] !== $last): $last = $r['date']; ?>
                    <tr class="day"><td colspan="<?= $cols ?>"><?= $h(date('l d/m/Y', strtotime($r['date']))) ?></td></tr>
                <?php endif; $n++;
                    $o = $order_of[$r['client_id'] . '|' . $r['date'] . '|' . $r['exam_id']] ?? null;
                    [$lbl, $kind, $txt] = $res_info($r); ?>
                    <tr data-q="<?= $h(mb_strtolower($r['beneficiary'] . ' ' . $r['client_id'] . ' ' . $address($r) . ' ' . $lbl . ' ' . $txt . ' ' . ($all_names[(string) $r['exam_id']] ?? ''))) ?>">
                        <td class="c"><?= $n ?></td>
                        <?php if ($exam === 'all'): ?><td class="ex"><?= $h($all_names[(string) $r['exam_id']] ?? $r['exam_id']) ?></td><?php endif; ?>
                        <td><b><?= $h($r['beneficiary']) ?></b></td>
                        <td class="c"><?= $h($r['client_id']) ?></td>
                        <td class="c"><?= $h($dob_label($r['birth'])) ?></td>
                        <td class="c"><?= $h($age_label($r['birth'], $r['date'])) ?></td>
                        <td class="c"><?= $sex_label($r['sex']) ?></td>
                        <td class="ad"><?= $h($address($r)) ?: '<span class="sub">-</span>' ?></td>
                        <td class="c"><?= $o && $o['t'] ? $h(date('H:i', strtotime($o['t']))) : '<span class="sub">-</span>' ?></td>
                        <td><?php if ($lbl !== ''): ?><span class="rs <?= $kind ?>"><?= $h($lbl) ?></span><?php endif; ?><?php if ($txt !== ''): ?> <span class="rt"><?= $h($txt) ?></span><?php endif; ?></td>
                        <td class="c"><?= $r['time'] ? $h(date('H:i', strtotime($r['time']))) : '' ?></td>
                        <td><?= $h($uname($r['lab_tech'])) ?></td>
                        <td><?= $o ? $h($uname($o['u'])) : '<span class="sub">-</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$results): ?><tr><td colspan="<?= $cols ?>" class="empty">No result in this period.</td></tr><?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <div class="empty no-print" id="noMatch" hidden>Nothing matches your search.</div>
        </div>
    </div>
    <script>
    (function () {
        var q = document.getElementById('q'), tb = document.getElementById('tb'), nm = document.getElementById('noMatch');
        if (!q || !tb) return;
        q.addEventListener('input', function () {
            var t = q.value.trim().toLowerCase(), shown = 0, rows = tb.querySelectorAll('tr');
            var lastDay = null, dayHas = false;
            rows.forEach(function (tr) {
                if (tr.classList.contains('day')) { if (lastDay) lastDay.hidden = !dayHas; lastDay = tr; dayHas = false; return; }
                if (!tr.dataset.q) return;
                var ok = !t || tr.dataset.q.indexOf(t) > -1;
                tr.hidden = !ok; if (ok) { shown++; dayHas = true; }
            });
            if (lastDay) lastDay.hidden = !dayHas;
            nm.hidden = shown > 0 || !t;
        });
    })();
    </script>
</body>
</html>
