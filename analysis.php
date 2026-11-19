<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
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

// Helper function to get item name
function get_item_name($link, $item, $type)
{
  static $cache = [];
  if (isset($cache[$type][$item])) {
    return $cache[$type][$item];
  }

  $name = $item;
  switch ($type) {
    case 'consommable':
      $sql = "SELECT name_consommable AS name FROM consommables WHERE id = ?";
      break;
    case 'med':
      $sql = "SELECT description AS name FROM products WHERE prod_id = ?";
      break;
    case 'TM':
    case 'soins':
    case 'ambulance':
    case 'consultation':
    case 'laboratoire':
    case 'hospitalisation':
      $sql = "SELECT act AS name FROM acts WHERE act_id = ?";
      break;
    default:
      $cache[$type][$item] = $name;
      return $name;
  }

  if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "s", $item);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $fetched_name);
    if (mysqli_stmt_fetch($stmt)) {
      $name = $fetched_name;
    }
    mysqli_stmt_close($stmt);
  }

  $cache[$type][$item] = $name;
  return $name;
}

// Get HC and district
$med1 = "SELECT district, hc FROM address LIMIT 1";
$res = mysqli_query($link, $med1);
$data = mysqli_fetch_assoc($res);
$district = strtoupper($data['district']);
$hc = strtoupper($data['hc']);

// Step 1: Get dettes2 paid totals by client
$debt_clients = [];
$debt_query = "SELECT client_id, SUM(paid) AS paid_total FROM dettes2 
               WHERE date BETWEEN '$p1' AND '$p2' 
               GROUP BY client_id";
$debt_result = mysqli_query($link, $debt_query);
while ($row = mysqli_fetch_assoc($debt_result)) {
  $debt_clients[$row['client_id']] = $row['paid_total'];
}

// Build comma-separated list of client_ids with debts
$debt_client_ids = implode(",", array_map('intval', array_keys($debt_clients)));

// Step 2: Query grouped orders, excluding clients with debts
$order_query = "
SELECT 
  o.item,
  o.type,
  SUM(o.quantity) AS total_qty,
  SUM(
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
  AND ((p.insurance_id = 62 AND o.insured = 1 OR o.insured = 0) 
       OR (p.insurance_id != 62 AND o.insured = 0))
  AND o.type NOT IN ('debts')";

// Exclude debt clients if any
if (!empty($debt_client_ids)) {
  $order_query .= " AND o.client_id NOT IN ($debt_client_ids)";
}

$order_query .= " GROUP BY o.item, o.type ORDER BY o.type, o.item ASC";
$order_result = mysqli_query($link, $order_query);

// Start HTML output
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

// Initialize counter and total
$i = 0;
$grand_total = 0;

// Output paid debts
foreach ($debt_clients as $client_id => $paid_amount) {
  $i++;
  $grand_total += $paid_amount;
  echo "<tr>
          <td><center>$i</center></td>
          <td><strong>Remboursement-dette</strong></td>
          <td><center>1</center></td>
          <td><center><strong>" . number_format($paid_amount, 2) . "</strong></center></td>
        </tr>";
}

// Output grouped orders (excluding debt clients)
while ($row = mysqli_fetch_assoc($order_result)) {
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

// Final total
echo "<tr bgcolor='#CCCCCC'><th colspan='2'>TOTAL en Caisse</th><td></td><td><strong><center>" . number_format($grand_total, 2) . "</center></strong></td></tr>";

echo "</table>";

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
