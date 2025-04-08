<?php
include('../link.php');
session_start();
//error_reporting(E_ERROR | E_PARSE);
$user = $_SESSION['name'];
$paid = 0;
if (isset($_POST['paid'])) {
	$paid = 1;
}
//get info about the client 
$client_id = $_GET['id'];
$client_idd = $_GET['id'];
$date = $_GET['date'];
$clientinfo = "SELECT beneficiary, categorie, insurance FROM clients WHERE client_id=$client_id ";
$retvalmed1 = mysqli_query($link, $clientinfo);
if (!$retvalmed1) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
	$name = $row['beneficiary'];
	$cat = $row['categorie'];
	$insu = $row['insurance'];
}
// end of getting info about the client 
//get the address of health facility
$med1 = "SELECT *  FROM address ";
$retvalmed1 = mysqli_query($link, $med1);
if (!$retvalmed1) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
	$ds = $rowmed1['district'];
	$hc = $rowmed1['hc'];
}
//end of address
function tm($insu, $total_in, $cat, $total, $total_not, $client_id, $date, $user, $no, $name, $paid, $tamb) //Ticket moderateur calculation
{
	include('../link1.php');
	global $ticket;
	global $item;
	global $type;
	global $due_insu;
	global $due_client;

	$period = date("F-Y", strtotime($date));
	if ($insu == 'MUSA' or $insu == 'PRIVE' or $insu == 'Save the Children' or $insu == 'PRISONER') {
		$ticket = 0;
	}
	if ($insu == 'PRIVE')
		$cat = 0;
	$item = 'TM-' . '' . $insu . '';
	$type = 'TM';
	@$ticket = ($total_in * ($cat / 100)) - $tamb;
	$due = $total_in - $ticket;
	$due_client = $ticket + $total_not + $tamb;
	if ($insu == 'PRIVE') {
		$due_client = $total;
	} elseif ($insu == 'INDIGENT') {
		$due_client = 0;
	}
	if ($paid == 1) {
		if ($insu !== 'PRIVE' && $insu !== 'MUSA' && $insu !== 'Save the Children' && $insu !== 'PRISONER') {
			if ($ticket > 0)
				mysqli_query($con, "INSERT INTO orders (client_id,item,type, quantity, unityp, period, date, insured, user) VALUES ($client_id, '$item', '$type', '1' , '$ticket', '$period', '$date',0, '$user')");

			$med1 = "SELECT order_id FROM orders WHERE client_id=$client_id AND type='TM' AND date='$date' ORDER BY order_id DESC LIMIT 1 ";
			$retvalmed1 = mysqli_query($con, $med1);
			if (!$retvalmed1) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
				$order_id = $rowmed1['order_id'];
			}

			if ($ticket > 0)
				mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name,item,type, unitp, qtty, date,active, user) 
                               VALUES ('$no', '$client_id', '$name', '$item','$type' , '$ticket', 1, '$date',$order_id, '$user')");
		}
	}
}

