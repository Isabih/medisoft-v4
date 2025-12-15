<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: logout.php");
  }
}
$_SESSION['timeout'] = time();
/////////////////////
$id = $_GET['id'];
$insu = $_GET['insu'];
$date = $_GET['date'];
?>
<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="bootstrap/css/jquery.dataTables.min.css">

  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <link href="dist/css/style.min.css" rel="stylesheet">
  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #096;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 10px;
      width: auto;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
    }

    .button span {
      cursor: pointer;
      display: inline-block;
      position: relative;
      transition: 0.5s;
    }

    .button span:after {
      content: 'OK';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    /* .button:hover span { padding-right: 25px;} */
    .button:hover span:after {
      opacity: 1;
      right: 0;
    }

    input,
    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 30px;
      font-size: 16px;
    }

    tr:hover {
      border: 1px thin #BDF;
    }

    /* td{padding-left:10px;} */
  </style>
</head>

<body>
  <form action="client_servicesx.php" method="POST" target="_blank">
    <table bgcolor="#CCC">
      <tr>
        <td>
          <select class="form-control" style="width:150px;" name="service" required>
            <option value="">Select Service...</option>
            <option value="1">OPD ADULTS</option>
            <!-- <option  value="7">OPD KIDS</option> -->
            <option value="2">CPN</option>
            <option value="3">OPTHALMOLOGY</option>
            <option value="4">PF</option>
            <option value="5">MATERNITY</option>
            <option value="6">ARV</option>
            <option value="8">SURGERY</option>
            <option value="9">DENTISTRY</option>
            <option value="10">NCDs</option>
            <option value="11">MENTAL HEALTH</option>
            <option value="12">BABYL</option>
            <option value="13">EMERGENCY</option>
            <option value="14">ECHOGRAPHY</option>
            <option value="15">PHYSIOTHERAPY</option>
          </select>
        </td>
        <input type="hidden" value="<?php echo $id; ?>" name="id" />
        <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
        <input type="hidden" value="<?php echo $date; ?>" name="date" />
        <input type="hidden" value="<?php echo 'opd_only' ?>" name="color" />

        <td>&nbsp;Period:&nbsp;&nbsp;From</td>
        <td><input type="date" size="7" value="<?php echo date('Y-m-d') ?>" name="p1">&nbsp;&nbsp;To<input type="date"
            size="7" value="<?php echo date('Y-m-d') ?>" name="p2"></td>
        <td><button class="button"><span>OK</span></button></td>
      </tr>
    </table>
  </form>
  <hr />
  <div class="p-2" style="overflow-y: scroll;">
    <?php
    error_reporting(E_ERROR | E_PARSE);
    include(__DIR__ . '/link.php');
    if (isset($_POST['p1']) && ($_POST['p2'])) {
      $service = $_POST['service'];
      $p1 = $_POST['p1'];
      $p2 = $_POST['p2'];
      // echo'<th colspan="6"><center>From <i><u>'.$p1.'</u></i>&nbsp; Au &nbsp;<i><u>'.$p2.'</u></i></th>';
    }
    // if($service==1){
    //   // echo '1';
    //   $color=$_POST['color'];
    //   include(__DIR__ . '/client_services_pcmi.php');
    // }else{
    ?>
    <table width="99%" border="1" id="serviceTable" class="display" cellspacing="0" cellpadding="0">
      <thead>
        <tr bgcolor="#AAD5FF">
          <th colspan="25">
            <center>From <i><u><?= $p1 ?></u></i>&nbsp; Au &nbsp;<i><u><?= $p2 ?></u></i>
          </th>
        </tr>
        <tr bgcolor="#CCCCCC">
          <th>No</th>
          <th>&nbsp;CLIENT ID</th>
          <th>&nbsp;BENEFICIARY</th>
          <th>&nbsp;DISTRICT</th>
          <th>&nbsp;SECTOR</th>
          <th>&nbsp;CELL</th>
          <th>&nbsp;VILLAGE</th>
          <th>&nbsp;SEX</th>
          <th>&nbsp;D.O.B</th>
          <th>&nbsp;AGE</th>
          <th>&nbsp;Z/HZ/HD</th>
          <th>&nbsp;Résultats <br> outcome <br> [A,H,R,C,D]</th>
          <th>&nbsp;INSURANCE</th>
          <th>&nbsp;DATE</th>
          <th>&nbsp;SERVICE</th>
          <th>&nbsp;TEMPERATURE</th>
          <th>&nbsp;COMPLAINTS</th>
          <th style="text-align:center;">&nbsp;DIAGNOSTICS</th>
          <th>&nbsp;MEDICINES</th>
          <th>&nbsp;EXAMS</th>
          <th>&nbsp;ACTS</th>
          <th>&nbsp;HISTORY <br> OF <br> FEVER</th>
          <th>&nbsp;New/Old Case</th>
          <th>&nbsp;CONSULTANT</th>
          <th>&nbsp;RECORDS</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $i = 0;
        $j = 0;
        $tot = 0;
        $med = "SELECT DISTINCT o.client_id,i.insurance,sector,
         cellule,village,beneficiary,sex,age,department_aff,service,o.date FROM 
        orders o,patients  p
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE  
        o.client_id = p.patient_id AND o.service='$service' AND o.date BETWEEN '$p1' AND '$p2' order by o.date";
        $retvalmed = mysqli_query($link, $med);
        if (!$retvalmed) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
          $i++;
          $client = $rowmed['client_id'];
          $ben = $rowmed['beneficiary'];
          $serv = $rowmed['service'];
          $sector = $rowmed['sector'];
          // $sexe=$rowmed['sex'];
          switch ($serv) {
            case "1":
              $service1 = 'OPD ADULTS';
              break;
            case "2":
              $service1 = 'CPN';
              break;
            case "3":
              $service1 = 'OPTHALMOLOGY';
              break;
            case "4":
              $service1 = 'PF';
              break;
            case "5":
              $service1 = 'Maternity';
              break;
            case "6":
              $service1 = 'ARV';
              break;
            case "7":
              $service1 = 'OPD KIDS';
              break;
            case "8":
              $service1 = 'SURGERY';
              break;
            case "9":
              $service1 = 'DENTISTRY';
              break;
            case "10":
              $service1 = 'NCDs';
              break;
            case "11":
              $service1 = 'MENTAL HEALTH';
              break;
            case "12":
              $service1 = 'BABYL';
              break;
            case "13":
              $service1 = 'EMERGENCY';
              break;
            case "14":
              $service1 = 'ECHOGRAPHY';
              break;
            case "15":
              $service1 = 'PHYSIOTHERAPY';
              break;
            // case "16":
            //   $service1 = 'OPTHALMOLOGY';
            //   break;
            default:
            //echo "No Insurance";
          }
          $dob = $rowmed['age'];

          $insur = $rowmed['insurance'];
          $servic = $rowmed['service'];
          $datex = $rowmed['date'];
          $agedate = $dob;
          // $age=strtotime($agedate);
          $today = date('Y-m-d');
          $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
          $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
          $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
          $sexe = $rowmed['sex'];
          // if sexe is 1 then it's Male, if 2 then it's Female
          if ($sexe == 1) {
            $sexe = 'M';
          } elseif ($sexe == 2) {
            $sexe = 'F';
          }

          if ($insu !== 'MUSA') {
            $department = 'Z';
          } else {
            $department = $rowmed['department_aff'];
          }
          $datex = $rowmed['date'];
          $village_id = $rowmed['village'];
          //echo '<tr>
          if ($i % 2 == 0)
            echo '<tr bgcolor="#D9FFD9">';
          else
            echo '<tr>';
          echo '<td style="padding-left:10px;">' . $i . '</td>';
          echo '<td style="padding-left:10px;">' . $client . '</td>';
          echo '<td style="padding-left:10px;">' . $ben . '</td>';
          ///
          echo ' <td>';
          echo '<b>';

          // Query for district and sector information
          $retval_las = mysqli_query($link, "
    SELECT sector, district 
    FROM sectors_client, districts_client 
    WHERE sectors_client.district_id = districts_client.district_id 
    AND sectors_client.sector_id = $sector
");

          if (!$retval_las) {
            die('Could not get data: ' . mysqli_error($link));
          }

          while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
            echo $rowlas['district'];
          }

          echo '</td>';

          // Sector
          echo ' <td>';
          echo '<b>';

          // Reusing the same query for sector
          $retval_las = mysqli_query($link, "
    SELECT sector, district 
    FROM sectors_client, districts_client 
    WHERE sectors_client.district_id = districts_client.district_id 
    AND sectors_client.sector_id = $sector
");

          if (!$retval_las) {
            die('Could not get data: ' . mysqli_error($link));
          }

          while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
            echo $rowlas['sector'];
          }

          echo '</td>';
          // End sector
        
          // Retrieve village and cell information
          $chkStmt = $dbh->prepare("SELECT * FROM villages WHERE village_id = :vill");
          $chkStmt->bindParam(":vill", $village_id, PDO::PARAM_INT);

          if ($chkStmt->execute()) {
            $result = $chkStmt->fetch(PDO::FETCH_ASSOC);
            $vil = $result['village'];
            $cell_id = $result['cell_id'];

            $ckStt = $dbh->prepare("SELECT * FROM cells_client WHERE cell_id = :cell");
            $ckStt->bindParam(":cell", $cell_id, PDO::PARAM_INT);

            if ($ckStt->execute()) {
              $resultt = $ckStt->fetch(PDO::FETCH_ASSOC);
              $cel = $resultt['cell'];
            }
          } else {
            $error = $chkStmt->errorInfo();
            echo "Error: " . $error[2];
          }

          // Display village and cell information
          echo '<td>' . $cel . '</td>';
          echo '<td>' . $vil . '</td>';
          echo '<td>' . $sexe . '</td>';
          echo '<td width="75">' . $dob . '</td>';

          // Display age-related information
          if ($years != 0 && $months >= 12) {
            echo '<td>' . $years . ' Years</td>';
          } elseif ($months != 0 && $months < 12) {
            echo '<td>' . $months . ' Months</td>';
          } elseif ($days != 0 && $days <= 31 && $months == 0) {
            echo '<td>' . $days . ' Days</td>';
          }

          echo '<td>' . $department . '</td>';

          // Evaluation indicator check
          echo '<td>';

          $query = "
    SELECT indicator_id 
    FROM evaluations_old 
    WHERE indicator_id IN (21, 22, 23, 24, 25) 
    AND evaluations_old.client_id = $client 
    AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
    AND evaluations_old.date = '$datex'
