<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Receipt Document</title>
    <style>
        td {
            padding: 3px;
        }
    </style>
</head>

<body>
    <?php
    $med1 = "SELECT *  FROM address ";
    $retvalmed1 = mysqli_query($link, $med1);
    if (! $retvalmed1) {
        die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
        $ds = $rowmed1['district'];
        $hc = $rowmed1['hc'];
    }
    ?>
    REPUBLIC OF RWANDA <br />
    <img src="img/header.JPG" /><br />
    MINISTRY OF HEALTH<br />
    <?php echo strtoupper($ds); ?> DISTRICT<br />
    <?php echo strtoupper($hc); ?> HC<br />
    <h2> RELEVE DE CAISSE DU <?php echo $date   ?></h2>
    <table style="font-size:13px; border-collapse: collapse;" width="0" border="1" bordercolor="#999999" cellspacing="0" cellpadding="0">
        <tr bgcolor="#CCCCCC">
            <td><strong>No</strong></td>
            <td><strong>CLIENT CODE</strong></td>
            <td><strong>CLIENT NAME</strong></td>
            <td><strong>RECEIPT ID</strong></td>
            <td><strong>INSURANCE</strong></td>
            <td><strong>ITEMS</strong></td>
            <td><strong>TOTAL</strong></td>
        </tr>
        <?php
        ini_set('memory_limit', '5000M');
        ini_set('max_execution_time', 0);
        $i = 0;
        $gtot = 0;
        $products = "SELECT DISTINCT r.receipt_id, r.client_id,i.insurance,p.beneficiary
        FROM receipts r
        JOIN patients p ON r.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE r.receipt_date='$date' AND r.active NOT IN(0,2)";
        $retval = mysqli_query($link, $products);
        if (! $retval) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $i++;
            echo '<tr>';
            echo ' <td>' . $i . '</td>';
            echo ' <td>' . $row['client_id'] . '</td>';
            echo ' <td>' . $row['beneficiary'] . '</td>';
            echo ' <td>' . $row['receipt_id'] . '</td>';
            echo ' <td>';
            echo $row['insurance'];
            echo '  <td>';
            $t = 0;
            $tot = 0;

            // Updated products query with JOIN for receipts and orders
            $products1 = "SELECT o.item, o.type, o.unityp, o.quantity, o.order_id
            FROM orders o
            JOIN receipts r ON r.order_id = o.order_id
            JOIN patients p ON o.client_id = p.patient_id
            WHERE r.receipt_id = " . $row['receipt_id'] . " AND o.unityp > 0 AND r.active NOT IN (0,2) AND r.client_id = " . $row['client_id']. " AND (
            (p.insurance_id = 62 AND o.insured = 1 OR o.insured = 0) OR
            (p.insurance_id !=62 AND o.insured = 0)) AND o.deleted = 0 AND r.deleted = 0";
            $retval1 = mysqli_query($link, $products1);
            if (! $retval1) {
                die('Could not get data: ' . mysqli_error($link));
            }
            while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                $typ = $row1['type'];
                $itm = $row1['item'];
                $oid = $row1['order_id'];

                if ($typ == 'consommable') {
                    $produc = "SELECT consommables.name_consommable, o.quantity, o.unityp 
                        FROM orders o
                        JOIN consommables ON o.item = consommables.id
                        JOIN patients p ON o.client_id = p.patient_id
                        WHERE o.item = '$itm' AND o.order_id = $oid AND (
                        (p.insurance_id = 62 AND o.insured = 1 OR o.insured = 0) OR
                        (p.insurance_id !=62 AND o.insured = 0)) AND o.deleted = 0";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo $rw['name_consommable'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . '=' . $rw['unityp'] * $rw['quantity'] . ')<br>';
                    }
                }
                if ($typ == 'Remboursement') {
                    $produc = "SELECT o.quantity, o.unityp, o.item 
                         FROM orders o
                         WHERE o.item='$itm' AND o.order_id = $oid AND o.deleted = 0";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo $rw['item'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . '=' . $rw['unityp'] * $rw['quantity'] . ')<br>';
                    }
                }

                if ($typ == 'med') {
                    $produc = "SELECT products.description, o.quantity, o.unityp 
                        FROM orders o
                        JOIN products ON o.item = products.prod_id
                        JOIN patients p ON o.client_id = p.patient_id
                        WHERE o.item='$itm' AND o.order_id = $oid AND (
                        (p.insurance_id = 62 AND o.insured = 1 OR o.insured = 0) OR
                        (p.insurance_id !=62 AND o.insured = 0)) AND o.deleted = 0 ";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo $rw['description'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . '=' . $rw['unityp'] * $rw['quantity'] . ')<br>';
                    }
                }

                // if ($typ == 'TM' && $itm == 'TM-MUSA') {
                //     $produc = "SELECT o.item, o.quantity, o.unityp 
                //          FROM orders o
                //          WHERE o.type='TM' AND o.item='TM-MUSA' AND o.order_id = $oid";
                //     $retv = mysqli_query($link, $produc);
                //     if (! $retv) {
                //         die('Could not get data: ' . mysqli_error($link));
                //     }
                //     while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                //         echo $rw['item'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . '=' . $rw['unityp'] * $rw['quantity'] . ')<br>';
                //     }
                // }

                // if ($typ == 'TM' && $itm !== 'TM-MUSA') {
                //     $produc = "SELECT o.item, o.quantity, o.unityp, acts.act 
                //          FROM orders o
                //          JOIN acts ON o.item = acts.act_id
                //          WHERE o.type='TM' AND o.item='$itm' AND o.order_id = $oid";
                //     $retv = mysqli_query($link, $produc);
                //     if (! $retv) {
                //         die('Could not get data: ' . mysqli_error($link));
                //     }
                //     while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                //         echo '#TM-' . $rw['act'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')x10%=' . $rw['unityp'] * $rw['quantity'] . '<br>';
                //     }
                // }

                if ($typ == 'TM' && strpos($itm, 'TM') !== false) {
                    $produc = "SELECT o.item, o.quantity, o.unityp 
                         FROM orders o
                         WHERE o.type IN ('TM-AMB','TM') AND o.item LIKE '%TM-%' AND o.order_id = $oid AND o.deleted = 0";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo '-' . $rw['item'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
                    }
                }

                if ($typ == 'soins' || $typ == 'ambulance' || $typ == 'consultation' || $typ == 'laboratoire' || $typ == 'hospitalisation') {
                    $produc = "SELECT a.act, o.quantity, o.unityp 
                         FROM orders o
                         JOIN acts a ON o.item = a.act_id
                         JOIN patients p ON o.client_id = p.patient_id
                         WHERE o.item='$itm' AND o.order_id = $oid AND (
                        (p.insurance_id =62 AND o.insured = 1 OR o.insured = 0) OR
                        (p.insurance_id !=62 AND o.insured = 0)) AND o.deleted = 0 ";
                    $retv = mysqli_query($link, $produc);
                    if (! $retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo $rw['act'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . '=' . $rw['unityp'] * $rw['quantity'] . ')<br>';
                    }
                }

                $t = $row1['unityp'] * $row1['quantity'];
                $tot += $t;
            }

            $gtot += $tot;
            echo '</td>';
            echo '  <td>' . $tot . '</td>';
            echo ' </tr>';
        }

        function dette($date1) //show cash in dettes
        {
            include(__DIR__ . '/link1.php');
            $gtotal = 0;
            $products = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE  date ='$date1'";
            $retval = mysqli_query($con, $products);
            if (! $retval) {
                die('Could not get data: ' . mysqli_error($con));
            }
            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                $total_dettes = $row['total_dette'];
            }
            $_SESSION['tdette'] = $total_dettes;
            return $total_dettes;
        } //end of show cash in dettes                                                              
        ?>
        <tr bgcolor="#CCCCCC">
            <td colspan="6">Total en Caisse</td>
            <td><?php echo $gtot ?></td>
        </tr>
        <tr>
            <td colspan="6">Dette</td>
            <td><?php echo dette($date) ?? 0 ?> FRW</td>
        </tr>
        <tr bgcolor="#CCCCCC">
            <td colspan="6"><strong>Total</strong> </td>
            <td><strong><?php echo $gtot + dette($date) ?> FRW</strong></td>
        </tr>
    </table>

    <h3>Nom, prenom et Signature du caissiere</h3>
    ............................................................<br />
    ............................................................
    <h3>Nom, prenom et Signature du Comptable</h3>
    ............................................................<br />
    ............................................................
    <h3>Nom, prenom et Signature du Titulaire</h3>
    ............................................................<br />
    ............................................................

</body>

</html>