<?php
session_start();
include(__DIR__ . '/../../link.php');
if (!$_SESSION['valid_user']) {
  header("Location: ../../login.php");
  exit;
}
require_once __DIR__ . '/../sections/lab_shell.php';
require_once __DIR__ . '/php/exams_by_insurance.php';

/* Period: posted (p1/p2 kept for old bookmarks), otherwise today. */
$p1 = lab_date($_POST['p1'] ?? '');
$p2 = lab_date($_POST['p2'] ?? '');
if ($p1 > $p2) { [$p1, $p2] = [$p2, $p1]; }
$today = date('Y-m-d');
$view  = ($_POST['view'] ?? 'exam') === 'insurance' ? 'insurance' : 'exam';

$data = lab_exams_by_insurance($link, $p1, $p2);
$S = $data['summary'];
$insNames = array_keys($data['insurances']);
$periodLabel = $p1 === $p2 ? date('d M Y', strtotime($p1)) : date('d M', strtotime($p1)) . ' to ' . date('d M Y', strtotime($p2));
$fmt = function ($n) { return number_format((float) $n); };

lab_shell_head([
  'title'    => 'Lab exams',
  'subtitle' => 'Examinations ordered in the period: quantity and amount, by exam and by insurance.',
  'active'   => 'labexam',
  'base'     => '../',
  'actions'  => '<button class="btn" type="button" data-csv="#tableExam" data-csv-name="lab-exams-' . $p1 . '_' . $p2 . '"><span class="h-icon" data-icon="download"></span> CSV</button>'
              . '<button class="btn" type="button" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>',
  'head'     => '<style>
    .lx thead th.ins { text-align: right; max-width: 96px; white-space: normal; line-height: 1.2; }
    .lx tbody td.z { color: var(--muted-2); }
    .lx tbody td.name { font-weight: 600; }
    .lx tbody td.name .sub { font-weight: 400; }
    .lx tfoot td { position: sticky; bottom: 0; background: var(--surface-alt); font-weight: 700; border-top: 1px solid var(--border); font-variant-numeric: tabular-nums; }
    .lx .share { display: inline-block; height: 6px; border-radius: 3px; background: var(--primary); vertical-align: middle; margin-right: 6px; }
    .lx-view { margin-left: 4px; }
  </style>',
]);
?>
      <div class="panel lab-report">
        <form action="" method="post" class="ll-toolbar" id="lxForm">
          <input type="hidden" name="view" id="viewField" value="<?= $view ?>">
          <div class="field sm">
            <label>Period</label>
            <div class="date-wrap<?= ($p1 !== $today || $p2 !== $today) ? ' is-on' : '' ?>">
              <input type="date" name="p1" value="<?= lab_h($p1) ?>" aria-label="From">
              <span class="muted">to</span>
              <input type="date" name="p2" value="<?= lab_h($p2) ?>" aria-label="To">
            </div>
          </div>
          <div class="field sm">
            <label>Quick pick</label>
            <div class="ll-presets">
              <button type="button" data-preset="today">Today</button>
              <button type="button" data-preset="week">This week</button>
              <button type="button" data-preset="month">This month</button>
              <button type="button" data-preset="lastmonth">Last month</button>
              <button type="button" data-preset="quarter">This quarter</button>
            </div>
          </div>
          <button class="btn btn-primary" type="submit" style="height:34px">Show</button>
          <div class="field sm lx-view" style="margin-left:auto">
            <label>View</label>
            <div class="pill-toggle" data-views>
              <button type="button" data-value="exam"<?= $view === 'exam' ? ' class="active"' : '' ?>>By exam × insurance</button>
              <button type="button" data-value="insurance"<?= $view === 'insurance' ? ' class="active"' : '' ?>>By insurance</button>
            </div>
          </div>
        </form>

        <div class="print-header print-only"><h1>Laboratory exams by insurance</h1><div class="meta">Period <?= lab_h($p1) ?> to <?= lab_h($p2) ?> · Printed by <?= lab_h($_SESSION['name'] ?? '') ?> on <?= date('d M Y H:i') ?></div></div>

        <div class="ll-summary">
          <span><b><?= lab_h($periodLabel) ?></b></span>
          <span class="sep"></span>
          <span><b><?= $fmt($S['qty']) ?></b> <span class="k">exam<?= $S['qty'] === 1 ? '' : 's' ?> ordered</span></span>
          <span><b><?= $fmt($S['patients']) ?></b> <span class="k">patient<?= $S['patients'] === 1 ? '' : 's' ?></span></span>
          <span><b><?= $S['exams'] ?></b> <span class="k">exam type<?= $S['exams'] === 1 ? '' : 's' ?></span></span>
          <span><b><?= $S['insurances'] ?></b> <span class="k">insurance<?= $S['insurances'] === 1 ? '' : 's' ?></span></span>
          <span class="sep"></span>
          <span><span class="k">Amount</span> <b><?= $fmt($S['amount']) ?> RWF</b></span>
          <div class="search">
            <span class="h-icon" data-icon="search"></span>
            <input id="searchInput" placeholder="Filter" autocomplete="off">
            <button class="clear" type="button" aria-label="Clear">×</button>
          </div>
        </div>

        <!-- ===== View 1: exam × insurance pivot ===== -->
        <div class="ll-wrap" data-view="exam"<?= $view === 'exam' ? '' : ' hidden' ?>>
          <table class="ll lx" id="tableExam">
            <thead>
              <tr>
                <th>#</th>
                <th>Examination</th>
                <?php foreach ($insNames as $n): ?><th class="ins"><?= lab_h($n) ?></th><?php endforeach; ?>
                <th class="num">Total</th>
                <th class="num">Amount (RWF)</th>
              </tr>
            </thead>
            <tbody id="tableBody">
