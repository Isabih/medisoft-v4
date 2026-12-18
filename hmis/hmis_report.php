<?php
/* DIAGNOSTICS' REPORT (HMIS), re-organised 18 Dec 2026.
   Same report as before (diagnoses counted by age group and sex for a period: 0 - 7 days, 7 days - 2 months,
   2 months - 5 years, OPD 5 - 19 / 20 - 39 / 40 + ; Male / Female), now on this page instead of a new tab.
   Speed: one grouped query instead of one query per diagnosis and per column (hundreds per report).
   Fixes: OPD "Male 5 - 19" counted women; 0 - 7 days joined patients on the wrong column (newborns missing);
   ages between groups (19 - 20 y, 39 - 40 y, 4.85 - 5 y) were not counted; deleted diagnoses were counted.
   The old result pages hmis2.php - hmis5.php are left in place. Previous version: hmis_report.php.2026-12-18a.bak */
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

// period (GET from this page; POST date1 / date2 / item still accepted from old links)
$d1 = (string) ($_GET['date1'] ?? ($_POST['date1'] ?? date('Y-m-01')));
$d2 = (string) ($_GET['date2'] ?? ($_POST['date2'] ?? date('Y-m-d')));
if (!$valid_day($d1)) $d1 = date('Y-m-01');
if (!$valid_day($d2)) $d2 = date('Y-m-d');
if ($d1 > $d2) { $t = $d1; $d1 = $d2; $d2 = $t; }

/* age groups: [label, section]. Age on the day of the diagnosis. */
$groups = [
    'd7'   => ['0 - 7 days',          'Under 5'],
    'm2'   => ['7 days - 2 months',   'Under 5'],
    'y5'   => ['2 months - 5 years',  'Under 5'],
    'o519' => ['5 - 19 years',        'OPD'],
    'o2039'=> ['20 - 39 years',       'OPD'],
    'o40'  => ['40 years +',          'OPD'],
];
$views = ['all' => 'All age groups', 'hmis2' => '0 - 7 Days', 'hmis3' => '7 Days - 2 Months', 'hmis4' => '2 Months - 5 Years', 'hmis5' => 'OPD (5 years +)'];
$view = (string) ($_GET['item'] ?? ($_POST['item'] ?? 'all'));
if (!isset($views[$view])) $view = 'all';
$view_groups = ['all' => array_keys($groups), 'hmis2' => ['d7'], 'hmis3' => ['m2'], 'hmis4' => ['y5'], 'hmis5' => ['o519', 'o2039', 'o40']][$view];

/* ---- 18 Dec 2026: patients behind one number (click on a count) ----
   GET list=1 & ids=<diag ids> & grp=<group or all> & sex=M|F|all & date1 & date2  ->  JSON */
