<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<script type="text/javascript" language="javascript">
		function getVote1(int) {
			if (window.XMLHttpRequest) {
				// code for IE7+, Firefox, Chrome, Opera, Safari
				xmlhttp = new XMLHttpRequest();
			} else { // code for IE6, IE5
				xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
			}
			xmlhttp.onreadystatechange = function () {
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

<body><br>
	<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
		<tr bgcolor="#CCCCCC">
			<td><b>BENEFICARY</b></td>
			<td><b>CODE</b></td>
			<td colspan=""><b>CAT</b></td>
			<td colspan=""><b>AGE</b></td>
			<td colspan=""><b>SEX</b></td>
			<td colspan="2"></td>
		</tr>
		<?php
		$code = $_REQUEST['client'];
		$i = 0;
		$time = date('Y-m-d');
		$defper = "SELECT client_id,sex,age,CURDATE(),TIMESTAMPDIFF(YEAR,age,CURDATE()) AS agee,
				insurance_code,categorie,beneficiary,insurance,department_aff,chef,famille,village,cellule,sector
				FROM clients 
				WHERE time>$time AND  insurance_code ='$code' OR client_id='$code' OR beneficiary LIKE'%$code%'  
				ORDER BY client_id DESC LIMIT 20 ";
		$retvalper = mysqli_query($link, $defper);
		if (!$retvalper) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
			$id = $defrowper['client_id'];
			$bene = $defrowper['beneficiary'];
			$cat = $defrowper['categorie'];
			$age = $defrowper['agee'];
			$agedate = $defrowper['age'];
			$insurance_code = $defrowper['insurance_code'];
			$sex = $defrowper['sex'];
			$chef = $defrowper['chef'];
			$sector2 = $defrowper['sector'];
			$defper7 = "SELECT section FROM sector WHERE sector_code=$sector2";
			$retvalper7 = mysqli_query($link, $defper7);
			if (!$retvalper7) {
				die('Could not get data: ' . mysqli_error($link));
			}
			while ($defrowper7 = mysqli_fetch_array($retvalper7, MYSQLI_ASSOC)) {
				$sector = $defrowper7['section'];
			}
			$cellule = $defrowper['cellule'];
			$village = $defrowper['village'];
			$famile = $defrowper['famille'];
			$insurance = $defrowper['insurance'];
			$dep = $defrowper['department_aff'];
			$today = date('Y-m-d');
			$period = date("F-Y", strtotime($today));
			// $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
			// $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
			$days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
			$birthDate = new DateTime($agedate);
			$currentDate = new DateTime();
			$ageDifference = $currentDate->diff($birthDate);
			$years = $ageDifference->y;
			$months = $ageDifference->m;
			$ageInYears = $years + ($months / 12);
			$imyaka = number_format($ageInYears, 1);
			$i++;
			if ($i % 2 == 0)
				echo '<tr bgcolor="#D9FFD9">';
			else
				echo '<tr>';
			if ($days <= 6) {
				echo '<form action="pcmi-yellow.php?service=' . $service . '" method="post" target="_parent" name="form1">';
			} elseif ($days >= 7 && $months < 2) {
				echo '<form action="pcmi-red.php?service=' . $service . '" method="post" target="_parent" name="form1">';
			} elseif ($months >= 2 && $imyaka <= 5) {
				echo '<form action="../pcmi/pcmi.php?service=' . $service . '" method="post" target="_parent" name="form1">';
			}

			if ($imyaka >= 5 && $service == 1) {
				echo '<form action="../opd/opd-ncds.php?service=' . $service . '" method="post" target="_parent" name="form1">';
			} elseif ($imyaka >= 5 && $service == 10) {
				echo '<form action="../opd/opd-ncds.php?service=' . $service . '" method="post" target="_parent" name="form1">';
			}

			?>
			<!-- <form action="consultation.php" method="post" target="_parent" name="form1"> -->
			<td><?= strtoupper($bene) ?></td>
			<td style="padding-right:2px;text-align:right;"><?= $id ?></td>
			<td style="padding-right:2px;text-align:center;"><?= $cat ?></td>
			<td style="padding-right:2px;text-align:right;"><?= $imyaka ?></td>
			<td style="padding-right:2px;text-align:center;"><?= $sex ?></td>
			<td>
				<input type="hidden" name="code" value="<?= $id ?>">
				<input type="hidden" name="service" value="<?= $service ?>">
				<input type="date" name="date" size="8" value="<?= date('Y-m-d') ?>" autofocus="autofocus" />
			</td>
			<td><button class="button"><span>Ok </span></button></td>
			<td>
				<div id="poll1"></div>
			</td>
			</form>
			</tr>
			<?php
		}
		?>


</body>

</html>