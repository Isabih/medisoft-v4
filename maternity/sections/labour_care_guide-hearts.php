<?php
// labour_care_guide-hearts.php — WHO Labour Care Guide (Rwanda adaptation), STAGING copy
// (25 Sep 2026). Read-only, built from the data the maternity record already stores:
//   maternity (admission, obstetric history, delivery summary)   surveillance (hourly
//   observations -> the partograph grid)   gynecology (vaginal exams)   newborn_details
//   progress_note (shared decision-making)   postpartum / postnatal (checks after birth)
// The old sections/labour_care_guide.php was a blank paper replica with one value per row
// (LIMIT 1) and several columns bound to the wrong fields. This one places every
// observation in its hour since active labour, colours the WHO alert triggers, draws the
// cervicograph, and prints on A4 landscape. On promotion it replaces labour_care_guide.php.
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['valid_user']) && empty($_SESSION['user_id'])) { header('Location: ../../login.php'); exit; }
require_once __DIR__ . '/../../link2.php';
$db = (new Database())->connect();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$client_id = (int) ($_GET['client_id'] ?? 0);
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$tableExists = function ($t) use ($db) {
    $s = $db->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $s->execute([$t]); return (int) $s->fetchColumn() > 0;
};
$rows = function ($sql, $params = []) use ($db) { try { $s = $db->prepare($sql); $s->execute($params); return $s->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) { return []; } };

// ---------- data ----------
$pt  = $rows("SELECT p.*, TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS years FROM patients p WHERE p.patient_id = ? LIMIT 1", [$client_id])[0] ?? [];
$mat = $rows("SELECT * FROM maternity WHERE patient_id = ? ORDER BY id DESC LIMIT 1", [$client_id])[0] ?? [];
$sv  = $tableExists('surveillance') ? $rows("SELECT * FROM surveillance WHERE patient_id = ? ORDER BY done_on ASC, id ASC", [$client_id]) : [];
$gy  = $tableExists('gynecology')   ? $rows("SELECT * FROM gynecology WHERE patient_id = ? ORDER BY id ASC", [$client_id]) : [];
$nb  = $tableExists('newborn_details') ? $rows("SELECT * FROM newborn_details WHERE patient_id = ? ORDER BY id ASC", [$client_id]) : [];
$pn  = $tableExists('progress_note') ? $rows("SELECT * FROM progress_note WHERE patient_id = ? ORDER BY date_time ASC, id ASC", [$client_id]) : [];
$pp  = $tableExists('postpartum')   ? $rows("SELECT * FROM postpartum WHERE patient_id = ? ORDER BY done_on ASC, id ASC", [$client_id]) : [];
$pnb = $tableExists('postnatal')    ? $rows("SELECT * FROM postnatal WHERE patient_id = ? ORDER BY done_on ASC, id ASC", [$client_id]) : [];
$prov = $tableExists('delivery_provider') ? $rows("SELECT * FROM delivery_provider WHERE patient_id = ? ORDER BY id ASC", [$client_id]) : [];
$missingTables = array_filter(['surveillance', 'gynecology', 'progress_note', 'newborn_details'], fn($t) => !$tableExists($t));

// ---------- helpers ----------
$num = fn($v) => ($v === null || $v === '' || !is_numeric($v)) ? null : (float) $v;
$dt  = fn($v) => ($v && strtotime($v)) ? new DateTime($v) : null;
$fmtD = fn($v) => ($d = $dt($v)) ? $d->format('d/m/Y') : '';
$fmtT = fn($v) => ($d = $dt($v)) ? $d->format('H:i') : '';
$fmtDT = fn($v) => ($d = $dt($v)) ? $d->format('d/m/Y H:i') : '';
$map = fn($v, $m, $default = '') => ($v !== null && $v !== '' && isset($m[(string) $v])) ? $m[(string) $v] : ($v !== null && $v !== '' ? (string) $v : $default);
$yn = fn($v) => $map($v, ['1' => 'Yes', '2' => 'No']);
$M = [
    'labor_onset' => ['1' => 'Spontaneous', '2' => 'Induced'],
    'mode_delivery' => ['1' => 'Spontaneous vaginal birth', '2' => 'Assisted vaginal birth', '3' => 'Caesarean birth', '4' => 'Instrumental (vacuum) birth'],
    'qualification_provider' => ['1' => 'Doctor', '2' => 'Nurse', '3' => 'Midwife', 'Other' => 'Other'],
    'uterotonic_3stage' => ['1' => 'Oxytocin', '2' => 'Carbetocin', '3' => 'Misoprostol', '4' => 'None', 'Others' => 'Other'],
    'placenta_delivery' => ['1' => 'Spontaneous', '2' => 'Assisted', '3' => 'Manual removal'],
    'delivery_location' => ['1' => 'Home', '2' => 'Health facility', '3' => 'District hospital', '4' => 'Referral hospital'],
    'maternal_outcome' => ['1' => 'Good', '4' => 'Relatively good', '2' => 'Bad', '3' => 'Death'],
    'cause_pph' => ['1' => 'Uterine atony', '2' => 'Retained placenta / tissue', '3' => 'Genital tract trauma', '4' => 'Coagulopathy', '5' => 'Other'],
    'hypertensive_disorder' => ['1' => 'Chronic hypertension', '2' => 'Gestational hypertension', '3' => 'Pre-eclampsia', '4' => 'Eclampsia', '5' => 'HELLP', '6' => 'Other'],
    'perineum' => ['1' => 'Intact', '2' => '1st degree', '3' => '2nd degree', '4' => '3rd degree', '5' => '4th degree', '6' => 'Episiotomy'],
    'delivery_complication' => ['1' => 'Tight nuchal cord', '2' => 'Loose nuchal cord', '3' => 'Shoulder dystocia', '4' => 'Cord prolapse', '5' => 'Other'],
    'pph_mgmt' => ['1' => 'Uterine massage', '2' => 'IV access & fluids', '3' => 'Oxytocin infusion', '4' => 'Tranexamic acid', '5' => 'Bimanual compression', '6' => 'Balloon tamponade', '7' => 'Manual removal of placenta', '8' => 'Repair of tears', '9' => 'Blood transfusion', '10' => 'Surgery', '11' => 'Referral', '12' => 'Other'],
    'htn_mgmt' => ['1' => 'Magnesium sulfate', '2' => 'Antihypertensives', '3' => 'Induction / expedited delivery', '4' => 'Caesarean section', '5' => 'Corticosteroids', '6' => 'Fluid management', '7' => 'ICU / referral', '8' => 'Other'],
    'late_pp_mother' => ['None' => 'None', '1' => 'PPH', '2' => 'Retained placenta', '3' => 'Genital tract trauma', '4' => 'Infection / sepsis', '5' => 'Hypertensive disorder', '6' => 'Shock', '7' => 'Other'],
    'membranes' => ['1' => 'R', '2' => 'I'],           // surveillance: 1 ruptured, 2 intact
    'gy_membranes' => ['1' => 'Intact', '2' => 'Ruptured'],
    'liquor_colour' => ['1' => 'C', '2' => 'M', '3' => 'B', '4' => 'A'],
    'liquor_colour_long' => ['1' => 'Clear', '2' => 'Meconium', '3' => 'Blood', '4' => 'Absent'],
    'stage' => ['1' => '1st', '2' => '2nd'],
    'posture' => ['SP' => 'SP', 'MO' => 'MO'],
    'decel' => ['N' => 'N', 'E' => 'E', 'L' => 'L', 'V' => 'V'],
    'liquor_qty' => ['1' => 'Normal', '2' => 'Hydramnios', '3' => 'Oligoamnios'],
    'presentation' => ['1' => 'Cephalic', '2' => 'Breech', '3' => 'Transverse', '4' => 'Other'],
    'cervix_pos' => ['1' => 'Anterior', '2' => 'Mid', '3' => 'Posterior'],
    'cervix_cons' => ['1' => 'Soft', '2' => 'Medium', '3' => 'Firm'],
    'nb_state' => ['1' => 'Born alive', '2' => 'Stillbirth', '3' => 'Died < 24 h'],
    'nb_sex' => ['1' => 'Female', '2' => 'Male'],
    'nb_cond' => ['1' => 'Fresh', '2' => 'Macerated'],
];

