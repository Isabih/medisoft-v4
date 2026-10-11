<?php

if (isset($_POST['result_lab'])) {
  # code...
  $cmt=$_POST['result_lab'];
  $tid=$_POST['result_id'];
  $result = mysqli_query($link, "UPDATE lab_results SET comment='$cmt' WHERE test_id=$tid ");
  if(!empty($result))
  echo'';
}

function heading_edit($date1, $date2)
{
  echo '<font size=+2 class="mx-4">Selected Date : (' . $date1 . ')&nbsp;To&nbsp;(' . $date2.')</font>';
}

function title()
{
?>
  <tr bgcolor="#CCCCCC">
    <td colspan="">N<sup><u>o</u></sup></td>
    <td>Names</td>
    <td>Client ID</td>
    <td colspan="">Exams</td>
    <td>Lab Tech.</td>
    <td colspan="">Results</td>
    <!-- <td>Action</td> -->
  </tr>
<?php
}

function editing($link, $date1, $date2)
{
  $i = 1;
  $exrep = mysqli_query($link, "SELECT DISTINCT date FROM lab_results WHERE date BETWEEN '$date1' AND '$date2' ORDER BY date ASC");
  while ($rowdate = mysqli_fetch_array($exrep, MYSQLI_ASSOC)) {
    echo '<tr><td colspan="15" style="text-align:center;"><b><i><font size="+1">' . $dat = $rowdate['date'] . '</font></i></b></td></tr>';
    $firstRow = true;

    $products=mysqli_query($link, "SELECT DISTINCT client_id,date FROM lab_results WHERE lab_results.date ='$dat' ORDER BY lab_results.date ASC");
    while ($row = mysqli_fetch_array($products, MYSQLI_ASSOC)) {
      $cid = $row['client_id'];
      $date = $row['date'];
      $d = date('Y-m-d');

      if ($d == $date)
      echo '<tr bgcolor="#D9FFD9">';
      elseif ($i % 2 == 0)
      echo '<tr height="15" bgcolor="#D8D8D8">';
      else
      echo '<tr>';
      client_identite($link, $cid,$i);
      echo '<td width = "520">';
      exam_result($link,$cid,$date,'acts','act','act_id');
      echo '</td>';
      echo '<td width = "320">';
      exam_result($link,$cid,$date,'users','fullname','lab_tech');
      echo '</td>';
      echo '<td width = "520">';
      labo_result($link,$cid,$date);
      echo '</td>';
      echo '</tr>';
      $i++;

    }
  }
}

function client_identite($link, $cid, $i)
{
  $identite=mysqli_query($link, "SELECT patient_id,beneficiary FROM patients WHERE patient_id=$cid");
  while ($cl_row = mysqli_fetch_array($identite, MYSQLI_ASSOC)) {

    $client_id = $cl_row['client_id'];
    $benef = $cl_row['beneficiary'];
    echo '<td width = "12">' . $i . '</td>';
    echo '<td width = "320">' . $benef . '</td>';
    echo '<td  width = "45">' . $client_id . '</td>';
  }
}

function exam_result($link,$cid,$dat,$table,$column,$item){
  if($table == 'users')
  $labres=mysqli_query($link, "SELECT $table.$column FROM lab_results,$table WHERE lab_results.client_id=$cid AND lab_results.date ='$dat' AND id=$item ORDER BY lab_results.date ASC");
  else
  $labres=mysqli_query($link, "SELECT $table.$column FROM lab_results,$table WHERE lab_results.client_id=$cid AND lab_results.date ='$dat' AND exam_id=$item ORDER BY lab_results.date ASC");
  while ($labrow = mysqli_fetch_array($labres, MYSQLI_ASSOC)) {
    echo $labrow[$column].'<hr class="my-4">';
  }
}

function labo_result($link,$cid,$dat){
  $labo=mysqli_query($link, "SELECT * FROM lab_results WHERE client_id=$cid AND date ='$dat'");
  while ($labrow = mysqli_fetch_array($labo, MYSQLI_ASSOC)) {
    if($labrow['pos_neg_result'] == 1)
    echo '<div class="d-flex"><input type="text" class="form-control border border-danger" size=2 name="result_lab" value="Positive" > <input type="hidden" name="result_id" value="'.$labrow['test_id'].'"><input type="submit" name="" value="ok'.$labrow['test_id'].'" class="mx-3 btn btn-success"></div>
    <hr>';
    elseif($labrow['pos_neg_result'] == 2)
    echo '<div class="d-flex"><input type="text" class="form-control border border-info" size=2 name="result_lab" value="'.$labrow['comment'].'"><input type="hidden" name="result_id" value="'.$labrow['test_id'].'"><input type="submit" name="" value="ok'.$labrow['test_id'].'" class="mx-3 btn btn-success"></div>
  <hr>';
    elseif($labrow['pos_neg_result'] == 3)
    echo '<div class="d-flex"><input type="text" class="form-control border border-success" size=2 name="result_lab" value="Negative"> <input type="hidden" name="result_id" value="'.$labrow['test_id'].'"><input type="submit" name="" value="ok'.$labrow['test_id'].'" class="mx-3 btn btn-success"></div>
  <hr>';
    elseif($labrow['pos_neg_result'] == 4)
    echo'<div class="d-flex"><input type="text" class="form-control border border-info" size=2 name="result_lab" value="Not Done"><input type="hidden" name="result_id" value="'.$labrow['test_id'].'"><input type="submit" name="" value="ok'.$labrow['test_id'].'" class="mx-3 btn btn-success"></div>
  <hr>';
    else
    echo '<div class="d-flex"><input type="text" class="form-control border border-warning" size=2 name="result_lab" value="'.$labrow['comment'].'"><input type="hidden" name="result_id" value="'.$labrow['test_id'].'"><input type="submit" name="" value="ok'.$labrow['test_id'].'" class="mx-3 btn btn-success"></div>
  <hr>';

  }
}