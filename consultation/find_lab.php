<?php
include('../link.php');
error_reporting(1 | 0);
if (isset($_REQUEST['product'])) {
	$code = $_REQUEST['product'];
	$id = $_REQUEST['id'];
	$date1 = $_REQUEST['date'];
	$date = date('Y-m-d', strtotime($date1));
	echo $insu1 = $_REQUEST['insu'];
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
			$insu = 'UBF';
			break;
		case "13":
			$insu = 'Save the Children';
			break;
		case "14":
			$insu = 'PRISONER';
			break;
		case "15":
			$insu = "EDEN CARE";
			break;
		case "16":
			$insu = "GBV";
			break;
		default:
			//echo "No Insurance";
	}

	// $i=0;
	// $clt = json_decode(file_get_contents('../../database/tables/acts.json'));

	// echo'<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
	// <tr bgcolor="#CCCCCC" >
	// <td style="width:500px;"><center>EXAMS</center></td>';
	// foreach($clt as $labo):
	// 	if($labo->type == "laboratoire"){
	// 		if (preg_match('/\b'.$labo->act.'\b/', $labo->act)) : 
	// 		$pid=$labo->act_id;				   
	// 		$i++;					 					 
	// 		if ($i%2==0)
	// 		echo'<tr bgcolor="#D9FFD9">';					
	// 		else
	// 		echo'<tr>';
	// 		echo'<form action="" method="post" name="form1" >';
	// 		echo' <td><a href="actadd-co.php?product='.$labo->act.'&act='.$labo->act.'&date='.$date.'&id='.$id.'&insu='.$insu.'&service='.$service.'"><span class="button">'.$labo->act.'</span></a></td>';				
	// 		echo'</tr>';   				   				        						   														  
	// 		endif;
	// 	}
	// endforeach;	
	// echo'</table>';
	// echo'</form>';
	$defper = "SELECT * FROM acts WHERE type='laboratoire' and  act LIKE'%$code%'  LIMIT 1";
	$retvalper = mysqli_query($link, $defper);
	if (!$retvalper) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
		$sid = $defrowper['act_id'];
	}
	if (!empty($sid)) {
		echo '<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
			<tr bgcolor="#CCCCCC" >
			<td style="width:500px;"><center>EXAMS</center></td>';
		$i = 0;
		$defper = "SELECT * FROM acts WHERE type='laboratoire' and  act LIKE'%$code%'  ORDER BY act ASC LIMIT 1000 ";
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
			echo '<form action="" method="post" name="form1" >';
			echo ' <td><a href="actadd-co.php?product=' . $defrowper['act_id'] . '&act=' . $defrowper['act'] . '&date=' . $date . '&id=' . $id . '&insu=' . $insu . '&service=' . $service . '"><span class="button">' . $defrowper['act'] . '</span></a></td>';
			echo '</tr>';
		}
		echo '</table>';
		echo '</form>';
	}
}
