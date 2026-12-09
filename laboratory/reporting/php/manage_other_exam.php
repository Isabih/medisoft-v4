<?php
/* laboratory/reporting/php/manage_other_exam.php - Report by exam (manage_other_report.php).
   1 Dec 2026: same columns, same rows, same day headings - rebuilt for speed and correctness.
   Before, every line ran 7 more queries, three of them reading whole tables (orders 367 000 rows,
   evaluations_old 262 000, diag_client 141 000): about 17 seconds per line, so a month of one exam
   (150+ lines) took more than 40 minutes. Now the whole report is 6 queries.
   Fixes on the way:
     - Diagnostic: names were read from the old "diagnostic" table, whose numbers do not match the
       diagnoses saved today (diagnosis 16 "All fever cases received" printed as "Second trimester
       pregnancy"); now from "diags", the list the consultation uses. Deleted diagnoses left out.
     - Clinician: was the user of the last laboratory order the patient ever had (any day, any test);
       now the order of this examination on that day (else the last lab order of that day).
     - Telephone: printed an empty field (police); now the patient's telephone.
     - Plaint: also the complaint chosen at triage (vital sign 9), where complaints are saved today.
     - Age: years on the day of the test (was today, counted in 30-day months).
     - Deleted lab results are left out. The exam and dates are passed as parameters, not pasted in SQL. */
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
error_reporting(E_ERROR | E_PARSE);

function heading($link, $choice, $date1, $date2)
{
  $choice = (int) $choice;
  $acts = mysqli_query($link, "SELECT act FROM acts WHERE act_id = $choice");
  $header = $acts ? mysqli_fetch_array($acts, MYSQLI_ASSOC) : null;
  echo '<font size=+2 class="mx-4">' . htmlspecialchars(substr(strtoupper((string) ($header['act'] ?? '')), 0, 40)) . '</font>('
     . htmlspecialchars($date1) . ')&nbsp;To&nbsp;(' . htmlspecialchars($date2) . ')';
}

function title()
{
?>
  <tr bgcolor="#CCCCCC">
    <td colspan="">N<sup><u>o</u></sup></td>
    <td>Names</td>
    <td>Client ID</td>
    <td>D.O.B</td>
    <td>Age</td>
    <td>District / Sector</td>
    <td>Cellule / Village</td>
    <td>Telephone</td>
    <td>Diagnostic</td>
    <td>Plaint</td>
    <td>Sex</td>
    <td>Order Time</td>
    <td colspan="">Results</td>
    <td>Result Time</td>
    <td>Lab Tech.</td>
    <td>Clinician (consultant)</td>
  </tr>
<?php
}

/** rows of a prepared query (all parameters as strings) */
function oe_rows($link, string $sql, array $params): array
{
  $out = [];
  $st = mysqli_prepare($link, $sql);
  if (!$st) { error_log('[report by exam] ' . mysqli_error($link)); return $out; }
  if ($params) mysqli_stmt_bind_param($st, str_repeat('s', count($params)), ...$params);
  if (!mysqli_stmt_execute($st)) { error_log('[report by exam] ' . mysqli_stmt_error($st)); return $out; }
  $res = mysqli_stmt_get_result($st);
  while ($res && ($r = mysqli_fetch_assoc($res))) $out[] = $r;
  mysqli_stmt_close($st);
  return $out;
}

