<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
</head>

<body>
	<?php
	include('../link.php');
	error_reporting(1 | 0);
	if (isset($_REQUEST['product'])) {
		$code = $_REQUEST['product'];
		$id = $_REQUEST['id'];
		$service = $_REQUEST['service'];
		$date1 = $_REQUEST['date'];
		$date = date('Y-m-d', strtotime($date1));
		$insu1 = $_REQUEST['insu'];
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
				$insu = 'EDEN CARE';
				break;
			default:
		}
		// 	$clt = json_decode(file_get_contents('../../database/tables/consommables.json'));
		// 	$i=0;
		// 	echo'<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
		// 	<tr bgcolor="#CCCCCC" >
		// 	<td style="width:500px;"><center>CONSUMMABLES</center></td>';
		// 	foreach($clt as $consum):
		// 		if (preg_match('/\b'.$consum->name.'\b/', $consum->name)) : 
		// 			$i++;					 					 
		// 			if ($i%2==0)
		// 			echo'<tr bgcolor="#D9FFD9">';					
		// 			else
		// 			echo'<tr>';				  
		// 			echo' <td><a href="consoc.php?product='.$consum->id.'&date='.$date.'&id='.$id.'&insu='.$insu.'&service='.$service.'"><span class="button">'.$consum->name.'---- '.$consum->unit_price.'Frw</span></a></td>';				   			  				   
		// 			echo'</tr>';   		
		// 		endif;
		// 	endforeach;		   				        						   														  
		// }
		// echo'</table>';
		// echo'</form>';
		$i = 0;
		$defper = "SELECT * FROM consommables WHERE id='$code' OR name_consommable LIKE'%$code%' ORDER BY name_consommable LIMIT 1000";
		$retvalper = mysqli_query($link, $defper);
		if (!$retvalper) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
			$sid = $defrowper['id'];
		}
		if (!empty($sid)) {
			echo '<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
					<tr bgcolor="#CCCCCC" >
					<td style="width:500px;"><center>CONSUMMABLES</center></td>';
			$i = 0;
			$defper = "SELECT * FROM consommables WHERE id ='$code' OR name_consommable LIKE'%$code%' ORDER BY name_consommable LIMIT 1000 ";
			$retvalper = mysqli_query($link, $defper);
			if (!$retvalper) {
				die('Could not get data: ' . mysqli_error($link));
			}
			while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
				$pid = $defrowper['id'];
				$i++;
				if ($i % 2 == 0)
					echo '<tr bgcolor="#D9FFD9">';
				else
					echo '<tr>';
				echo ' <td><a href="consoc.php?product=' . $defrowper['id'] . '&date=' . $date . '&id=' . $id . '&insu=' . $insu . '&service=' . $service . '"><span class="button">' . $defrowper['name_consommable'] . ' ----- ' . $defrowper['unit_price'] . 'Frw</span></a></td>';
				echo '</tr>';
			}
			echo '</table>';
			echo '</form>';
			echo '';
		}
	}
	?>
</body>

</html>