";

          $result = mysqli_query($link, $query);

          if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
              switch ($row['indicator_id']) {
                case 21:
                  echo "A<br>";
                  break;
                case 22:
                  echo "H<br>";
                  break;
                case 23:
                  echo "R<br>";
                  break;
                case 24:
                  echo "C<br>";
                  break;
                case 25:
                  echo "D<br>";
                  break;
                default:
                  echo "No Outcome<br>";
                  break;
              }
            }
          }
          echo '</td>';

          echo '<td>' . $insur . '</td>';
          echo '<td width="75">' . $datex . '</td>';
          echo '<td width="75">' . $service1 . '</td>';

          echo '<td width="75">';

          $med = "SELECT value 
          FROM evaluations_old 
          WHERE evaluations_old.client_id = $client 
          AND indicator_id = 37 
          AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
          AND evaluations_old.date = '$datex'";

          $retvalp = mysqli_query($link, $med);

          if (!$retvalp) {
            die('Could not get data5: ' . mysqli_error($link));
          }

          if (mysqli_num_rows($retvalp) > 0) {
            while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
              echo ' * ' . $defrowpr['value'] . '<br>';
            }
          } else {
<<<<<<< HEAD
            $med_fallback = "SELECT value 
            FROM vital_sign vs
            JOIN vital v ON v.vital_id = vs.vital_id
            WHERE vs.patient_id = $client 
            AND vs.vital_id = 29 
            AND vs.date BETWEEN '$p1' AND '$p2' ";
=======
            // $med_fallback = "SELECT value 
            // FROM vital_sign vs
            // JOIN vital v ON v.vital_id = vs.vital_id
            // WHERE vs.patient_id = $client 
            // AND vs.vital_id = 29 
            // AND vs.date BETWEEN '$p1' AND '$p2' ";
            $med_fallback = "SELECT `value` 
            FROM vital_sign
            WHERE patient_id = $client 
            AND vital_id = 29 
            AND date BETWEEN '$p1' AND '$p2' ";
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

            $retval_fallback = mysqli_query($link, $med_fallback);

            if (!$retval_fallback) {
              die('Could not get data from vital_sign: ' . mysqli_error($link));
            }
<<<<<<< HEAD
=======
 // if {
            // Step 2: Fallback
            if ($serv == 10) {
              // Check ncds for service 10
              $med_fallback = "SELECT `value` 
            FROM ncds
            WHERE client_id = $client 
            AND vitael_id = 29 
            AND date BETWEEN '$p1' AND '$p2' "; }
            $retval_fallback = mysqli_query($link, $med_fallback);

            if (!$retval_fallback) {
              die('Could not get data from vital_sign: ' . mysqli_error($link));
            }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

            if (mysqli_num_rows($retval_fallback) > 0) {
              while ($defrowpr_fallback = mysqli_fetch_array($retval_fallback, MYSQLI_ASSOC)) {
                echo ' * ' . $defrowpr_fallback['value'] . '<br>';
              }
            } else {
              echo '<span style="background-color:#f80;">NO TEMPERATURE</span>';
            }
          }

          echo '</td>';

          echo '<td>';

          // Step 1: Check evaluations_old
          $query = "
            SELECT DISTINCT p.plainte
            FROM evaluations_old e
            INNER JOIN plaintes p ON e.value = p.id
            WHERE e.indicator_id = 9
              AND e.client_id = '$client'
              AND e.date BETWEEN '$p1' AND '$p2'
              AND e.service = '$serv'
            ORDER BY p.plainte DESC
        ";
          $result = mysqli_query($link, $query);
          if (!$result)
            die('Could not get data from evaluations_old: ' . mysqli_error($link));

          if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
              echo ' - ' . $row['plainte'] . '<br>';
            }
          } else {
            // Step 2: Fallback
            if ($serv == 10) {
              // Check ncds for service 10
              $fallback_query = "
            SELECT DISTINCT p.plainte
            FROM ncds n
            INNER JOIN plaintes p ON n.value = p.id
            WHERE n.vitael_id = 18
              AND n.client_id = '$client'
              AND n.date = '$datex'
              AND n.date BETWEEN '$p1' AND '$p2'
            ORDER BY p.plainte DESC
        ";
            } else {
              // Check vital_sign for other services
              $fallback_query = "
            SELECT DISTINCT p.plainte
            FROM vital_sign v
            INNER JOIN plaintes p ON v.value = p.id
            WHERE v.vital_id = 9
              AND v.date = '$datex'
              AND v.patient_id = '$client'
              AND v.date BETWEEN '$p1' AND '$p2'
              AND v.service = '$serv'
            ORDER BY p.plainte DESC
        ";
            }

            $fallback_result = mysqli_query($link, $fallback_query);
            if (!$fallback_result)
              die('Could not get fallback data: ' . mysqli_error($link));

            if (mysqli_num_rows($fallback_result) > 0) {
              while ($row = mysqli_fetch_assoc($fallback_result)) {
                echo ' - ' . $row['plainte'] . '<br>';
              }
            } else {
              echo '<span style="background-color:#f80;">NO PLAINT</span>';
            }
          }

          echo '</td>';





          echo '<td width="75">';
          $retvalmed1 = mysqli_query($link, "SELECT english,date FROM diag_client,diags WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diags.id AND diag_client.date BETWEEN '$p1' AND '$p2'");
          if (!$retvalmed1) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
            echo '- ' . $rowmed1['english'] . '<br>';
          }
          echo '</td>';
          // echo'</td>';
          //     echo'<table border="1" width="100%">';
          //       echo'<tr>';
          //         echo'<td style="padding-left:10px;width:50%;">';
          //           $retvalmed1 = mysqli_query($link,"SELECT english,date FROM diag_client,diags WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diags.id AND diag_client.date BETWEEN '$p1' AND '$p2'");
          //           if(! $retvalmed1 ){  die('Could not get data: ' . mysqli_error($link));     }    
          //           while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
          //           {        
          //             echo '- '.$rowmed1['date'].'<br>';
          //           }
          //           echo'</td>';
          //           echo'<td style="padding-left:10px;width:50%;">';
          //           $retvalmed1 = mysqli_query($link,"SELECT english,date FROM diag_client,diags WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diags.id AND diag_client.date BETWEEN '$p1' AND '$p2'");
          //           if(! $retvalmed1 ){  die('Could not get data: ' . mysqli_error($link));     }    
          //           while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
          //           {        
          //             echo '- '.$rowmed1['english'].'<br>';
          //           }
          //         echo'</td>';
          echo '<td>';
          if ($color == 'opd') {
            $retvalmed1 = mysqli_query($link, "SELECT english,date FROM diag_client,diags 
            WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diags.id 
            AND diag_client.date BETWEEN '$p1' AND '$p2'");

            $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
          } elseif ($color == 'opd_only') {
            $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
          } else {
            $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$service' ORDER BY orders.item ASC ";
          }
          $retvalper = mysqli_query($link, $defper);
          if (!$retvalper) {
            die('Could not get data3: ' . mysqli_error($link));
          }
          while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
            echo ' - ' . $defrowper['description'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
          }
          echo '</td>';
          echo '<td>';
          $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$client AND orders.type='laboratoire' AND orders.date BETWEEN '$p1' AND '$p2' AND orders.date='$datex'";
          $retval = mysqli_query($link, $products);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $j++;
            $itm = $row['item'];
            $clts = $row['client_id'];

            echo '<div style=" border-bottom:1px solid #000;"><b>&nbsp;- ' . $row['act'] . '</b>';

<<<<<<< HEAD
            $pos = "SELECT pos_neg_result, comment, client_id, date FROM lab_results WHERE exam_id='$itm' AND client_id=$clts";
=======
            $pos = "SELECT pos_neg_result, comment, client_id, date FROM lab_results WHERE exam_id='$itm' AND client_id=$clts AND date BETWEEN '$p1' AND '$p2' AND date='$datex'";
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
            $retval1 = mysqli_query($link, $pos);

            if (!$retval1) {
              die('Could not get data: ' . mysqli_error($link));
            }

            $found = false; // Add this flag
        
            while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
              $azm = $rowp['pos_neg_result'];
              $azc = $rowp['comment'];
              $clt = $rowp['client_id'];
              $found = true;

              if ($azm == 1 && $clt == $clts) {
                echo '<b>(<font color="red">Positive</font>)</b></div><br>';
              } elseif ($azm == 3 && $clt == $clts) {
                echo '<b>(<font color="green">Negative</font>)</b></div><br>';
              } elseif ($azc != '' && $clt == $clts) {
                echo '<b>(<font color="blue">' . $azc . '</font>)</b></div><br>';
              }
            }

            if (!$found) {
              // No rows were returned
              echo '<b>(<font color="red">No results</font>)</b>';
            }


            // echo'<br>';			 				  
          }
          echo '</td>';