function exrep4($link, $choice, $date1, $date2)
{
  $h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
  $choice = (string) (int) $choice;

  /* 1. the results of this exam in the period, with the patient (same joins as before) */
  $rows = oe_rows($link, "SELECT lr.exam_id, lr.client_id, lr.date, lr.time, lr.test_id, lr.lab_tech, lr.pos_neg_result, lr.comment,
                                 p.beneficiary, p.sex, p.age, p.district, p.sector, p.cellule, p.village, p.tel,
                                 dc.district AS district_name, sc.sector AS sector_name, cc.cell AS cell_name, v.village AS village_name,
                                 i.insurance, ip.categorie, ut.fullname AS lab_tech_name
                            FROM lab_results lr
                            INNER JOIN patients p ON lr.client_id = p.patient_id
                            INNER JOIN insurance_patients ip ON p.insurance_id = ip.id
                            INNER JOIN insurances i ON ip.insu_id = i.id
                            LEFT JOIN users ut ON ut.id = lr.lab_tech
                            LEFT JOIN districts_client dc ON dc.district_id = p.district   -- 8 Dec 2026: names, not the codes
                            LEFT JOIN sectors_client sc ON sc.sector_id = p.sector         -- (was p.section: not the sector)
                            LEFT JOIN cells_client cc ON cc.cell_id = p.cellule
                            LEFT JOIN villages v ON v.village_id = p.village
                           WHERE lr.exam_id = ? AND lr.date BETWEEN ? AND ? AND (lr.deleted IS NULL OR lr.deleted = 0)
                           ORDER BY lr.date ASC, lr.test_id ASC", [$choice, $date1, $date2]);
  if (!$rows) return;

  $clients = array_values(array_unique(array_map(function ($r) { return (string) $r['client_id']; }, $rows)));
  $in = implode(',', array_fill(0, count($clients), '?'));

  /* 2. the laboratory orders of these patients in the period: order time and clinician */
  $orderTime = []; $clinThis = []; $clinDay = [];
  foreach (array_chunk($clients, 500) as $chunk) {
    $inC = implode(',', array_fill(0, count($chunk), '?'));
    foreach (oe_rows($link, "SELECT o.order_id, o.client_id, o.date, o.item, o.time, uc.fullname
                               FROM orders o LEFT JOIN users uc ON uc.id = o.user
                              WHERE o.client_id IN ($inC) AND o.date BETWEEN ? AND ? AND o.type = 'laboratoire'
                              ORDER BY o.order_id", array_merge($chunk, [$date1, $date2])) as $o) {
      $k = $o['client_id'] . '|' . $o['date'];
      if ((string) $o['item'] === $choice) {
        $orderTime[$k][] = (string) $o['time'];
        if ((string) $o['fullname'] !== '') $clinThis[$k] = $o['fullname'];
      }
      if ((string) $o['fullname'] !== '') $clinDay[$k] = $o['fullname'];
    }
  }

  /* 3. diagnoses of the day (the consultation list "diags") */
  $diag = [];
  foreach (array_chunk($clients, 500) as $chunk) {
    $inC = implode(',', array_fill(0, count($chunk), '?'));
    foreach (oe_rows($link, "SELECT DISTINCT dc.client_id, dc.date, d.english
                               FROM diag_client dc JOIN diags d ON d.id = dc.diag_id
                              WHERE dc.client_id IN ($inC) AND dc.date BETWEEN ? AND ? AND (dc.deleted IS NULL OR dc.deleted = 0)
                              ORDER BY d.english DESC", array_merge($chunk, [$date1, $date2])) as $d)
      $diag[$d['client_id'] . '|' . $d['date']][] = trim((string) $d['english']);
  }

  /* 4. complaint of the day (evaluations_old indicator 9, as before) */
  $plaint = [];
  foreach (array_chunk($clients, 500) as $chunk) {
    $inC = implode(',', array_fill(0, count($chunk), '?'));
    foreach (oe_rows($link, "SELECT DISTINCT client_id, date, comment FROM evaluations_old
                              WHERE indicator_id = 9 AND client_id IN ($inC) AND date BETWEEN ? AND ?
                              ORDER BY comment DESC", array_merge($chunk, [$date1, $date2])) as $e)
      $plaint[$e['client_id'] . '|' . $e['date']][] = (string) $e['comment'];
  }
  /*    and the complaint chosen at triage today (vital sign 9 -> plaintes), which replaced it */
  foreach (array_chunk($clients, 500) as $chunk) {
    $inC = implode(',', array_fill(0, count($chunk), '?'));
    foreach (oe_rows($link, "SELECT DISTINCT vs.patient_id client_id, DATE(vs.`date`) date, pl.plainte comment
                               FROM vital_sign vs JOIN plaintes pl ON pl.id = vs.`value`
                              WHERE vs.vital_id = 9 AND vs.patient_id IN ($inC) AND vs.`date` >= ? AND vs.`date` < ? + INTERVAL 1 DAY",
                             array_merge($chunk, [$date1, $date2])) as $e) {
      $k = $e['client_id'] . '|' . $e['date'];
      if (!in_array((string) $e['comment'], $plaint[$k] ?? [], true)) $plaint[$k][] = (string) $e['comment'];
    }
  }

  $i = 0; $lastDay = null;
  foreach ($rows as $row) {
    $dat = (string) $row['date'];
    if ($dat !== $lastDay) {
      $lastDay = $dat;
      echo '<tr><td colspan="16" style="text-align:center;"><b><i><font size="+1">' . $h($dat) . '</font></i></b></td></tr>';
    }
    $k = $row['client_id'] . '|' . $dat;
    $i++;
    $dob = (string) $row['age'];
    $years = '';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $dob, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && "$m[1]-$m[2]-$m[3]" <= $dat)
      $years = (new DateTime("$m[1]-$m[2]-$m[3]"))->diff(new DateTime($dat))->y;

    echo '<tr bgcolor="#FFF"> ';
    echo '<td>' . $i . '</td>';
    echo '<td>' . $h($row['beneficiary']) . '</td>';
    echo '<td>' . $h($row['client_id']) . '</td>';
    echo '<td>' . $h($dob) . '</td>';
    echo '<td>' . $h($years) . '</td>';
    /* 8 Dec 2026: the place names (the code only when it is not in the address tables) */
    $place = function ($name, $code) { $name = trim((string) $name); return $name !== '' ? $name : trim((string) $code); };
    echo '<td>' . $h($place($row['district_name'], $row['district'])) . ' / ' . $h($place($row['sector_name'], $row['sector'])) . '</td>';
    echo '<td>' . $h($place($row['cell_name'], $row['cellule'])) . ' / ' . $h($place($row['village_name'], $row['village'])) . '</td>';
    echo '<td> &nbsp;' . $h($row['tel']) . '</td>';
    echo '<td>';
    foreach ($diag[$k] ?? [] as $d) echo ' - ' . $h($d) . '<br>';
    echo '</td>';
    echo '<td>';
    foreach ($plaint[$k] ?? [] as $p) echo ' - ' . $h($p) . '<br>';
    echo '</td>';
    echo '<td>' . $h($row['sex']) . '</td>';

    echo '<td width="180px;" style="text-align:right;padding-right:5px;">&nbsp;' . $h(implode(' ', array_unique($orderTime[$k] ?? []))) . '</td>';
    $result = (string) $row['pos_neg_result'];
    echo '<td style="text-align:center;">';
    if ($result === '3')     echo '<font color="#00CC00">Negatif</font>';
    elseif ($result === '1') echo '<font color="#FF0000">Positif</font>';
    elseif ($result === '2') echo '<font color="#0033FF">' . $h($row['comment']) . '</font>';
    else                     echo '<font color="#3033FF">' . $h($result) . '</font>';
    echo '</td>';
    echo '<td width="180px;" style="text-align:center;padding-right:5px;"><font color="">&nbsp;' . $h($row['time']) . '</font></td>';
    echo '<td>' . $h($row['lab_tech_name']) . '</td>';
    $clin = $clinThis[$k] ?? ($clinDay[$k] ?? '');
    echo '<td>' . ($clin === '' ? '<font color="salmon">None</font>' : $h($clin)) . '</td>';
    echo '</tr>';
  }
}

function periodics($date1)
{
  $ja = 1;
  $fe = 1;
  $ma = 1;
  $ap = 1;
  $may = 1;
  $jun = 1;
  $jul = 1;
  $aug = 1;
  $sep = 1;
  $oct = 1;
  $nov = 1;
  $dec = 1;
  $year = date('Y', strtotime($date1));
  $period = date('F', strtotime($date1));

  for ($i = 2018; $i <= $year; $i++) {
    if ($period == 'January' && $year == $i)
      echo $ja++;
    elseif ($period == 'February' && $year == $i)
      echo $fe++;
    elseif ($period == 'March' && $year == $i)
      echo $ma++;
    elseif ($period == 'April' && $year == $i)
      echo $ap++;
    elseif ($period == 'May' && $year == $i)
      echo $may++;
    elseif ($period == 'June' && $year == $i)
      echo $jun++;
    elseif ($period == 'July' && $year == $i)
      echo $jul++;
    elseif ($period == 'August' && $year == $i)
      echo $aug++;
    elseif ($period == 'September' && $year == $i)
      echo $sep++;
    elseif ($period == 'October' && $year == $i)
      echo $oct++;
    elseif ($period == 'November' && $year == $i)
      echo $nov++;
    elseif ($period == 'December' && $year == $i)
      echo $dec++;
  }
}

/* the per-line functions of the old version, kept for any other page that calls them (not used by this report any more) */
function client_identite($row, $i, $link)
{
  $client_id = $row['client_id'];
  $date = $row['date'];
  $agedate = $row['age'];
  $age = strtotime($agedate);
  $today = date('Y-m-d');
  $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
  $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
  $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
  $insu = $row['insurance'];
  $cat = $row['categorie'];
  $cell = $row['cellule'];
  $distr = $row['district'];
  $sector = $row['section'];
  $village = $row['village'];
  $pol = $row['police'];
  $benef = $row['beneficiary'];
  $sex = $row['sex'];
  $i++;
  $period = date('F', strtotime($date));
  $year = date('Y', strtotime($date));
  $day = date('d', strtotime($date));

  echo '<td>' . $i . '</td>';
  echo '<td>' . $benef . '</td>';
  echo '<td>' . $client_id . '</td>';
  // echo '<td>' . $insu . '</td>';
  // echo '<td>' . $cat . '</td>';
  // echo '<td>' . $cell . '</td>';
  // echo '<td>' . $village . '</td>';
  echo '<td>' . $agedate . '</td>';
  echo '<td>' . $years . '</td>';
  //  echo' <td>';



  echo '<td>' . $distr . ' / ' . $sector . '</td>';



  echo '<td>' . $cell . ' / ' . $village . '</td>';
  echo '<td>' . ' &nbsp;' . $pol . '</td>';
  echo '<td>';
  $defper = "SELECT DISTINCT diagnostic 
  FROM orders,diag_client,diagnostic 
  WHERE diagnostic.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date='$date' AND orders.client_id=$client_id 
  ORDER BY diagnostic.diagnostic DESC ";
  $retvalper = mysqli_query($link, $defper);
  if (!$retvalper) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
    echo ' - ' . $defrowper['diagnostic'] . '<br>';
  }
  echo '</td>';
  echo '<td>';
  $defper = "SELECT DISTINCT comment 
  FROM evaluations_old 
  WHERE evaluations_old.indicator_id=9 AND evaluations_old.date='$date' AND evaluations_old.client_id=$client_id 
  ORDER BY evaluations_old.comment DESC ";
  $retvalper = mysqli_query($link, $defper);
  if (!$retvalper) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
    echo ' - ' . $defrowper['comment'] . '<br>';
  }
  echo '</td>';
  echo '<td>' . $sex . '</td>';
}

function exam_result($link, $row, $dat, $choice)
{
  $client_id = $row['client_id'];
  $lab_tech = $row['lab_tech'];
  $test_id = $row['test_id'];
  $date = $row['date'];

  echo '<td width="180px;" style="text-align:right;padding-right:5px;">&nbsp;';
  $order_time = mysqli_query($link, "SELECT orders.time 
  FROM orders,lab_results 
  WHERE orders.client_id='$client_id' AND orders.item=lab_results.exam_id AND orders.client_id=lab_results.client_id AND orders.date='$dat' AND lab_results.test_id=$test_id");
  while ($rod = mysqli_fetch_array($order_time, MYSQLI_ASSOC)) {
    echo $rod['time'];
  }
  echo '</td>';
  echo '<td style="text-align:center;">';
  $retal = mysqli_query($link, "SELECT pos_neg_result,comment 
  FROM lab_results 
  WHERE lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' 
  ORDER BY lab_results.date ASC");
  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
    $result = $rod['pos_neg_result'];
    $comment = $rod['comment'];

    if ($result == '3') {
      echo '<font color="#00CC00">Negatif</font>';
    } elseif ($result == '1') {
      echo '<font color="#FF0000">Positif</font>';
    } elseif ($result == '2') {
      echo '<font color="#0033FF">' . $comment . '</font>';
    } else {
      echo '<font color="#3033FF">' . $result . '</font>';
    }
  }
  echo '</td>';
  echo '<td width="180px;" style="text-align:center;padding-right:5px;">';
  $time_result = mysqli_query($link, "SELECT time FROM lab_results 
  WHERE lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' 
  ORDER BY lab_results.date ASC");
  while ($rod = mysqli_fetch_array($time_result, MYSQLI_ASSOC)) {
    $labtime = $rod['time'];
    echo '<font color="">&nbsp;' . $labtime . '</font>';
  }
  echo '</td>';
  echo '<td>';
  user($link, $lab_tech);
  echo '</td>';
  $prod = "SELECT DISTINCT * 
  FROM lab_results,orders 
  WHERE lab_results.client_id=orders.client_id AND lab_results.client_id='$client_id' 
  AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' 
  AND orders.type='laboratoire' 
  ORDER BY lab_results.date ASC";
  $retal = mysqli_query($link, $prod);
  if (!$retal) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
    $user = $rod['user'];
  }
  echo '<td>';
  if (empty($user))
    echo '<font color="salmon">None</font>';
  else
    user($link, $user);
  echo '</td>';
}

function user($link, $user)
{
  $user = (int) $user;
  $retal = mysqli_query($link, "SELECT fullname FROM users WHERE id = $user");
  if ($retal && ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC))) echo htmlspecialchars((string) $rod['fullname']);
}
?>
