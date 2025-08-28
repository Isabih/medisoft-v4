<!DOCTYPE html
  PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>.::ALL-INCOMES</title>
  <?php
  error_reporting(E_ALL);
  ini_set('display_errors', 1);
  // error_reporting(E_ERROR | E_PARSE);
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;

  }
  ?>
  <?php
  ini_set('memory_limit', '5000M');
  ini_set('max_execution_time', 0);
  include(__DIR__ . '/link.php');
  $p1 = $_GET['p1'];
  $p2 = $_GET['p2'];
  function should($pa, $pb)
  {
    include(__DIR__ . '/link1.php');
    echo '<tr><td colspan="3"><strong><em>Pour les prives</em></strong></td></tr>';
    $p1 = $pa;
    $p2 = $pb;
    $i = 0;
    $firstprev = 0;
    $tot = 0;
    $t = 0;
    $ggtot = 0;
    $analy = "SELECT DISTINCT item  FROM orders, patients WHERE orders.client_id=patients.patient_id AND orders.date BETWEEN '$p1' AND '$p2' AND insured=1 AND insurance='PRIVE' ORDER BY item ASC";
    $retvalanaly = mysqli_query($link, $analy);
    if (!$retvalanaly) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
      $tot = 0;
      $gtot = 0;
      $item = $rowanaly['item'];
      $j = 0;
      $qtte2 = 0;
      $u = 0;
      $analy1 = "SELECT quantity, unityp  FROM orders, patients WHERE  orders.client_id=patients.patient_id AND item='$item'  AND orders.date BETWEEN '$p1' AND '$p2' AND insured=1 AND insurance='PRIVE'";
      $retvalanaly1 = mysqli_query($link, $analy1);
      if (!$retvalanaly1) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowanaly1 = mysqli_fetch_array($retvalanaly1, MYSQLI_ASSOC)) {
        $j++;
        $qtte = $rowanaly1['quantity'];
        $qtte2 += $qtte;
        $tot = $rowanaly1['quantity'] * $rowanaly1['unityp'];
        $gtot += $tot;
      }
      $i++;
      if ($i % 2 == 0)
        echo '<tr bgcolor="#D9FFD9">';
      else
        echo '<tr>';
      echo '<td>' . $i . '</td>';
      echo '<td>' . $item . '(<font color="#FF0000"><strong>' . $qtte2 . '</strong></font>)</td>';
      echo '<td><font color="#000000"><strong>' . $gtot . '</strong></font></td>';
      $ggtot += $gtot;
      $_SESSION['should'] = $ggtot;
      echo '</tr>';
    }
  }
  ?>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 7px;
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
      content: '>>';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    .button:hover span {
      padding-right: 25px;
    }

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

    .cl {
      padding: 5px;
      position: absolute;
      left: 5px;
      top: 100px;
    }

    .cl1 {
      box-shadow: 0px 0px 10px 0px #000;
      background-color: #C5E2E2;
      padding: 5px;
      border-radius: 10px;
      box-shadow: 20px;
      position: absolute;
      left: 400px;
      top: 120px;
    }

    .cl2 {
      box-shadow: 0px 0px 10px 0px #000;
      background-color: #C5E2E2;
      padding: 5px;
      border-radius: 10px;
      box-shadow: 20px;
      position: absolute;
      left: 200px;
      top: 120px;
    }

    .style1 {
      font-size: 16px;
      font-weight: bold;
    }
  </style>
</head>

<body bgcolor="">
<?php
// Initialization
$torder = 0;
$tot = 0;
$t = 0;
$grand_total = 0;
$i = 0;

// Fetch HC and district once
$med1 = "SELECT district, hc FROM address LIMIT 1";
$res = mysqli_query($link, $med1);
$data = mysqli_fetch_assoc($res);
$district = strtoupper($data['district']);
$hc = strtoupper($data['hc']);

// Fetch debts info first
$debt_clients = [];
$debt_query = "SELECT client_id, SUM(paid) AS paid_total FROM dettes2 WHERE date BETWEEN '$p1' AND '$p2' GROUP BY client_id";
$debt_result = mysqli_query($link, $debt_query);
while ($row = mysqli_fetch_assoc($debt_result)) {
    $debt_clients[$row['client_id']] = $row['paid_total']; // Only store paid amount for debt clients
}

