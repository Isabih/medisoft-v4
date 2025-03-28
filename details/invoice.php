<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta http-equiv="refresh" content="3">
	<script type="text/javascript" src="highslide/highslide-with-html.js"></script>
	<link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
	<title>Untitled Document</title>
	<script>
		function getVote(int) {
			if (window.XMLHttpRequest) {
				// code for IE7+, Firefox, Chrome, Opera, Safari
				xmlhttp = new XMLHttpRequest();
			} else { // code for IE6, IE5
				xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
			}
			xmlhttp.onreadystatechange = function() {
				if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
					document.getElementById("poll").innerHTML = xmlhttp.responseText;
				}
			}
			xmlhttp.open("GET", "sec.php?district=" + int, true);
			xmlhttp.send();
		}
	</script>
	<style>
		.button {
			border: hidden;
			display: inline-block;
			border-radius: 4px;
			background-color: #096;
			color: #FFFFFF;
			text-align: center;
			font-size: 16px;
			padding: 10px;
			width: auto;
			transition: all 0.5s;
			cursor: pointer;
			margin: 2px;
		}
	</style>
</head>

<body>
	<?php
		include('../link.php');
		include('php/manage_invoice.php');
		session_start();
		$percentage = $_SESSION['percentage'];
		error_reporting(E_ERROR | E_PARSE);
		//==============Mustapha====================
		require('../consultation/consult.class.php');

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
	
		$data = array(); 
		//===============Mustapha====================
		$id = $_GET['id'];
		$uid = $_GET['uid'];
		$insu = $_GET['insu'];
		$date = $_GET['date'];
		$period = $_GET['period'];
		$categorie = $_GET['categorie'];
		$today = date('Y-m-d');

		if(isset($_POST['transfer']))
		{
			$prices = "SELECT * FROM orders WHERE client_id='$id' AND item='558' AND date='$date' AND user='$uid'";
			$retvalprices = mysqli_query($link, $prices);
			if (!$retvalprices) { die('Could not get data: ' . mysqli_error($link));  }
			if (mysqli_num_rows($retvalprices) > 0) {
				echo '<font size=+1 color="#FF0000" style="position:absolute;left:800px;top:165px;"><strong>Transfer already Added !!!</strong></font>';
			}else{
				$service = $_GET['service'];
				$a = mysqli_query($link, "INSERT INTO orders (client_id,item, type, quantity, unityp, service, period, date, status, insured, user) 
								VALUES ($id,'558', 'consommable', 1, 100, $service, '$period', '$date', 'finished',0, '$uid')");
				if (!$a) { die('Could not Insert data: ' . mysqli_error($link)); }
				
				$c = mysqli_query($link, "SELECT order_id FROM orders WHERE item='558' AND date='$date' AND type='consommable' AND user='$uid'");
				if(!$c){ die('Error 77: '.mysqli_error($link));}
				while($rw=mysqli_fetch_array($c,MYSQLI_ASSOC)){
					$oid=$rw['order_id'];
				}

				$b = mysqli_query($link, "UPDATE consommables SET qtty =qtty-1  WHERE name_consommable ='TRANSFER'"); //update the stock qtty
				if (!$b) { die('Could not Update data: ' . mysqli_error($link)); }
				$_SESSION['prod'] = $prod;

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

						$time = date('Y-m-d H:i:s');

						$data_veri=[["item_veri_type"=>"consommables","item_order_id"=>$oid,"item_u_p"=>100,"item_quantity"=>1,"item"=>"TRANSFER","date"=>$date,"time"=>$time,"amounted"=>0,"comment"=>""]];

						$data=[["conso_type"=>"consommable","conso_order_id"=>$oid,"conso_u_p"=>100,"conso_quantity"=>1,"conso_item"=>"TRANSFER","service"=>$service,"period"=>$period,
						"date"=>$date,"status"=>"finished","insured"=>0,"user"=>$uid,"checked"=>1,"verified"=>0]];

						$consult->updateconsum($id,'items',$data,1,1,$period,$prod);

						$consult->updateVerif($id,'items','consommables',$data_veri);

					// }
				//=========================================
				// Mustapha code bigarukiraha
				//=========================================
			}
		}
	?>
	<table style="font-size:13px; border-collapse: collapse;" width="0" border="1" cellspacing="0" cellpadding="0">
		<tr bgcolor="#D2E9FF">
			<th scope="col">Consultation</th>
			<th scope="col">Examens</th>
			<th scope="col">Medicaments</th>
			<th scope="col">Consomables</th>
			<th scope="col">Actes</th>
			<th scope="col">Hospitalisation</th>
			<th scope="col">Ambulance</th>
		</tr>
		<tr style="font-size:15px;">  
			<td bgcolor="#F7F7F7" style="width:100px;">  
				<?php 
					consultation('invoice',$id,$date);	   
				   
				?>  
			</td>
			<td> 
				<?php
					examin('invoice',$id,$date);	   
				?>
			</td>  
			<?php
				////////////////////////////////////////voucher-numbering//////////////////////////////////////////////////   
				if(!empty($date)){   
				$az=mysqli_query ($link,"SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1");		   
												if(!$az)
												{ die('Could not Insert data: 8'.mysqli_error($link)); }
													while($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC))
																							{ $numb=$rowv['voucher_no']; }
					
				if($insu=='MUSA')
				{
						echo'<iframe style="position:absolute; border: 0px solid #F00; height: 0px; width: 0px; background-color: #FFF; top:292px; left:500px;" src="../numbering.php?id='.$id.'&date='.$date.'&insu='.$insu.'"></iframe>';
				}
				}
				////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
			?>
			<td bgcolor="#F7F7F7">  
				<?php 
					medecine('invoice',$id,$date);	   
				?>      
			</td>     
			<td>
				<?php 
					consommable('invoice',$id,$date);	   
				?> 
			</td>  
			<td bgcolor="#F7F7F7"> 
				<?php 
					actes('invoice',$id,$date);	   
				?>   
			</td> 
			<td>
				<?php 
					hospitalization('invoice',$id,$date);	   
				?>   
			</td>
			<td>
				<?php 
					$i=0;
					$tot=0;
					$amb=0;
					$amb_not=0;
					if (!empty($id))
					{
						$ambulance = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='ambulance' AND orders.date='$date'";
						$retval_ambu = mysqli_query($link,$ambulance);
						if(! $retval_ambu )
						{
							die('Could not get data: ' . mysqli_error($link));
						}                         
						while($row_ambu = mysqli_fetch_array($retval_ambu, MYSQLI_ASSOC))
						{
							$tot=$row_ambu['quantity']*$row_ambu['unityp'];
							if ($row_ambu['insured']=='1')
							$amb+=$tot;
							else
							$amb_not+=$tot;
							$i++;
							echo '<div style=" border-bottom:1px solid #000;">'.$i.'-'.$row_ambu['act'].'<b>('.$row_ambu['quantity'].'*'.$row_ambu['unityp'].'Frw='.$row_ambu['unityp']*$row_ambu['quantity'].'Frw)</b><br>';
							echo'</div>';
						}				 				 				 
						$tm=0;
						$products = "SELECT unityp FROM orders WHERE client_id=$id AND type='TM' AND date='$date'";
						$retval = mysqli_query($link,$products);
						if(! $retval )
						{
							die('Could not get data: ' . mysqli_error($link));
						}             
						while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
						{				 
							$tm=$row['unityp'];					
						}				 				 				 										   	   
						$gt=$cons+$lab+$med+$conso+$soins+$hosp+$amb;   		                
						if ($amb>0 && $categorie>1)
						{
							$tm1=$amb*0.1;
							$tm=$tm+$tm1;
						}																 																 
						$tot_not=$lab_not+$med_not+$conso_not+$soins_not+$hosp_not+$amb_not;
					}
				?> 
			</td>
		</tr>
	</table>
	<br />
	<center>
		<table style="font-size:13px; border-collapse: collapse;border-style:thin; border-color:#F00; font-size:20px;" width="0" border="1" cellspacing="0" cellpadding="0">
			<tr>
				<td colspan="3">Assurance et TM <?php //echo $acc ?> </td>
				<th rowspan="2" width="200">TM + autres services non couverts par l'assurance</th>
				<td rowspan="3">
					<?php
						if ($insu == 'MUSA' && $percentage != 1) {
							$products = "SELECT * FROM orders WHERE client_id=$id AND date='$date'";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$service = $row['service'];
							}
							echo '<iframe style="border:0px solid white; height:100px;" src="ind.php?id=' . $id . '&insurance=' . $insu . '&categorie=' . $categorie . '&date=' . $date . '&period=' . $period . '&service=' . $service . '&uid=' . $uid . '">
							</iframe><br>';
						}
					?>
					<?php
						if (!empty($id) && $insu == 'MUSA') {
							$products = "SELECT MAX(voucher_no) AS voucher FROM orders WHERE client_id=$id AND date='$date'";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$vn = $row['voucher'];
								if ($percentage == 1) {
									echo '&nbsp;<a style="background-color:#fff;position:relative;right:0px;" href="../details-ten/form_copy.php?client_id=' . $id . '&date=' . $date . '&vn=' . $vn . '" target="_blank"><button class="button">PRINT MUSA-FICHE</button></a>';
								}else{
									echo '&nbsp;<a style="background-color:#fff;position:relative;right:0px;" href="form_copy.php?client_id=' . $id . '&date=' . $date . '&vn=' . $vn . '" target="_blank"><button class="button">PRINT MUSA-FICHE</button></a>';
								}
							}
						}
					?>
					<!-- <form style="background-color:#fff;position:relative;right:-187px;width:100px;top:-42px;" action="invoice.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>&uid=<?php echo $uid; ?>&service=<?php echo $service; ?>" method="POST">
						<input type="hidden" name="transfer" value="Transfer">
						<button class="button">TRANSFER</button>
					</form> -->
				</td>
			</tr> 
			<tr bgcolor="#D2E9FF">
				<th scope="col">TOTAL</th>
				<th scope="col"><?php if (!empty($id)) echo $insu; ?></th>
				<th scope="col" width="50">TICKET MODERATEUR</th>
			</tr>
			<tr>
				<th scope="row"><?php if (!empty($id)) echo $gt ; ?></th>
				<td>
					<center>
						<?php
							if (!empty($id)) // check if client exists and then calculate by percentages paid by the insurance.
							{
								$ass = 0;
								$adh = 0;
								$musap = $gt - $tm;
								if (empty($categorie)) {
									$rssbp = $gt * 0.85;
									$rssb_ass = $gt * 0.15;
									$mmip = $gt * 0.85;
									$mmi_ass = $gt * 0.15;
									//$mediplanp=$gt*0.80;
									//$mediplan_ass=$gt*0.20;
									$sahamp = $gt * 0.90;
									$saham_ass = $gt * 0.10;
									//$radiantp=$gt*0.90;//NOT YET CONFIRMED
									//$radiant_ass=$gt*0.10;//NOT YET CONFIRMED			
								} else {
									if ($categorie == 0) {
										$categorie = 1;
									}
									$categorie = $categorie / 100;
									$assurance = 1 - $categorie;
									$rssbp = $gt * $assurance;
									$rssb_ass = $gt * $categorie;
									$mmip = $gt * $assurance;
									$mmi_ass = $gt * $categorie;
									//$mediplanp=$gt*$assurance;
									//$mediplan_ass=$gt*$categorie;	
									$sahamp = $gt * $assurance;
									$saham_ass = $gt * $categorie;
									//$corarp=$gt*0.90;//NOT YET CONFIRMED
									//$corar_ass=$gt*0.10;//NOT YET CONFIRMED
									//$radiantp=$gt*0.90;//NOT YET CONFIRMED
									//$radiant_ass=$gt*0.10;//NOT YET CONFIRMED		
								}
								$comp = $gt;
								$comp_ass = $gt;
								$indig = 0;
								$prive = $gt;
								if ($insu == 'MUSA') {
									echo $musap;
								} elseif ($insu == 'MEDIPLAN') {
									if ($categorie == 0) {
										$mediplanp = $gt;
										$mediplan_ass = 0;
									} else {
										$mediplanp = $gt - ($gt * $categorie);
										$mediplan_ass = $gt * $categorie;
									}
									echo $mediplanp;
								} elseif ($insu == 'SAHAM') {
									echo $sahamp;
								} elseif ($insu == 'COMPASSION') {
									echo $comp;
								} elseif ($insu == 'PRIVE') {
									//echo $prive;
								} elseif ($insu == 'INDIGENI') {
									$prive;
								} elseif ($insu == 'RSSB') {
									echo $rssbp;
								} elseif ($insu == 'MMI') {
									echo $mmip;
								} elseif ($insu == 'SANLAM') {
									if ($categorie == 0) {
										$corarp = $gt;
										$corar_ass = 0;
									} else {
										$corarp = $gt - ($gt * $categorie);
										$corar_ass = $gt * $categorie;
									}
									echo $corarp;
								} elseif ($insu == 'RADIANT') {
									if ($categorie == 0) {
										$radiantp = $gt;
										$radiant_ass = 0;
									} else {
										$radiantp = $gt - ($gt * $categorie);
										$radiant_ass = $gt * $categorie;
									}
									echo $radiantp;
								}
								elseif ($insu == 'EDEN CARE') {
									if ($categorie == 0) {
										$edenp = $gt;
										$eden_ass = 0;
									} else {
										$edenp = $gt - ($gt * $categorie);
										$eden_ass = $gt * $categorie;
									}
									echo $edenp;
								} elseif ($insu == 'UBF') {
									if ($categorie == 0) {
										$ubfp = $gt;
										$ubf_ass = 0;
									} else {
										$ubfp = $gt - ($gt * $categorie);
										$ubf_ass = $gt * $categorie;
									}
									echo $ubfp;
								} elseif ($insu == 'UR') {
									if ($categorie == 0) {
										$urp = $gt;
										$ur_ass = 0;
									} else {
										$urp = $gt - ($gt * $categorie);
										$ur_ass = $gt * $categorie;
									}
									echo $urp;
								} elseif ($insu == 'PRISONER') {
									if ($categorie == 0) {
										$prisonerp = $gt;
										$prisoner_ass = 0;
									} else {
										$prisonerp = $gt - ($gt * $categorie);
										$prisoner_ass = $gt * $categorie;
									} 
									echo $prisonerp;
								} elseif ($insu == 'SAVE THE CHILDREN') {
									if ($categorie == 0) {
										$savep = $gt;
										$save_ass = 0;
									} else {
										$savep = $gt - ($gt * $categorie);
										$save_ass = $gt * $categorie;
									} 
									echo $savep;
								} elseif ($insu == 'indigent') {
									if ($categorie == 0) {
										$indigentp = $gt;
										$indigent_ass = 0;
									} else {
										$indigentp = $gt - ($gt * $categorie);
										$indigent_ass = $gt * $categorie;
									} 
									echo $indigentp;
								}
							}
						?>
					</center>
				</td>
				<th bgcolor="">
					<?php

					if (!empty($id)) {
						if ($insu == 'MUSA') {
							if ($percentage == 1) {
								$gtt = ($gt - $amb) * 0.10;
								echo $gtt + ($amb * 0.1);
								$tot_not += $gtt + ($amb * 0.1);
							} else {
								echo $tm;
								$gtt = $gt - $amb ;
								$tot_not += $gtt;
							}
						} elseif ($insu == 'MEDIPLAN') {
							echo $mediplan_ass;
							$tot_not += $mediplan_ass;
						} elseif ($insu == 'SAHAM') {
							echo $saham_ass;
							$tot_not += $saham_ass;
						} elseif ($insu == 'COMPASSION') {
							echo 0;
						} elseif ($insu == 'PRIVE') {
							//echo $tot_not;
						} elseif ($insu == 'INDIGENI') {
							//echo $prive;
						} elseif ($insu == 'RSSB') {
							echo $rssb_ass;
							$tot_not += $rssb_ass;
						} elseif ($insu == 'MMI') {
							echo $mmi_ass;
							$tot_not += $mmi_ass;
						} elseif ($insu == 'SANLAM') {
							echo $corar_ass;
							$tot_not += $corar_ass;
						} elseif ($insu == 'RADIANT') {
							echo $radiant_ass;
							$tot_not += $radiant_ass;
						} elseif ($insu == 'EDEN CARE') {
							echo $eden_ass;
							$tot_not += $eden_ass;
						}elseif ($insu == 'UBF') {
							echo $ubf_ass;
							$tot_not += $ubf_ass;
						}elseif ($insu == 'UR') {
							echo $ur_ass;
							$tot_not += $ur_ass;
						}elseif ($insu == 'PRISONER') {
							echo $prisoner_ass;
							$tot_not += $prisoner_ass;
						}elseif ($insu == 'SAVE THE CHILDREN') {
							echo $save_ass;
							$tot_not += $save_ass;
						}elseif ($insu == 'indigent') {
							echo $indigent_ass;
							$tot_not += $indigent_ass;
						} else {
							echo "Unknown insurance type: " . htmlspecialchars($insu);
						}
					}
					
					?>
				</th>
				<th rowspan="2" bgcolor="#00FF00">
					<div style="box-shadow: 0px 0px 20px 0px #000;">
						<?php
							if ($insu == 'PRIVE') {
								echo $tot_not + $prive;
							} elseif ($insu == 'INDIGENT') {
								echo $tot_not + $prive;
							} elseif ($insu == 'MUSA') {
								echo $tot_not + $tm;
							} else {
								echo round($tot_not,2);
							}
							$_SESSION['amount'] = $tot_not; //amount to pay
							$_SESSION['tm'] = $tm;
							$_SESSION['gt'] = $gt;
							$name = 'name';
						?>
						<b>
						</b>
					</div>
				</th>
			</tr>
		</table>
		<hr />
	</center>
</body>

</html>