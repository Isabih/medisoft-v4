<?php
session_start();
require_once("dbcontroller.php");
// $db_handle = new DBController();
// print_r($_POST);
if(!empty($_POST["date"])) {
	
// $query ="SELECT * FROM labo WHERE act like '%" . $_POST["keyword"] . "%'  ORDER BY act ";
// $result = $db_handle->runQuery($query);
// if(!empty($result)) {
	$exam = $_POST['keyword'];
	require_once __DIR__ . '/../php/order_date_guard.php';
	if (!ms_order_date_ok($_POST['date'])) {
		die('Invalid date: ' . htmlspecialchars((string) $_POST['date']) . '. Use a real date from 2000 up to today.');
	}
	$date = date('Y-m-d', strtotime($_POST['date']));
	$price = "SELECT act_id, ta,tb,tc,td,tf,tg,insured FROM acts WHERE act='$exam' LIMIT 1";
	$retvalprice = mysqli_query($link, $price);
	if (!$retvalprice) {
		die('Could not get data3: ' . mysqli_error($link));
	}
	while ($rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC)) {
		$item_id = $rowp['act_id'];
		$ta = $rowp['ta'];
		$tb = $rowp['tb'];
		$tc = $rowp['tc'];
		$td = $rowp['td'];
		$tf = $rowp['tf'];
		$tg = $rowp['tg'];
		$insured = $rowp['insured'];
	}

	if ($insu == 'PRIVE')
		$tarif = $ta;
	elseif ($insu == 'RSSB')
		$tarif = $tb;
	elseif ($insu == 'UAP')
		$tarif = $tc;
	elseif ($insu == 'MEDIPLAN')
		$tarif = $td;
	elseif ($insu == 'MMI')
		$tarif = $tg;
	elseif ($insu == 'RADIANT')
		$tarif = $tf;
	elseif ($insu == 'BRITAM')
		$tarif = $tf;
	elseif ($insu == 'ITM')
		$tarif = $tf;
	elseif ($insu == 'UR')
		$tarif = $tf;
	elseif ($insu == 'OLD MUTUAL')
		$tarif = $tf;
	elseif ($insu == 'PRIME')
		$tarif = $tf;
	elseif ($insu == 'EDEN CARE')
		$tarif = $tf;

	if ($tarif == 0) {
		$tarif = $ta;
		$insured = 0;
	}

	$qtty = 1;
	$id = $_POST['id'];
	$service = $_POST['service'];
	$period = date("F-Y", strtotime($date));
	$user_id = $_SESSION['uid'];
	// echo $id . ' Done ' . $date . 'done' . $user_id . '***' . $service;
	$productsx = "SELECT * FROM orders WHERE orders.item_id = '$item_id' AND client_id=$id AND orders.date='$date'";
	$retval = mysqli_query($link, $productsx);
	if (!$retval) {	die('Could not get data6: ' . mysqli_error($link));	}
	if (mysqli_num_rows($retval)>0) {
		echo '<font color="red" size="+2">Item already added !</font>';
	}else{
	////-----------------------------------------------------------------------
	if ($item_id == 234) {
		$pricex = "SELECT * FROM acts WHERE act_id IN ('269','270','271','273','274','275','276','277','278','284','285','286','287','288','289')";
		$retvalpricex = mysqli_query($link, $pricex);
		if (!$retvalpricex) { die('Could not get data: ' . mysqli_error($link)); }
		while ($rowpx = mysqli_fetch_array($retvalpricex, MYSQLI_ASSOC)) {
			$item_id2 = $rowpx['act_id'];
			$tarif2 = $rowpx['ta'];

			$b = mysqli_query($link, "INSERT INTO orders(client_id,item_id,quantity,unityp,period,service,date,insured,user_id)	VALUES($id,$item_id2,$qtty,$tarif2,'$period','$service','$date',$insured,$user_id)");
			if (!$b) { die('Could not get data75: ' . mysqli_error($link));	}
		}
		$b2 = mysqli_query($link, "INSERT INTO orders(client_id,item_id,quantity,unityp,period,service,date,insured,user_id) VALUES($id,234,$qtty,$tarif,'$period','$service','$date',$insured,$user_id)");
		if (!$b2) {	die('Could not get data54: ' . mysqli_error($link)); }
	} else {
		$b = mysqli_query($link, "INSERT INTO orders(client_id,item_id,quantity,unityp,period,service,date,insured,user_id) VALUES($id,$item_id,$qtty,$tarif,'$period','$service','$date',$insured,$user_id)");
		if (!$b) { die('Could not get data5: ' . mysqli_error($link)); }
	}
}
}
?>