<?php
/* NCDs REPORT, re-organised 18 Dec 2026.
   Same columns as before (No, CID, beneficiary, sex, D.O.B, age, telephone, HOF ID, Z/HZ/HD, insurance, beneficiary ID,
   date, service, weight, height, heart rate, oxygen, temperature, MUAC, systolic, diastolic, consultant, with the same
   orange "NO ..." flags for missing vital signs), now on this page (was a new tab).
   Fixes: "NCDS" listed every visit of every patient aged 6 years + (any service): it now lists the NCD visits, the old
   list stays available as "All patients 6 years +"; a visit was repeated once per service it touched (now one line per
   visit with its services); deleted orders / diagnoses left out; the column "Tension" showed the heart rate (now named
   "Heart rate"); age on the day of the visit (was to today); one set of queries for the whole list instead of ~10 per
   line; vital signs missing in vital_sign are taken from the NCD module (ncd_vitals) when it has them.
   Previous version: client_services_pcmi_nc.php.2026-12-18a.bak */
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: login.php');
    exit;
}
include(__DIR__ . '/link.php');
mysqli_set_charset($link, 'utf8mb4');
@set_time_limit(120);

$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$valid_day = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false; };
$q_all = function ($sql) use ($link) { $o = []; if ($r = @mysqli_query($link, $sql)) while ($x = mysqli_fetch_assoc($r)) $o[] = $x; return $o; };
$table_ok = function ($t) use ($link) { $r = @mysqli_query($link, "SHOW TABLES LIKE '" . mysqli_real_escape_string($link, $t) . "'"); return $r && mysqli_num_rows($r) > 0; };

$p1 = (string) ($_GET['p1'] ?? ($_POST['p1'] ?? date('Y-m-01')));
$p2 = (string) ($_GET['p2'] ?? ($_POST['p2'] ?? date('Y-m-d')));
if (!$valid_day($p1)) $p1 = date('Y-m-01');
if (!$valid_day($p2)) $p2 = date('Y-m-d');
if ($p1 > $p2) { $t = $p1; $p1 = $p2; $p2 = $t; }
// 18 Dec 2026: default = patients of every service at NCD screening age (men 40 +, women 35 +); NCDs service only is an option
$color = (string) ($_GET['color'] ?? ($_POST['color'] ?? 'all6'));
if ($color === 'opd') $color = 'all6';                                 // old value of the "NCDS" choice
if (!in_array($color, ['ncd', 'all6'], true)) $color = 'all6';
$NCD_SERVICE = 10;

$ord_ix = '';
if ($ixr = @mysqli_query($link, "SHOW INDEX FROM orders WHERE Column_name = 'date' AND Seq_in_index = 1")) {
    $best = '';
    while ($ixrow = mysqli_fetch_assoc($ixr)) { if ($best === '' || $ixrow['Key_name'] === 'idx_order_date') $best = $ixrow['Key_name']; }
    if ($best !== '') $ord_ix = ' FORCE INDEX (`' . str_replace('`', '', $best) . '`)';
}

/* ---- visits: one line per patient and day (orders not deleted) ---- */
$filter = $color === 'ncd'
    ? "HAVING SUM(o.service = $NCD_SERVICE) > 0"
    : "HAVING (MAX(p.sex) = 1 AND TIMESTAMPDIFF(YEAR, MAX(p.age), o.`date`) >= 40)
          OR (MAX(p.sex) = 2 AND TIMESTAMPDIFF(YEAR, MAX(p.age), o.`date`) >= 35)";
          // 18 Dec 2026: NCD screening age (HEARTS360 api/screenings.php): men 40 +, women 35 +, age on the visit day
