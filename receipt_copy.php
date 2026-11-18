<script>
	window.print();
</script>
<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
</head>

<body>
	<?php
	include('link.php');
	session_start();
	// error_reporting(E_ERROR | E_PARSE);
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
	$receipt = $_GET['receipt'];
	$client_id = $_GET['client_id'];
	$cname = $_GET['cname'];
	$med1 = "SELECT*  FROM address ";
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
			<?php echo $cname; ?><br />
			-------------------------------------<br />
			<?php
			$products = "
				SELECT 
					r.*, 
					o.type, 
					o.item, 
					o.user, 
					o.insured,
					u.fullname 
				FROM 
					receipts r
				LEFT JOIN 
					orders o ON r.order_id = o.order_id
				LEFT JOIN 
					users u ON o.user = u.id
				WHERE 
					r.receipt_id = $receipt
			";


			$retval = mysqli_query($link, $products);
			if (!$retval) {
				die('Could not get data: ' . mysqli_error($link));
			}

			$tot_insured = 0;
			$tot_not_insured = 0;
			$tm = 0;
			$cons = 0;
			$med = 0;
			$act = 0;

			while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
				$type = $row['type'];
				$item = $row['item'];
				$oid = $row['active'];
				$insured = $row['insured'] ?? 0;

				if ($type === 'consommable') {
					$produc = "
			SELECT c.name_consommable, o.quantity AS qtty, o.unityp, o.insured
			FROM receipts r
			JOIN orders o ON r.order_id = o.order_id
			JOIN consommables c ON o.item = c.id
			WHERE r.receipt_id = $receipt AND r.active = $oid AND o.item = '$item'
		";
				} elseif ($type === 'med') {
					$produc = "
			SELECT p.description, o.quantity AS qtty, o.unityp, o.insured
			FROM receipts r
			JOIN orders o ON r.order_id = o.order_id
			JOIN products p ON o.item = p.prod_id
			WHERE r.receipt_id = $receipt AND r.active = $oid AND o.item = '$item'
		";
				} elseif ($type === 'TM') {
					$produc = "
			SELECT o.item, o.quantity AS qtty, o.unityp
			FROM receipts r
			JOIN orders o ON r.order_id = o.order_id
			WHERE o.type = 'TM' AND r.receipt_id = $receipt AND r.active = $oid
		";
				} elseif (in_array($type, ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'])) {
					$produc = "
			SELECT a.act, o.quantity AS qtty, o.unityp, o.item, o.insured
			FROM receipts r
			JOIN orders o ON r.order_id = o.order_id
			JOIN acts a ON o.item = a.act_id
			WHERE r.receipt_id = $receipt AND r.active = $oid AND o.item = '$item'
		";
				} else {
					continue;
				}

				$retv = mysqli_query($link, $produc);
				if (!$retv) {
					die('Could not get data: ' . mysqli_error($link));
				}

				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					$qtty = $rw['qtty'] ?? 0;
					$unitp = $rw['unityp'] ?? 0;
					$line_total = $qtty * $unitp;

					// Display output depending on type
					if ($type === 'med') {
						echo $rw['description'] . "($qtty*$unitp) = $line_total<br>";
						$med += $line_total;
					} elseif ($type === 'consommable') {
						echo $rw['name_consommable'] . "($qtty*$unitp) = $line_total<br>";
						$cons += $line_total;
					} elseif ($type === 'TM') {
						$itmz = $rw['item'];
						echo ($itmz === 'MUSA-TM' ? 'MUSA-TM' : 'TM') . " ($qtty*$unitp) = $line_total<br>";
						$tm += $line_total;
					} elseif (in_array($type, ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'])) {
						if (!in_array($item, [10, 11, 12, 113, 114, 115, 110, 111, 112, 127, 125, 124, 126, 133, 130, 131, 132])) {
							echo $rw['act'] . "($qtty*$unitp) = $line_total<br>";
						}
						$act += $line_total;
					}

					// Update insured / not insured totals
					$is_insured = $rw['insured'] ?? $insured;
					if ($type !== 'TM') {
						if ($is_insured == 1) {
							$tot_insured += $line_total;
						} else {
							$tot_not_insured += $line_total;
						}
					}
				}

				$date = $row['receipt_date'] ?? 'Unknown';
				$user = $row['fullname'] ?? 'Unknown';
			}
			?>


			<?php
			$total_due = $tot_not_insured + $tm;
			$grand_total = $tot_insured + $tot_not_insured;
			?>

			<strong>INSURED TOTAL: <?php echo number_format($tot_insured, 2); ?> FRW</strong><br />
			<strong>NOT INSURED TOTAL: <?php echo number_format($tot_not_insured, 2); ?> FRW</strong><br />
			<strong>TM: <?php echo number_format($tm, 2); ?> FRW</strong><br />
			<strong>AMOUNT DUE: <?php echo number_format($total_due, 2); ?> FRW</strong><br />
			<strong>GRAND TOTAL: <?php echo number_format($grand_total, 2); ?> FRW</strong><br />


		</font>
	</center>
</body>

</html>