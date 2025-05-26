<?php
header('Content-Type: application/json');
require '../link.php';  // adjust path if needed

// Get parameters, with sensible defaults
$client_id = $_GET['client_id'] ?? '';
$from_date = $_GET['from_date'] ?? date('Y-m-d', strtotime('-1 year'));
$to_date   = $_GET['to_date']   ?? date('Y-m-d');

// Prepare and execute the query
$stmt = mysqli_prepare($link, "
    SELECT date_debut, value
      FROM ncds
     WHERE client_id = ?
       AND vitael_id  = 5
       AND date_debut BETWEEN ? AND ?
  ORDER BY date_debut ASC
");
mysqli_stmt_bind_param($stmt, 'sss', $client_id, $from_date, $to_date);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $rTime, $rValue);

$readings = [];
while (mysqli_stmt_fetch($stmt)) {
    $readings[] = [
        'time'  => date('Y-m-d H:i', strtotime($rTime)),
        'value' => (int)$rValue
    ];
}
mysqli_stmt_close($stmt);

// Output JSON
echo json_encode($readings);
exit;
