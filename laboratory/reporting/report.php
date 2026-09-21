<?php
session_start();
include(__DIR__ . '/../../link.php');
if (!$_SESSION['valid_user']) {
  header("Location: ../../login.php");
  exit;
}
ini_set('memory_limit', '500M');
require_once __DIR__ . '/../sections/lab_shell.php';
require_once __DIR__ . '/php/line_listing.php';

$choice = isset($_POST['item_id']) && $_POST['item_id'] !== '' ? (int) $_POST['item_id'] : 0;
$date1  = lab_date($_POST['date1'] ?? '');
$date2  = lab_date($_POST['date2'] ?? '');
if ($date1 > $date2) { [$date1, $date2] = [$date2, $date1]; }
$ran    = isset($_POST['item_id']) && $choice > 0;
$today  = date('Y-m-d');

/* Exam catalogue - only exams that actually have results (as before). */
$exams = lab_ll_all($link, "SELECT DISTINCT a.act, a.act_id FROM acts a INNER JOIN lab_results lr ON a.act_id = lr.exam_id WHERE a.type = 'laboratoire' ORDER BY a.act ASC", '', []);
$examName = '';
foreach ($exams as $e) { if ((int) $e['act_id'] === $choice) { $examName = (string) $e['act']; break; } }

$data = $ran ? lab_line_listing($link, $choice, $date1, $date2) : ['days' => [], 'summary' => null];
$S = $data['summary'];

$periodLabel = $date1 === $date2 ? date('d M Y', strtotime($date1)) : date('d M', strtotime($date1)) . ' to ' . date('d M Y', strtotime($date2));

$actions = '<button class="btn" type="button" data-action="print"' . ($ran ? '' : ' disabled') . '><span class="h-icon" data-icon="print"></span> Print</button>';
if ($ran) {
  $actions .= '<form method="POST" action="php/export_excel.php" style="display:inline">'
    . '<input type="hidden" name="item_id" value="' . $choice . '">'
    . '<input type="hidden" name="date1" value="' . lab_h($date1) . '">'
    . '<input type="hidden" name="date2" value="' . lab_h($date2) . '">'
    . '<button type="submit" class="btn btn-primary"><span class="h-icon" data-icon="download"></span> Export to Excel</button></form>';
}