<<<<<<< HEAD
          //--------------------------------------------------------SOINS---------------------------------------------------------------------//										  
=======
          //--------------------------------------------------------SOINS AND AMBULANCE---------------------------------------------------------------------//										  
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
        

          echo '<td width="75">';
          $defper = "SELECT * FROM orders,acts WHERE orders.date='$datex' AND orders.client_id=$client 
<<<<<<< HEAD
          AND orders.date BETWEEN '$p1' AND '$p2'AND orders.item=acts.act_id AND orders.type='soins' 
=======
          AND orders.date BETWEEN '$p1' AND '$p2'AND orders.item=acts.act_id AND orders.type IN ('soins','ambulance')
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
          ORDER BY item ASC";
          $retvalper = mysqli_query($link, $defper);
          if (!$retvalper) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
            echo ' - ' . $defrowper['act'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
          }
          echo '</td>';
          echo '<td width="75">';
          $med = "SELECT * FROM evaluations_old WHERE evaluations_old.client_id = $client 
          AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
          $retvalp = mysqli_query($link, $med);
          if (!$retvalp) {
            die('Could not get data5: ' . mysqli_error($link));
          }
          if (mysqli_num_rows($retvalp) > 0) {
            while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
              if ($defrowpr['indicator_id'] == 35)
                echo ' - YES <br>';
              if ($defrowpr['indicator_id'] == 36)
                echo ' - NO <br>';
            }
          }
          echo '</td>';
          echo '<td width="75">';
          $med = "SELECT * FROM evaluations_old WHERE evaluations_old.client_id = $client AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
          $retvalp = mysqli_query($link, $med);
          if (!$retvalp) {
            die('Could not get data5: ' . mysqli_error($link));
          }
          if (mysqli_num_rows($retvalp) > 0) {
            while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
              if ($defrowpr['indicator_id'] == 2)
                echo ' - NC <br>';
              if ($defrowpr['indicator_id'] == 3)
                echo ' - AC <br>';
            }
          } else {
            echo '<span style="background-color:#f80;">NO CASE</span>';
          }
          echo '</td>';
          echo '<td>';
          if ($color == 'opd') {
            $defper = "SELECT DISTINCT diag_client.user, diags.french FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service!='$service' ORDER BY diags.french DESC ";
          } elseif ($color == 'opd_only') {
            $defper = "SELECT DISTINCT diag_client.user,  diags.french FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service!='$serv' ORDER BY diags.french DESC ";
          } else {
            $defper = "SELECT DISTINCT diag_client.user , diags.french FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service='$service' ORDER BY diags.french DESC ";
          }
          $retvalper = mysqli_query($link, $defper);
          if (!$retvalper) {
            die('Could not get data4: ' . mysqli_error($link));
          }
          while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
            echo ' - ' . $defrowper['user'] . '<br>';
          }
          echo '</td>';
          echo '<td><a href="histor.php?client=' . $client . '" target="_blank"><span class="badge badge-success" style="height:15px;padding-top:1px;">RECORDS</span></a></td>';

          // echo'</tr>';
          // echo'</table>';    
          // echo '</td>';
          // echo'<td><a href="histor.php?client='.$client.'" target="_blank"><span class="badge badge-success" style="height:15px;padding-top:1px;">RECORDS</span></a></td>';		       		
          //echo'<td>'.$servic.'</td></tr>';
        }
        ?>

      </tbody>
      <tr bgcolor="#CCCCCC">
        <th colspan="7">&nbsp;</th>
        <th colspan="0">
          <?php
          $m = counting_sex($link, 'client_id', '1', $service, $p1, $p2);
          $f = counting_sex($link, 'client_id', '2', $service, $p1, $p2);
          $nsex = counting_sex($link, 'client_id', '', $service, $p1, $p2);
          $z = counting_zone($link, 'client_id', 'Z', $service, $p1, $p2);
          $oz = counting_zone($link, 'client_id', '', $service, $p1, $p2);
          $hz = counting_zone($link, 'client_id', 'HZ', $service, $p1, $p2);
          $hd = counting_zone($link, 'client_id', 'HD', $service, $p1, $p2);
          ?>
          <!-- <div style="display:flex">| -->
          M:<?= $m ?> <br> F:<?= $f ?> <br> n-S:<?= $nsex ?>
          <!-- </div> -->
        </th>
        <th colspan="2">&nbsp;</th>
        <th colspan="">
          Z:<?= $z ?> <br> HZ:<?= $hz ?> <br> HD:<?= $hd ?> <br> n-Z:<?= $oz ?>
        </th>

        <th colspan="16">&nbsp;</th>
      </tr>
    </table>
    <?php //} 
    ?>
  </div>
  <?php
  function counting_sex($link, $column, $sex, $service, $p1, $p2)
  {
    $compte = mysqli_query($link, "SELECT DISTINCT orders.$column,orders.date FROM orders,patients WHERE  orders.client_id = patients.patient_id AND orders.service='$service' AND orders.date BETWEEN '$p1' AND '$p2' AND sex = '$sex'");
    $counted = mysqli_num_rows($compte);
    return $counted;
  }
  function counting_zone($link, $column, $zone, $service, $p1, $p2)
  {
    $zone = mysqli_query($link, "SELECT DISTINCT orders.$column,orders.date FROM orders,patients WHERE  orders.client_id = patients.patient_id AND orders.service='$service' AND orders.date BETWEEN '$p1' AND '$p2' AND department_aff = '$zone'");
    $counted_zone = mysqli_num_rows($zone);
    return $counted_zone;
  }
  ?>
  <script src="js/jquery-3.6.0.min.js"></script>
  <link href="bootstrap/css/jquery.dataTables.min.css">

  <script>
    $(document).ready(function () {
      $('#serviceTable').DataTable();
    });
  </script>
</body>

</html>