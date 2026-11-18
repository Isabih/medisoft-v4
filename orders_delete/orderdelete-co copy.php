<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<meta http-equiv="refresh" content="" >
		<title>Untitled Document</title>
	</head>
	<body bgcolor="#BFDFFF">
		<?php 
			error_reporting(E_ERROR | E_PARSE);
			include ('../link.php');
			// ========Mustapha code================
			require('../opd/opd.class.php');
			
			$opds = json_decode(file_get_contents('../../database/opd.json'));
			$pcmis = json_decode(file_get_contents('../../database/pcmi.json'));
			$reds = json_decode(file_get_contents('../../database/pcmi-red.json'));
			$yellows = json_decode(file_get_contents('../../database/pcmi-yellow.json'));
			$others = json_decode(file_get_contents('../../database/others.json'));
			foreach($opds as $opd):endforeach;
			foreach($pcmis as $pcmi):endforeach;
			foreach($reds as $red):endforeach;
			foreach($yellows as $yellow):endforeach;
			foreach($others as $other):endforeach;
			$opd_id=$opd->client_id;
			$pcm_id=$pcmi->client_id;
			$red_id=$red->client_id;
			$yellow_id=$yellow->client_id;
			$other_id=$other->client_id;

			function orders_delete($json_nm,$json,$json_key,$id,$it,$date,$oid,$type,$json_id){

				include ('../link.php');

				$json_nm = json_decode(file_get_contents('../../database/'.$json.'.json'));	
				$opd = new Opd('../../database/'.$json.'.json');

				foreach($opds as $opd):
				
				endforeach;
						$defpe = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.item='$it' AND orders.date='$date' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
						$retvalpe = mysqli_query($link,$defpe);
						if(! $retvalpe )
						{   die('Could not get data: ' . mysqli_error($link));    }                         
						while($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC))
						{
							$oi=$defrowpe['order_id'];
							echo'<tr bgcolor="#FFFFFF">';
							echo '<td>'.$defrowpe['act'].'</td>';									   
							echo '<input type="hidden" name="insured" value="'.$defrowpe['insured'].'">';
							echo '<input type="hidden" name="unityp" value="'.$defrowpe['unityp'].'">';
							echo '<input type="hidden" name="id" value="'.$defrowpe['client_id'].'">';
							echo '<input type="hidden" name="type" value="'.$defrowpe['type'].'">';										   
							echo '<input type="hidden" name="pro" value="'.$defrowpe['item'].'">';
							echo'<td>'.$defrowpe['quantity'].'</td>';
							echo '<input type="hidden" name="qtty" value="'.$defrowpe['quantity'].'">';
							echo'<td>'.$defrowpe['unityp'].'</td>';
							$t=$defrowpe['quantity']*$defrowpe['unityp'];
							echo'<td>'.$t.'</td>'; 
							echo '<input type="hidden" name="order" value="'.$defrowpe['order_id'].'">';
							echo '<input type="hidden" name="client2" value="'.$id.'">';
							echo'<td>'.$defrowpe['time'].'</td>';
							echo'<td><textarea name="reason" rows="2" cols="20"></textarea></td>';
							echo'<td><input style="background-color:#F00;" type="submit" value="X"></td>';
							echo'</form>';
							echo '</tr>';
							// }

							//=================================================
							// Mustapha code ibifasha JSON :
							//=================================================
							// if(file_exists($cashFile))
							// {
								if ($defrowpe['client_id']== $opd_id)
									$consult = new Opd('../../database/opd.json');
								elseif ($defrowpe['client_id']== $pcm_id)
									$consult = new Opd('../../database/pcmi.json');
								elseif ($defrowpe['client_id']== $red_id)
									$consult = new Opd('../../database/pcmi-red.json');
								elseif ($defrowpe['client_id']== $yellow_id)
									$consult = new Opd('../../database/pcmi-yellow.json');
								elseif ($defrowpe['client_id']== $other_id)
									$consult = new Opd('../../database/others.json'); 

								if($typ==$type){
									$typee="consultation";
									$oid_name=$json_id;
									$oid=$oi; 
								}elseif($typ=='laboratoire'){
									$typee="laboratoire";
									$oid_name="lab_order_id";
									$oid=$oi;
								}elseif($typ=='hospitalisation'){
									$typee="hospitalisation";
									$oid_name="lab_order_id";
									$oid=$oi;
								}elseif($typ=='ambulance'){
									$typee="ambulance";
									$oid_name="lab_order_id";
									$oid=$oi;
								}elseif($typ=='soins'){
									$typee="soins";
									$oid_name="lab_order_id";
									$oid=$oi;
								}
											
								$opd->deleteorders($id,$typee,$oid_name,$oid);
							}
						//=========================================
						// Mustapha code bigarukiraha
						//=========================================

			}

			$data = array(); 
			//======================================
			session_start();
			if (isset($_POST["order"])) 
			{
				$user=$_SESSION['name'];
				$prod=$_POST['pro'];
				$qtty=$_POST['qtty'];
				$deletet=$_POST['order'];
				$code=$_POST['client2'];
				$id=$_POST['id'];
				$type=$_POST['type'];
				$unityp=$_POST['unityp'];
				$insured=$_POST['insured'];
				$date=date('Y-m-d');
				$period=date("F-Y", strtotime($date));
				$reason=$_POST['reason'];
				if($type=='med')
				{
					$med = "SELECT qtty  FROM products WHERE prod_id='$prod'";
					$retvalmed = mysqli_query($link,$med);
					if(! $retvalmed )
					{  die('Could not get data: ' . mysqli_error($link));   }                         
					while($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC))
					{	 $prev=$rowmed['qtty'];	 }
					$newq=$prev+$qtty;//new qtty		
					mysqli_query ($link,"UPDATE products SET qtty ='$newq'  WHERE prod_id ='$prod'");//update the stock qtty
				}
				if($type=='consommable')
				{
					$med = "SELECT qtty  FROM consommables WHERE id='$prod'";
					$retvalmed = mysqli_query($link,$med);
					if(! $retvalmed )
					{    die('Could not get data: ' . mysqli_error($link));     }                         
					while($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC))
					{	 $prev=$rowmed['qtty'];	 }
					$newq=$prev+$qtty;//new qtty		
					mysqli_query ($link,"UPDATE consommables SET qtty ='$newq'  WHERE id ='$prod'");//update the stock qtty
				}
				mysqli_query ($link,"DELETE FROM orders WHERE order_id=$deletet");
				mysqli_query ($link,"INSERT INTO recyclebin (client_id,item, type, quantity, unityp, period, date, status, insured, user,reason) 
                               VALUES ($id,'$prod', '$type', $qtty, $unityp, '$period', '$date','0', '$insured', '$user','$reason')");
			}
			$id=$_GET['id'];
			$date=$_GET['date'];
			if (isset($_POST["beneficiaryc"])) 
			{
				$corr_code=$_POST['codec']; 
				$corr_ben=$_POST['beneficiaryc'];
				$corr_codechef=$_POST['codechef'];
				$corr_chef=$_POST['chefdefamille'];
				$corr_cat=$_POST['cat'];
				$cl=$_POST['cl_id'];
				mysqli_query ($link,"UPDATE patients SET insurance_code ='$corr_code', beneficiary='$corr_ben', famille='$corr_codechef', chef='$corr_chef',insurance_id='$corr_cat'  WHERE client_id =$cl");
				echo ' <img src="img/yes.png"';
			}
			
			$defper = "SELECT DISTINCT patient_id, insurance, insurance_code, beneficiary, chef, famille, insurance_id FROM patients WHERE patient_id=$id ";
			$retvalper = mysqli_query($link,$defper);
			if(! $retvalper )
			{   die('Could not get data: ' . mysqli_error($link));    }                         
			while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
			{
				$id=$defrowper['patient_id'];
				echo'<form action="orderdelete-co.php?id='.$id.'" method="post">';
				echo '
				<p style="font-size:20px; text-transform:uppercase;"><span>Chef de famille:&nbsp;</span><input type="text" style=" font-size:16px;" name="chefdefamille" size="50" value="'.$defrowper['chef'].'"> <input type="hidden" name="cl_id" value="'.$id.'">-<input type="text" style=" font-size:16px;" name="codec" value="'.$defrowper['insurance_code'].'">['.$defrowper['insurance'].']&nbsp;&nbsp;&nbsp;Cat:&nbsp;<input style="width:20px; text-align:center;" type="text" name="cat" value="'.$defrowper['insurance_id'].'"
				
				<p style="font-size:20px; text-transform:uppercase;"><span>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Beneficiary:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><input type="text" style=" font-size:16px;" name="beneficiaryc" size="50" value="'.$defrowper['beneficiary'].'"> <input type="hidden" name="cl_id" value="'.$id.'">-<input type="text" style=" font-size:16px;" name="codechef" value="'.$defrowper['famille'].'">['.$defrowper['insurance'].']<br>
				<center> <input type="submit" value="CORRECTION"></center></p>';
				echo'</form><hr>';
				
				echo'<table width="0"  border="1" cellspacing="0" cellpadding="0">
				<tr bgcolor="#CCCCCC" >
				<td>Designation</td>
				<td>Qtté</td>						
				<td>Prix U</td>
				<td colspan="0">Total</td>
				<td colspan="0">Date</td>
				<td colspan="0">Observation</td>';						   
				$defper = "SELECT* FROM orders WHERE client_id=$id AND date='$date' ORDER BY time DESC ";
				$retvalper = mysqli_query($link,$defper);
				if(! $retvalper )
				{   die('Could not get data: ' . mysqli_error($link));    }                         
				while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
				{
					$typ=$defrowper['type'];
					$it=$defrowper['item'];
					$oid=$defrowper['order_id'];
					echo '<form action="orderdelete-co.php?id='.$id.'&date='.$date.'" method="post">';	
					
					if($typ=='consommable')
					{
						$defpe = "SELECT * FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.item='$it' AND orders.date='$date' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
						$retvalpe = mysqli_query($link,$defpe);
						if(! $retvalpe )
						{    die('Could not get data: ' . mysqli_error($link));     }                         
						while($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC))
						{
							$oi=$defrowpe['order_id'];

							echo'<tr bgcolor="#FFFFFF">';
							echo '<td>'.$defrowpe['name_consommable'].'</td>';										   
							echo '<input type="hidden" name="insured" value="'.$defrowpe['insured'].'">';
							echo '<input type="hidden" name="unityp" value="'.$defrowpe['unityp'].'">';
							echo '<input type="hidden" name="id" value="'.$defrowpe['client_id'].'">';
							echo '<input type="hidden" name="type" value="'.$defrowpe['type'].'">';										   
							echo '<input type="hidden" name="pro" value="'.$defrowpe['item'].'">';
							echo'<td>'.$defrowpe['quantity'].'</td>';
							echo '<input type="hidden" name="qtty" value="'.$defrowpe['quantity'].'">';
							echo'<td>'.$defrowpe['unityp'].'</td>';
							$t=$defrowpe['quantity']*$defrowpe['unityp'];
							echo'<td>'.$t.'</td>'; 
							echo '<input type="hidden" name="order" value="'.$defrowpe['order_id'].'">';
							echo '<input type="hidden" name="client2" value="'.$id.'">';
							echo'<td>'.$defrowpe['time'].'</td>';
							echo'<td><textarea name="reason" rows="2" cols="20"></textarea></td>';
							echo'<td><input style="background-color:#F00;" type="submit" value="X"></td>';
							echo'</form>';
							echo '</tr>';
						}
						//=================================================
						// Mustapha code ibifasha JSON :
						//=================================================
							if(file_exists($cashFile))
							{
								$opd = new Opd('../../database/data.json'); 

								if($typ=='consommable'){
									$typee="consommables";
									$oid_name="conso_order_id";
									$oid=$oi;
								}
											
								$opd->deleteorders($id,$typee,$oid_name,$oid);
							}
						//=========================================
						// Mustapha code bigarukiraha
						//=========================================
					}
					
					if($typ=='med')
					{
						$defpe = "SELECT * FROM orders,products WHERE orders.client_id=$id AND orders.item=products.prod_id AND orders.item='$it' AND orders.date='$date' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
						$retvalpe = mysqli_query($link,$defpe);
						if(! $retvalpe )
						{    die('Could not get data: ' . mysqli_error($link));     }                         
						while($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC))
						{
							$oi=$defrowpe['order_id'];

							echo'<tr bgcolor="#FFFFFF">';
							echo '<td>'.$defrowpe['description'].'</td>';										   
							echo '<input type="hidden" name="insured" value="'.$defrowpe['insured'].'">';
							echo '<input type="hidden" name="unityp" value="'.$defrowpe['unityp'].'">';
							echo '<input type="hidden" name="id" value="'.$defrowpe['client_id'].'">';
							echo '<input type="hidden" name="type" value="'.$defrowpe['type'].'">';										   
							echo '<input type="hidden" name="pro" value="'.$defrowpe['item'].'">';
							echo'<td>'.$defrowpe['quantity'].'</td>';
							echo '<input type="hidden" name="qtty" value="'.$defrowpe['quantity'].'">';
							echo'<td>'.$defrowpe['unityp'].'</td>';
							$t=$defrowpe['quantity']*$defrowpe['unityp'];
							echo'<td>'.$t.'</td>'; 
							echo '<input type="hidden" name="order" value="'.$defrowpe['order_id'].'">';
							echo '<input type="hidden" name="client2" value="'.$id.'">';
							echo'<td>'.$defrowpe['time'].'</td>';
							echo'<td><textarea name="reason" rows="2" cols="20"></textarea></td>';
							echo'<td><input style="background-color:#F00;" type="submit" value="X"></td>';
							echo'</form>';
							echo '</tr>';
						}
						//=================================================
						// Mustapha code ibifasha JSON :
						//=================================================
							if(file_exists($cashFile))
							{
								$opd = new Opd('../../database/data.json'); 

								if($typ=='med'){
									$typee="medicines";
									$oid_name="med_order_id";
									$oid=$oi;
								}
											
								$opd->deleteorders($id,$typee,$oid_name,$oid);
							}
						//=========================================
						// Mustapha code bigarukiraha
						//=========================================
					}
					
					if($typ=='soins' || $typ=='ambulance' || $typ=='consultation' || $typ=='laboratoire' || $typ=='hospitalisation')
					{
						$defpe = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.item='$it' AND orders.date='$date' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
						$retvalpe = mysqli_query($link,$defpe);
						if(! $retvalpe )
						{   die('Could not get data: ' . mysqli_error($link));    }                         
						while($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC))
						{
							$oi=$defrowpe['order_id'];
							echo'<tr bgcolor="#FFFFFF">';
							echo '<td>'.$defrowpe['act'].'</td>';									   
							echo '<input type="hidden" name="insured" value="'.$defrowpe['insured'].'">';
							echo '<input type="hidden" name="unityp" value="'.$defrowpe['unityp'].'">';
							echo '<input type="hidden" name="id" value="'.$defrowpe['client_id'].'">';
							echo '<input type="hidden" name="type" value="'.$defrowpe['type'].'">';										   
							echo '<input type="hidden" name="pro" value="'.$defrowpe['item'].'">';
							echo'<td>'.$defrowpe['quantity'].'</td>';
							echo '<input type="hidden" name="qtty" value="'.$defrowpe['quantity'].'">';
							echo'<td>'.$defrowpe['unityp'].'</td>';
							$t=$defrowpe['quantity']*$defrowpe['unityp'];
							echo'<td>'.$t.'</td>'; 
							echo '<input type="hidden" name="order" value="'.$defrowpe['order_id'].'">';
							echo '<input type="hidden" name="client2" value="'.$id.'">';
							echo'<td>'.$defrowpe['time'].'</td>';
							echo'<td><textarea name="reason" rows="2" cols="20"></textarea></td>';
							echo'<td><input style="background-color:#F00;" type="submit" value="X"></td>';
							echo'</form>';
							echo '</tr>';
							// }

							//=================================================
							// Mustapha code ibifasha JSON :
							//=================================================
							// if(file_exists($cashFile))
							// {
								if ($defrowpe['client_id']== $opd_id)
									$opd = new Opd('../../database/opd.json');
								elseif ($defrowpe['client_id']== $pcm_id)
									$opd = new Opd('../../database/pcmi.json');
								elseif ($defrowpe['client_id']== $red_id)
									$opd = new Opd('../../database/pcmi-red.json');
								elseif ($defrowpe['client_id']== $yellow_id)
									$opd = new Opd('../../database/pcmi-yellow.json');
								elseif ($defrowpe['client_id']== $other_id)
									$opd = new Opd('../../database/others.json'); 

								if($typ=='consultation'){
									$typee="consultation";
									$oid_name="cons_order_id";
									$oid=$oi; 
								}elseif($typ=='laboratoire'){
									$typee="laboratoire";
									$oid_name="lab_order_id";
									$oid=$oi;
								}elseif($typ=='hospitalisation'){
									$typee="hospitalisation";
									$oid_name="lab_order_id";
									$oid=$oi;
								}elseif($typ=='ambulance'){
									$typee="ambulance";
									$oid_name="lab_order_id";
									$oid=$oi;
								}elseif($typ=='soins'){
									$typee="soins";
									$oid_name="lab_order_id";
									$oid=$oi;
								}
											
								$opd->deleteorders($id,$typee,$oid_name,$oid);
							}
						//=========================================
						// Mustapha code bigarukiraha
						//=========================================
					}
					
					if($typ=='TM')
					{
						$defpe = "SELECT * FROM orders WHERE client_id=$id AND item='$it' AND date='$date' ORDER BY time DESC ";
						$retvalpe = mysqli_query($link,$defpe);
						if(! $retvalpe )
						{   die('Could not get data: ' . mysqli_error($link));     }                         
						while($defrowper = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC))
						{
							$oi=$defrowper['order_id'];

							echo'<tr bgcolor="#FFFFFF">';
							echo '<td>'.$defrowper['item'].'</td>';										   
							echo '<input type="hidden" name="insured" value="'.$defrowper['insured'].'">';
							echo '<input type="hidden" name="unityp" value="'.$defrowper['unityp'].'">';
							echo '<input type="hidden" name="id" value="'.$defrowper['client_id'].'">';
							echo '<input type="hidden" name="type" value="'.$defrowper['type'].'">';										   
							echo '<input type="hidden" name="pro" value="'.$defrowper['item'].'">';
							echo'<td>'.$defrowper['quantity'].'</td>';
							echo '<input type="hidden" name="qtty" value="'.$defrowper['quantity'].'">';
							echo'<td>'.$defrowper['unityp'].'</td>';
							$t=$defrowper['quantity']*$defrowper['unityp'];
							echo'<td>'.$t.'</td>'; 
							echo '<input type="hidden" name="order" value="'.$defrowper['order_id'].'">';
							echo '<input type="hidden" name="client2" value="'.$id.'">';
							echo'<td>'.$defrowper['time'].'</td>';
							echo'<td><textarea name="reason" rows="2" cols="20"></textarea></td>';
							echo'<td><input style="background-color:#F00;" type="submit" value="X"></td>';
							echo'</form>';
							echo '</tr>';
						}

						//=================================================
						// Mustapha code ibifasha JSON :
						//=================================================
							// if(file_exists($cashFile))
							// {
								if ($id == $opd_id)
									$consult = new Consult('../../database/opd.json');
								elseif ($id == $pcm_id)
									$consult = new Consult('../../database/pcmi.json');
								elseif ($id == $red_id)
									$consult = new Consult('../../database/pcmi-red.json');
								elseif ($id == $yellow_id)
									$consult = new Consult('../../database/pcmi-yellow.json');
								elseif ($id == $other_id)
									$consult = new Consult('../../database/others.json');

								if($typ=='TM'){
									$typee="musa_tm";
									$oid_name="tm_order_id";
									$oid=$oi;
								}
											
								$opd->deleteorders($id,$typee,$oid_name,$oid);
							// }
						//=========================================
						// Mustapha code bigarukiraha
						//=========================================
					}
				}
				echo'</table>';

			}				 				     
			?>
</body>

</html>