if (($_GET['list'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    $ids = array_filter(array_map('intval', explode(',', (string) ($_GET['ids'] ?? ''))));
    $grp = (string) ($_GET['grp'] ?? 'all');
    $sx  = (string) ($_GET['sex'] ?? 'all');
    $allowed_grp = $grp === 'all' ? $view_groups : (isset($groups[$grp]) ? [$grp] : []);
    if (!$ids || !$allowed_grp || !in_array($sx, ['M', 'F', 'all'], true)) { echo json_encode(['ok' => false, 'error' => 'Bad request']); exit; }
    $grp_case_l = "CASE WHEN DATEDIFF(dc.`date`, p.age) <= 7 THEN 'd7' WHEN DATEDIFF(dc.`date`, p.age) <= 60 THEN 'm2'
                   WHEN TIMESTAMPDIFF(YEAR, p.age, dc.`date`) < 5 THEN 'y5' WHEN TIMESTAMPDIFF(YEAR, p.age, dc.`date`) < 20 THEN 'o519'
                   WHEN TIMESTAMPDIFF(YEAR, p.age, dc.`date`) < 40 THEN 'o2039' ELSE 'o40' END";
    $sex_sql = $sx === 'M' ? ' AND p.sex = 1' : ($sx === 'F' ? ' AND p.sex = 2' : ' AND p.sex IN (1, 2)');
    $sql = "SELECT dc.client_id, dc.`date`, MIN(dc.`time`) AS t, MAX(dc.`user`) AS u, MAX(dc.service) AS svc,
                   MAX(p.beneficiary) AS name, MAX(p.sex) AS sex, MAX(p.age) AS birth, MAX(p.tel) AS tel, MAX(p.insurance_code) AS code,
                   $grp_case_l AS grp
            FROM diag_client dc JOIN patients p ON p.patient_id = dc.client_id
            WHERE dc.diag_id IN (" . implode(',', $ids) . ") AND dc.`date` BETWEEN '$d1' AND '$d2' AND COALESCE(dc.deleted, 0) = 0
              AND p.age IS NOT NULL AND p.age <> '' AND p.age <> '0000-00-00' AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' AND DATEDIFF(dc.`date`, p.age) >= 0
              $sex_sql
            GROUP BY dc.client_id, dc.`date`
            HAVING grp IN ('" . implode("','", $allowed_grp) . "')
            ORDER BY dc.`date` ASC, t ASC";
    $list = []; $uids = []; $svcs = [];
    if ($res = mysqli_query($link, $sql)) while ($x = mysqli_fetch_assoc($res)) { $list[] = $x; if (ctype_digit((string) $x['u'])) $uids[(int) $x['u']] = true; }
    $users = [];
    if ($uids && ($res = mysqli_query($link, "SELECT id, fullname, username FROM users WHERE id IN (" . implode(',', array_keys($uids)) . ")"))) while ($x = mysqli_fetch_assoc($res)) $users[(int) $x['id']] = trim((string) $x['fullname']) !== '' ? $x['fullname'] : $x['username'];
    if ($res = mysqli_query($link, "SELECT id, service FROM services")) while ($x = mysqli_fetch_assoc($res)) $svcs[(int) $x['id']] = $x['service'];
    $out = [];
    foreach ($list as $x) {
        $age = '';
        try { $dd = (new DateTime($x['birth']))->diff(new DateTime($x['date'])); $age = $dd->y >= 1 ? $dd->y . ' y' : ($dd->m >= 1 ? $dd->m . ' m' : $dd->d . ' d'); } catch (Exception $e) {}
        $out[] = ['date' => date('d/m/Y', strtotime($x['date'])), 'id' => $x['client_id'], 'name' => $x['name'], 'sex' => (int) $x['sex'] === 1 ? 'M' : 'F',
                  'age' => $age, 'group' => $groups[$x['grp']][0] ?? '', 'tel' => $x['tel'], 'code' => $x['code'],
                  'service' => $svcs[(int) $x['svc']] ?? '', 'nurse' => $users[(int) $x['u']] ?? (string) $x['u']];
    }
    $dn = mysqli_fetch_row(mysqli_query($link, "SELECT french FROM diags WHERE id = " . (int) $ids[0]));
    echo json_encode(['ok' => true, 'diagnosis' => $dn[0] ?? '', 'group' => $grp === 'all' ? $views[$view] : $groups[$grp][0],
                      'sex' => $sx === 'M' ? 'Male' : ($sx === 'F' ? 'Female' : 'Male and female'), 'patients' => $out], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---- one query: count of (not deleted) diagnoses per diagnosis, age group and sex ---- */
/* 18 Dec 2026: a diagnosis entered twice for the same patient on the same day counts once (DISTINCT below), and
   diagnoses with the same name under two codes in `diags` are shown on one line (grouped by name). */
$age_ok = "p.age IS NOT NULL AND p.age <> '' AND p.age <> '0000-00-00' AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' AND DATEDIFF(dc.`date`, p.age) >= 0";
$grp_case = "CASE
                     WHEN DATEDIFF(dc.`date`, p.age) <= 7  THEN 'd7'
                     WHEN DATEDIFF(dc.`date`, p.age) <= 60 THEN 'm2'
                     WHEN TIMESTAMPDIFF(YEAR, p.age, dc.`date`) < 5  THEN 'y5'
                     WHEN TIMESTAMPDIFF(YEAR, p.age, dc.`date`) < 20 THEN 'o519'
                     WHEN TIMESTAMPDIFF(YEAR, p.age, dc.`date`) < 40 THEN 'o2039'
                     ELSE 'o40'
                   END";
$sql = "SELECT x.name, x.grp, x.sex, COUNT(*) AS n
        FROM (
            SELECT DISTINCT dc.client_id, dc.`date`, TRIM(d.french) AS name, p.sex, $grp_case AS grp
            FROM diag_client dc
            JOIN patients p ON p.patient_id = dc.client_id
            JOIN diags d ON d.id = dc.diag_id AND TRIM(d.french) <> ''
            WHERE dc.`date` BETWEEN '$d1' AND '$d2' AND COALESCE(dc.deleted, 0) = 0 AND $age_ok
        ) x
        GROUP BY x.name, x.grp, x.sex";
// all codes of each diagnosis name (some names exist under two codes)
$codes_by_name = [];
if ($res = mysqli_query($link, "SELECT TRIM(french) AS name, GROUP_CONCAT(id) AS ids FROM diags WHERE TRIM(french) <> '' GROUP BY TRIM(french)")) {
    while ($r = mysqli_fetch_assoc($res)) $codes_by_name[mb_strtolower($r['name'])] = $r['ids'];
}
$t0 = microtime(true);
$data = []; $names = []; $ids_of = [];
if ($res = mysqli_query($link, $sql)) {
    while ($r = mysqli_fetch_assoc($res)) {
        $sx = (int) $r['sex'] === 1 ? 'M' : ((int) $r['sex'] === 2 ? 'F' : null);
        if ($sx === null) continue;
        $key = mb_strtolower($r['name']);
        $names[$key] = $r['name'];
        foreach (explode(',', $codes_by_name[$key] ?? '') as $one) if ((int) $one > 0) $ids_of[$key][(int) $one] = true;
        $data[$key][$r['grp']][$sx] = ($data[$key][$r['grp']][$sx] ?? 0) + (int) $r['n'];
    }
}
// diagnoses recorded for patients without a valid date of birth (not in any age group): shown so they are not lost
$no_age = (int) (mysqli_fetch_row(mysqli_query($link, "SELECT COUNT(*) FROM diag_client dc JOIN patients p ON p.patient_id = dc.client_id
        WHERE dc.`date` BETWEEN '$d1' AND '$d2' AND COALESCE(dc.deleted, 0) = 0
          AND (p.age IS NULL OR p.age = '' OR p.age = '0000-00-00' OR p.age NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' OR DATEDIFF(dc.`date`, p.age) < 0)"))[0] ?? 0);
$ms = round((microtime(true) - $t0) * 1000);

// rows for the chosen view: only diagnoses with at least one case there, sorted by name (as before)
$rows = []; $col_tot = []; $grand = 0;
foreach ($data as $id => $byg) {
    $sum = 0;
    foreach ($view_groups as $g) foreach (['M', 'F'] as $sx) $sum += $byg[$g][$sx] ?? 0;
    if ($sum === 0) continue;
    $rows[] = ['id' => implode(',', array_keys($ids_of[$id])), 'name' => $names[$id], 'c' => $byg, 'total' => $sum];
    foreach ($view_groups as $g) foreach (['M', 'F'] as $sx) $col_tot[$g][$sx] = ($col_tot[$g][$sx] ?? 0) + ($byg[$g][$sx] ?? 0);
    $grand += $sum;
}
$sort = (string) ($_GET['sort'] ?? 'name');
usort($rows, $sort === 'count'
    ? function ($a, $b) { return $b['total'] <=> $a['total'] ?: strcasecmp($a['name'], $b['name']); }
    : function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
$male = 0; $female = 0;
foreach ($col_tot as $g => $v) { $male += $v['M'] ?? 0; $female += $v['F'] ?? 0; }

/* ---- Excel (CSV) ---- */
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="Diagnostics_' . $d1 . '_' . $d2 . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $head = ['No', 'Diagnosis'];
    foreach ($view_groups as $g) { $head[] = $groups[$g][0] . ' M'; $head[] = $groups[$g][0] . ' F'; }
    $head[] = 'Total';
    fputcsv($out, $head);
    $n = 0;
    foreach ($rows as $r) {
        $line = [++$n, $r['name']];
        foreach ($view_groups as $g) { $line[] = $r['c'][$g]['M'] ?? 0; $line[] = $r['c'][$g]['F'] ?? 0; }
        $line[] = $r['total'];
        fputcsv($out, $line);
    }
    $line = ['', 'Total'];
    foreach ($view_groups as $g) { $line[] = $col_tot[$g]['M'] ?? 0; $line[] = $col_tot[$g]['F'] ?? 0; }
    $line[] = $grand;
    fputcsv($out, $line);
    fclose($out);
    exit;
}
$qs = function (array $over = []) use ($d1, $d2, $view, $sort) {
    return '?' . http_build_query(array_merge(['date1' => $d1, 'date2' => $d2, 'item' => $view, 'sort' => $sort], $over));
};
$sections = [];
foreach ($view_groups as $g) $sections[$groups[$g][1]][] = $g;
$top = $rows; usort($top, function ($a, $b) { return $b['total'] <=> $a['total']; }); $top = array_slice($top, 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <title>Diagnostics' Report - Medisoft</title>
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
        select, input[type=date], input[type=text] { padding: 6px 9px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-family: inherit; background: #fff; color: var(--ink); }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: var(--ink);
               font-size: 12.5px; font-weight: 700; cursor: pointer; text-decoration: none; }
        .btn-primary { background: var(--blue); border-color: var(--blue); color: #fff; }
        .dash { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)) 1.6fr; gap: 10px; margin-bottom: 12px; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .card .t { font-size: 10.5px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: .3px; }
        .card .v { font-size: 20px; font-weight: 800; margin-top: 2px; }
        .card .s { font-size: 11px; color: var(--muted); margin-top: 2px; }
        .top .br { display: grid; grid-template-columns: minmax(0, 1fr) 90px 34px; gap: 8px; align-items: center; font-size: 12px; margin: 3px 0; }
        .top .bl { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #334155; font-weight: 600; }
        .top .bt { height: 8px; background: #f1f5f9; border-radius: 5px; overflow: hidden; }
        .top .bf { display: block; height: 100%; background: #10b981; border-radius: 5px; }
        .top .bv { text-align: right; font-weight: 800; }
        .panel { background: #fff; border: 1px solid var(--line); border-radius: 10px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; padding: 10px 14px; border-bottom: 1px solid var(--line); }
        .tools .l { font-size: 14.5px; font-weight: 800; }
        .tools .r { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .tools input[type=text] { width: 230px; }
        .wrap { overflow-x: auto; }
        table.dg { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        table.dg th, table.dg td { border: 1px solid #94a3b8; padding: 5px 7px; }
        table.dg thead th { background: #e8eef8; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .2px; text-align: center; }
        table.dg thead tr.sec th { background: #1F3B70; color: #fff; }
        table.dg thead tr.grp th { background: #dbe6f7; }
        table.dg td.n { text-align: right; width: 58px; }
        table.dg td.z { color: #cbd5e1; }
        table.dg td.tot, table.dg th.tot { background: #eef4ff; font-weight: 800; color: var(--blue); }
        table.dg tbody tr:hover td { background: #f8fbff; }
        table.dg tfoot td { background: #f1f5f9; font-weight: 800; }
        table.dg td.nm { font-weight: 600; }
        a.cnt { color: inherit; text-decoration: none; border-bottom: 1px dashed #94a3b8; padding: 0 2px; border-radius: 3px; }
        a.cnt:hover { background: #dbeafe; color: var(--blue); border-bottom-color: var(--blue); }
        td.tot a.cnt { color: var(--blue); }
        .md { position: fixed; inset: 0; background: rgba(15, 23, 42, .55); display: none; align-items: center; justify-content: center; z-index: 50; }
        .md.open { display: flex; }
        .mbox { background: #fff; border-radius: 12px; width: min(1000px, 95vw); max-height: 86vh; display: flex; flex-direction: column; box-shadow: 0 20px 50px rgba(0,0,0,.25); }
        .mhead { padding: 12px 16px; border-radius: 12px 12px 0 0; background: linear-gradient(135deg, #1F3B70 0%, #1D5FC4 60%, #2C7BE5 100%); color: #fff; display: flex; justify-content: space-between; gap: 12px; align-items: center; }
        .mhead h3 { margin: 0; font-size: 15.5px; font-weight: 800; }
        .mhead p { margin: 2px 0 0; font-size: 12px; opacity: .9; }
        .mx { background: rgba(255,255,255,.15); border: 0; color: #fff; width: 30px; height: 30px; border-radius: 8px; font-size: 16px; cursor: pointer; }
        .mbody { overflow: auto; }
        table.pl { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        table.pl th, table.pl td { border: 1px solid #cbd5e1; padding: 5px 8px; text-align: left; }
        table.pl th { position: sticky; top: 0; background: #e8eef8; font-size: 10.5px; text-transform: uppercase; font-weight: 800; }
        table.pl .sub { font-size: 11px; color: var(--muted); }
        .empty { padding: 30px; text-align: center; color: var(--muted); }
        .note { margin: 8px 14px 12px; font-size: 11.5px; color: var(--muted); }
        .note b { color: #b45309; }
        @media (max-width: 1000px) { .dash { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media print {
            body { background: #fff; padding: 0; font-size: 10.5px; }
            .head { background: none !important; color: #000; box-shadow: none; padding: 0 0 6px; border-bottom: 2px solid #000; border-radius: 0; }
            .filters, .tools .r, .no-print { display: none !important; }
            .card, .panel { box-shadow: none; }
            table.dg thead tr.sec th { color: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .bf { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { size: A4 landscape; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="head">
        <div>
            <h1><i class="fas fa-stethoscope"></i> Diagnostics' Report</h1>
            <p>Diagnoses by age group and sex, <b><?= $h(date('d M Y', strtotime($d1))) ?> &ndash; <?= $h(date('d M Y', strtotime($d2))) ?></b></p>
        </div>
        <form class="filters" method="get" action="hmis_report.php">
            <label for="item">Report</label>
            <select name="item" id="item">
                <?php foreach ($views as $k => $lbl): ?><option value="<?= $k ?>" <?= $k === $view ? 'selected' : '' ?>><?= $h($lbl) ?></option><?php endforeach; ?>
            </select>
            <label>From</label><input type="date" name="date1" value="<?= $h($d1) ?>">
            <label>To</label><input type="date" name="date2" value="<?= $h($d2) ?>">
            <input type="hidden" name="sort" value="<?= $h($sort) ?>">
            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Show</button>
        </form>
    </div>

    <div class="dash">
        <div class="card"><div class="t">Diagnoses</div><div class="v"><?= number_format($grand) ?></div><div class="s"><?= $h($views[$view]) ?></div></div>
        <div class="card"><div class="t">Different diagnoses</div><div class="v"><?= count($rows) ?></div><div class="s">Lines in the report</div></div>
        <div class="card"><div class="t">Female</div><div class="v" style="color:#be185d"><?= number_format($female) ?></div><div class="s"><?= $grand ? round($female / $grand * 100) : 0 ?>% of the diagnoses</div></div>
        <div class="card"><div class="t">Male</div><div class="v" style="color:#1d4ed8"><?= number_format($male) ?></div><div class="s"><?= $grand ? round($male / $grand * 100) : 0 ?>% of the diagnoses</div></div>
        <div class="card top"><div class="t">Most frequent</div>
            <?php $mx = $top ? $top[0]['total'] : 0; foreach ($top as $t): ?>
                <div class="br"><span class="bl" title="<?= $h($t['name']) ?>"><?= $h($t['name']) ?></span><span class="bt"><span class="bf" style="width:<?= $mx ? max(3, round($t['total'] / $mx * 100)) : 0 ?>%"></span></span><span class="bv"><?= $t['total'] ?></span></div>
            <?php endforeach; ?>
            <?php if (!$top): ?><div class="s">No diagnosis in this period.</div><?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="tools">
            <div class="l"><?= $h($views[$view]) ?></div>
            <div class="r">
                <input type="text" id="q" placeholder="Search a diagnosis" autocomplete="off">
                <a class="btn" href="<?= $h($qs(['sort' => $sort === 'count' ? 'name' : 'count'])) ?>"><i class="fas fa-sort-amount-down"></i> <?= $sort === 'count' ? 'Sort A - Z' : 'Most frequent first' ?></a>
                <a class="btn" href="<?= $h($qs(['export' => 'csv'])) ?>"><i class="fas fa-file-excel" style="color:#16a34a"></i> Excel</a>
                <button class="btn" type="button" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
        <div class="wrap">
            <table class="dg">
                <thead>
                    <tr class="sec">
                        <th rowspan="3" style="width:42px">No</th><th rowspan="3" style="text-align:left">Diagnosis</th>
                        <?php foreach ($sections as $sec => $gs): ?><th colspan="<?= count($gs) * 2 ?>"><?= $h($sec) ?></th><?php endforeach; ?>
                        <th rowspan="3" class="tot" style="width:64px">Total</th>
                    </tr>
                    <tr class="grp"><?php foreach ($view_groups as $g): ?><th colspan="2"><?= $h($groups[$g][0]) ?></th><?php endforeach; ?></tr>
                    <tr><?php foreach ($view_groups as $g): ?><th>M</th><th>F</th><?php endforeach; ?></tr>
                </thead>
                <tbody id="tb">
                <?php $n = 0; foreach ($rows as $r): $n++; ?>
                    <tr data-q="<?= $h(mb_strtolower($r['name'])) ?>">
                        <td class="n"><?= $n ?></td>
                        <td class="nm"><?= $h($r['name']) ?></td>
                        <?php foreach ($view_groups as $g): foreach (['M', 'F'] as $sx): $v = $r['c'][$g][$sx] ?? 0; ?>
                            <td class="n<?= $v ? '' : ' z' ?>"><?php if ($v): ?><a href="#" class="cnt" data-ids="<?= $h($r['id']) ?>" data-grp="<?= $g ?>" data-sex="<?= $sx ?>"><?= $v ?></a><?php else: ?>0<?php endif; ?></td>
                        <?php endforeach; endforeach; ?>
                        <td class="n tot"><a href="#" class="cnt" data-ids="<?= $h($r['id']) ?>" data-grp="all" data-sex="all"><?= $r['total'] ?></a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?><tr><td colspan="<?= 3 + count($view_groups) * 2 ?>" class="empty">No diagnosis recorded in this period.</td></tr><?php endif; ?>
                </tbody>
                <?php if ($rows): ?>
                <tfoot>
                    <tr><td></td><td>Total</td>
                        <?php foreach ($view_groups as $g): foreach (['M', 'F'] as $sx): ?><td class="n"><?= $col_tot[$g][$sx] ?? 0 ?></td><?php endforeach; endforeach; ?>
                        <td class="n tot"><?= $grand ?></td></tr>
                </tfoot>
                <?php endif; ?>
            </table>
            <div class="empty no-print" id="noMatch" hidden>No diagnosis matches your search.</div>
        </div>
        <div class="note">Age on the day of the diagnosis. Deleted diagnoses are not counted, and a diagnosis entered twice for the same patient on the same day counts once. Click a number to see the patients.
            <?php if ($no_age): ?> <b><?= number_format($no_age) ?> diagnoses</b> of this period are not in the report because the patient has no valid date of birth.<?php endif; ?>
            <span class="no-print">&middot; Built in <?= $ms ?> ms.</span></div>
    </div>

    <div class="md" id="md" aria-hidden="true">
        <div class="mbox" role="dialog" aria-modal="true">
            <div class="mhead"><div><h3 id="mT">Patients</h3><p id="mS"></p></div><button type="button" class="mx" id="mX" title="Close">&times;</button></div>
            <div class="mbody" id="mB"></div>
        </div>
    </div>
    <script>
    /* click on a number: list of the patients behind it */
    (function () {
        var md = document.getElementById('md'), mB = document.getElementById('mB'), mT = document.getElementById('mT'), mS = document.getElementById('mS'), seq = 0;
        var P = <?= json_encode(['date1' => $d1, 'date2' => $d2, 'item' => $view]) ?>;
        function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); }
        function close() { md.classList.remove('open'); }
        document.addEventListener('click', function (e) {
            var a = e.target.closest('a.cnt');
            if (!a) return;
            e.preventDefault();
            var my = ++seq;
            mT.textContent = 'Loading\u2026'; mS.textContent = ''; mB.innerHTML = '<div class="empty">Loading patients\u2026</div>';
            md.classList.add('open');
            var u = 'hmis_report.php?' + new URLSearchParams({list: '1', ids: a.dataset.ids, grp: a.dataset.grp, sex: a.dataset.sex, date1: P.date1, date2: P.date2, item: P.item}).toString();
            fetch(u, {credentials: 'same-origin', cache: 'no-store'}).then(function (r) { return r.json(); }).then(function (d) {
                if (my !== seq) return;
                if (!d.ok) { mT.textContent = 'Patients'; mB.innerHTML = '<div class="empty">' + esc(d.error || 'Could not load the list') + '</div>'; return; }
                mT.textContent = d.diagnosis;
                mS.textContent = d.group + ' \u00b7 ' + d.sex + ' \u00b7 ' + d.patients.length + ' patient visit' + (d.patients.length === 1 ? '' : 's');
                if (!d.patients.length) { mB.innerHTML = '<div class="empty">No patient.</div>'; return; }
                var h = '<table class="pl"><thead><tr><th>#</th><th>Date</th><th>Patient</th><th>Sex</th><th>Age</th><th>Age group</th><th>Insurance code</th><th>Phone</th><th>Service</th><th>Recorded by</th></tr></thead><tbody>';
                d.patients.forEach(function (p, i) {
                    h += '<tr><td>' + (i + 1) + '</td><td>' + esc(p.date) + '</td><td><b>' + esc(p.name) + '</b><div class="sub">ID ' + esc(p.id) + '</div></td><td>' + esc(p.sex) + '</td><td>' + esc(p.age) +
                         '</td><td>' + esc(p.group) + '</td><td>' + esc(p.code) + '</td><td>' + esc(p.tel) + '</td><td>' + esc(p.service) + '</td><td>' + esc(p.nurse) + '</td></tr>';
                });
                mB.innerHTML = h + '</tbody></table>';
            }).catch(function () { if (my === seq) { mT.textContent = 'Patients'; mB.innerHTML = '<div class="empty">Could not load the list. Please try again.</div>'; } });
        });
        document.getElementById('mX').addEventListener('click', close);
        md.addEventListener('click', function (e) { if (e.target === md) close(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    })();
    (function () {
        var q = document.getElementById('q'), tb = document.getElementById('tb'), nm = document.getElementById('noMatch');
        if (!q || !tb) return;
        q.addEventListener('input', function () {
            var t = q.value.trim().toLowerCase(), shown = 0;
            tb.querySelectorAll('tr[data-q]').forEach(function (tr) { var ok = !t || tr.dataset.q.indexOf(t) > -1; tr.hidden = !ok; if (ok) shown++; });
            nm.hidden = shown > 0 || !t;
        });
    })();
    </script>
</body>
</html>
