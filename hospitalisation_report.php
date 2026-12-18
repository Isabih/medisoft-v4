<?php
/* HOSPITALISATION REPORT, re-organised 18 Dec 2026.
   Same content as before (No, code, beneficiary, insurance, D.O.B, age, complaints, diagnoses, ambulance, entry/exit
   dates, billed items with the MUSA TM / ambulance 10% rule), shown one stay per line with a total, items folded under
   a button, month summary, search, insurance filter, print and Excel.
   Fixes: real date of birth (was years-months-days to today), period list keeps the chosen month, one line per stay
   (was one per hospitalisation order), items listed once (were repeated when ordered twice), deleted items / diagnoses /
   stays left out, diagnoses named from `diags` (the list in use), age on the day of the stay. Previous version:
   hospitalisation_report.php.2026-12-18a.bak */
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: login.php');
    exit;
}
include(__DIR__ . '/link.php');
mysqli_set_charset($link, 'utf8mb4');

$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$q_all = function ($sql) use ($link) {
    $out = [];
    if ($res = @mysqli_query($link, $sql)) while ($x = mysqli_fetch_assoc($res)) $out[] = $x;
    return $out;
};
$table_ok = function ($t) use ($link) {
    $r = @mysqli_query($link, "SHOW TABLES LIKE '" . mysqli_real_escape_string($link, $t) . "'");
    return $r && mysqli_num_rows($r) > 0;
};

/* ---- period: "Month-YYYY" as stored in orders.period (kept for links / bookmarks), read as a date range ---- */
$p1 = (string) ($_POST['p1'] ?? ($_GET['p1'] ?? ''));
$ts = $p1 !== '' ? strtotime('1 ' . str_replace('-', ' ', $p1)) : false;
if (!$ts) { $ts = strtotime(date('Y-m-01')); }
$p1 = date('F-Y', $ts);
$start = date('Y-m-01', $ts);
$end = date('Y-m-t', $ts);
$periods = [];
for ($i = 0; $i < 36; $i++) $periods[] = date('F-Y', strtotime(date('Y-m-01') . " -$i months"));
if (!in_array($p1, $periods, true)) array_unshift($periods, $p1);

$ord_ix = '';
if ($ixr = @mysqli_query($link, "SHOW INDEX FROM orders WHERE Column_name = 'date' AND Seq_in_index = 1")) {
    $best = '';
    while ($ixrow = mysqli_fetch_assoc($ixr)) { if ($best === '' || $ixrow['Key_name'] === 'idx_order_date') $best = $ixrow['Key_name']; }
    if ($best !== '') $ord_ix = ' FORCE INDEX (`' . str_replace('`', '', $best) . '`)';
}

