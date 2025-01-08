<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<link href="custom.css" rel="stylesheet">
	<link href="app.css" rel="stylesheet">
	<link rel="icon" type="image/png" sizes="16x16" href="../img/favicon.ico">
	<link href="css.css" rel="stylesheet" type="text/css" media="screen" />
	<link href="consult.css" rel="stylesheet" type="text/css" media="screen" />
	<link href="../dist/css/style.min.css" rel="stylesheet">
	<script type="text/javascript" src="highslide/highslide-with-html.js"></script>
	<link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
	<style>
		label[for="GroupName6"] {
			display: inline-block;
			padding: 10px 20px;
			border: none;
			border-radius: 5px;
			cursor: pointer;
			background-color: #FFC300;
			color: white;
			margin: 6px 2px;
			text-align: center;
			text-decoration: none;
			font-size: 16px;
			font-weight: bold;
		}

		label[for="GroupName6"]:hover {
			background-color: #F3AC0A;
		}

		.user-info {
			padding: 0.5rem;
			background-color: #33b5e5;
			color: white;
			border-radius: 5px;
			/* width: 200px;  */
			height: 66px;
			margin: 1.5% 2px 0 4.4%;
		}

		/*  */

		.sidebar {
			width: 25%;
			float: left;
			margin-top: 1%;
			margin-right: -12%;
		}

		.custom-container {
			margin-bottom: 20px;
		}

		.iframe-content {
			background-color: #FFF;
			width: 75%;
			height: 600px;
			border: 1px solid #a21c1c;
			border-radius: 0px 20px 0px 20px;
			margin: 10px 0;
		}

		.custom-div .badge {
			display: inline-block;
			padding: 10px 20px;
			font-size: 16px;
			font-weight: bold;
			color: #fff;
			background-color: #28a745;
			border-radius: 5px;
			text-align: center;
			margin: 6px 2px 0 8%;
			text-transform: uppercase;
			border: none;
			cursor: pointer;

		}
	</style>
	<script type="text/javascript">
		hs.graphicsDir = 'highslide/graphics/';
		hs.outlineType = 'rounded-white';
		hs.wrapperClassName = 'draggable-header';
		$(document).ready(function () {
			$('.js-example-basic-single').select2();
		});
	</script>
	<script>
		function autoRefresh(service) {
			var x = 1;
			$.ajax({
				url: "co-waiting-list.php",
				type: "GET",
				data: "service=" + service,
				success: function (data) {
					$("#form_output").html(data);
					// console.log(data);
				},
				error: function (jXHR, textStatus, errorThrown) {
					alert(errorThrown);
				}
			}); // AJAX Get Jquery statment   
			//},3600);
		}
	</script>
	<script>
		function getVote(int, id, date, service) {
			if (window.XMLHttpRequest) {
				// code for IE7+, Firefox, Chrome, Opera, Safari
				xmlhttp = new XMLHttpRequest();
			} else { // code for IE6, IE5
				xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
			}
			xmlhttp.onreadystatechange = function () {
				if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
					document.getElementById("poll").innerHTML = xmlhttp.responseText;
				}
			}
			xmlhttp.open("GET", "test.php?product=" + int + "&id=" + id + "&date=" + date + "&service=" + service, true);
			xmlhttp.send();
		}
	</script>
	<script>
		function checkthis(type, date, value, name, client, comment, service) {
			if (type == 'text' || type == 'textarea' || type == 'date' || type == 'select-one') {
				$.ajax({
					url: "../opd/pcmdata_old.php",
					type: "GET",
					data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&service=" + service + "&type=" + type + "&comment=" + comment,
					success: function (data) {
						console.log(data);
					},
					error: function (jXHR, textStatus, errorThrown) {
						alert(errorThrown);
					}
				});
			}
		}
	</script>
	<script src="../js/jquery.js"></script>
	<?php include 'php-consult.php' ?>