<?php
if (!$data['exams']) {
  echo '<tr><td colspan="' . (4 + count($insNames)) . '"><div class="table-empty ll-empty"><span class="h-icon" data-icon="inbox"></span><span>No laboratory orders between ' . lab_h($p1) . ' and ' . lab_h($p2) . '.</span></div></td></tr>';
} else {
  $i = 0; $max = max(array_map(function ($e) { return $e['qty']; }, $data['exams'])) ?: 1;
  foreach ($data['exams'] as $id => $e) {
    $i++;
    echo '<tr>';
    echo '<td class="muted tnum">' . $i . '</td>';
    echo '<td class="name"><span class="share" style="width:' . max(4, (int) round($e['qty'] / $max * 60)) . 'px"></span>' . lab_h($e['name']) . '</td>';
    foreach ($insNames as $n) {
      $c = $data['cells'][$id][$n] ?? null;
      echo '<td class="num' . ($c ? '' : ' z') . '">' . ($c ? $fmt($c['qty']) : '·') . '</td>';
    }
    echo '<td class="num bold">' . $fmt($e['qty']) . '</td>';
    echo '<td class="num">' . $fmt($e['amount']) . '</td>';
    echo '</tr>';
  }
}
?>
            </tbody>
            <?php if ($data['exams']): ?>
            <tfoot>
              <tr>
                <td colspan="2">Total</td>
                <?php foreach ($insNames as $n): ?><td class="num"><?= $fmt($data['insurances'][$n]['qty']) ?></td><?php endforeach; ?>
                <td class="num"><?= $fmt($S['qty']) ?></td>
                <td class="num"><?= $fmt($S['amount']) ?></td>
              </tr>
            </tfoot>
            <?php endif; ?>
          </table>
        </div>

        <!-- ===== View 2: by insurance ===== -->
        <div class="ll-wrap" data-view="insurance"<?= $view === 'insurance' ? '' : ' hidden' ?>>
          <table class="ll lx" id="tableIns">
            <thead>
              <tr><th>#</th><th>Insurance</th><th class="num">Patients</th><th class="num">Exams</th><th class="num">Share</th><th class="num">Amount (RWF)</th><th class="num">Avg / patient</th></tr>
            </thead>
            <tbody>
<?php
if (!$data['insurances']) {
  echo '<tr><td colspan="7"><div class="table-empty ll-empty"><span class="h-icon" data-icon="inbox"></span><span>No laboratory orders in this period.</span></div></td></tr>';
} else {
  $i = 0;
  foreach ($data['insurances'] as $n => $r) {
    $i++;
    $share = $S['qty'] ? round($r['qty'] / $S['qty'] * 100) : 0;
    echo '<tr>';
    echo '<td class="muted tnum">' . $i . '</td>';
    echo '<td class="name">' . lab_h($n) . '</td>';
    echo '<td class="num">' . $fmt($r['patients']) . '</td>';
    echo '<td class="num bold">' . $fmt($r['qty']) . '</td>';
    echo '<td class="num"><span class="share" style="width:' . max(4, (int) round($share * 0.8)) . 'px"></span>' . $share . '%</td>';
    echo '<td class="num">' . $fmt($r['amount']) . '</td>';
    echo '<td class="num">' . ($r['patients'] ? $fmt($r['amount'] / $r['patients']) : '-') . '</td>';
    echo '</tr>';
  }
}
?>
            </tbody>
            <?php if ($data['insurances']): ?>
            <tfoot>
              <tr><td colspan="2">Total</td><td class="num"><?= $fmt($S['patients']) ?></td><td class="num"><?= $fmt($S['qty']) ?></td><td class="num">100%</td><td class="num"><?= $fmt($S['amount']) ?></td><td class="num"><?= $S['patients'] ? $fmt($S['amount'] / $S['patients']) : '-' ?></td></tr>
            </tfoot>
            <?php endif; ?>
          </table>
        </div>

        <div class="panel-footer"><span class="muted small">Amount = each order's own unit tariff × quantity, so it reflects the insurance in force when the exam was ordered. Deleted orders are excluded. Patients with several insurances in the period are counted once in the total.</span></div>
      </div>
<?php
ob_start();
?>
<script>
(function () {
  /* remember the chosen view across submits; CSV button follows the visible table */
  document.addEventListener('toggle:change', function (e) {
    if (!e.target.closest('[data-views]')) return;
    document.getElementById('viewField').value = e.target.dataset.value;
    var csv = document.querySelector('[data-csv]'); if (csv) csv.dataset.csv = e.target.dataset.value === 'insurance' ? '#tableIns' : '#tableExam';
  });
})();
</script>
<?php
$lxScripts = ob_get_clean();
lab_shell_foot(['base' => '../', 'scripts' => $lxScripts]);
?>
