<?php
session_start();
include('../../link.php');
if (!$_SESSION['valid_user']) {
  header("Location: ../../login.php");
  exit;
}
require_once __DIR__ . '/../sections/lab_shell.php';
require_once __DIR__ . '/php/lab_registers.php';

$today   = date('Y-m-d');
$date1   = lab_date($_GET['date1'] ?? '', $today);
$date2   = lab_date($_GET['date2'] ?? '', $today);
if ($date1 > $date2) { $t = $date1; $date1 = $date2; $date2 = $t; }
$embed     = !empty($_GET['embed']);                 // inside the modal on the Register report page
$presets   = lab_reg_presets();
$catalogue = lab_reg_catalogue($link);
$panels    = require __DIR__ . '/../php/lab_panels.php';

/* Which examinations: a preset key, or an explicit list of act ids. */
$regKey = (string) ($_GET['reg'] ?? '');
$ids = [];
if ($regKey !== '' && isset($presets[$regKey])) {
  $ids = $presets[$regKey]['acts'];
  $title = $presets[$regKey]['name'];
} else {
  $raw = $_GET['tests'] ?? [];
  $ids = array_map('intval', is_array($raw) ? $raw : explode(',', (string) $raw));
  $title = trim((string) ($_GET['title'] ?? ''));
  if ($title === '') $title = 'Custom register';
}
$ids = array_values(array_unique(array_filter($ids, function ($id) use ($catalogue) { return isset($catalogue[$id]); })));
$tests = array_map(function ($id) use ($catalogue) { return $catalogue[$id]; }, $ids);

$data = $ids ? lab_reg_rows($link, $ids, $date1, $date2, $catalogue, $panels) : ['rows' => [], 'used' => [], 'fields' => []];
$rows = $data['rows'];

/* Column plan: a test with parsed panel values becomes one column per value. */
$columns = [];
foreach ($tests as $t) {
  $sub = [];
  $present = $data['fields'][$t['act_id']] ?? [];
  if ($present) {
    $pk = lab_reg_panel_for($t, $panels);
    if ($pk !== null) {
      foreach ($panels[$pk]['fields'] as $f) { $lk = strtolower($f['key']); if (isset($present[$lk])) $sub[$lk] = $f['key'] . (!empty($f['unit']) ? ' ' . $f['unit'] : ''); }
    }
  }
  $columns[] = ['id' => $t['act_id'], 'name' => $t['act'], 'sub' => $sub];
}
$testCols = 0; foreach ($columns as $c) { $testCols += max(1, count($c['sub'])); }

$facility = lab_ll_one($link, "SELECT district, hc FROM address LIMIT 1", '', []) ?: ['district' => '', 'hc' => ''];
$facilityLine = 'REPUBLIC OF RWANDA, MINISTRY OF HEALTH'
  . ($facility['district'] !== '' ? ', ' . strtoupper($facility['district']) . ' DISTRICT' : '')
  . ($facility['hc'] !== '' ? ', ' . strtoupper($facility['hc']) . ' HC' : '');
$periodLabel = $date1 === $date2 ? date('d M Y', strtotime($date1)) : date('d M Y', strtotime($date1)) . ' to ' . date('d M Y', strtotime($date2));
$patients = count(array_unique(array_map(function ($r) { return $r['code']; }, $rows)));
$fileStem = 'register-' . preg_replace('/[^a-z0-9]+/i', '-', strtolower($title)) . '-' . $date1 . ($date2 !== $date1 ? '-' . $date2 : '');
$backUrl = 'manage_exam_report.php?date1=' . urlencode($date1) . '&date2=' . urlencode($date2) . '&tests=' . implode(',', $ids) . ($regKey !== '' ? '&reg=' . urlencode($regKey) : '');

