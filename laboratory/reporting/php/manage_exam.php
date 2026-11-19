<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
error_reporting(E_ERROR | E_PARSE);
function heading($link, $choice, $date1, $date2)
{
  $acts = mysqli_query($link, "SELECT act FROM acts WHERE act_id=$choice");
  $header = mysqli_fetch_array($acts, MYSQLI_ASSOC);
  echo '<font size=+2 class="mx-4">' . substr(strtoupper($header['act']), 0, 40) . '</font>(' . $date1 . ')&nbsp;To&nbsp;(' . $date2 . ')';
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
    <td>District </td>
    <td>Sector</td>
    <td>Cellule</td>
    <td>Village</td>
    <td>Telephone</td>
    <!-- <td>Diagnostic</td> -->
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

function exrep3($link, $choice, $date1, $date2)
{
  $i = -1;

  $exrep = mysqli_query($link, "SELECT DISTINCT date FROM lab_results WHERE exam_id=$choice AND date BETWEEN '$date1' AND '$date2' ORDER BY date ASC");
  while ($rowdate = mysqli_fetch_array($exrep, MYSQLI_ASSOC)) {
    echo '<tr><td colspan="16" style="text-align:center;"><b><i><font size="+1">' . $dat = $rowdate['date'] . '</font></i></b></td></tr>';
    $products = mysqli_query($link, "SELECT lr.exam_id, lr.client_id, lr.date, lr.time, beneficiary, sex, age, lab_tech, test_id, i.insurance, categorie, sector, cellule, village, tel 
    FROM lab_results lr, patients p
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
    WHERE p.patient_id = lr.client_id AND lr.exam_id = '$choice' AND lr.date = '$dat' ORDER BY lr.date ASC");

    if (!$products) {
      die("Query failed: " . mysqli_error($link));
    }

    // $i = 0; // Initialize $i if not already done
    while ($row = mysqli_fetch_array($products, MYSQLI_ASSOC)) {
      $i++;
      echo '<tr bgcolor="#FFF"> ';
      client_identite($row, $i, $link);
      exam_result($link, $row, $dat, $choice);
      echo '</tr>';
    }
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
    # code...
    // echo $i .'<br>';
    // 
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
  $sector = $row['sector'];
  $village = $row['village'];
  $pol = $row['tel'];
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
  echo ' <td>';

  echo '<b> ';
  $retval_las = mysqli_query($link, "SELECT sector, district FROM sectors_client, districts_client WHERE sectors_client.district_id = districts_client.district_id AND sectors_client.sector_id = $sector");

  if (!$retval_las) {
    die('Could not get data: ' . mysqli_error($link));
  }

  while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
    echo $rowlas['district']  ;
  }

  echo '</td>';
  echo ' <td>';

  echo '<b> ';
  $retval_las = mysqli_query($link, "SELECT sector, district FROM sectors_client, districts_client WHERE sectors_client.district_id = districts_client.district_id AND sectors_client.sector_id = $sector");

  if (!$retval_las) {
    die('Could not get data: ' . mysqli_error($link));
  }

  while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
    echo  $rowlas['sector'] ;
  }

  echo '</td>';

  echo '<td>';
  $query = mysqli_query($link, "SELECT cell  FROM cells_client WHERE cell_id=$cell");

  while ($row = mysqli_fetch_array($query, MYSQLI_ASSOC)) {

    $cell = $row['cell'];
  }
  echo '<b>'. $cell .'</b>';
  echo '</td>';
  echo '<td>';

  $query1 = mysqli_query($link, "SELECT village  FROM villages WHERE village_id=$village");

  while ($row1 = mysqli_fetch_array($query1, MYSQLI_ASSOC)) {

    $vill = $row1['village'];
  }
  echo '<b>' . $vill  ;
  '</td>';
  echo '<td>' . $pol . '</td>';
  // echo '<td>';
  // $defper = "SELECT DISTINCT english FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date='$date' AND orders.client_id=$client_id ORDER BY diags.english DESC ";
  // $retvalper = mysqli_query($link, $defper);
  // if (!$retvalper) {
  //   die('Could not get data: ' . mysqli_error($link));
  // }
  // while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
  //   echo ' - ' . $defrowper['english'] . '<br>';
  // }
  // echo '</td>';
  echo '<td>';
  $defper = "SELECT DISTINCT comment FROM evaluations_old WHERE evaluations_old.indicator_id=9 AND evaluations_old.date='$date' AND evaluations_old.client_id=$client_id ORDER BY evaluations_old.comment DESC ";
  $retvalper = mysqli_query($link, $defper);
  if (!$retvalper) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
    echo ' - ' . $defrowper['comment'] . '<br>';
  }
  echo '</td>';
  echo '<td>' . ($sex == 1 ? 'M' : 'F') . '</td>';

}

function exam_result($link, $row, $dat, $choice)
{
  $client_id = $row['client_id'];
  $lab_tech = $row['lab_tech'];
  $test_id = $row['test_id'];
  $date = $row['date'];

  echo '<td width="180px;" style="text-align:right;padding-right:5px;">&nbsp;';
  $order_time = mysqli_query($link, "SELECT orders.time FROM orders,lab_results WHERE orders.client_id='$client_id' AND orders.item=lab_results.exam_id AND orders.client_id=lab_results.client_id AND orders.date='$dat' AND lab_results.test_id=$test_id");
  while ($rod = mysqli_fetch_array($order_time, MYSQLI_ASSOC)) {
    echo $rod['time'];
  }
  echo '</td>';
  echo '<td style="text-align:center;">';
  $retal = mysqli_query($link, "SELECT pos_neg_result,comment FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' ORDER BY lab_results.date ASC");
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
  $time_result = mysqli_query($link, "SELECT time FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' ORDER BY lab_results.date ASC");
  while ($rod = mysqli_fetch_array($time_result, MYSQLI_ASSOC)) {
    $labtime = $rod['time'];
    echo '<font color="">&nbsp;' . $labtime . '</font>';
  }
  echo '</td>';
  echo '<td>';
  user($link, $lab_tech);
  echo '</td>';
  $prod = "SELECT DISTINCT * FROM lab_results,orders WHERE lab_results.client_id=orders.client_id AND lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' AND orders.type='laboratoire' ORDER BY lab_results.date ASC";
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

  $prod = "SELECT * FROM users WHERE id='$user'";
  $retal = mysqli_query($link, $prod);
  if (!$retal) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
    echo $use = $rod['fullname'];
  }
}
?>