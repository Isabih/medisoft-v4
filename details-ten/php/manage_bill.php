<?php
function tm($insu, $total_in, $cat, $total, $total_not, $client_id, $date, $date1, $user, $no, $name, $paid, $tamb, $gt_invoice) //Ticket moderateur calculation
{
	include('../link1.php');
	global $ticket;
	global $item;
	global $type;
	global $due_insu;
	global $due_client;

	$period = date("F-Y", strtotime($date));
	if ($insu == 'PRIVE') {
		$ticket = 0;
	}
	if ($insu == 'PRIVE') {
		$cat = 0;
	}
	$item = 'TM-' . '' . $insu . '';
	$type = 'TM';
	if ($insu == 'MUSA') {
		@$ticket = ($total_in * 0.1) - $tamb;
	} else {
		@$ticket = ($total_in * ($cat / 100)) - $tamb;
	}
	$due = $total_in - $ticket;
	$due_client = $ticket + $total_not + $tamb;
	if ($insu == 'PRIVE') {
		$due_client = $total;
	} elseif ($insu == 'INDIGENT') {
		$due_client = 0;
	}
	if ($paid == 1) {
		if ($insu !== 'PRIVE' ){
		
			if ($ticket > 0) {
				mysqli_query($con, "INSERT INTO orders (client_id,item,type, quantity, unityp, period, date, insured, user) 
                               VALUES ($client_id, '$item', '$type', '1' , '$ticket', '$period', '$date1',0, '$user')");
			}

			$med1 = "SELECT order_id FROM orders WHERE client_id=$client_id AND type='TM' AND date='$date1' ORDER BY order_id DESC LIMIT 1 ";
			$retvalmed1 = mysqli_query($con, $med1);
			if (!$retvalmed1) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
				$order_id = $rowmed1['order_id'];
			}

			if ($ticket > 0) {
				mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name,item,type, unitp, qtty, date,active, user) 
                               VALUES ('$no', '$client_id', '$name', '$item','$type' , '$ticket', 1, '$date1',$order_id, '$user')");
			}
		}
	}
}

