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
	include(__DIR__ . '/link.php');
	if (isset($_GET['date'])) {
		$date = $_GET['date'];
	}

	if (isset($_POST['newsid'])) {
		$newsid = $_POST['newsid'];
		$date = $_POST['date'];
		$a = mysqli_query($link, "DELETE FROM stock WHERE prod_id =$newsid AND date='$date'"); //update the distribution qtty				 		
		if (! $a) {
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
			<td><b>ITEM</b></td>
			<td><b>RECEIVED QTY</b></td>
			<td colspan=""><b>CURRENT QTY</b></td>
			<td colspan=""><b>DELETE</b></td>
		</tr>
		<?php
		$i = 0;
		//find the month
		$med = "SELECT *  FROM products, stock WHERE products.prod_id=stock.prod_id AND stock.date='$date' ORDER BY stock_id DESC";
		$retvalmed = mysqli_query($link, $med);
		if (! $retvalmed) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
			$i++;
			if ($i % 2 == 0)
				echo '<tr bgcolor="#D9FFD9">';
			else
				echo '<tr>';
			echo '<form  action="new_stocks.php" method="post">';
			echo '<td width="35">' . $i . '</td>';
			echo '<td width="300">' . $rowmed['description'] . '</td>';
			echo '<td width="130" bgcolor="">' . $rowmed['received'] . '</td>';
			echo '<td width="130" bgcolor="">' . $rowmed['balance'] . '</td>';
			echo '<input type="hidden" name="newsid" value="' . $rowmed['prod_id'] . '">
					 <input type="hidden" name="date" value="' . $date . '">';
			echo '<td><button class="button" ><span>x</span></button></td>';
			echo '</form>';
			echo '</tr>';
		}

		?>

	</table>
	<form action="scraping_clients/scrap_new/index.php" method="POST">
		<input type="hidden" value="<?php echo $date ?>" name='date'>
		<button type="submit" name="insertrssb" class="button"><span>Save to RSSB</span></button>
	</form>

</body>

</html>