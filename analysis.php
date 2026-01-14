<?php
/**
 * analysis.php - Updated version
 * Now includes Category 2 & 3 patients with insured services
 * Maintains consistency with payment status shown in new_service.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}

ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0);
include(__DIR__ . '/link.php');

// Use the updated model if available
if (file_exists(__DIR__ . '/app/models/PaymentStatusModel.php')) {
    require_once __DIR__ . '/app/models/PaymentStatusModel.php';
    require_once __DIR__ . '/link2.php';
    
    $db_obj = new Database();
    $conn = $db_obj->connect();
    $model = new PaymentStatusModel($conn);
    $use_new_model = true;
} else {
    $use_new_model = false;
}

$p1 = $_GET['p1'] ?? date('Y-m-d');
$p2 = $_GET['p2'] ?? date('Y-m-d');

// Helper function to get item name (keep existing function)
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

// Use new model if available
if ($use_new_model) {
    $analysis_data = $model->getAnalysisData($p1, $p2);
    $debt_data = $analysis_data['debts'];
    $order_data = $analysis_data['orders'];
} else {
    // Fallback to original logic with improvements
    
    // Step 1: Get dettes2 paid totals by client
    $debt_data = [];
    $debt_query = "SELECT client_id, SUM(paid) AS paid_total FROM dettes2 
                   WHERE date BETWEEN '$p1' AND '$p2' 
                   GROUP BY client_id";
    $debt_result = mysqli_query($link, $debt_query);
    while ($row = mysqli_fetch_assoc($debt_result)) {
      $debt_data[] = [
          'client_id' => $row['client_id'],
          'paid_total' => $row['paid_total']
      ];
    }

    // Build exclusion list
    $debt_client_ids = array_column($debt_data, 'client_id');
    $debt_exclusion = "";
    if (!empty($debt_client_ids)) {
      $debt_ids_str = implode(",", array_map('intval', $debt_client_ids));
      $debt_exclusion = "AND o.client_id NOT IN ($debt_ids_str)";
    }

    // Step 2: Query grouped orders - UPDATED LOGIC
    $order_query = "
    SELECT 
      o.item,
      o.type,
      o.insured,
      ip.category,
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
      
      -- CRITICAL UPDATE: Include Category 2 & 3 with insured services
      AND (
        -- Category 1: Only non-insured services (cash only)
        (ip.category = 1 AND o.insured = 0)
        OR
        -- Category 2 & 3: ALL services (both insured and non-insured)
        (ip.category IN (2, 3))
        OR
        -- MUSA insurance special handling
        (p.insurance_id = 62 AND (o.insured = 1 OR o.insured = 0))
        OR
        -- Patients without category: only non-insured services
        (ip.category IS NULL AND o.insured = 0)
      )
      AND o.type NOT IN ('debts')
      $debt_exclusion
      
    GROUP BY o.item, o.type 
    ORDER BY o.type, o.item ASC";
    
    $order_result = mysqli_query($link, $order_query);
    
    $order_data = [];
    while ($row = mysqli_fetch_assoc($order_result)) {
        $order_data[] = $row;
    }
}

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

// Output debt payments
foreach ($debt_data as $debt) {
  $i++;
  $paid_amount = $debt['paid_total'] ?? 0;
  $grand_total += $paid_amount;
  echo "<tr>
          <td><center>$i</center></td>
          <td><strong>Remboursement-dette</strong></td>
          <td><center>1</center></td>
          <td><center><strong>" . number_format($paid_amount, 2) . "</strong></center></td>
        </tr>";
}

// Output grouped orders
foreach ($order_data as $row) {
  $i++;
  $item_name = get_item_name($link, $row['item'], $row['type']);
  $qty = round($row['total_qty']);
  $cost = round($row['total_cost'], 2);
  $grand_total += $cost;

  // Add indicator for insured vs cash
  $indicator = "";
  if (isset($row['category'])) {
      if ($row['category'] == 2 || $row['category'] == 3) {
          $indicator = $row['insured'] == 1 ? " (Assurance)" : " (Cash)";
      }
  }

  echo "<tr>
          <td><center>$i</center></td>
          <td>$item_name$indicator</td>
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

// Add debug information (remove in production)
if (isset($_GET['debug']) && $_GET['debug'] == 1) {
    echo "<div style='margin-top: 20px; padding: 10px; background: #f0f0f0; border: 1px solid #ccc;'>";
    echo "<h4>Debug Information</h4>";
    echo "<p><strong>Date Range:</strong> $p1 to $p2</p>";
    echo "<p><strong>Total Items:</strong> $i</p>";
    echo "<p><strong>Debt Payments:</strong> " . count($debt_data) . "</p>";
    echo "<p><strong>Order Items:</strong> " . count($order_data) . "</p>";
    echo "<p><strong>Grand Total:</strong> " . number_format($grand_total, 2) . "</p>";
    echo "<p><strong>Using New Model:</strong> " . ($use_new_model ? 'Yes' : 'No') . "</p>";
    echo "</div>";
}
?>