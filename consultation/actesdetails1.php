<?php
include('../link.php');
if (isset($_POST['product_sugg'])) {
	$prod = $_POST['product_sugg'];
	$qty = $_POST['qtty_sugg'];
	$id = $_POST['id'];
	$service = $_POST['service'];
	$date = $_POST['date'];
	$insu1 = $_POST['insu'];
	// $insu1=$_GET['insu'];	
	switch ($insu1) {
		case 1:
			$insu = "MUSA";
			break;
		case 2:
			$insu = "MEDIPLAN";
			break;
		case 3:
			$insu = "SANLAM";
			break;
		case 4:
			$insu = "RADIANT";
			break;
		case 5:
			$insu = "RSSB";
			break;
		case 6:
			$insu = "MMI";
			break;
		case 7:
			$insu = "UR";
			break;
		case 8:
			$insu = "INDIGENT";
			break;
		case 9:
			$insu = "COMPASSION";
			break;
		case 10:
			$insu = "PRIVE";
			break;
		case 11:
			$insu = "EDEN CARE";
			break;

		default:
	}
	$cv = mysqli_query($link, "INSERT INTO sugestion (description,client_id,service,qtty,date,note) VALUES ('$prod',$id,$service,$qty,'$date','SUG')");
	if (!$cv) {
		die('Could not Insert data: B' . mysqli_error($link));
	}
	header("Location: med.php?id=$id&service=$service&date=$date&insu=$insu");
} else {

}
?>
<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
	<style>
		.button {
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

		.button span {
			cursor: pointer;
			display: inline-block;
			position: relative;
			transition: 0.5s;
		}

		.button span:after {
			content: '»';
			position: absolute;
			opacity: 0;
			top: 0;
			right: -20px;
			transition: 0.5s;
		}

		.button1 {
			border: hidden;
			display: inline-block;
			border-radius: 4px;
			color: #FFFFFF;
			text-align: center;
			font-size: 16px;
			padding: 3px;
			width: auto;
			transition: all 0.5s;
			cursor: pointer;
			margin: 2px;
			background-image: url(img/print-button.png);
			background-repeat: no-repeat;
		}

		.button1 span {
			cursor: pointer;
			display: inline-block;
			position: relative;
			transition: 0.5s;
		}

		.button:hover span:after {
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
	$code = $_REQUEST['product'];
	$id = $_REQUEST['id'];
	$service = $_REQUEST['service'];
	$date = $_REQUEST['date'];
	$insu = $_REQUEST['insu'];
	$products = "SELECT  qtty FROM products  WHERE description='$code'";
	$retval = mysqli_query($link, $products);
	if (!$retval) {
		die('Could not get data: ' . mysqli_error($link));
	}
	if (mysqli_num_rows($retval) > 0) {
		while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
			//echo '<font color="#FF0000">';
			$prev = $row['qtty'];
			if ($row['qtty'] >= 1) {
				echo '<font color="green">';
				echo 'stock:<strong>' . $row['qtty'] . '</strong>&nbsp;&nbsp;&nbsp;';
				//echo 'Stock:<strong>'.$row['stock'].'</strong>';
				echo '</font>';
			} else {
				echo '<font color="#FF0000" size="+3">';
				echo '<strong>Stock out</strong>&nbsp;&nbsp;&nbsp;';
				//echo 'Stock:<strong>'.$row['stock'].'</strong>';
				echo '</font>';
				// echo'					
				// 	<table>
				// 		<tr>
				// 			<td>Suggestion:
				// 			<input type="text" style="width:245px;" placeholder="Suggestion drug" value="'.$code.'" name="product_sugg" />		
				// 			<input type="hidden" style="width:245px;" value="'.$service.'" name="service" />		
				// 			<input type="hidden" style="width:245px;" value="'.$id.'" name="id" />		
				// 			<input type="hidden" style="width:245px;" value="'.$date.'" name="date" />		
				// 			<input type="hidden" style="width:245px;" value="'.$insu.'" name="insu" />		
				// 			<td><input type="text" size="3" placeholder="Qty" name="qtty_sugg" /></td>
				// 			<td><button class="button" ><span>+</span></button></td>
				// 			</td>
				// 		</tr>
				// 	</table>';
			}
		}
	} else {
		switch ($insu) {
			case "MUSA":
				$insu = 1;
				break;
			case "MEDIPLAN":
				$insu = 2;
				break;
			case "SANLAM":
				$insu = 3;
				break;
			case "RADIANT":
				$insu = 4;
				break;
			case "RSSB":
				$insu = 5;
				break;
			case "MMI":
				$insu = 6;
				break;
			case "UR":
				$insu = 7;
				break;
			case "INDIGENT":
				$insu = 8;
				break;
			case "COMPASSION":
				$insu = 9;
				break;
			case "PRIVE":
				$insu = 10;
				break;
			case "EDEN CARE":
				$insu = 11;
				break;
			default:
		}

	}
	?>
</body>

</html>