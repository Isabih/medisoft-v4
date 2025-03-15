<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
include('../link.php');
include('php/invoice_manager.php');
include('php/manage_bill.php');
session_start();
error_reporting(E_ERROR | E_PARSE);
$user = $_SESSION['name'];
$user_tm = $_SESSION['user_id'];
$paid = 0;
if (isset($_POST['paid'])) {
	$paid = 1;
}
//get info about the client 
$client_id = $_GET['id'];
 $client_idd = $_GET['id'];
 $date = $_GET['date'];
 $date1 = date('Y-m-d');

$clientinfo = "SELECT beneficiary, categorie, insurance FROM clients WHERE client_id=$client_idd ";
$retvalmed1 = mysqli_query($link, $clientinfo);
if (!$retvalmed1) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
	$name = $row['beneficiary'];
	$cat = $row['categorie'];
	$insu = $row['insurance'];
}
// end of getting info about the client 
//get the address of health facility
$med1 = "SELECT *  FROM address ";
$retvalmed1 = mysqli_query($link, $med1);
if (!$retvalmed1) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
	$ds = $rowmed1['district'];
	$hc = $rowmed1['hc'];
}
//end of address

consommable('bill', $client_id, $date);
consultation('bill', $client_id, $date);
examin('bill', $client_id, $date);
// radio('bill', $client_id, $date);
medecine('bill', $client_id, $date);
actes('bill', $client_id, $date);
hospitalization('bill', $client_id, $date);
$ambulancia=ambulance('bill', $client_id, $date);
$gt = $cons + $lab + $med + $rad + $conso + $soins + $hosp + $amb;
$gt_invoice = $gt * 0.1;


//generating the receipt number
$no = 0;
$number = "SELECT receipt_id  FROM receipt  ORDER BY receipt_id DESC LIMIT 1";
$retvalmed1 = mysqli_query($link, $number);
if (!$retvalmed1) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
	$no = $row['receipt_id'];
}
$no = $no + 1;

?>
<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
	<link rel="stylesheet" href="../css/medisoft.css">
	<script>
		function printDiv(printme) {
			var printContents = document.getElementById(printme).innerHTML;
			var originalContents = document.body.innerHTML;
			document.body.innerHTML = printContents;
			window.print();
			document.body.innerHTML = originalContents;
		}
	</script>
</head>