// ---------- time axis: T0 = active labour (first record with dilatation >= 5 cm, else first record) ----------
$t0 = null; $t0why = '';
foreach ($sv as $r) { if (($d = $num($r['cervical_duratation'] ?? null)) !== null && $d >= 5 && ($x = $dt($r['done_on']))) { $t0 = $x; $t0why = 'first observation with cervix ≥ 5 cm'; break; } }
if (!$t0 && $sv && ($x = $dt($sv[0]['done_on']))) { $t0 = $x; $t0why = 'first surveillance observation (no record ≥ 5 cm yet)'; }
if (!$t0 && !empty($mat['admission_date']) && ($x = $dt($mat['admission_date']))) { $t0 = $x; $t0why = 'admission date (no surveillance yet)'; }
$hourOf = function ($when) use ($t0, $dt) { if (!$t0 || !($d = $dt($when))) return null; $s = $d->getTimestamp() - $t0->getTimestamp(); if ($s < 0) return 0; return intdiv($s, 3600) + 1; };
$maxHour = 12;
foreach ($sv as $r) { $hh = $hourOf($r['done_on']); if ($hh && $hh > $maxHour) $maxHour = min(24, $hh); }
foreach ($pn as $r) { $hh = $hourOf($r['date_time'] ?? null); if ($hh && $hh > $maxHour) $maxHour = min(24, $hh); }
// latest record per hour (and count)
$byHour = []; $cnt = [];
foreach ($sv as $r) { $hh = $hourOf($r['done_on']); if ($hh === null || $hh < 1 || $hh > 24) continue; $byHour[$hh] = $r; $cnt[$hh] = ($cnt[$hh] ?? 0) + 1; }
$pnByHour = [];
foreach ($pn as $r) { $hh = $hourOf($r['date_time'] ?? null); if ($hh !== null && $hh >= 1 && $hh <= 24) $pnByHour[$hh] = $r; }

// ---------- WHO alert triggers (printed on the LCG itself) ----------
$alert = [
    'fhr'  => fn($v) => $v !== null && ($v <= 110 || $v >= 160),
    'hr'   => fn($v) => $v !== null && ($v < 60 || $v >= 120),
    'sbp'  => fn($v) => $v !== null && ($v < 80 || $v >= 140),
    'dbp'  => fn($v) => $v !== null && $v >= 90,
    'temp' => fn($v) => $v !== null && ($v < 35 || $v >= 37.5),
    'ctx'  => fn($v) => $v !== null && ($v <= 2 || $v > 5),
    'dur'  => fn($v) => $v !== null && ($v < 20 || $v > 60),
    'liq'  => fn($v) => in_array((string) $v, ['2', '3'], true),
    'mould'=> fn($v) => $v !== null && $v >= 3,
    // Phase 1 rows (WHO LCG: 'N' for supportive care, supine posture, late / variable decelerations, caput +++)
    'no'   => fn($v) => (string) $v === 'N',
    'sp'   => fn($v) => (string) $v === 'SP',
    'decel'=> fn($v) => in_array((string) $v, ['L', 'V'], true),
    'caput'=> fn($v) => (string) $v === '+++',
];
// cervix alert line: lag allowed at a given dilatation before the alert fires (WHO LCG)
$lag = [5 => 6, 6 => 5, 7 => 3, 8 => 2.5, 9 => 2];
$cervixAlertHours = []; // hour => true when dilatation has not progressed beyond the lag
$lastDil = null; $lastDilAt = null;
foreach ($sv as $r) {
    $d = $num($r['cervical_duratation'] ?? null); $at = $dt($r['done_on']); if ($d === null || !$at) continue;
    if ($lastDil !== null && $d <= $lastDil && isset($lag[(int) floor($lastDil)])) {
        $hrs = ($at->getTimestamp() - $lastDilAt->getTimestamp()) / 3600;
        if ($hrs >= $lag[(int) floor($lastDil)]) { $hh = $hourOf($r['done_on']); if ($hh) $cervixAlertHours[$hh] = true; }
    }
    if ($lastDil === null || $d > $lastDil) { $lastDil = $d; $lastDilAt = $at; }
}

// membranes rupture time: earliest known
$rupture = null;
foreach (array_merge($sv, $gy) as $r) { if (!empty($r['date_time_membrane']) && ($x = $dt($r['date_time_membrane'])) && (!$rupture || $x < $rupture)) $rupture = $x; }
// 6 Oct: no rupture time typed, but the observations say "ruptured" from some hour on — show the
// first observation that recorded ruptured membranes (state_membrane 1), labelled as such
$ruptureNote = '';
if (!$rupture) {
    foreach ($sv as $r) { if ((string) ($r['state_membrane'] ?? '') === '1' && ($x = $dt($r['done_on']))) { $rupture = $x; $ruptureNote = ' (first seen)'; break; } }
}
// companion: the admission answer, else the latest observation's
$companion = $yn($mat['compainion_choice'] ?? null);
if ($companion === '' && $sv) { $last = end($sv); $companion = ['Y' => 'Yes', 'N' => 'No'][strtoupper((string) ($last['companion'] ?? ''))] ?? ''; }

