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
	$products3 = "SELECT r.receipt_id, r.client_id,r.active,r.receipt_date, p.beneficiary
    FROM receipts r
    LEFT JOIN patients p ON r.client_id = p.patient_id
   WHERE r.receipt_id = $receipt AND p.beneficiary IS NOT NULL";



	$retval3 = mysqli_query($link, $products3);
	if (!$retval3) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($row3 = mysqli_fetch_array($retval3, MYSQLI_ASSOC)) {
		$receipt = $row3['receipt_id'];
		$client_id = $row3['client_id'];
		$cname = $row3['beneficiary'];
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
			$tm = 0;
			$consomable = 0;
			$act = 0;

			$products2 = "SELECT 
				o.item, 
				o.unityp, 
				o.quantity, 
				o.type, 
				r.receipt_id,
				r.receipt_date AS date,
				r.active,
				r.client_id,
				u.fullname AS user_fullname,
				i.insurance
				FROM receipts r
				INNER JOIN orders o ON r.order_id = o.order_id
				LEFT JOIN users u ON o.user = u.id
				LEFT JOIN patients p ON r.client_id = p.patient_id
				LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
				LEFT JOIN insurances i ON i.id = ip.insu_id
				WHERE r.receipt_id = $receipt AND u.fullname IS NOT NULL";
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
					$produc = "SELECT DISTINCT c.name_consommable, o.quantity, o.unityp
					FROM orders o
					JOIN receipts r ON o.order_id = r.order_id
					JOIN consommables c ON o.item = c.id
					JOIN patients p ON o.client_id = p.patient_id
					WHERE o.item = '$item' AND r.receipt_id = $receipt AND r.active = $oid AND o.insured = 0";

					$retv = mysqli_query($link, $produc);
					if (!$retv) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
						echo '' . $rw['name_consommable'] . ' (' . $rw['quantity'] . '*' . $rw['unityp'] . ') = ' . ($rw['quantity'] * $rw['unityp']) . '<br>';
						$consomable += $rw['quantity'] * $rw['unityp'];
					}
				}



				if ($type == 'med') {
					$produc = "SELECT DISTINCT pr.description
					FROM orders o
					JOIN receipts r ON o.order_id = r.order_id
					JOIN products pr ON o.item = pr.prod_id
					JOIN patients p ON o.client_id = p.patient_id
					WHERE o.item = '$item' AND r.receipt_id=$receipt AND r.active=$oid AND o.insured = 0";
					$retv = mysqli_query($link, $produc);
					if (!$retv) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
						echo '' . $rw['description'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
						$med += $rw['unityp'] * $rw['quantity'];
					}
				}


				if ($type == 'TM') {
					$produc = "SELECT DISTINCT o.item, o.quantity, o.unityp
					FROM orders o
					JOIN receipts r ON o.order_id = r.order_id
					WHERE o.type = 'TM' AND r.receipt_id=$receipt AND r.active=$oid AND o.insured = 0";
					$retv = mysqli_query($link, $produc);
					if (!$retv) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
						if ($item == 'TM-MUSA')
							echo '' . $rw['item'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
						elseif ($insu !== 'MUSA')
							echo 'TM-' . $insu . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
						else
							echo 'TM-Ambulance(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
						$tm += $rw['unityp'] * $rw['quantity'];
					}
				}


				if ($type == 'soins' || $type == 'ambulance' || $type == 'consultation' || $type == 'laboratoire' || $type == 'hospitalisation') {
					
					$produc = "SELECT DISTINCT a.act
					FROM orders o
					JOIN receipts r ON o.order_id = r.order_id
					JOIN acts a ON o.item = a.act_id
					JOIN patients p ON o.client_id = p.patient_id
					WHERE o.type = '$typ'
          			AND o.item = '$item' AND r.receipt_id=$receipt AND r.active=$oid AND o.insured = 0";
					$retv = mysqli_query($link, $produc);
					if (!$retv) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
						if ($item == 10 || $item == 11 || $item == 12 || $item == 113 || $item == 114 || $item == 115 || $item == 110 || $item == 111 || $item == 112 || $item == 127 || $item == 125 || $item == 124 || $item == 126 || $item == 133 || $item == 130 || $item == 131 || $item == 132) {
						} else {
							echo '' . $rw['act'] . '(' . $rw['quantity'] . '*' . $rw['unityp'] . ')=' . $rw['unityp'] * $rw['quantity'] . '<br>';
							$act += $rw['unityp'] * $rw['quantity'];
						}
					}
				}

				if ($type == 'ambulance' && $insu == 'MUSA') {
					$tot = ($row2['quantity'] * $row2['unitp']) / 10;
				} else {
					$tot = $row2['quantity'] * $row2['unityp'];
				}
				// $med += $tot;
				$date = $row2['date'];
				$user = $row2['user_fullname'];
			}
			?>
		</td>
		<td> <?php echo $insu; ?></td>
		<td>
			<strong>
				<?php
				$bt = $med + $tm + $consomable + $act;
				echo $bt . ' RWF';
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