<body>

	<?php
	$stat = check_status($client_id, $date);
	$last_tm = last_inserted_tm($client_id, $date);
	if ($last_tm > $gt_invoice) {
		$tm_musa = $last_tm - $gt_invoice;
	} else {
		$tm_musa = $gt_invoice - $last_tm;
	}
	if ($paid == 0) {

		?>
		<div class="printme" id="printMe"
			style="position: fixed; background-color:#FFF;  overflow: auto; height: 220px; box-shadow:0px 0px  10px 0px;  width: 230px; top: 1px; border:solid 3px #000000; left:10px;">
			<?php
	}
	if ($paid == 1) {
		// if($insu=='MUSA')
		// {insert_TM_Musa_orders($client_id, $date, $user_tm,$user,$no, $name, $tm_musa);}
		?>
			<div class="printme" id="printMe"
				style="position: fixed; background-color:#FFF;  overflow: auto; height: 220px; box-shadow:0px 0px  10px 0px;  width: 230px; top: 1px; border:solid 3px #00CC00; left:10px;">
				<?php
	}
	?>

			<font size="-2" face="Tahoma, Geneva, sans-serif">
				<center>


					REPUBLIC OF RWANDA <br />
					MINISTRY OF HEALTH<br />
					<?php echo strtoupper($ds); ?> DISTRICT<br />
					<?php echo strtoupper($hc); ?> HC<br />
					<hr style="border:1px solid #000;" />
					RECEIPT #: <?php echo $no; ?><br />
					-------------------------------------<br />
					CLIENT(#:<?php echo $client_id; ?>) <br />
					<strong><?php echo $name; ?><br /></strong>

					_________________________<br />
					<?php
					include('../link1.php');


					prive($client_id, $date, $date1, $insu, $no, $client_id, $name, $user, $paid, $cat);
					tm($insu, $total_in, $cat, $total, $total_not, $client_id, $date, $date1, $user, $no, $name, $paid, $tamb, $tm_musa);

					?>
					-------------------------------------<br />
					<?php

					// if ($insu == 'MUSA' or $insu == 'PRIVE') {
					// 	if (($stat != null && $insu != 'PRIVE'))
					// 		echo '<strong>TOTAL: ' . $total + $tm_musa . 'FRW</strong><br>';
					// } else {
					// echo '<strong>TOTAL: ' . $total . 'FRW</strong><br>';
					if ($insu == 'PRIVE') {
						echo '<strong>TOTAL' . $gt + $total_not . 'FRW</strong><br>';

					}else {
					echo '<strong>TOTAL: ' . $gt . 'FRW</strong><br>';
					}
					if (($stat != null && $insu != 'PRIVE')) {
						echo 'Total (insured): ' . $total_in . 'FRW<br>';
						echo 'Total (not insured): ' . $total_not . 'FRW<br>';
						if($insu == 'MUSA'){
						echo 'TM-MUSA = ' . $tm_musa . '<br>';
						}else {
							# code...
							echo 'TM-.' .$insu. '. = ' . $ticket . '<br>';
						}
						echo 'TM-Ambulance: ' . round($ambulancia * 0.1,2). 'FRW<br>';
						if ($insu == 'MUSA' && $insu=='RSSB'){
						echo '<strong>TOTAL DUE: ' . $due_client . 'FRW</strong><br>';
						}else {
						echo '<strong>TOTAL DUE: ' . $due_client + $tot_not. 'FRW</strong><br>';

						}
					} else {
						echo 'TM: ' . $ticket . 'FRW<br>';
					}
					// }
					
					?>

					<hr style="border:1px solid #000;" />
					Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br />

					By: <?php echo $_SESSION['name']; ?><br />

				</center>
			</font>
		</div>
		<?php
		if ($paid == 1)
			mysqli_query($link, "UPDATE orders SET status ='1'  WHERE client_id =$client_id AND date='$date'");
		?>

		<?php
		//3£££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££333
		$user = $_SESSION['name'];
		$levels = null;
		$query = "SELECT * FROM users WHERE username='$user'";
		$retvalmed = mysqli_query($link, $query);
		if (!$retvalmed) {
			die('Could not get data: ' . mysqli_error($link));
		}


		while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
			$fullname = $rowmed['fullname'];
			$post = $rowmed['post'];
			$username = $rowmed['username'];
			$levels = $rowmed['levels'];
			$user = $_SESSION['name'];
			$uid = $rowmed['id'];
		}


		//3££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££
		if ($paid == 1) {
			?>
			<button style="position: absolute; left: 221px; top: 100px;" class="button medi-btn-green"
				onclick="printDiv('printMe')"><span>Print</span></button>
			<?php
		}
		?>
		<?php
		//3£££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££333
		$user = $_SESSION['name'];
		$query = "SELECT * FROM users WHERE username='$user'";
		$retvalmed = mysqli_query($link, $query);
		if (!$retvalmed) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
			$fullname = $rowmed['fullname'];
			$post = $rowmed['post'];
			$username = $rowmed['username'];
			$levels = $rowmed['levels'];
			$user = $_SESSION['name'];
			$uid = $rowmed['id'];
		}

		//3£££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££
		if (!isset($_POST['paid'])) {
			if ($stat != null)
				button_payer($client_id, $date, 0);
		}
		// if($paid == 1 && $stat != 1)
		// 	button_payer($client_id,$date,$gt_invoice);
		

		function button_payer($client_id, $date, $gt_invoice)
		{
			?>
			<form action="bill.php?id=<?php echo $client_id; ?>&date=<?php echo $date; ?>" method="post">
				<input type="hidden" name="paid" value="1">
				<button style="position: absolute; left: 247px; top: 3px;" class="button medi-btn-green">
					<span>PAYER
						<?php
						// if($_SESSION['user_id'] == 1 && $gt_invoice>0)
						// echo $gt_invoice;
						?>
					</span>
				</button>
			</form>
			<?php
		}
		?>
		<!-- <a href="fiche_display_client.php?client=<?= $client_id; ?>" style="position: absolute; left: 247px; top: 180px;" class="button" target="_blank"><span>PRINT FICHE DU PATIENT</span></a> -->
</body>

</html>