lab_shell_head([
  'title'    => 'Line listing',
  'subtitle' => 'One examination, one period, one patient per line, with order and result times, turnaround and staff.',
  'active'   => 'report',
  'base'     => '../',
  'actions'  => $actions,
]);
?>
      <div class="panel lab-report">
        <form action="" method="post" class="ll-toolbar" id="llForm">
          <div class="field sm ll-exam">
            <label for="item_id">Examination</label>
            <select name="item_id" id="item_id" required>
              <option value="">Select the examination</option>
              <?php foreach ($exams as $e): ?>
                <option value="<?= (int) $e['act_id'] ?>"<?= (int) $e['act_id'] === $choice ? ' selected' : '' ?>><?= lab_h($e['act']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field sm">
            <label>Period</label>
            <div class="date-wrap<?= ($date1 !== $today || $date2 !== $today) ? ' is-on' : '' ?>">
              <input type="date" name="date1" id="date1" value="<?= lab_h($date1) ?>" aria-label="From">
              <span class="muted">to</span>
              <input type="date" name="date2" id="date2" value="<?= lab_h($date2) ?>" aria-label="To">
            </div>
          </div>
          <div class="field sm">
            <label>Quick pick</label>
            <div class="ll-presets" id="llPresets">
              <button type="button" data-preset="today">Today</button>
              <button type="button" data-preset="week">This week</button>
              <button type="button" data-preset="month">This month</button>
              <button type="button" data-preset="lastmonth">Last month</button>
            </div>
          </div>
          <button class="btn btn-primary" type="submit" style="height:34px">Show</button>
        </form>

        <?php if ($ran): ?>
          <div class="print-header print-only"><h1>Line listing: <?= lab_h($examName) ?></h1><div class="meta">Period <?= lab_h($date1) ?> to <?= lab_h($date2) ?> · Printed by <?= lab_h($_SESSION['name'] ?? '') ?> on <?= date('d M Y H:i') ?></div></div>
          <div class="ll-summary">
            <span><b><?= lab_h($examName) ?></b> <span class="k">· <?= lab_h($periodLabel) ?></span></span>
            <span class="sep"></span>
            <span><b><?= $S['results'] ?></b> <span class="k">result<?= $S['results'] === 1 ? '' : 's' ?></span></span>
            <span><b><?= $S['patients'] ?></b> <span class="k">patient<?= $S['patients'] === 1 ? '' : 's' ?></span></span>
            <span class="sep"></span>
            <span class="badge b-danger"><span class="dot"></span><?= $S['pos'] ?> positive<?= $S['positivity'] !== null ? ' · ' . $S['positivity'] . '%' : '' ?></span>
            <span class="badge b-neutral"><span class="dot"></span><?= $S['neg'] ?> negative</span>
            <?php if ($S['other']): ?><span class="badge b-neutral"><?= $S['other'] ?> value / other</span><?php endif; ?>
            <?php if ($S['nd']): ?><span class="badge b-neutral"><?= $S['nd'] ?> not done</span><?php endif; ?>
            <span class="sep"></span>
            <span><span class="k">Turnaround, median</span> <b><?= lab_ll_fmt_tat($S['tat_median']) ?></b><?php if ($S['tat_n'] && $S['tat_n'] < $S['results']): ?> <span class="k">(<?= $S['tat_n'] ?> with order time)</span><?php endif; ?></span>
            <div class="search">
              <span class="h-icon" data-icon="search"></span>
              <input id="searchInput" placeholder="Filter lines" autocomplete="off">
              <button class="clear" type="button" aria-label="Clear">×</button>
            </div>
          </div>
        <?php elseif (isset($_POST['item_id'])): ?>
          <div class="panel-body"><div class="alert-box warn"><span class="h-icon" data-icon="alert"></span><div><b>Select an examination first</b>The listing needs one examination and a period.</div></div></div>
        <?php endif; ?>

        <div class="ll-wrap">
          <table class="ll">
            <thead>
              <tr>
                <th>#</th>
                <th>Patient</th>
                <th>Location</th>
                <th>Phone</th>
                <th>Complaint</th>
                <th>Ordered</th>
                <th>Result</th>
                <th>Resulted</th>
                <th class="num">Turnaround</th>
                <th>Lab tech</th>
                <th>Clinician</th>
              </tr>
            </thead>
            <tbody id="tableBody">
<?php
if (!$ran) {
  echo '<tr><td colspan="11"><div class="table-empty ll-empty"><span class="h-icon" data-icon="list"></span><span>Choose an examination and a period, then press Show.</span></div></td></tr>';
} elseif (!$data['days']) {
  echo '<tr><td colspan="11"><div class="table-empty ll-empty"><span class="h-icon" data-icon="inbox"></span><span>No results for ' . lab_h($examName) . ' between ' . lab_h($date1) . ' and ' . lab_h($date2) . '.</span></div></td></tr>';
} else {
  $n = 0;
  foreach ($data['days'] as $day) {
    echo '<tr class="ll-day"><td colspan="11">' . date('l d F Y', strtotime($day['date'])) . '<span class="badge b-neutral">' . count($day['rows']) . '</span></td></tr>';
    foreach ($day['rows'] as $r) {
      $n++;
      $badge = ['pos' => 'b-danger', 'neg' => 'b-neutral', 'nd' => 'b-neutral', 'group' => 'b-neutral'];
      $result = isset($badge[$r['result_kind']])
        ? '<span class="badge ' . $badge[$r['result_kind']] . '">' . ($r['result_kind'] === 'pos' || $r['result_kind'] === 'neg' ? '<span class="dot"></span>' : '') . lab_h($r['result_label']) . '</span>'
        : '<span class="lab-val" title="' . lab_h($r['result_label']) . '">' . lab_h($r['result_label']) . '</span>';
      if ($r['result_kind'] === 'pos' && $r['comment'] !== '') $result .= '<span class="sub">' . lab_h($r['comment']) . '</span>';
      if ($r['result_kind'] === 'neg' && $r['comment'] !== '') $result .= '<span class="sub">' . lab_h($r['comment']) . '</span>';

      $tatCls = $r['tat_min'] === null ? '' : ($r['tat_min'] > 24 * 60 ? ' late' : ($r['tat_min'] > 4 * 60 ? ' slow' : ''));
      $loc1 = trim($r['district'] . ($r['sector'] !== '' ? ' · ' . $r['sector'] : ''), ' ·');
      $loc2 = trim($r['cell'] . ($r['village'] !== '' ? ' · ' . $r['village'] : ''), ' ·');

      echo '<tr class="' . ($r['result_kind'] === 'pos' ? 'is-pos' : '') . '">';
      echo '<td class="muted tnum">' . $n . '</td>';
      echo '<td><div class="pat"><div class="ava">' . lab_h(lab_initials($r['name'])) . '</div><div class="info"><div class="name">' . lab_h($r['name']) . '</div><div class="id">#' . $r['code'] . ' · ' . $r['sex'] . ($r['age'] !== '' ? ' · ' . lab_h($r['age']) : '') . ($r['insurance'] !== '' ? ' · ' . lab_h($r['insurance']) : '') . '</div></div></div></td>';
      echo '<td>' . lab_h($loc1 !== '' ? $loc1 : '-') . ($loc2 !== '' ? '<span class="sub">' . lab_h($loc2) . '</span>' : '') . '</td>';
      echo '<td class="t">' . lab_h($r['tel'] !== '' ? $r['tel'] : '-') . '</td>';
      echo '<td class="plaint">' . ($r['plaint'] !== '' ? lab_h($r['plaint']) : '<span class="muted">-</span>') . '</td>';
      echo '<td class="t">' . ($r['ordered_at'] !== '' ? date('H:i', strtotime($r['ordered_at'])) . '<span class="sub">' . date('d M', strtotime($r['ordered_at'])) . '</span>' : '<span class="muted">-</span>') . '</td>';
      echo '<td>' . $result . '</td>';
      echo '<td class="t">' . ($r['resulted_at'] !== '' ? date('H:i', strtotime($r['resulted_at'])) . '<span class="sub">' . date('d M', strtotime($r['resulted_at'])) . '</span>' : '<span class="muted">-</span>') . '</td>';
      echo '<td class="num"><span class="tat' . $tatCls . '">' . lab_ll_fmt_tat($r['tat_min']) . '</span></td>';
      echo '<td>' . lab_h($r['lab_tech'] !== '' ? $r['lab_tech'] : '-') . '</td>';
      echo '<td>' . ($r['clinician'] !== '' ? lab_h($r['clinician']) : '<span class="muted">-</span>') . '</td>';
      echo '</tr>';
    }
  }
}
?>
            </tbody>
          </table>
        </div>
        <?php if ($ran && $data['days']): ?>
          <div class="panel-footer"><span class="muted small">Turnaround = time from the laboratory order to the recorded result. Amber over 4 h, red over 24 h. Positive lines carry a red edge.</span></div>
        <?php endif; ?>
      </div>
<?php lab_shell_foot(['base' => '../']); ?>
