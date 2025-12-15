<?php
<<<<<<< HEAD
// Enable full error reporting
=======
// Uncomment these during development if needed
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

<<<<<<< HEAD
=======
session_start();

// Use only PDO Database connection from link2.php
require_once 'link2.php';
$database = new Database();
$pdo = $database->connect();

// Session validation
if (empty($_SESSION['valid_user']) || empty($_SESSION['name'])) {
  header("Location: login.php");
  exit;
}

$usr = $_SESSION['name'];

// Fetch user data using PDO prepared statement
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE fullname = ?");
$stmtUser->execute([$usr]);
$row = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$row) {
  die("Error in SELECT query");
}

$use_id  = $row['id'];
$age     = '';
$sex     = '';
$service1 = '';
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
?>
<!DOCTYPE html
  PUBLIC "-//W3C//Dtd XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dtd/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
  <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
  <script type="text/javascript">
    hs.graphicsDir = 'highslide/graphics/';
    hs.outlineType = 'rounded-white';
    hs.wrapperClassName = 'draggable-header';
  </script>
  <title>.::CLIENTS</title>
  <style>
    .blink {
      animation: blinkingText 1.2s infinite;
    }

    @keyframes blinkingText {

      0%,
      49% {
        background-color: #ff0;
      }

      60%,
      99% {
        background-color: transparent;
      }

      100% {
        background-color: #ff0;
      }
    }
  </style>
<<<<<<< HEAD

  <?php

  session_start();
  // error_reporting(0);
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }

  ?>

  <?php
  include(__DIR__ . '/link.php');
  //   session_start();
  if (!$_SESSION['name']) {
    header("Location: login.php");
    exit;
  }
  $name = $_SESSION['name'];
  $usr = $_SESSION['name'];
  $select_query = "SELECT * FROM users WHERE fullname='$usr'";
  $select_query_run = mysqli_query($link, $select_query);

  if ($select_query_run) {
    if (mysqli_num_rows($select_query_run) > 0) {
      $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);

      $use_id = $row['id'];
      $fullname = $row['fullname'];
      $post = $row['post'];
      $username = $row['username'];
      $password = $row['password'];
      $levels = $row['levels'];
    } else {
      die('Error in the SELECT query' . mysqli_error($link));
    }
  }

  ?>
</head>

<body>
  <!--<div class="all_container">
<div class="show">
</div>
<div class="liguini">
<div class="img1">
</div>-->
  <div class="show">
    <div style="position:absolute;">
      <!--<div class="menu1"><a href="home.php"><img  style="position:absolute; left: 210px; top: -13px;" src="img/home.png"  alt="Saisie"  /></a></div>
<div class="menu1"><a href="applications.php"><img  style="position:absolute; left: 250px; top: -13px; " src="img/app.png"  /></a></div>
      <div class="menu1"><a href="logout.php"><img  style="position:absolute; left: 280px; top: -13px; " src="img/logout.png" /></a></div>
    <div class="menu1"><a href="inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )"><img  style="position:absolute; left: -170px; top: -13px; " src="img/coment2.png" />
        <?php
        $products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id = '$use_id' AND ifread=0 ORDER BY msg_date DESC  ";
        $retval = mysqli_query($link, $products);
        if (!$retval) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
          $msgs = $row['msgs'];
          if ($msgs > 0) {
            echo '<span class="blink" style="position:absolute; left: -150px; top: -22px; background-color:#FF0; border-radius:60%; ">';
            echo $msgs;
            echo '</span>';
          }
        }
        ?>
        </a>
      </div>-->

=======
</head>

<body>
  <div class="show"></div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

  <h3></h3>

  <div style="width:100%; overflow:auto; position:absolute; background-color:#FFF; left:4px; top:35px;">
    <div style="position:absolute; border-radius:0px 200px 10px 10px; width:250px; border:1px solid #09F; height:25px; background-color:#BDF; left:0px; top:-27px;">
      <b>HISTORIQUE DU CLIENT</b>
    </div>

    <hr />

    <?php
