<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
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
	if (!$retvalmed1) {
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
	<h2> RELEVE DE CAISSE DU <?php echo $date ?></h2>
	<table style="font-size:13px; border-collapse: collapse;" width="0" border="1" bordercolor="#999999" cellspacing="0"
		cellpadding="0">
		<tr bgcolor="#CCCCCC">
			<td><strong>No</strong></td>
			<td><strong>CLIENT CODE</strong></td>
			<td><strong>CLIENT NAME</strong></td>
			<td><strong>RECEIPT ID</strong></td>
			<td><strong>INSURANCE</strong></td>
			<td><strong>ITEMS</strong></td>
			<td><strong>TOTAL</strong></td>
			<td><strong>Receptionist</strong></td>
		</tr>

		<?php
		ini_set('memory_limit', '5000M');
		ini_set('max_execution_time', 0);

		$i = 0;
		$gtot = 0;
		$total_paid_all = 0;

		$products = "SELECT DISTINCT r.receipt_id, r.client_id, i.insurance, p.beneficiary
    FROM receipts r
    JOIN patients p ON r.client_id = p.patient_id
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    WHERE r.receipt_date='$date' AND r.active NOT IN(0,2)";

		$retval = mysqli_query($link, $products);
		if (!$retval) {
			die('Could not get data: ' . mysqli_error($link));
		}

		$i = 0;

		while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
			$client_id = $row['client_id'];
			$receipt_id = $row['receipt_id'];

			// Get dettes2 paid and reste
			$dettesQuery = "SELECT SUM(paid) AS total_paid, SUM(reste) AS total_reste 
                    FROM dettes2 
                    WHERE date = '$date' AND client_id = $client_id AND receipt_id = $receipt_id";
			$dettesRes = mysqli_query($link, $dettesQuery);
			$paid = 0;
			$reste = 0;
			if ($dettesRes && $rD = mysqli_fetch_array($dettesRes, MYSQLI_ASSOC)) {
				$paid = (float) ($rD['total_paid'] ?? 0);
				$reste = (float) ($rD['total_reste'] ?? 0);
			}
   

			$isRemboursement = $paid > 0;
			$tot = 0;

			if (!$isRemboursement) {
				// Fetch and calculate items total before deciding to show
				$products1 = "SELECT o.item, o.type, o.unityp, o.quantity, o.order_id, r.receipt_id
            FROM orders o
            JOIN receipts r ON r.order_id = o.order_id
            JOIN patients p ON o.client_id = p.patient_id
            WHERE r.receipt_id = $receipt_id AND o.unityp > 0 AND r.active NOT IN (0,2)
                AND r.client_id = $client_id
                AND ((p.insurance_id = 62 AND o.insured = 1 OR o.insured = 0) OR (p.insurance_id !=62 AND o.insured = 0))
                AND o.deleted = 0 AND r.deleted = 0";

				$retval1 = mysqli_query($link, $products1);
				if ($retval1) {
					while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
						$q = $row1['quantity'];
						$u = $row1['unityp'];
						$tot += $q * $u;
					}
				}
			} else {
				$tot = $paid; // Remboursement only
			}

			if ($paid > 0 || $tot > 0) {
				$i++;
				echo '<tr>';
				echo '<td>' . $i . '</td>';
				echo '<td>' . $client_id . '</td>';
				echo '<td>' . $row['beneficiary'] . '</td>';
				echo '<td>' . $receipt_id . '</td>';
				echo '<td>' . $row['insurance'] . '</td>';
				echo '<td>';

				if($paid == 0 && $reste > 0) {
					
					echo '<span style="color:red;"><strong>Dette</strong></span>';

				}
				elseif ($isRemboursement) {
					echo '<strong>Remboursement</strong>';
					$total_paid_all += $paid;
					$gtot += $reste;
				} else {
					// Display item names now (refetch needed)
					$retval1 = mysqli_query($link, $products1);
					if ($retval1) {
						while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
							$typ = $row1['type'];
							$itm = $row1['item'];
							$q = $row1['quantity'];
							$u = $row1['unityp'];

							$itemLine = "($q x $u = " . ($q * $u) . ")<br>";

							if ($typ == 'consommable') {
								$res = mysqli_query($link, "SELECT name_consommable FROM consommables WHERE id = '$itm'");
								if ($res && $rw = mysqli_fetch_array($res, MYSQLI_ASSOC))
									echo $rw['name_consommable'] . $itemLine;
							} elseif ($typ == 'med') {
								$res = mysqli_query($link, "SELECT description FROM products WHERE prod_id = '$itm'");
								if ($res && $rw = mysqli_fetch_array($res, MYSQLI_ASSOC))
									echo $rw['description'] . $itemLine;
							} elseif (in_array($typ, ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'])) {
								$res = mysqli_query($link, "SELECT act FROM acts WHERE act_id = '$itm'");
								if ($res && $rw = mysqli_fetch_array($res, MYSQLI_ASSOC))
									echo $rw['act'] . $itemLine;
							} elseif ($typ == 'TM') {
								echo "-$itm" . $itemLine;
							} elseif ($typ == 'Remboursement') {
								echo "$itm" . $itemLine;
							}
						}
					}

					$gtot += $tot;
				}

				echo '</td>';
				echo '<td>' . number_format($tot, 2) . '</td>';

				// Receptionist
				echo '<td>';
				$recep = "SELECT DISTINCT u.fullname 
                  FROM orders o 
                  JOIN users u ON o.user = u.id 
                  WHERE o.date = '$date' AND o.client_id = $client_id AND o.date = '$date' AND o.insured = 0 LIMIT 1"; 
				$retval2 = mysqli_query($link, $recep);
				if ($retval2) {
					while ($row2 = mysqli_fetch_array($retval2, MYSQLI_ASSOC)) {
						echo $row2['fullname'];
					}
				}
				echo '</td>';
				echo '</tr>';
			}
		}


		// Dette function
		function dette($date)
		{
			include(__DIR__ . '/link1.php');
			$products = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE date ='$date'";
			$retval = mysqli_query($con, $products);
			if (!$retval) {
				die('Could not get dette: ' . mysqli_error($con));
			}
			$total_dettes = 0;
			while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
				$total_dettes = $row['total_dette'];
			}
			return $total_dettes;
		}

		$detteAmount = dette($date);
		$grandTotal = $gtot + $detteAmount + $total_paid_all;
		?>

		<?php
		// Get total paid and reste (from dettes2) for the given date
		// Get correct total from dettes2