</head>
<!-- plaintes -->
<?php
function plaintes($date, $code, $ind_id, $service)
{
	include('../link.php');

	echo ' <textarea style="position:relative;top:10px;width;100px;" col="20" rows="1" id="pcm' . $ind_id . '"
	name="' . $ind_id . '" value="' . $ind_id . '" placeholder="Plaintes....."
	onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',true,' . $service . ')">';
	$select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id AND service=$service";
	$retval_select = mysqli_query($link, $select);
	if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
		while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
			echo $rowselect['comment'];
		}
	}
	echo '</textarea>';
}
?>
<?php
function check_box($checked, $disabled, $code, $date, $service)
{
	if (isset($code)) {
		include('../link.php');
		// $service=$_GET['service'];
		echo '<input type="checkbox" id="pcm' . $checked . '" name="pcmi' . $checked . '" value="' . $checked . '" 
                onclick="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false,' . $service . ')"';
		$select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$checked AND service=$service";
		$retval_select = mysqli_query($link, $select);
		if ($retval_select = mysqli_num_rows($retval_select) > 0) {
			echo 'checked';
		}
		echo '>';
		// <input type="hidden" value="'.$service.'" name="service">
		// ';
	}
}

function input_box($ind_id, $code, $date, $width, $service)
{
	if (isset($code)) {
		include('../link.php');
		echo ' <input type="text" style="width:' . $width . 'px;padding:2px;border-radius:5px;border:1px solid #92f;" size="1" id="pcm' . $ind_id . '" name="' . $ind_id . '" 
                onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',false,' . $service . ')"';
		$select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id AND service=$service";
		$retval_select = mysqli_query($link, $select);
		if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
			while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
				echo 'value="' . $rowselect['value'] . '"';
			}
		}
		echo '/>';
	}
}

function input_box_depistage($ind_id, $code, $date, $width, $service)
{
	if (isset($code)) {
		include('../link.php');
		echo ' <input type="text" style="width:' . $width . 'px;padding:2px;border-radius:5px;border:1px solid #92f;" size="1" id="pcm' . $ind_id . '" name="' . $ind_id . '" 
                onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',true,' . $service . ')"';
		$select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id AND service=$service";
		$retval_select = mysqli_query($link, $select);
		if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
			while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
				echo 'value="' . $rowselect['comment'] . '"';
			}
		}
		echo '/>';
	}
}
?>


