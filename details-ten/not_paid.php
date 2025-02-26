<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<meta http-equiv="refresh" content="">
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link href="../dist/css/style.min.css" rel="stylesheet">
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<title>.::MEDICAMENTS</title>
	<?php
	error_reporting(E_ERROR | E_PARSE);
	session_start();
	if (!$_SESSION['valid_user']) {
		header("Location: ../login.php");
		exit;
	}
	?>
	<?php
	include('../link.php');
	ini_set('memory_limit', '5000M');
	ini_set('max_execution_time', 0);

	?>
</head>
<body>
  <div class="col-md-5 form-group d-flex mt-2">
    <input type="text" class="form-control border border-warning" placeholder="Search " id="searchInput">
  </div>
	<div class="">
		<table width="100%" border="1" style="font-size:15px; border-collapse: collapse;">
			<?php
				echo '<tr bgcolor="#FFFFFF"><td colspan="7"> <font color="#FF0000"><strong><center>TODAY\'S NOT PAID ITEMS</center></strong></font></td></tr>';
			?>
			<tr bgcolor="#CCCCCC">
				<td><strong>No</strong></td>
				<td><strong>CODE</strong></td>
				<td><strong>BENEFICIARY</strong></td>
				<td><strong>INSURANCE</strong></td>
				<td><strong>Action</strong></td>

			</tr>
      <tbody id="tableBody">
			<?php
				$p1 = date('Y-m-d');
				$analy = "SELECT  DISTINCT clients.client_id,clients.categorie, clients.beneficiary,clients.insurance, orders.date FROM clients, orders WHERE clients.client_id=orders.client_id AND orders.date='$p1' AND item NOT IN(288) ORDER BY orders.time DESC";
				$retvalanaly = mysqli_query($link, $analy);
				if (!$retvalanaly) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
					$code = $rowanaly['client_id'];
					$insu = $rowanaly['insurance'];
					$date = $rowanaly['date'];
					$cat = $rowanaly['categorie'];
					$i++;
					if ($i % 2 == 0)
						echo '<tr bgcolor="#F1F1F1">';
					else
						echo '<tr bgcolor="">';
					echo '<td>' . $i . '</td>';
					echo ' <td>' . $rowanaly['client_id'] . '</td>';
					echo '<td>' . $rowanaly['beneficiary'] . '</td>';
					echo '<td>' . $rowanaly['insurance'] . '</td>';
          echo '<td>					  
          <form action="../details.php" method="post">
          <input type="hidden" name="code" value="' . $code . '" >
          <input type="hidden" name="date" value="' . $date . '" >
          <input type="hidden" name="loss" value="1" >
          <button style="submit" class="btn btn-info m-1" ><span>OK</span></button>
          </form>					  
          </td>';
				}
			
        echo '</tr>';
			?>
		</table>
	</div><br />
	<script type="text/javascript" src="../js/jquery.js"></script>
	<script type="text/javascript" src="../js/bootstrap.js"></script>
	<script type="text/javascript" src="../lib/search.js"></script>
	<script>
		$(document).ready(function() {
			$('#brand').change(function() {
				var brand_id = $(this).val();
				$.ajax({
					url: "load_data.php",
					method: "POST",
					data: {
						brand_id: brand_id
					},
					success: function(data) {
						$('#show_product').html(data);
					}
				});
			});
		});
	</script>
</body>

</html>