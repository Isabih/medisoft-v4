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
$med1 = "SELECT * FROM address ";
$retvalmed1 = mysqli_query($link, $med1);
if (!$retvalmed1) {
    die('Could not get data: ' . mysqli_error($link));
}
while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
    $ds = $rowmed1['district'];
    $hc = $rowmed1['hc'];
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
<?php  echo $cname; ?><br />

-------------------------------------<br />

<?php
$med = 0;
$tot_not = 0;

// Fetch products from the receipts table by joining with the orders table
$products = "
    SELECT r.item, r.type, r.qtty, r.unitp, o.item AS order_item, o.type AS order_type
    FROM receipts r
    JOIN orders o ON r.order_id = o.order_id  // Using order_id to join with orders table
    WHERE r.receipt_id = $receipt AND r.unitp > 0
";
$retval = mysqli_query($link, $products);
if (!$retval) {
    die('Could not get data: ' . mysqli_error($link));
}

while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $type = $row['type'];
    $item = $row['order_item'];  // Correctly fetching item from orders table
    $oid = $row['active'];

    if ($type == 'consommable') {
        // Fetch data from consommables table for type 'consommable'
        $produc = "
            SELECT c.name_consommable, r.qtty, r.unitp
            FROM receipts r
            JOIN consommables c ON r.item = c.id
            WHERE r.item = '$item' AND r.receipt_id = $receipt AND r.active = $oid
        ";
        $retv = mysqli_query($link, $produc);
        if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo $rw['name_consommable'] . ' (' . $rw['qtty'] . ' * ' . $rw['unitp'] . ') = ' . $rw['unitp'] * $rw['qtty'] . '<br>';
        }
    }

    if ($type == 'med') {
        // Fetch data from products table for type 'med'
        $produc = "
            SELECT p.description, r.qtty, r.unitp
            FROM receipts r
            JOIN products p ON r.item = p.prod_id
            WHERE r.item = '$item' AND r.receipt_id = $receipt AND r.active = $oid
        ";
        $retv = mysqli_query($link, $produc);
        if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo $rw['description'] . ' (' . $rw['qtty'] . ' * ' . $rw['unitp'] . ') = ' . $rw['unitp'] * $rw['qtty'] . '<br>';
        }
    }

    if ($type == 'TM' && $item == 'MUSA-TM') {
        // Display TM-MUSA item without joining other tables
        $produc = "
            SELECT r.item, r.qtty, r.unitp
            FROM receipts r
            WHERE r.type = 'TM' AND r.item = 'MUSA-TM' AND r.receipt_id = $receipt AND r.active = $oid
        ";
        $retv = mysqli_query($link, $produc);
        if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo $rw['item'] . ' (' . $rw['qtty'] . ' * ' . $rw['unitp'] . ') = ' . $rw['unitp'] * $rw['qtty'] . '<br>';
        }
    }

    if ($type == 'TM' && $item !== 'MUSA-TM') {
        // Fetch data from acts table for other TM items
        $produc = "
            SELECT a.act, r.qtty, r.unitp
            FROM receipts r
            JOIN acts a ON r.item = a.act_id
            WHERE r.type = 'TM' AND r.item = '$item' AND r.receipt_id = $receipt AND r.active = $oid
        ";
        $retv = mysqli_query($link, $produc);
        if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo 'TM-' . $rw['act'] . ' (' . $rw['qtty'] . ' * ' . $rw['unitp'] . ') = ' . $rw['unitp'] * $rw['qtty'] . '<br>';
        }
    }

    if ($type == 'TM' && strpos($item, 'TM') !== false) {
        // Fetch all TM items that match the 'TM-%' pattern
        $produc = "
            SELECT r.item, r.qtty, r.unitp
            FROM receipts r
            WHERE r.type = 'TM' AND r.item LIKE '%TM-%' AND r.receipt_id = $receipt AND r.active = $oid
        ";
        $retv = mysqli_query($link, $produc);
        if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo $rw['item'] . ' (' . $rw['qtty'] . ' * ' . $rw['unitp'] . ') = ' . $rw['unitp'] * $rw['qtty'] . '<br>';
        }
    }

    if ($type == 'soins' || $type == 'ambulance' || $type == 'consultation' || $type == 'laboratoire' || $type == 'hospitalisation') {
        // Fetch data from acts table for other types
        $produc = "
            SELECT a.act, r.qtty, r.unitp
            FROM receipts r
            JOIN acts a ON r.item = a.act_id
            WHERE r.item = '$item' AND r.receipt_id = $receipt AND r.active = $oid
        ";
        $retv = mysqli_query($link, $produc);
        if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo $rw['act'] . ' (' . $rw['qtty'] . ' * ' . $rw['unitp'] . ') = ' . $rw['unitp'] * $rw['qtty'] . '<br>';
        }
    }

    // Calculate total cost
    $tot = $row['qtty'] * $row['unitp'];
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
