<?php
error_reporting(1 | 0);
$code = $_GET['id'];
$date = $_GET['date'];
// function client()
// {
// global $link;
if (isset($_POST['code'])) {
  $code = $_POST['code'];
  $date = $_POST['date'];
  $period = date("F-Y", strtotime($date));
  $_SESSION['period'] = $period;
  $last = "SELECT DISTINCT *  FROM patients WHERE patient_id='$code'";
  $retval_last = mysqli_query($link, $last);
  if (!$retval_last) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
    $code = $rowlast['patient_id'];
    $percentage = ($rowlast['percentage'] * 100);
    $file_number = $rowlast['file_number'];
    $cname = $rowlast['beneficiary'];
    $sectionx = $rowlast['sector'];
    $day = date('d', strtotime($rowlast['age']));
    $mon = date('F', strtotime($rowlast['age']));
    $year = date('Y', strtotime($rowlast['age']));
    $dobDateTime = new DateTime($rowlast['age']);
    $currentDate = new DateTime();
    $diff = $currentDate->diff($dobDateTime);
    $years = $diff->y;
    $gender = $rowlast['sex'];
    $full = ($rowlast['sex'] == "male") ? "Male" : "Female";
?>
    <!-- <div class="shadow-sm p-3 mb-2 bg-light fs-4 rounded">
      <strong>Patient:</strong> <?= ucfirst($rowlast['beneficiary']); ?>&nbsp;
      <strong>Age:</strong> <?= $years . ' (' . '' . $day . ' ' . $mon . ' ' . $year . ')' ?>&nbsp;
      <strong>Gender:</strong> <?= $gender ?>&nbsp;
      <strong>Phone:</strong> <?= $rowlast['tel'] ?>&nbsp;
      <strong>File #:</strong> <?= $rowlast['file_number'] ?>&nbsp;
      <strong>Insurance:</strong> <?= $rowlast['insurance'] ?>&nbsp;
    </div> -->
<?php
    break;
  }
  if (empty($code)) {
    header("Location: home.php");
    exit;
  }
} else {
  // echo '<font size="3" color="#FF0000"><b>No client selected !</b></font>'; 
}
// }
function examin($link, $code, $date)
{
  // global $link, $code, $date;
  $lab = 0;
  $lab_not = 0; //lab not covered by the insurance 
  $i = 0;
  $total = 0;

  $retval = mysqli_query($link, "SELECT act,unityp,user_id,item_id,unit_label,less_unit,great_unit FROM acts, orders WHERE  acts.act_id=orders.item_id AND orders.item_id NOT IN (234) AND type='LABORATOIRE' AND client_id=$code AND orders.date='$date' AND orders.active=1 ORDER BY time ASC ");

  if (!$retval) {
    die('Could not get data: 1' . mysqli_error($link));
  }

  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    if ($row['insured'] == '1')
      $lab += $row['unityp']; //calculation for insured services  
    else
      $lab_not += $row['unityp']; //calculation for not insured services 
    $type = 'laboratoire';
    $unitp = $row['unityp'];
    $items = $row['item_id'];
    $acts = $row['act_id'];
    $ac = $row['act'];
    $nu = $row['user_id'];
    // $nurse = $row['user_id'];
    $nur = mysqli_query($link, "SELECT * FROM users WHERE id=$nu");
    while ($rownu = mysqli_fetch_array($nur, MYSQLI_ASSOC)) {
      $nurse = $rownu['fullname'];
    }

    $query = mysqli_query($link, "SELECT * FROM lab_results WHERE client_id='$code' AND act='$ac' AND date ='$date'");
    if (mysqli_num_rows($query) > 0) {
    } else {
      $i++;

      // if ($items == 234) {
      //   if ($row['unit_label'] != '0.0-0.0 unit') {
      //     if ($i % 2 == 0)
      //       normal_input($row, '#D9FFD9', $code, $date, $ac, $nurse, $i, $items);
      //     else
      //       normal_input($row, '#FFF', $code, $date, $ac, $nurse, $i, $items);
      //   } else {
      //   }
      // } else {
        if ($i % 2 == 0)
          normal_input($row, '#D9FFD9', $code, $date, $ac, $nurse, $i, $items);
        else
          normal_input($row, '#FFF', $code, $date, $ac, $nurse, $i, $items);
      // }
    }
  }

  // }else{
  // echo'Select a New Client';
  // }
}