/* ------------------------------------------------------------------ table --- */
ob_start();
?>
          <table class="tbl compact ll reg-table" id="regTable">
            <thead>
              <tr>
                <th rowspan="2">#</th>
                <th rowspan="2">Date</th>
                <th rowspan="2">Patient</th>
                <th rowspan="2">Age</th>
                <th rowspan="2">Sex</th>
                <th rowspan="2">Insurance</th>
                <th rowspan="2">Sector / cell</th>
                <?php foreach ($columns as $c): ?>
                  <?php if ($c['sub']): ?>
                    <th colspan="<?= count($c['sub']) ?>" class="reg-group"><?= lab_h($c['name']) ?></th>
                  <?php else: ?>
                    <th rowspan="2" class="reg-test"><?= lab_h($c['name']) ?></th>
                  <?php endif; ?>
                <?php endforeach; ?>
                <th rowspan="2">Lab tech</th>
              </tr>
              <tr>
                <?php foreach ($columns as $c): foreach ($c['sub'] as $lk => $label): ?>
                  <th class="reg-sub"><?= lab_h($label) ?></th>
                <?php endforeach; endforeach; ?>
              </tr>
            </thead>
            <tbody>
<?php
$n = 0;
foreach ($rows as $r) {
  $n++;
  echo '<tr>';
  echo '<td class="num">' . $n . '</td>';
  echo '<td class="t">' . date('d/m/Y', strtotime($r['date'])) . '</td>';
  echo '<td><div class="reg-pat">' . lab_h($r['name']) . '</div><div class="sub">#' . $r['code'] . '</div></td>';
  echo '<td class="reg-age">' . lab_h($r['age']) . '</td>';
  echo '<td>' . lab_h($r['sex']) . '</td>';
  echo '<td>' . lab_h($r['insurance'] !== '' ? $r['insurance'] : '-') . '</td>';
  echo '<td>' . lab_h(trim($r['sector'] . ($r['cell'] !== '' ? ' / ' . $r['cell'] : ''), ' /') ?: '-') . '</td>';
  foreach ($columns as $c) {
    $cell = $r['results'][$c['id']] ?? null;
    if (!$c['sub']) {
      echo '<td class="reg-val">' . ($cell ? lab_h($cell['text'] !== '' ? $cell['text'] : '-') : '') . '</td>';
      continue;
    }
    if (!$cell) { echo str_repeat('<td class="reg-val"></td>', count($c['sub'])); continue; }
    if (!$cell['fields']) {
      echo '<td class="reg-val" colspan="' . count($c['sub']) . '">' . lab_h($cell['text'] !== '' ? $cell['text'] : '-') . '</td>';
      continue;
    }
    $keys = array_keys($c['sub']); $last = end($keys);
    foreach ($c['sub'] as $lk => $label) {
      $f = $cell['fields'][$lk] ?? null;
      echo '<td class="reg-val' . ($f && $f['f'] !== '' ? ' is-flag' : '') . '">' . ($f ? lab_h($f['v']) . ($f['f'] !== '' ? ' <b>' . $f['f'] . '</b>' : '') : '')
         . ($lk === $last && $cell['note'] !== '' ? '<div class="sub">' . lab_h($cell['note']) . '</div>' : '') . '</td>';
    }
  }
  echo '<td>' . lab_h(implode(', ', $r['tech'])) . '</td>';
  echo '</tr>';
}
if (!$rows) {
  echo '<tr class="reg-empty"><td colspan="' . (8 + $testCols) . '"><div class="table-empty"><span class="h-icon" data-icon="inbox"></span><span>No result for these examinations in the period.</span></div></td></tr>';
}
?>
            </tbody>
          </table>
<?php
$tableHtml = ob_get_clean();