// risk factors (short chips)
$risk = [];
if (($yv = $num($pt['years'] ?? null)) !== null && ($yv < 18 || $yv >= 35)) $risk[] = 'Age ' . (int) $yv;
if (($g = $num($mat['gestity'] ?? null)) !== null && $g >= 5) $risk[] = 'Grand multigravida (G' . (int) $g . ')';
if (($c = $num($mat['number_c_section'] ?? null)) !== null && $c > 0) $risk[] = 'Previous C-section ×' . (int) $c;
if (($mat['hiv_status_admission'] ?? '') === 'positive') $risk[] = 'HIV positive';
if (($mat['hbv_result'] ?? '') === 'positive') $risk[] = 'HBV positive';
if (($mat['sti_screening'] ?? '') === 'positive') $risk[] = 'STI positive';
if (($mat['rpr_result'] ?? '') == '2') $risk[] = 'RPR positive';
if (!empty($mat['hypertensive_disorder'])) $risk[] = $map($mat['hypertensive_disorder'], $M['hypertensive_disorder']);
if (($mat['foetus'] ?? '') && $mat['foetus'] !== 'cephalique') $risk[] = 'Presentation: ' . $mat['foetus'];
if (($mat['pregnancy_terms'] ?? '') && strpos($mat['pregnancy_terms'], 'term 37') !== 0) $risk[] = ucfirst($mat['pregnancy_terms']);
if (($s = $num($mat['number_still_births'] ?? null)) !== null && $s > 0) $risk[] = 'Previous stillbirth';