//generating the receipt number
$no = 0;
$number = "SELECT receipt_id  FROM receipt  ORDER BY receipt_id DESC LIMIT 1";
$retvalmed1 = mysqli_query($link, $number);
if (!$retvalmed1) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
	$no = $row['receipt_id'];
}
$no = $no + 1;
function prive($client_id, $date, $insu, $no, $client_idd, $name, $user, $paid, $cat)
{
	include('../link1.php');
	global $total;
	global $total_not;
	global $total_in;
	global $tamb;
	$tamb = 0;
	$total = 0;
	$total_not = 0;
	$total_in = 0;
	if ($insu == 'MUSA' or $insu == 'Save the Children' or $insu == 'PRISONER') {
		$products = "SELECT * FROM orders WHERE client_id=$client_id  AND date='$date' AND (insured=0 OR type='ambulance') AND status=0";
	} else {
		$products = "SELECT * FROM orders WHERE client_id=$client_id  AND date='$date' AND status=0";
	}
	$retval = mysqli_query($con, $products);
	if (!$retval) {
		die('Could not get data: ' . mysqli_error($con));
	}
	while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
		$item = $row['item'];
		$qtty = $row['quantity'];
		$unitp = $row['unityp'];
		$order_id = $row['order_id'];
		$typ = $row['type'];
		$insured = $row['insured'];
		///////

		if ($typ == 'soins' || $typ == 'consultation' || $typ == 'laboratoire' || $typ == 'hospitalisation') {
			if ($insu == 'MUSA' or $insu == 'Save the Children' or $insu == 'PRISONER') {
				$producs = "SELECT * FROM orders,acts WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=acts.act_id AND orders.date='$date' AND orders.insured=0 AND orders.status=0 AND orders.order_id='$order_id'";
			} else {
				$producs = "SELECT * FROM orders,acts WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=acts.act_id AND orders.date='$date' AND orders.status=0 AND orders.order_id='$order_id'";
			}
			$retvals = mysqli_query($con, $producs);
			if (!$retvals) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rowz = mysqli_fetch_array($retvals, MYSQLI_ASSOC)) {
				if ($item == 10 || $item == 11 || $item == 12 || $item == 113 || $item == 114 || $item == 115 || $item == 110 || $item == 111 || $item == 112 || $item == 127 || $item == 125 || $item == 124 || $item == 126 || $item == 133 || $item == 130 || $item == 131 || $item == 132) {
					// echo '<div style=" border-bottom:1px solid #000;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-&nbsp;'.$row['act'].'<b>';
				} else {
					echo '' . $rowz['act'] . '(' . $rowz['quantity'] . 'x' . $rowz['unityp'] . ')=' . $rowz['unityp'] * $rowz['quantity'] . '<br>';
				}
			}
		}
		if ($typ == 'ambulance') {
			if ($insu == 'MUSA' or $insu == 'Save the Children' or $insu == 'PRISONER') {
				$producs = "SELECT * FROM orders,acts WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=acts.act_id AND orders.date='$date' AND orders.type='ambulance' AND orders.status=0 AND orders.order_id='$order_id'";
			} else {
				$producs = "SELECT * FROM orders,acts WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=acts.act_id AND orders.date='$date' AND orders.status=0 AND orders.order_id='$order_id'";
			}
			$retvals = mysqli_query($con, $producs);
			if (!$retvals) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rowz = mysqli_fetch_array($retvals, MYSQLI_ASSOC)) {
				if ($insu == 'MUSA' or $insu == 'Save the Children' or $insu == 'PRISONER') {
					if ($cat == 1) {
						echo '';
					} else {
						echo 'TM-Ambulance(' . $rowz['quantity'] . 'x' . $rowz['unityp'] . ')*10%=' . ($rowz['unityp'] * $rowz['quantity']) * 0.1 . '<br>';
					}
				} else {
					echo '' . $rowz['act'] . '(' . $rowz['quantity'] . 'x' . $rowz['unityp'] . ')=' . $rowz['unityp'] * $rowz['quantity'] . '<br>';
				}
			}
		}
		if ($typ == 'TM') {
			echo '' . $row['item'] . '(' . $row['quantity'] . 'x' . $row['unityp'] . ')=' . $row['unityp'] * $row['quantity'] . '<br>';
		}
		if ($typ == 'consommable') {
			if ($insu == 'MUSA' or $insu == 'Save the Children' or $insu == 'PRISONER') {
				// echo'--'.$typ.'--'.$insu.'--'.$order_id;

				$produc = "SELECT * FROM orders,consommables WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=consommables.id AND orders.date='$date' AND orders.insured=0 AND orders.status=0 AND orders.order_id='$order_id'";
			} else {
				$produc = "SELECT * FROM orders,consommables WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=consommables.id AND orders.date='$date' AND orders.status=0 AND orders.order_id='$order_id'";
			}
			$retvas = mysqli_query($con, $produc);
			if (!$retvas) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($roz = mysqli_fetch_array($retvas, MYSQLI_ASSOC)) {
				if ($item == '288') {
				} else
					echo '' . $roz['name_consommable'] . '(' . $roz['quantity'] . 'x' . $roz['unityp'] . ')=' . $roz['unityp'] * $roz['quantity'] . '<br>';
			}
		}
		if ($typ == 'med') {
			if ($insu == 'MUSA' or $insu == 'Save the Children' or $insu == 'PRISONER') {
				$producz = "SELECT * FROM orders,products WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=products.prod_id AND orders.date='$date' AND orders.insured=0 AND orders.status=0 AND orders.order_id='$order_id'";
			} else {
				$producz = "SELECT * FROM orders,products WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=products.prod_id AND orders.date='$date' AND orders.status='finisheed' AND orders.order_id='$order_id'";
			}
			$retvast = mysqli_query($con, $producz);
			if (!$retvast) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rozt = mysqli_fetch_array($retvast, MYSQLI_ASSOC)) {
				echo '' . $rozt['description'] . '(' . $rozt['quantity'] . 'x' . $rozt['unityp'] . ')=' . $rozt['unityp'] * $rozt['quantity'] . '<br>';
			}
		}
		if ($typ == 'med') {
			if ($insu == 'MUSA' or $insu == 'Save the Children' or $insu == 'PRISONER') {
				$producz = "SELECT * FROM orders,products WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=products.prod_id AND orders.date='$date' AND orders.insured=0 AND orders.status=0 AND orders.order_id='$order_id'";
			} else {
				$producz = "SELECT * FROM orders,products WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=products.prod_id AND orders.date='$date' AND orders.status=0 AND orders.order_id='$order_id'";
			}
			$retvast = mysqli_query($con, $producz);
			if (!$retvast) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rozt = mysqli_fetch_array($retvast, MYSQLI_ASSOC)) {
				echo '' . $rozt['description'] . '(' . $rozt['quantity'] . 'x' . $rozt['unityp'] . ')=' . $rozt['unityp'] * $rozt['quantity'] . '<br>';
			}
		}

		//////
		if ($typ == 'ambulance' && $cat > 1 && $cat != 100)
			$tot = ($qtty * $unitp) / 10;
		elseif ($typ == 'ambulance' && $cat == 1)
			$tot = 0;
		else
			$tot = $qtty * $unitp;
		$total += $tot;

		if ($typ == 'ambulance' && $cat == 15) {
			$tamb = ($qtty * $unitp) * 0.15;
		}




		if ($insured == 1) {
			$total_in += $qtty * $unitp;
		}

		if ($insured == 0) {
			$total_not += $tot;
		}

		if ($paid == 1) {
			if ($insu == 'PRIVE' or $insu == 'MUSA' or $insu == 'Save the Children' or $insu == 'PRISONER') {
				if ($typ == 'ambulance' && $cat == 1) {
				} elseif ($typ == 'ambulance' && $cat == 100) {
					mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name,item,type, unitp, qtty, date,active, user) 
								   VALUES ('$no', '$client_idd', '$name', '$item','$typ' , '$unitp', '$qtty', '$date',$order_id, '$user')");
				} elseif ($typ == 'ambulance' && $cat !== 1) {
					$mamba = ($unitp * $qtty) * 0.1;
					mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name,item,type, unitp, qtty, date,active, user) 
                               VALUES ('$no', '$client_idd', '$name', '$item','TM' , '$mamba', '1', '$date',$order_id, '$user')");
				} else {
					mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name,item,type, unitp, qtty, date,active, user) 
								   VALUES ('$no', '$client_idd', '$name', '$item','$typ' , '$unitp', '$qtty', '$date',$order_id, '$user')");
				}
			} else {
				if ($insured == 0) {
					mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name,item,type, unitp, qtty, date,active, user) 
								   VALUES ('$no', '$client_idd', '$name', '$item','$typ' , '$unitp', '$qtty', '$date',$order_id, '$user')");
				} elseif ($typ == 'ambulance') {
					mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name,item,type, unitp, qtty, date,active, user) 
								   VALUES ('$no', '$client_idd', '$name', 'TM-Ambulance','TM' , '$tamb', '1', '$date',$order_id, '$user')");
				}
			}
		}
	}
}
?>
<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <style>
    .printme {
        background-color: #CCC;
    }

    .button {
        border: hidden;
        display: inline-block;
        border-radius: 4px;
        background-color: #096;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        padding: 10px;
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
        content: '>>';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px;
        transition: 0.5s;
    }

    .button:hover span {
        padding-right: 25px;
    }

    .button1 {

        border: hidden;
        display: inline-block;
        border-radius: 4px;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        padding: 3px;
        width: auto;
        transition: all 0.5s;
        cursor: pointer;
        margin: 2px;
        background-image: url(img/print-button.png);
        background-repeat: no-repeat;
    }

    .button1 span {
        cursor: pointer;
        display: inline-block;
        position: relative;
        transition: 0.5s;
    }

    .button:hover span:after {
        opacity: 1;
        right: 0;
    }

    .test:hover {
        background-color: #F4F4F4;
    }

    input,
    select {
        border: 1px solid #069;
        height: 17px;
        padding-left: 30px;
        font-size: 16px;
    }
    </style>

    <script>
    function printDiv(printme) {
        var printContents = document.getElementById(printme).innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
    }
    </script>
