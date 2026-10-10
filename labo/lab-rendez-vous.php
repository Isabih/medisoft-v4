<?php
include(__DIR__ . '/../link.php');
error_reporting(E_ERROR | E_PARSE);
session_start();
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
	$session_life = time() - $_SESSION['timeout'];
	if ($session_life > $idletime) {
		header("Location: ../logout.php");
	}
}
$_SESSION['timeout'] = time();

//==============Mustapha====================
require('../consultation/consult.class.php');

$cashFile = '../../database' . DIRECTORY_SEPARATOR . 'data.json';
$data = array();
//===============Mustapha====================

/////////////////////
$id = $_GET['id'];
$insu = $_GET['insu'];
$date = $_GET['date'];
$period = $_GET['period'];
$categorie = $_GET['categorie'];
$service = $_GET['service'];
$uid = $_GET['uid'];
$cases = 0;
$today = date('Y-m-d');
$now = time();

if (isset($_POST['confirm'])) {
	$id = $_POST['id'];
	$item = $_POST['item'];
	$exam_id = $_POST['exam_id'];
	$pos_neg_result = $_POST['pos_neg_result'];
	$exam = $_POST['exam'];
	$comment = $_POST['comment'];
	$service = $_POST['service'];
	$date = $_POST['date'];
	$insu = $_POST['insu'];
	$categorie = $_POST['categorie'];
	$period = $_POST['period'];
	$lab_tech = $_SESSION['name'];
	$select_query = "SELECT * FROM users WHERE fullname='$lab_tech'";
	$select_query_run = mysqli_query($link, $select_query);
	if ($select_query_run) {
		if (mysqli_num_rows($select_query_run) > 0) {
			$row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
			$uid = $row['id'];
		} else {
			die('Error in the SELECT query' . mysqli_error($link));
		}
	}
	$qry = mysqli_query($link, "INSERT INTO lab_results(client_id,exam_id,pos_neg_result,service,exam,comment,date,time,lab_tech) VALUES('$id','$exam_id','$pos_neg_result',$service,'$exam','$comment','$date',now(),'$uid')");
	if (!$qry) {
		die('Error 48:' . mysqli_error($link));
	}

	$query = "UPDATE orders set done=3 WHERE item='$item' AND client_id='$id'";
	$query_run = mysqli_query($link, $query);
	if (!$query_run) {
		die('Could not update:' . mysqli_error($link));
	}

	header('Location: ../consultation/invoice-co.php?id=' . $id . '&insu=' . $insu . '&categorie=' . $categorie . '&date=' . $date . '&period=' . $period . '&service=' . $service . '&item=' . $item);
	//=================================================
	// Mustapha code ibifasha JSON :
	//=================================================
	if (file_exists($cashFile)) {
		$qry = mysqli_query($link, "SELECT order_id FROM orders WHERE item='$item' AND client_id='$id'");
		if (!$qry) {
			die('Error: ' . mysqli_error($link));
		}
		while ($row = mysqli_fetch_array($qry, MYSQLI_ASSOC)) {
			$oid = $row['order_id'];
		}
		$date = date('Y-m-d', strtotime($date));
		$time = date('Y-m-d H:i:s');

		$consult = new Consult('../../database/data.json');

		$data_veri = [["result" => $comment, "period" => $period, "date" => $date, "time_result" => $time]];

		$data = [["result" => $comment, "period" => $period, "date" => $date, "time_result" => $time]];

		$consult->updateresult($id, 'items', $time, $pos_neg_result, $comment, $uid, $oid);
		if ($insu == 'MUSA') {
			$consult->updateVerif($id, 'items', 'laboratoire', $data_veri, $exam);
		}
	}
	//=========================================
	// Mustapha code bigarukiraha
	//=========================================
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="refresh" content="">
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link href="../dist/css/style.min.css" rel="stylesheet">
	<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
	<link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
	<title>Untitled Document</title>
	<style>
		.button {
			border: hidden;
			display: inline-block;
			border-radius: 4px;
			background-color: #069;
			color: #FFFFFF;
			text-align: center;
			font-size: 16px;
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

		.button2 {
			border: hidden;
			display: inline-block;
			border-radius: 4px;
			background-color: #096;
			color: #FFFFFF;
			text-align: center;
			font-size: 16px;
			padding: 7px;
			/* padding: 1px; */
			/* height:20px; */
			/* width: 90%; */
			transition: all 0.5s;
			cursor: pointer;
			margin: 2px;
		}

		.button2 span {
			cursor: pointer;
			display: inline-block;
			position: relative;
			transition: 0.5s;
		}

		.button2 span:after {
			content: '   ';
			position: absolute;
			opacity: 0;
			top: 0;
			right: -20px;
			transition: 0.5s;
		}

		.button2:hover span {
			padding-right: 25px;
		}

		input,
		select {
			border: 1px solid #069;
			height: 22px;
			padding-left: 30px;
			font-size: 16px;
		}

		tr:hover {
			border: 2px solid #BDF;
		}
	</style>
</head>

<body>
	<form action="../consultation/actadd.php" method="POST">
		<table>
			<tr>
				<td>
					<?php
					$products = "SELECT * FROM acts WHERE type='laboratoire' ORDER BY act ASC  ";
					echo '<select style="width:250px;" name="product">';
					$retval = mysqli_query($link, $products);
					if (! $retval) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
						echo '<option  value="' . $row['act_id'] . '">' . $row['act'] . '</option>';
					}
					echo '</select>';
					?>
				</td>
				<input type="hidden" value="<?php echo $id; ?>" name="id" />
				<input type="hidden" value="<?php echo $insu; ?>" name="insu" />
				<input type="hidden" value="<?php echo $date; ?>" name="date" />
				<input type="hidden" value="<?php echo $service; ?>" name="service" />
				<input type="hidden" value="<?php echo $uid; ?>" name="uid" />
				<input type="hidden" value="<?php echo $cases; ?>" name="cases" />
				<td><button class="" style="background:transparent;border:1px solid;padding:0 2px;border-radius:50%"><i class="mdi mdi-checkbox-marked-circle h3"></i></button></td>
			</tr>
		</table>
	</form>
	<form action="lab.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&service=<?php echo $service; ?>&uid=<?php echo $uid; ?>" method="POST">
		<?php
		if (isset($_POST['sms'])) {
			$defper = "SELECT * FROM patients where client_id = '$id'";
			$retvalper = mysqli_query($link, $defper);
			if (! $retvalper) {
				die('Could not get data: ' . mysqli_error($link));
			}
			$data = mysqli_fetch_array($retvalper, MYSQLI_ASSOC);
			$phone = "+25" . $data['police'];
			$sender = "Rugarama HC";
			$name = $data['beneficiary'];
			$message = $name . ", Ibisubizo byawe byabonetse wabisanga kwa muganga wakwakiriye. Murakoze!....."; //ASCII UTF-8
			include("../include/sms.php");
			$defper = "INSERT INTO sms (client_id,phone,date) VALUES ($id,$phone,'$date')";
			$retvalper = mysqli_query($link, $defper);
			if (!$retvalper) {
				die('Could not get data:6 ' . mysqli_error($link));
			}
		}
		?>
		<br>
		<input type="hidden" name="sms">
		<?php
		$defpera = "SELECT * FROM lab_results,patients where lab_results.client_id=patients.patient_id AND lab_results.client_id = '$id' AND lab_results.date='$date'";
		$retvalpera = mysqli_query($link, $defpera);
		if (! $retvalpera) {
			die('Could not get data: ' . mysqli_error($link));
		}
		$dat = mysqli_fetch_array($retvalpera, MYSQLI_ASSOC);
		$pho = $dat['police'];
		if (mysqli_num_rows($retvalpera) > 0) {
			if (!$sock = @fsockopen('www.google.com', 80)) {
				echo '<font color="red"><b>No internet connection! Check your connection and try again.</b></font>';
			} else {
				if (strlen($pho) == 10) {
					$defp = "SELECT * FROM sms where client_id = '$id' AND date='$date'";
					$retvalp = mysqli_query($link, $defp);
					if (! $retvalp) {
						die('Could not get data: ' . mysqli_error($link));
					}
					if (mysqli_num_rows($retvalp) > 0) {
						echo '<font color="Blue"><b>Message sent Successfully!</b></font>';
					} else {
		?>
						<button type="submit" class="button2">SEND SMS</button>
		<?php }
				} else {
					echo '<font color="red"><b><u>' . $pho . '</u> Client\'s Phone number incorrect.</b></font>';
				}
			}
		} ?>
	</form>
	<br><br><br>
	<?php include(__DIR__ . '/lab-new.php'); ?>
</body>

</html>
<script src="jquery.js" type="text/javascript"></script>
<script>
	$(document).ready(function() {
		$('.button2').click(function() {
			$('.button2').hide();
		});
	});
</script>