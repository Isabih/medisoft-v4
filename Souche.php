<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Receipt Document</title>
</head>

<body>
    <?php
    $receipt = $row1['receipt_id'];
    $client_id = $row1['client_id'];
    $cname = $row1['client_name'];

    $med1 = "SELECT * FROM address ";
    $retvalmed1 = mysqli_query($link, $med1);
    if (! $retvalmed1) {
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
            <?php echo $cname; ?><br />
            -------------------------------------<br />
            <?php
            $med = 0;
            $tot_not = 0;

            // Retrieve receipt and orders data
            $products = "SELECT r.receipt_id, r.client_id, r.order_id, r.receipt_date, 
r.active, o.item, o.type, o.unityp , o.quantity,o.user, u.fullname
             FROM receipts r
             LEFT JOIN orders o ON r.order_id = o.order_id
                LEFT JOIN users u ON o.user = u.id
             WHERE r.receipt_id = $receipt AND r.active = 1 AND o.item IS NOT NULL";
            $retval = mysqli_query($link, $products);
            if (! $retval) {
                die('Could not get data: ' . mysqli_error($link));
            }
            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                $type = $row['type'];
                $item = $row['item'];
                $oid = $row['active'];

                // Check type and fetch relevant product details
                if ($type == 'consommable') {
                    $produc = "SELECT consommables.name_consommable, o.quantity, o.unityp 
                   FROM orders o
                   JOIN consommables ON o.item = consommables.id
                   WHERE o.item = '$item' AND o.order_id = {$row['order_id']}";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo $rw['name_consommable'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
                    }
                }

                if ($type == 'med') {
                    $produc = "SELECT products.description, o.quantity, o.unityp 
                   FROM orders o
                   JOIN products ON o.item = products.prod_id
                   WHERE o.item = '$item' AND o.order_id = {$row['order_id']}";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo $rw['description'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
                    }
                }

                if ($type == 'TM' && $item == 'MUSA-TM') {
                    $produc = "SELECT o.item, o.quantity, o.unityp
                   FROM orders o
                   WHERE o.type = 'TM' AND o.item = 'MUSA-TM' AND o.order_id = {$row['order_id']}";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo $rw['item'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
                    }
                }

                if ($type == 'TM' && $item != 'MUSA-TM') {
                    $produc = "SELECT o.item, o.quantity, o.unityp, acts.act 
                   FROM orders o
                   JOIN acts ON o.item = acts.act_id
                   WHERE o.type = 'TM' AND o.item = '$item' AND o.order_id = {$row['order_id']}";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo 'TM-' . $rw['act'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
                    }
                }

                if ($type == 'TM' && strpos($item, 'TM') !== false) {
                    $produc = "SELECT o.item, o.quantity, o.unityp
                   FROM orders o
                   WHERE o.type = 'TM' AND o.item LIKE '%TM-%' AND o.order_id = {$row['order_id']}";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo $rw['item'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
                    }
                }

                if ($type == 'soins' || $type == 'ambulance' || $type == 'consultation' || $type == 'laboratoire' || $type == 'hospitalisation') {
                    $produc = "SELECT acts.act, o.quantity, o.unityp 
                   FROM orders o
                   JOIN acts ON o.item = acts.act_id
                   WHERE o.item = '$item' AND o.order_id = {$row['order_id']}";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo $rw['act'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
                    }
                }

                $tot = $row['quantity'] * $row['unityp'];
                $med += $tot;
                $date = $row['receipt_date'];
                $user = $row['fullname'];
            }
            ?>
            <strong>TOTAL: <?php
                            echo $med + $tot_not;
                            $bt = $med + $tot_not;
                            $bigt += $bt;
                            ?> FRW</strong><br />
            -------------------------------------<br />
            Date: <?php echo $date; ?><br />
            -------------------------------------<br />
            By:<?php echo $user; ?><br />
        </font>
    </center>
</body>

</html>