// Fetch all relevant orders
$query = "SELECT o.item, o.type, SUM(o.quantity) AS total_qty, o.client_id, SUM(
    CASE 
        WHEN i.insurance = 'MUSA' AND o.type = 'ambulance' 
        THEN (o.quantity * o.unityp) / 10 
        ELSE (o.quantity * o.unityp)
    END
) AS total_cost 
FROM orders o 
JOIN receipts r ON o.order_id = r.order_id 
JOIN patients p ON o.client_id = p.patient_id 
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id 
LEFT JOIN insurances i ON ip.insu_id = i.id 
WHERE o.date BETWEEN '$p1' AND '$p2' 
AND r.active NOT IN (0, 2) 
AND o.deleted = 0 AND r.deleted = 0 
AND ((p.insurance_id = 62 AND o.insured = 1 OR o.insured = 0) OR (p.insurance_id != 62 AND o.insured = 0))
AND o.type NOT IN ('debts') 
GROUP BY o.item, o.type, o.client_id 
ORDER BY o.type, o.item ASC";
$result = mysqli_query($link, $query);

// Helper to get readable item names
function get_item_name($link, $item, $type) {
    static $cache = [];
    if (isset($cache[$type][$item])) return $cache[$type][$item];

    switch ($type) {
        case 'consommable':
            $sql = "SELECT name_consommable AS name FROM consommables WHERE id = '$item'";
            break;
        case 'med':
            $sql = "SELECT description AS name FROM products WHERE prod_id = '$item'";
            break;
        case 'TM':
        case 'soins':
        case 'ambulance':
        case 'consultation':
        case 'laboratoire':
        case 'hospitalisation':
            $sql = "SELECT act AS name FROM acts WHERE act_id = '$item'";
            break;
        default:
            return $item; // fallback
    }

    $name = $item;
    $res = mysqli_query($link, $sql);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        $name = $row['name'];
    }

    $cache[$type][$item] = $name;
    return $name;
}

// Header
echo '<div style="position: absolute; background-color: #FFF; width: 561px; height: 734px; overflow: auto; left: 9px; top: 16px;">';
echo '<table width="100%" border="1" cellpadding="2" cellspacing="1" style="font-size:15px; border-collapse: collapse;">';

echo "REPUBLIC OF RWANDA<br/>";
echo "<img src='img/header.JPG' /><br/>";
echo "MINISTRY OF HEALTH<br/>";
echo "$district DISTRICT<br/>";
echo "$hc HC<br/>";
echo "<u><h3>DETAILS OF THE <i>" . date('dS M Y', strtotime($p1)) . "</i> TO <i>" . date('dS M Y', strtotime($p2)) . "</i></h3></u>";

echo "<tr bgcolor='#AAD5FF'><th colspan='4'>Du $p1 Au $p2</th></tr>";
echo "<tr bgcolor='#CCCCCC'><td rowspan='2'><strong>No</strong></td><td colspan='3' align='center'><strong>PAID</strong></td></tr>";
echo "<tr bgcolor='#CCCCCC'><td><strong>Item</strong></td><td><strong>Qtty</strong></td><td><strong>Total</strong></td></tr>";

// Track processed debt clients to avoid duplication
$processed_debt_clients = [];

while ($row = mysqli_fetch_assoc($result)) {
    $client_id = $row['client_id'];

    // Handle clients with debts
    if (isset($debt_clients[$client_id]) && !in_array($client_id, $processed_debt_clients)) {
        $i++;
        $paid_amount = round($debt_clients[$client_id], 2);
        $grand_total += $paid_amount;
        echo "<tr>
            <td><center>$i</center></td>
            <td><strong>Remboursement-dette</strong></td>
            <td><center>1</center></td>
            <td><center><strong>" . number_format($paid_amount, 2) . "</strong></center></td>
        </tr>";
        $processed_debt_clients[] = $client_id;
    }

    // For non-debt clients, show itemized
    if (!isset($debt_clients[$client_id])) {
        $i++;
        $item_name = get_item_name($link, $row['item'], $row['type']);
        $qty = round($row['total_qty']);
        $cost = round($row['total_cost'], 2);
        $grand_total += $cost;

        echo "<tr>
            <td><center>$i</center></td>
            <td>$item_name</td>
            <td><center>$qty</center></td>
            <td><center><strong>" . number_format($cost, 2) . "</strong></center></td>
        </tr>";
    }
}

// Totals
echo "<tr bgcolor='#CCCCCC'><th colspan='2'>TOTAL en Caisse</th><td></td><td><strong><center>" . number_format($grand_total, 2) . "</center></strong></td></tr>";

echo "</table>";

// Footer
echo <<<HTML
<h3>Nom, prenom et Signature du caissiere</h3>
............................................................<br />
............................................................<br />
<h3>Nom, prenom et Signature du Comptable</h3>
............................................................<br />
............................................................<br />
<h3>Nom, prenom et Signature du Directeur</h3>
............................................................<br />
............................................................
</div>
HTML;
?>
</body>


</html>