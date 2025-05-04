<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
</head>

<body>
	<?php
	$receipt = $row['receipt_id'];
	$client_id = $row['client_id'];
	$products3 = "SELECT DISTINCT beneficiary,receipt_id,patient_id FROM orders o
	INNER JOIN receipts r ON o.order_id=r.order_id
	INNER JOIN patients p ON p.patient_id=o.client_id
	WHERE r.client_id=$client_id AND receipt_id=$receipt AND o.deleted=0 AND r.deleted=0";
	$retval3 = mysqli_query($link, $products3);
	if (!$retval3) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($row3 = mysqli_fetch_array($retval3, MYSQLI_ASSOC)) :
		$receipt = $row3['receipt_id'];
		$client_id = $row3['patient_id'];
		$cname = $row3['beneficiary'];
	?>
	<font size="-1" face="Tahoma, Geneva, sans-serif">
		<td> <?= $j++; ?></td>
		<td> <?= $cname; ?></td>
		<td> <?= $client_id; ?></td>
		<td> <?= $receipt; ?></td>
		<td>
			<?php
			$med = 0;
			$tot_not = 0;
			$products2 = "SELECT item,unityp,quantity,type,insurance,u.fullname AS user,o.date,r.active 
			FROM orders o 
			INNER JOIN receipts r ON o.order_id=r.order_id
			INNER JOIN patients p ON o.client_id=p.patient_id
			INNER JOIN insurances i ON i.id = p.insurance_id
			INNER JOIN users u ON u.id = o.user
			WHERE o.client_id=p.patient_id AND r.receipt_id=$receipt AND o.deleted=0";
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
					$produc = "SELECT consommables.name_consommable, o.quantity, o.unityp 
					FROM orders o
					INNER JOIN receipts r ON o.order_id=r.order_id
					JOIN consommables co ON co.id = o.item 
					WHERE o.item=consommables.id AND o.item='$item' AND r.receipt_id=$receipt AND r.active=$oid AND o.deleted=0 ";
					$retv = mysqli_query($link, $produc);
					if (!$retv) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
						echo '' . $rw['name_consommable'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
					}
				}


				if ($type == 'med') {
					$produc = "SELECT pr.description, o.quantity, o.unityp 
					FROM orders o
					INNER JOIN receipts r ON o.order_id=r.order_id
					JOIN products pr ON pr.prod_id = o.item 
					WHERE o.item=pr.prod_id AND o.item='$item' AND r.receipt_id=$receipt AND r.active=$oid AND o.deleted=0 "; 
					// receipts,products WHERE o.item=products.prod_id AND o.item='$item' AND r.receipt_id=$receipt AND r.active=$oid ";
					$retv = mysqli_query($link, $produc);
					if (!$retv) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
						echo '' . $rw['description'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
					}
				}


				if ($type == 'TM') {
					$produc = "SELECT o.item, o.quantity, o.unityp FROM orders o
					INNER JOIN receipts r ON o.order_id=r.order_id
					WHERE o.type='TM' AND r.receipt_id=$receipt AND r.active=$oid AND o.deleted=0 ";
					$retv = mysqli_query($link, $produc);
					if (!$retv) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
						if ($item == 'MUSA-TM')
							echo '' . $rw['item'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
						elseif ($insu !== 'MUSA')
							echo 'TM-' . $insu . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
						else
							echo 'TM-Ambulance(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
					}
				}


				if ($type == 'soins' || $type == 'ambulance' || $type == 'consultation' || $type == 'laboratoire' || $type == 'hospitalisation') {
					$produc = "SELECT a.act,o.quantity,o.unityp FROM orders o
					INNER JOIN receipts r ON o.order_id=r.order_id
					INNER JOIN acts a ON a.act_id = o.item 
					WHERE o.item=a.act_id AND o.item='$item' AND r.receipt_id=$receipt AND r.active=$oid AND o.deleted=0 ";
					// WHERE o.item=a.act_id AND o.item='$item' AND r.receipt_id=$receipt AND r.active=$oid";

					$retv = mysqli_query($link, $produc);
					if (!$retv) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
						if ($item == 10 || $item == 11 || $item == 12 || $item == 113 || $item == 114 || $item == 115 || $item == 110 || $item == 111 || $item == 112 || $item == 127 || $item == 125 || $item == 124 || $item == 126 || $item == 133 || $item == 130 || $item == 131 || $item == 132) {
						} else {
							echo '' . $rw['act'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
						}
					}
				}

				if ($type == 'ambulance' && $insu == 'MUSA') {
					$tot = ($row2['quantity'] * $row2['unityp']) / 10;
				} else {
					$tot = $row2['quantity'] * $row2['unityp'];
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
		<td><?= $date; ?></td>
		<td><?= $user; ?></td>
		<?php
		$bigt += $bt;
		?>
		<?php endwhile;?>
	</font>
</body>

</html>