<?php
/* laboratory/reporting/hmis_lab_report.php - 28 Nov 2026.
   HMIS form XXII. Laboratory (monthly), laid out like the HMIS / DHIS2 paper form.
   Filled from the lab results of the month (lab_results x acts, deleted and "not done" results out),
   each exam put on its line by its name - same counting as section XI of the HMIS form:
   app/models/hmis/HmisFormModel::laboratory() / labRules(). Grey cells are not reported on the form. */
session_start();
include('../../link.php');
if (!$_SESSION['valid_user']) {
  header("Location: ../../login.php");
  exit;
}
require_once __DIR__ . '/../../app/models/hmis/HmisFormModel.php';
require_once __DIR__ . '/../sections/lab_shell.php';

/* Period: a month, or a date range From / To (the range wins when both dates are given) */
$month = (string) ($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
$isDate = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
if (!$isDate($from) || !$isDate($to)) {
  $from = $month . '-01';
  $to = date('Y-m-t', strtotime($from));
}
if ($from > $to) [$from, $to] = [$to, $from];
$isFullMonth = substr($from, 8) === '01' && $to === date('Y-m-t', strtotime($from));
if ($isFullMonth) $month = substr($from, 0, 7);
$monthLabel = $isFullMonth ? date('F Y', strtotime($from))
  : ($from === $to ? date('d M Y', strtotime($from)) : date('d M Y', strtotime($from)) . ' to ' . date('d M Y', strtotime($to)));

$lab = ['exams' => [], 'para' => [], 'total' => [], 'groups' => []];
try {
  $lab = (new HmisFormModel($dbh, substr($from, 0, 7), $from, $to))->laboratory() + $lab;
} catch (Throwable $e) {
  error_log('[hmis_lab_report] ' . $e->getMessage());
}

$facility = '';
try {
  $r = mysqli_query($link, "SELECT * FROM facility LIMIT 1");
  if ($r && ($f = mysqli_fetch_assoc($r))) $facility = (string) ($f['name'] ?? $f['facility_name'] ?? $f['hf_name'] ?? '');
} catch (Throwable $e) {
}

/* ---- cell helpers: 9 columns = exam (3) | positives (3) | negatives | tested <5 | tested 5+ ---- */
$X = 'x';   // grey cell (not reported)
$ex = function (string $k, string $f) use ($lab) {
  return (int) ($lab['exams'][$k][$f] ?? 0);
};
$cell = function ($v, int $span = 1) {
  $sp = $span > 1 ? ' colspan="' . $span . '"' : '';
  if ($v === 'x') return '<td class="g"' . $sp . '></td>';
  return '<td class="n"' . $sp . '>' . (int) $v . '</td>';
};
/* one line: $vals = [pos, neg, u5, o5], each a number or 'x' */
$line = function (string $labelHtml, array $vals) use ($cell) {
  [$p, $n, $u, $o] = $vals;
  return $labelHtml . $cell($p, 3) . $cell($n) . $cell($u) . $cell($o) . "</tr>\n";
};
$full = function (string $k) use ($ex) {
  return [$ex($k, 'pos'), $ex($k, 'neg'), $ex($k, 'u5'), $ex($k, 'o5')];
};
$pn = function (string $k) use ($ex, $X) {
  return [$ex($k, 'pos'), $ex($k, 'neg'), $X, $X];
};
$tested = function (string $k) use ($ex, $X) {
  return [$X, $X, $ex($k, 'u5'), $ex($k, 'o5')];
};
$grp = function (string $g, string $f) use ($lab) {
  return (int) ($lab['groups'][$g][$f] ?? 0);
};
$para = $lab['para'] ?? [];
$pa = function (string $k, string $b) use ($para) {
  return (int) ($para[$k][$b] ?? 0);
};
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$css = <<<CSS
<style>
/* A4 sheet: 210 x 297 mm, 10 mm margins - the same page on screen and on paper */
.hl-desk{background:#e9edf2;padding:18px 0;display:flex;justify-content:center;overflow-x:auto;border-radius:0 0 10px 10px}
.hl-sheet{box-sizing:border-box;width:210mm;min-height:297mm;padding:10mm;background:#fff;box-shadow:0 2px 10px rgba(15,23,42,.18);color:#111}
.hl-head{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #111;padding-bottom:4px;margin-bottom:6px}
.hl-head h2{font-size:14px;margin:0;font-weight:700}
.hl-head .meta{font-size:10.5px;text-align:right;line-height:1.35}
.hl-sheet table.hl{width:100%;border-collapse:collapse;table-layout:fixed;font-size:10px;color:#111}
.hl-sheet table.hl th,.hl-sheet table.hl td{border:1px solid #9aa3ae;padding:2.5px 4px;vertical-align:middle;font-size:10px;line-height:1.25;text-transform:none;letter-spacing:0}
.hl-sheet table.hl th{background:#eef1f5;font-weight:600;text-align:center;color:#111}
.hl-sheet table.hl td.n{text-align:center;font-variant-numeric:tabular-nums}
.hl-sheet table.hl td.g{background:#d9d9d9}
.hl-sheet table.hl td.lbl{text-align:left}
.hl-sheet table.hl tr.sec td.lbl{font-weight:700}
.hl-sheet table.hl td.of{text-align:center;font-weight:600}
.hl-sheet table.hl th.pos-h{font-style:italic}
.hl-sheet table.hl td.n.zero{color:#8a94a3}
.hl-note{margin-top:6px;color:#555;font-size:8.5px;line-height:1.35}
.hl-filter{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.hl-sep{width:1px;height:22px;background:var(--border,#d6dbe3);margin:0 4px}
.hl-filter input[type=date],.hl-filter input[type=month]{height:34px;border:1px solid var(--border,#d6dbe3);border-radius:8px;padding:0 8px}
@media print{
  @page{size:A4 portrait;margin:10mm}
  html,body{background:#fff !important}
  .page-header{display:none !important}
  /* the lab print.css keeps every .panel on one page (break-inside: avoid); this form is longer than a
     page, so the browser pushed it whole to page 2 and printed page 1 empty - let it flow across pages */
  .panel,.hl-desk,.hl-sheet{break-inside:auto !important;page-break-inside:auto !important;border:0 !important;box-shadow:none !important;overflow:visible !important;height:auto !important;max-height:none !important;border-radius:0 !important}
  .hl-desk{display:block;background:none;padding:0}
  .hl-sheet{width:auto;min-height:0;padding:0}
  .hl-sheet table.hl thead{display:table-header-group}
  .hl-sheet table.hl tr{break-inside:avoid;page-break-inside:avoid}
  .hl-sheet table.hl th,.hl-sheet table.hl td{padding:1.8px 4px;line-height:1.2}
  .hl-head{margin-bottom:4px}
  .hl-sheet table.hl td.g,.hl-sheet table.hl th{-webkit-print-color-adjust:exact;print-color-adjust:exact}
}
</style>
CSS;

lab_shell_head([
  'title'    => 'HMIS Laboratory report',
  'crumb'    => 'HMIS Laboratory',
  'subtitle' => 'HMIS form XXII. Laboratory, filled from the lab results of the month.',
  'active'   => 'hmislab',
  'base'     => '../',
  'head'     => $css,
  'actions'  => '<button class="btn" type="button" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>',
]);
?>
      <div class="panel">
        <div class="toolbar no-print">
          <form action="hmis_lab_report.php" method="get" class="hl-filter" id="hlFilter">
            <span class="date-label">Month</span>
            <input type="month" id="hlMonth" value="<?= $isFullMonth ? $h($month) : '' ?>" max="<?= date('Y-m') ?>" aria-label="Month">
            <span class="hl-sep"></span>
            <span class="date-label">From</span>
            <input type="date" id="hlFrom" name="from" value="<?= $h($from) ?>" required aria-label="From">
            <span class="muted">to</span>
            <input type="date" id="hlTo" name="to" value="<?= $h($to) ?>" required aria-label="To">
            <button class="btn btn-primary" type="submit">Show</button>
          </form>
          <span class="muted small ml-auto"><?= (int) ($lab['total']['all'] ?? 0) ?> results, <?= $h($monthLabel) ?></span>
        </div>

        <div class="hl-desk">
        <div class="hl-sheet">
          <div class="hl-head">
            <h2>XXII. Laboratory</h2>
            <div class="meta"><?= $facility !== '' ? '<b>' . $h($facility) . '</b><br>' : '' ?>Period: <b><?= $h($monthLabel) ?></b></div>
          </div>
          <table class="hl">
            <colgroup><col style="width:13mm"><col style="width:24mm"><col><col style="width:13mm"><col style="width:13mm"><col style="width:13mm"><col style="width:16mm"><col style="width:16mm"><col style="width:16mm"></colgroup>
            <thead>
              <tr>
                <th colspan="3" rowspan="2">Exams / Examens</th>
                <th colspan="4">RESULTS / RESULTATS</th>
                <th colspan="2">TOTAL Tested<br>(Negative and Positive)</th>
              </tr>
              <tr>
                <th colspan="3">Positives</th>
                <th>Negatives</th>
                <th>&lt;5Yrs</th>
                <th>5Yrs+</th>
              </tr>
            </thead>
            <tbody>
<?php
echo $line('<tr><td class="lbl" colspan="3">1. Blood Smears Plasmodium</td>', $full('smear'));
foreach ([
  'smear_pf' => 'a. Blood Smears Plasmodium Falciparum',
  'smear_pm' => 'b. Blood Smears Plasmodium Malaria',
  'smear_pv' => 'c. Blood Smears Plasmodium Vivax',
  'smear_pk' => 'd. Blood Smears Plasmodium Knowlesi',
  'smear_po' => 'e. Blood Smears Plasmodium Ovale',
] as $k => $label) {
  echo $line('<tr><td class="lbl" colspan="3">' . $label . '</td>', [$ex($k, 'pos'), $X, $X, $X]);
}
echo $line('<tr><td class="lbl" colspan="3">2. Rapid Diagnostic Tests for Malaria</td>', $full('rdt'));
echo $line('<tr><td class="lbl" colspan="3">3. Stools. Samples TOTAL</td>', $pn('stool'));

/* stool parasites: 3.1-3.4 positives by age group, 3.5-3.11 positives total */
$ageRows = ['ascaris' => '3.1 Ascaris', 'trichuris' => '3.2 Trichuris (Tricocephale)', 'hookworm' => '3.3 Ankylostoma (hookworms)', 'schisto' => '3.4 Schistosoma in stool'];
$totRows = ['taenia' => '3.5 Taenia (solium and saginata)', 'entamoeba' => '3.6 Entamoeba histolytica', 'giardia' => '3.7 Giardia lamblia or intestinalis',
  'enterobius' => '3.8 Enterobius vermicularis (Oxyure)', 'strongy' => '3.9 Strongyloides stercolaris (Angillule)', 'trichomonas' => '3.10 Trichomonas intestinalis',
  'other' => '3.11 Other parasites in stools / Autres parasites intestinaux'];
$ofRows = 2 + count($ageRows) + 1 + count($totRows);
echo '<tr><td class="of" rowspan="' . $ofRows . '">Of which</td><td class="lbl" colspan="2"></td><th colspan="3">Positive / Age group</th>' . $cell($X) . $cell($X, 2) . "</tr>\n";
echo '<tr><td class="lbl" colspan="2"></td><th>0-4Yrs</th><th>5-15Yrs</th><th>16+Yrs</th>' . $cell($X) . $cell($X, 2) . "</tr>\n";
foreach ($ageRows as $k => $label) {
  echo '<tr><td class="lbl" colspan="2">' . $label . '</td>' . $cell($pa($k, 'a0_4')) . $cell($pa($k, 'a5_15')) . $cell($pa($k, 'a16')) . $cell($X) . $cell($X, 2) . "</tr>\n";
}
echo '<tr><td class="g" colspan="2"></td><th colspan="3" class="pos-h">Positive</th>' . $cell($X) . $cell($X, 2) . "</tr>\n";
foreach ($totRows as $k => $label) {
  echo $line('<tr><td class="lbl" colspan="2">' . $label . '</td>', [$pa($k, 'a0_4') + $pa($k, 'a5_15') + $pa($k, 'a16'), $X, $X, $X]);
}

/* 4. urine */
echo $line('<tr class="sec"><td class="lbl" colspan="3">4. Urine</td>', [$X, $X, $grp('urine', 'u5'), $grp('urine', 'o5')]);
$first = true;
foreach (['urine_sug' => '4.1. Sugar', 'urine_alb' => '4.2. Albumin', 'urine_preg' => '4.3. Pregnancy test'] as $k => $label) {
  $lead = $first ? '<tr><td class="of" rowspan="3">Of which</td>' : '<tr>';
  $first = false;
  echo $line($lead . '<td class="lbl" colspan="2">' . $label . '</td>', $pn($k));
}

/* 5. bacteriology */
echo $line('<tr class="sec"><td class="lbl" colspan="3">5. Bacteriology</td>', [$X, $X, $grp('bact', 'u5'), $grp('bact', 'o5')]);
$bact = [
  '5.1. Vaginal swab'  => ['5.1.a Fresh' => 'swab_fresh_vag', '5.1.b Gram' => 'swab_gram_vag', '5.1.c Of which diplococcus gram (-)' => 'diplo_vag'],
  '5.2. Urethral swab' => ['5.2.a Fresh' => 'swab_fresh_ureth', '5.2.b Gram' => 'swab_gram_ureth', '5.2.c Of which diplococcus gram (-)' => 'diplo_ureth'],
  '5.3 Urine'          => ['5.3.a Fresh' => 'urine_fresh', '5.3.b Gram' => 'urine_gram', '5.3.c Of which diplococcus gram (-)' => 'diplo_urine'],
];
$firstGroup = true;
foreach ($bact as $group => $rows) {
  $i = 0;
  foreach ($rows as $label => $k) {
    $lead = '<tr>';
    if ($firstGroup && $i === 0) $lead .= '<td rowspan="9"></td>';
    if ($i === 0) $lead .= '<td class="sub" rowspan="3">' . $group . '</td>';
    $vals = $i === 2 ? [$ex($k, 'pos'), $X, $X, $X] : $pn($k);
    echo $line($lead . '<td class="lbl">' . $label . '</td>', $vals);
    $i++;
  }
  $firstGroup = false;
}

/* 6. blood */
echo $line('<tr class="sec"><td class="lbl" colspan="3">6. Blood</td>', [$X, $X, $grp('blood', 'u5'), $grp('blood', 'o5')]);
$blood = [
  ['6.1. RPR', 'rpr', 'pn'], ['6.2. HIV final result', 'hiv', 'pn'],
  ['6.3. ESR', 'esr', 't'], ['6.4. Full Blood Count (FBC/NFS)', 'fbc', 't'], ['6.5. ALAT(GPT)', 'alat', 't'],
  ['6.6. Creatinine', 'creat', 't'], ['6.7. Blood glucose', 'glucose', 't'], ['6.8. Amylase', 'amylase', 't'],
  ['6.9. CD<sub>4</sub>', 'cd4', 't'], ['6.10. Pregnancy test', 'blood_preg', 'pn'],
];
foreach ($blood as $i => [$label, $k, $kind]) {
  $lead = '<tr>' . ($i === 0 ? '<td rowspan="' . count($blood) . '"></td>' : '');
  echo $line($lead . '<td class="lbl" colspan="2">' . $label . '</td>', $kind === 'pn' ? $pn($k) : $tested($k));
}

/* 7-9 */
echo $line('<tr class="sec"><td class="lbl" colspan="3">7. Other Lab tests</td>', $tested('other'));
$tot = $lab['total'] ?? [];
echo $line('<tr class="sec"><td class="lbl" colspan="3">8. TOTAL tests conducted in the laboratory</td>', [$X, $X, (int) ($tot['u5'] ?? 0), (int) ($tot['o5'] ?? 0)]);
echo $line('<tr class="sec"><td class="lbl" colspan="3">9. Total Samples received in laboratory specific to notifiable diseases (outbreak)</td>', $full('outbreak'));
?>
            </tbody>
          </table>
          <div class="hl-note">Source: lab results of the period (deleted and "not done" left out), each on the line of its exam; findings read from the result comment.
            Age on the day of the result. Urine / bacteriology / blood totals = samples (patient, day). Printed by <?= $h($_SESSION['name'] ?? '') ?> on <?= date('d M Y H:i') ?>.</div>
        </div>
        </div>
      </div>
<script>
(function () {
  var m = document.getElementById('hlMonth'), f = document.getElementById('hlFrom'), t = document.getElementById('hlTo');
  if (!m || !f || !t) return;
  m.addEventListener('change', function () {           // a month fills From / To with its first and last day
    if (!/^\d{4}-\d{2}$/.test(m.value)) return;
    var p = m.value.split('-'), last = new Date(+p[0], +p[1], 0).getDate();
    f.value = m.value + '-01';
    t.value = m.value + '-' + String(last).padStart(2, '0');
  });
  function clearMonth() {                              // dates that are not a whole month: no month shown
    var p = (f.value || '').split('-');
    var whole = p.length === 3 && p[2] === '01' && t.value === (p[0] + '-' + p[1] + '-' + String(new Date(+p[0], +p[1], 0).getDate()).padStart(2, '0'));
    m.value = whole ? p[0] + '-' + p[1] : '';
  }
  f.addEventListener('change', clearMonth);
  t.addEventListener('change', clearMonth);
})();
document.querySelectorAll('table.hl td.n').forEach(function (td) { if (td.textContent.trim() === '0') td.classList.add('zero'); });
</script>
<?php lab_shell_foot(['base' => '../']); ?>