</head>

<body>

    <?php
	if ($paid == 0) {

	?>
    <div class="printme" id="printMe"
        style="position: fixed; background-color:#FFF;  overflow: auto; height: 220px; box-shadow:0px 0px  10px 0px;  width: 230px; top: 1px; border:solid 3px #000000; left:10px;">

        <?php
	}

	if ($paid == 1) {
		?>
        <div class="printme" id="printMe"
            style="position: fixed; background-color:#FFF;  overflow: auto; height: 220px; box-shadow:0px 0px  10px 0px;  width: 230px; top: 1px; border:solid 3px #00CC00; left:10px;">

            <?php
		}

			?>

            <font size="-2" face="Tahoma, Geneva, sans-serif">
                <center>

                    REPUBLIC OF RWANDA <br />
                    MINISTRY OF HEALTH<br />
                    <?php echo strtoupper($ds); ?> DISTRICT<br />
                    <?php echo strtoupper($hc); ?> HC<br />
                    <hr style="border:1px solid #000;" />
                    RECEIPT #: <?php echo $no; ?><br />
                    -------------------------------------<br />
                    CLIENT(#:<?php echo $client_id; ?>) <br />
                    <strong><?php echo $name; ?><br /></strong>
                    INSURANCE #: <?php echo $insu; ?><br />
                    -------------------------------------<br />
                    _________________________<br />
                    <?php
					include('../link1.php');

					prive($client_id, $date, $insu, $no, $client_idd, $name, $user, $paid, $cat);
					tm($insu, $total_in, $cat, $total, $total_not, $client_id, $date, $user, $no, $name, $paid, $tamb);
					?>
                    -------------------------------------<br />
                    <?php

					if ($insu == 'PRIVE') {
						echo '<strong>TOTAL: ' . $total . 'FRW</strong>';
					} elseif ($insu == 'MUSA') {
						echo '<strong>TOTAL: ' . $total . 'FRW</strong>';
					} else {
						echo '<strong>TOTAL: ' . $total . 'FRW</strong><br>';
						echo 'Total (insured): ' . $total_in . 'FRW<br>';
						echo 'Total (not insured): ' . $total_not . 'FRW<br>';
						echo 'TM: ' . $ticket . 'FRW<br>';
						echo 'TM-Ambulance: ' . $tamb . 'FRW<br>';
						echo '<strong>TOTAL DUE: ' . $due_client . 'FRW</strong><br>';
					}

					?>

                    <hr style="border:1px solid #000;" />
                    Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br />

                    By: <?php echo $_SESSION['name']; ?><br />

                </center>
            </font>
        </div>
        <?php
			if ($paid == 1)
				mysqli_query($link, "UPDATE orders SET status ='1'  WHERE client_id =$client_id AND date='$date'");
			?>

        <?php
			//3£££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££333
			$user = $_SESSION['name'];
			$levels = null;
			$query = "SELECT * FROM users WHERE username='$user'";
			$retvalmed = mysqli_query($link, $query);
			if (!$retvalmed) {
				die('Could not get data: ' . mysqli_error($link));
			}

			while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
				$fullname = $rowmed['fullname'];
				$post = $rowmed['post'];
				$username = $rowmed['username'];
				$levels = $rowmed['levels'];
				$user = $_SESSION['name'];
			}

			//3££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££
			if ($paid == 1) {
			?>
        <button style="position: absolute; left: 221px; top: 100px;" class="button"
            onclick="printDiv('printMe')"><span>Print</span></button>
        <?php
			}
			?>
        <?php
			//3£££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££333
			$user = $_SESSION['name'];
			$query = "SELECT * FROM users WHERE username='$user'";
			$retvalmed = mysqli_query($link, $query);
			if (!$retvalmed) {
				die('Could not get data: ' . mysqli_error($link));
			}
			while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
				$fullname = $rowmed['fullname'];
				$post = $rowmed['post'];
				$username = $rowmed['username'];
				$levels = $rowmed['levels'];
				$user = $_SESSION['name'];
			}

			//3££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££
			if ($paid == 0 && $total > 0) {
			?>
        <form action="bill.php?id=<?php echo $client_id; ?>&date=<?php echo $date; ?>" method="post">
            <input type="hidden" name="paid" value="1">
            <button style="position: absolute; left: 247px; top: 3px;" class="button"><span>PAYER</span></button>
        </form>
        <?php
			}
			?>
        <!-- <a href="fiche_display_client.php?client=<?= $client_id; ?>" style="position: absolute; left: 247px; top: 180px;" class="button" target="_blank"><span>PRINT FICHE DU PATIENT</span></a> -->
</body>

</html>