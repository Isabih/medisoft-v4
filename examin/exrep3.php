<?php
error_reporting(E_ERROR | E_PARSE);
?>
<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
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
	<img src="../img/header.JPG" /><br />
	MINISTRY OF HEALTH<br />
	<?php echo strtoupper($ds); ?> DISTRICT<br />
	<?php echo strtoupper($hc); ?> HC<br />
	<hr>
	<center>
		<h2>
			<?php
			$prod = "SELECT act FROM acts WHERE act_id='$choice' AND type='laboratoire'";
			$retal = mysqli_query($link, $prod);
			if (!$retal) {
				die('Could not get data: ' . mysqli_error($link));
			}
			while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
				$ex = $rod['act'];
				echo strtoupper($ex);
			}
			?>
			REPORT OF THE <u><i><?php echo date('dS-m-Y', strtotime($date1)) ?></i></u> TO THE
			<u><i><?php echo date('dS-m-Y', strtotime($date2)) ?></i></u>
		</h2>
		<table style="font-size:13px; border-collapse: collapse;" width="0" border="1" bordercolor="#999999"
			cellspacing="0" cellpadding="0">
			<tr bgcolor="#CCCCCC">
				<td colspan=""><strong>
						<center>N<sup><u>o</u></sup></center>
					</strong></td>
				<td><strong>
						<center>Names</center>
					</strong></td>
				<td><strong>
						<center>Client ID</center>
					</strong></td>
				<td><strong>D.O.B</strong></td>
				<td><strong>Age</strong></td>
				<td><strong>Sex</strong></td>
				<td><strong>Order Time</strong></td>
				<td colspan="">
					<center><strong>Results</strong></center>
				</td>
				<td><strong>Result Time</strong></td>
				<td><strong>Lab Tech.</strong></td>
				<td><strong>Clinician (consultant)</strong></td>
			</tr>
			<!-- <td><strong><center>Insurance</center></strong></td> -->
			<!-- <td><strong><center>CAT</center></strong></td> -->
			<!-- <td><strong><center>Cellule</center></strong></td> -->
			<!-- <td><strong>District</strong></td> -->
			<!-- <td ><strong>Sector</strong></td> -->
			<!-- <td ><strong>Reg N<sup><u>o</u></sup></strong></td> -->
			<!-- <tr bgcolor="#EFEFEF">
      <td><strong>Ann</strong></td>
      <td><strong>Mens</strong></td>
      <td><strong>Jr</strong></td>
      <td colspan="12"></td>
      <td>TDR</td>
      <td>LAME</td>      
      <td colspan="2"></td>   
    </tr>       -->

			<?php
			$ja = 1;
			$fe = 1;
			$ma = 1;
			$ap = 1;
			$may = 1;
			$jun = 1;
			$jul = 1;
			$aug = 1;
			$sep = 1;
			$oct = 1;
			$nov = 1;
			$dec = 1;
			$ja1 = 1;
			$fe1 = 1;
			$ma1 = 1;
			$ap1 = 1;
			$may1 = 1;
			$jun1 = 1;
			$jul1 = 1;
			$aug1 = 1;
			$sep1 = 1;
			$oct1 = 1;
			$nov1 = 1;
			$dec1 = 1;
			$ja2 = 1;
			$fe2 = 1;
			$ma2 = 1;
			$ap2 = 1;
			$may2 = 1;
			$jun2 = 1;
			$jul2 = 1;
			$aug2 = 1;
			$sep2 = 1;
			$oct2 = 1;
			$nov2 = 1;
			$dec2 = 1;
			$ja3 = 1;
			$fe3 = 1;
			$ma3 = 1;
			$ap3 = 1;
			$may3 = 1;
			$jun3 = 1;
			$jul3 = 1;
			$aug3 = 1;
			$sep3 = 1;
			$oct3 = 1;
			$nov3 = 1;
			$dec3 = 1;

			$a = 1;
			$b = 1;
			$c = 1;
			$d = 1;
			$e = 1;
			$i = 0;
			$prod = "SELECT DISTINCT lab_results.date FROM lab_results,patients WHERE patients.patient_id=lab_results.client_id AND lab_results.exam_id=$choice AND lab_results.date BETWEEN '$date1' AND '$date2' ORDER BY lab_results.date ASC";
			$ret = mysqli_query($link, $prod);
			if (!$ret) {
				die('Could not get data: ' . mysqli_error($link));
			}
			while ($ro = mysqli_fetch_array($ret, MYSQLI_ASSOC)) {
				echo '<tr><td colspan="15" style="text-align:center;"><b><i><font size="+1">' . $dat = $ro['date'] . '</font></i></b></td></tr>';
				// $i=0;	
				$products = "SELECT lab_results.exam_id,lab_results.client_id,lab_results.date,lab_results.time,beneficiary,sex,age,lab_tech,test_id,insurance_code,cellule,village FROM lab_results,patients WHERE patients.patient_id=lab_results.client_id AND lab_results.exam_id=$choice AND lab_results.date ='$dat' ORDER BY lab_results.date ASC";
				$retval = mysqli_query($link, $products);
				if (!$retval) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
					$client_id = $row['patient_id'];
					$date = $row['date'];
					$time = $row['time'];
					$agedate = $row['age'];
					$age = strtotime($agedate);
					$today = date('Y-m-d');
					$years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
					$months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
					$days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
					$insu = $row['insurance_code'];
					// $cat = $row['categorie'];
					$cell = $row['cellule'];
					$village = $row['village'];
					$benef = $row['beneficiary'];
					$sex = $row['sex'];
					$lab_tech = $row['lab_tech'];
					$test_id = $row['test_id'];
					$i++;
					$period = date('F', strtotime($date));
					$year = date('Y', strtotime($date));
					$day = date('d', strtotime($date));

					echo '<tr bgcolor="#FFF"> ';
					echo '<td>' . $i . '</td>
							   <td>' . $benef . '</td>
							   <td>' . $client_id . '</td>
							   <!--<td>' . $insu . '</td>
							   <td>' . $cat . '</td>
							   <td>' . $cell . '</td>
							   <td>' . $village . '</td>-->
							<td>' . $agedate . '</td>
							<td>' . $years . '</td>
							<td>' . $sex . '</td>
                            <td width="150px;" style="text-align:right;padding-right:5px;">&nbsp;';

					$prod = "SELECT orders.time FROM orders,lab_results WHERE orders.client_id='$client_id' AND orders.item=lab_results.exam_id AND orders.client_id=lab_results.client_id AND orders.date='$dat' AND lab_results.test_id=$test_id";
					$retal = mysqli_query($link, $prod);
					if (!$retal) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
						echo $district = $rod['time'];
					}

					echo '</td>
							<!--<td>';
					$prod = "SELECT DISTINCT sector.district FROM patients,sector WHERE patients.patient_id='$client_id' AND patients.district=sector.distrcode";
					$retal = mysqli_query($link, $prod);
					if (!$retal) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
						echo $district = $rod['district'];
					}
					echo '</td>-->
							
							<!--<td>';
					$prod = "SELECT DISTINCT * FROM patients,sector WHERE patients.patient_id='$client_id' AND patients.sector=sector.sector_code";
					$retal = mysqli_query($link, $prod);
					if (!$retal) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
						echo $section = $rod['section'];
					}
					echo '</td>-->					';

					echo '<td style="text-align:center;">';

					$prod = "SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' ORDER BY lab_results.date ASC";
					$retal = mysqli_query($link, $prod);
					if (!$retal) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
						$result = $rod['pos_neg_result'];
						$comment = $rod['comment'];

						if ($result == '3') {
							echo '<font color="#00CC00">Negatif</font>';
						} elseif ($result == '1') {
							echo '<font color="#FF0000">Positif</font>';
						} elseif ($result == '2') {
							echo '<font color="#0033FF">' . $comment . '</font>';
						} else {
							echo '<font color="#3033FF">' . $result . '</font>';
						}
					}

					echo '</td>';
					echo '<td width="150px;" style="text-align:center;padding-right:5px;">';
					$prod = "SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' ORDER BY lab_results.date ASC";
					$retal = mysqli_query($link, $prod);
					if (!$retal) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
						//  $result=$rod['pos_neg_result']; 
						$labtime = $rod['time'];

						// if($result=='3')
						// 			{
						// 			echo '<font color="#00CC00">Negatif</font>';	
						// 			}
						// 			elseif($result=='1')
						// 			{
						// 				echo '<font color="#FF0000">Positif</font>';	
						// 			}
						// 			else
						// 			{
						echo '<font color="">&nbsp;' . $labtime . '</font>';
						// }
					}
					echo '</td>
							<td>';
					$prod = "SELECT * FROM users WHERE id='$lab_tech'";
					$retal = mysqli_query($link, $prod);
					if (!$retal) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
						echo $lab_tec = $rod['fullname'];
					}
					echo '</td>                            
							<td>';
					$prod = "SELECT DISTINCT * FROM lab_results,orders WHERE lab_results.client_id=orders.client_id AND lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' AND orders.type='laboratoire' ORDER BY lab_results.date ASC";
					$retal = mysqli_query($link, $prod);
					if (!$retal) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
						$user = $rod['user'];
					}
					$prod = "SELECT * FROM users WHERE id='$user'";
					$retal = mysqli_query($link, $prod);
					if (!$retal) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
						echo $use = $rod['fullname'];
					}
					echo '</td>							
						  </tr>';
				}
			}
			?>
		</table>
	</center>
</body>

</html>