<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
</head>

<body>
    <?php
    $receipt = $row['receipt_id'];
    $products3 = "SELECT * FROM receipts WHERE receipt_id=$receipt ";
    $retval3 = mysqli_query($link, $products3);
    if (!$retval3) {
        die('Could not get data: ' . mysqli_error($link));
    }
    while ($row3 = mysqli_fetch_array($retval3, MYSQLI_ASSOC)) {
        $receipt = $row3['receipt_id'];
        $client_id = $row3['client_id'];
        $cname = $row3['client_name'];
    }
    ?>
    <font size="-1" face="Tahoma, Geneva, sans-serif">
        <td> <?php echo $cname; ?></td>
        <td> <?php echo $client_id; ?></td>
        <td> <?php echo $receipt; ?></td>
        <td>
            <?php
            $med = 0;
            $tot_not = 0;
            $products2 = "SELECT item,unitp,qtty,type,insurance,receipt.user,receipt.date,receipt.active FROM receipts,patients WHERE receipts.client_id=patients.client_id AND receipts.receipt_id=$receipt ";
            $retval2 = mysqli_query($link, $products2);
            if (!$retval2) {
                die('Could not get data: ' . mysqli_error($link));
            }
            while ($row2 = mysqli_fetch_array($retval2, MYSQLI_ASSOC)) {
                $type = $row2['type'];
                $item = $row2['item'];
                $insu = $row2['insurance'];
                $oid = $row2['active'];

                if ($type == 'consommable') {
                    $produc = "SELECT consommables.name_consommable, receipts.qtty, receipts.unitp FROM receipts,consommables WHERE receipts.item=consommables.id AND receipts.item='$item' AND receipts.receipt_id=$receipt AND receipts.active=$oid ";
                    $retv = mysqli_query($link, $produc);
                    if (!$retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo '' . $rw['name_consommable'] . '(' . $rw['qtty'] . '*' . $rw['unitp'] . ')=' . $rw['unitp'] * $rw['qtty'] . '<br>';
                    }
                }


                if ($type == 'med') {
                    $produc = "SELECT products.description, receipt.qtty, receipt.unitp FROM receipt,products WHERE receipt.item=products.prod_id AND receipt.item='$item' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
                    $retv = mysqli_query($link, $produc);
                    if (!$retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        echo '' . $rw['description'] . '(' . $rw['qtty'] . '*' . $rw['unitp'] . ')=' . $rw['unitp'] * $rw['qtty'] . '<br>';
                    }
                }


                if ($type == 'TM') {
                    $produc = "SELECT receipt.item, receipt.qtty, receipt.unitp FROM receipt WHERE receipt.type='TM' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
                    $retv = mysqli_query($link, $produc);
                    if (!$retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        if ($item == 'MUSA-TM')
                            echo '' . $rw['item'] . '(' . $rw['qtty'] . '*' . $rw['unitp'] . ')=' . $rw['unitp'] * $rw['qtty'] . '<br>';
                        elseif ($insu !== 'MUSA')
                            echo 'TM-' . $insu . '(' . $rw['qtty'] . '*' . $rw['unitp'] . ')=' . $rw['unitp'] * $rw['qtty'] . '<br>';
                        else
                            echo 'TM-Ambulance(' . $rw['qtty'] . '*' . $rw['unitp'] . ')=' . $rw['unitp'] * $rw['qtty'] . '<br>';
                    }
                }


                if ($type == 'soins' || $type == 'ambulance' || $type == 'consultation' || $type == 'laboratoire' || $type == 'hospitalisation') {
                    $produc = "SELECT acts.act,receipt.qtty,receipt.unitp FROM receipt,acts WHERE receipt.item=acts.act_id AND receipt.item='$item' AND receipt.receipt_id=$receipt AND receipt.active=$oid";
                    $retv = mysqli_query($link, $produc);
                    if (!$retv) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                        if ($item == 10 || $item == 11 || $item == 12 || $item == 113 || $item == 114 || $item == 115 || $item == 110 || $item == 111 || $item == 112 || $item == 127 || $item == 125 || $item == 124 || $item == 126 || $item == 133 || $item == 130 || $item == 131 || $item == 132) {
                        } else {
                            echo '' . $rw['act'] . '(' . $rw['qtty'] . '*' . $rw['unitp'] . ')=' . $rw['unitp'] * $rw['qtty'] . '<br>';
                        }
                    }
                }

                if ($type == 'ambulance' && $insu == 'MUSA') {
                    $tot = ($row2['qtty'] * $row2['unitp']) / 10;
                } else {
                    $tot = $row2['qtty'] * $row2['unitp'];
                }
                $med += $tot;
                $date = $row2['date'];
                $user = $row2['user'];
            }
            ?>
        </td>
        <td>
            <strong>
                <?php
                $bt = $med + $tot_not;
                echo $bt;
                ?>
            </strong>
        </td>
        <td><?php echo $date; ?></td>
        <td><?php echo $user; ?></td>
        <?php
        $bigt += $bt;
        ?>
    </font>
</body>

</html>