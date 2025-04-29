<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Receipt</title>
</head>
<body>
<?php
// Fetch receipt and client details
$receipt = isset($row1['receipt_id']) ? $row1['receipt_id'] : (isset($_GET['receipt_id']) ? $_GET['receipt_id'] : 0);
$client_id = isset($row1['client_id']) ? $row1['client_id'] : '';
$cname = isset($row1['client_name']) ? $row1['client_name'] : '';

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
$totalAmount = 0;

// Fetch orders associated with this receipt using `receipt_id`
$orderQuery = "
    SELECT o.item, o.type, o.quantity, o.unitp, o.date, o.user, r.active
    FROM receipt r
    JOIN orders o ON r.order_id = o.order_id
    WHERE r.receipt_id = ? AND r.unitp > 0
";
$stmt = mysqli_prepare($link, $orderQuery);
mysqli_stmt_bind_param($stmt, 'i', $receipt);
mysqli_stmt_execute($stmt);
$orderResult = mysqli_stmt_get_result($stmt);

if (!$orderResult) {
    die('Could not retrieve order data: ' . mysqli_error($link));
}

if (mysqli_num_rows($orderResult) == 0) {
    echo '<strong style="color:red;">No orders found for this receipt.</strong><br>';
} else {
    // Loop through order results and process each type
    while ($row = mysqli_fetch_array($orderResult, MYSQLI_ASSOC)) {
        $type = $row['type'];
        $item = $row['item'];
        $quantity = $row['quantity'];
        $unitp = $row['unitp'];
        $date = $row['date'];
        $user = $row['user'];
        $active = $row['active'];

        // Determine item details based on type
        if ($type == 'consommable') {
            $producQuery = "SELECT consommables.name_consommable FROM consommables WHERE consommables.id = ? LIMIT 1";
            $stmtProduc = mysqli_prepare($link, $producQuery);
            mysqli_stmt_bind_param($stmtProduc, 's', $item);
            mysqli_stmt_execute($stmtProduc);
            $producResult = mysqli_stmt_get_result($stmtProduc);
            $itemName = mysqli_fetch_assoc($producResult)['name_consommable'] ?? 'Consumable not found';
        } elseif ($type == 'med') {
            $producQuery = "SELECT products.description FROM products WHERE products.prod_id = ? LIMIT 1";
            $stmtProduc = mysqli_prepare($link, $producQuery);
            mysqli_stmt_bind_param($stmtProduc, 's', $item);
            mysqli_stmt_execute($stmtProduc);
            $producResult = mysqli_stmt_get_result($stmtProduc);
            $itemName = mysqli_fetch_assoc($producResult)['description'] ?? 'Product not found';
        } elseif ($type == 'TM' && $item == 'MUSA-TM') {
            $itemName = 'MUSA-TM';
        } elseif ($type == 'TM' && strpos($item, 'TM-') !== false) {
            $itemName = $item;
        } else {
            $itemName = $item;
        }

        // Calculate the item total
        $itemTotal = $quantity * $unitp;
        $totalAmount += $itemTotal;

        // Display item information
        echo htmlspecialchars($itemName) . ' (' . $quantity . ' * ' . number_format($unitp, 0) . ') = ' . number_format($itemTotal, 0) . ' FRW<br>';
    }
}

?>           
<strong>TOTAL: <?php echo number_format($totalAmount, 0); ?> FRW</strong><br />
-------------------------------------<br />
Date: <?php echo $date; ?><br />
-------------------------------------<br />
By: <?php echo $user; ?><br />
</font>
</center>
</body>
</html>
