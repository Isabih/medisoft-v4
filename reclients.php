<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<title>.::CLIENTS BY USER::.</title>
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />

<head>
	<script type="text/javascript" language="javascript">
		function getVote1(int) {
			if (window.XMLHttpRequest) {
				// code for IE7+, Firefox, Chrome, Opera, Safari
				xmlhttp = new XMLHttpRequest();
			} else { // code for IE6, IE5
				xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
			}
			xmlhttp.onreadystatechange = function() {
				if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
					document.getElementById("poll1").innerHTML = xmlhttp.responseText;
				}
			}
			xmlhttp.open("GET", "datedetails.php?date=" + int, true);
			xmlhttp.send();
		}

		function stringleng(inputtxt) {
			var field = inputtxt.value;
			if (isNaN(field)) {
				alert("Please Enter a valid date !");
				return false;
				document.form1.date.focus();
			}
		}
	</script>
</head>

<body>
	<?php
	//error_reporting(E_ERROR | E_PARSE);
	include('link.php');
	if (isset($_POST['user']) && ($_POST['date'])) {
		$user = $_POST['user'];
		$date = $_POST['date'];
	}
	echo '<br>';
	echo '<span style="position:absolute;left:10%; color:#FFF; background-color:#000; padding:10px; border-radius:20px;"><CENTER><b>CLIENTS RECEIVED BY </b><u><i>' . $user . '</i></u>&nbsp; <b>ON THE</b> &nbsp;<u><i>' . date('dS/F/Y', strtotime($date)) . '</i></u></CENTER></span><br><br>';
	echo '<div style="position:absolute; width:1000px; left:60px; top:60px; background-image:none; overflow:auto;">';
	echo '<br>';
	echo '<table width="100%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">';

	echo ' <tr bgcolor="skyblue" >
						 <th><center>No</center></th>
                         <th>BENEFICARY</th>
						 <th><center>CODE</center></th>						
                          <!--<td>INSURANCE CODE </td>-->
                           <th colspan=""><center>CAT<c/enter></th>
						  <!-- <td colspan="">CHEF DE F.</td>-->
						   <th colspan=""><center>AGE</center></th>
						   <th colspan=""><center>SEXE</center></th>
						   <!--<td colspan="">REG DATE</td>-->
						   <th width="500px"><center>ITEM</center></th>
						   <!--<td></td>-->';
	//$code=$_POST['client'];
	$i = 0;
	//$date=date('Y-m-d');
	$defper1 = "SELECT DISTINCT r.client_id,beneficiary FROM orders o,receipts r,patients WHERE o.user='$user' AND o.date='$date' ORDER BY r.client_id ASC";
	$retvalper1 = mysqli_query($link, $defper1);
	if (! $retvalper1) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($defrowper1 = mysqli_fetch_array($retvalper1, MYSQLI_ASSOC)) {
		$id = $defrowper1['client_id'];
		$i++;
		if ($i % 2 == 0)
			echo '<tr bgcolor="#D9FFD9">';
		else
			echo '<tr>';
		echo '<form action="" method="post" target="_parent" name="form1" >'; //////////
		echo '<td><center>' . $i . '</center></td>';
		echo '<td width="300px">' . $defrowper1['beneficiary'] . '</td>';
		echo '<td><center>' . $id . '</center></td>';

		$defper = "SELECT * FROM patients WHERE patient_id=$id";
		$retvalper = mysqli_query($link, $defper);
		if (! $retvalper) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
			echo '<td><center>' . 3/*$defrowper['categorie']*/ . '</center></td>';
			echo '<td><center>' . $defrowper['age'] . '</center></td>';
			echo '<td><center>' . $defrowper['sex'] . '</center></td>';
		}
		echo '<td width="300px">';
		$retvalper11 = mysqli_query($link, "SELECT * FROM receipts r,orders o WHERE r.date='$date' AND r.client_id=$id AND o.user='$user'");
		if (! $retvalper11) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($defrowper11 = mysqli_fetch_array($retvalper11, MYSQLI_ASSOC)) {
			$typ = $defrowper11['type'];
			$itm = $defrowper11['item'];

			/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
			if ($typ == 'soins' || $typ == 'ambulance' || $typ == 'consultation' || $typ == 'laboratoire' || $typ == 'hospitalisation') {
				$produc = "SELECT a.act, o.quantity, o.unityp FROM orders o,receipts r,acts a WHERE o.item=a.act_id AND o.item='$itm' AND o.user='$user' AND o.date='$date' AND o.client_id=$id ";
				$retv = mysqli_query($link, $produc);
				if (! $retv) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					echo '-' . $rw['act'] . '(<font color="blue">' . $rw['quantity'] . 'x' . $rw['unityp'] . '</font>)=<b>' . $rw['unityp'] * $rw['quantity'] . '</b><br>';
				}
			}

			if ($typ == 'TM' && $itm !== 'MUSA-TM') {
				$produc = "SELECT o.item, o.quantity, o.unityp, a.act FROM orders o,receipts r,acts a WHERE o.item=a.act_id AND o.type='TM' AND o.item='$itm' AND o.user='$user' AND o.date='$date' AND o.client_id=$id ";
				$retv = mysqli_query($link, $produc);
				if (! $retv) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					echo '-TM-' . $rw['act'] . '(<font color="blue">' . $rw['quantity'] . 'x' . $rw['unityp'] . '</font>)=<b>' . $rw['unityp'] * $rw['quantity'] . '</b><br>';
				}
			}

			if ($typ == 'TM' && $itm == 'MUSA-TM') {
				$produc = "SELECT o.item, o.quantity, o.unityp FROM orders o,receipts r WHERE o.type='TM' AND o.item='MUSA-TM' AND o.user='$user' AND o.date='$date' AND o.client_id=$id ";
				$retv = mysqli_query($link, $produc);
				if (! $retv) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					echo '-' . $rw['item'] . '(<font color="blue">' . $rw['quantity'] . 'x' . $rw['unityp'] . '</font>)=<b>' . $rw['unityp'] * $rw['quantity'] . '</b><br>';
				}
			}

			if ($typ == 'med') {
				$produc = "SELECT pr.description, r.quantity, r.unityp FROM orders o,receipts r,products pr WHERE r.item=pr.prod_id AND r.item='$itm' AND r.user='$user' AND r.date='$date' AND r.client_id=$id";
				$retv = mysqli_query($link, $produc);
				if (! $retv) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					echo '-' . $rw['description'] . '(<font color="blue">' . $rw['quantity'] . 'x' . $rw['unityp'] . '</font>)=<b>' . $rw['unityp'] * $rw['quantity'] . '</b><br>';
				}
			}

			if ($typ == 'Remboursement') {
				$produc = "SELECT  o.quantity, o.unityp,o.item FROM orders o, receipts r WHERE o.item='$itm' AND o.user='$user' AND o.date='$date' AND o.client_id=$id";
				$retv = mysqli_query($link, $produc);
				if (! $retv) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					echo '-' . $rw['item'] . '(<font color="blue">' . $rw['quantity'] . 'x' . $rw['unityp'] . '</font>)=<b>' . $rw['unityp'] * $rw['quantity'] . '</b><br>';
				}
			}

			if ($typ == 'consommable') {
				$produc = "SELECT co.name_consommable, o.quantity, o.unityp FROM orders o,receipt r,consommables co WHERE r.item=co.id AND r.item='$itm' AND r.user='$user' AND r.date='$date' AND r.client_id=$id";
				$retv = mysqli_query($link, $produc);
				if (! $retv) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
					echo '-' . $rw['name_consommable'] . '(<font color="blue">' . $rw['quantity'] . 'x' . $rw['unityp'] . '</font>)=<b>' . $rw['unityp'] * $rw['quantity'] . '</b><br>';
				}
			}
			/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////								
			//echo '-'.$itm.' (<font color="red">'.$defrowper11['quantity'].'</font>)'.'<br>';
		}
		'</td>';
	}
	//}										
	echo '</table>';
	echo '</form>';
	?>
	</div>
</body>

</html>