<<<<<<< HEAD
    /*if(isset($_GET['client']))
{*/
    //$code=60668;
    $code = $_GET['client_id'];
    $defper = "SELECT DISTINCT p.patient_id, i.insurance, p.insurance_code, p.beneficiary 
    FROM patients p
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id 
    WHERE p.insurance_code='$code' OR p.patient_id='$code' ";
    $retvalper = mysqli_query($link, $defper);
    if (!$retvalper) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
      $id = $defrowper['patient_id'];
      echo '<b style="text-transform:uppercase;">' . $defrowper['beneficiary'] . '  -  ' . $defrowper['insurance_code'] . ' [' . $defrowper['insurance'] . '] -#' . $id
        . '</b>';
      echo '<hr>';
      echo '<table width="0"  border="1" cellspacing="0" cellpadding="0">
              <tr bgcolor="#CCCCCC" >
              <td><center>DATES&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</center></td>
						 <td><center>SIGNES VITEAUX&nbsp;&nbsp;</center></td>
						 <td><center>DOB&nbsp;&nbsp;</center></td>
						 <td><center>SEX&nbsp;&nbsp;</center></td>
						 <td><center>SERVICE&nbsp;&nbsp;</center></td>
						 <td><center>CONSULTATION</center></td>
						 <td><center>DIAGNOSIS</center></td>						
						 <td><center>SECOND DIAGNOSIS</center></td>						
						 <td><center>PLAINT</center></td>						
             <td><center>LAB-EXAMS & RESULTS</center></td>
             <td><center>MEDICINES</center></td>
						 <td><center>CONSUMMABLES</center></td>
						 <td><center>MEDICAL ACTS</center></td>
						 <td><center>MEDICAL HISTORY</center></td>
						 <td><center>USER</center></td>
						 <td><center>HOSPITALISATION</center></td>';
