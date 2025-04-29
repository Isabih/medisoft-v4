<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Receipt</title>
</head>
<body>
<?php
// Establish database connection and fetch receipt data
$receipt = isset($row1['receipt_id']) ? $row1['receipt_id'] : (isset($_GET['receipt_id']) ? $_GET['receipt_id'] : 0);
$client_id = isset($row1['client_id']) ? $row1['client_id'] : '';
$cname = isset($row1['client_name']) ? $row1['client_name'] : '';

// If client details aren't available, fetch them from the database
if (empty($client_id) || empty($cname)) {
    $clientQuery = "
        SELECT c.client_id, c.name AS client_name
        FROM clients c
        JOIN receipts r ON c.client_id = r.client_id
        WHERE r.receipt_id = ?
    ";
    $stmtClient = mysqli_prepare($link, $clientQuery);
    mysqli_stmt_bind_param($stmtClient, 'i', $receipt);
    mysqli_stmt_execute($stmtClient);
    $clientResult = mysqli_stmt_get_result($stmtClient);
    
    if ($clientRow = mysqli_fetch_array($clientResult, MYSQLI_ASSOC)) {
        $client_id = $clientRow['client_id'];
        $cname = $clientRow['client_name'];
    }
    mysqli_stmt_close($stmtClient);
}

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

// Fetch order_id associated with the receipt
$orderQuery = "
    SELECT order_id
    FROM receipts
    WHERE receipt_id = ?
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
    // Fetch order details using order_id
    while ($orderRow = mysqli_fetch_array($orderResult, MYSQLI_ASSOC)) {
        $order_id = $orderRow['order_id'];

        // Now retrieve the order details using order_id
        $detailsQuery = "
            SELECT o.item, o.type, o.quantity, o.unityp, o.date, o.user
            FROM orders o
            WHERE o.order_id = ?
        ";

        $stmtDetails = mysqli_prepare($link, $detailsQuery);
        mysqli_stmt_bind_param($stmtDetails, 'i', $order_id);
        mysqli_stmt_execute($stmtDetails);
        $detailsResult = mysqli_stmt_get_result($stmtDetails);

        if (!$detailsResult) {
            die('Could not retrieve order details: ' . mysqli_error($link));
        }

        while ($row = mysqli_fetch_array($detailsResult, MYSQLI_ASSOC)) {
            $type = $row['type'];
            $item = $row['item'];
            $quantity = $row['quantity'];
            $unityp = $row['unityp'];
            $date = $row['date'];
            $user = $row['user'];
            
            $itemName = '';
            $itemPrice = $unityp;

            // Determine item name based on type
            if ($type == 'med') {
                $item_id = is_numeric($item) ? intval($item) : $item;
                $prodQuery = "SELECT description FROM products WHERE prod_id = ?";
                $stmtProd = mysqli_prepare($link, $prodQuery);
                mysqli_stmt_bind_param($stmtProd, 's', $item_id);
                mysqli_stmt_execute($stmtProd);
                $prodResult = mysqli_stmt_get_result($stmtProd);
                
                if ($prodRow = mysqli_fetch_array($prodResult, MYSQLI_ASSOC)) {
                    $itemName = $prodRow['description'];
                } else {
                    $itemName = "Product #" . $item . " (not found)";
                }
                mysqli_stmt_close($stmtProd);
            } elseif ($type == 'consommable') {
                $item_id = is_numeric($item) ? intval($item) : $item;
                $consQuery = "SELECT name_consommable FROM consommables WHERE id = ?";
                $stmtCons = mysqli_prepare($link, $consQuery);
                mysqli_stmt_bind_param($stmtCons, 's', $item_id);
                mysqli_stmt_execute($stmtCons);
                $consResult = mysqli_stmt_get_result($stmtCons);
                
                if ($consRow = mysqli_fetch_array($consResult, MYSQLI_ASSOC)) {
                    $itemName = $consRow['name_consommable'];
                } else {
                    $itemName = "Consumable #" . $item . " (not found)";
                }
                mysqli_stmt_close($stmtCons);
            } else {
                $itemName = $item;
            }

            // Calculate item total
            $itemTotal = $quantity * $itemPrice;
            $totalAmount += $itemTotal;

            // Display item information
            echo htmlspecialchars($itemName) . ' (' . $quantity . ' * ' . number_format($itemPrice, 0) . ') = ' . number_format($itemTotal, 0) . ' FRW<br>';
        }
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
