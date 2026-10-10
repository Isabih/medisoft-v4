<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
	<style>
		.button {
			border: hidden;
			display: inline-block;
			border-radius: 4px;
			background-color: #C40000;
			color: #FFFFFF;
			text-align: center;
			font-size: 16px;
			padding: 3px;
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

		.button:hover span {
			padding-right: 25px;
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
	<?php
	session_start();
	include(__DIR__ . '/../../link.php');
	if (isset($_GET['code'])) {
		$code = $_GET['code'];
		$user_id = $_GET['user_id'];
		$_SESSION['code1'] = $code;
		$_SESSION['user_id1'] = $user_id;
	} else {
		$code = $_SESSION['code1'];
		$user_id = $_SESSION['user_id1'];
	}
	//echo $code;
	/*if(isset($_POST['req_id']))
{
	$req_id=$_POST['req_id'];
	$med = "SELECT * FROM req, products WHERE req.req_id='$req_id' AND req.prod_id=products.prod_id";
        $retvalmed = mysqli_query($link,$med);
        if(! $retvalmed )
           { die('Could not get data: ' . mysqli_error($link)); }                        
         while($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC))
                 {
					 $prod_id=$rowmed['prod_id'];
					 $qtty=$rowmed['qtty'];
					 $order=$rowmed['order_qtty'];										 
				 }
$newq=$qtty-$order;
 $s = mysqli_query ($link,"UPDATE products SET qtty =qtty-$order WHERE prod_id =$prod_id");//update the distribution qtty
 if(! $s ){ die('Could not Update data: ' . mysqli_error($link));}    
}*/

	if (isset($_POST['reqid'])) {
		$reqid = $_POST['reqid'];
		$a = mysqli_query($link, "DELETE FROM req WHERE prod_id =$reqid AND req_number=$code"); //update the distribution qtty				 		
		if (! $a) {
			die('Could not Delete data: ' . mysqli_error($link));
		}

		$v = mysqli_query($link, "DELETE FROM req_code WHERE prod_id =$reqid AND req_number=$code"); //update the distribution qtty				 		
		if (! $v) {
			die('Could not Delete data: ' . mysqli_error($link));
		}
	}
	?>
</head>

<body>
	<table style="font-size:13px; border-collapse: collapse;" width="0" border="0" cellspacing="0" cellpadding="0">
		<tr bgcolor="">
			<td colspan="7"></td>
		</tr>
		<tr bgcolor="#CCCCCC">
			<td><b>No</b></td>
			<td><b>DESIGNATION</b></td>
			<td><b>QTT PRECEDENT2</b></td>
			<td colspan=""><b>QTTE COMDE</b></td>
			<td colspan=""><b>ANNULER</b></td>
		</tr>
		<?php
		$i = 0;
		//find the month
		$retvalmed = mysqli_query($link, "SELECT DISTINCT req.prod_id,prev_qtty,order_qtty ,req_id FROM  req,req_code WHERE req_code.req_number=req.req_number AND  req_code.user_id=req.user_id AND req.req_number='$code' AND req_code.user_id='$user_id' AND req_code.confirm_dist=0 ORDER BY req_id DESC");
		if (! $retvalmed) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
			$i++;
			$prod = $rowmed['prod_id'];
			$med = mysqli_query($link, "SELECT *  FROM  products WHERE prod_id=$prod");
			if (! $med) {
				die('Could not get data: ' . mysqli_error($link));
			}
			while ($row = mysqli_fetch_array($med, MYSQLI_ASSOC)) {
				if ($i % 2 == 0)
					echo '<tr bgcolor="#D9FFD9">';
				else
					echo '<tr>';
				echo '<form  action="request.php" method="post">';
				echo '<td width="35">' . $i . '</td>';
				echo '<td width="300">' . $row['description'] . '</td>';
				echo '<td width="130" bgcolor="">' . $rowmed['prev_qtty'] . '</td>';
				echo '<td width="130" bgcolor="">' . $rowmed['order_qtty'] . '</td>';
				echo '<input type="hidden" name="reqid" value="' . $rowmed['prod_id'] . '">';
				echo '<td><button class="button" ><span>x</span></button></td>';
				echo '</form>';
				echo '</tr>';
			}
		}
		?>
	</table>
</body>

</html>