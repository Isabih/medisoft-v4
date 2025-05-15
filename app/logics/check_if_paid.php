<?php

$showPayerButton = false;

// Step 1: Get insurance name via JOIN with patients and insurance tables
$query = "SELECT i.insurance AS insurance_name FROM patients p 
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
LEFT JOIN insurances i ON ip.insu_id = i.id
WHERE p.patient_id = '$code'  ";
$query .= " AND p.insurance_id = '$insu_id' LIMIT 1";
$result = mysqli_query($link, $query);
$insurance = mysqli_fetch_assoc($result);
$insuranceName = $insurance['insurance_name'] ?? '';

// Step 2: Count orders based on status and insured flag
$orderQuery = "SELECT insured, COUNT(*) AS count FROM orders WHERE client_id = '$code' AND date = '$date' AND status = 'finished' GROUP BY insured";
$orderResult = mysqli_query($link, $orderQuery);

$insuredCount = 0;
$uninsuredCount = 0;

while ($row = mysqli_fetch_assoc($orderResult)) {
  if ($row['insured'] == 1) {
    $insuredCount = $row['count'];
  } elseif ($row['insured'] == 0) {
    $uninsuredCount = $row['count'];
  }
}

// Step 3: Decide to show or hide the button based on logic
if ($insuranceName === 'MUSA') {
  // Show only if all uninsured orders are finished
  if ($uninsuredCount > 0) {
    $showPayerButton = true;
  }
} else {
  // Show if both insured and uninsured orders are finished (or only ones type exists but all finished)
  if (($insuredCount > 0 || $uninsuredCount > 0)) {
    $showPayerButton = true;
  }
}