function prive($client_id, $date, $date1, $insu, $no, $client_idd, $name, $user, $paid, $cat)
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
	if ($insu == 'MUSA') {
		$products = "SELECT * FROM orders WHERE client_id=$client_id  AND date='$date' AND status IN (0,'finished')";
	} else {
		$products = "SELECT * FROM orders WHERE client_id=$client_id  AND date='$date' AND status IN (0,'finished')";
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
			if ($insu == 'MUSA') {
				$producs = "SELECT * FROM orders,acts WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=acts.act_id AND orders.date='$date' AND orders.status IN (0,'finished') AND orders.order_id='$order_id'";
			} else {
				$producs = "SELECT * FROM orders,acts WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=acts.act_id AND orders.date='$date' AND orders.status IN (0,'finished') AND orders.order_id='$order_id'";
			}
			$retvals = mysqli_query($con, $producs);
			if (!$retvals) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rowz = mysqli_fetch_array($retvals, MYSQLI_ASSOC)) {
				echo '' . $rowz['act'] . '(' . $rowz['quantity'] . 'x' . $rowz['unityp'] . ')=' . $rowz['unityp'] * $rowz['quantity'] . '<br>';
			}
		}
		if ($typ == 'ambulance') {
			if ($insu == 'MUSA') {
				$producs = "SELECT * FROM orders,acts WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=acts.act_id AND orders.date='$date' AND orders.type='ambulance' AND orders.status IN (0,'finished') AND orders.order_id='$order_id'";
			} else {
				$producs = "SELECT * FROM orders,acts WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=acts.act_id AND orders.date='$date' AND orders.status IN (0,'finished') AND orders.order_id='$order_id'";
			}
			$retvals = mysqli_query($con, $producs);
			if (!$retvals) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rowz = mysqli_fetch_array($retvals, MYSQLI_ASSOC)) {
				if ($insu == 'MUSA') {
					if ($cat == 1) {
						echo '';
					} else {
						echo 'Ambulance(' . $rowz['quantity'] . 'x' . $rowz['unityp'] . ')=' . ($rowz['unityp'] * $rowz['quantity']) . '<br>';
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
			if ($insu == 'MUSA') {
				$produc = "SELECT * FROM orders,consommables WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=consommables.id AND orders.date='$date' AND orders.status IN (0,'finished') AND orders.order_id='$order_id'";
			} else {
				$produc = "SELECT * FROM orders,consommables WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=consommables.id AND orders.date='$date' AND orders.status IN (0,'finished') AND orders.order_id='$order_id'";
			}
			$retvas = mysqli_query($con, $produc);
			if (!$retvas) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($roz = mysqli_fetch_array($retvas, MYSQLI_ASSOC)) {
				if ($roz['name_consommable'] == 'Token Consultation') {
				} else
					echo '' . $roz['name_consommable'] . '(' . $roz['quantity'] . 'x' . $roz['unityp'] . ')=' . $roz['unityp'] * $roz['quantity'] . '<br>';
			}
		}
		if ($typ == 'med') {
			if ($insu == 'MUSA') {
				$producz = "SELECT * FROM orders,products WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=products.prod_id AND orders.date='$date' AND orders.status IN (0,'finished') AND orders.order_id='$order_id'";
			} else {
				$producz = "SELECT * FROM orders,products WHERE orders.client_id=$client_id AND orders.item='$item' AND orders.item=products.prod_id AND orders.date='$date' AND orders.status IN (0,'finished') AND orders.order_id='$order_id'";
			}
			$retvast = mysqli_query($con, $producz);
			if (!$retvast) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rozt = mysqli_fetch_array($retvast, MYSQLI_ASSOC)) {
				echo '' . $rozt['description'] . '(' . $rozt['quantity'] . 'x' . $rozt['unityp'] . ')=' . $rozt['unityp'] * $rozt['quantity'] . '<br>';
			}
		}
		if ($typ == 'radio') {
			if ($insu == 'MUSA') {
				$productsr = "SELECT * FROM orders,radio WHERE orders.client_id=$client_id AND orders.item=radio.id AND orders.date='$date'";

			} else {
				$productsr = "SELECT * FROM orders,radio WHERE orders.client_id=$client_id AND orders.item=radio.id AND orders.date='$date'";

			}
			$retvast = mysqli_query($con, $productsr);
			if (!$retvast) {
				die('Could not get data: ' . mysqli_error($con));
			}
			while ($rozt = mysqli_fetch_array($retvast, MYSQLI_ASSOC)) {
				echo '' . $rozt['item'] . '(' . $rozt['quantity'] . 'x' . $rozt['unityp'] . ')=' . $rozt['unityp'] * $rozt['quantity'] . '<br>';
			}
		}

		//////
		if ($typ == 'ambulance' && $cat > 1) {
			$tot = ($qtty * $unitp) / 10;
		} elseif ($typ == 'ambulance' && $cat == 1) {
			$tot = 0;
		} else {
			$tot = $qtty * $unitp;
		}
		$total += $tot;

		if ($typ == 'ambulance' && $cat == 15) {
			$tamb = ($qtty * $unitp) * 0.15;
		}

		if ($insured == 1) {
			$total_in += $qtty * $unitp;
		}
		if ($insured == 0) {
			$total_not += $qtty * $unitp;
		}
		if (!$item_exists) {
			if ($paid == 1) {
				if ($insu == 'PRIVE' or $insu == 'MUSA') {
					if ($typ == 'ambulance' && $cat == 1) {
					} elseif ($typ == 'ambulance' && $cat == 0) {
						mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name, item, type, unitp, qtty, date, active, user) 
            VALUES ('$no', '$client_idd', '$name', '$item', '$typ', '$unitp', '$qtty', '$date1', '$order_id', '$user')");
					} elseif ($typ == 'ambulance' && $cat !== 1) {
						if ($cat != 100) {
							$mamba = ($unitp * $qtty) * 0.1;
							mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name, item, type, unitp, qtty, date, active, user) 
                VALUES ('$no', '$client_idd', '$name', '$item', 'TM', '$mamba', '1', '$date1', '$order_id', '$user')");
						} else {
							$mamba = $unitp * $qtty;

							mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name, item, type, unitp, qtty, date, active, user) 
                VALUES ('$no', '$client_idd', '$name', '$item', 'TM', '$mamba', '1', '$date1', '$order_id', '$user')");
						}
					} else {
						if ($insured == 0 || $insu == 'PRIVE') {
							mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name, item, type, unitp, qtty, date, active, user) 
                VALUES ('$no', '$client_idd', '$name', '$item', '$typ', '$unitp', '$qtty', '$date1', '$order_id', '$user')");
						}
					}
				} else {
					if ($insured == 0) {
						mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name, item, type, unitp, qtty, date, active, user) 
                        VALUES ('$no', '$client_idd', '$name', '$item', '$typ', '$unitp', '$qtty', '$date1', '$order_id', '$user')");
					} elseif ($typ == 'TM') {
						mysqli_query($con, "INSERT INTO receipt (receipt_id, client_id, client_name, item, type, unitp, qtty, date, active, user) 
                        VALUES ('$no', '$client_idd', '$name', 'TM', 'TM-AMB', '$tamb', '1', '$date1', '$order_id', '$user')");
					}
				}
			}
		}

	}
}

