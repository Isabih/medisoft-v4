<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
	<style>
		.button2 {
			border: hidden;
			display: inline-block;
			border-radius: 4px;
			background-color: #096;
			color: #FFFFFF;
			text-align: center;
			font-size: 16px;
			padding: 10px;
			width: auto;
			transition: all 0.5s;
			cursor: pointer;
			margin: 2px;
		}

		.button2 span {
			cursor: pointer;
			display: inline-block;
			position: relative;
			transition: 0.5s;
		}

		.button2 span:after {
			content: '+';
			position: absolute;
			opacity: 0;
			top: 0;
			right: -20px;
			transition: 0.5s;
		}

		.button2:hover span:after {
			opacity: 1;
			right: 0;
		}

		.test:hover {
			background-color: #F4F4F4;
		}

		input,
		select {
			border: 1px solid #069;
			height: 22px;
			padding-left: 30px;
			font-size: 16px;
		}
	</style>
</head>

<body>
	<?php
	include('../link.php');
	error_reporting(E_ERROR | E_PARSE);
	if (isset($_REQUEST['product'])) {
		$code = $_REQUEST['product'];
		$id = $_REQUEST['id'];
		$date1 = $_REQUEST['date'];
		$date = date('Y-m-d', strtotime($date1));
		$insu1 = $_REQUEST['insu'];
		$service = $_REQUEST['service'];
		switch ($insu1) {
			case "1":
				$insu = 'MUSA';
				break;
			case "2":
				$insu = 'MEDIPLAN';
				break;
			case "3":
				$insu = 'SANLAM';
				break;
			case "4":
				$insu = 'RADIANT';
				break;
			case "5":
				$insu = 'RSSB';
				break;
			case "6":
				$insu = 'MMI';
				break;
			case "7":
				$insu = 'UR';
				break;
			case "8":
				$insu = 'INDIGENT';
				break;
			case "9":
				$insu = 'COMPASSION';
				break;
			case "10":
				$insu = 'PRIVE';
				break;
			case "11":
				$insu = 'PRIME';
				break;
			case "12":
				$insu = 'EDEN CARE';
				break;
			default:
		}

		// $clt = json_decode(file_get_contents('../../database/tables/products.json'));
		// $i=0;		
		// echo'<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
		// <tr bgcolor="#CCCCCC" >
		// <td style="width:500px;"><center>MEDICINES</center></td>';
		// $i=0;
		// foreach($clt as $medi):
		// 	if (preg_match('/\b'.$medi->name.'\b/', $medi->name)) : 
		// 		$i++;					 					 
		// 		if ($i%2==0)
		// 		echo'<tr bgcolor="#D9FFD9">';					
		// 		else
		// 		echo'<tr>';				  
		// 		echo' <td><a href="medoc.php?product='.$medi->id.'&date='.$date.'&id='.$id.'&insu='.$insu.'&service='.$service.'"><span class="button">'.$medi->act.' ----- '.$medi->act.'Frw</span></a></td>';				   			  				   
		// 		echo'</tr>';   				   				        						   														  
		// 	endif;
		// endforeach;		
		// echo'</table>';
		// echo'</form>';
		$defper = "SELECT * FROM acts WHERE act_id='$code' OR act LIKE'%$code%'  LIMIT 1";
		$retvalper = mysqli_query($link, $defper);
		if (!$retvalper) {
			die('Could not get data: ' . mysqli_error($link));
		}
		if (mysqli_num_rows($retvalper) > 0) {
			while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
				$sid = $defrowper['act_id'];
			}
			if (!empty($sid)) {
				echo '<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
				<tr bgcolor="#CCCCCC" >
				<td style="width:500px;"><center>ACTES</center></td>';
				$i = 0;
				$defper = "SELECT * FROM acts WHERE act_id ='$code' OR act LIKE'%$code%'  ORDER BY act_id DESC LIMIT 1000 ";
				$retvalper = mysqli_query($link, $defper);
				if (!$retvalper) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
					$pid = $defrowper['act_id'];
					$i++;
					if ($i % 2 == 0)
						echo '<tr bgcolor="#D9FFD9">';
					else
						echo '<tr>';
					echo ' <td><a href="actec.php?product=' . $defrowper['act_id'] . '&date=' . $date . '&id=' . $id . '&insu=' . $insu . '&service=' . $service . '"><span class="button">' . $defrowper['act'] . ' ----- ' . $defrowper['unit_price'] . 'Frw</span></a></td>';
					echo '</tr>';
				}
				echo '</table>';
				echo '</form>';
				echo '';
			}
		} else {
			echo '<tr>';
			echo ' <td><a style="text-decoration:none;font-size:30px;" href="meddetails1.php?product=' . $code . '&date=' . $date . '&id=' . $id . '&insu=' . $insu . '&service=' . $service . '"><span class="button2">Suggest medicine.</span></a></td>';
			echo '</tr>';
		}
	}
	?>
</body>

</html>