<body>
	<img src="../img/31.jpg" id="bg" alt="">
	<?php
	include('menu/menu.php');
	include('../opd/php/manage_identification.php');
	require "../php/header.php";
	?>
	<div class="form-group row">
		<div class="col-md-12"
			style="position:absolute;top:8%;background-color:#EFEFEF;border:1px solid #000;left:1%;width:98%;">
			<div class="form-group row" style="margin:5px; box-shadow:#999 0px 0px 0px 0px; width:100%;">
				<!---------------------------umwirondoro--------------------------------->
				<div class="card-header" style="width:97%;background-color:#6be3e9;box-shadow:#999 0px 2px 2px 0px;">
					<?php

					if (isset($_GET['code']) || isset($_POST['code'])) {

						$code = $_GET['code'] or $code = $_POST['code'];
						$date = $_GET['date'] or $date = $_POST['date'];
						$period = date("F-Y", strtotime($date));
						$_SESSION['period'] = $period;
						$service = $_POST['service'] or $service = $_GET['service'];
						$last = "SELECT client_id,sex,prisoner,nida,disability,age,CURDATE(),TIMESTAMPDIFF(YEAR,age,CURDATE()) AS agee,insurance_code,categorie,beneficiary,insurance,department_aff,chef,famille,village,cellule,sector FROM clients WHERE insurance_code='$code' OR client_id='$code'";
						$retval_last = mysqli_query($link, $last);
						if (!$retval_last) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
							$id = $rowlast['client_id'];
							$categorie = $rowlast['categorie'];
							$insu = $rowlast['insurance'];
							$cname = $rowlast['beneficiary'];
							$sex = $rowlast['sex'];
							$prisoner = $rowlast['prisoner'];
							$disability = $rowlast['disability'];
							$agedatezz = $rowlast['age'];
							$bene = $rowlast['beneficiary'];
							$cat = $rowlast['categorie'];
							$age = $rowlast['age'];
							$agedate = $rowlast['age'];
							$insurance_code = $rowlast['insurance_code'];
							$nida = $rowlast['nida'];
							$chef = $rowlast['chef'];
							$sector2 = $rowlast['sector'];
							$defper7 = "SELECT section FROM sector WHERE sector_code=$sector2";
							$retvalper7 = mysqli_query($link, $defper7);
							if (!$retvalper7) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($rowlast7 = mysqli_fetch_array($retvalper7, MYSQLI_ASSOC)) {
								$sector = $rowlast7['section'];
							}
							$cellule = $rowlast['cellule'];
							$village = $rowlast['village'];
							$famile = $rowlast['famille'];
							$insurance = $rowlast['insurance'];
							$dep = $rowlast['department_aff'];

							client_identity($code, $date);
							// echo '<b>&nbsp;<font size="4">' . ucfirst($rowlast['beneficiary']) . '&nbsp;&nbsp;---></b>[' . strtoupper($rowlast['insurance']) . ']';
					
							break;
						}

						if (empty($id)) {
							header("Location: ../home.php");
							exit;
						}

						$upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_number='$nida'");
						$upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);
						if ($upid == 0) {
							// echo '<script>alert("This Patient has no UPID' . $nida . ' ")</script>';
						} else {
							$type_encounter = "encounter";
							include "../encounters/create_encounters.php";
						}
						$time = date('Y-m-d H:i:s');
					}
					?>
					<label>
						Zone:
						<?= check_box(39, 40, $code, $date, $service) ?>,
						HZ:
						<?= check_box(40, 39, $code, $date, $service) ?>,
						HD:
						<?= check_box(41, 39, $code, $date, $service) ?>,&nbsp;&nbsp;
						Poids:
						<?= input_box(7, $code, $date, 45, $service); ?>, &nbsp;&nbsp;
						NC:
						<?= check_box(2, 3, $code, $date, $service) ?>,
						AC:
						<?= check_box(3, 2, $code, $date, $service) ?>,&nbsp;&nbsp;
						Taille:
						<?= input_box(8, $code, $date, 45, $service); ?>,
						Temperature:
						<?= input_box(37, $code, $date, 45, $service); ?> &deg;C,
						Tension:
						<?= input_box_depistage(45, $code, $date, 45, $service); //input_box(403, $code, $date, 45, $service); ?>&nbsp;,
						Oxygen:
						<?= input_box(38, $code, $date, 45, $service); ?>&nbsp;,
						Transferée par CHW:
						Oui
						<?= check_box(1, '', $code, $date, $service); ?>
						</form>
					</label>
					<!-- Address -->
					<?php
					$last = "SELECT * FROM clients WHERE insurance_code='$code' OR client_id='$code' ORDER BY client_id DESC LIMIT 1 ";
					$retval_last = mysqli_query($link, $last);
					if (!$retval_last) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
						$id = $rowlast['client_id'];
						$categorie = $rowlast['categorie'];
						$insu = $rowlast['insurance'];
						$cname = $rowlast['beneficiary'];
						$sectionx = $rowlast['sector'];
						$cellx = $rowlast['cellule'];
						$villagex = $rowlast['village'];


						echo '&nbsp;&nbsp;&nbsp;&nbsp;<b>Address( District: ';
						$retval_las = mysqli_query($link, "SELECT sector,district  FROM sectors_client,districts_client WHERE sectors_client.district_id=districts_client.district_id AND sectors_client.sector_id=$sectionx");
						if (!$retval_las) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
							echo $rowlas['district'] . ' -- Sector: ' . $rowlas['sector'];
						}
						echo ' -- Cell: ';
						$query = $dbh->prepare("SELECT cell  FROM cells_client WHERE cell_id=$cellx");
						$query->execute();
						$results = $query->fetchAll(PDO::FETCH_OBJ);
						if ($query->rowCount() > 0) {
							foreach ($results as $result) {
								$cell = $result->cell;
								echo $cell . ')';
							}
						}
						break;
					}
					?>

					<?php
					if (isset($_POST["noted"])) {
						// Retrieve data from the form
						$client_id = mysqli_real_escape_string($link, $_POST['client_id']); // Sanitize input
						$doctor_id = mysqli_real_escape_string($link, $_POST['doctor_id']);
						$note = mysqli_real_escape_string($link, $_POST['note']);
						$date = mysqli_real_escape_string($link, $_POST['date']);
						$sql = "INSERT INTO doctors_notes (client_id, doctor_id, note, date) VALUES ('$client_id', '$doctor_id', '$note', '$date')";

						try {
							$result = mysqli_query($link, $sql);
							if (!$result) {
								throw new Exception(mysqli_error($link));
							}
						} catch (Exception $e) {
							echo "Error: " . $e->getMessage();
						}
					}
					if (isset($_POST['note_id'])) {
						$id = $_POST['note_id'];
						mysqli_query($link, "DELETE FROM doctors_notes WHERE id=$id ");
					}
					?>
					<button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openNote();">

						Dr's Notes
					</button>&nbsp;
					<div class="form-popup2" id="note" style="top:6%;left:13%; background-color:none;">
						<div
							style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
							<button type="button" style="top:126px; background-color:#f00;color:#fff;"
								onclick="closeNote()">X</button>
							<div class="container">
								<div class="column">
									<div class="row">
										<div class="col-md-12 text-center">
											<h2>Doctor's Note</h2>
										</div>
										<?php
										// if (isset($_GET['code']) && !empty($_GET['code'])) {
										if (isset($_GET['code']) || isset($_POST['code'])) {
											$code = $_GET['code'] or $code = $_POST['code'];
										} else {
											echo "<p>Choose Client First</p>";
										}
										?>
										<?php if (isset($code) && !empty($code)): ?>
											<form action="" method="post">
												<div class="col-md-6">
													<label for="">Client ID: <span
															style="font-size:16px;font-style:italic;"><?= $code; ?></span></label>
												</div>
												<div class="col-md-6">
													<label for="">Doctor: <span
															style="font-size:16px;font-style:italic;"><?= isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : ''; ?></span></label>
												</div>
												<div class="col-md-12">
													<label for="note">Note:</label>
													<input type="text" name="note" value="" style="width: 150%; height:50px"
														columns="16">
												</div>
												<div class="col-md-12 mt-2">
													<input type="hidden" name="client_id" value="<?= $code; ?>">
													<input type="hidden" name="doctor_id"
														value="<?= isset($_SESSION['user_id']) ? htmlspecialchars($_SESSION['user_id']) : ''; ?>">
													<input type="hidden" name="date"
														value="<?= htmlspecialchars($date12); ?>">
													<input type="hidden" value="<?= htmlspecialchars($code); ?>"
														name="code" />
													<input type="hidden" value="<?= htmlspecialchars($service); ?>"
														name="service" />
													<button class="btn btn-primary" type="submit"
														name="noted">Submit</button>
												</div>
											</form>
										<?php endif; ?>



									</div>
									<!-- <input type="text" name="" value="<?= $code; ?>" disabled> -->

									<!-- <input type="text" name="" value="<?= $doctor; ?>," disabled> -->


									<!-- <label for="date">Date:</label> -->
									<!-- <input type="hidden" name="insu" value="<? //= $insu; 
									?>"> -->
								</div>
								<div class="column">
									<h2>Client's Notes</h2>
									<?php
									// Fetch and display notes for a particular client_id and date
									if (isset($code) && isset($date12)) {
										$i = 0;
										$sql = "SELECT id, note, date FROM doctors_notes WHERE client_id = '$code' AND date = '$date12'";
										$result = mysqli_query($link, $sql);

										if ($result) {
											if (mysqli_num_rows($result) > 0) {
												echo "<table style='width:100%;' class='tabl'>";
												echo "<thead><tr style='background-color:#333;color:#fff;'><th>ID</th><th>Note</th><th>Date</th><th>Action</th></tr></thead>";
												echo "<tbody>";

												while ($row = mysqli_fetch_assoc($result)) {
													$i++;
													if ($i % 2 !== 0) {
														echo "<tr style='border:1px solid #999;background-color:#666;text-align:center;'>";
													} else {
														echo "<tr style='border:1px solid #999;background-color:#999;text-align:center;'>";
													}
													echo "<td>" . $row['id'] . "</td>";
													echo "<td>" . $row['note'] . "</td>";
													echo "<td>" . $row['date'] . "</td>";
													echo '<td>
												<form method="POST" action="">
													<input type="hidden" name="note_id" value="' . $row['id'] . '">  
													<input type="hidden" name="client_id" value="' . $code . '">
													<input type="hidden" name="date" value="' . $date12 . '">
													<input type="submit" style="width:50px;height:25px;border:0px;padding:2px;background-color:#f00;color:#fff;" value="X">
												</form>
												</td>';
													echo "</tr>";
												}

												echo "</tbody>";
												echo "</table>";
											} else {
												echo "No notes found for the specified client on this date.";
											}
										} else {
											echo "Error online 447: " . mysqli_error($link);
										}
									} else {
										echo '';
									}


									?>
								</div>
							</div>
							<br><br>
						</div>
					</div>
					<?php if (!empty($code)) { ?>
						<div style="width:85% !important;">
							<?= plaintes($date, $code, 9, $service); ?>
						</div>
					<?php } ?>
					<!--------->
					<!--------->
					<?php
					if (isset($code)) {
						$zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$code' AND orders.date='$date' LIMIT 1";
						$retvalid = mysqli_query($link, $zid);
						if (!$retvalid) {
							die('Error: ' . mysqli_error($link));
						}
						while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
							$checked = $rowid['checked'];
							if ($checked == 0) {
								?>
					<a style="color:green; float:right;" href="../orderdelete-co.php?id=<?= $id; ?>&date=<?= $date; ?>"
						onmouseover="getVote(this.value,<?= $id; ?>,<?= date('Ymd', strtotime($date)); ?>,<?= $service; ?>)"
						onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
						<img src="../img/edit1.png" width="20" height="20" /><strong>Edit</strong>
					</a>
					<?php }
						}
					}
					?>
					<!--------->

				</div>
				<!---------------------------umwirondoro--------------------------------->
			</div>
			<div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:15%;float:left;">
				<div class="row">
					<div class="col-md-12">
						<?php
						if ($service == 5)
							createHeader('MATERNITY');
						if ($service == 2)
							createHeader('CPN');
						if ($service == 6)
							createHeader('ARV');
						if ($service == 4)
							createHeader('PF');
						if ($service == 8)
							createHeader('SURGERY');
						if ($service == 12)
							createHeader('BABYL');

						if (!empty($code)) {
							$days = mysqli_query($link, "SELECT * FROM diag_client WHERE client_id=$code");
							$day = mysqli_fetch_array($days);

							$startDate = new DateTime($day['date']);
							$endDate = new DateTime();
							$endDate->modify('+0 months');
							$interval = $startDate->diff($endDate);
							$dayts = $interval->days;
						} else
							$dayts = "...";
						?>
					</div>
					<div class="col-md-12">
						<span class="user-info m-2">
							<!-- <font color="gandi" size="-1"><?= $cname ?></font> -->
							was here
							<font size="-1" color="salmon"><?= $dayts ?></font> days ago.
						</span>
					</div>
					<!-- <div class="col-md-10 mt-4 mx-4 h4" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
						<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName1" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
						<label for="GroupName1"> Diagnostic secondaire</label>
					</div>
					<div class="col-md-10 mx-4 h4" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
						<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName2" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
						<label for="GroupName2"> Autre</label>
					</div> -->
					<a class="btn btn-success m-4 px-4 py-2" href="../new.php?client=<?= $code ?>" target="_blank">
						<span class="h4">Historique</span>
					</a><br>
					<hr>
					<!-- <div class="col-md-11 m-4 h4" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
					</div> -->
				</div>
			</div>

			<!-- Iframe containers -->
			<iframe id="GroupName1Div" class="iframe-content" style="display: none;"
				src="tabs-new-suggest.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></iframe>

			<iframe id="GroupName2Div" class="iframe-content" style="display: block;"
				src="tabs-new-consult.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></iframe>

		</div>
	</div>

	<?php
	////////////////////////////////////////voucher-numbering//////////////////////////////////////////////////   
	$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1");
	if (!$az) {
		die('Could not Insert data: 8' . mysqli_error($link));
	}
	while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
		$numb = $rowv['voucher_no'];
	}

	// if ($insu == 'MUSA') {
	//     echo '<iframe style="position:absolute; border: 1px solid #F00; height: 55px; width: 178px; background-color: #FFF; top:292px; left:1400px;" src="../numbering.php?id=' . $id . '&date=' . $date . '&insu=' . $insu . '"></iframe>';
	// }
	
	////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
	?>

	</div>

	<script>

		$(document).ready(function () {

			$('textarea').tokenfield({
				autocomplete: {
					source: function (request, response) {
						jQuery.get('../fetch.php', {
							query: request.term
						}, function (data) {
							data = JSON.parse(data);
							response(data);
						});
					},
					delay: 100
				}
			});

			$('#search').click(function () {
				$('#country_name').text($('#search_data').val());
			});

		});
		function openCity(evt, cityName) {
			var i, tabcontent, tablinks;
			tabcontent = document.getElementsByClassName("tabcontent");
			for (i = 0; i < tabcontent.length; i++) {
				tabcontent[i].style.display = "none";
			}
			tablinks = document.getElementsByClassName("tablinks");
			for (i = 0; i < tablinks.length; i++) {
				tablinks[i].className = tablinks[i].className.replace(" active", "");
			}
			document.getElementById(cityName).style.display = "block";
			evt.currentTarget.className += " active";
		}

		// function showIframe(iframeId) {
		// 	const iframe1 = document.getElementById('GroupName6Div');
		// 	const iframe2 = document.getElementById('GroupName7Div');

		// 	if (iframeId === 'GroupName6Div') {

		// 		if (iframe1.style.display !== 'block') {
		// 			iframe1.style.display = 'block';
		// 			iframe2.style.display = 'none';
		// 			iframe1.contentWindow.location.reload();
		// 		}
		// 	} else if (iframeId === 'GroupName7Div') {
		// 		iframe1.style.display = 'none';
		// 		iframe2.style.display = 'block';
		// 	} else {
		// 		console.error('Unexpected iframe ID:', iframeId);
		// 	}
		// }
	</script>
	<SCRIPT>
		function ShowRadioButtonDiv(IdBaseName, NumberOfButtons) {
			for (x = 1; x <= NumberOfButtons; x++) {
				CheckThisButton = IdBaseName + x;
				ThisDiv = IdBaseName + x + 'Div';
				if (document.getElementById(CheckThisButton).checked) {
					document.getElementById(ThisDiv).style.display = "block";
				} else {
					document.getElementById(ThisDiv).style.display = "none";
				}
			}
			return false;
		}
		function openNote() {
			document.getElementById("note").style.display = "block";
		}
		function closeNote() {
			document.getElementById("note").style.display = "none";
		}
		$(document).ready(function () {

			$('textarea').tokenfield({
				autocomplete: {
					source: function (request, response) {
						jQuery.get('fetch.php', {
							query: request.term
						}, function (data) {
							data = JSON.parse(data);
							response(data);
						});
					},
					delay: 100
				}
			});

			$('#search').click(function () {
				$('#country_name').text($('#search_data').val());
			});

		});
	</SCRIPT>

</body>
<link rel="stylesheet" type="text/css" href="../auto/jquery-ui.min.css">
<link rel="stylesheet" type="text/css" href="../auto/bootstrap-tokenfield.min.css">
<script src="../auto/jquery-ui.min.js"></script>
<script src="../auto/bootstrap-tokenfield.js"></script>

</html>