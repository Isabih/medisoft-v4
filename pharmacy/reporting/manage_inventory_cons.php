<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
	<meta charset="utf-8">
	<title>Laboratory - Home</title>
	<link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
	<script src="../../bootstrap/js/jquery.min.js"></script>
	<script src="../../bootstrap/js/bootstrap.min.js"></script>
	<link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
	<link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
	<link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
	<link rel="stylesheet" href="../../css/sidenav-home.css">
	<link rel="stylesheet" href="../../css/home-sidenav.css">

	<style>
		body {
			margin: 0;
			padding: 0;
			background-image: url('../../img/31.jpg');
			background-size: cover;
			background-attachment: fixed;
			font-family: 'Arial', sans-serif;
		}
	</style>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>

<body>
	<?php include "../section/sidenav-reporting.html"; ?>
	<div class="container-fluid">
		<div class="container" style="height: 95vh; overflow: auto;">
			<!-- header section -->
			<?php
			require "../../php/header.php";
			createHeaderReporting('home', $_SESSION['name'], $_SESSION['post']);
			?>
			<!-- header section end -->

			<!-- form content -->
			<div class="row">
				<?php include(__DIR__ . '/../../link.php'); ?>
				<!--<div style="position:absolute; border-radius: 0px 200px 10px 10px;  width:350px; border: 1px solid #09F; height:25px; background-color:#BDF; left: 1px; top: 7px;"><b>CONSOMMATIONS DES MEDICAMENTS</b></div>-->
				<!--Remise et reprise<br />-->
				<form action="inv_print_cons_rec.php" method="post" target="_blank">
					<input type="hidden" name="req_code" value="7">
					<button class="btn btn-primary m-2 "><span>Discount and recovery</span></button>
				</form>
				<div class="m-2" style="width:99%; height:100%; box-shadow: 0px 0px 0px 0px #000; border: 1px solid #09F; overflow:auto; background-color:#FFF; left: 4px;">
					<table width="100%" border="0" style="font-size:17px; border:1 solid #CCC; border-collapse: collapse;" cellspacing="5" cellpadding="5">
						<tr bgcolor="#AAD5FF">
						</tr>
						<tr bgcolor="#CCCCCC">
							<th width="10">No</th>
							<th width="300">DESIGNATION</th>
							<th>UNIT PRICE</th>
							<th>STOCK QUANTITY</th>
							<th>VALUE IN RWF</th>
						</tr>
						<?php
						$i = 0;
						$total = 0;
						$med1 = "SELECT *  FROM consommables WHERE type='non-med' ORDER BY name_consommable";
						$retvalmed1 = mysqli_query($link, $med1);
						if (!$retvalmed1) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
							$i++;
							if ($i % 2 == 0)
								echo '<tr bgcolor="#D9FFD9">';
							else
								echo '<tr>';
							echo '<td><center>' . $i . '</center></td>';
							echo '<td>' . $rowmed1['name_consommable'] . '</td>';
							echo '<td><center>' . $rowmed1['unit_price'] . '</center></td>';
							$value = $rowmed1['unit_price'] * $rowmed1['qtty'];
							echo '<td><center>' . $rowmed1['qtty'] . '</center></td>';
							echo '<td><center>' . $value . '</center></td>';
							$total += $value;
							echo '</tr>';
						}
						echo '<tr bgcolor="#CCCCCC"><th>TOTAL</th>';
						echo '<th></th> <th></th> <th></th> <th><center>' . $total . '</center></th> </tr>';
						echo '</table>';
						?>
						<br />
				</div>
			</div>
			<!-- &nbsp;&nbsp;&nbsp;UNDERCOSTRUCTION -->
		</div>

	</div>
	</div>
</body>

</html>