$cell = function ($val, $bad = false, $title = '') use ($h) {
    if ($val === null || $val === '') return '<td class="c"></td>';
    return '<td class="c' . ($bad ? ' bad' : '') . '"' . ($title ? ' title="' . $h($title) . '"' : '') . '>' . $h($val) . '</td>';
};
$list = function ($v, $m) use ($map) { $out = []; foreach (array_filter(array_map('trim', explode(',', (string) $v))) as $c) $out[] = $map($c, $m); return implode(', ', $out); };
$user = $h($_SESSION['name'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Labour Care Guide — <?= $h($pt['beneficiary'] ?? $client_id) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
<style>
:root { --navy:#1B3B6F; --blue:#2C7BE5; --border:#D9DEE5; --muted:#6B7280; --bg:#F1F3F6; --bad:#FDECEC; --badb:#E63946; --ok:#E9F7EF; --warn:#FEF3E2; }
* { box-sizing: border-box; }
html, body { margin: 0; background: var(--bg); color: #1F2A37; font: 12.5px/1.35 "Segoe UI", system-ui, Arial, sans-serif; }
.bar { position: sticky; top: 0; z-index: 5; display: flex; align-items: center; gap: 10px; padding: 8px 16px; background: var(--navy); color: #fff; }
.bar b { font-size: 14px; }
.bar .sp { flex: 1; }
.btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,.35); background: rgba(255,255,255,.12); color: #fff; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 12.5px; }
.btn.primary { background: var(--blue); border-color: var(--blue); }
.page { max-width: 1400px; margin: 12px auto; background: #fff; padding: 16px 20px 24px; border: 1px solid var(--border); border-radius: 12px; }
h1 { margin: 0; font-size: 17px; color: var(--navy); letter-spacing: .3px; }
h1 small { display: block; font-weight: 500; color: var(--muted); font-size: 12px; letter-spacing: 0; }
h2 { margin: 18px 0 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--navy); border-bottom: 1px solid var(--border); padding-bottom: 4px; display: flex; gap: 10px; align-items: baseline; }
h2 small { text-transform: none; letter-spacing: 0; font-weight: 500; color: var(--muted); }
.head { display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: start; }
.kvs { display: flex; flex-wrap: wrap; gap: 6px 8px; margin-top: 8px; }
.kv { border: 1px solid var(--border); border-radius: 8px; padding: 4px 9px; background: #fff; min-width: 90px; }
.kv .k { font-size: 10px; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; color: var(--muted); }
.kv .v { font-size: 13px; font-weight: 600; color: var(--navy); }
.kv .v.empty { color: var(--muted); font-weight: 500; }
.chip { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 600; border: 1px solid var(--border); background: #fff; margin: 2px 4px 2px 0; }
.chip.risk { background: var(--warn); border-color: #F6D9A8; color: #B45309; }
.note { font-size: 11.5px; color: var(--muted); }
.warnbox { background: var(--warn); border: 1px solid #F6D9A8; color: #7C3E0A; padding: 8px 12px; border-radius: 8px; margin: 10px 0; font-size: 12px; }
/* the grid */
.gridwrap { overflow-x: auto; }
table.lcg { border-collapse: collapse; width: 100%; table-layout: fixed; }
table.lcg th, table.lcg td { border: 1px solid var(--border); padding: 3px 4px; font-size: 11.5px; height: 24px; text-align: center; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
table.lcg th { background: #F7F9FC; color: var(--navy); font-weight: 700; }
table.lcg th.lbl, table.lcg td.lbl { text-align: left; }
table.lcg td.al { color: var(--muted); font-size: 10.5px; text-align: left; }
table.lcg td.grp { background: var(--navy); color: #fff; font-weight: 700; writing-mode: vertical-rl; transform: rotate(180deg); text-align: center; font-size: 10.5px; letter-spacing: .5px; border-color: var(--navy); }
table.lcg td.c { font-weight: 600; }
table.lcg td.c.bad { background: var(--bad); color: var(--badb); }
table.lcg td.c.t { font-weight: 500; color: var(--muted); font-size: 10.5px; }
table.lcg tr.sec td, table.lcg tr.sec th { background: #FBFCFE; }
table.lcg td.multi { position: relative; }
table.lcg td.multi::after { content: attr(data-n); position: absolute; top: 1px; right: 2px; font-size: 8.5px; color: var(--muted); font-weight: 500; }
table.lcg td.wrap { white-space: normal; text-align: left; font-weight: 500; font-size: 10.5px; line-height: 1.2; height: auto; }
.legend { display: flex; gap: 14px; flex-wrap: wrap; margin: 6px 0 0; font-size: 11px; color: var(--muted); }
.legend i { display: inline-block; width: 12px; height: 12px; border: 1px solid var(--border); vertical-align: -2px; margin-right: 4px; }
.legend i.bad { background: var(--bad); border-color: #F5C2C2; }
/* chart */
.chart { margin-top: 10px; display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.chart svg { width: 100%; height: auto; border: 1px solid var(--border); border-radius: 8px; background: #fff; }
/* summary */
.two { display: grid; grid-template-columns: 1.15fr 1fr; gap: 16px; }
table.list { border-collapse: collapse; width: 100%; }
table.list th, table.list td { border: 1px solid var(--border); padding: 4px 6px; font-size: 11.5px; text-align: left; vertical-align: top; }
table.list th { background: #F7F9FC; color: var(--navy); font-size: 10.5px; text-transform: uppercase; letter-spacing: .4px; }
.foot { margin-top: 16px; font-size: 11px; color: var(--muted); display: flex; justify-content: space-between; }
@media print {
  @page { size: A4 landscape; margin: 8mm; }
  html, body { background: #fff; }
  .bar { display: none; }
  .page { max-width: none; margin: 0; padding: 0; border: 0; border-radius: 0; }
  .gridwrap { overflow: visible; }
  table.lcg th, table.lcg td, table.list th, table.list td { font-size: 9.5px; height: 18px; padding: 1px 3px; }
  h2 { break-after: avoid; }
  .chart, .two, table { break-inside: avoid; }
  .kv, .chip { border-color: #999; }
  table.lcg td.grp { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  table.lcg td.c.bad, .chip.risk { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
</head>
<body>
<?php $embed = !empty($_GET['embed']); ?>
<div class="bar"<?= $embed ? ' style="display:none"' : '' ?>>
  <a class="btn" href="javascript:window.close()" title="Back to the record"><i class="fas fa-arrow-left"></i> Back</a>
  <b>WHO Labour Care Guide</b> <span><?= $h($pt['beneficiary'] ?? '') ?> · <?= $h($client_id) ?></span>
  <span class="sp"></span>
  <button class="btn primary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
</div>

<div class="page"<?= $embed ? ' style="max-width:none;margin:0;border:0;border-radius:0;"' : '' ?>>
  <?php if (!$pt): ?><div class="warnbox">No patient with id <?= $h($client_id) ?>.</div><?php endif; ?>
  <?php if ($missingTables): ?><div class="warnbox">Not available at this installation (table missing): <?= $h(implode(', ', $missingTables)) ?>. Run the delivered migrations.</div><?php endif; ?>

  <div class="head">
    <div>
      <h1>WHO LABOUR CARE GUIDE — RWANDA ADAPTATION <small>Medisoft maternity record · printed <?= date('d/m/Y H:i') ?><?= $user ? ' by ' . $user : '' ?></small></h1>
      <div class="kvs">
        <div class="kv"><div class="k">Name</div><div class="v"><?= $h($pt['beneficiary'] ?? '—') ?></div></div>
        <div class="kv"><div class="k">ID</div><div class="v"><?= $h($client_id) ?></div></div>
        <div class="kv"><div class="k">Age</div><div class="v"><?= isset($pt['years']) ? $h($pt['years']) . ' yrs' : '—' ?></div></div>
        <div class="kv"><div class="k">G / P / A / SB</div><div class="v"><?= $h(($mat['gestity'] ?? '–') . ' / ' . ($mat['parity'] ?? '–') . ' / ' . ($mat['number_abortions'] ?? '–') . ' / ' . ($mat['number_still_births'] ?? '–')) ?></div></div>
        <div class="kv"><div class="k">GA at admission</div><div class="v<?= empty($mat['gestational_age_weeks']) ? ' empty' : '' ?>"><?= !empty($mat['gestational_age_weeks']) ? $h($mat['gestational_age_weeks']) . ' wk' : '—' ?></div></div>
        <div class="kv"><div class="k">Admitted</div><div class="v<?= empty($mat['admission_date']) ? ' empty' : '' ?>"><?= $fmtD($mat['admission_date'] ?? null) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Labour onset</div><div class="v<?= empty($mat['labor_onset']) ? ' empty' : '' ?>"><?= $map($mat['labor_onset'] ?? null, $M['labor_onset'], '—') ?></div></div>
        <div class="kv"><div class="k">Active labour from</div><div class="v<?= $t0 ? '' : ' empty' ?>" title="<?= $h($t0why) ?>"><?= $t0 ? $t0->format('d/m/Y H:i') : '—' ?></div></div>
        <div class="kv"><div class="k">Membranes ruptured</div><div class="v<?= $rupture ? '' : ' empty' ?>"><?= $rupture ? $rupture->format('d/m/Y H:i') . $ruptureNote : '—' ?></div></div>
        <div class="kv"><div class="k">Companion</div><div class="v<?= $companion === '' ? ' empty' : '' ?>"><?= $companion !== '' ? $companion : '—' ?></div></div>
      </div>
      <div style="margin-top:6px;"><span class="note">Risk factors:</span>
        <?php if ($risk): foreach ($risk as $r): ?><span class="chip risk"><?= $h($r) ?></span><?php endforeach; else: ?><span class="chip">none flagged from the record</span><?php endif; ?>
      </div>
    </div>
  </div>

  <h2>Partograph <small>one column per hour since active labour<?= $t0 ? ' (T0 = ' . $h($t0why) . ')' : '' ?> · latest observation in the hour is shown · red = WHO alert trigger</small></h2>
  <?php if (!$sv): ?>
    <div class="note">No labour surveillance observations recorded yet — they are entered in the Hospitalization tab → Labour surveillance.</div>
  <?php endif; ?>
  <div class="gridwrap">
  <table class="lcg">
    <colgroup><col style="width:28px"><col style="width:150px"><col style="width:84px"><?php for ($i = 1; $i <= $maxHour; $i++) echo '<col>'; ?></colgroup>
    <thead>
      <tr><th class="lbl" colspan="3">Hour</th><?php for ($i = 1; $i <= $maxHour; $i++): ?><th><?= $i ?></th><?php endfor; ?></tr>
      <tr class="sec"><th class="lbl" colspan="3">Time</th><?php for ($i = 1; $i <= $maxHour; $i++): ?><td class="c t"><?= $t0 ? (clone $t0)->modify('+' . ($i - 1) . ' hour')->format('H:i') : '' ?></td><?php endfor; ?></tr>
      <tr class="sec"><th class="lbl" colspan="3">Stage of labour</th><?php for ($i = 1; $i <= $maxHour; $i++): $r = $byHour[$i] ?? null; ?><td class="c t"><?= $r ? $h($map($r['labour_stage'] ?? null, $M['stage'], '')) : '' ?></td><?php endfor; ?></tr>
      <tr><th class="lbl" colspan="3">Observed at</th><?php for ($i = 1; $i <= $maxHour; $i++): $r = $byHour[$i] ?? null; ?><td class="c t<?= ($cnt[$i] ?? 0) > 1 ? ' multi' : '' ?>" data-n="<?= ($cnt[$i] ?? 0) > 1 ? '×' . $cnt[$i] : '' ?>"><?= $r ? $fmtT($r['done_on']) : '' ?></td><?php endfor; ?></tr>
    </thead>
    <tbody>
      <?php
      $row = function ($grp, $label, $alertTxt, $key, $fmt = null, $bad = null, $rowspan = 0) use (&$byHour, $maxHour, $cell, $h, $num) {
          echo '<tr>';
          if ($rowspan) echo '<td class="grp" rowspan="' . $rowspan . '">' . $h($grp) . '</td>';
          echo '<td class="lbl">' . $h($label) . '</td><td class="al">' . $h($alertTxt) . '</td>';
          for ($i = 1; $i <= $maxHour; $i++) {
              $r = $byHour[$i] ?? null; $raw = $r[$key] ?? null;
              $v = $fmt ? $fmt($raw) : $raw;
              $isBad = $bad ? $bad($raw) : false;
              echo $cell($v, $isBad);
          }
          echo '</tr>';
      };
      $n = $num;
      // Supportive care (WHO rows 1–4)
      $row('CARE', 'Companion', 'N', 'companion', fn($v) => $v, $alert['no'], 4);
      $row('', 'Pain relief', 'N', 'pain_relief', fn($v) => $v, $alert['no']);
      $row('', 'Oral fluid', 'N', 'oral_fluid', fn($v) => $v, $alert['no']);
      $row('', 'Posture', 'SP = supine', 'posture', fn($v) => $map($v, $M['posture']), $alert['sp']);
      // Baby (WHO rows 5–10)
      $row('BABY', 'Baseline FHR (bpm)', '≤110, ≥160', 'fhr', fn($v) => $v, fn($v) => $alert['fhr']($n($v)), 6);
      $row('', 'FHR deceleration', 'L, V', 'fhr_deceleration', fn($v) => $map($v, $M['decel']), $alert['decel']);
      echo '<tr><td class="lbl">Amniotic fluid</td><td class="al">M, B</td>';
      for ($i = 1; $i <= $maxHour; $i++) { $r = $byHour[$i] ?? null; $v = null;
          if ($r) { $v = (string) ($r['state_membrane'] ?? '') === '2' ? 'I' : $map($r['color_amniotic'] ?? null, $M['liquor_colour'], ''); }
          echo $cell($v, $r ? $alert['liq']($r['color_amniotic'] ?? null) : false); }
      echo '</tr>';
      $row('', 'Fetal position', '', 'fetal_position', fn($v) => $v, null);
      $row('', 'Caput', '+++', 'caput', fn($v) => $v, $alert['caput']);
      $row('', 'Moulding (0–3)', '3', 'molding', fn($v) => $v, fn($v) => $alert['mould']($n($v)));
      // Woman (WHO rows 11–15)
      $row('WOMAN', 'Pulse (bpm)', '<60, ≥120', 'heart_rate', fn($v) => $v, fn($v) => $alert['hr']($n($v)), 7);
      $row('', 'Systolic BP', '<80, ≥140', 'bp_systolic', fn($v) => $v, fn($v) => $alert['sbp']($n($v)));
      $row('', 'Diastolic BP', '≥90', 'bp_diastolic', fn($v) => $v, fn($v) => $alert['dbp']($n($v)));
      $row('', 'Temperature (°C)', '<35.0, ≥37.5', 'temperature', fn($v) => $v, fn($v) => $alert['temp']($n($v)));
      $row('', 'Respirations (/min)', '', 'respirations', fn($v) => $v, null);
      $row('', 'Urine (protein / acetone)', 'P++, A++', 'urine_protein_acetone', fn($v) => $v, null);
      $row('', 'Membranes', 'R = ruptured', 'state_membrane', fn($v) => $map($v, $M['membranes']), null);
      // Labour progress (WHO rows 16–19)
      $row('PROGRESS', 'Contractions / 10 min', '≤2, >5', 'duration_min', fn($v) => $v, fn($v) => $alert['ctx']($n($v)), 4);
      $row('', 'Duration (sec)', '<20, >60', 'duration_sec', fn($v) => $v, fn($v) => $alert['dur']($n($v)));
      // cervix row with the alert-line logic
      echo '<tr><td class="lbl">Cervix dilatation (cm)</td><td class="al">lag: 5→6h · 6→5h · 7→3h · 8→2.5h · 9→2h</td>';
      for ($i = 1; $i <= $maxHour; $i++) { $r = $byHour[$i] ?? null; echo $cell($r['cervical_duratation'] ?? null, !empty($cervixAlertHours[$i]), !empty($cervixAlertHours[$i]) ? 'No progress within the allowed lag' : ''); }
      echo '</tr>';
      $row('', 'Head descent (0–5)', '', 'head_descent', fn($v) => $v, null);
      // Medication (WHO rows 20–22)
      $wrap = function ($grp, $label, $al, $key, $rowspan = 0) use (&$byHour, $maxHour, $h) {
          echo '<tr>' . ($rowspan ? '<td class="grp" rowspan="' . $rowspan . '">' . $h($grp) . '</td>' : '') . '<td class="lbl">' . $h($label) . '</td><td class="al">' . $h($al) . '</td>';
          for ($i = 1; $i <= $maxHour; $i++) { $r = $byHour[$i] ?? null; $o = trim((string) ($r[$key] ?? '')); echo '<td class="wrap" title="' . $h($o) . '">' . $h(mb_strimwidth($o, 0, 40, '…')) . '</td>'; }
          echo '</tr>';
      };
      $wrap('MEDS', 'Oxytocin (U/L, drops/min)', '', 'oxytocin', 3);
      $wrap('', 'Medicine', '', 'medicine');
      $wrap('', 'IV fluids', '', 'iv_fluids');
      // Shared decision-making (WHO rows 23–24) + observation
      $note = function ($label, $al, $key, $rowspan = 0) use (&$byHour, &$pnByHour, $maxHour, $h) {
          echo '<tr>' . ($rowspan ? '<td class="grp" rowspan="' . $rowspan . '">NOTES</td>' : '') . '<td class="lbl">' . $h($label) . '</td><td class="al">' . $h($al) . '</td>';
          for ($i = 1; $i <= $maxHour; $i++) { $r = $byHour[$i] ?? null; $o = trim((string) ($r[$key] ?? ''));
              if ($o === '' && isset($pnByHour[$i][$key])) $o = trim((string) $pnByHour[$i][$key]);   // fall back to the progress note of that hour
              echo '<td class="wrap" title="' . $h($o) . '">' . $h(mb_strimwidth($o, 0, 40, '…')) . '</td>'; }
          echo '</tr>';
      };
      $note('Assessment', 'or progress note', 'assessment', 3);
      $note('Plan', 'or progress note', 'plan');
      $note('Observation', '', 'observation');
      ?>
    </tbody>
  </table>
  </div>
  <div class="legend"><span><i class="bad"></i> WHO alert trigger reached</span><span>×n = more than one observation in that hour (latest shown)</span><span>Amniotic fluid: C clear · M meconium · B blood</span><span>Amniotic fluid: I intact · A absent</span><span>Membranes: I intact · R ruptured</span><span>Posture: MO mobile · SP supine</span><span>Decelerations: N none · E early · L late · V variable</span></div>

  <?php
  // ---------- cervicograph + descent (SVG) ----------
  $pts = []; $desc = [];
  foreach ($sv as $r) { $hh = $hourOf($r['done_on']); if ($hh === null) continue; $x = $t0 ? ($dt($r['done_on'])->getTimestamp() - $t0->getTimestamp()) / 3600 : 0;
      if (($d = $num($r['cervical_duratation'] ?? null)) !== null) $pts[] = [$x, $d];
      if (($d = $num($r['head_descent'] ?? null)) !== null) $desc[] = [$x, $d]; }
  $W = 640; $H = 230; $L = 34; $R = 10; $T = 12; $B = 26; $hours = max(12, $maxHour);
  $sx = fn($x) => $L + ($x / $hours) * ($W - $L - $R);
  $sy = fn($y, $min, $max) => $T + (1 - ($y - $min) / ($max - $min)) * ($H - $T - $B);
  // alert line: from 5 cm at T0 following the WHO lags (5→6 in 6 h, 6→7 in 5 h, 7→8 in 3 h, 8→9 in 2.5 h, 9→10 in 2 h)
  $al = [[0, 5]]; $ax = 0; foreach ([5 => 6, 6 => 5, 7 => 3, 8 => 2.5, 9 => 2] as $from => $hrs) { $ax += $hrs; $al[] = [$ax, $from + 1]; }
  $poly = fn($arr, $min, $max) => implode(' ', array_map(fn($p) => round($sx($p[0]), 1) . ',' . round($sy($p[1], $min, $max), 1), $arr));
  ?>
  <div class="chart">
    <div>
      <div class="note" style="margin:0 0 4px;"><b>Cervicograph</b> — X = dilatation (cm); dashed = WHO alert line from 5 cm at T0</div>
      <svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Cervical dilatation over hours">
        <?php for ($y = 4; $y <= 10; $y++): ?><line x1="<?= $L ?>" y1="<?= $sy($y, 4, 10) ?>" x2="<?= $W - $R ?>" y2="<?= $sy($y, 4, 10) ?>" stroke="#EEF1F5"/><text x="<?= $L - 6 ?>" y="<?= $sy($y, 4, 10) + 4 ?>" font-size="10" text-anchor="end" fill="#6B7280"><?= $y ?></text><?php endfor; ?>
        <?php for ($x = 0; $x <= $hours; $x++): ?><line x1="<?= $sx($x) ?>" y1="<?= $T ?>" x2="<?= $sx($x) ?>" y2="<?= $H - $B ?>" stroke="#EEF1F5"/><text x="<?= $sx($x) ?>" y="<?= $H - 8 ?>" font-size="10" text-anchor="middle" fill="#6B7280"><?= $x ?></text><?php endfor; ?>
        <polyline points="<?= $poly(array_filter($al, fn($p) => $p[0] <= $hours), 4, 10) ?>" fill="none" stroke="#E63946" stroke-width="1.5" stroke-dasharray="5 4"/>
        <?php if ($pts): ?><polyline points="<?= $poly($pts, 4, 10) ?>" fill="none" stroke="#2C7BE5" stroke-width="2"/>
        <?php foreach ($pts as $p): ?><text x="<?= $sx($p[0]) ?>" y="<?= $sy($p[1], 4, 10) + 4 ?>" font-size="13" font-weight="700" text-anchor="middle" fill="#1B3B6F">X</text><?php endforeach; endif; ?>
        <text x="<?= $W - $R ?>" y="<?= $H - 8 ?>" font-size="9" text-anchor="end" fill="#6B7280">hours</text>
      </svg>
    </div>
    <div>
      <div class="note" style="margin:0 0 4px;"><b>Descent of the head</b> — O = fifths palpable above the brim (5 → 0)</div>
      <svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Head descent over hours">
        <?php for ($y = 0; $y <= 5; $y++): ?><line x1="<?= $L ?>" y1="<?= $sy($y, 0, 5) ?>" x2="<?= $W - $R ?>" y2="<?= $sy($y, 0, 5) ?>" stroke="#EEF1F5"/><text x="<?= $L - 6 ?>" y="<?= $sy($y, 0, 5) + 4 ?>" font-size="10" text-anchor="end" fill="#6B7280"><?= $y ?></text><?php endfor; ?>
        <?php for ($x = 0; $x <= $hours; $x++): ?><line x1="<?= $sx($x) ?>" y1="<?= $T ?>" x2="<?= $sx($x) ?>" y2="<?= $H - $B ?>" stroke="#EEF1F5"/><text x="<?= $sx($x) ?>" y="<?= $H - 8 ?>" font-size="10" text-anchor="middle" fill="#6B7280"><?= $x ?></text><?php endfor; ?>
        <?php if ($desc): ?><polyline points="<?= $poly($desc, 0, 5) ?>" fill="none" stroke="#28A745" stroke-width="2"/>
        <?php foreach ($desc as $p): ?><circle cx="<?= $sx($p[0]) ?>" cy="<?= $sy($p[1], 0, 5) ?>" r="5" fill="#fff" stroke="#1B3B6F" stroke-width="2"/><?php endforeach; endif; ?>
      </svg>
    </div>
  </div>

  <?php if ($gy): ?>
  <h2>Vaginal examinations <small><?= count($gy) ?> recorded (Hospitalization → Gynecological exams)</small></h2>
  <table class="list">
    <tr><th>#</th><th>SFH</th><th>FHR</th><th>Contractions</th><th>Membranes</th><th>Liquor</th><th>Presentation</th><th>Cervix</th><th>Dilatation</th><th>Descent</th><th>Moulding</th><th>Pelvis</th></tr>
    <?php foreach ($gy as $i => $g): ?>
    <tr>
      <td><?= $i + 1 ?></td><td><?= $h($g['sfh']) ?></td><td><?= $h($g['fhr']) ?></td>
      <td><?= $h(trim(($g['contraction_min'] !== null && $g['contraction_min'] !== '' ? $g['contraction_min'] . '/10 min' : '') . ($g['contraction_sec'] ? ' · ' . $g['contraction_sec'] . ' s' : ''), ' ·')) ?></td>
      <td><?= $h($map($g['state_mebrane'], $M['gy_membranes'])) ?><?= $g['date_time_membrane'] ? ' ' . $fmtDT($g['date_time_membrane']) : '' ?></td>
      <td><?= $h(trim($map($g['colour_amniotic'], $M['liquor_colour_long']) . ' ' . $map($g['quantity_amniotic'], $M['liquor_qty']))) ?></td>
      <td><?= $h($map($g['feotus_presentation'], $M['presentation'])) ?><?= $g['specify_feotus_presentation'] ? ' (' . $h($g['specify_feotus_presentation']) . ')' : '' ?></td>
      <td><?= $h(trim($map($g['cervical_position'], $M['cervix_pos']) . ' ' . $map($g['cervical_consistancy'], $M['cervix_cons']))) ?></td>
      <td><?= $h($g['cervical_dilatation']) ?><?= $g['cervical_dilatation'] !== null && $g['cervical_dilatation'] !== '' ? ' cm' : '' ?></td>
      <td><?= $h($g['head_descent']) ?></td><td><?= $h($g['molding']) ?></td>
      <td><?= $h(trim(($g['inspection'] ?? '') . ' ' . ($g['sub_public_angle'] ? 'angle ' . $g['sub_public_angle'] : '') . ' ' . ($g['sacral_promontary'] ? 'promontory ' . $g['sacral_promontary'] : ''))) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>

  <div class="two">
    <div>
      <h2>Labour summary <small>Delivery tab</small></h2>
      <div class="kvs">
        <?php
        $sum = [
            ['Date & time of birth', $fmtDT($mat['date_time_delivery'] ?? null)],
            ['Mode of childbirth', $map($mat['mode_delivery'] ?? null, $M['mode_delivery'])],
            ['Place', $map($mat['delivery_location'] ?? null, $M['delivery_location'])],
            ['Conducted by', trim($map($mat['qualification_provider'] ?? null, $M['qualification_provider']) . ($prov ? ' — ' . implode(', ', array_map(fn($p) => trim($p['provider_name'] . ($p['provider_title'] ? ' (' . $p['provider_title'] . ')' : '')), $prov)) : ''))],
            ['Term delivery', $map($mat['term_delivery'] ?? null, ['1' => 'Yes', '2' => 'No', 'Unknown' => 'Unknown'])],
            ['Oxytocin augmentation', $yn($mat['labor_augmentation'] ?? null)],
            ['Induction', $yn($mat['indaction_labor'] ?? null)],
            ['Prolonged / obstructed labour', $yn($mat['prolonged_labor'] ?? null)],
            ['IV antibiotics', $yn($mat['received_intrenvenous'] ?? null)],
            ['Uterotonic for AMTSL', $map($mat['uterotonic_3stage'] ?? null, $M['uterotonic_3stage'])],
            ['Immediate oxytocin', $yn($mat['immidiate_oxytocin'] ?? null)],
            ['Placenta', trim($map($mat['placenta_delivery'] ?? null, $M['placenta_delivery']) . ' ' . $fmtDT($mat['placenta_delivery_time'] ?? null))],
            ['Blood loss', ($mat['quanty_blood_loss'] ?? '') !== '' && $mat['quanty_blood_loss'] !== null ? $mat['quanty_blood_loss'] . ' mL' : ''],
            ['Calibrated drapes', $yn($mat['calibrated_drapes'] ?? null)],
            ['Vacuum extraction', $yn($mat['vacuum_extraction'] ?? null)],
            ['Delivery complications', trim($list($mat['delivery_complication'] ?? '', $M['delivery_complication']) . (!empty($mat['delivery_complication_specify']) ? ' — ' . $mat['delivery_complication_specify'] : ''))],
            ['Episiotomy', $yn($mat['delivery_episiotomy'] ?? null)],
            ['Perineum', trim($map($mat['perineum'] ?? null, $M['perineum']) . (!empty($mat['repaired_by']) ? ' — repaired by ' . $mat['repaired_by'] : '') . (($mat['perineal_tear_complication'] ?? '') == '1' ? ' (complication)' : ''))],
            ['Fundus contracted', $yn($mat['fundus_contracted'] ?? null)],
            ['PPH', trim($yn($mat['postpartum_hemorrhage'] ?? null) . (($mat['postpartum_hemorrhage'] ?? '') == '1' ? ' — ' . $map($mat['cause_pph'] ?? null, $M['cause_pph'], '') . (!empty($mat['pph_management_given']) ? '; ' . $list($mat['pph_management_given'], $M['pph_mgmt']) : '') : ''))],
            ['Pre-eclampsia / eclampsia', trim($yn($mat['preeclampsia_case'] ?? null) . (($mat['magnesium_sulfate'] ?? '') == '1' ? ' — MgSO₄ given' : ''))],
            ['Hypertensive disorder', trim($map($mat['hypertensive_disorder'] ?? null, $M['hypertensive_disorder']) . ($mat['time_diagnosis'] ? ' (dx ' . $fmtDT($mat['time_diagnosis']) . ')' : '') . (!empty($mat['hyper_management_given']) ? '; ' . $list($mat['hyper_management_given'], $M['htn_mgmt']) : ''))],
            ['Maternal outcome', trim($map($mat['maternal_outcome'] ?? null, $M['maternal_outcome']) . (!empty($mat['maternal_death_cause']) ? ' — ' . $mat['maternal_death_cause'] : ''))],
            ['Complication to the mother (24 h)', trim($map($mat['late_postpartum_mother'] ?? null, $M['late_pp_mother']) . (!empty($mat['specify_mother_complications']) ? ' — ' . $mat['specify_mother_complications'] : ''))],
        ];
        foreach ($sum as [$k, $v]): ?>
        <div class="kv"><div class="k"><?= $h($k) ?></div><div class="v<?= trim((string) $v) === '' ? ' empty' : '' ?>"><?= trim((string) $v) === '' ? '—' : $h($v) ?></div></div>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($mat['maternity_comment'])): ?><div class="note" style="margin-top:6px;"><b>Comment:</b> <?= $h($mat['maternity_comment']) ?></div><?php endif; ?>
    </div>
    <div>
      <h2>Newborn<?= count($nb) > 1 ? 's' : '' ?> <small><?= $nb ? count($nb) . ' recorded' : 'none recorded yet' ?></small></h2>
      <?php foreach ($nb as $i => $b): ?>
      <div class="kvs" style="margin-bottom:8px;">
        <div class="kv"><div class="k">Baby <?= $i + 1 ?></div><div class="v"><?= $h($b['names'] ?: '—') ?></div></div>
        <div class="kv"><div class="k">Born</div><div class="v"><?= $fmtDT($b['date_time_delivery']) ?: '—' ?></div></div>
        <div class="kv"><div class="k">State</div><div class="v"><?= $h($map($b['state_newborn'], $M['nb_state'], '—')) ?><?= $b['state_newborn'] == '2' ? ' · ' . $h($map($b['condition_birth'], $M['nb_cond'])) . (($b['death_within_30'] ?? '') == '1' ? ' · died < 30 min' : '') : '' ?></div></div>
        <div class="kv"><div class="k">Sex</div><div class="v"><?= $h($map($b['sex'], $M['nb_sex'], '—')) ?></div></div>
        <div class="kv"><div class="k">Weight</div><div class="v"><?= $b['weight'] !== null && $b['weight'] !== '' ? $h($b['weight']) . ' g' : '—' ?></div></div>
        <div class="kv"><div class="k">Length / HC</div><div class="v"><?= $h(($b['height'] ?: '–') . ' / ' . ($b['head_circumference'] ?: '–')) ?> cm</div></div>
        <div class="kv"><div class="k">Apgar 1 / 5 / 10</div><div class="v"><?= $h(($b['apgar_1'] ?: '–') . ' / ' . ($b['apgar_5'] ?: '–') . ' / ' . ($b['apgar_10'] ?: '–')) ?></div></div>
        <div class="kv"><div class="k">Cried at birth</div><div class="v"><?= $yn($b['cry_birth']) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Resuscitation</div><div class="v"><?= $yn($b['resuscitation_action']) ?: '—' ?><?= $b['resuscitation_action'] == '1' ? ' · cry at 5 min: ' . ($yn($b['resuscitation_cry_5']) ?: '–') : '' ?></div></div>
        <div class="kv"><div class="k">Skin-to-skin</div><div class="v"><?= $yn($b['skin_after_birth']) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Breastfed < 1 h</div><div class="v"><?= $yn($b['breast_fed_1hour']) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Vitamin K</div><div class="v"><?= $yn($b['vit_k_delivery']) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Malformation</div><div class="v"><?= $yn($b['congenital_malformation']) ?: '—' ?><?= $b['specification_malformation'] ? ' · ' . $h($b['specification_malformation']) : '' ?><?= ($b['cleft_palate'] ?? '') == '1' ? ' · cleft palate' : '' ?></div></div>
        <div class="kv"><div class="k">Outcome</div><div class="v"><?= $h($b['outcome_newborn'] ?: '—') ?></div></div>
      </div>
      <?php endforeach; ?>
      <div class="kvs">
        <div class="kv"><div class="k">RPR</div><div class="v"><?= $h($map($mat['rpr_result'] ?? null, ['1' => 'Negative', '2' => 'Positive'], '—')) ?><?= ($mat['rpr_result'] ?? '') == '2' && !empty($mat['arv_initiation_date']) ? ' · ARV from ' . $fmtD($mat['arv_initiation_date']) : '' ?></div></div>
        <div class="kv"><div class="k">HIV in labour</div><div class="v"><?= $h($map($mat['hiv_testing'] ?? null, ['1' => 'Negative', '2' => 'Positive'], '—')) ?><?= ($mat['hiv_testing'] ?? '') == '2' && !empty($mat['azt_nvp_syrup']) ? ' · AZT+NVP ' . $h($mat['azt_nvp_syrup']) : '' ?></div></div>
        <div class="kv"><div class="k">Feeding</div><div class="v"><?= $h($map($mat['infant_feeding_choice'] ?? null, ['breastfeeding' => 'Breastfeeding', 'no' => 'Not breastfed'], '—')) ?></div></div>
      </div>
    </div>
  </div>

  <?php if ($pp || $pnb): ?>
  <div class="two">
    <div>
      <h2>Mother — postpartum checks <small><?= count($pp) ?></small></h2>
      <?php if ($pp): ?><table class="list"><tr><th>Date</th><th>Pulse</th><th>Temp</th><th>RR</th><th>Breast</th><th>Pale</th><th>Lochia</th><th>Note</th></tr>
      <?php foreach ($pp as $r): ?><tr><td><?= $fmtD($r['done_on']) ?></td><td><?= $h($r['heart_rate']) ?></td><td><?= $h($r['temperature']) ?></td><td><?= $h($r['respiratory_rate']) ?></td><td><?= $h($map($r['breast'], ['1' => 'Colostrum', '2' => 'No colostrum'])) ?></td><td><?= $h($map($r['paleur_conjoctive'], ['1' => 'Yes', '2' => 'No', '0' => 'No'])) ?></td><td><?= $h($r['pertes']) ?></td><td><?= $h($r['obervation']) ?></td></tr><?php endforeach; ?></table>
      <?php else: ?><div class="note">none</div><?php endif; ?>
    </div>
    <div>
      <h2>Newborn — postnatal checks <small><?= count($pnb) ?></small></h2>
      <?php if ($pnb): ?><table class="list"><tr><th>Date</th><th>HR</th><th>Temp</th><th>RR</th><th>Conjunctiva</th><th>Umbilicus</th><th>Note</th></tr>
      <?php foreach ($pnb as $r): ?><tr><td><?= $fmtD($r['done_on']) ?></td><td><?= $h($r['fc']) ?></td><td><?= $h($r['temperature']) ?></td><td><?= $h($r['respiration_rate']) ?></td><td><?= $h($r['conjuctive_muqueuse']) ?></td><td><?= $h($r['ombilic']) ?></td><td><?= $h($r['obserrvation']) ?></td></tr><?php endforeach; ?></table>
      <?php else: ?><div class="note">none</div><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="foot">
    <span>Discharge: <?= !empty($mat['discharge_date']) ? $fmtDT($mat['discharge_date']) : '—' ?><?= !empty($mat['patient_status']) ? ' · ' . $h($mat['patient_status']) : '' ?><?= !empty($mat['hospitalization_days']) ? ' · ' . $h($mat['hospitalization_days']) . ' day(s)' : '' ?></span>
    <span>Alert triggers as printed on the WHO Labour Care Guide (2020). Values are those recorded in Medisoft; nothing is inferred.</span>
  </div>
</div>
</body>
</html>
