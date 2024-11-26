<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
	<link href="consult.css" rel="stylesheet" type="text/css" media="screen" />
</head>

<body>
	<?php
	session_start();
	error_reporting(E_ERROR | E_PARSE);
	if (!$_SESSION['valid_user']) {
		header("Location: ../../login.php");
		exit;
	}
	?>
	<?php
	include('../link.php');
	//==============Mustapha====================
	require('consult.class.php');

	$cashFile = '../../verification/data' . DIRECTORY_SEPARATOR . 'rugarama.json';
	$data = array();
	//===============Mustapha====================
	###########################################################PREVENTION-OF-DUPLICATION#####################################################
	if (isset($_POST['product'])) {
		$prod = $_POST['product'];
		$id = $_POST['id'];
		$act = $_POST['act'];
		$insu = $_POST['insu'];
		$date = $_POST['date'];
		$uid = $_POST['uid'];
		$service = $_POST['service'];
		$cases = $_POST['cases'];
		$user = $_SESSION['name'];
		$prices = "SELECT client_id,item, type, quantity, unityp, date, insured, user,time FROM orders WHERE type IN('laboratoire','consultation') AND quantity=1 AND item='$prod' AND client_id='$id' AND date='$date' AND user='$uid'";
		$retvalprices = mysqli_query($link, $prices);
		if (!$retvalprices) {
			die('Could not get data: ' . mysqli_error($link));
		}
		if (mysqli_num_rows($retvalprices) > 0) {
			echo '<font size=+1 color="#FF0000"><strong>Item already Added !!!</strong></font>';
			$rowpd = mysqli_fetch_array($retvalprices, MYSQLI_ASSOC);
			$typ = $rowpd['type'];
			$time = $rowpd['time'];
			if ($typ == 'laboratoire') {
				include('lab1.php');
				echo '<br><br><br><br><br>';
				include('lab-new.php');
			} else {
				include('cons1.php');
			}
		} else {
			###########################################################PREVENTION-OF-DUPLICATION#####################################################
			$tarif = 0;
			$price = "SELECT type,ta, tb, tc, td, te, insured,act_id FROM acts WHERE act='$prod' ";
			$retvalprice = mysqli_query($link, $price);
			if (!$retvalprice) {
				die('Could not get data: ' . mysqli_error($link));
			}
			while ($rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC)) {
				$ta = $rowp['ta'];
				$tb = $rowp['tb'];
				$tc = $rowp['tc'];
				$td = $rowp['td'];
				$te = $rowp['te'];
				$pid = $rowp['act_id'];
				$insured = $rowp['insured'];
				$type = $rowp['type'];
			}
			switch ($insu) {
				case "MUSA":
					$tarif = $ta;
					break;
				case "MEDIPLAN":
					$tarif = $td;
					break;
				case "SANLAM":
					$tarif = $td;
					break;
				case "RADIANT":
					$tarif = $td;
					break;
				case "RSSB":
					$tarif = $tc;
					break;
				case "MMI":
					$tarif = $tb;
					break;
				case "UR":
					$tarif = $tb;
					break;
				case "INDIGENT":
					$tarif = $te;
					break;
				case "COMPASSION":
					$tarif = $te;
					break;
				case "PRIVE":
					$tarif = $te;
					break;
				case "EDEN CARE":
					$tarif = $td;
					break;
				default:
			}
			////generating the voucher number
			if ($insured == 1) {
				$no = 0;
				$number = "SELECT voucher_no  FROM orders WHERE period='$period' ORDER BY voucher_no DESC LIMIT 1";
				$retvalmed1 = mysqli_query($link, $number);
				if (!$retvalmed1) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
					$no = $row['voucher_no'];
				}

				$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1 ORDER BY voucher_no DESC LIMIT 1");
				if (!$az) {
					die('Could not Insert data: ' . mysqli_error($link));
				}
				while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
					$numb = $rowv['voucher_no'];
				}
				if ($numb == 0) {
					$vn = $no + 1;
				}
				if ($numb != 0) {
					$vn = $numb;
				}
			} else {
				$vn = 0;
			}
			/////////////////////////////
			$status = 'finished';
			$period = date("F-Y", strtotime($date));
			$user = $_SESSION['name'];
			$po = mysqli_query($link, "INSERT INTO orders (client_id,item, type, unityp, service, cases, period, date, status, insured, user) 
                               VALUES ($id,'$pid', '$type', $tarif, $service, $cases, '$period', '$date', '$status', '$insured', '$uid')");
			if (!$po) {
				die("Sorry, Couldn't Insert data: " . mysqli_error($link));
			}

			$c = mysqli_query($link, "SELECT order_id FROM orders WHERE item='$prod' AND date='$date' AND type='$type' AND user='$uid'");
			if (!$c) {
				die('Error 113: ' . mysqli_error($link));
			}
			while ($rw = mysqli_fetch_array($c, MYSQLI_ASSOC)) {
				$oid = $rw['order_id'];
			}

			$_SESSION['prod'] = $prod;
			if ($type == 'consultation') {
				include('cons1.php');
			} elseif ($type == 'laboratoire') {
				include('lab1.php');
				echo '<br><br><br><br><br>';
				include('lab-new.php');
			}
			//=================================================
			// Mustapha code ibifasha JSON :
			//=================================================
			if (file_exists($cashFile)) {
				$consult = new Consult('../../verification/data/rugarama.json');
				$time = date('Y-m-d H:i:s');

				$data_veri = [["item_veri_type" => $type, "item_order_id" => $oid, "item_u_p" => $tarif, "item_quantity" => 1, "item" => $prod, "date" => $date, "time" => $time, "amounted" => 0, "qtyde" => 0, "total" => $tarif, "comment" => ""]];

				$data = [
					[
						"cons_type" => $type,
						"cons_order_id" => $oid,
						"cons_u_p" => $tarif,
						"cons_quantity" => 1,
						"cons_item" => $prod,
						"cases" => $cases,
						"service" => $service,
						"period" => $period,
						"date" => $date,
						"status" => $status,
						"insured" => $insured,
						"user" => $uid
					]
				];


				if ($type == "consultation") {
					$consult->updateconsu($id, 'items', $data, 1, 1, $period, $vn);

					$consult->updateVerif($id, 'items', 'consultation', $data_veri, $prod);
				} else {
					$consult->updateClient(
						$id,
						'qtty',
						1,
						'item',
						$prod,
						'u_p',
						$tarif,
						'service',
						$service,
						'cases',
						$cases,
						'period',
						$period,
						'date',
						$date,
						'status',
						$status,
						'insured',
						$insured,
						'user',
						$uid,
						'checked',
						0,
						'verified',
						0
					);
				}
			}
			//=========================================
			// Mustapha code bigarukiraha
			//=========================================
		}
	}
	?>
</body>

</html>