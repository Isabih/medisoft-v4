<!DOCTYPE html
    PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>.::MEDICAMENTS</title>
    <?php
    error_reporting(E_ERROR | E_PARSE);
    session_start();
    if (!$_SESSION['name']) {
        header("Location: login.php");
        exit;
    }
    $name = $_SESSION['name'];
    ?>
    <?php
    include('../../link.php');
    ?>
    <style>
    .coment:hover {
        box-shadow: 0px 0px 10px 0px #000;
        background-color: #C5E2E2;
    }

    .button {
        border: hidden;
        display: inline-block;
        border-radius: 4px;
        background-color: #069;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        padding: 7px;
        width: auto;
        transition: all 0.5s;
        cursor: pointer;
        margin: 2px;
    }

    .button span {
        cursor: pointer;
        display: inline-block;
        position: relative;
        transition: 0.5s;
    }

    .button span:after {
        content: '»';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px;
        transition: 0.5s;
    }

    .button:hover span {
        padding-right: 25px;
    }

    .button:hover span:after {
        opacity: 1;
        right: 0;
    }

    input,
    select {
        border: 1px solid #069;
        height: 22px;
        padding-left: 30px;
        font-size: 16px;
    }
    </style>
</head>

<body bgcolor="">
    <?php
    if (isset($_POST['receipt'])) {
        $receipt = $_POST['receipt'];
        $i = 1;
        $tm = 0;
        $products = "SELECT * FROM receipt WHERE receipt_id = $receipt LIMIT 1 ";
        $retval = mysqli_query($link, $products);
        if (! $retval) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $id = $row['client_id'];
            $date = $row['date'];
            $cname = $row['client_name'];
            $name = $_SESSION['name'];
            $tm2 = mb_substr($row['item'], 0, 2);
            if ($tm2 == 'TM') {
                if ($tm == 0)
                    $tm = $row['unitp'];
            }
            echo '<strong>Name:</strong>' . $row['client_name'] . '<br>';
            echo '<strong>Date:</strong>' . $row['date'] . '<br>';
            echo '<strong>Receipt#:</strong>' . $row['receipt_id'] . '<br>';
        }
    }
    ?>
    <br />
    <?php
    if (isset($_POST['receipt'])) {
        echo ' <table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
		<tr bgcolor="#D7D7D7">
		  <td><strong>NO.</strong></td>
		  <td><strong>Item description</strong></td>
		  <td><strong>Qtty</strong></td>
		  <td><strong>U. Price</strong></td>
		  <td><strong>Total</strong></td>
		</tr>';
        $receipt = $_POST['receipt'];
        $gt = 0;
        $i = 1;
        $active = 1;
        $products = "SELECT * 
        FROM receipts WHERE receipt_id =$receipt";
        $retval = mysqli_query($link, $products);
        if (! $retval) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $itm = $row['item'];
            $typ = $row['type'];
            $oid = $row['active'];
            if ($typ == 'consommable') {
                $produc = "SELECT c.name_consommable, r.qtty, r.unitp 
                FROM orders o
                LEFT JOIN receipts r ON o.order_id = r.order_id
                LEFT JOIN consommables c ON o.item = c.id
                WHERE r.item=c.id AND r.item='$itm' AND r.receipt_id=$receipt AND r.active=$oid ";
                $retv = mysqli_query($link, $produc);
                if (! $retv) {
                    die('Could not get data: ' . mysqli_error($link));
                }
                while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    echo '<tr><td>' . $i++ . '</td><td>' . $rw['name_consommable'] . '</td><td>' . $rw['qtty'] . '</td><td>' . $rw['unitp'] . '</td><td>' . $rw['qtty'] * $rw['unitp'] . '</td>';
                }
            }



            if ($typ == 'med') {
                $produc = "SELECT pr.description, r.qtty, r.unitp FROM receipt,products WHERE r.item=products.prod_id AND receipt.item='$itm' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
                $retv = mysqli_query($link, $produc);
                if (! $retv) {
                    die('Could not get data: ' . mysqli_error($link));
                }
                while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    echo '<tr><td>' . $i++ . '</td><td>' . $rw['description'] . '</td><td>' . $rw['qtty'] . '</td><td>' . $rw['unitp'] . '</td><td>' . $rw['qtty'] * $rw['unitp'] . '</td>';
                }
            }



            if ($typ == 'TM') {
                $produc = "SELECT receipt.item, receipt.qtty, receipt.unitp FROM receipt WHERE receipt.type='TM' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
                $retv = mysqli_query($link, $produc);
                if (! $retv) {
                    die('Could not get data: ' . mysqli_error($link));
                }
                while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    $itmz = $rw['item'];
                    if ($itmz == 'MUSA-TM') {
                        echo '<tr><td>' . $i++ . '</td><td>' . $rw['item'] . '</td><td>' . $rw['qtty'] . '</td><td>' . $rw['unitp'] . '</td><td>' . $rw['qtty'] * $rw['unitp'] . '</td>';
                    } else {
                        echo '<tr><td>' . $i++ . '</td><td>TM-Ambulance</td><td>' . $rw['qtty'] . '</td><td>' . $rw['unitp'] . '</td><td>' . $rw['qtty'] * $rw['unitp'] . '</td>';
                    }
                }
            }



            if ($typ == 'soins' || $typ == 'ambulance' || $typ == 'consultation' || $typ == 'laboratoire' || $typ == 'hospitalisation') {
                $produc = "SELECT acts.act,receipt.qtty,receipt.unitp FROM receipt,acts WHERE receipt.item=acts.act_id AND receipt.item='$itm' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
                $retv = mysqli_query($link, $produc);
                if (! $retv) {
                    die('Could not get data: ' . mysqli_error($link));
                }
                while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    if ($itm == 10 || $itm == 11 || $itm == 12 || $itm == 113 || $itm == 114 || $itm == 115 || $itm == 110 || $itm == 111 || $itm == 112 || $itm == 127 || $itm == 125 || $itm == 124 || $itm == 126 || $itm == 133 || $itm == 130 || $itm == 131 || $itm == 132) {
                    } else {
                        echo '<tr><td>' . $i++ . '</td><td>' . $rw['act'] . '</td><td>' . $rw['qtty'] . '</td><td>' . $rw['unitp'] . '</td><td>' . $rw['qtty'] * $rw['unitp'] . '</td>';
                    }
                }
            }
            if ($row['active'] == 0)
                $reason = $row['why'];
            $tot = $row['qtty'] * $row['unitp'];
            $gt += $tot;
        }
    }
    ?>
    <br />
    <?php
    if (isset($_POST['receipt'])) :
        $receipt = $_POST['receipt'];
        $i = 1;
        $gt = 0;
    ?>
    <table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
        <tr bgcolor="#D7D7D7">
            <td><strong>NO.</strong></td>
            <td><strong>Item description</strong></td>
            <td><strong>Quantity</strong></td>
            <td><strong>U. Price</strong></td>
            <td><strong>Total</strong></td>
        </tr>
        <?php

        $products = "SELECT o.item AS item_code, o.unityp, o.quantity, o.type, r.active,co.name_consommable, pr.description, a.act
		FROM orders o
		INNER JOIN receipts r ON o.order_id = r.order_id
		INNER JOIN patients p ON o.client_id = p.patient_id
		INNER JOIN insurances i ON i.id = p.insurance_id
		INNER JOIN users u ON u.id = o.user
		LEFT JOIN consommables co ON co.id = o.item AND o.type = 'consommable'
		LEFT JOIN products pr ON pr.prod_id = o.item AND o.type = 'med'
		LEFT JOIN acts a ON a.act_id = o.item AND o.type IN ('soins','ambulance','consultation','laboratoire','hospitalisation')
		WHERE r.receipt_id = $receipt AND o.deleted = 0";

        $retval = mysqli_query($link, $products);

        if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
        }

        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $desc = '';
            $qty = $row['quantity'];
            $unit = $row['unityp'];
            $typ = $row['type'];
            $itmz = $row['item_code'];

            // Determine description based on type
            if ($typ == 'consommable') {
                $desc = $row['name_consommable'];
            } elseif ($typ == 'med') {
                $desc = $row['description'];
            } elseif ($typ == 'TM') {
                $desc = ($itmz == 'MUSA-TM') ? 'MUSA-TM' : 'TM-Ambulance';
            } elseif (in_array($typ, ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'])) {
                // Exclude some items by ID
                $excluded = [10, 11, 12, 113, 114, 115, 110, 111, 112, 127, 125, 124, 126, 133, 130, 131, 132];
                if (in_array($itmz, $excluded)) {
                    continue;
                }
                $desc = $row['act'];
            }

            if ($desc != '') {
                $total = $qty * $unit;
                echo '<tr>';
                echo '<td>' . $i++ . '</td>';
                echo '<td>&nbsp;' . $desc . '</td>';
                echo '<td>' . $qty . '</td>';
                echo '<td>' . $unit . '</td>';
                echo '<td>' . $total . '</td>';
                echo '</tr>';
                $gt += $total;
            }
        }

    endif;
        ?>
        <tr>
            <td colspan="4">
                <strong>
                    <?php if (isset($_POST['receipt'])) {
                        echo ' TOTAL';
                    }   ?>
                </strong>
            </td>
        </tr>
        <tr>
            <td>Tel</td>
            <td><input type="text" name="tel"></td>
        </tr>
        <tr>
            <td>District</td>
            <td><input type="text" name="district"></td>
        </tr>
        <tr>
            <td>Secteur</td>
            <td><input type="text" name="sec"></td>
        </tr>
        <tr>
            <td>Cellule</td>
            <td><input type="text" name="cell"></td>
        </tr>
        <tr>
            <td>Village</td>
            <td><input type="text" name="village"></td>
        </tr>
        <tr>
            <td>Montant total à payer</td>
            <td><input type="text" size="15" value="<?= $gt ?>" name="amount"></td>
        </tr>
        <tr>
            <td>Montant disponible</td>
            <td><input type="text" size="15" name="dispo" required></td>
        </tr>
        <tr>
            <td>Date </td>
            <td>
                <input type="text" size="15" value="<?= date('Y-m-d') ?>" name="date">
            </td>
        </tr>
    </table>
    <?php
        if (!empty($reason)) {
            echo '<strong> <font color="#FF0000">NB: CANCELED due:&nbsp;</strong>' . $reason . '</font><br><br>';
        }
        if (isset($_POST['receipt'])) {
            $_SESSION['cname'] = $cname;
            $_SESSION['name'] = $name;
            $_SESSION['tm'] = $tm;
            $_SESSION['gt'] = $gt;
            echo '<table border="0"><tr>';
            echo '<td><a  href="receipt_copy.php?receipt=' . $receipt . ' &client_id=' . $id . '&cname=' . $cname . '"  onclick="return hs.htmlExpand(this, { objectType:' . 'iframe' . '} )"><img  src="img/print-button.png" width="24" height="24" /></a></td>';
            if ($_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') {
                echo '<td>';
                echo '<form action="d.php" method="POST">';
                echo '<input type="hidden" name="creceipt" value="' . $receipt . '">';
                echo '<input type="hidden" name="gt" value="' . $gt . '">';
                echo '<input type="hidden" name="cancel" value="1">';
                echo '<button class="button" ><span>Cancel</span></button>';
                echo '</form></td><td>';
                echo '<form action="d.php" method="POST">';
                echo '<input type="hidden" name="creceipt" value="' . $receipt . '">';
                echo '<input type="hidden" name="client_id" value="' . $id . '">';
                echo '<input type="hidden" name="date" value="' . $date . '">';
                echo '<input type="hidden" name="gt" value="' . $gt . '">';
                echo '<input type="hidden" name="dette" value="1">';
                echo '<button class="button" ><span>Dette</span></button>';
                echo '</form>';
                echo '</td>';
            } else
                echo '<span style="color:green; font-size:20px;"><b>To Cancel a Receipt or to Register a Debt, Ask permission from The Accountant or Titulaire!</b></span>';
        }
        ?>
    <div class="coment"
        style=" padding: 5px; border-radius: 10px; box-shadow: 20px; position: absolute; left: 383px; top: 6px;">
        <?php
            if (!empty($reason)) {
                echo '<strong> <font color="#FF0000">NB: CANCELED due:&nbsp;</strong>' . $reason . '</font><br><br>';
            }
            if (isset($_POST['receipt'])) {
                $_SESSION['cname'] = $cname;
                $_SESSION['name'] = $name;
                $_SESSION['tm'] = $tm;
                $_SESSION['gt'] = $gt;
                echo '<table border="0"><tr>';
                echo '<td><a  href="receipt_copy.php?receipt=' . $receipt . ' &client_id=' . $id . '&cname=' . $cname . '"  onclick="return hs.htmlExpand(this, { objectType:' . 'iframe' . '} )"><img  src="img/print-button.png" width="24" height="24" /></a></td>';
                if ($_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') {
                    echo '<td>';
                    echo '<form action="d.php" method="POST">';
                    echo '<input type="hidden" name="creceipt" value="' . $receipt . '">';
                    echo '<input type="hidden" name="gt" value="' . $gt . '">';
                    echo '<input type="hidden" name="cancel" value="1">';
                    echo '<button class="button" ><span>Cancel</span></button>';
                    echo '</form></td><td>';
                    echo '<form action="d.php" method="POST">';
                    echo '<input type="hidden" name="creceipt" value="' . $receipt . '">';
                    echo '<input type="hidden" name="client_id" value="' . $id . '">';
                    echo '<input type="hidden" name="date" value="' . $date . '">';
                    echo '<input type="hidden" name="gt" value="' . $gt . '">';
                    echo '<input type="hidden" name="dette" value="1">';
                    echo '<button class="button" ><span>Dette</span></button>';
                    echo '</form>';
                    echo '</td>';
                } else
                    echo '<span style="color:green; font-size:20px;"><b>To Cancel a Receipt or to Register a Debt, Ask permission from The Accountant or Titulaire!</b></span>';
            }
            ?>
        <div class="coment"
            style=" padding: 5px; border-radius: 10px; box-shadow: 20px; position: absolute; left: 383px; top: 6px;">
            <?php
                if (isset($_POST['cancel'])) {
                    $creceipt = $_POST['creceipt'];
                    $gt = $_POST['gt'];
                    echo '<br />
			<form action="d.php" method="post">
			<strong>REASON TO CANCEL (#' . $creceipt . ',  Amount: ' . $gt . 'FRW)</strong><hr>
			<input type="hidden" name="receipt" value="' . $creceipt . '" />
			<textarea name="why" rows="5" cols="50"></textarea><br />
			<button class="button" ><span>Cancel</span></button>
			</form>
			</div>';
                }
                if (isset($_POST['why'])) {
                    $receipt = $_POST['receipt'];
                    $why = $_POST['why'];
                    mysqli_query($link, "UPDATE receipts SET deleted = 2, deleted_at=now(), active ='0', why='$why'  WHERE receipt_id =$receipt");
                    echo 'Invoice canceled';
                    //<!--*****************************************************************************************************************************************************-->						
                    $products = "SELECT o.client_id,receipt_date,receipt_id,item,why FROM orders o
			LEFT JOIN receipts r ON o.order_id = r.order_id
			LEFT JOIN patients p ON o.client_id = p.patient_id
			WHERE r.receipt_id = $receipt";
                    $retval = mysqli_query($link, $products);
                    if (! $retval) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                        $item_rec = $row['item'];
                        $quantity_rec = $row['quantity'];
                        $unityp_rec = $row['unityp'];
                        $tot_rec = $quantity_rec * $unityp_rec;
                        $reason_rec = $row['why'];
                        $id_cli = $row['client_id'];
                        $user = $_SESSION['name'];
                        $date = date('Y-m-d');
                        $period = date("F-Y", strtotime($date));
                        $type = 'Receipt-#' . $receipt;
                        $insured_cli = $row['insured'];
                    }
                    $a = mysqli_query($link, "INSERT INTO recyclebin (client_id,item, type, quantity, unityp, period, date, status, insured, user,reason) VALUES ($id_cli,'$type', 'Receipt', 1, $gt, '$period', '$date','0', 0, '$name','$why')");
                    if (! $a) {
                        die('Could not Insert Data ' . mysqli_error($link));
                    }
                    //<!--****************************************************************************************-->
                } elseif (isset($_POST['dette'])) {
                    $creceipt = $_POST['creceipt'];
                    $gt = $_POST['gt'];
                    $id = $_POST['client_id'];
                ?>
            <strong>ENREGISTRER UNE DETTE</strong>
            <hr>
            <?php
                    $client_id = $id;

                    $sql = "SELECT p.beneficiary, p.nida, p.tel, p.district, p.sector, p.cellule, p.village, o.client_id, o.item, r.receipt_id, r.receipt_date 
                    FROM orders o 
                    LEFT JOIN receipts r ON o.order_id = r.order_id 
                    LEFT JOIN patients p ON o.client_id = p.patient_id 
                    WHERE o.client_id = $client_id ORDER BY r.receipt_date DESC LIMIT 1";

                    $prev_data = mysqli_query($link, $sql);
                    $prev = mysqli_fetch_assoc($prev_data);

                    $prev_district = $prev['district'] ?? '';
                    $prev_sector   = $prev['sector'] ?? '';
                    $prev_cell     = $prev['cellule'] ?? '';
                    $prev_village  = $prev['village'] ?? '';

                    $district_name = '';
                    $sector_name = '';
                    $cell_name = '';
                    $village_name = '';

                    $dist_q = mysqli_query($link, "SELECT district FROM districts_client WHERE district_id = '$prev_district'");
                    if ($row = mysqli_fetch_assoc($dist_q)) {
                        $district_name = $row['district'];
                    }

                    $sect_q = mysqli_query($link, "SELECT sector FROM sectors_client WHERE sector_id = '$prev_sector'");
                    if ($row = mysqli_fetch_assoc($sect_q)) {
                        $sector_name = $row['sector'];
                    }

                    $cell_q = mysqli_query($link, "SELECT cell FROM cells_client WHERE cell_id = '$prev_cell'");
                    if ($row = mysqli_fetch_assoc($cell_q)) {
                        $cell_name = $row['cell'];
                    }

                    $vill_q = mysqli_query($link, "SELECT village FROM villages WHERE village_id = '$prev_village'");
                    if ($row = mysqli_fetch_assoc($vill_q)) {
                        $village_name = $row['village'];
                    }
                    ?>

            <table border="0">
                <form action="d.php" method="post">
                    <tr>
                        <td>No.ID</td>
                        <td>
                            <input type="text" name="nid" value="<?= htmlspecialchars($prev['nida'] ?? '') ?>">
                            <input type="hidden" name="receipt" value="<?= $creceipt ?>">
                            <input type="hidden" name="client_id" value="<?= $client_id ?>">
                        </td>
                    </tr>
                    <tr>
                        <td>Tel</td>
                        <td><input type="text" name="tel" value="<?= htmlspecialchars($prev['tel'] ?? '') ?>"></td>
                    </tr>
                    <tr>
                        <td>District</td>
                        <td>
                            <input type="hidden" name="district" value="<?= $prev_district ?>">
                            <?= htmlspecialchars($district_name) ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Secteur</td>
                        <td>
                            <input type="hidden" name="sec" value="<?= $prev_sector ?>">
                            <?= htmlspecialchars($sector_name) ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Cellule</td>
                        <td>
                            <input type="hidden" name="cell" value="<?= $prev_cell ?>">
                            <?= htmlspecialchars($cell_name) ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Village</td>
                        <td>
                            <input type="hidden" name="village" value="<?= $prev_village ?>">
                            <?= htmlspecialchars($village_name) ?>
                        </td>
                    </tr>

                    </tr>

                    <tr>
                        <td>Montant total à payer</td>
                        <td><input type="text" size="15" value="<?= $gt ?>" name="amount"></td>
                    </tr>
                    <tr>
                        <td>Montant disponible</td>
                        <td><input type="text" size="15" name="dispo" required></td>
                    </tr>
                    <tr>
                        <td>Date</td>
                        <td><input type="text" size="15" value="<?= date('Y-m-d') ?>" name="date"></td>
                    </tr>
                    <tr>
                        <td>Date de payement</td>
                        <td><input type="text" size="15" value="<?= date('Y-m-d') ?>" name="pdate"></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td><button class="button"><span>Enregistrer</span></button></td>
                    </tr>
                </form>
            </table>



            <?php
                } elseif (isset($_POST['dispo'])) {
                    $client_id = $_POST['client_id'];
                    $receipt = $_POST['receipt'];
                    $nid = $_POST['nid'];
                    $tel = $_POST['tel'];
                    $district = $_POST['district'];
                    $sec = $_POST['sec'];
                    $cell = $_POST['cell'];
                    $village = $_POST['village'];
                    $amount = $_POST['amount'];
                    $dispo = $_POST['dispo'];
                    $reste = $amount - $dispo;
                    $pdate = $_POST['pdate'];
                    $date = $_POST['date'];
                    $user = $_SESSION['name'];
                    $period = date("F-Y", strtotime($date));

                    $a = mysqli_query($link, "INSERT INTO dettes2 (receipt_id,client_id, nid, tel, district, sector, cell, village, total, paid, reste, pdate, period, date, user) 
        VALUES ($receipt,$client_id, '$nid', '$tel', '$district', '$sec', '$cell', '$village', $amount, $dispo, $reste, '$pdate', '$period', '$date', '$user')");

                    if (!$a) {
                        die('Could not insert into dettes2: ' . mysqli_error($link));
                    }

                    $new_receipt_id = mysqli_insert_id($link);

                    $item = 'debts';
                    $type = 'debts';
                    $unityp = $amount - $dispo;

                    $c = mysqli_query($link, "INSERT INTO orders (client_id, item, type, unityp, date, period) 
    VALUES ($client_id, '$item', '$type', $unityp, '$date', '$period')");

                    if (!$c) {
                        die('Could not insert into orders: ' . mysqli_error($link));
                    }

                    $order_id = mysqli_insert_id($link);

                    $b = mysqli_query($link, "INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date, active, deleted) 
    VALUES ($receipt, $client_id, $order_id, '$date', 3, 3)");

                    if (!$b) {
                        die('Could not insert into receipts: ' . mysqli_error($link));
                    }



                    // $c = mysqli_query($link, "INSERT INTO receipt (receipt_id,client_id, client_name, item, type, unityp, quantity, date, active, user,why) VALUES ($receipt,$client_id, '$cname', 'Remboursement-dette', 'Remboursement', $dispo, 1, '$date', 1,'$user','')");
                    // if (!$c) {
                    // die('Could not Insert data: ' . mysqli_error($link));
                    // }

                    echo '<p style="font-size:20px; background-color:#F00;">Une dette de:<b>' . $reste . '</b> a été éffectué avec succés!</p>';
                }
                ?>
        </div>
</body>

</html>