/* ---- stays: one line per patient and day with a (not deleted) hospitalisation order ---- */
$stays = $q_all("SELECT o.client_id, o.date, MIN(o.time) AS first_time,
                        MAX(p.beneficiary) AS beneficiary, MAX(p.age) AS birth, MAX(p.sex) AS sex,
                        MAX(ip.categorie) AS categorie, MAX(i.insurance) AS insurance
                 FROM orders o{$ord_ix}
                 JOIN patients p ON p.patient_id = o.client_id
                 LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                 LEFT JOIN insurances i ON ip.insu_id = i.id
                 WHERE o.date BETWEEN '$start' AND '$end' AND o.type = 'hospitalisation' AND o.deleted = 0
                 GROUP BY o.client_id, o.date
                 ORDER BY first_time ASC, o.client_id ASC");

$items = []; $complaints = []; $diagnoses = []; $ambulance = []; $dates = [];
if ($stays) {
    $ids = []; $dmin = null; $dmax = null;
    foreach ($stays as $s) {
        $ids[(int) $s['client_id']] = true;
        if ($dmin === null || $s['date'] < $dmin) $dmin = $s['date'];
        if ($dmax === null || $s['date'] > $dmax) $dmax = $s['date'];
    }
    $in = implode(',', array_keys($ids));
    $keyset = [];
    foreach ($stays as $s) $keyset[$s['client_id'] . '|' . $s['date']] = true;

    // all billed items of those days (not deleted), each order once, with its name
    foreach ($q_all("SELECT o.order_id, o.client_id, o.date, o.type, o.item, o.quantity, o.unityp,
                            CASE WHEN o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation', 'ambulance') THEN a.act
                                 WHEN o.type = 'med' THEN pr.description
                                 WHEN o.type = 'consommable' THEN c.name_consommable
                                 ELSE o.item END AS name
                     FROM orders o{$ord_ix}
                     LEFT JOIN acts a ON a.act_id = o.item AND o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation', 'ambulance')
                     LEFT JOIN products pr ON pr.prod_id = o.item AND o.type = 'med'
                     LEFT JOIN consommables c ON c.id = o.item AND o.type = 'consommable'
                     WHERE o.date BETWEEN '$dmin' AND '$dmax' AND o.client_id IN ('" . implode("','", array_keys($ids)) . "') AND o.deleted = 0
                     ORDER BY o.time ASC, o.order_id ASC") as $x) {
        $k = $x['client_id'] . '|' . $x['date'];
        if (isset($keyset[$k])) $items[$k][] = $x;
    }

    // complaints: as before (age-based screening comment), plus the triage complaints (vital sign 9 -> plaintes)
    foreach ([['evaluations_yellow', 'pcmid', 309], ['evaluations_red', 'pcmid', 222], ['evaluations', 'pcmid', 215], ['evaluations_old', 'indicator_id', 9]] as [$t, $col, $v]) {
        if (!$table_ok($t)) continue;
        foreach ($q_all("SELECT client_id, DATE(`date`) AS d, comment FROM `$t` WHERE `$col` = $v AND client_id IN ($in) AND `date` >= '$dmin' AND `date` < DATE_ADD('$dmax', INTERVAL 1 DAY)") as $x) {
            $c = trim((string) $x['comment']);
            $k = $x['client_id'] . '|' . $x['d'];
            if ($c !== '' && isset($keyset[$k]) && !in_array($c, $complaints[$k] ?? [], true)) $complaints[$k][] = $c;
        }
    }
    if ($table_ok('plaintes')) {
        foreach ($q_all("SELECT vs.patient_id, vs.`date` AS d, pl.plainte FROM vital_sign vs JOIN plaintes pl ON pl.id = vs.`value`
                         WHERE vs.vital_id = 9 AND vs.patient_id IN ($in) AND vs.`date` BETWEEN '$dmin' AND '$dmax' ORDER BY vs.vital_sign_id") as $x) {
            $c = trim((string) $x['plainte']);
            $k = $x['patient_id'] . '|' . $x['d'];
            if ($c !== '' && isset($keyset[$k]) && !in_array(mb_strtolower($c), array_map('mb_strtolower', $complaints[$k] ?? []), true)) $complaints[$k][] = $c;
        }
    }

    // diagnoses (not deleted), main + secondary
    foreach ($q_all("SELECT dc.client_id, dc.`date` AS d, d1.english AS n1, d2.english AS n2 FROM diag_client dc
                     LEFT JOIN diags d1 ON d1.id = dc.diag_id
                     LEFT JOIN diags d2 ON d2.id = dc.diag_id_sec AND dc.diag_id_sec > 0
                     WHERE dc.client_id IN ($in) AND dc.`date` BETWEEN '$dmin' AND '$dmax' AND COALESCE(dc.deleted, 0) = 0
                     ORDER BY dc.`time`, dc.id") as $x) {
        $k = $x['client_id'] . '|' . $x['d'];
        if (!isset($keyset[$k])) continue;
        foreach ([$x['n1'], $x['n2']] as $nm) { $nm = trim((string) $nm); if ($nm !== '' && !in_array($nm, $diagnoses[$k] ?? [], true)) $diagnoses[$k][] = $nm; }
    }

    // entry / exit dates (not deleted)
    foreach ($q_all("SELECT DISTINCT client_id, `date` AS d, entry_date, exit_date FROM hospitals
                     WHERE client_id IN ($in) AND `date` BETWEEN '$dmin' AND '$dmax' AND COALESCE(deleted, 0) = 0 ORDER BY entry_date") as $x) {
        $k = $x['client_id'] . '|' . $x['d'];
        if (isset($keyset[$k])) $dates[$k][] = [$x['entry_date'], $x['exit_date']];
    }
}

/* ---- per stay: items as lines with the same rule as before ----
   MUSA + ambulance: category 1 not billed; other categories billed at 10% ("TM Ambulance"). Other insurances: full. */
$cat_label = ['consultation' => 'Consultation', 'laboratoire' => 'Laboratory', 'soins' => 'Soins', 'hospitalisation' => 'Hospitalisation',
              'med' => 'Medicines', 'consommable' => 'Consumables', 'ambulance' => 'Ambulance', 'TM' => 'Ticket modérateur'];
$cat_order = array_keys($cat_label);
$rows = []; $sum_total = 0; $sum_nights = 0; $ins_count = []; $amb_count = 0;
foreach ($stays as $s) {
    $k = $s['client_id'] . '|' . $s['date'];
    $insu = (string) $s['insurance'];
    $lines = [];
    foreach ($items[$k] ?? [] as $x) {
        $type = $x['type'];
        $qty = (float) $x['quantity']; $price = (float) $x['unityp']; $amount = $qty * $price;
        $name = trim((string) $x['name']) !== '' ? $x['name'] : ('Item ' . $x['item']);
        if ($type === 'ambulance') {
            $ambulance[$k][] = $name;
            if ($insu === 'MUSA') {
                if ((int) $s['categorie'] === 1) continue;                 // category 1: not billed
                $lines[] = ['type' => 'TM', 'name' => 'TM Ambulance (10%)', 'qty' => $qty, 'price' => $price, 'amount' => $amount * 0.1];
                continue;
            }
        } elseif (!isset($cat_label[$type])) {
            continue;                                                     // other types were not listed before either
        }
        $lines[] = ['type' => $type, 'name' => $name, 'qty' => $qty, 'price' => $price, 'amount' => $amount];
    }
    usort($lines, function ($a, $b) use ($cat_order) { return array_search($a['type'], $cat_order) <=> array_search($b['type'], $cat_order); });
    $total = array_sum(array_column($lines, 'amount'));
    $nights = 0;
    $bad_dates = false;
    foreach ($dates[$k] ?? [] as [$en, $ex]) {
        if ($en && $ex && strtotime($ex) >= strtotime($en)) $nights += (int) round((strtotime($ex) - strtotime($en)) / 86400);
        elseif ($en && $ex) $bad_dates = true;                               // exit before entry: to correct in the inpatient file
    }
    $rows[] = ['s' => $s, 'k' => $k, 'lines' => $lines, 'total' => $total, 'nights' => $nights, 'bad' => $bad_dates];
    $sum_total += $total; $sum_nights += $nights;
    $ins_count[$insu !== '' ? $insu : 'No insurance'] = ($ins_count[$insu !== '' ? $insu : 'No insurance'] ?? 0) + 1;
    if (!empty($ambulance[$k])) $amb_count++;
}
ksort($ins_count);

/* ---- dashboard (18 Dec 2026): everything below comes from the same stays and bill lines as the table ---- */
$dash = ['patients' => [], 'cat' => [], 'ins_amt' => [], 'diag' => [], 'valid_stays' => 0, 'longest' => null, 'bad' => 0,
         'sex' => ['M' => 0, 'F' => 0], 'age' => ['< 5 y' => 0, '5 - 14 y' => 0, '15 - 49 y' => 0, '50 y +' => 0], 'by_week' => []];
foreach ($rows as $r) {
    $s = $r['s']; $k = $r['k'];
    $dash['patients'][$s['client_id']] = true;
    foreach ($r['lines'] as $l) $dash['cat'][$l['type']] = ($dash['cat'][$l['type']] ?? 0) + $l['amount'];
    $ins = (string) $s['insurance'] !== '' ? $s['insurance'] : 'No insurance';
    $dash['ins_amt'][$ins] = ($dash['ins_amt'][$ins] ?? 0) + $r['total'];
    foreach ($diagnoses[$k] ?? [] as $d) $dash['diag'][$d] = ($dash['diag'][$d] ?? 0) + 1;
    if ($r['bad']) $dash['bad']++;
    elseif (!empty($dates[$k])) {
        $dash['valid_stays']++;
        if ($dash['longest'] === null || $r['nights'] > $dash['longest']['nights']) $dash['longest'] = ['nights' => $r['nights'], 'name' => $s['beneficiary']];
    }
    if ((int) $s['sex'] === 1) $dash['sex']['M']++; elseif ((int) $s['sex'] === 2) $dash['sex']['F']++;
    if ($s['birth'] && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s['birth']) && $s['birth'] !== '0000-00-00') {
        $y = (new DateTime($s['birth']))->diff(new DateTime($s['date']))->y;
        $dash['age'][$y < 5 ? '< 5 y' : ($y < 15 ? '5 - 14 y' : ($y < 50 ? '15 - 49 y' : '50 y +'))]++;
    }
    $wk = 'W' . (int) ceil((int) date('j', strtotime($s['date'])) / 7);
    $dash['by_week'][$wk] = ($dash['by_week'][$wk] ?? 0) + 1;
}
arsort($dash['cat']); arsort($dash['ins_amt']); arsort($dash['diag']);
$dash['diag'] = array_slice($dash['diag'], 0, 6, true);
for ($w = 1; $w <= (int) ceil((int) date('t', $ts) / 7); $w++) $dash['by_week']['W' . $w] = $dash['by_week']['W' . $w] ?? 0;
ksort($dash['by_week'], SORT_NATURAL);
$avg_bill = $rows ? $sum_total / count($rows) : 0;
$avg_los = $dash['valid_stays'] ? $sum_nights / $dash['valid_stays'] : 0;
// previous month, for the trend on the number of stays
$prev_start = date('Y-m-01', strtotime($start . ' -1 month')); $prev_end = date('Y-m-t', strtotime($prev_start));
$prev = $q_all("SELECT COUNT(*) AS n FROM (SELECT o.client_id, o.date FROM orders o{$ord_ix} WHERE o.date BETWEEN '$prev_start' AND '$prev_end'
                AND o.type = 'hospitalisation' AND o.deleted = 0 GROUP BY o.client_id, o.date) x");
$prev_stays = (int) ($prev[0]['n'] ?? 0);
$bar = function ($v, $max) { return $max > 0 ? max(2, round($v / $max * 100)) : 0; };

$dob_label = function ($birth) {
    if (!$birth || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth) || $birth === '0000-00-00') return '';
    return date('d/m/Y', strtotime($birth));
};
$age_label = function ($birth, $on) {
    if (!$birth || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth) || $birth === '0000-00-00') return is_numeric($birth) ? $birth . ' y' : '';
    try { $d = (new DateTime($birth))->diff(new DateTime($on)); } catch (Exception $e) { return ''; }
    if ($d->y >= 1) return $d->y . ' y';
    return $d->m >= 1 ? $d->m . ' m' : $d->d . ' d';
};
$fmt = function ($n) { return number_format((float) $n, (fmod((float) $n, 1) == 0 ? 0 : 1)); };

/* ---- Excel (CSV): one line per stay, items in one cell as before ---- */
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="Hospitalisation_' . $p1 . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['No', 'Code', 'Beneficiary', 'Insurance', 'D.O.B', 'Age', 'Complaints', 'Diagnoses', 'Ambulance', 'Entry date', 'Exit date', 'Nights', 'Items', 'Total (RWF)']);
    $n = 0;
    foreach ($rows as $r) {
        $s = $r['s']; $k = $r['k'];
        $en = implode(' / ', array_column($dates[$k] ?? [], 0)); $ex = implode(' / ', array_column($dates[$k] ?? [], 1));
        $its = implode("\n", array_map(function ($l) use ($fmt) { return '-' . $l['name'] . '(' . $fmt($l['qty']) . 'x' . $fmt($l['price']) . ')=' . $fmt($l['amount']); }, $r['lines']));
        fputcsv($out, [++$n, $s['client_id'], mb_strtoupper((string) $s['beneficiary']), $s['insurance'], $dob_label($s['birth']), $age_label($s['birth'], $s['date']),
                       implode('; ', $complaints[$k] ?? []), implode('; ', $diagnoses[$k] ?? []), implode('; ', $ambulance[$k] ?? []), $en, $ex, $r['nights'], $its, round($r['total'])]);
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <title>Hospitalisation Report - Medisoft</title>
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <style>
        :root { --navy: #1F3B70; --blue: #1D5FC4; --line: #e2e8f0; --muted: #64748b; --ink: #0f172a; --bg: #F3F6FB; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 14px; background: var(--bg); font-family: "Segoe UI", system-ui, -apple-system, Arial, sans-serif; font-size: 13.5px; color: var(--ink); }
        .hr-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 12px 16px; border-radius: 12px; color: #fff;
                   background: linear-gradient(135deg, #1F3B70 0%, #1D5FC4 60%, #2C7BE5 100%); box-shadow: 0 8px 20px rgba(27, 59, 111, .18); margin-bottom: 12px; }
        .hr-head h1 { margin: 0; font-size: 19px; font-weight: 800; letter-spacing: .2px; }
        .hr-head p { margin: 2px 0 0; font-size: 12px; opacity: .9; }
        .hr-head p a { color: #fff; font-weight: 700; }
        .hr-period { display: flex; gap: 8px; align-items: center; background: #fff; padding: 6px 8px; border-radius: 10px; }
        .hr-period label { color: var(--muted); font-size: 12px; font-weight: 700; text-transform: uppercase; }
        select, input[type=text] { padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-family: inherit; background: #fff; color: var(--ink); }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: var(--ink);
               font-size: 12.5px; font-weight: 700; cursor: pointer; text-decoration: none; }
        .btn-primary { background: var(--blue); border-color: var(--blue); color: #fff; }
        .btn:hover { filter: brightness(.97); }
        .cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 12px; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 12px 14px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .card .t { font-size: 11.5px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: .3px; }
        .card .v { font-size: 22px; font-weight: 800; margin-top: 4px; }
        .card .v.blue { color: var(--blue); }
        .card .s { font-size: 11.5px; color: var(--muted); margin-top: 2px; }
        .kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin-bottom: 10px; }
        .kpi { display: flex; gap: 10px; align-items: flex-start; background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 11px 12px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .kpi.warn { border-color: #fecaca; background: #fffafa; }
        .kpi .ic { flex: 0 0 34px; height: 34px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 15px; }
        .kpi .t { font-size: 10.5px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: .3px; }
        .kpi .v { font-size: 18px; font-weight: 800; margin-top: 2px; line-height: 1.15; }
        .kpi .v.blue { color: var(--blue); }
        .kpi .s { font-size: 11px; color: var(--muted); margin-top: 2px; }
        .kpi .up { color: #15803d; font-weight: 800; } .kpi .down { color: #b91c1c; font-weight: 800; }
        .dash { display: grid; grid-template-columns: 1.1fr 1fr 1.2fr; gap: 10px; margin-bottom: 12px; }
        .box { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .box h3 { margin: 0 0 8px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .3px; color: #1e293b; }
        .box h3 i { color: var(--blue); margin-right: 4px; }
        .box .s { font-size: 12px; color: var(--muted); }
        .br { display: grid; grid-template-columns: 105px 1fr auto; gap: 8px; align-items: center; margin: 5px 0; font-size: 12px; }
        .br .bl { color: #334155; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .br .bl.wide { white-space: normal; line-height: 1.2; }
        .box:last-child .br { grid-template-columns: minmax(0, 1.6fr) 1fr auto; }
        .br .bl b { color: var(--muted); font-weight: 700; }
        .br .bt { height: 10px; background: #f1f5f9; border-radius: 6px; overflow: hidden; }
        .br .bt.sm { height: 8px; }
        .br .bf { display: block; height: 100%; border-radius: 6px; background: #3b82f6; }
        .br .bv { font-weight: 800; color: #0f172a; white-space: nowrap; text-align: right; min-width: 54px; }
        .br .bv em { font-style: normal; color: var(--muted); font-weight: 600; font-size: 11px; }
        .c-consultation { background: #3b82f6 !important; } .c-laboratoire { background: #06b6d4 !important; } .c-soins { background: #8b5cf6 !important; }
        .c-hospitalisation { background: #f59e0b !important; } .c-med { background: #10b981 !important; } .c-consommable { background: #ec4899 !important; }
        .c-ambulance, .c-TM { background: #ef4444 !important; }
        .mini { display: flex; flex-wrap: wrap; gap: 5px; }
        .pill-m, .pill-a { padding: 2px 8px; border-radius: 6px; font-size: 11.5px; background: #eef4ff; color: #1e3a8a; }
        .pill-a { background: #f1f5f9; color: #334155; }
        .weeks { display: flex; align-items: flex-end; gap: 10px; height: 78px; padding-top: 4px; }
        .wk { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 3px; }
        .wk .wn { font-size: 11px; font-weight: 800; color: #0f172a; }
        .wk .wb { width: 70%; max-width: 34px; background: linear-gradient(180deg, #60a5fa, #1D5FC4); border-radius: 5px 5px 2px 2px; }
        .wk .wl { font-size: 10.5px; color: var(--muted); font-weight: 700; }
        @media (max-width: 900px) { .kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } .dash { grid-template-columns: 1fr 1fr; } }
        .chips { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 6px; }
        .chip { padding: 1px 7px; border-radius: 5px; font-size: 11px; font-weight: 700; background: #eef4ff; color: #1e40af; }
        .panel { background: #fff; border: 1px solid var(--line); border-radius: 10px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; padding: 10px 14px; border-bottom: 1px solid var(--line); }
        .tools .l { font-size: 14.5px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
        .tools .r { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .tools input[type=text] { width: 240px; }
        .wrap { overflow-x: auto; }
        table.hr { width: 100%; border-collapse: collapse; min-width: 960px; font-size: 12.5px; table-layout: fixed; }
        table.hr td { overflow-wrap: anywhere; }
        table.hr thead th { font-size: 10.5px; }
        
        
        table.hr thead th { background: #e8eef8; color: var(--ink); font-size: 11px; font-weight: 800; text-transform: uppercase;
                            letter-spacing: .2px; text-align: left; padding: 7px 5px; border-bottom: 2px solid #c7d4ea; }
        table.hr { border: 1px solid #94a3b8; }
        table.hr th, table.hr > tbody > tr > td, table.hr > tfoot > tr > td { border: 1px solid #94a3b8 !important; }
        table.hr td { padding: 6px 6px; vertical-align: top; }
        table.hr td.itc { padding: 3px; }
        table.hr tr.stay:hover td { background: #f8fbff; }
        table.hr td.num { text-align: right; white-space: nowrap; }
        .nm { font-weight: 800; }
        .sub { font-size: 11.5px; color: var(--muted); }
        .ins { display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 800; background: #dbeafe; color: #1e40af; }
        .ins.musa { background: #dcfce7; color: #166534; }
        .tag { display: inline-block; margin: 1px 3px 1px 0; padding: 1px 7px; border-radius: 5px; font-size: 11.5px; font-weight: 600; line-height: 1.5; }
        .cmp { background: #fff7ed; color: #9a3412; border: 1px solid #fed7aa; }
        .dgn { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .amb { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .dt { font-size: 12px; }
        .dt b { display: inline-block; width: 30px; color: var(--muted); font-size: 11px; text-transform: uppercase; }
        .nights { display: inline-block; margin-top: 3px; padding: 1px 7px; border-radius: 5px; background: #ede9fe; color: #5b21b6; font-size: 11px; font-weight: 800; }
        .nights.bad { background: #fee2e2; color: #b91c1c; }
        .tot { font-weight: 800; color: var(--blue); font-size: 14px; }
        .tog { margin-top: 4px; border: 0; background: none; color: var(--blue); font-weight: 700; font-size: 12px; cursor: pointer; padding: 0; }
        tr.items td { background: #fbfcfe; padding: 0 10px 12px 52px; }
        tr.items[hidden] { display: none; }
        table.it { width: 100%; border-collapse: collapse; border: 1px solid #cbd5e1; }
        table.it th { font-size: 10px; text-transform: uppercase; color: #334155; background: #f1f5f9; font-weight: 800; text-align: left; padding: 4px 6px; border: 1px solid #cbd5e1; }
        table.it td { padding: 2px 5px; border: 1px solid #cbd5e1; font-size: 11.5px; }
        table.it th.n, table.it td.n { text-align: right; white-space: nowrap; width: 1%; overflow-wrap: normal; }
        table.it tr.g td { background: #f8fafc; font-weight: 800; color: var(--blue); font-size: 11px; text-transform: uppercase; }
        table.it tr.ft td { font-weight: 800; color: var(--blue); background: #eef4ff; border-top: 2px solid #94a3b8; }
        .empty { padding: 30px; text-align: center; color: var(--muted); }
        tfoot td { background: #f1f5f9; font-weight: 800; padding: 10px; border-top: 2px solid #cbd5e1; }
        .muted-dash { color: #cbd5e1; }
        @media (max-width: 860px) { .cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media print {
            body { background: #fff; padding: 0; font-size: 10.5px; }
            .hr-head { background: none !important; color: #000; box-shadow: none; padding: 0 0 6px; border-bottom: 2px solid #000; border-radius: 0; }
            .hr-head p a { color: #000; }
            .hr-period, .tools .r, .tog, .no-print { display: none !important; }
            .cards { grid-template-columns: repeat(4, 1fr); gap: 6px; }
            .kpis { grid-template-columns: repeat(6, 1fr); gap: 6px; } .kpi { padding: 6px; box-shadow: none; } .kpi .v { font-size: 14px; } .kpi .ic { display: none; }
            .dash { grid-template-columns: 1fr 1fr 1fr; gap: 6px; } .box { box-shadow: none; padding: 6px 8px; }
            .bf, .wb, .pill-m, .pill-a { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .card { padding: 6px 8px; box-shadow: none; }
            .card .v { font-size: 15px; }
            .wrap { max-height: none; overflow: visible; }
            table.hr { min-width: 0; }
            table.hr thead th { position: static; }
            .tag, .ins, .nights, .chip { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { size: A4 landscape; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="hr-head">
        <div>
            <h1><i class="fas fa-bed"></i> Hospitalisation Report</h1>
            <p>Hospitalisation bills of <b><?= $h(date('F Y', $ts)) ?></b>, one line per stay. Admissions, discharges, deaths and nights are listed in <a href="care/ipd-register.php" target="_top">the inpatient register</a>.</p>
        </div>
        <form class="hr-period" method="get" action="hospitalisation_report.php">
            <label for="p1">Period</label>
            <select name="p1" id="p1" onchange="this.form.submit()">
                <?php foreach ($periods as $p): ?>
                    <option value="<?= $h($p) ?>" <?= $p === $p1 ? 'selected' : '' ?>><?= $h(str_replace('-', ' ', $p)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary" type="submit">OK</button>
        </form>
    </div>

    <!-- dashboard -->
    <div class="dash">
        <div class="box">
            <h3><i class="fas fa-layer-group"></i> Bill by category</h3>
            <?php $mx = $dash['cat'] ? max($dash['cat']) : 0; foreach ($dash['cat'] as $c => $v): ?>
                <div class="br"><span class="bl"><?= $h($cat_label[$c] ?? $c) ?></span>
                    <span class="bt"><span class="bf c-<?= $h($c) ?>" style="width:<?= $bar($v, $mx) ?>%"></span></span>
                    <span class="bv"><?= number_format($v) ?> <em><?= $sum_total > 0 ? round($v / $sum_total * 100) : 0 ?>%</em></span></div>
            <?php endforeach; ?>
            <?php if (!$dash['cat']): ?><div class="s">No bill this month.</div><?php endif; ?>
        </div>
        <div class="box">
            <h3><i class="fas fa-shield-alt"></i> By insurance</h3>
            <?php $mx = $dash['ins_amt'] ? max($dash['ins_amt']) : 0; foreach ($dash['ins_amt'] as $nm => $v): ?>
                <div class="br"><span class="bl"><?= $h($nm) ?> <b><?= (int) ($ins_count[$nm] ?? 0) ?></b></span>
                    <span class="bt"><span class="bf" style="width:<?= $bar($v, $mx) ?>%; background:<?= $nm === 'MUSA' ? '#22c55e' : '#3b82f6' ?>"></span></span>
                    <span class="bv"><?= number_format($v) ?></span></div>
            <?php endforeach; ?>
            <?php if (!$dash['ins_amt']): ?><div class="s">-</div><?php endif; ?>
            <h3 style="margin-top:12px"><i class="fas fa-users"></i> Patients</h3>
            <div class="mini">
                <span class="pill-m">Female <b><?= $dash['sex']['F'] ?></b></span><span class="pill-m">Male <b><?= $dash['sex']['M'] ?></b></span>
                <?php foreach ($dash['age'] as $g => $c): ?><span class="pill-a"><?= $h($g) ?> <b><?= $c ?></b></span><?php endforeach; ?>
            </div>
        </div>
        <div class="box">
            <h3><i class="fas fa-stethoscope"></i> Top diagnoses</h3>
            <?php $mx = $dash['diag'] ? max($dash['diag']) : 0; foreach ($dash['diag'] as $d => $c): ?>
                <div class="br"><span class="bl wide" title="<?= $h($d) ?>"><?= $h($d) ?></span>
                    <span class="bt sm"><span class="bf" style="width:<?= $bar($c, $mx) ?>%; background:#10b981"></span></span>
                    <span class="bv"><?= $c ?></span></div>
            <?php endforeach; ?>
            <?php if (!$dash['diag']): ?><div class="s">No diagnosis recorded.</div><?php endif; ?>
            <h3 style="margin-top:12px"><i class="fas fa-calendar-week"></i> Admissions by week</h3>
            <div class="weeks">
                <?php $mx = $dash['by_week'] ? max($dash['by_week']) : 0; foreach ($dash['by_week'] as $w => $c): ?>
                    <div class="wk"><span class="wn"><?= $c ?></span><span class="wb" style="height:<?= $mx ? max(3, round($c / $mx * 46)) : 3 ?>px"></span><span class="wl"><?= $w ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="tools">
            <div class="l"><i class="fas fa-file-invoice" style="color: var(--blue);"></i> Stays and bills</div>
            <div class="r">
                <input type="text" id="q" placeholder="Search name, code, diagnosis" autocomplete="off">
                <select id="insF">
                    <option value="">All insurances</option>
                    <?php foreach ($ins_count as $nm => $c): ?><option value="<?= $h($nm) ?>"><?= $h($nm) ?> (<?= $c ?>)</option><?php endforeach; ?>
                </select>
                <a class="btn" href="hospitalisation_report.php?p1=<?= $h(urlencode($p1)) ?>&amp;export=csv"><i class="fas fa-file-excel" style="color:#16a34a"></i> Excel</a>
                <button class="btn" type="button" onclick="printAll()"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
        <div class="wrap">
            <table class="hr">
                <colgroup>
                    <col style="width:3%"><col style="width:5%"><col style="width:11%"><col style="width:7%"><col style="width:7%"><col style="width:4%">
                    <col style="width:9%"><col style="width:9%"><col style="width:7%"><col style="width:9%"><col style="width:29%">
                </colgroup>
                <thead>
                    <tr>
                        <th>No</th><th>Code</th><th>Beneficiary</th><th>Insurance</th><th>D.O.B</th><th>Age</th>
                        <th>Complaints</th><th>Diagnoses</th><th>Ambulance</th><th>Dates</th><th>Items (RWF)</th>
                    </tr>
                </thead>
                <tbody id="tb">
                <?php $n = 0; foreach ($rows as $r): $s = $r['s']; $k = $r['k']; $n++;
                    $ins = (string) $s['insurance'] !== '' ? $s['insurance'] : 'No insurance';
                    $search = mb_strtolower($s['client_id'] . ' ' . $s['beneficiary'] . ' ' . implode(' ', $diagnoses[$k] ?? []) . ' ' . implode(' ', $complaints[$k] ?? []));
                ?>
                    <tr class="stay" data-k="<?= $n ?>" data-ins="<?= $h($ins) ?>" data-q="<?= $h($search) ?>">
                        <td><?= $n ?></td>
                        <td><?= $h($s['client_id']) ?></td>
                        <td><span class="nm"><?= $h(mb_strtoupper((string) $s['beneficiary'])) ?></span><div class="sub">Stay of <?= $h(date('d/m/Y', strtotime($s['date']))) ?></div></td>
                        <td><span class="ins<?= $ins === 'MUSA' ? ' musa' : '' ?>"><?= $h($ins) ?></span><?php if ($ins === 'MUSA' && $s['categorie'] !== null): ?><div class="sub">Category <?= (int) $s['categorie'] ?></div><?php endif; ?></td>
                        <td class="dt"><?= $h($dob_label($s['birth'])) ?: '<span class="muted-dash">-</span>' ?></td>
                        <td style="white-space:nowrap"><?= $h($age_label($s['birth'], $s['date'])) ?: '<span class="muted-dash">-</span>' ?></td>
                        <td class="wr"><?= !empty($complaints[$k]) ? implode('', array_map(function ($t) use ($h) { return '<span class="tag cmp">' . $h($t) . '</span>'; }, $complaints[$k])) : '<span class="muted-dash">-</span>' ?></td>
                        <td class="wr"><?= !empty($diagnoses[$k]) ? implode('', array_map(function ($t) use ($h) { return '<span class="tag dgn">' . $h($t) . '</span>'; }, $diagnoses[$k])) : '<span class="muted-dash">-</span>' ?></td>
                        <td><?= !empty($ambulance[$k]) ? implode('', array_map(function ($t) use ($h) { return '<span class="tag amb">' . $h($t) . '</span>'; }, array_unique($ambulance[$k]))) : '<span class="muted-dash">-</span>' ?></td>
                        <td class="dt">
                            <?php if (!empty($dates[$k])): foreach ($dates[$k] as [$en, $ex]): ?>
                                <div><b>In</b> <?= $h($en ? date('d/m/Y', strtotime($en)) : '-') ?></div>
                                <div><b>Out</b> <?= $h($ex ? date('d/m/Y', strtotime($ex)) : '-') ?></div>
                            <?php endforeach; ?>
                                <?php if ($r['bad']): ?><span class="nights bad" title="The exit date is before the entry date: please correct it in the inpatient file">Check dates</span>
                                <?php else: ?><span class="nights"><?= $r['nights'] ?> night<?= $r['nights'] == 1 ? '' : 's' ?></span><?php endif; ?>
                            <?php else: ?><span class="muted-dash">-</span><?php endif; ?>
                        </td>
                        <td class="itc">
                            <table class="it">
                                <thead><tr><th>Item</th><th class="n">Qty</th><th class="n">Unit price</th><th class="n">Amount</th></tr></thead>
                                <tbody>
                                <?php $last = null; $gsum = [];
                                    foreach ($r['lines'] as $l) $gsum[$l['type']] = ($gsum[$l['type']] ?? 0) + $l['amount'];
                                    foreach ($r['lines'] as $l):
                                        if ($l['type'] !== $last): $last = $l['type']; ?>
                                    <tr class="g"><td colspan="3"><?= $h($cat_label[$l['type']] ?? $l['type']) ?></td><td class="n"><?= number_format($gsum[$l['type']]) ?></td></tr>
                                <?php endif; ?>
                                    <tr><td><?= $h($l['name']) ?></td><td class="n"><?= $fmt($l['qty']) ?></td><td class="n"><?= $fmt($l['price']) ?></td><td class="n"><?= $fmt($l['amount']) ?></td></tr>
                                <?php endforeach; ?>
                                <?php if (!$r['lines']): ?><tr><td colspan="4" class="sub">No billed items.</td></tr><?php endif; ?>
                                </tbody>
                                <tfoot><tr class="ft"><td colspan="3">Total of the stay (<?= count($r['lines']) ?> item<?= count($r['lines']) == 1 ? '' : 's' ?>)</td><td class="n"><?= number_format($r['total']) ?></td></tr></tfoot>
                            </table>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="11" class="empty">No hospitalisation in <?= $h(date('F Y', $ts)) ?>.</td></tr>
                <?php endif; ?>
                </tbody>
                <?php if ($rows): ?>
                <tfoot><tr><td colspan="10" id="footLbl" style="text-align:right">Total for <?= $h(date('F Y', $ts)) ?> (<?= count($rows) ?> stays)</td><td class="num tot" id="footTot"><?= number_format($sum_total) ?></td></tr></tfoot>
                <?php endif; ?>
            </table>
            <div class="empty no-print" id="noMatch" hidden>No stay matches your search.</div>
        </div>
    </div>

    <script>
    (function () {
        var tb = document.getElementById('tb');
        if (!tb) return;
        // search and insurance filter (on this month's list)
        var q = document.getElementById('q'), insF = document.getElementById('insF'), noMatch = document.getElementById('noMatch');
        function filter() {
            var t = q.value.trim().toLowerCase(), ins = insF.value, shown = 0;
            tb.querySelectorAll('tr.stay').forEach(function (tr) {
                var ok = (!t || tr.dataset.q.indexOf(t) > -1) && (!ins || tr.dataset.ins === ins);
                tr.hidden = !ok;
                if (ok) shown++;
            });
            noMatch.hidden = shown > 0;
        }
        q.addEventListener('input', filter);
        insF.addEventListener('change', filter);
        window.printAll = function () { window.print(); };
    })();
    </script>
</body>
</html>
