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
	<script>
		function scrape_rssb(cid, id, age, name, date, nurse, med, diag, consu, lab, act, conso, ref, hosp, amb) {
			// const name = JSON.stringify(nam);
			//  console.log(id,age,name,date,nurse,med,diag,consu,lab,act,conso,ref,hosp,amb);
			// console.info(name);
			//var vouch = document.getElementById('voucher').value;
			var xhttp = new XMLHttpRequest();
			xhttp.onreadystatechange = function() {
				if (xhttp.readyState = 4 && xhttp.status == 200)
					console.log(xhttp.responseText);
			};
			xhttp.open("GET", "../scrape_login/sending.php?client_id=" + cid + "&id=" + id + "&age=" + age + "&name=" + name + "&date=" + date + "&nurse=" + nurse + "&med=" + med + "&diag=" + diag + "&consu=" + consu + "&lab=" + lab + "&act=" + act + "&conso=" + conso + "&ref=" + ref + "&hosp=" + hosp + "&amb=" + amb, true);
			xhttp.send();
		}
	</script>
</head>

<body>
	<?php
	include('../link.php');
	include 'php/manage_invoice.php';
	session_start();
	error_reporting(E_ERROR | E_PARSE);

	$id = $_GET['id'];
	$uid = $_GET['uid'];
	$insu = $_GET['insu'];
	$date = $_GET['date'];
	$period = $_GET['period'];
	$categorie = $_GET['categorie'];
	$today = date('Y-m-d');

	if (isset($_POST['transfer'])) {
		$prices = "SELECT * FROM orders WHERE client_id='$id' AND item='558' AND date='$date' AND user='$uid'";
		$retvalprices = mysqli_query($link, $prices);
		if (!$retvalprices) {
			die('Could not get data: ' . mysqli_error($link));
		}
		if (mysqli_num_rows($retvalprices) > 0) {
			echo '<font size=+1 color="#FF0000" style="position:absolute;left:800px;top:165px;"><strong>Transfer already Added !!!</strong></font>';
		} else {
			$service = $_GET['service'];
			$a = mysqli_query($link, "INSERT INTO orders (client_id,item, type, quantity, unityp, service, period, date, status, insured, user) 
                                VALUES ($id,'558', 'consommable', 1, 100, $service, '$period', '$date', 'finished',0, '$uid')");
			if (!$a) {
				die('Could not Insert data: ' . mysqli_error($link));
			}

			$c = mysqli_query($link, "SELECT order_id FROM orders WHERE item='558' AND date='$date' AND type='consommable' AND user='$uid'");
			if (!$c) {
				die('Error 77: ' . mysqli_error($link));
			}
			while ($rw = mysqli_fetch_array($c, MYSQLI_ASSOC)) {
				$oid = $rw['order_id'];
			}

			$b = mysqli_query($link, "UPDATE consommables SET qtty =qtty-1  WHERE name_consommable ='TRANSFER'"); //update the stock qtty
			if (!$b) {
				die('Could not Update data: ' . mysqli_error($link));
			}
			$_SESSION['prod'] = $prod;

			//=================================================
			// Mustapha code ibifasha JSON :
			//=================================================

			// if(file_exists($cashFile))
			// {
			// if ($id == $opd_id)
			//  $consult = new Consult('../../database/opd.json');
			// elseif ($id == $pcm_id)
			//  $consult = new Consult('../../database/pcmi.json');
			// elseif ($id == $red_id)
			//  $consult = new Consult('../../database/pcmi-red.json');
			// elseif ($id == $yellow_id)
			//  $consult = new Consult('../../database/pcmi-yellow.json');
			// elseif ($id == $other_id)
			//  $consult = new Consult('../../database/others.json');

			// $time = date('Y-m-d H:i:s');

			// $data_veri = [["item_veri_type" => "consommables", "item_order_id" => $oid, "item_u_p" => 100, "item_quantity" => 1, "item" => "TRANSFER", "date" => $date, "time" => $time, "amounted" => 0, "comment" => ""]];

			// $data = [[
			//  "conso_type" => "consommable", "conso_order_id" => $oid, "conso_u_p" => 100, "conso_quantity" => 1, "conso_item" => "TRANSFER", "service" => $service, "period" => $period,
			//  "date" => $date, "status" => "finished", "insured" => 0, "user" => $uid, "checked" => 1, "verified" => 0
			// ]];

			// $consult->updateconsum($id, 'items', $data, 1, 1, $period, $prod);

			// $consult->updateVerif($id, 'items', 'consommables', $data_veri);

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
				$cons = 0;
				$tot = 0;
				if (!empty($id)) {
					$products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='consultation' AND orders.date='$date'";
					$retval = mysqli_query($link, $products);
					if (!$retval) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
						$cons += $row['unityp'];
						echo '<div style=" border-bottom:1px solid #000;">' . $row['act'] . '<b>(' . $row['unityp'] . 'Frw)</b><br>';
						echo '</div>';
					}
				}
				?>
			</td>
			<td>
				<?php
				$lab = 0;
				$lab_not = 0; //lab not covered by the insurance 
				$i = 0;
				$total = 0;
				if (!empty($id)) {
					$products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$date'";
					$retval = mysqli_query($link, $products);
					if (!$retval) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
						//   $i++;
						$actid = $row['act_id'];

						if ($row['insured'] == '1')
							$lab += $row['unityp']; //calculation for insured services 
						else
							$lab_not += $row['unityp']; //calculation for not insured services                
						if ($actid == 10 || $actid == 11 || $actid == 12 || $actid == 113 || $actid == 114 || $actid == 115 || $actid == 110 || $actid == 111 || $actid == 112 || $actid == 127 || $actid == 125 || $actid == 124 || $actid == 126 || $actid == 133 || $actid == 130 || $actid == 131 || $actid == 132) {
							echo '<div style=" border-bottom:1px solid #000;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-&nbsp;' . $row['act'] . '<b>(' . $row['unityp'] . 'Frw)</b><br>';
						} else {
							$i++;
							echo '<div style=" border-bottom:1px solid #000;"><b>' . $i . ')</b>' . $row['act'] . '<b>(' . $row['unityp'] . 'Frw)</b><br>';
						}
						echo '</div>';
					}
					$total += $lab;
				}
				echo '<strong>TOTAL:' . $total . '</strong>';
				?>
			</td>
			<?php
			////////////////////////////////////////voucher-numbering//////////////////////////////////////////////////   
			if (!empty($date)) {
				$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1");
				if (!$az) {
					die('Could not Insert data: 8' . mysqli_error($link));
				}
				while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
					$numb = $rowv['voucher_no'];
				}

				if ($insu == 'MUSA') {
					echo '<iframe style="position:absolute; border: 0px solid #F00; height: 0px; width: 0px; background-color: #FFF; top:292px; left:500px;" src="../numbering.php?id=' . $id . '&date=' . $date . '&insu=' . $insu . '"></iframe>';
				}
			}
			////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
			?>
			<td bgcolor="#F7F7F7">
				<?php
				$i = 0;
				$tot = 0;
				$med = 0;
				$med_not = 0; //not insured medecines 
				$total = 0;
				$a = 0;
				$b = 0;
				if (!empty($id)) {
					$products = "SELECT * FROM orders,products WHERE orders.client_id=$id AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$date'";
					$retval = mysqli_query($link, $products);
					if (!$retval) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
						$tot = $row['quantity'] * $row['unityp'];
						if ($row['insured'] == '1')
							$med += $tot;
						else
							$med_not += $tot;
						$i++;
						echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['description'] . '<b>(' . $row['quantity'] . '*' . $row['unityp'] . 'Frw=' . $row['unityp'] * $row['quantity'] . 'Frw)</b><br>';
						echo '</div>';
					}
					$total += $med;
				}
				echo '<strong>TOTAL:' . $total . '</strong>';
				?>
			</td>
			<td>
				<?php
				$i = 0;
				$tot = 0;
				$conso = 0;
				$conso_not = 0;
				$total = 0;
				if (!empty($id)) {
					$products = "SELECT * FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.type='consommable' AND orders.date='$date'";
					$retval = mysqli_query($link, $products);
					if (!$retval) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
						$tot = $row['quantity'] * $row['unityp'];
						if ($row['insured'] == '1')
							$conso += $tot;
						else
							$conso_not += $tot;
						$i++;
						echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['name_consommable'] . '<b>(' . $row['quantity'] . '*' . $row['unityp'] . 'Frw=' . $row['unityp'] * $row['quantity'] . 'Frw)</b><br>';
						echo '</div>';
					}
					$total += $conso;
				}
				echo '<strong>TOTAL:' . $total . '</strong>';
				?>
			</td>
			<td bgcolor="#F7F7F7">
				<?php
				$i = 0;
				$tot = 0;
				$soins = 0;
				$soins_not = 0;
				$total = 0;
				$acc = 0;
				if (!empty($id)) {
					$products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='soins' AND orders.date='$date'";
					$retval = mysqli_query($link, $products);
					if (!$retval) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
						$accou = $row['item'];
						$tot = $row['quantity'] * $row['unityp'];
						if ($row['insured'] == '1')
							$soins += $tot;
						else
							$soins_not += $tot;
						$i++;
						echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['act'] . '<b>(' . $row['quantity'] . '*' . $row['unityp'] . 'Frw=' . $row['unityp'] * $row['quantity'] . 'Frw)</b><br>';
						echo '</div>';
					}
					$total += $soins;
				}
				echo '<strong>TOTAL:' . $total . '</strong>';
				?>
			</td>
			<td>
				<?php
				$i = 0;
				$tot = 0;
				$hosp = 0;
				$hosp_not = 0;
				$total = 0;
				if (!empty($id)) {
					$products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='hospitalisation' AND orders.date='$date'";
					$retval = mysqli_query($link, $products);
					if (!$retval) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
						$tot = $row['quantity'] * $row['unityp'];
						if ($row['insured'] == '1')
							$hosp += $tot;
						else
							$hosp_not += $tot;
						$i++;
						echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['act'] . '<b>(' . $row['quantity'] . '*' . $row['unityp'] . 'Frw=' . $row['unityp'] * $row['quantity'] . 'Frw)</b><br>';
						echo '</div>';
					}
					$total += $hosp;
				}
				echo '<strong>TOTAL:' . $total . '</strong>';
				?>
			</td>
			<td>
				<?php
				$i = 0;
				$tot = 0;
				$amb = 0;
				$amb_not = 0;
				if (!empty($id)) {
					$ambulance = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='ambulance' AND orders.date='$date'";
					$retval_ambu = mysqli_query($link, $ambulance);
					if (!$retval_ambu) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row_ambu = mysqli_fetch_array($retval_ambu, MYSQLI_ASSOC)) {
						$tot = $row_ambu['quantity'] * $row_ambu['unityp'];
						if ($row_ambu['insured'] == '1')
							$amb += $tot;
						else
							$amb_not += $tot;
						$i++;
						echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row_ambu['act'] . '<b>(' . $row_ambu['quantity'] . '*' . $row_ambu['unityp'] . 'Frw=' . $row_ambu['unityp'] * $row_ambu['quantity'] . 'Frw)</b><br>';
						echo '</div>';
					}
					$tm = 0;
					$products = "SELECT unityp FROM orders WHERE client_id=$id AND type='TM' AND date='$date'";
					$retval = mysqli_query($link, $products);
					if (!$retval) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
						$tm = $row['unityp'];
					}
					$gt = $cons + $lab + $med + $conso + $soins + $hosp + $amb;
					if ($amb > 0 && $categorie > 1) {
						$tm1 = $amb * 0.1;
						$tm = $tm + $tm1;
					}
					$tot_not = $lab_not + $med_not + $conso_not + $soins_not + $hosp_not + $amb_not;
				}
				?>
			</td>
		</tr>
	</table>
	<br />
	<center>
		<table style="font-size:13px; border-collapse: collapse;border-style:thin; border-color:#F00; font-size:20px;" width="0" border="1" cellspacing="0" cellpadding="0">
			<tr>
				<td colspan="3">Assurance et TM <?php //echo $acc 
																				?> </td>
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
						if ($insu == 'MUSA')
							$products = "SELECT MAX(voucher_no) AS voucher FROM orders WHERE client_id=$id AND date='$date'";
						else
							$products = "SELECT MAX(voucher_no) AS voucher,voucher_rssb FROM orders WHERE client_id=$id AND date='$date'";
						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$vn = $row['voucher'];
							$vnrssb = $row['voucher_rssb'];
							if ($vnrssb == 0) {
								//---------//
								// Web Scraping 
								$his_name = [];
								$sel = "SELECT * FROM clients WHERE client_id = $id";
								$qry = mysqli_query($link, $sel);
								$my_row = mysqli_fetch_array($qry);

								$his_phone_nbr = $my_row['police'];
								$his_na = $my_row['beneficiary'];
								if (strpos(strtoupper($his_na), 'BEBE ') !== false) {
									$his_nam = substr($his_na, 5);
								} else {
									$his_nam = $his_na;
								}
								$his_id = $my_row['insurance_code'];
								$agedate = $my_row['age'];
								$hisDate = date("Y/d/m", strtotime($agedate));
								$today = date('Y-m-d');
								$years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
								array_push($his_name, $his_nam);

								if (!empty($id)) {
									//line 522
									$diag = [];
									$nurse = [];
									$products = "SELECT * FROM diag_client,diags WHERE diag_client.diag_id=diags.id AND diag_client.client_id=$id AND diag_client.date='$date'";
									$retval = mysqli_query($link, $products);
									if (!$retval) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
										$nurs = $row['user'];
										$diag1 = $row['english'];
										array_push($diag, $diag1);
									}
									array_push($nurse, $nurs);
									//545

									$ref = [];
									$products = "SELECT * FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''";
									$retval = mysqli_query($link, $products);
									if (!$retval) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
										$refe = $row['ref'];
										array_push($ref, $refe);
									}

									$lab = [];
									$products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date' AND cache=0 AND orders.insured=1";
									$retval = mysqli_query($link, $products);
									if (!$retval) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
										$itm = $row['item'];
										$ab = $row['act'];
										$qttyl = $row['quantity'];
										// $lab.=' '.$ab;
										array_push($lab, $ab);
									}
									// print_r($lab);

									$act = [];
									$products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='soins' AND orders.date='$date' AND cache=0 AND orders.insured=1";
									$retval = mysqli_query($link, $products);
									if (!$retval) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
										$act1 = $row['act'];
										$qttya = $row['quantity'];
										array_push($act, $act1);
									}


									$hosp = [];
									$dats = [];
									$products = "SELECT act,quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='hospitalisation' AND orders.date='$date' AND cache=0 AND orders.insured=1";
									$retval = mysqli_query($link, $products);
									if (!$retval) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
										$hosp1 = $row['act'];
										$qttya = $row['quantity'];
										$res_prod = mysqli_query($link, "SELECT entry_date,exit_date FROM hospital WHERE client_id=$id AND date='$date' ");
										while ($prod_row = mysqli_fetch_array($res_prod)) {
											$entry = $prod_row['entry_date'];
											$exit = $prod_row['exit_date'];
											array_push($dats, $entry, $exit);
										}
										array_push($hosp, $row, $dats);
									}

									//924
									$conso_c1 = [];
									$products_c1 = "SELECT consommables.name_consommable,orders.quantity FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.date='$date' AND orders.type='consommable' AND cache=0 AND orders.insured=1";
									$retval_c1 = mysqli_query($link, $products_c1);
									if (!$retval_c1) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($row_c1 = mysqli_fetch_array($retval_c1, MYSQLI_ASSOC)) {
										array_push($conso_c1, $row_c1);
									}

									$consu = [];
									$res = mysqli_query($link, "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='consultation' AND orders.date='$date' AND cache=0 AND orders.insured=1");
									while ($row_med = mysqli_fetch_array($res)) {
										$consu1 = $row_med['act'];
										$qttycu = $row_med['quantity'];
										array_push($consu, $consu1);
									}

									$amb_a1 = [];
									$products_a1 = "SELECT acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='ambulance' AND orders.date='$date' AND cache=0 AND orders.insured=1";
									$retval_a1 = mysqli_query($link, $products_a1);
									if (!$retval_a1) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($row_a1 = mysqli_fetch_array($retval_a1, MYSQLI_ASSOC)) {
										array_push($amb_a1, $row_a1);
									}

									$med_m1 = [];
									$products_m1 = "SELECT products.description,orders.quantity FROM orders,products WHERE orders.item=products.prod_id AND client_id=$id AND orders.type='med' AND orders.date='$date' AND cache=0 AND orders.insured=1";
									$retval_m1 = mysqli_query($link, $products_m1);
									if (!$retval_m1) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($row_m1 = mysqli_fetch_array($retval_m1, MYSQLI_ASSOC)) {
										array_push($med_m1, $row_m1);
									}
								}
								$rtvalmed = mysqli_query($link, "SELECT * FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.client_id=$id AND diag_client.date='$date'");
								if (!$rtvalmed) {
									die('Could not get data: ' . mysqli_error($link));
								}
								if (mysqli_num_rows($rtvalmed) > 0) {
					?>
									<!--//---------//-->
									&nbsp;<a style="background-color:#fff;position:relative;right:0px;" onclick="customFunction(event,'<?= htmlspecialchars($id) ?>','<?= htmlspecialchars($his_id) ?>','<?= $years ?>','<?= htmlspecialchars(json_encode($his_name)) ?>','<?= $date ?>','<?= htmlspecialchars(json_encode($nurse)) ?>','<?= htmlspecialchars(json_encode($med_m1)) ?>','<?= htmlspecialchars(addslashes(json_encode($diag))) ?>','<?= htmlspecialchars(json_encode($consu)) ?>','<?= htmlspecialchars(json_encode($lab)) ?>','<?= htmlspecialchars(json_encode($act)) ?>','<?= htmlspecialchars(json_encode($conso_c1)) ?>','<?= htmlspecialchars(json_encode($ref)) ?>','<?= htmlspecialchars(json_encode($hosp)) ?>','<?= htmlspecialchars(json_encode($amb_a1)) ?>')" id="myLink" href="form_copy.php?client_id=<?= $id ?>&date=<?= $date ?>&vn=<?= $vn ?>" target="_blank"><span class="button">PRINT MUSA-FICHE</span></a>
									<!-- &nbsp;<a style="background-color:#fff;position:relative;right:0px;" onclick="customFunction(event,'.htmlspecialchars($his_id).','.$years.','.htmlspecialchars(json_encode($his_name)).','.$date.','.htmlspecialchars(json_encode($nurse)).','.htmlspecialchars(json_encode($med_m1)).','.htmlspecialchars(addslashes(json_encode($diag))).','.htmlspecialchars(json_encode($consu)).','.htmlspecialchars(json_encode($lab)).','.htmlspecialchars(json_encode($act)).','.htmlspecialchars(json_encode($conso_c1)).','.htmlspecialchars(json_encode($ref)).','.htmlspecialchars(json_encode($hosp)).','.htmlspecialchars(json_encode($amb_a1)).')" id="myLink" href="form_copy.php?client_id=' . $id . '&date=' . $date . '&vn=' . $vn . '" target="_blank"><span class="button">PRINT MUSA-FICHE</span></a> -->
					<?php
								} else {
									echo '&nbsp;<button disabled="disabled" title="No Diagnostic!" class="button" style="background-color: #f00; !important">PRINT MUSA-FICHE</button>';
								}
							}
						}
					}
					?>
					<?php ?>

					<!--<iframe src="../scrape_login/get_voucher.php" frameborder="0" style="background-color: #ccc;width:60px;height: 40px;border-radius:15px;"></iframe>-->
					<?php
					// if(file_exists('../../scraping_clients/voucher.txt')){ 
					//   $vouc = file_get_contents('../../scraping_clients/voucher.txt');         
					//   echo $vouc;
					//   }else{            
					//     echo 'No Voucher !';
					//     }
					?>
					<form style="background-color:#fff;position:relative;right:-187px;width:100px;top:-42px;" action="invoice.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>&uid=<?php echo $uid; ?>&service=<?php echo $service; ?>" method="POST">
						<input type="hidden" name="transfer" value="Transfer">
						<!-- <button class="button">TRANSFER</button> -->
					</form>
				</td>
			</tr>-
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
						// this function can be found in this folder into php folder and manage_invoice file
						if ($insu == 'INDIGENT' || $insu == 'PRIVE') {
							$categorie = 0;
						}
						tot_invoice($id, $gt, $tm, $insu, $categorie);
						?>
					</center>
				</td>
				<th bgcolor="">
					<?php
					// this function can be found in this folder into php folder and manage_invoice file
					tick_modulator($id, $gt, $tm, $insu, $tot_not, $categorie);
					?>
				</th>
				<th rowspan="2" bgcolor="#00FF00">
					<div style="box-shadow: 0px 0px 20px 0px #000;">
						<?php
						// echo $categorie;
						// this function can be found in this folder into php folder and manage_invoice file
						to_be_paid($insu, $gt, $tm, $tot_not, $categorie);
						?>
						<b>
						</b>
					</div>
				</th>
			</tr>
		</table>
		<hr />
	</center>
	<script>
		function customFunction(event, cid, id, age, name, date, nurse, med, diag, consu, lab, act, conso, ref, hosp, amb) {
			event.preventDefault();
			// alert("Custom function called!");
			const link = document.getElementById('myLink');
			link.setAttribute('target', '_blank');
			const url = link.href;
			scrape_rssb(cid, id, age, name, date, nurse, med, diag, consu, lab, act, conso, ref, hosp, amb);
			window.open(url, '_blank');
		}
	</script>
</body>

</html>