/* PDF export: the same table, drawn by jsPDF + autoTable (vendored, works offline). */
$pdfMeta = json_encode([
  'title' => 'Laboratory register: ' . $title, 'facility' => $facilityLine, 'period' => 'Period ' . $periodLabel,
  'printedBy' => 'Printed by ' . (string) ($_SESSION['name'] ?? '') . ' on ' . date('d M Y H:i'),
  'file' => $fileStem . '.pdf', 'entries' => count($rows), 'patients' => $patients,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
ob_start();
?>
<script src="../assets/js/vendor/jspdf.umd.min.js"></script>
<script src="../assets/js/vendor/jspdf.plugin.autotable.min.js"></script>
<script>
  window.LAB_REGISTER = <?= $pdfMeta ?>;
  window.labRegisterPdf = function () {
    var M = window.LAB_REGISTER, J = window.jspdf && window.jspdf.jsPDF;
    if (!J) { alert('PDF library not loaded.'); return; }
    // Wide registers go on A3 so every column keeps a readable width.
    var leaf = document.querySelectorAll('#regTable thead tr:first-child th[rowspan]').length + document.querySelectorAll('#regTable thead tr:nth-child(2) th').length;
    var doc = new J({ orientation: 'landscape', unit: 'mm', format: leaf > 17 ? 'a3' : 'a4' });
    var W = doc.internal.pageSize.getWidth(), H = doc.internal.pageSize.getHeight();
    doc.setFont('helvetica', 'normal'); doc.setFontSize(7.5); doc.setTextColor(90); doc.text(M.facility, 12, 10);
    doc.setFontSize(13); doc.setTextColor(0); doc.setFont('helvetica', 'bold'); doc.text(M.title, 12, 16);
    doc.setFont('helvetica', 'normal'); doc.setFontSize(8); doc.setTextColor(80);
    doc.text(M.period + '   ' + M.entries + ' entries, ' + M.patients + ' patients', 12, 21);
    doc.text(M.printedBy, W - 12, 21, { align: 'right' });
    doc.autoTable({
      html: '#regTable', startY: 25, theme: 'grid', useCss: false,
      styles: { fontSize: 6.5, cellPadding: 1.2, lineColor: [160, 160, 160], lineWidth: 0.15, textColor: 20, overflow: 'linebreak', valign: 'middle', minCellWidth: 11 },
      headStyles: { fillColor: [235, 235, 235], textColor: 20, fontStyle: 'bold', halign: 'center', fontSize: 6, overflow: 'linebreak' },
      columnStyles: { 0: { halign: 'right', cellWidth: 7 }, 1: { cellWidth: 16 }, 2: { cellWidth: 32 }, 3: { cellWidth: 9 }, 4: { cellWidth: 7 }, 5: { cellWidth: 16 }, 6: { cellWidth: 26 } },
      didParseCell: function (d) {
        // the on-screen table nests name/code and value/note; keep them on separate lines
        var raw = d.cell.raw; if (raw && raw.nodeType === 1) {
          var parts = []; raw.childNodes.forEach(function (n) { var t = (n.textContent || '').replace(/\s+/g, ' ').trim(); if (t) parts.push(t); });
          if (parts.length) d.cell.text = parts;
          if (raw.classList.contains('reg-val')) d.cell.styles.halign = 'center';
          if (raw.classList.contains('is-flag')) d.cell.styles.fontStyle = 'bold';
          if (raw.querySelector('.table-empty')) d.cell.text = ['No result for these examinations in the period.'];
        }
      },
      didDrawPage: function (d) {
        doc.setFontSize(7); doc.setTextColor(120);
        doc.text('Medisoft, ' + M.title + ', ' + M.period.replace(/^Period /, ''), 12, H - 6);
        doc.text('Page ' + d.pageNumber, W - 12, H - 6, { align: 'right' });
      },
      margin: { left: 12, right: 12, top: 25, bottom: 10 }
    });
    doc.save(M.file);
  };
</script>
<?php
$pdfScripts = ob_get_clean();

/* ---------------------------------------------------- embedded (modal) --- */
if ($embed):
  $ver = '20260914g';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= lab_h($title) ?> register</title>
<?php foreach (['variables', 'base', 'components', 'forms', 'pages'] as $c): ?>
<link rel="stylesheet" href="../assets/css/<?= $c ?>.css?v=<?= $ver ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="../assets/css/print.css?v=<?= $ver ?>" media="print">
<link rel="stylesheet" href="../assets/css/lab.css?v=<?= $ver ?>">
<style>
  body { background: var(--surface); margin: 0; }
  .reg-embed { padding: 14px 18px 18px; }
  .reg-embed .print-header { display: flex; justify-content: space-between; gap: 16px; border-bottom: 2px solid var(--text); padding-bottom: 8px; margin-bottom: 12px; }
  .reg-embed .print-header h1 { font-size: 16px; margin: 0; }
  .reg-embed .print-header .meta { font-size: 11px; color: var(--muted); text-align: right; }
</style>
</head>
<body>
<div class="reg-embed">
  <div class="print-header">
    <div><div class="reg-facility"><?= lab_h($facilityLine) ?></div><h1>Laboratory register: <?= lab_h($title) ?></h1></div>
    <div class="meta">Period <?= lab_h($periodLabel) ?><br><?= count($rows) ?> entries, <?= $patients ?> patients, <?= count($tests) ?> examinations</div>
  </div>
  <div class="table-wrap"><?= $tableHtml ?></div>
  <div class="print-footer print-only"><span>Medisoft, Laboratory register: <?= lab_h($title) ?></span><span><?= lab_h($periodLabel) ?></span></div>
</div>
<script src="../assets/js/icons.js?v=<?= $ver ?>"></script>
<?= $pdfScripts ?>
</body>
</html>
<?php
  exit;
endif;

/* ----------------------------------------------------------- full page --- */
lab_shell_head([
  'title'    => $title . ' register',
  'crumb'    => 'Register',
  'subtitle' => count($tests) . ' examination' . (count($tests) === 1 ? '' : 's') . ', ' . $periodLabel . '. One line per patient and day.',
  'active'   => 'register',
  'base'     => '../',
  'actions'  => '<a class="btn" href="' . lab_h($backUrl) . '"><span class="h-icon" data-icon="chevron-left"></span> All registers</a>'
              . '<button class="btn" type="button" data-csv="#regTable" data-csv-name="' . lab_h($fileStem) . '"><span class="h-icon" data-icon="download"></span> CSV</button>'
              . '<button class="btn" type="button" onclick="labRegisterPdf()"><span class="h-icon" data-icon="file"></span> PDF</button>'
              . '<button class="btn btn-primary" type="button" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>',
]);
?>
      <div class="panel lab-report reg-page">
        <form action="register.php" method="get" class="ll-toolbar no-print" id="regSwitch">
          <?php if ($regKey === ''): ?>
            <?php foreach ($ids as $id): ?><input type="hidden" name="tests[]" value="<?= $id ?>"><?php endforeach; ?>
            <input type="hidden" name="title" value="<?= lab_h($title) ?>">
          <?php endif; ?>
          <div class="field sm">
            <label for="regSel">Register</label>
            <select name="reg" id="regSel" data-autosubmit>
              <?php if ($regKey === ''): ?><option value="" selected><?= lab_h($title) ?> (<?= count($ids) ?> tests)</option><?php endif; ?>
              <?php foreach ($presets as $k => $p): ?>
                <option value="<?= lab_h($k) ?>"<?= $k === $regKey ? ' selected' : '' ?>><?= lab_h($p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field sm">
            <label>Period</label>
            <div class="date-wrap<?= ($date1 !== $today || $date2 !== $today) ? ' is-on' : '' ?>">
              <input type="date" name="date1" value="<?= lab_h($date1) ?>" aria-label="From">
              <span class="muted">to</span>
              <input type="date" name="date2" value="<?= lab_h($date2) ?>" aria-label="To">
            </div>
          </div>
          <div class="field sm">
            <label>Quick pick</label>
            <div class="ll-presets">
              <button type="button" data-preset="today">Today</button>
              <button type="button" data-preset="week">This week</button>
              <button type="button" data-preset="month">This month</button>
              <button type="button" data-preset="lastmonth">Last month</button>
            </div>
          </div>
          <button class="btn btn-primary" type="submit" style="height:34px">Show</button>
          <a class="btn ml-auto" href="<?= lab_h($backUrl) ?>" style="height:34px"><span class="h-icon" data-icon="settings"></span> Change tests</a>
        </form>
        <div class="print-header print-only">
          <div>
            <div class="reg-facility"><?= lab_h($facilityLine) ?></div>
            <h1>Laboratory register: <?= lab_h($title) ?></h1>
          </div>
          <div class="meta">Period <?= lab_h($periodLabel) ?><br>Printed by <?= lab_h($_SESSION['name'] ?? '') ?> on <?= date('d M Y H:i') ?></div>
        </div>
        <div class="ll-summary no-print">
          <span><b class="tnum"><?= count($rows) ?></b> entries</span>
          <span><b class="tnum"><?= $patients ?></b> patients</span>
          <span><b class="tnum"><?= count($tests) ?></b> examinations</span>
          <?php if (!$tests): ?><span class="muted">No examination selected.</span><?php endif; ?>
        </div>
        <div class="table-wrap"><?= $tableHtml ?></div>
        <div class="print-footer print-only"><span>Medisoft, Laboratory register: <?= lab_h($title) ?></span><span><?= lab_h($periodLabel) ?></span></div>
      </div>
<?php lab_shell_foot(['base' => '../', 'scripts' => $pdfScripts]); ?>
