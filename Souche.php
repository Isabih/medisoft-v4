<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Receipt</title>
</head>
<body>
<?php
// Database connection
$receipt = $row1['receipt_id'];
$client_id = $row1['client_id'];
$cname = $row1['client_name'];

// Fetch district and health center data
$districtQuery = "SELECT * FROM address";
$districtResult = mysqli_query($link, $districtQuery);
if (!$districtResult) {
    die('Could not retrieve district data: ' . mysqli_error($link));
}
while ($districtRow = mysqli_fetch_array($districtResult, MYSQLI_ASSOC)) {
    $ds = $districtRow['district'];
    $hc = $districtRow['hc'];
}
?>
<center>
<font size="-2" face="Tahoma, Geneva, sans-serif">
<?php 
echo '*****<em>COPY</em>*****<br><br>'; 
?>
REPUBLIC OF RWANDA <br />
MINISTRY OF HEALTH<br />
<?php echo strtoupper($ds); ?> DISTRICT<br />
<?php echo strtoupper($hc); ?> HC<br />
-------------------------------------<br />
    RECEIPT #: <?php echo $receipt; ?><br />
-------------------------------------<br />
CLIENT(#:<?php echo $client_id; ?>) <br />
<?php echo $cname; ?><br />

-------------------------------------<br />

<?php
$med = 0;
$tot_not = 0;

// Fetch the products using proper joins between receipts and orders
$productQuery = "
    SELECT r.order_id, o.item AS order_item, o.type AS order_type, o.unityp AS order_unityp
    FROM receipts r
    INNER JOIN orders o ON r.order_id = o.order_id
    WHERE r.receipt_id = ? AND o.unityp > 0
";
$stmt = mysqli_prepare($link, $productQuery);
mysqli_stmt_bind_param($stmt, 'i', $receipt);  // 'i' is for integer type
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    die('Could not retrieve product data: ' . mysqli_error($link));
}

