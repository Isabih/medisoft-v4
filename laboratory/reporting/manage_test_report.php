<?php
session_start();
include ('../../link.php');
if (!$_SESSION['valid_user']) {
  header("Location: ../../login.php");
  exit;
}
require_once __DIR__ . '/../sections/lab_shell.php';

/* Period: posted, otherwise today. */
$p1 = lab_date($_POST['p1'] ?? '');
$p2 = lab_date($_POST['p2'] ?? '');
$isToday = ($p1 === date('Y-m-d') && $p2 === date('Y-m-d'));

lab_shell_head([
  'title'    => 'Results report',
  'subtitle' => 'Results recorded in the period, per examination: positive, negative and other.',
  'active'   => 'testreport',
  'base'     => '../',
  'actions'  => '<button class="btn" type="button" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>',
]);
?>
      <div class="panel lab-report">
        <div class="panel-header">
          <h2>Results by examination</h2>
          <span class="sub"><?= $isToday ? 'Today' : lab_h($p1) . ' to ' . lab_h($p2) ?></span>
        </div>
        <div class="toolbar">
          <form action="manage_test_report.php" method="post" class="lab-filter">
            <div class="date-wrap<?= $isToday ? '' : ' is-on' ?>">
              <span class="date-label">Period</span>
              <input type="date" id="fromDate" name="p1" value="<?= lab_h($p1) ?>" required aria-label="From">
              <span class="muted">to</span>
              <input type="date" id="toDate" name="p2" value="<?= lab_h($p2) ?>" required aria-label="To">
            </div>
            <button class="btn btn-primary" type="submit">Show</button>
          </form>
          <div class="search ml-auto">
            <span class="h-icon" data-icon="search"></span>
            <input id="searchInput" placeholder="Filter by examination" autocomplete="off">
            <button class="clear" type="button" aria-label="Clear">×</button>
          </div>
        </div>
        <div class="print-header print-only"><h1>Laboratory results report</h1><div class="meta">Period <?= lab_h($p1) ?> to <?= lab_h($p2) ?> · Printed by <?= lab_h($_SESSION['name'] ?? '') ?></div></div>
        <div class="table-wrap">
          <table class="tbl compact">
            <thead>
              <tr><th>#</th><th>Lab exam</th><th class="num">Positive</th><th class="num">Negative</th><th class="num">Others</th><th class="num">Total</th><th class="num">Positivity</th></tr>
            </thead>
            <tbody id="tableBody">
<?php
$totp = 0;
$totn = 0;
$toto = 0;
$gt = 0;

$med = "SELECT DISTINCT exam_id, act FROM lab_results, acts WHERE lab_results.exam_id = acts.act_id AND lab_results.date BETWEEN '$p1' AND '$p2' ORDER BY act";
$retvalmed = mysqli_query($link, $med);

if (!$retvalmed) {
  die('Could not get data: ' . mysqli_error($link));
}

$i = 0;
while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
  $i++;
  $itm = $rowmed['act'];
  $med_id = $rowmed['exam_id'];

  $me = "SELECT COUNT(pos_neg_result) AS cnt FROM lab_results WHERE exam_id = '$med_id' AND pos_neg_result IN ('1','A+','A-','B+','B-','AB+','AB-','O+','O-') AND date BETWEEN '$p1' AND '$p2'";
  $retvalme = mysqli_query($link, $me);
  $resp = mysqli_fetch_array($retvalme, MYSQLI_ASSOC)['cnt'];
  $totp += $resp;

  $me = "SELECT COUNT(pos_neg_result) AS cnt FROM lab_results WHERE exam_id = '$med_id' AND pos_neg_result='3' AND date BETWEEN '$p1' AND '$p2'";
  $retvalme = mysqli_query($link, $me);
  $resn = mysqli_fetch_array($retvalme, MYSQLI_ASSOC)['cnt'];
  $totn += $resn;

  $me = "SELECT COUNT(pos_neg_result) AS cnt FROM lab_results WHERE exam_id = '$med_id' AND pos_neg_result='2' AND date BETWEEN '$p1' AND '$p2'";
  $retvalme = mysqli_query($link, $me);
  $reso = mysqli_fetch_array($retvalme, MYSQLI_ASSOC)['cnt'];
  $toto += $reso;

  $total = $resp + $resn + $reso;
  $gt += $total;
  $conclusive = $resp + $resn;
  $rate = $conclusive ? round($resp / $conclusive * 100) : null;
  $rateCls = $rate === null ? '' : ($rate >= 50 ? 'bad' : ($rate >= 20 ? 'warn' : 'good'));

  echo '<tr>';
  echo '<td class="muted tnum">' . $i . '</td>';
  echo '<td class="bold">' . lab_h($itm) . '</td>';
  echo '<td class="num">' . ($resp ? '<span class="vital high">' . (int) $resp . '</span>' : '<span class="muted">0</span>') . '</td>';
  echo '<td class="num">' . ($resn ? '<span class="vital ok">' . (int) $resn . '</span>' : '<span class="muted">0</span>') . '</td>';
  echo '<td class="num">' . (int) $reso . '</td>';
  echo '<td class="num bold">' . (int) $total . '</td>';
  echo '<td class="num">' . ($rate === null ? '<span class="muted">-</span>' : '<span class="rate-pill ' . $rateCls . '">' . $rate . '%</span>') . '</td>';
  echo '</tr>';
}
if ($i === 0) {
  echo '<tr><td colspan="7"><div class="table-empty"><span class="h-icon" data-icon="inbox"></span><span>No results recorded in this period.</span></div></td></tr>';
}
$gRate = ($totp + $totn) ? round($totp / ($totp + $totn) * 100) : null;
?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="2">Total</td>
                <td class="num"><?= (int) $totp ?></td>
                <td class="num"><?= (int) $totn ?></td>
                <td class="num"><?= (int) $toto ?></td>
                <td class="num"><?= (int) $gt ?></td>
                <td class="num"><?= $gRate === null ? '-' : $gRate . '%' ?></td>
              </tr>
            </tfoot>
          </table>
        </div>
        <div class="panel-footer"><span class="muted small">Positivity = positive ÷ (positive + negative). Blood-group results count as positive in this report, as before.</span></div>
      </div>
<?php lab_shell_foot(['base' => '../']); ?>