$dette_query = "SELECT SUM(paid) AS total_paid, SUM(reste) AS total_reste FROM dettes2 WHERE date = '$date'";
$dette_res = mysqli_query($link, $dette_query);

$total_paid = 0;
$total_reste = 0;

if ($dette_res && $dette_row = mysqli_fetch_array($dette_res, MYSQLI_ASSOC)) {
    $total_paid = (float) ($dette_row['total_paid'] ?? 0);
    $total_reste = (float) ($dette_row['total_reste'] ?? 0);
}

// ✅ $gtot contains all full-paid items (i.e., who paid immediately)
// So Total en caisse = full payments + partial payments (from dettes2)
$total_en_caisse = $gtot + $total_paid;

// ✅ Total général = total_en_caisse + dette
$total_general = $total_en_caisse + $total_reste;

		?>

		<tr bgcolor="#CCCCCC">
    <td colspan="6"><strong>Total en Caisse</strong></td>
    <td><strong><?php echo number_format($total_en_caisse, 2); ?> FRW</strong></td>
    <td></td>
</tr>
<tr>
    <td colspan="6">Dette</td>
    <td><?php echo number_format($total_reste, 2); ?> FRW</td>
    <td></td>
</tr>
<tr bgcolor="#CCCCCC">
    <td colspan="6"><strong>Total Général</strong></td>
    <td><strong><?php echo number_format($total_general, 2); ?> FRW</strong></td>
	
    <td></td>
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