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
		header("Location: login.php");
		exit;
	}
	?>
	<?php
		include('../link.php');
		###########################################################PREVENTION-OF-DUPLICATION#####################################################
		if (isset($_GET['product'])) {
			$prod = $_GET['product'];
			$act = $_GET['act'];
			$id = $_GET['id'];
			$insu = $_GET['insu'];
			$date = $_GET['date'];
			$service = $_GET['service'];
			$user = $_SESSION['name'];
			$select_query = "SELECT * FROM users WHERE fullname='$user'";
			$select_query_run = mysqli_query($link, $select_query);
			if ($select_query_run) {
				if (mysqli_num_rows($select_query_run) > 0) {
					$row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
					$uid = $row['id'];
				} else {
					die('Error in the SELECT query' . mysqli_error($link));
				}
			}
			//generating the voucher number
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
			$prices = "SELECT client_id, item, type, quantity, unityp, date, insured, user FROM orders WHERE type IN('laboratoire','consultation') AND quantity=1 AND item='$prod' AND client_id='$id' AND date='$date' AND user='$uid'";
			$retvalprices = mysqli_query($link, $prices);
			if (!$retvalprices) {
				die('Could not get data: ' . mysqli_error($link));
			}
			if (mysqli_num_rows($retvalprices) > 0) {
				echo '<font size=+1 color="#FF0000"><strong>Item already Added !!!</strong></font>';

				$rowpd = mysqli_fetch_array($retvalprices, MYSQLI_ASSOC);
				$typ = $rowpd['type'];

				if ($typ == 'consultation') {
					include('cons.php');
				} elseif ($typ == 'laboratoire') {
					$date = date('Ymd', strtotime($date));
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
						case "PRIME":
							$insu = 11;
							break;
						case "UBF":
							$insu = 12;
							break;
						case "Save the Children":
							$insu = 13;
							break;
						case "PRISONER":
							$insu = 14;
							break;
						case "EDEN CARE":
							$insu = 15;
							break;
						default:
							//echo "No Insurance";
					}

					include('lab-co1.php');
				}
			} else {
				#####################################PREVENTION-OF-DUPLICATION############################################
				$tarif = 0;
				$price = "SELECT type,ta, tb, tc, td, te, insured FROM acts WHERE act_id='$prod' ";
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
					case "PRIME":
						$tarif = $td;
						break;
					case "UBF":
						$tarif = $td;
						break;
					case "Save the Children":
						$tarif = $ta;
						break;
					case "PRISONER":
						$tarif = $te;
						break;
					case "EDEN CARE":
						$tarif = $td;
						break;
					default:
						//echo "No Insurance";
				}
				$status = 'finished';
				$period = date("F-Y", strtotime($date));
				$user = $_SESSION['name'];
				$select_query = "SELECT * FROM users WHERE fullname='$user'";
				$select_query_run = mysqli_query($link, $select_query);
				if ($select_query_run) {
					if (mysqli_num_rows($select_query_run) > 0) {
						$row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
						$uid = $row['id'];
					} else {
						die('Error in the SELECT query' . mysqli_error($link));
					}
				}
				// echo '==' . $tarif . '---' . $insu . '';

				mysqli_query($link, "INSERT INTO orders (client_id,item, type, unityp, period, date, status, insured, user) VALUES ($id,'$prod', '$type', $tarif, '$period', '$date', '$status', '$insured', '$uid')");
				$upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$id'");
				$upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);

				if ($upid == 0) {
					// echo '<script>alert("This Patient has no UPID")</script>';
				} else if ($type == 'laboratoire') {
					// $encountermain = "encounterlabo";
					// $type_encounter = "servicerequestlabo";
					// $item_id = $prod;
					// include "../encounters/create_encounters.php";
				}
				$c = mysqli_query($link, "SELECT order_id FROM orders WHERE item='$prod' AND date='$date' AND type='$type' AND user='$uid'");
				if (!$c) {
					die('Error 167: ' . mysqli_error($link));
				}
				while ($rw = mysqli_fetch_array($c, MYSQLI_ASSOC)) {
					$oid = $rw['order_id'];
				}

				mysqli_query($link, "UPDATE orders SET service=$service WHERE item='$prod' AND client_id='$id' AND date='$date' AND user='$uid'");

				$_SESSION['prod'] = $prod;
			}
		}
		if ($type == 'consultation')
			include('cons.php');
		elseif ($type == 'laboratoire') {
			$date = date('Ymd', strtotime($date));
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
				case "PRIME":
					$insu = 11;
					break;
				case "UBF":
					$insu = 12;
					break;
				case "Save the Children":
					$insu = 13;
					break;
				case "PRISONER":
					$insu = 14;
					break;
				case "EDEN CARE":
					$insu = 15;
					break;
				default:
			}
			include('lab-co1.php');

			$time = date('Y-m-d H:i:s');

			$qry = mysqli_query($link, "SELECT * FROM acts WHERE act_id = $prod");
			if (!$qry) {
				die('Error: ' . mysqli_error($link));
			}
			while ($row = mysqli_fetch_array($qry, MYSQLI_ASSOC)) {
				$exam = $row['act'];
			}
		}
	?>
</body>

</html>