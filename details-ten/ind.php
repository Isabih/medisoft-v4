<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
</head>

<body>
	<?php
		$exist = 0;
		include('../link.php');
		error_reporting(1 | 0);
		session_start();

		$id = $_GET['id'];
		$date = $_GET['date'];
		$categorie = $_GET['categorie'];
		$period = $_GET['period'];
		$uid = $_GET['uid'];
		$service = $_GET['service'];
		if (isset($_POST['tm'])) {
			$clientid = $_POST['clientid'];
			$date = $_POST['date'];
			$musatm = "SELECT client_id,item,date FROM orders WHERE client_id='$clientid' AND item='MUSA-TM' AND date ='$date'";
			$retval = mysqli_query($link, $musatm);
			if (!$retval) {
				die('Could not get data: ' . mysqli_error($link));
			}
			while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
				$musa = $row['item'];
			}
			if (empty($musa)) {
				$exist = 1;
			}
		}

		// ========Mustapha code================
		require('../consultation/consult.class.php');
		function tm_json($id,$json_name,$name,$json,$period,$vn,$prod,$categorie,$oid,$date,$cases,$service,$uid){
			$json_name = json_decode(file_get_contents('../../database/'.$json.'.json'));
			foreach($json_name as $name):
				if ($id == 8969){
					$consult = new Consult('../../database/'.$json.'.json');
					$time = date('Y-m-d H:i:s');

					if($categorie == 1){
					
						$data_veri=[["item_veri_type"=>"TM","item_order_id"=>$oid,"item_u_p"=>0,"item_quantity"=>1,"item"=>"MUSA-TM","date"=>$date,"time"=>$time,"amounted"=>0,"comment"=>""]];
	
						$data=[["tm_type"=>"TM","tm_order_id"=>$oid,"tm_u_p"=>0,"tm_quantity"=>1,"tm_item"=>"MUSA-TM","cases"=>$cases,"service"=>$service,"period"=>$period,"date"=>$date,"user"=>$uid]];
					}
					
					if($categorie == 2 || $categorie == 3 || $categorie == 4){
						
						$data_veri=[["item_veri_type"=>"TM","item_order_id"=>$oid,"item_u_p"=>200,"item_quantity"=>1,"item"=>"MUSA-TM","date"=>$date,"time"=>$time,"amounted"=>0,"comment"=>""]];
	
						$data=[["tm_type"=>"TM","tm_order_id"=>$oid,"tm_u_p"=>200,"tm_quantity"=>1,"tm_item"=>"MUSA-TM","period"=>$period,"date"=>$date,"user"=>$uid]];
					}				  
	
					$consult->updatetm($id,'items',$data,1,1,$period,$vn,$prod);
	
					$consult->updateVerif($id,'items','musa_tm',$data_veri);
				}
			endforeach;

		}
		// $reds = json_decode(file_get_contents('../../database/pcmi-red.json'));
		// $yellows = json_decode(file_get_contents('../../database/pcmi-yellow.json'));
		// $others = json_decode(file_get_contents('../../database/others.json'));
		// $pcmis = json_decode(file_get_contents('../../database/pcmi.json'));
		// foreach($opds as $opd):endforeach;
		// foreach($pcmis as $pcmi):endforeach;
		// foreach($reds as $red):endforeach;
		// foreach($yellows as $yellow):endforeach;
		// foreach($others as $other):endforeach;
		// $opd_id=$opd->client_id;
		// $pcm_id=$pcmi->client_id;
		// $red_id=$red->client_id;
		// $yellow_id=$yellow->client_id;
		// $other_id=$other->client_id;
	
		//===============Mustapha====================
	?>
	<?php
		if (isset($_POST['tm'])) {
			$clientid = $_POST['clientid'];
			$categorie = $_POST['categorie'];
			$date = $_POST['date'];
			$period = $_POST['period'];
			$service = $_POST['service'];
			$uid = $_GET['uid'];
			$status = 'finished';
			$user = $_SESSION['name'];
			//generating the voucher number
			$no = 0;
			$number = "SELECT voucher_no  FROM orders WHERE period='$period' ORDER BY voucher_no DESC LIMIT 1";
			$retvalmed1 = mysqli_query($link, $number);
			if (!$retvalmed1) { die('Could not get data: ' . mysqli_error($link)); }
			while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) { $no = $row['voucher_no']; }

			$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1 ORDER BY voucher_no DESC LIMIT 1");
			if (!$az) { die('Could not Insert data: ' . mysqli_error($link)); }
			while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {	$numb = $rowv['voucher_no']; }

			if ($numb == 0) {
				$vn = $no + 1;
			}
			if ($numb != 0) {
				$vn = $numb;
			}
			///////////////////////////// 
			if ($exist == 1) 
			{
				mysqli_query($link, "INSERT INTO orders (client_id,voucher_no,item, type, unityp, service, period, date, status, insured, user) 
					VALUES ($clientid,$vn,'MUSA-TM', 'TM', 200, $service, '$period', '$date', '$status', 0, '$uid')");
				$_SESSION['prod'] = 'MUSA-TM';			

				$c = mysqli_query($link, "SELECT order_id FROM orders WHERE item='MUSA-TM' AND date='$date' AND type='TM' AND user='$uid'");
				if(!$c){ die('Error 77: '.mysqli_error($link));}
				while($rw=mysqli_fetch_array($c,MYSQLI_ASSOC)){	$oid=$rw['order_id']; }

				// if(file_exists($cashFile)){
				
				if ($service == 7)
					tm_json($id,'ops','opd','opd',$period,$vn,$prod,$categorie,$oid,$date,$cases,$service,$uid);
					// $consult = new Consult('../../database/opd.json');
				// elseif ($id == $pcm_id)
				// 	$consult = new Consult('../../database/pcmi.json');
				// elseif ($id == $red_id)
				// 	$consult = new Consult('../../database/pcmi-red.json');
				// elseif ($id == $yellow_id)
				// 	$consult = new Consult('../../database/pcmi-yellow.json');
				// elseif ($id == $other_id)
				// 	$consult = new Consult('../../database/others.json');

					
			}
			// }
			echo '<center><font color="#009900"><strong>Submited successfully</strong></font></center>';
		}
	?>
	<form action="ind.php?id=<?php echo $id; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>&uid=<?php echo $uid; ?>&service=<?php echo $service; ?>" method="post">
		<input type="text" value="200" hidden="hidden" name="tm" />
		<input type="hidden" name="clientid" value="<?php echo $id ?>" />
		<input type="hidden" name=" date" value="<?php echo $date ?>" />
		<input type="hidden" name="period" value="<?php echo $period ?>" />
		<input type="hidden" name="categorie" value="<?php echo $categorie ?>" />
		<input type="hidden" name="service" value="<?php echo $service ?>" />
		<input type="hidden" name="uid" value="<?php echo $uid ?>" />
		<input type="submit" style="background-color:#F66; height:40px; width:250px; font-size:16px; font-weight:300; cursor:pointer;" value="MUSA-Ticket moderateur(200)" />
	</form>
</body>

</html>