if (!empty($_POST["labo"])) {

  // $query ="SELECT * FROM labo WHERE act like '%" . $_POST["keyword"] . "%'  ORDER BY act ";
  // $result = $db_handle->runQuery($query);
  // if(!empty($result)) {
  $exam = $_POST['labo'];
  $date = date('Y-m-d', strtotime($_POST['date']));
  $price = "SELECT act_id, ta,tb,tc,td,tf,tg,insured FROM acts WHERE act='$exam' LIMIT 1";
  $retvalprice = mysqli_query($link, $price);
  if (!$retvalprice) {
    die('Could not get data3: ' . mysqli_error($link));
  }
  while ($rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC)) {
    $item_id = $rowp['act_id'];
    $ta = $rowp['ta'];
    $tb = $rowp['tb'];
    $tc = $rowp['tc'];
    $td = $rowp['td'];
    $tf = $rowp['tf'];
    $tg = $rowp['tg'];
    $insured = $rowp['insured'];
  }

  if ($insu == 'PRIVE')
    $tarif = $ta;
  elseif ($insu == 'RSSB')
    $tarif = $tb;
  elseif ($insu == 'UAP')
    $tarif = $tc;
  elseif ($insu == 'MEDIPLAN')
    $tarif = $td;
  elseif ($insu == 'MMI')
    $tarif = $tg;
  elseif ($insu == 'RADIANT')
    $tarif = $tf;
  elseif ($insu == 'BRITAM')
    $tarif = $tf;
  elseif ($insu == 'ITM')
    $tarif = $tf;
  elseif ($insu == 'UR')
    $tarif = $tf;
  elseif ($insu == 'OLD MUTUAL')
    $tarif = $tf;
  elseif ($insu == 'PRIME')
    $tarif = $tf;
  elseif ($insu == 'EDEN CARE')
    $tarif = $tc;

  if ($tarif == 0) {
    $tarif = $ta;
    $insured = 0;
  }

  $qtty = 1;
  $code = $_POST['code'];
  // $service = $_POST['service'];
  $period = date("F-Y", strtotime($date));
  $user_id = $_SESSION['uid'];
  // echo $code . ' Done ' . $date . 'done' . $user_id . '***' . $service;
  $productsx = "SELECT * FROM orders WHERE orders.item_id = '$item_id' AND client_id=$code AND orders.date='$date'";
  $retval = mysqli_query($link, $productsx);
  if (!$retval) {
    die('Could not get data6: ' . mysqli_error($link));
  }
  if (mysqli_num_rows($retval) > 0) {
    // echo '<font color="red" size="+2">Item already added !</font>';
  } else {
    ////-----------------------------------------------------------------------
    if ($item_id == 234) {
      $pricex = "SELECT * FROM acts WHERE act_id IN (269,270,271,273,274,276,277,278,282,283,284,285,286,287,288,289,290,291,318,691)";
      $retvalpricex = mysqli_query($link, $pricex);
      if (!$retvalpricex) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowpx = mysqli_fetch_array($retvalpricex, MYSQLI_ASSOC)) {
        $item_id2 = $rowpx['act_id'];
        $tarif2 = $rowpx['ta'];

        $b = mysqli_query($link, "INSERT INTO orders(client_id,item_id,quantity,unityp,period,service,date,insured,user_id)	VALUES($code,$item_id2,$qtty,$tarif2,'$period',0,'$date',$insured,$user_id)");
        if (!$b) {
          die('Could not get data75: ' . mysqli_error($link));
        }else{
          // $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$code'");
          // $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);
    
          // if ($upid == 0) {
          //   // echo '<script>alert("This Patient has no UPID")</script>';
          // } else if ($type == 'laboratoire') {
          //   $type_encounter = "servicerequestlabo";
          //   include "../encounters/create_encounters.php";
          // }
        }
      }
      $b2 = mysqli_query($link, "INSERT INTO orders(client_id,item_id,quantity,unityp,period,service,date,insured,user_id) VALUES($code,234,$qtty,$tarif,'$period',0,'$date',$insured,$user_id)");
      if (!$b2) {
        die('Could not get data54: ' . mysqli_error($link));
      }else{
        // $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$code'");
        // $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);
  
        // if ($upid == 0) {
        //   // echo '<script>alert("This Patient has no UPID")</script>';
        // } else if ($type == 'laboratoire') {
        //   $type_encounter = "servicerequestlabo";
        //   include "../encounters/create_encounters.php";
        // }
      }
    } else {
      if (!empty($item_id)) {
        $b = mysqli_query($link, "INSERT INTO orders(client_id,item_id,quantity,unityp,period,service,date,insured,user_id) VALUES($code,$item_id,$qtty,$tarif,'$period',0,'$date',$insured,$user_id)");
        if (!$b) {
          die('Could not get data5: ' . mysqli_error($link));
        }
      }else{
        // $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$code'");
        // $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);
  
        // if ($upid == 0) {
        //   // echo '<script>alert("This Patient has no UPID")</script>';
        // } else if ($type == 'laboratoire') {
        //   $type_encounter = "servicerequestlabo";
        //   include "../encounters/create_encounters.php";
        // }
      }
    }
  }
}
