<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<?php
session_start(); // Start the session
include_once('../../app/api/get_address.php');  // populates $ds (district), $hc (health center)
include_once('../../app/api/get_receipt.php');  // populates $no, $code, $name, $insu, totals, etc.
$client_id = $_GET['code'] ?? null; // Get client ID from URL parameter
$name = htmlspecialchars($_GET['name']) ?? ''; // Escape special characters
$insu = htmlspecialchars($_GET['insu']) ?? ''; // Escape special characters
$service = htmlspecialchars($_GET['service']) ?? ''; // Escape special characters
$perc = htmlspecialchars($_GET['percentage']) ?? 0; // Escape special characters
$perc = htmlspecialchars($_GET['categorie']) ?? 0; // Escape special characters
$date = htmlspecialchars($_GET['date']) ?? date('Y-m-d'); // Escape special characters
?>

<head>
	<meta charset="utf-8">
	<title>Print Receipt</title>
	<!-- refresh -->
	<!-- <meta http-equiv="refresh" content="5;url=?code=<?php echo $client_id; ?>&date=<?php echo $date; ?>&insu=<?php echo $insu; ?>&service=<?php echo $service; ?>&name=<?php echo $name; ?>" /> -->
	<link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
	<!-- <link href="../../bootstrap/css/bootstrap.min.css" rel="stylesheet"> -->
	<!-- <link href="../css/bill.css" rel="stylesheet" type="text/css" /> -->
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	<style>
		* {
			margin: 0;
			padding: 2px;
			font-family: 'Times New Roman', monospace;
			font-size: 10px;
			background-color: #CCC;
			color: #000;
		}

		body {
			width: 80mm;
		}

		#receipt {
			width: 100%;
			padding: 15px;
		}

		.center {
			text-align: center;
		}

		.right {
			text-align: right;
		}

		hr {
			border: none;
			border-top: 1px dashed black;
			margin: 4px 0;
		}

		table {
			width: 100%;
		}

		td {
			padding: 1px 0;
		}
	</style>
</head>

<body style="overflow-x:hidden;">
	<input type="text" id="code" value="<?php echo $client_id; ?>" hidden />
	<input type="text" id="date" value="<?php echo $date; ?>" hidden />
	<input type="text" id="insu" value="<?php echo $insu; ?>" hidden />
	<input type="text" id="service" value="<?php echo $service; ?>" hidden />
	<input type="hidden" id="percentage" value="<?php echo $per; ?>" />
	<div id="receipt" >
		<div class="center">
			REPUBLIC OF RWANDA<br>
			MINISTRY OF HEALTH<br>
			<?php echo strtoupper($district); ?> DISTRICT<br>
			<?php echo strtoupper($hc); ?> HC<br>
			<hr>
			RECEIPT #: <?php echo $no; ?><br>
			CLIENT (#:<?php echo $client_id; ?>)<br>
			<strong><?php echo $name; ?></strong><br>
			<!-- INSURANCE #: <?php //echo $per; ?><br> -->
			<hr>
		</div>

		<table>
			<tbody id="orders-body">
				<!-- Insert order rows here via JS or PHP -->
			</tbody>
		</table>
		<hr>

		<div>
			<div><strong>TOTAL:</strong> <span class="right" id="total-amount">0 RWF</span></div>

			<?php if (!in_array($insu, ['PRIVE', 'MUSA'])) : ?>
				<div><strong>Total (insured):</strong> <span id="total-insured">0 RWF</span></div>
				<div><strong>Total (not insured):</strong> <span id="total-not-insured">0 RWF</span></div>
				<div><strong>TM:</strong> <span id="tm-amount">0 RWF</span></div>
				<div><strong>TM-Ambulance:</strong> <span id="tm-ambulance-amount">0 RWF</span></div>
				<div><strong>TOTAL DUE:</strong> <span id="tot-due-amount">0 RWF</span></div>
			<?php endif; ?>
		</div>

		<hr>
		Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br>
		By: <?php echo $_SESSION['name']; ?><br>
	</div>

	<script src="../../app/views/js/manage_orders_details.js"></script>
</body>

</html>