function insert_TM_Musa_orders($client_id, $date, $user_tm, $user, $no, $name, $gt_invoice)
{
	global $link;
	$period = date("F-Y", strtotime($date));


	if ($gt_invoice > 0) {
		mysqli_query($link, "INSERT INTO orders (client_id,item,type, quantity, unityp, period, date, insured, user) VALUES ($client_id, 'TM-MUSA', 'TM', '1' , '$gt_invoice', '$period', '$date1',0, '$user_tm')");
	}

	// mysqli_query($link, "INSERT INTO orders (client_id, item, type, quantity, unityp, period, date, insured, user) VALUES ($client_id, 'TM-MUSA', 'TM', '1' , '$gt_invoice', '$period', '$date',0, '$user_tm') ON DUPLICATE KEY UPDATE unityp = VALUES(unityp)");

	$med1 = "SELECT order_id FROM orders WHERE client_id=$client_id AND type='TM' AND date='$date' ORDER BY order_id DESC LIMIT 1 ";
	$retvalmed1 = mysqli_query($link, $med1);
	if (!$retvalmed1) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
		$order_id = $rowmed1['order_id'];
	}

	if ($gt_invoice > 0) {

		mysqli_query($link, "INSERT INTO receipt (receipt_id, client_id, client_name,item,type, unitp, qtty, date,active, user)VALUES ('$no', '$client_id', '$name', 'TM-MUSA','TM' , '$gt_invoice', 1, '$date1',$order_id, '$user')");
	}
}

function check_status($client_id, $date)
{
	global $link;

	$status = mysqli_query($link, "SELECT * FROM orders WHERE client_id='$client_id' AND date= '$date' AND status !='1'");
	while ($statusrow = mysqli_fetch_array($status, MYSQLI_ASSOC)) {
		$status = $statusrow['status'];

		return $status;
	}
}

function last_inserted_tm($client_id, $date)
{
	global $link;

	// $lastm = mysqli_query($link, "SELECT * FROM orders WHERE client_id='$client_id' AND date= '$date' AND type='TM' AND status ='1'");
	$lastm = mysqli_query($link, "SELECT * FROM orders WHERE client_id='$client_id' AND date= '$date' AND type='TM'");
	while ($lastmrow = mysqli_fetch_array($lastm, MYSQLI_ASSOC)) {
		$tm = $lastmrow['unityp'];
	}
	$lastm = $tm;
	return $lastm;
}
