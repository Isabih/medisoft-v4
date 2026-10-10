<?php
session_start();
include(__DIR__ . '/../../link.php');
if (!$_SESSION['valid_user']) {
  header("Location: ../../login.php");
  exit;
}
require_once __DIR__ . '/../sections/lab_shell.php';

/* Date to list: posted, otherwise today (the list used to be empty until OK was pressed). */
$date1 = lab_date($_POST['date1'] ?? '');

lab_shell_head([
  'title'    => 'Pending results',
  'subtitle' => 'Patients whose laboratory orders have no result yet. Open one to enter results.',
  'active'   => 'pending',
  'base'     => '../',
  'actions'  => '<button class="btn" type="button" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>',
]);

/* ---- count (query unchanged) ---- */
$totalPending = 0;
$products = "SELECT COUNT(DISTINCT client_id) AS tot FROM orders,acts WHERE orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$date1' AND orders.done=0 AND orders.discharge=0";
$retval = mysqli_query($link, $products);
if (!$retval) {
  die('Could not get data: ' . mysqli_error($link));
}
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
  $totalPending = (int) $row['tot'];
}
?>
      <div class="panel lab-report">
        <div class="panel-header">
          <h2>Waiting list</h2>
          <span class="badge <?= $totalPending ? 'b-waiting' : 'b-neutral' ?>"><?= $totalPending ?> patient<?= $totalPending === 1 ? '' : 's' ?></span>
          <span class="sub"><?= lab_h(date('l d F Y', strtotime($date1))) ?></span>
        </div>
        <div class="toolbar">
          <form action="" method="post" class="lab-filter">
            <div class="date-wrap<?= $date1 !== date('Y-m-d') ? ' is-on' : '' ?>">
              <span class="date-label">Date</span>
              <input type="date" name="date1" id="date1" value="<?= lab_h($date1) ?>">
            </div>
            <button class="btn btn-primary" type="submit">Show</button>
          </form>
          <div class="search ml-auto">
            <span class="h-icon" data-icon="search"></span>
            <input id="searchInput" placeholder="Filter by name or code" autocomplete="off">
            <button class="clear" type="button" aria-label="Clear">×</button>
          </div>
        </div>
        <div class="table-wrap">
          <table class="tbl compact">
            <thead>
              <tr><th>#</th><th>Patient</th><th>Code</th><th>Service</th><th class="no-print"></th></tr>
            </thead>
            <tbody id="tableBody">
<?php
$products1 = "SELECT DISTINCT client_id FROM orders,acts WHERE orders.type='laboratoire' AND orders.item=acts.act_id AND orders.date='$date1' AND orders.done=0 ";
$retval1 = mysqli_query($link, $products1);
if (!$retval1) {
  die('Could not get data: ' . mysqli_error($link));
}
while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
  $clien = $row1['client_id'];
}

$i = 0;
$client_infos = "SELECT DISTINCT p.beneficiary, i.insurance, o.date, o.service, o.done, o.client_id
                  FROM orders o
                  LEFT JOIN patients p ON o.client_id = p.patient_id
                  LEFT JOIN acts a ON o.client_id = p.patient_id
                  LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                  LEFT JOIN insurances i ON ip.insu_id = i.id
                  WHERE p.patient_id=o.client_id
                  AND o.item=a.act_id AND o.type='laboratoire' AND o.done=0 AND o.date='$date1' AND o.discharge=0";

$qry_run = mysqli_query($link, $client_infos);
if (!$qry_run) {
  die('Could not get data:' . mysqli_error($link));
}

while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
  $i++;
  $code = $rows['client_id'];
  $insu = $rows['insurance'];
  $service = $rows['service'];
  $date = $rows['date'];
  $ser = lab_service_name($service);

  echo '<tr>';
  echo '<td class="muted tnum">' . $i . '</td>';
  echo '<td><div class="pat"><div class="ava">' . lab_h(lab_initials($rows['beneficiary'])) . '</div><div class="info"><div class="name">' . lab_h(ucfirst((string) $rows['beneficiary'])) . '</div><div class="id">' . lab_h($insu) . '</div></div></div></td>';
  echo '<td class="mono">' . lab_h($code) . '</td>';
  echo '<td><span class="badge b-neutral">' . lab_h($ser) . '</span></td>';
  echo '<td class="text-right no-print">';
  echo '<form action="../laboratory.php?code=' . $code . '&service=' . $service . '&insu=' . $insu . '&date=' . $date . '" method="POST" target="_blank" name="form1">';
  echo '<input type="hidden" name="date" value="' . lab_h($date) . '">';
  echo '<input type="hidden" name="insurance" value="' . lab_h($insu) . '">';
  echo '<input type="hidden" name="service" value="' . lab_h($service) . '">';
  echo '<input type="hidden" name="code" value="' . lab_h($code) . '">';
  echo '<button class="btn btn-primary small" type="submit">Open <span class="h-icon" data-icon="external"></span></button>';
  echo '</form>';
  echo '</td>';
  echo '</tr>';
}
if ($i === 0) {
  echo '<tr><td colspan="5"><div class="table-empty"><span class="h-icon" data-icon="check"></span><span>No pending results on ' . lab_h($date1) . '.</span></div></td></tr>';
}
?>
            </tbody>
          </table>
        </div>
      </div>
<?php lab_shell_foot(['base' => '../']); ?>
