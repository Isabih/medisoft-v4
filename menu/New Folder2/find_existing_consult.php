<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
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
	<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
		<tr bgcolor="#CCCCCC">
			<td>BENEFICARY</td>
			<td>CODE</td>
			<td colspan="">CAT</td>
			<td colspan="">AGE</td>
			<td colspan="">SEX</td>
		</tr>
			<?php
				// ========Mustapha code================
				require('../pcmi/pcmi.class.php');
				
				$cashFile ='../../database'.DIRECTORY_SEPARATOR.'register.json';
				$data = array(); 
				//======================================
				
				$code = $_REQUEST['client'];
				$i = 0;
				$time = date('Y-m-d');
				$defper = "SELECT client_id,sex,age,CURDATE(),TIMESTAMPDIFF(YEAR,age,CURDATE()) AS agee,
				insurance_code,categorie,beneficiary,insurance,department_aff,chef,famille,village,cellule,sector
				FROM clients 
				WHERE time>$time AND  insurance_code ='$code' OR client_id='$code' OR beneficiary LIKE'%$code%'  
				ORDER BY client_id DESC LIMIT 1000 ";
				$retvalper = mysqli_query($link, $defper);
				if (!$retvalper) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
					$id = $defrowper['client_id'];
					$bene=$defrowper['beneficiary'];
					$cat=$defrowper['categorie'];
					$age=$defrowper['agee'];
					$insurance_code=$defrowper['insurance_code'];
					$sex=$defrowper['sex'];
					$chef=$defrowper['chef'];
					$sector2=$defrowper['sector'];
						$defper7 = "SELECT section FROM sector WHERE sector_code=$sector2";
						$retvalper7 = mysqli_query($link, $defper7);
						if (!$retvalper7) {	die('Could not get data: ' . mysqli_error($link));	}
						while ($defrowper7 = mysqli_fetch_array($retvalper7, MYSQLI_ASSOC)) {
							$sector=$defrowper7['section'];
						}
					$cellule=$defrowper['cellule'];
					$village=$defrowper['village'];
					$famile=$defrowper['famille'];
					$insurance=$defrowper['insurance'];
					$dep=$defrowper['department_aff'];
					$today=date('Y-m-d');
					$period = date("F-Y", strtotime($today));
					$i++;
					if ($i % 2 == 0)
					echo '<tr bgcolor="#D9FFD9">';
					else
					echo '<tr>'; 
			?>
			<form action="consultation.php" method="post" target="_parent" name="form1">
				<td><?= $bene ?></td>
				<td><?= $id ?></td>
				<td><?= $cat ?></td>
				<td><?= $age ?></td>
				<td><?= $sex ?></td>
				<td>
					<input type="hidden" name="code" value="<?= $id ?>">
					<input type="hidden" name="service" value="<?= $service ?>">
					<input type="text" name="date" size="8" value="<?= date('Y-m-d') ?>" autofocus="autofocus" />
				</td>
				<td><button class="button"><span>Ok </span></button></td>
				<td><div id="poll1"></div></td>
			</form>
		</tr>
	<?php 
		} 
		// if($insurance=="MUSA"){
		
		$time = date('Y-m-d H:i:s');
		
		if(file_exists($cashFile)){
			
			$info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>0,"verified"=>0,"done"=>0,"served"=>0,"voucher_no"=>0]];
			$ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[]];
			$de=['informations'=>$info,'musa_tm'=>[],'opd'=>[],'pcmi_white'=>[],'pcmi_red'=>[],'pcmi_yellow'=>[],'medicines'=>[],'medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[],'verification'=>$ve];
			$data=["client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,
			"age"=>$age,"cat"=>$cat,"dep"=>$dep,'last_served'=>$today,'items'=>$de];
			
			$pcmi = new Pcmi('../../database/register.json');
			
			$pcmi->insertNewClient($data);
			 
		}else{
			$info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>0,"verified"=>0,"done"=>0,"served"=>0]];
			$ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[]];
			$de=['informations'=>$info,'musa_tm'=>[],'opd'=>[],'pcmi_white'=>[],'pcmi_red'=>[],'pcmi_yellow'=>[],'medicines'=>[],'medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[],'verification'=>$ve];
			$data[]=["id"=>1,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,
			"age"=>$age,"cat"=>$cat,"dep"=>$dep,'last_served'=>$today,'items'=>$de];
			$json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
			$fh = fopen($cashFile, 'w');
			fwrite($fh,$json);
			fclose($fh);
			echo $json;
		}
		// }
	?>
</body>

</html>