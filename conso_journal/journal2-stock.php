<?php

use function Composer\Autoload\includeFile;

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 30000);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<style>
		tr:hover {
			border: 2px solid #BFF;
		}

		td:hover {
			border: 2px solid #F00;
		}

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

		.button:hover span {
			padding-right: 25px;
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
	<title>DATA COLLECTION TOOL ON UTMS-AUGUST 2019</title>
	<?php
	// error_reporting(1|0);
	include(__DIR__ . '/../link.php');
	// include(__DIR__ . '/function.php') 
	if (isset($_POST['period'])) {
		$period = $_POST['period'];
	}
	?>
</head>

<body>
	<?php
	include(__DIR__ . '/select-period.php');
	period($link, 'journal2-stock.php');
	?>

	<?php
	$da = date("t", strtotime($period));
	$col = $da + 3;
	?>
	<table width="0" style="font-size:15px; border-collapse: collapse;" border="1" cellspacing="0" cellpadding="3">
		<tr bgcolor="#BDF">
			<td colspan="<?php echo $col; ?>"><strong>
					<center><?php echo 'MONTH: ' . strtoupper($period); ?></center>
				</strong></td>
		</tr>
		<tr bgcolor="#CCCCCC">
			<td rowspan="" width="20"><strong>NO</strong></td>
			<!-- <td rowspan="" width="20"><strong>ID</strong></td> -->
			<td><strong>INDICATION</strong></td>
			<?php
			for ($d1 = 1; $d1 <= $da; $d1++) {
				echo '<td><strong>' . $d1 . '</strong></td>';
			}
			?>
			<td><strong>TOTAL</strong></td>
		</tr>
		<?php
		include __DIR__ . '/umusambi.php';
		umusambi($dbh, $period, 'orders', 'consommables', 'name_consommable', 'id', 'consommable', 10000);
		?>
</body>