while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
    $type = $row['order_type']; // Fetching 'type' from orders table
    $item = $row['order_item'];  // Fetching 'item' from orders table
    $order_unityp = $row['order_unityp'];  // Fetching 'unityp' from orders table
    $oid = $row['order_id'];  // Using order_id for reference

    // Handle 'consommable' type
    if ($type == 'consommable') {
        $consommableQuery = "
            SELECT c.name_consommable, c.qtty, c.unit_price
            FROM receipts r
            INNER JOIN consommables c ON r.item = c.id
            WHERE r.item = ? AND r.receipt_id = ? AND r.active = ?
        ";
        $stmtConsommable = mysqli_prepare($link, $consommableQuery);
        mysqli_stmt_bind_param($stmtConsommable, 'sii', $item, $receipt, $oid);  // 's' for string, 'i' for integer
        mysqli_stmt_execute($stmtConsommable);
        $consommableResult = mysqli_stmt_get_result($stmtConsommable);
        while ($rw = mysqli_fetch_array($consommableResult, MYSQLI_ASSOC)) {
            echo $rw['name_consommable'] . ' (' . $rw['qtty'] . ' * ' . $rw['unit_price'] . ') = ' . $rw['unit_price'] * $rw['qtty'] . '<br>';
        }
    }

    // Handle 'med' type
    if ($type == 'med') {
        $medQuery = "
            SELECT p.description, p.qtty, p.unit_price
            FROM receipts r
            INNER JOIN products p ON r.item = p.prod_id
            WHERE r.item = ? AND r.receipt_id = ? AND r.active = ?
        ";
        $stmtMed = mysqli_prepare($link, $medQuery);
        mysqli_stmt_bind_param($stmtMed, 'sii', $item, $receipt, $oid);
        mysqli_stmt_execute($stmtMed);
        $medResult = mysqli_stmt_get_result($stmtMed);
        while ($rw = mysqli_fetch_array($medResult, MYSQLI_ASSOC)) {
            echo $rw['description'] . ' (' . $rw['qtty'] . ' * ' . $rw['unit_price'] . ') = ' . $rw['unit_price'] * $rw['qtty'] . '<br>';
        }
    }

    // Handle 'TM' type (specific item 'MUSA-TM')
    if ($type == 'TM' && $item == 'MUSA-TM') {
        $tmQuery = "
            SELECT r.item, r.qtty, r.unitp
            FROM receipts r
            WHERE r.type = 'TM' AND r.item = 'MUSA-TM' AND r.receipt_id = ? AND r.active = ?
        ";
        $stmtTM = mysqli_prepare($link, $tmQuery);
        mysqli_stmt_bind_param($stmtTM, 'ii', $receipt, $oid);
        mysqli_stmt_execute($stmtTM);
        $tmResult = mysqli_stmt_get_result($stmtTM);
        while ($rw = mysqli_fetch_array($tmResult, MYSQLI_ASSOC)) {
            echo $rw['item'] . ' (' . $rw['qtty'] . ' * ' . $rw['unitp'] . ') = ' . $rw['unitp'] * $rw['qtty'] . '<br>';
        }
    }

    // Handle other 'TM' types
    if ($type == 'TM' && $item !== 'MUSA-TM') {
        $actsQuery = "
            SELECT a.act, r.qtty, r.unitp
            FROM receipts r
            INNER JOIN acts a ON r.item = a.act_id
            WHERE r.type = 'TM' AND r.item = ? AND r.receipt_id = ? AND r.active = ?
        ";
        $stmtActs = mysqli_prepare($link, $actsQuery);
        mysqli_stmt_bind_param($stmtActs, 'sii', $item, $receipt, $oid);
        mysqli_stmt_execute($stmtActs);
        $actsResult = mysqli_stmt_get_result($stmtActs);
        while ($rw = mysqli_fetch_array($actsResult, MYSQLI_ASSOC)) {
            echo 'TM-' . $rw['act'] . ' (' . $rw['qtty'] . ' * ' . $rw['unitp'] . ') = ' . $rw['unitp'] * $rw['qtty'] . '<br>';
        }
    }

    // Handle 'TM' types with pattern matching
    if ($type == 'TM' && strpos($item, 'TM') !== false) {
        $tmPatternQuery = "
            SELECT r.item, r.qtty, r.unitp
            FROM receipts r
            WHERE r.type = 'TM' AND r.item LIKE '%TM-%' AND r.receipt_id = ? AND r.active = ?
        ";
        $stmtTMPattern = mysqli_prepare($link, $tmPatternQuery);
        mysqli_stmt_bind_param($stmtTMPattern, 'ii', $receipt, $oid);
        mysqli_stmt_execute($stmtTMPattern);
        $tmPatternResult = mysqli_stmt_get_result($stmtTMPattern);
        while ($rw = mysqli_fetch_array($tmPatternResult, MYSQLI_ASSOC)) {
            echo $rw['item'] . ' (' . $rw['qtty'] . ' * ' . $rw['unitp'] . ') = ' . $rw['unitp'] * $rw['qtty'] . '<br>';
        }
    }

    // Handle 'soins', 'ambulance', 'consultation', 'laboratoire', and 'hospitalisation'
    if (in_array($type, ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'])) {
        $actsOtherQuery = "
            SELECT a.act, r.qtty, r.unitp
            FROM receipts r
            INNER JOIN acts a ON r.item = a.act_id
            WHERE r.item = ? AND r.receipt_id = ? AND r.active = ?
        ";
        $stmtActsOther = mysqli_prepare($link, $actsOtherQuery);
        mysqli_stmt_bind_param($stmtActsOther, 'sii', $item, $receipt, $oid);
        mysqli_stmt_execute($stmtActsOther);
        $actsOtherResult = mysqli_stmt_get_result($stmtActsOther);
        while ($rw = mysqli_fetch_array($actsOtherResult, MYSQLI_ASSOC)) {
            echo $rw['act'] . ' (' . $rw['qtty'] . ' * ' . $rw['unitp'] . ') = ' . $rw['unitp'] * $rw['qtty'] . '<br>';
        }
    }

    // Total calculation
    $tot = $row['qtty'] * $order_unityp;  // Using unityp from orders table for the price
    $med += $tot;
    $date = $row['date'];
    $user = $row['user'];
}
?>           
<strong>TOTAL: <?php 
echo $med + $tot_not;  
$bt = $med + $tot_not;
$bigt += $bt;  
?> FRW</strong><br />
-------------------------------------<br />
Date: <?php  echo $date; ?><br />
-------------------------------------<br />
By:<?php  echo $user; ?><br />
</font>
</center>
</body>
</html>
