<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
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
	//==============Mustapha====================
	require('consult.class.php');

	$cashFile = '../../database' . DIRECTORY_SEPARATOR . 'data.json';
	$data = array();
	//===============Mustapha====================
	if (isset($_POST['qtty'])) {
		$qtty = $_POST['qtty'];
		$prod = $_POST['product'];
		$id = $_POST['id'];
		$date = $_POST['date'];
		$insu = $_POST['insu'];
		$service = $_POST['service'];
		$price = "SELECT unit_price, insured,type,id FROM consommables WHERE name_consommable='$prod' ";
		$retvalprice = mysqli_query($link, $price);
		if (!$retvalprice) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC)) {
			$tarif = $rowp['unit_price'];
			$insured = $rowp['insured'];
			$typ = $rowp['type'];
			$pid = $rowp['id'];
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
		$med = "SELECT qtty  FROM consommables WHERE name_consommable='$prod'";
		$retvalmed = mysqli_query($link, $med);
		if (!$retvalmed) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
			$prev = $rowmed['qtty'];
		}
		if ($prev >= $qtty) {
			if ($insu == 'PRIVE') {
				//$tarif=($tarif*100/120)*2;
			}
			if ($insu == 'MUSA') {
				$musa = 1;
			}
			$a = mysqli_query($link, "INSERT INTO orders (client_id,item, type, quantity, unityp, service, period, date, status, insured, user) 
                               VALUES ($id,'$pid', 'consommable', $qtty, $tarif, $service, '$period', '$date', '$status',$insured, '$uid')");
			if (!$a) {
				die('Could not Insert data: ' . mysqli_error($link));
			}

			$c = mysqli_query($link, "SELECT order_id FROM orders WHERE item='$pid' AND date='$date' AND type='consommable' AND user='$uid'");
			if (!$c) {
				die('Error 78: ' . mysqli_error($link));
			}
			while ($rw = mysqli_fetch_array($c, MYSQLI_ASSOC)) {
				$oid = $rw['order_id'];
			}

			$newq = $prev - $qtty; //new qtty		
			$b = mysqli_query($link, "UPDATE consommables SET qtty ='$newq'  WHERE name_consommable ='$prod'"); //update the stock qtty
			if (!$b) {
				die('Could not Update data: ' . mysqli_error($link));
			}
			$_SESSION['prod'] = $prod;
			include('conso1.php');
		}
	}
	if ($typ == 'consommable') {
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
			case "EDEN CARE":
				$insu = 11;
				break;
			default:
		}
		include('conso1.php');
	}
	//=================================================
	// Mustapha code ibifasha JSON :
	//=================================================
	
	// if(file_exists($cashFile))
	// {
	// 	// $consulta =json_decode(file_get_contents('../../verification/data/rugarama.json'));
	
	// 	// $consult = new Consult('../../database/data.json');
	// 	$opds = json_decode(file_get_contents('../../database/opd.json'));
	// 	$pcmis = json_decode(file_get_contents('../../database/pcmi.json'));
	// 	$reds = json_decode(file_get_contents('../../database/pcmi-red.json'));
	// 	$yellows = json_decode(file_get_contents('../../database/pcmi-yellow.json'));
	// 	foreach($opds as $opd):endforeach;
	// 	foreach($pcmis as $pcmi):endforeach;
	// 	foreach($reds as $red):endforeach;
	// 	foreach($yellows as $yellow):endforeach;
	// 	$opd_id=$opd->client_id;
	// 	$pcm_id=$pcmi->client_id;
	// 	$red_id=$red->client_id;
	// 	$yellow_id=$yellow->client_id;
	
	// 	if ($id == $opd_id){
	// 		$consult = new Consult('../../database/opd.json');
	// 	}
	
	// 	elseif ($id == $pcm_id){
	// 		$consult = new Consult('../../database/pcmi.json');
	// 	}
	
	// 	elseif ($id == $red_id){
	// 		$consult = new Consult('../../database/pcmi-red.json');
	// 	}
	
	// 	elseif ($id == $yellow_id){
	// 		$consult = new Consult('../../database/pcmi-yellow.json');
	// 	}
	
	// 	$time = date('Y-m-d H:i:s'); 
	// 	$today=date('Y-m-d');
	

	// 	$info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>1,"verified"=>1,"done"=>0,"served"=>1,"voucher_no"=>$vn]];
	// 	$data_veri=[["item_veri_type"=>"consommables","item_order_id"=>$oid,"item_u_p"=>$tarif,"item_quantity"=>$qtty,"item"=>$prod,"date"=>$date,"time"=>$time,"amounted"=>0,"qtyde"=>0,"total"=>$tarif*$qtty,"comment"=>""]];
	
	// 	$data=[["conso_type"=>"consommable","conso_order_id"=>$oid,"conso_u_p"=>$tarif,"conso_quantity"=>$qtty,"conso_item"=>$prod,"service"=>$service,"period"=>$period,
	// 	"date"=>$date,"status"=>$status,"insured"=>$insured,"user"=>$uid,"checked"=>1,"verified"=>0]];
	
	// 	$consult->updateconsum($id,'items',$data,1,1,$period,$vn);
	
	// 	$consult->updateinfo($id,'items',$info,1,$time,$date,1,1,$period,$vn,$today);
	
	// 	if ($insu == 'MUSA') {
	
	// 		$consult->updateVerif($id,'items','consommables',$data_veri,$prod);
	// 	}
	// }
	//=========================================
	// Mustapha code bigarukiraha
	//=========================================
	?>
</body>

</html>