$visits = $q_all("SELECT o.client_id, o.`date`, GROUP_CONCAT(DISTINCT o.service ORDER BY o.service) AS services, MIN(o.`time`) AS t,
                         MAX(p.beneficiary) AS beneficiary, MAX(p.sex) AS sex, MAX(p.age) AS birth, MAX(p.tel) AS tel,
                         MAX(p.insurance_code) AS hof, MAX(p.famille) AS famille, MAX(p.department_aff) AS dept, MAX(i.insurance) AS insurance,
                         MAX(p.district) AS a_d, MAX(p.sector) AS a_s, MAX(p.cellule) AS a_c, MAX(p.village) AS a_v
                  FROM orders o{$ord_ix}
                  JOIN patients p ON p.patient_id = o.client_id
                  LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                  LEFT JOIN insurances i ON ip.insu_id = i.id
                  WHERE o.`date` BETWEEN '$p1' AND '$p2' AND o.deleted = 0
                  GROUP BY o.client_id, o.`date`
                  $filter
                  ORDER BY o.`date` ASC, t ASC");

/* 18 Dec 2026: patient address = village, cell, sector, district */
$place = ['d' => [], 's' => [], 'c' => [], 'v' => []]; $codes = ['d' => [], 's' => [], 'c' => [], 'v' => []];
foreach ($visits as $x) foreach (['d', 's', 'c', 'v'] as $kk) if ((int) ($x['a_' . $kk] ?? 0) > 0) $codes[$kk][(int) $x['a_' . $kk]] = true;
foreach (['d' => ['districts_client', 'district_id', 'district'], 's' => ['sectors_client', 'sector_id', 'sector'],
          'c' => ['cells_client', 'cell_id', 'cell'], 'v' => ['villages', 'village_id', 'village']] as $kk => [$t, $idc, $nc]) {
    if (!$codes[$kk] || !$table_ok($t)) continue;
    foreach ($q_all("SELECT `$idc` AS id, `$nc` AS nm FROM `$t` WHERE `$idc` IN (" . implode(',', array_keys($codes[$kk])) . ")") as $x) $place[$kk][(int) $x['id']] = $x['nm'];
}
$address = function ($x) use ($place) {
    $parts = [];
    foreach (['v', 'c', 's', 'd'] as $kk) { $nm = $place[$kk][(int) ($x['a_' . $kk] ?? 0)] ?? ''; if ($nm !== '') $parts[] = $nm; }
    return implode(', ', $parts);
};
$svc_names = [];
foreach ($q_all("SELECT id, service FROM services") as $x) $svc_names[(int) $x['id']] = $x['service'];
/* 18 Dec 2026: service 0 = items saved without a service (lab exams from the lab page, HEARTS360 acts). It is not a real
   service: hidden when the visit has a real service, otherwise shown as "Lab / HEARTS360". */
$svc_names[0] = 'Lab / HEARTS360';
foreach ($visits as $i => $x) {
    $ids = array_values(array_filter(explode(',', (string) $x['services']), 'strlen'));
    $real = array_values(array_filter($ids, function ($sid) { return (int) $sid !== 0; }));
    $visits[$i]['services'] = implode(',', $real ?: ($ids ? ['0'] : []));
}
/* 18 Dec 2026: one colour per service (the same service always has the same colour) and sort by service */
$svc_pal = [['#dbeafe', '#1e40af'], ['#dcfce7', '#166534'], ['#fef3c7', '#92400e'], ['#fce7f3', '#9d174d'], ['#ede9fe', '#5b21b6'],
            ['#cffafe', '#155e75'], ['#ffedd5', '#9a3412'], ['#e0e7ff', '#3730a3'], ['#ecfccb', '#3f6212'], ['#fee2e2', '#991b1b'],
            ['#f5d0fe', '#86198f'], ['#ccfbf1', '#115e59'], ['#e2e8f0', '#334155'], ['#fef9c3', '#854d0e']];
$svc_used = [];
foreach ($visits as $x) foreach (explode(',', (string) $x['services']) as $sv) if ($sv !== '') $svc_used[(int) $sv] = true;
ksort($svc_used);
$svc_color = []; $ci = 0;
foreach (array_keys($svc_used) as $sid) $svc_color[$sid] = $svc_pal[$ci++ % count($svc_pal)];
$svc_first = function ($x) use ($svc_names) { $ids = array_filter(explode(',', (string) $x['services']), 'strlen'); $nm = array_map(function ($i) use ($svc_names) { return $svc_names[(int) $i] ?? $i; }, $ids); sort($nm); return implode(', ', $nm); };
foreach ($visits as $i => $x) $visits[$i]['_ord'] = $i + 1;          // date order, for the sort switch on the page
$sort = ($_GET['sort'] ?? '') === 'svc' ? 'svc' : 'date';
if ($sort === 'svc') usort($visits, function ($a, $b) use ($svc_first) { return [strtolower($svc_first($a)), $a['date'], $a['t']] <=> [strtolower($svc_first($b)), $b['date'], $b['t']]; });

/* vital signs: id => column */
/* vital codes as every screen saves them (app/models/VitalSignMirror.php): 30 = pulse (heart rate), 5 = respiratory rate.
   Only the names in the `vital` table are the other way round. */
$vital_cols = [3 => 'weight', 2 => 'height', 30 => 'pulse', 5 => 'resp', 20 => 'oxygen', 29 => 'temp', 27 => 'muac', 11 => 'sys', 12 => 'dia'];
$vit = []; $consult = []; $period_muac = []; $ncd_form = [];
if ($visits) {
    $ids = []; $dmin = $p2; $dmax = $p1; $keys = [];
    foreach ($visits as $v) { $ids[(int) $v['client_id']] = true; $keys[$v['client_id'] . '|' . $v['date']] = true; if ($v['date'] < $dmin) $dmin = $v['date']; if ($v['date'] > $dmax) $dmax = $v['date']; }
    $in = implode(',', array_keys($ids));
    foreach ($q_all("SELECT patient_id, `date` AS d, vital_id, `value` FROM vital_sign
                     WHERE patient_id IN ($in) AND `date` BETWEEN '$dmin' AND '$dmax' AND vital_id IN (" . implode(',', array_keys($vital_cols)) . ")
                     ORDER BY created_at, vital_sign_id") as $x) {
        $k = $x['patient_id'] . '|' . $x['d'];
        if (isset($keys[$k]) && $x['value'] !== null && $x['value'] !== '' && (float) $x['value'] != 0) $vit[$k][$vital_cols[(int) $x['vital_id']]] = $x['value'];
    }
    // NCD module vital signs, used only where vital_sign has nothing for that measure
    if ($table_ok('ncd_vitals') && $table_ok('ncd_patients')) {
        // ncd_vitals.patient_id is the NCD module's own patient (ncd_patients.id); medisoft_patient_id is the patient file
        foreach ($q_all("SELECT np.medisoft_patient_id AS patient_id, DATE(nv.measured_at) AS d, nv.weight_kg, nv.height_cm, nv.pulse, nv.respiratory_rate,
                                nv.spo2, nv.temperature_c, nv.systolic_bp, nv.diastolic_bp, nv.waist_cm
                         FROM ncd_vitals nv JOIN ncd_patients np ON np.id = nv.patient_id
                         WHERE np.medisoft_patient_id IN ($in) AND nv.measured_at >= '$dmin' AND nv.measured_at < DATE_ADD('$dmax', INTERVAL 1 DAY) AND nv.voided_at IS NULL
                         ORDER BY nv.measured_at, nv.id") as $x) {
            $k = $x['patient_id'] . '|' . $x['d'];
            if (!isset($keys[$k])) continue;
            $ncd_form[$k] = true;                                            // vitals taken on the NCD form (it has the waist)
            foreach (['weight' => 'weight_kg', 'height' => 'height_cm', 'pulse' => 'pulse', 'resp' => 'respiratory_rate', 'oxygen' => 'spo2', 'waist' => 'waist_cm', 'temp' => 'temperature_c', 'sys' => 'systolic_bp', 'dia' => 'diastolic_bp'] as $c => $f) {
                if (!isset($vit[$k][$c]) && $x[$f] !== null && $x[$f] !== '' && (float) $x[$f] != 0) $vit[$k][$c] = $x[$f];
            }
        }
    }
    /* 18 Dec 2026: MUAC. The NCD form has no MUAC: for a visit without one that day, show the MUAC the patient has in
       vital_sign (any service) on another date of the selected period, the closest date. Nothing from before the period. */
    $need = [];
    foreach ($visits as $v) { $k = $v['client_id'] . '|' . $v['date']; if (!isset($vit[$k]['muac'])) $need[(int) $v['client_id']] = true; }
    if ($need) {
        $hist = [];
        foreach ($q_all("SELECT patient_id, `date` AS d, `value` FROM vital_sign WHERE vital_id = 27 AND patient_id IN (" . implode(',', array_keys($need)) . ")
                         AND `date` BETWEEN '$p1' AND '$p2' AND `value` > 0") as $x) $hist[(int) $x['patient_id']][] = [$x['d'], $x['value']];
        foreach ($visits as $v) {
            $k = $v['client_id'] . '|' . $v['date'];
            if (isset($vit[$k]['muac'])) continue;
            $best = null;
            foreach ($hist[(int) $v['client_id']] ?? [] as [$d, $val]) {
                $dist = abs(strtotime($d) - strtotime($v['date']));
                if ($best === null || $dist < $best[2]) $best = [$d, $val, $dist];
            }
            if ($best !== null) $period_muac[$k] = [$best[0], $best[1]];
        }
    }

    // consultant: who recorded the diagnoses of the visit (not deleted), as before
    $uids = []; $byk = [];
    foreach ($q_all("SELECT client_id, `date` AS d, `user` AS u, MIN(`time`) AS t FROM diag_client
                     WHERE client_id IN ($in) AND `date` BETWEEN '$dmin' AND '$dmax' AND COALESCE(deleted, 0) = 0 AND `user` <> '' AND `user` <> '0'
                     GROUP BY client_id, `date`, `user` ORDER BY t") as $x) {
        $k = $x['client_id'] . '|' . $x['d'];
        if (!isset($keys[$k])) continue;
        $byk[$k][] = (string) $x['u'];
        if (ctype_digit((string) $x['u'])) $uids[(int) $x['u']] = true;
    }
    $un = [];
    if ($uids) foreach ($q_all("SELECT id, fullname, username FROM users WHERE id IN (" . implode(',', array_keys($uids)) . ")") as $x) $un[(string) $x['id']] = trim((string) $x['fullname']) !== '' ? $x['fullname'] : $x['username'];
    foreach ($byk as $k => $list) { $names = []; foreach ($list as $u) { $nm = $un[$u] ?? $u; if (!in_array($nm, $names, true)) $names[] = $nm; } $consult[$k] = $names; }
}

$age_label = function ($birth, $on) {
    if (!$birth || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $birth) || $birth === '0000-00-00') return '';
    try { $d = (new DateTime($birth))->diff(new DateTime($on)); } catch (Exception $e) { return ''; }
    if ($d->invert) return '';
    return $d->y >= 1 ? $d->y . ' y' : ($d->m >= 1 ? $d->m . ' m' : $d->d . ' d');
};
$dob_label = function ($birth) { return ($birth && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $birth) && $birth !== '0000-00-00') ? date('d/m/Y', strtotime($birth)) : ''; };
$num = function ($v) { $f = (float) $v; return fmod($f, 1) == 0 ? (string) (int) $f : rtrim(rtrim(number_format($f, 1, '.', ''), '0'), '.'); };
$cols = [ // key => [title, missing label, unit]
    'weight' => ['Weight (kg)', 'NO POIDS'], 'height' => ['Height (cm)', 'NO TAILLE'], 'pulse' => ['Heart rate', 'NO HEART RATE'], 'resp' => ['Resp. rate', 'NO RESP. RATE'],
    'oxygen' => ['Oxygen (%)', 'NO OXYGEN'], 'temp' => ['Temp. (°C)', 'NO TEMPERATURE'], 'muac' => ['MUAC', 'NO MUAC'], 'waist' => ['Waist (cm)', 'NO WAIST'],
    'sys' => ['Systolic', 'NO SYSTOLIC'], 'dia' => ['Diastolic', 'NO DIASTOLIC'],
];
$core = ['weight', 'height', 'pulse', 'temp', 'sys', 'dia'];
/* 18 Dec 2026: NCD vital signs are entered in the NCD module, whose form has no MUAC (it records the waist
   circumference, as NCD care uses). So in the NCD list MUAC is "not taken", not "missing"; the waist is shown from
   ncd_vitals. Outside the NCD list the waist is not expected. */
$not_expected = $color === 'ncd' ? ['muac'] : ['waist'];          // MUAC / oxygen / resp. rate are not expected for every adult

/* ---- summary ---- */
$patients = []; $complete = 0; $high_bp = 0; $missing_cnt = array_fill_keys(array_keys($cols), 0); $sex = ['M' => 0, 'F' => 0];
foreach ($visits as $v) {
    $k = $v['client_id'] . '|' . $v['date'];
    $patients[$v['client_id']] = true;
    $ok = true;
    foreach ($cols as $c => $x) if (!isset($vit[$k][$c]) && !($c === 'waist' && empty($ncd_form[$k]))) { $missing_cnt[$c]++; if (in_array($c, $core, true)) $ok = false; }
    if ($ok) $complete++;
    if ((isset($vit[$k]['sys']) && (float) $vit[$k]['sys'] >= 140) || (isset($vit[$k]['dia']) && (float) $vit[$k]['dia'] >= 90)) $high_bp++;
    if ((int) $v['sex'] === 1) $sex['M']++; elseif ((int) $v['sex'] === 2) $sex['F']++;
}

/* ---- Excel (CSV) ---- */
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="NCDs_' . $p1 . '_' . $p2 . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $head = ['No', 'CID', 'Beneficiary', 'Sex', 'D.O.B', 'Age', 'Telephone', 'Address', 'HOF ID', 'Z/HZ/HD', 'Insurance', 'Beneficiary ID', 'Date', 'Service'];
    foreach ($cols as $c) $head[] = $c[0];
    $head[] = 'Consultant';
    fputcsv($out, $head);
    $n = 0;
    foreach ($visits as $v) {
        $k = $v['client_id'] . '|' . $v['date'];
        $line = [++$n, $v['client_id'], $v['beneficiary'], (int) $v['sex'] === 1 ? 'MALE' : 'FEMALE', $dob_label($v['birth']), $age_label($v['birth'], $v['date']), $v['tel'], $address($v), $v['hof'],
                 $v['insurance'] !== 'MUSA' ? 'Z' : $v['dept'], $v['insurance'], $v['famille'], $v['date'],
                 implode(', ', array_map(function ($s) use ($svc_names) { return $svc_names[(int) $s] ?? $s; }, explode(',', (string) $v['services'])))];
        foreach ($cols as $c => $x) $line[] = isset($vit[$k][$c]) ? $num($vit[$k][$c]) : ($c === 'muac' && isset($period_muac[$k]) ? $num($period_muac[$k][1]) . ' (' . date('d/m/Y', strtotime($period_muac[$k][0])) . ')' : '');
        $line[] = implode(', ', $consult[$k] ?? []);
        fputcsv($out, $line);
    }
    fclose($out);
    exit;
}
$qs = function (array $over = []) use ($p1, $p2, $color, $sort) { return '?' . http_build_query(array_merge(['color' => $color, 'p1' => $p1, 'p2' => $p2, 'sort' => $sort], $over)); };
$nv = count($visits);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <title>NCDs Report - Medisoft</title>
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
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
        .dash { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)) 1.5fr; gap: 10px; margin-bottom: 12px; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .card .t { font-size: 10.5px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: .3px; }
        .card .v { font-size: 20px; font-weight: 800; margin-top: 2px; }
        .card .s { font-size: 11px; color: var(--muted); margin-top: 2px; }
        .miss .br { display: grid; grid-template-columns: 90px 1fr 34px; gap: 8px; align-items: center; font-size: 11.5px; margin: 2px 0; }
        .miss .bt { height: 7px; background: #f1f5f9; border-radius: 4px; overflow: hidden; }
        .miss .bf { display: block; height: 100%; background: #f97316; border-radius: 4px; }
        .miss .bv { text-align: right; font-weight: 800; }
        .panel { background: #fff; border: 1px solid var(--line); border-radius: 10px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; padding: 10px 14px; border-bottom: 1px solid var(--line); }
        .tools .l { font-size: 14.5px; font-weight: 800; }
        .tools .r { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .tools input[type=text] { width: 220px; }
        .wrap { overflow-x: auto; }
        table.nc { width: 100%; border-collapse: collapse; font-size: 12px; min-width: 1500px; }
        table.nc th, table.nc td { border: 1px solid #94a3b8; padding: 4px 6px; vertical-align: top; }
        table.nc thead th { background: #e8eef8; font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .2px; text-align: left; }
        table.nc thead tr.sec th { background: #1F3B70; color: #fff; text-align: center; }
        table.nc tbody tr:hover td { background: #f8fbff; }
        table.nc td.c { text-align: center; white-space: nowrap; }
        table.nc td.v { text-align: center; white-space: nowrap; font-weight: 700; }
        .no { display: inline-block; padding: 1px 5px; border-radius: 4px; background: #ffedd5; color: #9a3412; font-size: 10px; font-weight: 800; white-space: nowrap; }
        .hi { color: #b91c1c; }
        .per { font-weight: 700; }
        .per small { display: block; font-size: 9.5px; font-weight: 600; color: #1D5FC4; }
        table.nc td.ad { font-size: 11px; min-width: 140px; max-width: 180px; }
        .last { color: #64748b; font-weight: 600; font-style: italic; }
        .last small { display: block; font-size: 9.5px; font-style: normal; color: #94a3b8; }
        .svc { display: inline-block; margin: 1px 2px 1px 0; padding: 1px 6px; border-radius: 5px; background: #eef4ff; color: #1e40af; font-size: 10.5px; font-weight: 700; }
        .svc.ncd { background: #fef3c7; color: #92400e; }
        .sub { font-size: 11px; color: var(--muted); }
        .empty { padding: 30px; text-align: center; color: var(--muted); }
        @media (max-width: 1050px) { .dash { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media print {
            body { background: #fff; padding: 0; font-size: 9.5px; }
            .head { background: none !important; color: #000; box-shadow: none; padding: 0 0 6px; border-bottom: 2px solid #000; border-radius: 0; }
            .filters, .tools .r, .no-print { display: none !important; }
            .card, .panel { box-shadow: none; }
            table.nc { min-width: 0; font-size: 9px; }
            .no, .svc, .bf, table.nc thead tr.sec th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { size: A4 landscape; margin: 8mm; }
        }
    </style>
</head>
<body>
    <div class="head">
        <div>
            <h1><i class="fas fa-heartbeat"></i> NCDs Report</h1>
            <p><?= $color === 'ncd' ? 'Visits to the NCDs service' : 'All services, NCD screening age: men 40 + and women 35 +' ?> &middot; <b><?= $h(date('d M Y', strtotime($p1))) ?> &ndash; <?= $h(date('d M Y', strtotime($p2))) ?></b></p>
        </div>
        <form class="filters" method="get" action="client_services_pcmi_nc.php">
            <label for="color">List</label>
            <select name="color" id="color">
                <option value="all6" <?= $color === 'all6' ? 'selected' : '' ?>>All services, NCD screening age (M 40+, F 35+)</option>
                <option value="ncd" <?= $color === 'ncd' ? 'selected' : '' ?>>NCDs service only</option>
            </select>
            <label>From</label><input type="date" name="p1" value="<?= $h($p1) ?>">
            <label>To</label><input type="date" name="p2" value="<?= $h($p2) ?>">
            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Show</button>
        </form>
    </div>

    <div class="dash">
        <div class="card"><div class="t">Visits</div><div class="v"><?= number_format($nv) ?></div><div class="s"><?= number_format(count($patients)) ?> patients &middot; F <?= $sex['F'] ?> / M <?= $sex['M'] ?></div></div>
        <div class="card"><div class="t">Vitals complete</div><div class="v" style="color:#15803d"><?= $nv ? round($complete / $nv * 100) : 0 ?>%</div><div class="s"><?= number_format($complete) ?> visits with weight, height, heart rate, temp. and BP</div></div>
        <div class="card"><div class="t">High blood pressure</div><div class="v" style="color:#b91c1c"><?= number_format($high_bp) ?></div><div class="s">Systolic &ge; 140 or diastolic &ge; 90</div></div>
        <div class="card"><div class="t">No blood pressure</div><div class="v" style="color:#c2410c"><?= number_format(max($missing_cnt['sys'], $missing_cnt['dia'])) ?></div><div class="s">Visits without systolic / diastolic</div></div>
        <div class="card"><div class="t">No weight</div><div class="v" style="color:#c2410c"><?= number_format($missing_cnt['weight']) ?></div><div class="s">Visits without weight</div></div>
        <div class="card miss"><div class="t">Missing vital signs</div>
            <?php foreach ($cols as $c => $x): if (in_array($c, $not_expected, true)) continue; $m = $missing_cnt[$c]; ?>
                <div class="br"><span><?= $h($x[0]) ?></span><span class="bt"><span class="bf" style="width:<?= $nv ? round($m / $nv * 100) : 0 ?>%"></span></span><span class="bv"><?= $m ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="panel">
        <div class="tools">
            <div class="l"><?= $color === 'ncd' ? 'NCDs service' : 'All services, NCD screening age (men 40 +, women 35 +)' ?> &middot; <?= number_format($nv) ?> visits</div>
            <div class="r">
                <input type="text" id="q" placeholder="Search name, CID, phone, address, consultant" autocomplete="off">
                <select id="flt">
                    <option value="">All visits</option>
                    <option value="miss">With missing vital signs</option>
                    <option value="hbp">High blood pressure</option>
                </select>
                <select id="svcf" title="Show one service">
                    <option value="">All services</option>
                    <?php $opt = []; foreach (array_keys($svc_used) as $sid) $opt[$sid] = $svc_names[$sid] ?? $sid; asort($opt); foreach ($opt as $sid => $nm): ?>
                    <option value="<?= (int) $sid ?>"><?= $h($nm) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="srt" title="Sort the list">
                    <option value="date" <?= $sort === 'date' ? 'selected' : '' ?>>Sort by date</option>
                    <option value="svc" <?= $sort === 'svc' ? 'selected' : '' ?>>Sort by service</option>
                </select>
                <a class="btn" id="xls" href="<?= $h($qs(['export' => 'csv'])) ?>"><i class="fas fa-file-excel" style="color:#16a34a"></i> Excel</a>
                <button class="btn" type="button" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
        <div class="wrap">
            <table class="nc">
                <thead>
                    <tr class="sec"><th colspan="14">Patient and visit</th><th colspan="<?= count($cols) ?>">Vital signs</th><th></th></tr>
                    <tr><th>No</th><th>CID</th><th>Beneficiary</th><th>Sex</th><th>D.O.B</th><th>Age</th><th>Telephone</th><th>Address</th><th>HOF ID</th><th>Z/HZ/HD</th><th>Insurance</th><th>Beneficiary ID</th><th>Date</th><th>Service</th>
                        <?php foreach ($cols as $c) echo '<th style="text-align:center">' . $h($c[0]) . '</th>'; ?><th>Consultant</th></tr>
                </thead>
                <tbody id="tb">
                <?php $n = 0; foreach ($visits as $v): $n++; $k = $v['client_id'] . '|' . $v['date'];
                    $miss = false; foreach ($core as $c) if (!isset($vit[$k][$c])) $miss = true;
                    $hbp = (isset($vit[$k]['sys']) && (float) $vit[$k]['sys'] >= 140) || (isset($vit[$k]['dia']) && (float) $vit[$k]['dia'] >= 90);
                    $svcs = array_filter(explode(',', (string) $v['services']), 'strlen'); ?>
                    <tr data-q="<?= $h(mb_strtolower($v['beneficiary'] . ' ' . $v['client_id'] . ' ' . $v['tel'] . ' ' . $address($v) . ' ' . implode(' ', $consult[$k] ?? []))) ?>" data-miss="<?= $miss ? 1 : 0 ?>" data-hbp="<?= $hbp ? 1 : 0 ?>" data-svc="<?= $h(mb_strtolower($svc_first($v))) ?>" data-ids=",<?= $h($v['services']) ?>," data-n="<?= (int) $v['_ord'] ?>">
                        <td class="c"><?= $n ?></td>
                        <td class="c"><?= $h($v['client_id']) ?></td>
                        <td><b><?= $h($v['beneficiary']) ?></b></td>
                        <td class="c"><?= (int) $v['sex'] === 1 ? 'MALE' : 'FEMALE' ?></td>
                        <td class="c"><?= $h($dob_label($v['birth'])) ?></td>
                        <td class="c"><?= $h($age_label($v['birth'], $v['date'])) ?></td>
                        <td class="c"><?= $h($v['tel']) ?></td>
                        <td class="ad"><?= $h($address($v)) ?: '<span class="sub">-</span>' ?></td>
                        <td><?= $h($v['hof']) ?></td>
                        <td class="c"><?= $h($v['insurance'] !== 'MUSA' ? 'Z' : $v['dept']) ?></td>
                        <td class="c"><?= $h($v['insurance']) ?></td>
                        <td><?= $h($v['famille']) ?></td>
                        <td class="c"><?= $h(date('d/m/Y', strtotime($v['date']))) ?></td>
                        <td><?php foreach ($svcs as $s): $sc = $svc_color[(int) $s] ?? ['#eef4ff', '#1e40af']; ?><span class="svc" style="background:<?= $sc[0] ?>;color:<?= $sc[1] ?>"><?= $h($svc_names[(int) $s] ?? $s) ?></span><?php endforeach; ?></td>
                        <?php foreach ($cols as $c => $x):
                            $val = $vit[$k][$c] ?? null;
                            $hiC = ($c === 'sys' && $val !== null && (float) $val >= 140) || ($c === 'dia' && $val !== null && (float) $val >= 90) || ($c === 'temp' && $val !== null && (float) $val >= 37.5); ?>
                            <td class="v<?= $hiC ? ' hi' : '' ?>"><?= $val !== null ? $h($num($val)) : ($c === 'muac' && isset($period_muac[$k]) ? '<span class="per" title="MUAC measured on ' . $h(date('d/m/Y', strtotime($period_muac[$k][0]))) . ', within the selected period">' . $h($num($period_muac[$k][1])) . '<small>' . $h(date('d/m/y', strtotime($period_muac[$k][0]))) . '</small></span>' : ((in_array($c, $not_expected, true) || ($c === 'waist' && empty($ncd_form[$k]))) ? '<span class="sub" title="Not recorded on this form">-</span>' : '<span class="no">' . $h($x[1]) . '</span>')) ?></td>
                        <?php endforeach; ?>
                        <td><?= !empty($consult[$k]) ? $h(implode(', ', $consult[$k])) : '<span class="sub">-</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$visits): ?><tr><td colspan="<?= 15 + count($cols) ?>" class="empty">No visit in this period.</td></tr><?php endif; ?>
                </tbody>
            </table>
            <div class="sub" style="padding:8px 14px">MUAC: measured on the visit day, or <b>with a blue date</b> = measured on that other day of the selected period (any service). Heart rate = vital code 30, respiration rate = code 5.</div>
            <div class="empty no-print" id="noMatch" hidden>Nothing matches your search.</div>
        </div>
    </div>
    <script>
    (function () {
        var q = document.getElementById('q'), f = document.getElementById('flt'), tb = document.getElementById('tb'), nm = document.getElementById('noMatch');
        if (!q || !tb) return;
        var sf = document.getElementById('svcf'), so = document.getElementById('srt'), xls = document.getElementById('xls');
        function run() {
            var t = q.value.trim().toLowerCase(), fv = f.value, sv = sf.value, shown = 0;
            tb.querySelectorAll('tr[data-q]').forEach(function (tr) {
                var ok = (!t || tr.dataset.q.indexOf(t) > -1) && (!fv || (fv === 'miss' && tr.dataset.miss === '1') || (fv === 'hbp' && tr.dataset.hbp === '1'))
                         && (!sv || tr.dataset.ids.indexOf(',' + sv + ',') > -1);
                tr.hidden = !ok; if (ok) { shown++; tr.cells[0].textContent = shown; }
            });
            nm.hidden = shown > 0 || (!t && !fv && !sv);
        }
        function sortRows() {
            var rows = Array.prototype.slice.call(tb.querySelectorAll('tr[data-q]')), bySvc = so.value === 'svc';
            rows.sort(function (a, b) {
                if (bySvc && a.dataset.svc !== b.dataset.svc) return a.dataset.svc < b.dataset.svc ? -1 : 1;
                return (+a.dataset.n) - (+b.dataset.n);
            });
            rows.forEach(function (r) { tb.appendChild(r); });
            if (xls) xls.href = xls.href.replace(/([?&]sort=)[^&]*/, '$1' + so.value);
            run();
        }
        q.addEventListener('input', run);
        f.addEventListener('change', run);
        sf.addEventListener('change', run);
        so.addEventListener('change', sortRows);
    })();
    </script>
</body>
</html>
