<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta http-equiv="refresh" content="3">
	<script type="text/javascript" src="../highslide/highslide-with-html.js"></script>
	<link rel="stylesheet" type="text/css" href="../highslide/highslide.css" />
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
</head>

<body>
<script src="./js/manage_laboratory.js"></script>
	<?php
	include('../link.php');
	session_start();
	error_reporting(E_ERROR | E_PARSE);
	$id = $_GET['id'];
	$insu = $_GET['insu'];
	$date = $_GET['date'];
	//$date = date('Y-m-d');// added this line
	$period = $_GET['period'];
	$categorie = $_GET['categorie'];
	// echo $id.'++'.$insu.'=='.$date.'__'.$period.'--'.$categorie;
	include('./php/manage_laboratory.php');
	$today = date('Y-m-d');
	if (isset($_POST['delet'])) {
		$client_id = $_POST['client_id'];
		$diag_id = $_POST['diag_id'];
		$query = "DELETE FROM diag_client WHERE diag_id='$diag_id' AND client_id='$client_id' AND date='$date'";
		$qry_run = mysqli_query($link, $query);
		if (!$qry_run) {
			die("Could not delete:" . mysqli_error($link));
		}
	}
	if (isset($_POST['deletx'])) {
		$client_id = $_POST['client_id'];
		$diag_id = $_POST['diag_id'];
		$query = "DELETE FROM diag_client_s WHERE diag_id='$diag_id' AND client_id='$client_id' AND date='$date'";
		$qry_run = mysqli_query($link, $query);
		if (!$qry_run) {
			die("Could not delete:" . mysqli_error($link));
		}
	}
	if (isset($_POST['delefe'])) {
		$client_id = $_POST['client_id'];
		$ref_id = $_POST['ref_id'];
		$query = "DELETE FROM diag_client WHERE id='$ref_id' AND client_id='$client_id' AND date='$date'";
		$qry_run = mysqli_query($link, $query);
		if (!$qry_run) {
			die("Could not delete:" . mysqli_error($link));
		}
	}
	if (isset($_POST['delets'])) {
		$client_id = $_POST['client_id'];
		$sugg_id = $_POST['sugg_id'];
		$query = "DELETE FROM sugestion WHERE id='$sugg_id' AND client_id='$client_id' AND date='$date'";
		$qry_run = mysqli_query($link, $query);
		if (!$qry_run) {
			die("Could not delete:" . mysqli_error($link));
		}
	}

	?>
	<table style="font-size:13px; border-collapse: collapse;" width="100%" border="1" cellspacing="0" cellpadding="0">
		<tr bgcolor="#D2E9FF">
			<th scope="col">Consultation</th>
			<th scope="col">Exams</th>
			<th scope="col">Medicines</th>
			<th scope="col">Consummables</th>
			<th scope="col">Acts</th>
			<th scope="col">Hospitalization</th>
			<!--<th scope="col">Ambulance</th>-->
		</tr>
		<tr style="font-size:15px;">
			<td bgcolor="#F7F7F7" id="consultation-data">
			    <!-- This section will be populated dynamically via AJAX -->
			</td>

			<script>
			// Function to fetch consultation data via AJAX and populate the table
			function fetchConsultationData(id, date) {
			    $.ajax({
			        url: 'http://localhost/medisoft/APIs/consultation/get_consultation_data.php',
			        type: 'GET',
			        data: { id: id, date: date },
			        success: function(response) {
			            const res = JSON.parse(response);
			            if (res.status === 'success') {
			                let htmlContent = '';
			                let total = 0;
			                let i = 0;
			                res.data.forEach(row => {
			                    i++;
			                    let caseStatus = row.cases === 1 ? '<b>(<font color="red">Old Case</font>)</b>' : '<b>(<font color="green">New Case</font>)</b>';
			                    let totalRow = row.unityp * row.quantity;
			                    htmlContent += `
			                        <div style="border-bottom:1px solid #000; width:auto;">
			                            ${i} - ${row.act} ${caseStatus}
			                            <b>(${totalRow} Frw)</b>
			                        </div>
			                    `;
			                    total += totalRow;
			                });

			                // Append the results to the consultation-data cell
			                $('#consultation-data').html(htmlContent);
			            } else {
			                alert('Error: ' + res.message);
			            }
			        },
			        error: function() {
			            alert('Error connecting to the server.');
			        }
			    });
			}

			// Fetch consultation data when the page loads
			$(document).ready(function() {
			    const id = <?= $id ?>;  // Pass the patient ID dynamically
			    const date = '<?= $date ?>';  // Pass the date dynamically
			    fetchConsultationData(id, date);
			});
			</script>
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
							$i++;
							$nurse=$row['user'];
							$service=$row['service'];
							$exam=$row['act_id'];
							$access=$row['access'];
							$actid = $row['act_id'];
							$item=$row['act'];
							if ($row['insured'] == '1')
							$lab += $row['unityp']; //calculation for insured services 
							else
							$lab_not += $row['unityp']; //calculation for not insured services 		
						if($exam==8){
							// echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['act'] . '12<b>';
							examin($link, $id, $date, $service); // php manage laboratory
						}else{
							echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['act'] . '34<b>';
						}
							$datex = date('Y-m-d');
							
							$com_run = mysqli_query($link, "SELECT * FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id=$id AND lab_results.date='$date' AND lab_results.exam_id=$actid");
							if (!$com_run) { die('Could not get data:' . mysqli_error($link)); }
							if(mysqli_num_rows($com_run)>0){
									while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
									$result = $rws['pos_neg_result'];
									$comment = $rws['comment'];
									if ($result == '3') {
										echo '<font color="#006600">(Negatif)</font>';
									} elseif ($result == '1') {
										echo '<font color="#FF0000">(Positif)</font>';
									} elseif ($result == '2') {
										echo '<font color="#0033FF">(' . $comment . ')</font>';
									} elseif ($result == '4') {
										echo '<font color="#0033FF">(Not Done)</font>';
									} else {
										echo '<font color="#FF00FF">(' . $result . ')</font>';
									}
								}
								echo '(' . $row['unityp'] . 'Frw)';
							}else{				
								echo '(' . $row['unityp'] . 'Frw)';
								// echo 'no';
								// echo $access;
								if($access==1){								
									$select_query = "SELECT * FROM users WHERE id=$nurse";
									$select_query_run = mysqli_query($link,$select_query);
									if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link)); }
									while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))
									{ 
										$fullname=$row['fullname']; 										
									echo'<form action="../labo/lab-rendez-vous.php" method="post">';
										echo'<input type="hidden" name="categorie" value="'.$categorie.'">';
										echo'<input type="hidden" name="period" value="'.$period.'">';
										echo'<input type="hidden" name="insu" value="'.$insu.'">';
										echo'<input type="hidden" name="service" value="'.$service.'">';
										echo'<input type="hidden" name="item" value="'.$item.'">';
										echo'<input type="hidden" name="exam_id" value="'.$exam.'">';
										echo'<input type="hidden" name="date" value="'.$date.'">';
										echo'<input type="hidden" name="id" value="'.$id.'">';	
										echo'<input type="hidden" name="exam" value="'.$fullname.'">';	
										echo'<select name="pos_neg_result" class="form-control form-control-sm" required>
										<option value=""></option>
										<option value="1">Positif</option>
										<option value="3">Negatif</option>
										<option value="2">Others</option>										
										<option value="4">Not Done</option>										
										</select>';
										echo'<input type="submit" name="confirm" value="Confirm" class="button">';
									echo'</form>';		
									}								
								}
							}
							
							echo'</b><br></div>';
						}
						$total += $lab;
					}
					echo '<strong>TOTAL:' . $total . '</strong>';
				?>
					
			</td>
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
							$itm = $row['description'];
							$tot = $row['quantity'] * $row['unityp'];
							if ($row['insured'] == '1')
							$med += $tot;
							else
							$med_not += $tot;
							$i++;
							echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['description'];
							$pos = "SELECT posologie FROM posologie WHERE item='$itm' AND client_id='$id' ";
							$retval1 = mysqli_query($link, $pos);
							if (!$retval1) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
								$posol = $rowp['posologie'];
							}
							echo '<b>(' . $row['quantity'] . '*' . $row['unityp'] . 'Frw=' . $row['unityp'] * $row['quantity'] . 'Frw)</b>';
							echo '<b>(<font color="red">' . $posol . '</font>)</b><br>';
							echo '</div>';
						}
						$total += $med;
					}
					echo '<strong>TOTAL:' . $total . '</strong><hr><font color="blue">&nbsp;&nbsp;&nbsp;Sugestion Prescription</font><hr>';
					if (!empty($id)) {
						$suggestion = "SELECT * FROM sugestion WHERE client_id=$id  AND date='$date'";
						$retval = mysqli_query($link, $suggestion);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$i++;
							echo '<form action="" method="post"><div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['description'];
							echo '<b>(' . $row['qtty'] . '</b>)';
							echo '<b>(<font color="red">' . $row['posologie'] . '</font>)</b>
							<input type="hidden" name="sugg_id" value="' . $row['id'] . '"/>
							<input type="hidden" name="client_id" value="' . $id . '"/>|
							<input type="submit" value="X" name="delets" style="color:white;background-color:#D5B7B3;background-repeat:no-repeat;width:20px;border:0px;" />';
							echo '<br></div></form>';
						}
					}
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
					////////////////////////////////////////voucher-numbering//////////////////////////////////////////////////   
						// if (!empty($date)) {
						// 	$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1");
						// 	if (!$az) {
						// 		die('Could not Insert data: 8' . mysqli_error($link));
						// 	}
						// 	while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
						// 		$numb = $rowv['voucher_no'];
						// 	}
							
						// 	if ($insu == 'MUSA') {
						// 		// echo '<iframe style="position:absolute; border: 0px solid #F00; height: 0px; width: 0px; background-color: #FFF; top:292px; left:500px;" src="../numbering.php?id=' . $id . '&date=' . $date . '&insu=' . $insu . '"></iframe>';
						// 	}
						// }
					////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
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
						//$gt=$cons+$lab+$med+$conso+$soins;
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
						// $gt=$cons+$lab+$med+$conso+$soins+$hosp;
						$total += $hosp;
					}
					echo '<strong>TOTAL:' . $total . '</strong>';
				?>
			</td>
		</tr>
	</table>
	<br />
	<hr />

	<div style="position:absolute; background-color:#FFF; width:30%;">
		<center>
			<table style="font-size:13px; border-collapse: collapse;" width="100%" border="1" cellspacing="0" cellpadding="0">
				<tr bgcolor="#D2E9FF">
					<th scope="col" style="font-size:19px;" colspan="2">Diagnostic Principale </th>
				</tr>
				<?php
					$i = 0;
					if (!empty($id)) {
						$products = "SELECT * FROM diags,diag_client WHERE diag_client.client_id=$id AND diag_client.diag_id=diags.id AND diag_client.date='$date'";
						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$i++;
							echo '<tr bgcolor="#F7F7F7" style="width:1100px; font-size:17px;">
							<td style=" border-bottom:1px solid #000;">&nbsp;' . $i . '-' . $row['english'] . '<br>';
							echo '</td><td><center><form action="" method="post">
							<input type="hidden" name="diag_id" value="' . $row['diag_id'] . '"/>
							<input type="hidden" name="client_id" value="' . $id . '"/>
							<input type="submit" value="" name="delet" style="background-image:url(../img/del.png);background-repeat:no-repeat; width:23px;border:0px;" />
							</form></center></td></tr>';
						}
					}
				?>
			</table>
		</center>
	</div>

	<div style="position:absolute; background-color:#FFF; width:30%; right:420px;">
		<center>
			<table style="font-size:13px; border-collapse: collapse;" width="100%" border="1" cellspacing="0" cellpadding="0">
				<tr bgcolor="#D2E9FF">
					<th scope="col" style="font-size:19px;" colspan="2">Second Diagnostic</th>
				</tr>
				<?php
					$i = 0;
					if (!empty($id)) {
						$products = "SELECT * FROM diagnostic,diag_client_s WHERE diag_client_s.client_id=$id AND diag_client_s.diag_id=diagnostic.id AND diag_client_s.date='$date'";
						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$i++;
							echo '<tr bgcolor="#F7F7F7" style="width:1100px; font-size:17px;">
							<td style=" border-bottom:1px solid #000;">&nbsp;' . $i . '-' . $row['diagnostic'] . '<br>';
							echo '</td><td><center><form action="" method="post">
							<input type="hidden" name="diag_id" value="' . $row['diag_id'] . '"/>
							<input type="hidden" name="client_id" value="' . $id . '"/>
							<input type="submit" value="" name="deletx" style="background-image:url(../img/del.png);background-repeat:no-repeat; width:23px;border:0px;" />
							</form></center></td></tr>';
						}
					}
				?>
			</table>
		</center>
		
	</div>

	<div style="position:absolute; background-color:#FFF; width:29%; right:1px;">
		<center>
			<table style="font-size:13px; border-collapse: collapse;" width="100%" border="1" cellspacing="0" cellpadding="0">
				<tr bgcolor="#D2E9FF">
					<th scope="col" style="font-size:19px;" colspan="2">References</th>
				</tr>
				<?php
					////////////////////////////////////////voucher-numbering//////////////////////////////////////////////////   
						// if (!empty($date)) {
						// 	$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1");
						// 	if (!$az) {
						// 		die('Could not Insert data: 8' . mysqli_error($link));
						// 	}
						// 	while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
						// 		$numb = $rowv['voucher_no'];
						// 	}
							
						// 	if ($insu == 'MUSA') {
						// 		echo '<iframe style="position:absolute; border: 0px solid #F00; height: 0px; width: 0px; background-color: #FFF; top:292px; left:500px;" src="../numbering.php?id=' . $id . '&date=' . $date . '&insu=' . $insu . '"></iframe>';
						// 	}
						// }
					////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
				?>
				<?php
					$i = 0;
					if (!empty($id)) {
						$products = "SELECT * FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''";
						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$i++;
							echo '<tr bgcolor="#F7F7F7" style="width:1100px; font-size:17px;">
							<td style=" border-bottom:1px solid #000;">&nbsp;' . $i . '-' . $row['ref'] . '<br>';
							echo '</td><td><center><form action="" method="post">
							<input type="hidden" name="ref_id" value="' . $row['id'] . '"/>
							<input type="hidden" name="client_id" value="' . $id . '"/>
							<input type="submit" value="" name="delefe" style="background-image:url(../Pimg/del.png); background-repeat:no-repeat; width:23px;border:0px;" />
							</form></center></td></tr>';
						}
					}
				?>
			</table>

		</center>
	</div>
</body>

</html>