=======
    $code = $_GET['client_id'] ?? '';
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

    // Patient insurance lookup
    $stmtPatient = $pdo->prepare("
    SELECT DISTINCT p.patient_id, i.insurance, p.insurance_code, p.beneficiary
    FROM patients p
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id 
    WHERE p.insurance_code = ? OR p.patient_id = ?
");
    $stmtPatient->execute([$code, $code]);

    while ($pat = $stmtPatient->fetch(PDO::FETCH_ASSOC)) {
      $id = $pat['patient_id'];

      echo "<b style='text-transform:uppercase;'>" .
        htmlspecialchars($pat['beneficiary']) . " - " .
        htmlspecialchars($pat['insurance_code']) . " [" .
        htmlspecialchars($pat['insurance']) . "] - #" . $id .
        "</b>";
      echo "<hr>";

      echo "<table border='1' cellspacing='0' cellpadding='5' bgcolor='#FFF'>
    <tr bgcolor='#F4F8F9FF'>
        <td>DATES</td>
        <td>SIGNES VITAUX</td>
        <td>AGE</td>
        <td>SEX</td>
        <td>SERVICE</td>
        <td>CONSULTATION</td>
        <td>DIAGNOSIS</td>
        <td>SECOND DIAGNOSIS</td>
        <td>PLAINT</td>
        <td>LAB EXAMS & RESULTS</td>
        <td>MEDICINES</td>
        <td>CONSUMMABLES</td>
        <td>MEDICAL ACTS</td>
        <td>MEDICAL HISTORY</td>
        <td>USER</td>
        <td>HOSPITALISATION</td>
    </tr>";

      // Get patient visit history
      $stmtOrder = $pdo->prepare("SELECT DISTINCT service, date FROM orders WHERE client_id = ? ORDER BY date DESC");
      $stmtOrder->execute([$id]);

      while ($order = $stmtOrder->fetch(PDO::FETCH_ASSOC)) {
        $serv = $order['service'];
        $dat  = $order['date'];

        // Service mapping
        $services = [
          "1" => "OPD ADULTS",
          "2" => "CPN",
          "3" => "IPD",
          "4" => "PF",
          "5" => "Maternity",
          "6" => "ARV",
          "7" => "OPD KIDS",
          "8" => "SURGERY",
          "9" => "DENTISTRY",
          "10" => "NCDs",
          "11" => "MENTAL HEALTH",
          "12" => "BABYL",
          "13" => "OPHTALMOLOGY",
          "14" => "ULTRA-SOUND",
          "15" => "PHYSIOTHERAPY"
        ];
        $service1 = $services[$serv] ?? "Unknown";

        // Get demographic info
        $stmtDemo = $pdo->prepare("SELECT age, sex FROM patients WHERE patient_id = ?");
        $stmtDemo->execute([$id]);
        $demo = $stmtDemo->fetch(PDO::FETCH_ASSOC);

        $age = $demo['age'] ?? 'Unknown';
        $sexCode = $demo['sex'] ?? 0;
        $sex = ($sexCode == 1) ? "M" : (($sexCode == 2) ? "F" : "Unknown");

        // Vital signs
        $vitals = "";
        $stmtVital = $pdo->prepare("SELECT vital_id, value FROM vital_sign WHERE vital_id IN(29,20,3,2,45) AND date = ? AND patient_id = ?");
        $stmtVital->execute([$dat, $id]);

        while ($v = $stmtVital->fetch(PDO::FETCH_ASSOC)) {
          switch ($v['vital_id']) {
            case 29:
              $vitals .= "Temperature: " . htmlspecialchars($v['value']) . "<br><hr>";
              break;
            case 20:
              $vitals .= "Oxygen: " . htmlspecialchars($v['value']) . "<br><hr>";
              break;
            case 3:
              $vitals .= "Poids: " . htmlspecialchars($v['value']) . "<br><hr>";
              break;
            case 2:
              $vitals .= "Taille: " . htmlspecialchars($v['value']) . "<br><hr>";
              break;
            case 45:
              $vitals .= "Tension: " . htmlspecialchars($v['value']) . "<br><hr>";
              break;
          }
        }

        // Consultation
        $consult = "";
        $stmtCon = $pdo->prepare("
    SELECT DISTINCT a.act, o.item
    FROM orders o
    JOIN acts a ON o.item = a.act_id
    WHERE o.client_id = ? AND o.date = ? AND o.type = 'consultation'
    ORDER BY o.item ASC
");
        $stmtCon->execute([$id, $dat]);

        $consult = "";
        while ($c = $stmtCon->fetch(PDO::FETCH_ASSOC)) {
          $consult .= " - " . htmlspecialchars($c['act']) . "<br>";
        }


        // Diagnosis
        $diag = "";
        $stmtDiag = $pdo->prepare("
            SELECT DISTINCT d.english
            FROM diag_client dc
            JOIN diags d ON dc.diag_id = d.id
            WHERE dc.client_id = ? AND dc.date = ?
            ORDER BY d.english DESC
        ");
        $stmtDiag->execute([$id, $dat]);
        foreach ($stmtDiag->fetchAll(PDO::FETCH_ASSOC) as $d) {
          $diag .= " - " . htmlspecialchars($d['english']) . "<br>";
        }

        // Second diagnosis
        $diag2 = "";
        $stmtDiag2 = $pdo->prepare("
            SELECT DISTINCT d.diagnostic
            FROM diag_client_s dc
            JOIN diagnostic d ON dc.diag_id = d.id
            WHERE dc.client_id = ? AND dc.date = ?
            ORDER BY d.diagnostic DESC
        ");
        $stmtDiag2->execute([$id, $dat]);
        foreach ($stmtDiag2->fetchAll(PDO::FETCH_ASSOC) as $d2) {
          $diag2 .= " - " . htmlspecialchars($d2['diagnostic']) . "<br>";
        }

        // Complaints
       $complain = "";

        $stmtPl = $pdo->prepare("
    SELECT DISTINCT pl.plainte
    FROM vital_sign vs
    JOIN plaintes pl ON vs.value = pl.id
    WHERE vs.vital_id = 9
      AND vs.date = ?
      AND vs.patient_id = ?
    ORDER BY pl.plainte DESC
");

        $stmtPl->execute([$dat, $id]);

        while ($row = $stmtPl->fetch(PDO::FETCH_ASSOC)) {
         $complain .= " - " . strtoupper(htmlspecialchars($row['plainte'])) . "<br>";
        }

        // Now echo it inside your table cell:
        echo "<td>$plaint</td>";


        // Labs & results
        $lab = "";
        $stmtLab = $pdo->prepare("SELECT DISTINCT a.act, a.act_id FROM orders o
         JOIN acts a ON o.item = a.act_id
         WHERE o.client_id = ? AND o.date = ? AND o.type = 'laboratoire'");
        $stmtLab->execute([$id, $dat]);

        while ($ex = $stmtLab->fetch(PDO::FETCH_ASSOC)) {
          $stmtRes = $pdo->prepare("SELECT pos_neg_result, comment FROM lab_results WHERE exam_id = ? AND client_id = ? AND date = ?");
          $stmtRes->execute([$ex['act_id'], $id, $dat]);
          $r = $stmtRes->fetch(PDO::FETCH_ASSOC);

          $lab .= " - " . htmlspecialchars($ex['act']) . " --- Result (";
          $lab .= $r ? htmlspecialchars($r['comment'] ?? 'Unknown') : "No result";
          $lab .= ")<br>";
        }

        // Medicines
        $meds = "";
        $stmtMed = $pdo->prepare("SELECT pr.description, o.quantity FROM orders o JOIN products pr ON o.item = pr.prod_id WHERE o.client_id = ? AND o.date = ? AND o.type = 'med'");
        $stmtMed->execute([$id, $dat]);
        foreach ($stmtMed->fetchAll(PDO::FETCH_ASSOC) as $m) {
          $meds .= " - " . htmlspecialchars($m['description']) . " --- (Qtty = " . htmlspecialchars($m['quantity']) . ")<br>";
        }

        //cunsommables
        $cons = "";
        $stmtCons = $pdo->prepare("
    SELECT DISTINCT c.name_consommable, o.quantity
    FROM orders o
    JOIN consommables c ON o.item = c.id
    WHERE o.client_id = ? AND o.date = ? AND o.type='consommable'
");
        $stmtCons->execute([$id, $dat]);
        foreach ($stmtCons->fetchAll(PDO::FETCH_ASSOC) as $cs) {
          $cons .= " - " . htmlspecialchars($cs['name_consommable']) .
            " --- (Qtty = " . htmlspecialchars($cs['quantity']) . ")<br>";
        }


        // Medical acts
        $acts = "";
        $stmtActs = $pdo->prepare("
    SELECT DISTINCT a.act, o.quantity
    FROM orders o
    JOIN acts a ON o.item = a.act_id
    WHERE o.client_id = ? AND o.date = ? AND o.type='soins'
");
        $stmtActs->execute([$id, $dat]);
        foreach ($stmtActs->fetchAll(PDO::FETCH_ASSOC) as $ac) {
          $acts .= " - " . htmlspecialchars($ac['act']) .
            " --- (Qtty = " . htmlspecialchars($ac['quantity']) . ")<br>";
        }

        // Medical history
        $history = "";
        $stmtHist = $pdo->prepare("
    SELECT DISTINCT note
    FROM doctors_notes
    WHERE client_id = ? AND date = ?
");
        $stmtHist->execute([$id, $dat]);
        foreach ($stmtHist->fetchAll(PDO::FETCH_ASSOC) as $h) {
          $history .= " - " . htmlspecialchars($h['note']) . "<br>";
        }

        // User who handled the visit
        $userCell = "";
        $stmtU = $pdo->prepare("
    SELECT DISTINCT user
    FROM diag_client
    WHERE client_id = ? AND date = ?
");
        $stmtU->execute([$id, $dat]);
        foreach ($stmtU->fetchAll(PDO::FETCH_ASSOC) as $u) {
          $userCell .= " - " . htmlspecialchars($u['user']) . "<br>";
        }

        // Hospitalisation info
        $hosp = "";
        $stmtHosp = $pdo->prepare("
    SELECT DISTINCT a.act, o.quantity
    FROM orders o
    JOIN acts a ON o.item = a.act_id
    WHERE o.client_id = ? AND o.date = ? AND o.type='hospitalisation'
");
        $stmtHosp->execute([$id, $dat]);

        foreach ($stmtHosp->fetchAll(PDO::FETCH_ASSOC) as $ho) {
          $days = htmlspecialchars($ho['quantity']);
          $hosp .= " - " . htmlspecialchars($ho['act']) .
            " --- (" . ($days > 1 ? "$days days" : "$days day") . ")<br>";
        }


        echo "<tr>
    <td>" . htmlspecialchars($dateCell) . "</td>
    <td>$vitals</td>
    <td>$age</td>
    <td>$sex</td>
    <td>$service1</td>
    <td>$consult</td>
    <td>$diag</td>
    <td>$diag2</td>
    <td>$complain</td>
    <td>$lab</td>
    <td>$meds</td>
    <td>$cons</td>
    <td>$acts</td>
    <td>$history</td>
    <td>$userCell</td>
    <td>$hosp</td>
</tr>";
      }
<<<<<<< HEAD
      while ($defrowper1 = mysqli_fetch_array($retvalper1, MYSQLI_ASSOC)) {
        $dat = $defrowper1['date'];
        $serv = $defrowper1['service'];
        switch ($serv) {
          case "1":
            $service1 = 'OPD ADULTS';
            break;
          case "2":
            $service1 = 'CPN';
            break;
          case "3":
            $service1 = 'IPD';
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
            $service1 = 'OPHTALMOLOGY';
            break;
          case "14":
            $service1 = 'ULTRA-SOUND';
            break;
          case "15":
            $service1 = 'PHYSIOTHERAPY';
            break;
          default:
        }
        echo '<tr>';
        echo '<td>' . $defrowper1['date'] . '</td>';
        // -------------------Beneficiary------------------
        // echo '<td>';
        $dob = "SELECT beneficiary,insurance,age, sex, famille 
        FROM patients p
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
         WHERE patient_id=$id";
        $dobs = mysqli_query($link, $dob);

        if (!$dobs) {
          die('Could not get data: ' . mysqli_error($link));
        }

        while ($dobse = mysqli_fetch_array($dobs, MYSQLI_ASSOC)) {
          $ben = $dobse['beneficiary'];
          $sex = $dobse['sex'];
          $age = $dobse['age'];
          $famille = $dobse['sex'];
          if ($sex == 1) {
            $sex = 'M';
          } elseif ($sex == 2) {
            $sex = 'F';
          } else {
            $sex = 'Unknown';
          }
          $insu = $dobse['insurance'];
        }
        //  echo '<td>' .$ben. '</td>';

        //--------------------------------------------------------SIGNES VITEAUX---------------------------------------------------------------------//								   
        echo '<td>';
        $defper = "SELECT vital_id, value FROM vital_sign WHERE vital_id IN(29, 20,3,2, 45) AND date='$dat' AND patient_id=$id";
        $retvalper = mysqli_query($link, $defper);

        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }

        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          if ($defrowper['vital_id'] == 29) {
            echo 'Temperature: ' . htmlspecialchars($defrowper['value']) . '<br><hr>';
          } elseif ($defrowper['vital_id'] == 20) {
            echo 'Oxygen: ' . htmlspecialchars($defrowper['value']) . '<br><hr>';
          } elseif ($defrowper['vital_id'] == 3) {
            echo 'Poids: ' . htmlspecialchars($defrowper['value']) . '<br><hr>';
          } elseif ($defrowper['vital_id'] == 2) {
            echo 'Taille: ' . htmlspecialchars($defrowper['value']) . '<br><hr>';
          } elseif ($defrowper['vital_id'] == 4) {
            echo 'Tension: ' . htmlspecialchars($defrowper['value']) . '<br><hr>';
          }
        }
        echo '</td>';

        //-------------------------------------- DOB AND SEX -------------------------


        echo '<td>' . $age . '</td>';
        echo '<td>' . $sex . '</td>';
        echo '<td>' . $service1 . '</td>';
        // echo '<td>'.$insu.'</td>';

        //--------------------------------------------------------CONSULTATION---------------------------------------------------------------------//								   
        echo '<td>';
        $defper = "SELECT * FROM orders,acts WHERE orders.date='$dat' AND orders.item=acts.act_id AND orders.client_id=$id AND orders.type='consultation' ORDER BY item ASC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['act'] . '<br>';
        }
        echo '</td>';

        //--------------------------------------------------------DIAGNOSIS---------------------------------------------------------------------//								   
        echo '<td>';
        $defper = "SELECT DISTINCT english FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date='$dat' AND orders.client_id=$id ORDER BY diags.english DESC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['english'] . '<br>';
        }
        echo '</td>';
        // -----------------------------------------------SECOND DIAGNOSIS------------------------------------------------								   
        echo '<td>';
        $defper = "SELECT DISTINCT diagnostic FROM orders,diag_client_s,diagnostic WHERE diagnostic.id=diag_client_s.diag_id AND diag_client_s.client_id=orders.client_id AND diag_client_s.date='$dat' AND orders.client_id=$id ORDER BY diagnostic.diagnostic DESC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['diagnostic'] . '<br>';
        }
        echo '</td>';

        //

        //--------------------------------------------------------PLAINT---------------------------------------------------------------------//								   
        echo '<td>';
        $dat = date('Y-m-d', strtotime($dat));
        $defper = "SELECT DISTINCT plaintes.plainte FROM vital_sign, plaintes 
        WHERE vital_sign.vital_id=9 AND vital_sign.value=plaintes.id 
        AND vital_sign.date='$dat' AND vital_sign.patient_id=$id ORDER BY plaintes.plainte DESC ";
        
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['plainte'] . '<br>';
        }
        echo '</td>';

        //--------------------------------------------------------LABORATOIRE---------------------------------------------------------------------//								   								   
        echo '<td>';

          $defper = "SELECT DISTINCT acts.act, acts.act_id , orders.item
                    FROM orders 
                    JOIN acts ON orders.item = acts.act_id 
                    WHERE orders.client_id = $id 
                      AND orders.date = '$dat' 
                      AND orders.type = 'laboratoire' 
                    ORDER BY orders.item ASC";

          $retvalper = mysqli_query($link, $defper);
          if (!$retvalper) {
              die('Could not get data: ' . mysqli_error($link));
          }

          while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
              $actName = $defrowper['act'];
              $actId = $defrowper['act_id'];

              $resultQuery = "SELECT pos_neg_result, comment 
                              FROM lab_results 
                              WHERE exam_id = $actId 
                                AND client_id = $id 
                                AND date = '$dat'";

              $result = mysqli_query($link, $resultQuery);
              if (!$result) {
                  die('Could not get data: ' . mysqli_error($link));
              }

              if (mysqli_num_rows($result) > 0) {
                  $row = mysqli_fetch_assoc($result);
                  $pos = $row['pos_neg_result'];
                  $comment = $row['comment'];

                  echo " - $actName --- Result ( ";

                  if ($pos == 3) {
                      echo '<font color="#006600">Negatif</font>';
                  } elseif ($pos == 4) {
                      echo '<font color="#ff00ffff">Not Done</font>';
                  }
                  elseif ($pos == 1) {
                      echo '<font color="#FF0000">Positif</font>';
                  } elseif ($pos == 2 && $comment != '') {
                      echo '<font color="#0033FF">' . htmlspecialchars($comment) . '</font>';
                  } else {
                      echo '<font color="#999999">Unknown</font>';
                  }

                  echo ' )<br>';
              } else {
                  echo " - $actName --- Result ( <font color=\"gray\">No result</font> )<br>";
              }
          }

          echo '</td>';


        //--------------------------------------------------------MEDICINES---------------------------------------------------------------------//								   								   
        echo '<td>';
        $defper = "SELECT * FROM orders,products WHERE orders.date='$dat' AND orders.client_id=$id AND orders.item=products.prod_id AND orders.type='med' ORDER BY orders.item ASC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['description'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
        }
        echo '</td>';

        //--------------------------------------------------------CONSUMMABLES---------------------------------------------------------------------//										  
        echo '<td>';
        $defper = "SELECT * FROM orders,consommables WHERE orders.date='$dat' AND orders.client_id=$id AND orders.item=consommables.id AND orders.type='consommable' ORDER BY item ASC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['name_consommable'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
        }
        echo '</td>';

        //--------------------------------------------------------SOINS---------------------------------------------------------------------//										  
        echo '<td>';
        $defper = "SELECT * FROM orders,acts WHERE orders.date='$dat' AND orders.client_id=$id AND orders.item=acts.act_id AND orders.type='soins' ORDER BY item ASC";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['act'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
        }
        echo '</td>';
        //--------------------------------------------------------dr's not---------------------------------------------------------------------//										  
        echo '<td>';
        // $defper = "SELECT * FROM orders,doctors_notes WHERE orders.date='$dat' AND doctors_notes.client_id=$id ";
        // $retvalper = mysqli_query($link, $defper);
        // if (!$retvalper) {
        //   die('Could not get data: ' . mysqli_error($link));
        // }
        // while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
        //   echo ' - ' . $defrowper['note'] . ')<br>';
        // }
        $defper = "SELECT DISTINCT doctors_notes.client_id, doctors_notes.note FROM orders INNER JOIN doctors_notes ON orders.client_id = doctors_notes.client_id
           WHERE orders.date = ? AND doctors_notes.client_id = ?";

        $stmt = mysqli_prepare($link, $defper);

        mysqli_stmt_bind_param($stmt, "si", $dat, $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
          die('Could not get data: ' . mysqli_error($link));
        }

        while ($defrowper = mysqli_fetch_assoc($result)) {
          echo ' - ' . htmlspecialchars($defrowper['note']) . ')<br>';
        }




        echo '</td>';
        //--------------------------------------------------------USER---------------------------------------------------------------------//										  

        echo '<td>';

        $defper = "SELECT DISTINCT diag_client.user,  diags.english FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date  AND diag_client.date='$dat' AND orders.client_id=$id  ORDER BY diags.english DESC ";

        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data4: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['user'] . '<br>';
        }
        echo '</td>';
        //--------------------------------------------------------HOSPITALISATION---------------------------------------------------------------------//										  
        echo '<td>';
        $defper = "SELECT * FROM orders,acts WHERE orders.date='$dat' AND orders.client_id=$id AND orders.item=acts.act_id AND orders.type='hospitalisation' ORDER BY item ASC";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['act'] . ' --- (';
          if ($defrowper['quantity'] > 1) {
            echo $defrowper['quantity'] . ' days)<br>';
          } else {
            echo $defrowper['quantity'] . ' day)<br>';
          }
        }
        echo '</td>';
        echo '</tr>';
      }
      echo '</table>';
=======
      echo "</table><br>";
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }
    ?>
  </div>
</body>

</html>