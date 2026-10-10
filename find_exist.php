<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta http-equiv="refresh" content="" />

	<style>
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
	</style>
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
	include(__DIR__ . '/link.php');
	//error_reporting(E_ERROR | E_PARSE);
	echo '<table width="100%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">

						<tr bgcolor="#CCCCCC" ><td colspan="8">';

	//$code=$_POST['client'];  
	$i = 0;
	$date = date('Y-m-d');
	$defper3 = "SELECT count(DISTINCT client_id) FROM orders WHERE done = 0 AND  quantity > 0 AND date='$date' AND type='med'";
	$retvalper3 = mysqli_query($link, $defper3);
	if (!$retvalper3) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($defrowper3 = mysqli_fetch_array($retvalper3, MYSQLI_ASSOC)) {
		echo '<h4><center>[<font color="red"> ' . $defrowper3['count(DISTINCT client_id)'] . ' </font>]waiting</center></h4>';
	}

	echo '</td>	</tr>
						 <tr bgcolor="skyblue" >
						 <th>No</th>
                         <th>BENEFICARY</th>
						 <th>CODE</th>
						
                          <!--<td>INSURANCE CODE </td>-->
                           <th colspan="">CAT</th>
						  <!-- <td colspan="">CHEF DE F.</td>-->
						   <th colspan="">AGE</th>
						   <th colspan="">SEX</th>
						   <!--<td colspan="">REG DATE</td>-->
						   <td></td>
						   <td></td>
						   ';

	//$code=$_POST['client'];
	$i = 0;
	$date = date('Y-m-d');

	$defper1 = "SELECT DISTINCT client_id FROM orders WHERE done= 0 AND quantity > 0 AND date='$date' AND type='med'";
	$retvalper1 = mysqli_query($link, $defper1);
	if (!$retvalper1) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($defrowper1 = mysqli_fetch_array($retvalper1, MYSQLI_ASSOC)) {
		$k = $defrowper1['client_id'];

		$defper = "SELECT * FROM patients WHERE patient_id='$k'";
		$retvalper = mysqli_query($link, $defper);
		if (!$retvalper) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
			$id = $defrowper['client_id'];
			$insu = $defrowper['insurance'];
			$i++;

			if ($i % 2 == 0)
				echo '<tr bgcolor="#D9FFD9">';

			else
				echo '<tr>';
			echo '<form action="pharmacyx.php" method="post" target="_parent" name="form1" >'; //////////
			echo '<td>' . $i . '</td>';
			echo '<td>' . $defrowper['beneficiary'];
			if ($insu == 'MUSA') {
				$qry = "SELECT status FROM orders WHERE date='$date' AND client_id=$id AND status!=1 LIMIT 1";
			} else {
				$qry = "SELECT status FROM orders WHERE date='$date' AND client_id=$id AND status='finished' LIMIT 1";
			}
			$re = mysqli_query($link, $qry);
			if (!$re) {
				die('Could not get data: ' . mysqli_error($link));
			}
			if (mysqli_num_rows($re) == 0) {
			} else {
				echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<font color="red">Didn\'t Pay</font>';
			}
			echo '</td>';
			echo '<td><center>' . $id . '</center></td>';
			echo '<td><center>' . $defrowper['categorie'] . '</center></td>';
			echo '<td>' . $defrowper['age'] . '</td>';
			echo '<td><center>' . $defrowper['sex'] . '</center></td>';
		}

		$defper3 = "SELECT count(item) FROM orders WHERE client_id=$k AND done= 0 AND quantity > 0 AND date='$date' AND type='med'";
		$retvalper3 = mysqli_query($link, $defper3);
		if (!$retvalper3) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($defrowper3 = mysqli_fetch_array($retvalper3, MYSQLI_ASSOC)) {
			echo '<td><input type="hidden" name="code" value="' . $id . '">
<input type="hidden" name="date" size="8" value="' . date('Y-m-d') . '" autofocus="autofocus"/>
</td>';
			echo ' <td>
<center>
<button class="button" type="submit" id="myCheck"  onclick="switchVisible();myFunction()" >
<span>+ </span></center></button></td>';
			//echo' <td><span style="background-color: #B7DBFF;" id="poll1"></span></td>';
			echo '</form>';
			echo '</tr>';
		}
	}
	echo '</table>';
	echo '</form>';
	?>


</body>

</html>