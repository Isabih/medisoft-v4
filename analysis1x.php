<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<meta http-equiv="refresh" content="">
	<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link href="dist/css/style.min.css" rel="stylesheet">
	<link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
	<title>.::MEDICAMENTS</title>
	<?php
	error_reporting(E_ERROR | E_PARSE);
	session_start();
	if (!$_SESSION['valid_user']) {
		header("Location: login.php");
		exit;
	}
	?>
	<?php
	include('link.php');
	ini_set('memory_limit', '5000M');
	ini_set('max_execution_time', 0);
	$tdue = 0;
	function gaby($insu, $code, $date, $cat)
	{
		include('link1.php');
		$tottm = 0;
		$tot_insured = 0;
		$tot_not_insured = 0;
		$tot = 0;
		global $due;
		$due = 0;
		$histo = "SELECT * FROM orders WHERE client_id=$code AND date='$date' AND status !=1"; // get the date 
		$retval1 = mysqli_query($con, $histo);
		if (!$retval1) {
			die('Could not get data: ' . mysqli_error($con));
		}
		while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
			$verified = $row1['verified'];
			$item = $row1['item'];
			$type = $row1['type'];
			$qtty = $row1['quantity'];
			$order = $row1['order_id'];
			$unitp = $row1['unityp'];
			$tot += $row1['unityp'] * $qtty;

			if ($row1['insured'] == 1 && $insu !== 'MUSA' && $insu !== 'PRIVE') {
				$tot_insured += $row1['unityp'] * $qtty;
			}

			if ($row1['insured'] == 1 && $type == 'ambulance' && $cat == 1) {
				$tot_insured = 0;
			} elseif ($row1['insured'] == 1 && $type == 'ambulance' && $cat > 0 && $cat > 1 && $insu == 'MUSA') {
				$tot_insured += ($row1['unityp'] * $qtty) / 10;
			} elseif ($row1['insured'] == 1 && $type == 'ambulance') {
				$tot_insured += $row1['unityp'] * $qtty;
			} elseif ($row1['insured'] == 0) {
				$tot_not_insured += $row1['unityp'] * $qtty;
			} elseif ($type == 'TM') {
				$tottm += $row1['unityp'] * $qtty;
			}
			if ($cat == 1 && $insu == 'MUSA' && $type == 'ambulance') {
			} elseif ($cat !== 1 && $insu == 'MUSA' && $type == 'ambulance') {
				$produc = "SELECT a.act,o.quantity,o.unityp,o.user,fullname FROM orders o
				INNER JOIN acts a ON o.item=a.act_id
				INNER JOIN users u ON o.user=u.id 
				WHERE o.item='$item' AND o.client_id='$code' AND o.date='$date' AND o.status=0 AND o.deleted=0";
				// users o,acts a,orders o WHERE o.user=users.id AND o.item=a.act_id AND o.item='$item' AND o.client_id='$code' AND o.date='$date' AND o.status=0";
				// $produc = "SELECT acts.act,orders.quantity,orders.unityp,orders.user,fullname FROM users,orders,acts WHERE orders.user=users.id AND orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
				$retv = mysqli_query($con, $produc);
				if (!$retv) {
					die('Could not get data:' . mysqli_error($con));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					$usr = $rw['fullname'];
					echo '-TM Ambulance(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')x10%=' . ($rw['quantity'] * $rw['unityp']) * 0.1 . '(<font color="blue"> ' . strtoupper($usr) . '</font>)<br>';
				}
			} elseif ($insu !== 'MUSA' && $type == 'ambulance') {
				$produc = "SELECT a.act,o.quantity,o.unityp,o.user,fullname FROM orders o
				INNER JOIN acts a ON o.item=a.act_id
				INNER JOIN users u ON o.user=u.id 
				WHERE o.item='$item' AND o.client_id='$code' AND o.date='$date' AND o.status=0 AND o.deleted=0";
				// $produc = "SELECT acts.act,orders.quantity,orders.unityp,orders.user,fullname FROM users,orders,acts WHERE orders.user=users.id AND orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
				$retv = mysqli_query($con, $produc);
				if (!$retv) {
					die('Could not get data:' . mysqli_error($con));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					$usr = $rw['fullname'];
					echo '-' . $rw['act'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . '(<font color="blue"> ' . strtoupper($usr) . '</font>)<br>';
				}
			}

			if ($type == 'soins' || $type == 'consultation' || $type == 'laboratoire' || $type == 'hospitalisation') {
				$produc = "SELECT a.act,o.quantity,o.unityp,o.user,fullname FROM orders o
				INNER JOIN acts a ON o.item=a.act_id
				INNER JOIN users u ON o.user=u.id 
				WHERE o.item='$item' AND o.client_id='$code' AND o.date='$date' AND o.status=0";
				// $produc = "SELECT acts.act,orders.quantity,orders.unityp,orders.user,fullname,orders.insured FROM users,orders,acts WHERE orders.user=users.id AND orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
				$retv = mysqli_query($con, $produc);
				if (!$retv) {
					die('Could not get data:' . mysqli_error($con));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					if ($item == 10 || $item == 11 || $item == 12 || $item == 108 || $item == 109 || $item == 113 || $item == 114 || $item == 115 || $item == 110 || $item == 111 || $item == 112 || $item == 127 || $item == 125 || $item == 124 || $item == 126 || $item == 133 || $item == 130 || $item == 131 || $item == 132) {
					} else {
						$usr = $rw['fullname'];
						if($rw['insured']==0 && $insu=='PRISONER')
						act_item($rw,$usr);
						elseif($rw['insured']==0 && $insu=='Save the Children')
						act_item($rw,$usr);
						elseif($rw['insured']==0 && $insu=='MUSA')
						act_item($rw,$usr);
						elseif($insu=='UR')
						act_item($rw,$usr);
						elseif($insu=='UBF')
						act_item($rw,$usr);
						elseif($insu=='GBV')
						act_item($rw,$usr);
						elseif($insu=='PRIVE')
						act_item($rw,$usr);
						elseif($insu=='RSSB')
						act_item($rw,$usr);
						elseif($insu=='MMI')
						act_item($rw,$usr);
					}
				}
			}

			if ($type == 'med') {
				$produc ="SELECT O.item,pr.description,o.quantity,o.unityp,o.user,fullname,orders.insured FROM orders o
				INNER JOIN products pr ON o.item=pr.prod_id
				INNER JOIN users u ON o.user=u.id 
				WHERE o.item='$item' AND o.client_id='$code' AND o.date='$date' AND o.status=0 AND o.item NOT IN(288)AND o.deleted=0";
				// $produc = "SELECT products.description,orders.quantity,orders.unityp,orders.user,fullname,orders.insured FROM users,orders,products WHERE orders.user=users.id AND orders.item=products.prod_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
				$retv = mysqli_query($con, $produc);
				if (!$retv) {
					die('Could not get data:' . mysqli_error($con));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					$usr = $rw['fullname'];
					if($rw['insured']==0 && $insu=='PRISONER')
					med_item($rw,$usr);
					elseif($rw['insured']==0 && $insu=='Save the Children')
					med_item($rw,$usr);
					elseif($rw['insured']==0 && $insu=='MUSA')
					med_item($rw,$usr);
					elseif($insu=='UR')
					med_item($rw,$usr);
					elseif($insu=='UBF')
					med_item($rw,$usr);
					elseif($insu=='GBV')
					med_item($rw,$usr);
					elseif($insu=='PRIVE')
					med_item($rw,$usr);
					elseif($insu=='RSSB')
					med_item($rw,$usr);
					elseif($insu=='MMI')
					med_item($rw,$usr);
				}
			}

			if ($type == 'consommable') {
				$produc = "SELECT consommables.name_consommable,orders.quantity,orders.unityp,orders.user,fullname,orders.insured FROM users,orders,consommables WHERE orders.user=users.id AND orders.item=consommables.id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status!=1 AND orders.order_id='$order' AND item NOT IN(288) AND orders.deleted=0";
				$retv = mysqli_query($con, $produc);
				if (!$retv) {
					die('Could not get data:' . mysqli_error($con));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					$usr = $rw['fullname'];
					if($rw['insured']==0 && $insu=='PRISONER')
					conso_item($rw,$usr);
					elseif($rw['insured']==0 && $insu=='Save the Children')
					conso_item($rw,$usr);
					elseif($rw['insured']==0 && $insu=='MUSA')
					conso_item($rw,$usr);
					elseif($insu=='UR')
					conso_item($rw,$usr);
					elseif($insu=='UBF')
					conso_item($rw,$usr);
					elseif($insu=='GBV')
					conso_item($rw,$usr);
					elseif($insu=='PRIVE')
					conso_item($rw,$usr);
					elseif($insu=='RSSB')
					conso_item($rw,$usr);
					elseif($insu=='MMI')
					conso_item($rw,$usr);
				}
			}
			if ($type == 'TM') {
				$produc = "SELECT o.item,o.quantity,o.unityp,o.user,fullname 
				FROM orders o
				INNER JOIN users u ON o.user=u.id 
				WHERE o.item='$item' AND o.client_id='$code' AND o.date='$date' AND o.status=0 AND o.deleted=0";
				// WHERE orders.user=users.id AND orders.type='TM' AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0 AND orders.deleted=0";
				$retv = mysqli_query($con, $produc);
				if (!$retv) {
					die('Could not get data:' . mysqli_error($con));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					$usr = $rw['fullname'];
					echo '-' . $rw['item'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . '(<font color="blue"> ' . strtoupper($usr) . '</font>)<br>';
				}
			}
		}
		if ($insu == 'MUSA') {
			$ticket = $tottm;
			if ($cat == 1)
				$due = $tot_not_insured;
			else
				$due = $tot_not_insured + $tot_insured;
		} elseif ($insu == 'PRIVE') {
			$due = $tot;
		}elseif ($insu == 'RSSB') {
			$due = $tot;
		} elseif ($insu == 'MMI') {
			$due = $tot;
		}elseif ($insu == 'Save the Children') {
			$due = $tot_not_insured;
		} elseif ($insu == 'PRISONER') {
			$due = $tot_not_insured;
		} else {
			$ticket = $tot_insured * ($cat / 100);
			$due = $ticket + $tot_not_insured;
		}
	}

	function conso_item($rw,$usr){
		echo '-' . $rw['name_consommable'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . '(<font color="blue"> ' . strtoupper($usr) . '</font>)<br>';
	}

	function med_item($rw,$usr){
		echo '-' . $rw['description'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . '(<font color="blue"> ' . strtoupper($usr) . '</font>)<br>';
	}

	function act_item($rw,$usr){
		echo '-' . $rw['act'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . '(<font color="blue"> ' . strtoupper($usr) . '</font>)<br>';
	}
	?>
</head>
<body>
	<table width="0" bgcolor="#CCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
		<form action="analysis1x.php" method="post">
			<tr>
				<td>&nbsp;DATE:&nbsp;&nbsp; </td>
				<td><input class="form-control border border-secondary" type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="p1"></td>
				<td><button class="btn btn-success m-1"><span>OK</span></button></td>
			</tr>
		</form>
	</table><br>
  <div class="col-md-5 form-group d-flex mt-2">
    <input type="text" class="form-control border border-warning" placeholder="Search " id="searchInput">
  </div>
	<div class="">
		<table width="100%" border="1" style="font-size:15px; border-collapse: collapse;">
			<?php
			if (isset($_POST['p1'])) {
				$p1 = $_POST['p1'];
				echo '<tr bgcolor="#FFFFFF"><td colspan="7"> <font color="#FF0000"><strong><center>NOT PAID ITEMS OF THE ' . $p1 . '</center></strong></font></td></tr>';
			} else {
				echo '<tr bgcolor="#FFFFFF"><td colspan="7"> <font color="#FF0000"><strong><center>TODAY\'S NOT PAID ITEMS</center></strong></font></td></tr>';
			}
			?>
			<tr bgcolor="#CCCCCC">
				<td><strong>No</strong></td>
				<td><strong>CODE</strong></td>
				<td><strong>BENEFICIARY</strong></td>
				<td><strong>INSURANCE</strong></td>
				<td><strong>ITEMS</strong></td>
				<td><strong>TOTAL TO BE PAID<br />(TM+not insured items)</strong></td>
				<?php
				if ($_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') {
					echo '<td><strong>Clear</strong></td>';
				}
				?>
			</tr>
      <tbody id="tableBody">
			<?php
			
			if (isset($_POST['p1'])) {
				$p1 = $_POST['p1'];
			} else {
				$p1 = date('Y-m-d');
			}
			echo $p;
			// $from_orders=mysqli_query($link,"SELECT DISTINCT client_id FROM orders WHERE date='2024-04-16' AND status !=1 AND insured = 0 AND item NOT IN(288)");
			// while ($row_order=mysqli_fetch_array($from_orders)) {
			// 	$code=$row_order["client_id"];
			/*AND item NOT IN(288)*/ 
				$i = 0;
				$analy = "SELECT DISTINCT clients.client_id,clients.categorie, clients.beneficiary,clients.insurance, orders.date FROM clients, orders WHERE clients.client_id=orders.client_id AND orders.date='$p1' AND item NOT IN(288) AND orders.status!=1 ORDER BY orders.date DESC";
				$retvalanaly = mysqli_query($link, $analy);
				if (!$retvalanaly) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
					$code = $rowanaly['client_id'];
					$insu = $rowanaly['insurance'];
					$date = $rowanaly['date'];
					$cat = $rowanaly['categorie'];
					$i++;
					if ($i % 2 == 0)
						echo '<tr bgcolor="#F1F1F1">';
					else
						echo '<tr bgcolor="">';
					echo '<td>' . $i . '</td>';
					echo ' <td>' . $rowanaly['client_id'] . '</td>';
					echo '<td>' . $rowanaly['beneficiary'] . '</td>';
					echo '<td>' . $rowanaly['insurance'] . '</td>';
					echo '<td>'; //items				
					gaby($insu, $code, $date, $cat);
					echo '</td>';
					echo '<td>' . round($due,1). 'FRW'.'</td>';

					if ($_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') {
						echo '<td>					  
						<form action="detail/details.php?client_id='.$code.'&date='.$date.'&service='.$service.'" method="post" target="_blank">
						<input type="hidden" name="code" value="' . $code . '" >
						<input type="hidden" name="date" value="' . $date . '" >
						<input type="hidden" name="loss" value="1" >
						<button style="" class="btn btn-info m-1" ><span>CLEAR</span></button>
						</form>					  
						</td>';
					}
					$tdue += $due;
				}
			// }
			if ($_SESSION['acc'] !== 'accountant' && $_SESSION['titu'] !== 'titulaire' && $_SESSION['adm'] !== 'admin') {
				echo '<span style="color:green; font-size:20px;"><b>To Clear a Loss you need Accountant' . "'" . 's or Titulaire' . "'" . 's permission!</b></span>';
			}
			echo '</tr>';
			?>
		</table>
	</div><br />
	<?php if ($tdue >= 1) ?>
	<h4>MANQUANT(LOSSes):<font color="#FF0000"><?php echo round($tdue,1); ?> FRW</font>
	</h4>
	<?php
		/////////////////////////////////////////////////////////////////////////////////////////////////////////////////
		if ($_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') {
			$user = $_SESSION['name'];
			$yester_date = date('Y-m-d', strtotime("-1 day"));
			$p2 = $_POST['p2'];
		}
	?>
	<script type="text/javascript" src="js/jquery.js"></script>
	<script type="text/javascript" src="js/bootstrap.js"></script>
	<script type="text/javascript" src="lib/search.js"></script>
	<script>
		$(document).ready(function() {
			$('#brand').change(function() {
				var brand_id = $(this).val();
				$.ajax({
					url: "load_data.php",
					method: "POST",
					data: {
						brand_id: brand_id
					},
					success: function(data) {
						$('#show_product').html(data);
					}
				});
			});
		});
	</script>
</body>

</html>