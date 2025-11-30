<?php
// Uncomment these during development if needed
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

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
</head>

<body>
  <div class="show"></div>

  <h3></h3>

  <div style="width:100%; overflow:auto; position:absolute; background-color:#FFF; left:4px; top:35px;">
    <div style="position:absolute; border-radius:0px 200px 10px 10px; width:250px; border:1px solid #09F; height:25px; background-color:#BDF; left:0px; top:-27px;">
      <b>HISTORIQUE DU CLIENT</b>
    </div>

    <hr />

    <?php
    $code = $_GET['client_id'] ?? '';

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
      echo "</table><br>";
    }
    ?>
  </div>
</body>

</html>