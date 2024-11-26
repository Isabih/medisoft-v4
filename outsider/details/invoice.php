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
		session_start();
		error_reporting(E_ERROR | E_PARSE);
		//==============Mustapha====================
		require('../consultation/consult.class.php');

		$cashFile ='../../database'.DIRECTORY_SEPARATOR.'data.json';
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

					if(file_exists($cashFile))
					{
						$consult = new Consult('../../database/data.json');

						$time = date('Y-m-d H:i:s');

						$data_veri=[["item_veri_type"=>"consommables","item_order_id"=>$oid,"item_u_p"=>100,"item_quantity"=>1,"item"=>"TRANSFER","date"=>$date,"time"=>$time,"amounted"=>0,"comment"=>""]];

						$data=[["conso_type"=>"consommable","conso_order_id"=>$oid,"conso_u_p"=>100,"conso_quantity"=>1,"conso_item"=>"TRANSFER","service"=>$service,"period"=>$period,
						"date"=>$date,"status"=>"finished","insured"=>0,"user"=>$uid,"checked"=>1,"verified"=>0]];

						$consult->updateconsum($id,'items',$data,1,1,$period,$prod);

						$consult->updateVerif($id,'items','consommables',$data_veri);

					}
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
					$cons=0;
					$tot=0;
					if (!empty($id))
					{
						$products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='consultation' AND orders.date='$date'";
						$retval = mysqli_query($link,$products);
						if(! $retval )
						{
							die('Could not get data: ' . mysqli_error($link));
						}                         
						while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
						{
							$cons+=$row['unityp'];
							echo '<div style=" border-bottom:1px solid #000;">'.$row['act'].'<b>('.$row['unityp'].'Frw)</b><br>';
							echo'</div>';
						}
					}						   
				?>  
			</td>
			<td> 
				<?php
					$lab=0;
					$lab_not=0;//lab not covered by the insurance 
					$i=0;
					$total=0;
					if (!empty($id))
					{
						$products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$date'";
						$retval = mysqli_query($link,$products);
						if(! $retval )
						{
							die('Could not get data: ' . mysqli_error($link));
						}                         
						while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
						{				
							//   $i++;
							$actid=$row['act_id'];
							
							if ($row['insured']=='1')
							$lab+=$row['unityp'];//calculation for insured services 
							else
							$lab_not+=$row['unityp'];//calculation for not insured services 				  
							if($actid==10 || $actid==11 || $actid==12 || $actid==113 || $actid==114 || $actid==115 || $actid==110 || $actid==111 || $actid==112 || $actid==127 || $actid==125 || $actid==124 || $actid==126 || $actid==133 || $actid==130 || $actid==131 || $actid==132){
								echo '<div style=" border-bottom:1px solid #000;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-&nbsp;'.$row['act'].'<b>('.$row['unityp'].'Frw)</b><br>';	
							}else{
								$i++;
								echo '<div style=" border-bottom:1px solid #000;"><b>'.$i.')</b>'.$row['act'].'<b>('.$row['unityp'].'Frw)</b><br>';	
							}				  			 
							echo'</div>';				
						}
						$total+=$lab;				  
					}
					echo'<strong>TOTAL:'.$total.'</strong>';					  						   
				?>
			</td>  
			<td bgcolor="#F7F7F7">  
				<?php 
					$i=0;
					$tot=0;
					$med=0;
					$med_not=0;//not insured medecines 
					$total=0;
					$a=0;
					$b=0;
					if (!empty($id))
					{
						$products = "SELECT * FROM orders,products WHERE orders.client_id=$id AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$date'";
						$retval = mysqli_query($link,$products);
						if(! $retval )
						{
							die('Could not get data: ' . mysqli_error($link));
						}                         
						while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
						{
							$tot=$row['quantity']*$row['unityp'];
							if ($row['insured']=='1')
							$med+=$tot;
							else
							$med_not+=$tot;
							$i++;
							echo '<div style=" border-bottom:1px solid #000;">'.$i.'-'.$row['description'].'<b>('.$row['quantity'].'*'.$row['unityp'].'Frw='.$row['unityp']*$row['quantity'].'Frw)</b><br>';
							echo'</div>';
						}
						$total+=$med;				  
					}
					echo'<strong>TOTAL:'.$total.'</strong>';		  						   
				?>      
			</td>     
			<td>
				<?php 
					$i=0;
					$tot=0;
					$conso=0;
					$conso_not=0;
					$total=0;
					if (!empty($id))
					{
						$products = "SELECT * FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.type='consommable' AND orders.date='$date'";
						$retval = mysqli_query($link,$products);
						if(! $retval )
						{
							die('Could not get data: ' . mysqli_error($link));
						}                         
						while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
						{
							$tot=$row['quantity']*$row['unityp'];
							if ($row['insured']=='1')
							$conso+=$tot;
							else
							$conso_not+=$tot;
							$i++;
							echo '<div style=" border-bottom:1px solid #000;">'.$i.'-'.$row['name_consommable'].'<b>('.$row['quantity'].'*'.$row['unityp'].'Frw='.$row['unityp']*$row['quantity'].'Frw)</b><br>';
							echo'</div>';
						}
						$total+=$conso;				  
					}
					echo'<strong>TOTAL:'.$total.'</strong>';						   
				?> 
			</td>  
			<td bgcolor="#F7F7F7"> 
				<?php 
					$i=0;
					$tot=0;
					$soins=0;
					$soins_not=0;
					$total=0;
					$acc=0;
					if (!empty($id))
					{
						$products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='soins' AND orders.date='$date'";
						$retval = mysqli_query($link,$products);
						if(! $retval )
						{
							die('Could not get data: ' . mysqli_error($link));
						}                         
						while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
						{
							$accou=$row['item'];				
							$tot=$row['quantity']*$row['unityp'];
							if ($row['insured']=='1')
							$soins+=$tot;
							else
							$soins_not+=$tot;
							$i++;
							echo '<div style=" border-bottom:1px solid #000;">'.$i.'-'.$row['act'].'<b>('.$row['quantity'].'*'.$row['unityp'].'Frw='.$row['unityp']*$row['quantity'].'Frw)</b><br>';
							echo'</div>';
						}						   	   
						$total+=$soins;				  
					}
					echo'<strong>TOTAL:'.$total.'</strong>';						   
				?>   
			</td> 
			<td>
				<?php 
					$i=0;
					$tot=0;
					$hosp=0;
					$hosp_not=0;
					$total=0;
					if (!empty($id))
					{
						$products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='hospitalisation' AND orders.date='$date'";
						$retval = mysqli_query($link,$products);
						if(! $retval )
						{
							die('Could not get data: ' . mysqli_error($link));
						}                         
						while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
						{				 
							$tot=$row['quantity']*$row['unityp'];
							if ($row['insured']=='1')
							$hosp+=$tot;
							else
							$hosp_not+=$tot;
							$i++;
							echo '<div style=" border-bottom:1px solid #000;">'.$i.'-'.$row['act'].'<b>('.$row['quantity'].'*'.$row['unityp'].'Frw='.$row['unityp']*$row['quantity'].'Frw)</b><br>';
							echo'</div>';
						}						   	   
						$total+=$hosp;				  
					}
					echo'<strong>TOTAL:'.$total.'</strong>';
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
						$products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='ambulance' AND orders.date='$date'";
						$retval = mysqli_query($link,$products);
						if(! $retval )
						{
							die('Could not get data: ' . mysqli_error($link));
						}                         
						while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
						{
							$tot=$row['quantity']*$row['unityp'];
							if ($row['insured']=='1')
							$amb+=$tot;
							else
							$amb_not+=$tot;
							$i++;
							echo '<div style=" border-bottom:1px solid #000;">'.$i.'-'.$row['act'].'<b>('.$row['quantity'].'*'.$row['unityp'].'Frw='.$row['unityp']*$row['quantity'].'Frw)</b><br>';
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
						if ($insu == 'MUSA') {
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
								echo '&nbsp;<a style="background-color:#fff;position:relative;right:0px;" href="form_copy.php?client_id=' . $id . '&date=' . $date . '&vn=' . $vn . '" target="_blank"><button class="button">PRINT MUSA-FICHE</button></a>';
							}
						}
					?>
					<form style="background-color:#fff;position:relative;right:-187px;width:100px;top:-42px;" action="invoice.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>&uid=<?php echo $uid; ?>&service=<?php echo $service; ?>" method="POST">
						<input type="hidden" name="transfer" value="Transfer">
						<button class="button">TRANSFER</button>
					</form>
				</td>
			</tr>
			<tr bgcolor="#D2E9FF">
				<th scope="col">TOTAL</th>
				<th scope="col"><?php if (!empty($id)) echo $insu; ?></th>
				<th scope="col" width="50">TICKET MODERATEUR</th>
			</tr>
			<tr>
				<th scope="row"><?php if (!empty($id)) echo $gt; ?></th>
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
							}
						?>
					</center>
				</td>
				<th bgcolor="">
					<?php
						if (!empty($id)) //check if client exists
						{
							if ($insu == 'MUSA') {
								echo $tm;
								$tot_not = $tot_not + $tm;
							} elseif ($insu == 'MEDIPLAN') {
								echo $mediplan_ass;
								$tot_not = $tot_not + $mediplan_ass;
							} elseif ($insu == 'SAHAM') {
								echo $saham_ass;
								$tot_not = $tot_not + $saham_ass;
							} elseif ($insu == 'COMPASSION') {
								echo 0;
							} elseif ($insu == 'PRIVE') {
								//echo $tot_not;
							} elseif ($insu == 'INDIGENI') {
								//echo $prive;
							} elseif ($insu == 'RSSB') {
								echo $rssb_ass;
								$tot_not = $tot_not + $rssb_ass;
							} elseif ($insu == 'MMI') {
								echo $mmi_ass;
								$tot_not = $tot_not + $mmi_ass;
							} elseif ($insu == 'SANLAM') {
								echo $corar_ass;
								$tot_not = $tot_not + $corar_ass;
							} elseif ($insu == 'RADIANT') {
								echo $radiant_ass;
								$tot_not = $tot_not + $radiant_ass;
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
							} else {
								echo $tot_not;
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