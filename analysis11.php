<?php
session_start();
include('link.php'); // Adjust this to match your DB connection file

// Set your date range here
$p1 = $_GET['p1'] ?? date('Y-m-01');
$p2 = $_GET['p2'] ?? date('Y-m-d');

$link = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$link) {
  die("Connection failed: " . mysqli_connect_error());
}

$i = 0;
$ggtot = 0;

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr bgcolor='#CCCCCC'>
  <th>#</th>
  <th>Item</th>
  <th>Quantity</th>
  <th>Total</th>
</tr>";

$analy = "SELECT DISTINCT o.item, o.type 
  FROM orders o
  JOIN receipts r ON o.order_id = r.order_id
  JOIN patients p ON o.client_id = p.patient_id
  LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
  LEFT JOIN insurances i ON ip.insu_id = i.id
  WHERE r.receipt_date BETWEEN '$p1' AND '$p2'
    AND r.active NOT IN (0, 2)
    AND (
      (i.insurance = 'PRIVE' AND o.insured = 1)
      OR
      (i.insurance != 'PRIVE' AND o.insured = 0 AND o.type = 'TM')
    )
  ORDER BY o.item ASC
";

$retvalanaly = mysqli_query($link, $analy);
if (!$retvalanaly) {
  die('Query failed: ' . mysqli_error($link));
}

while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
  $item = $rowanaly['item'];
  $type = $rowanaly['type'];
  $qtte2 = 0;
  $gtot = 0;

  $analy1 = "
    SELECT o.quantity, o.unityp, i.insurance
    FROM orders o
    JOIN receipts r ON o.order_id = r.order_id
    JOIN patients p ON o.client_id = p.patient_id
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    WHERE o.item = '$item'
      AND o.type = '$type'
      AND o.date BETWEEN '$p1' AND '$p2'
      AND r.active NOT IN (0, 2)
      AND (
        (i.insurance = 'PRIVE' AND o.insured = 1)
        OR
        (i.insurance != 'PRIVE' AND o.insured = 0 AND o.type = 'TM')
      )
  ";

  $retvalanaly1 = mysqli_query($link, $analy1);
  if (!$retvalanaly1) {
    die('Query failed: ' . mysqli_error($link));
  }

  while ($rowanaly1 = mysqli_fetch_array($retvalanaly1, MYSQLI_ASSOC)) {
    $qtte2 += $rowanaly1['quantity'];
    $gtot += $rowanaly1['quantity'] * $rowanaly1['unityp'];
  }

  $i++;

  // Label lookup
  $label = $item;
  if ($type == 'TM') {
    $labQuery = "SELECT act FROM acts WHERE act_id = '$item' LIMIT 1";
  } elseif ($type == 'med') {
    $labQuery = "SELECT description FROM products WHERE prod_id = '$item' LIMIT 1";
  } elseif ($type == 'consommable') {
    $labQuery = "SELECT name_consommable FROM consommables WHERE id = '$item' LIMIT 1";
  } else {
    $labQuery = null;
  }

  if ($labQuery) {
    $res = mysqli_query($link, $labQuery);
    if ($res && $rw = mysqli_fetch_array($res, MYSQLI_ASSOC)) {
      $label = $type === 'TM' ? 'TM - ' . $rw['act'] : current($rw);
    }
  }

  echo "<tr>
    <td align='center'>{$i}</td>
    <td>" . htmlspecialchars($label) . "</td>
    <td align='center'>{$qtte2}</td>
    <td align='center'><strong>" . number_format($gtot, 0) . "</strong></td>
  </tr>";

  $ggtot += $gtot;
}

// Final total row
echo "<tr bgcolor='#CCCCCC'>
  <th colspan='2'>TOTAL</th>
  <td></td>
  <td><strong><center>" . number_format($ggtot, 0) . "</center></strong></td>
</tr>";

echo "</table>";

$_SESSION['should'] = $ggtot;

mysqli_close($link);
?>
