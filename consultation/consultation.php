<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<link href="custom.css" rel="stylesheet">
	<script src="../auto/jquery.min.js"></script>
		<link href="app.css" rel="stylesheet">
		<script src="../auto/bootstrap.min.js"></script>
	<link rel="icon" type="image/png" sizes="16x16" href="../img/favicon.ico">
	<link href="css.css" rel="stylesheet" type="text/css" media="screen" />
	<link href="consult.css" rel="stylesheet" type="text/css" media="screen" />
	<link href="../dist/css/style.min.css" rel="stylesheet">	<link href="../accordion.css" rel="stylesheet" type="text/css" media="screen" />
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
include '../encounters/hie_credential.php';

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
						$date_consu = $_GET['date'] or $date_consu = $_POST['date'];
						$period = date("F-Y", strtotime($date_consu));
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

							client_identity($code, $date_consu);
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
					if($service != 100):
					?>
					<label>
						Zone:
						<?= check_box(39, 40, $code, $date_consu, $service) ?>,
						HZ:
						<?= check_box(40, 39, $code, $date_consu, $service) ?>,
						HD:
						<?= check_box(41, 39, $code, $date_consu, $service) ?>,&nbsp;&nbsp;
						Poids:
						<?= input_box(7, $code, $date_consu, 45, $service); ?>, &nbsp;&nbsp;
						NC:
						<?= check_box(2, 3, $code, $date_consu, $service) ?>,
						AC:
						<?= check_box(3, 2, $code, $date_consu, $service) ?>,&nbsp;&nbsp;
						Taille:
						<?= input_box(8, $code, $date_consu, 45, $service); ?>,
						Temperature:
						<?= input_box(37, $code, $date_consu, 45, $service); ?> &deg;C,
						Tension:
						<?= input_box_depistage(45, $code, $date_consu, 45, $service); //input_box(403, $code, $date_consu, 45, $service); ?>&nbsp;,
						Oxygen:
						<?= input_box(38, $code, $date_consu, 45, $service); ?>&nbsp;,
						Transferée par CHW:
						Oui
						<?= check_box(1, '', $code, $date_consu, $service); ?>
						<?php //endif;?>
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
						$sql = "INSERT INTO doctors_notes (client_id, doctor_id, note, date) VALUES ('$client_id', '$doctor_id', '$note', '$date_consu')";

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
						<div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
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
									if (!empty($code)) {

										if (strlen($nida) >= 16)
											$upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_number='$nida'");
										else
											$upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_type='TEMPID' AND client_id = $code");
										$upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);
										if ($upid == 0) {
											echo '<span color=salmon>This Patient has no UPID</span>';
										} else {
											$upid = $upid['upid'];
										}
									}

									?>
								</div>
							</div>
							<br><br>
						</div>
					</div>
					<?php endif;?>
					<?php if (!empty($code) && $service != 100) { ?>
						<div style="width:85% !important;">
							<?= plaintes($date_consu, $code, 9, $service); ?>
						</div>
					<?php } ?>
					<!--------->
					<!--------->
					<?php
					if (isset($code)) {
						$zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$code' AND orders.date='$date_consu' LIMIT 1";
						$retvalid = mysqli_query($link, $zid);
						if (!$retvalid) {
							die('Error: ' . mysqli_error($link));
						}
						while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
							$checked = $rowid['checked'];
							if ($checked == 0) {
								?>
					<a style="color:green; float:right;" href="../orderdelete-co.php?id=<?= $id; ?>&date=<?= $date_consu; ?>"
						onmouseover="getVote(this.value,<?= $id; ?>,<?= date('Ymd', strtotime($date_consu)); ?>,<?= $service; ?>)"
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
			<!---------------------------CONSULTATION-------------------------------->



			<div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:25%;float:left;"><br>
				<div class="card-header text-center text-white">
					<!-- Button -->
					<button id="rhiHistoryBtn" class="btn btn-info btn-lg"
						style="width: 80%; box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1); border-radius: 8px;"
						onclick="showRhiHistory()">
						<i class="fas fa-eye"></i> Patient History (RHIE)
					</button>
				</div>
							<!-- Modal for history -->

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

			<!-- Modal for history -->
			<div id="historyPopup" class="modal"
				style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">

				<?php
				// $upid = "250114-0212-2299";

				function fetchApiData($url)
				{
					require '../encounters/hie_credential.php';
					$ch = curl_init($url);
					curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
					curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
					curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
					curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
					curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
					curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
					$response = curl_exec($ch);
					$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
					curl_close($ch);

					return ($httpCode === 200) ? json_decode($response, true) : [];
				}

				// Fetch Patient Details
				$clientUrl = "$hie_url/clientregistry/Patient?identifier=" . urlencode($upid);
				$patientData = fetchApiData($clientUrl)['entry'][0]['resource'] ?? null;

				// Fetch Encounters
				$encountersUrl = "$hie_url/shr/Encounter?searchSet=ANY&value=" . urlencode($upid) . "&page=1&size=10000";
				$encountersData = fetchApiData($encountersUrl);
				?>

				<div class="modal-content"
					style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
					<span class="close" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;"
						onclick="closePopup()">&times;</span>

					<div>
						<h4 class="text-primary">Rwanda Health Information Exchange - History Details</h4>
						<p class="text-warning"><strong>Note:</strong> This is a global patient history fetched from the
							Ministry of Health system (RHIE).</p>
						<hr>
					</div>
				
					<!-- Client Data -->
					<?php if ($patientData): ?>
						<div class="d-flex justify-content-between align-items-center mb-3">
							<div class="p-2 bg-light rounded">
								<strong>Client: </strong>
								<?= htmlspecialchars($patientData['name'][0]['family'] ?? 'N/A') ?>
								<?= htmlspecialchars($patientData['name'][0]['given'][0] ?? 'N/A') ?> |
								<strong>Gender:</strong> <?= htmlspecialchars($patientData['gender'] ?? 'N/A') ?> |
								<strong>DOB:</strong> <?= htmlspecialchars($patientData['birthDate'] ?? 'N/A') ?>
							</div>
							<div>
								<input type="text" id="searchInput" class="form-control d-inline-block w-auto"
									placeholder="Search..." onkeyup="searchTable()">
								<input type="date" id="fromDate" class="form-control d-inline-block w-auto">
								<input type="date" id="toDate" class="form-control d-inline-block w-auto">
								<button class="btn btn-primary btn-sm" onclick="applyFilter()">Filter</button>
								<button class="btn btn-secondary btn-sm" onclick="resetFilter()">Reset</button>
								<button class="btn btn-success btn-sm" onclick="printPopupContent()"><i class="fa fa-print"></i>
									Print</button>
							</div>
						</div>
					<?php endif; ?>

					<!-- Encounters Grouped by Date and Location -->
					<h5>Encounters</h5>
					<?php if (!empty($encountersData['entry'])): ?>
						<?php
						$groupedEncounters = [];

						// Group encounters by date and location
						foreach ($encountersData['entry'] as $entry) {
							$encounter = $entry['resource'];
							$startDate = isset($encounter['period']['start']) ? date('Y-m-d', strtotime($encounter['period']['start'])) : "Unknown Date";
							$location = $encounter['location'][0]['location']['display'] ?? "Unknown Location";

							$groupedEncounters[$startDate][$location][] = $encounter;
						}

						// Sort encounters by date (Descending Order)
						krsort($groupedEncounters);
						?>

						<div class="accordion" id="encounterAccordion">
							<?php foreach ($groupedEncounters as $date_consu => $locations): ?>
								<?php foreach ($locations as $location => $encounters): ?>
									<div class="card">
										<div class="card-header bg-info h3">
											<h5 class="mb-0">
												<button class="btn btn-link text-white" type="button" data-toggle="collapse" data-target="#collapse<?= md5($date_consu . $location) ?>" style="text-decoration: none;" aria-expanded="true">
													📍 <font size=+1><?= htmlspecialchars($location) ?></font> | 📅
													<font size=+1><?= htmlspecialchars($date_consu) ?></font> | <strong>(<?= count($encounters) ?>
														Encounter<?= count($encounters) > 1 ? 's' : '' ?>)</strong>
												</button>
											</h5>
										</div>

										<div id="collapse<?= md5($date_consu . $location) ?>" class="collapse" data-parent="#encounterAccordion">
											<div class="card-body">
												<table class="table table-bordered">
													<thead>
														<tr>
															<th>#</th>
															<th>Type</th>
															<th>Actions</th>
														</tr>
													</thead>
													<tbody>
														<?php $i = 1;
														foreach ($encounters as $index => $encounter): ?>
															<?php
															$encounterId = $encounter['id'] ?? "N/A";
															$type = $encounter['type'][0]['coding'][0]['display'] ?? "N/A";

															$observationsUrl = "$hie_url/shr/Observation?searchSet=encounter&value=" . urlencode($encounterId);
															$observationsData = fetchApiData($observationsUrl);
															?>
															<tr>
																<td><?= $i++ ?></td>
																<td><?= htmlspecialchars($type) ?></td>
																<td>
																	<button class="btn btn-info btn-sm"
																		onclick="toggleDetails('details<?= $date_consu . $location . $index ?>')">
																		<i class="fas fa-eye"></i> View More
																	</button>
																</td>
															</tr>
															<tr id="details<?= $date_consu . $location . $index ?>" style="display: none;">
																<td colspan="3">
																	<?php if (!empty($observationsData['entry'])): ?>
																		<h6>Observations:</h6>
																		<table class="table table-sm table-bordered">
																			<thead>
																				<tr>
																					<th>#</th>
																					<th>Code</th>
																					<th>Result</th>
																					<th>Effective Date & Time</th>
																				</tr>
																			</thead>
																			<tbody>
																				<?php $j = 1;
																				foreach ($observationsData['entry'] as $obsEntry): ?>
																					<?php $observation = $obsEntry['resource']; ?>
																					<tr>
																						<td><?= $j++ ?></td>
																						<td><?= htmlspecialchars($observation['code']['coding'][0]['display'] ?? "N/A") ?>
																						</td>
																						<td><?php
																								if ($observation['valueCodeableConcept']) {
																									echo $observation['valueCodeableConcept']['coding'][0]['display'];
																								} else {
																									echo $observation['valueQuantity']['value'];
																								}
																								//htmlspecialchars($observation['valueCodeableConcept']['coding'][0]['display']||['object']['valueQuantity']['value'] ?? "N/A") 
																								?>
																						</td>
																						<td><?= htmlspecialchars($observation['effectiveDateTime'] ?? "N/A") ?>
																						</td>
																					</tr>
																				<?php endforeach; ?>
																			</tbody>
																		</table>
																	<?php else: ?>
																		<p>No Observations found for this encounter.</p>
																	<?php endif; ?>
																</td>
															</tr>
														<?php endforeach; ?>
													</tbody>
												</table>
											</div>
										</div>
									</div>
								<?php endforeach; ?>
							<?php endforeach; ?>
						</div>
					<?php else: ?>
						<p>No Encounters found for UPID <?= htmlspecialchars($upid) ?>.</p>
					<?php endif; ?>
				</div>
				<?= $date_consu;?>
			</div>
			
			<!-- Iframe containers -->
			<iframe id="GroupName1Div" class="iframe-content" style="display: none;"
				src="tabs-new-suggest.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?= $date_consu;?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></iframe>

			<iframe id="GroupName2Div" class="iframe-content" style="display: block;"
				src="tabs-new-consult.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date_consu; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></iframe>

		</div>
	</div>

	<?php
	////////////////////////////////////////voucher-numbering//////////////////////////////////////////////////   
	$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date_consu' AND insured=1");
	if (!$az) {
		die('Could not Insert data: 8' . mysqli_error($link));
	}
	while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
		$numb = $rowv['voucher_no'];
	}

	// if ($insu == 'MUSA') {
	//     echo '<iframe style="position:absolute; border: 1px solid #F00; height: 55px; width: 178px; background-color: #FFF; top:292px; left:1400px;" src="../numbering.php?id=' . $id . '&date=' . $date_consu . '&insu=' . $insu . '"></iframe>';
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

<script>
	function showRhiHistory() {
		const popup = document.getElementById('historyPopup');
		if (popup) {
			popup.style.display = 'block'; // Show the modal
		} else {
			alert('History popup is not found. Please check your modal setup.');
		}
	}

	function closePopup() {
		const popup = document.getElementById('historyPopup');
		if (popup) {
			popup.style.display = 'none'; // Hide the modal
		}
	}
</script>

<script>
	// Function to apply date filter
	function applyFilter() {
		const fromDate = document.getElementById('fromDate').value;
		const toDate = document.getElementById('toDate').value;
		const tables = ['encountersTable', 'medicationsTable'];

		tables.forEach(tableId => {
			const table = document.getElementById(tableId);
			if (table) {
				Array.from(table.rows).slice(1).forEach(row => {
					const dateCell = row.cells[1];
					if (dateCell) {
						const rowDate = new Date(dateCell.textContent.trim());
						const from = fromDate ? new Date(fromDate) : null;
						const to = toDate ? new Date(toDate) : null;
						row.style.display = (from && rowDate < from) || (to && rowDate > to) ? 'none' : '';
					}
				});
			}
		});
	}

	function resetFilter() {
		document.getElementById('fromDate').value = '';
		document.getElementById('toDate').value = '';
		applyFilter(); // Show all rows
	}

	// Function to search the table data
	function searchTable() {
		const query = document.getElementById('searchInput').value.toLowerCase();
		const tables = ['encountersTable', 'medicationsTable'];

		tables.forEach(tableId => {
			const table = document.getElementById(tableId);
			if (table) {
				const rows = table.getElementsByTagName('tr');
				for (let i = 1; i < rows.length; i++) {
					const cells = rows[i].getElementsByTagName('td');
					let match = false;

					// Check if any cell in the row matches the search query
					for (let j = 0; j < cells.length; j++) {
						if (cells[j].textContent.toLowerCase().includes(query)) {
							match = true;
							break;
						}
					}

					rows[i].style.display = match ? '' : 'none'; // Show/hide rows based on match
				}
			}
		});
	}

	// Function to close the popup
	function closePopup() {
		document.getElementById('historyPopup').style.display = 'none';
	}
</script>

<script>
	function printPopupContent() {
		const popupContent = document.querySelector('#historyPopup .modal-content');
		if (popupContent) {
			// Create a new window for printing
			const printWindow = window.open('', '_blank', 'width=800,height=600');
			printWindow.document.write(`
				<html>
				<head>
					<title>Print Rwanda Health Information Exchange . History</title>
					<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
					<style>
						body { font-family: Arial, sans-serif; margin: 20px; }
						.table { width: 100%; margin-bottom: 1rem; color: #212529; }
						.table-bordered { border: 1px solid #dee2e6; }
						.table thead th { vertical-align: bottom; border-bottom: 2px solid #dee2e6; }
						.table-bordered th, .table-bordered td { border: 1px solid #dee2e6; }
					</style>
				</head>
				<body>
					${popupContent.innerHTML} <!-- Include only the content inside the modal -->
				</body>
				</html>
			`);
			printWindow.document.close(); // Close the document
			printWindow.focus(); // Focus on the new window
			printWindow.print(); // Trigger the print dialog
			printWindow.close(); // Close the print window after printing
		} else {
			alert('Popup content not found!');
		}
	}
</script>

<!-- <script>
	function toggleDetails(rowId) {
		document.querySelectorAll("[id^=details]").forEach(el => el.style.display = "none");
		const row = document.getElementById(rowId);
		row.style.display = row.style.display === 'none' ? '' : 'none';
	}
</script> -->
<script>
	function toggleDetails(rowId) {
		document.querySelectorAll("[id^=details]").forEach(el => el.style.display = "none");
		const row = document.getElementById(rowId);
		row.style.display = row.style.display === 'none' ? '' : 'none';
	}
</script>

<script>
	function fetchExternalData() {
		const upid = document.getElementById('upidInput').value.trim();
		if (!upid) {
			alert("Please enter a valid UPID.");
			return;
		}

		// API URLs
		const clientUrl = `$hie_url/clientregistry/Patient?identifier=${encodeURIComponent(upid)}`;
		const encountersUrl = `$hie_url/shr/Encounter?searchSet=ANY&value=${encodeURIComponent(upid)}&page=1&size=10000`;

		// Fetch Patient Data
		fetch(clientUrl, {
				headers: {
					"Authorization": "Basic " + btoa("$hie_username:$hie_password")
				}
			})
			.then(response => response.json())
			.then(patientData => {
				if (!patientData.entry || !patientData.entry[0]) {
					throw new Error("Patient not found.");
				}
				const patient = patientData.entry[0].resource;
				const patientInfo = `
            <div class="p-2 bg-light rounded">
                <strong>Client:</strong> ${patient.name[0]?.family ?? 'N/A'} ${patient.name[0]?.given[0] ?? 'N/A'} |
                <strong>Gender:</strong> ${patient.gender ?? 'N/A'} |
                <strong>DOB:</strong> ${patient.birthDate ?? 'N/A'}
            </div>
        `;

				document.getElementById('externalEncountersList').innerHTML = patientInfo + "<h5>Encounters:</h5>";

				// Fetch Encounters
				return fetch(encountersUrl, {
					headers: {
						"Authorization": "Basic " + btoa("$hie_username:$hie_password")
					}
				});
			})
			.then(response => response.json())
			.then(encountersData => {
				if (!encountersData.entry) {
					document.getElementById('externalEncountersList').innerHTML += "<p>No Encounters found.</p>";
					return;
				}

				let encountersHTML = '<div class="accordion" id="externalEncounterAccordion">';
				const groupedEncounters = {};

				// Group Encounters by Date & Location
				encountersData.entry.forEach(entry => {
					const encounter = entry.resource;
					const date = encounter.period?.start ? encounter.period.start.split("T")[0] : "Unknown Date";
					const location = encounter.location?.[0]?.location?.display ?? "Unknown Location";

					if (!groupedEncounters[date]) {
						groupedEncounters[date] = {};
					}
					if (!groupedEncounters[date][location]) {
						groupedEncounters[date][location] = [];
					}
					groupedEncounters[date][location].push(encounter);
				});

				// Generate HTML for grouped encounters
				Object.keys(groupedEncounters).sort().reverse().forEach(date => {
					Object.keys(groupedEncounters[date]).forEach(location => {
						const encounters = groupedEncounters[date][location];
						const accordionId = "collapse" + btoa(date + location);

						encountersHTML += `
                    <div class="card">
                        <div class="card-header bg-info h3">
                            <h5 class="mb-0">
                                <button class="btn btn-link text-white" type="button" data-toggle="collapse" data-target="#${accordionId}">
                                    📍 <font size=+1>${location}</font> | 📅 <font size=+1>${date}</font> | 
                                    <strong>(${encounters.length} Encounter${encounters.length > 1 ? 's' : ''})</strong>
                                </button>
                            </h5>
                        </div>
                        <div id="${accordionId}" class="collapse" data-parent="#externalEncounterAccordion">
                            <div class="card-body">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Type</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>`;

						let index = 1;
						encounters.forEach(encounter => {
							const encounterId = encounter.id ?? "N/A";
							const type = encounter.type?.[0]?.coding?.[0]?.display ?? "N/A";
							const observationsUrl = `$hie_url/shr/Observation?searchSet=encounter&value=${encodeURIComponent(encounterId)}`;

							encountersHTML += `
                        <tr>
                            <td>${index++}</td>
                            <td>${type}</td>
                            <td>
                                <button class="btn btn-info btn-sm" onclick="fetchObservations('${observationsUrl}', '${encounterId}')">
                                    <i class="fas fa-eye"></i> View More
                                </button>
                            </td>
                        </tr>
                        <tr id="details-${encounterId}" style="display: none;">
                            <td colspan="3">
                                <div id="obs-${encounterId}">Loading observations...</div>
                            </td>
                        </tr>`;
						});

						encountersHTML += `</tbody></table></div></div></div>`;
					});
				});

				encountersHTML += "</div>";
				document.getElementById('externalEncountersList').innerHTML += encountersHTML;
			})
			.catch(error => {
				document.getElementById('externalEncountersList').innerHTML = `<p class="text-danger">${error.message}</p>`;
			});
	}

	function fetchObservations(url, encounterId) {
		fetch(url, {
				headers: {
					"Authorization": "Basic " + btoa("$hie_username:$hie_password")
				}
			})
			.then(response => response.json())
			.then(data => {
				const observations = data.entry?.map(entry => `<li>${entry.resource.code?.coding?.[0]?.display ?? "N/A"}: ${entry.resource.valueQuantity?.value ?? "N/A"}</li>`).join("") || "<li>No Observations</li>";
				document.getElementById(`obs-${encounterId}`).innerHTML = `<ul>${observations}</ul>`;
				document.getElementById(`details-${encounterId}`).style.display = "table-row";
			});
	}

	function closeExternalPopup() {
		document.getElementById('externalEncounterPopup').style.display = "none";
	}
</script>
<script>
	function openExternalPopup() {
		document.getElementById('externalEncounterPopup').style.display = "block";
	}
</script>


<link rel="stylesheet" href="../css/all.min.css">


</html>