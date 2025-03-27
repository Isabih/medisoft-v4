<?php include('../link.php') ?>
<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
include '../encounters/hie_credential.php';

if (!$_SESSION['valid_user']) {
	header("Location: login.php");
	exit;
}
////////////////////////
// $idletime=900;
// if(isset($_SESSION['timeout'])){
// $session_life = time() - $_SESSION['timeout'];
// if($session_life > $idletime){
// 	 header("Location: logout.php");
// }
// }
// $_SESSION['timeout'] = time();	
/////////////////////
if ($_SESSION['doc'] == 'doctor' || $_SESSION['nurse'] == 'nurse' || $_SESSION['phar'] == 'pharmacist' || $_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') {
	$service = $_GET['service'];
	switch ($service) {
		case "1":
			$service1 = 'OPD ADULTS';
			break;
		case "2":
			$service1 = 'CPN';
			break;
		case "3":
			$service1 = 'Dophthalmology';
			break;
		case "4":
			$service1 = 'PF';
			break;
		case "5":
			$service1 = 'Maternity';
			break;
		case "6":
			$service1 = 'ARV';
			break;
		case "7":
			$service1 = 'OPD KIDS';
			break;
		case "8":
			$service1 = 'SURGERY';
			break;
		case "9":
			$service1 = 'DENTISTRY';
			break;
		case "10":
			$service1 = 'NCDs';
			break;
		case "11":
			$service1 = 'MENTAL HEALTH';
			break;
		case "12":
			$service1 = 'BABYL';
			break;
		default:
			//echo "No Insurance";
	}
	$name = $_SESSION['name'];
	$usr = $_SESSION['name'];
	$select_query = "SELECT * FROM users WHERE fullname='$usr'";
	$select_query_run = mysqli_query($link, $select_query);
	if ($select_query_run) {
		if (mysqli_num_rows($select_query_run) > 0) {
			$row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
			$use_id = $row['id'];
			$fullname = $row['fullname'];
			$post = $row['post'];
			$username = $row['username'];
			$password = $row['password'];
			$levels = $row['levels'];
		} else {
			die('Error in the SELECT query' . mysqli_error($link));
		}
	}
?>
	<?php
	if (isset($_POST['client'])) {
		$code = $_POST['client'];
		$defper = "SELECT * FROM clients WHERE insurance_code='$code' OR client_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
		$retvalper = mysqli_query($link, $defper);
		if (!$retvalper) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
			$id = $defrowper['client_id'];
		}
	}
	?>
	<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
	<html xmlns="http://www.w3.org/1999/xhtml">

	<head>
		<script src="../auto/jquery.min.js"></script>
		<script src="../auto/bootstrap.min.js"></script>
		<meta http-equiv="refresh" content="">
		<link rel="icon" type="image/png" sizes="16x16" href="../img/favicon.ico">
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<link href="../css.css" rel="stylesheet" type="text/css" media="screen" />
		<link href="../accordion.css" rel="stylesheet" type="text/css" media="screen" />
		<script type="text/javascript" src="../highslide/highslide-with-html.js"></script>
		<link rel="stylesheet" type="text/css" href="../highslide/highslide.css" />
		<!-- Custom CSS -->
		<link href="../dist/css/style.min.css" rel="stylesheet">
		<title> .::CONSULTATION::. </title>
		<script type="text/javascript">
			hs.graphicsDir = 'highslide/graphics/';
			hs.outlineType = 'rounded-white';
			hs.wrapperClassName = 'draggable-header';
		</script>
		<script>
			function getVote(int, id, date, service) {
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
				xmlhttp.open("GET", "test.php?product=" + int + "&id=" + id + "&date=" + date + "&service=" + service, true);
				xmlhttp.send();
			}
		</script>
		<script src="../js/jquery.js"></script>
		<script>
			// function autoRefresh(service) {	
			//     var x = 1;
			//     $.ajax({		 		
			//         url: "co-waiting-list.php",
			//         type: "GET",
			//         data: "service="+service,
			//         success: function (data) {
			//             $("#form_output").html(data);
			//             // console.log(data);
			//         },
			//         error: function (jXHR, textStatus, errorThrown) {
			//             alert(errorThrown);
			//         }
			//     }); // AJAX Get Jquery statment   
			//     //},3600);
			// }

			function run(service, id, date) {
				window.location = "pcmi.php?service=" + service + "&code=" + id + "&date=" + date;
			}

			function checkthis(type, date, value, name, client, comment) {
				if (type == 'text' || type == 'textarea' || type == 'date' || type == 'select-one') {
					$.ajax({
						url: "pcmdata-red.php",
						type: "GET",
						data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&type=" + type + "&comment=" + comment,
						success: function(data) {
							console.log(data);
						},
						error: function(jXHR, textStatus, errorThrown) {
							alert(errorThrown);
						}
					});
				} else {
					var y = document.getElementById('pcm' + value).type;
					if (y == 'checkbox') {
						var x = document.getElementById('pcm' + value).checked;
						if (x) {
							$.ajax({
								url: "pcmdata-red.php",
								type: "GET",
								data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&type=" + y + "&comment=" + comment + "&action=" + x,
								success: function(data) {
									console.log(data);
								},
								error: function(jXHR, textStatus, errorThrown) {
									alert(errorThrown);
								}
							});
						}

						if (!x) {
							$.ajax({
								url: "pcmdata-red.php",
								type: "GET",
								data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&type=" + y + "&comment=" + comment + "&action=" + x,
								success: function(data) {
									console.log(data);
								},
								error: function(jXHR, textStatus, errorThrown) {
									alert(errorThrown);
								}
							});
						}
					}

					if (y == 'radio') {
						var x = document.getElementById('pcm' + value).checked;
						if (x) {
							$.ajax({
								url: "pcmdata-red.php",
								type: "GET",
								data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&type=" + y + "&comment=" + comment + "&action=" + x,
								success: function(data) {
									console.log(data);
								},
								error: function(jXHR, textStatus, errorThrown) {
									alert(errorThrown);
								}
							});
						}

						if (!x) {
							$.ajax({
								url: "pcmdata-red.php",
								type: "GET",
								data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&type=" + y + "&comment=" + comment + "&action=" + x,
								success: function(data) {
									console.log(data);
								},
								error: function(jXHR, textStatus, errorThrown) {
									alert(errorThrown);
								}
							});
						}
					}
				}
			}
		</script>
		<style>
			.overlay {
				position: fixed;
				top: 0;
				bottom: 0;
				left: 0;
				right: 0;
				background: rgba(0, 0, 0, 0.7);
				transition: opacity 500ms;
				visibility: hidden;
				opacity: 0;
			}

			.overlay:target {
				visibility: visible;
				opacity: 1;
			}

			.popup {
				margin: 70px auto;
				padding: 20px;
				background: #fff;
				border-radius: 5px;
				width: 80%;
				position: relative;
				transition: all 5s ease-in-out;
			}

			.popup h2 {
				margin-top: 0;
				color: #333;
				font-family: Tahoma, Arial, sans-serif;
			}

			.popup .close {
				position: absolute;
				top: 0px;
				right: 16px;
				transition: all 200ms;
				font-size: 30px;
				font-weight: bold;
				text-decoration: none;
				color: #333;
			}

			.popup .close:hover {
				color: #06D85F;
			}

			.popup .content {
				max-height: 80%;
				overflow: auto;
			}

			@media screen and (max-width: 700px) {
				.box {
					width: 70%;
				}

				.popup {
					width: 70%;
				}
			}

			.blink {
				animation: blinkingText 1.2s infinite;
			}

			@keyframes blinkingText {
				0% {
					background-color: #ff0;
				}

				49% {
					background-color: #ff0;
				}

				60% {
					background-color: transparent;
				}

				99% {
					background-color: transparent;
				}

				100% {
					background-color: #ff0;
				}
			}

			#bg {
				position: fixed;
				top: 0;
				left: 0;
				min-width: 100%;
				min-height: 100%;
				max-width: 100%;
				max-height: 100%;
			}

			#lean_overlay {
				position: fixed;
				z-index: 100;
				top: 0px;
				left: 0px;
				height: 100%;
				width: 100%;
				background: #000;
				display: none;
			}

			/* Button used to open the contact form - fixed at the bottom of the page */
			.receipt-button {
				background-color: #555;
				color: white;
				padding: 6px 10px;
				border: none;
				cursor: pointer;
				opacity: 0.8;
				position: fixed;
				width: 18%;
			}

			.labo-button {
				background-color: #555;
				color: white;
				padding: 6px 10px;
				border: none;
				cursor: pointer;
				opacity: 0.8;
				position: fixed;
				left: 48%;
				width: 18%;
			}

			.info-button {
				background-color: #555;
				color: white;
				padding: 6px 10px;
				border: none;
				cursor: pointer;
				opacity: 0.8;
				position: fixed;
				left: 48%;
				width: 18%;
			}

			/* The popup form - hidden by default */
			.form-popup {
				display: none;
				position: absolute;
				width: 60%;
				bottom: 0;
				right: 15px;
				border: 0px solid #f1f1f1;
				z-index: 9;
			}

			.form-popup1 {
				display: none;
				position: absolute;
				width: 60%;
				bottom: 0;
				right: 15px;
				border: 0px solid #f1f1f1;
				z-index: 9;
			}

			.form-popup2 {
				display: none;
				position: absolute;
				width: 60%;
				bottom: 0;
				right: 15px;
				border: 0px solid #f1f1f1;
				z-index: 9;
			}

			.form-info {
				display: none;
				position: absolute;
				width: 60%;
				bottom: 0;
				right: 15px;
				border: 3px solid #f1f1f1;
				z-index: 9;
			}

			/* Add styles to the form container */
			.form-container {
				max-width: 300px;
				padding: 10px;
				background-color: white;
			}

			/* Full-width input fields */
			.form-container input[type=text],
			.form-container input[type=password] {
				width: 100%;
				padding: 15px;
				margin: 5px 0 22px 0;
				border: none;
				background: #f1f1f1;
			}

			/* When the inputs get focus, do something */
			.form-container input[type=text]:focus,
			.form-container input[type=password]:focus {
				background-color: #ddd;
				outline: none;
			}

			/* Set a style for the submit/login button */
			.form-container .btn {
				background-color: #04AA6D;
				color: white;
				padding: 16px 20px;
				border: none;
				cursor: pointer;
				width: 100%;
				margin-bottom: 10px;
				opacity: 0.8;
			}

			/* Add a red background color to the cancel button */
			.form-container .cancel {
				background-color: red;
			}

			.button1 {
				border: hidden;
				display: inline-block;
				border-radius: 4px;
				background-color: #069;
				color: #FFFFFF;
				text-align: center;
				font-size: 16px;
				padding: 0 7px;
				width: auto;
				transition: all 0.5s;
				cursor: pointer;
				margin: 2px;
			}

			.button1 span {
				cursor: pointer;
				display: inline-block;
				position: relative;
				transition: 0.5s;
			}

			.button1 span:after {
				content: 'Ok';
				position: absolute;
				opacity: 0;
				top: 0;
				right: -20px;
				transition: 0.5s;
			}

			.button1:hover span:after {
				opacity: 1;
				right: 0;
			}

			/* Add some hover effects to buttons */
			.form-container .btn:hover,
			.open-button:hover {
				opacity: 1;
			}

			table#DisplayData {
				border-spacing: 0;
				width: 100%;
				table-layout: absolute;
				border: 1px solid #ccc;
				word-wrap: break-word
			}

			table#DisplayData th,
			td {
				text-align: left;
				border: 1px solid #ddd;
				word-wrap: break-word;
				vertical-align: top;
				margin: auto;
			}

			.show {
				top: -2px;
				position: absolute;
				width: 100%;
				height: 50px;
				background: rgba(0%, 50%, 75%, 0.4);
				border-bottom: 0px solid #A6E2FF;
				box-shadow: 0px 0px 5px 0px #000;
				left: 0px;
			}

			.blink {
				animation: blinkingText 1.2s infinite;
			}

			@keyframes blinkingText {
				0% {
					background-color: #ff0;
				}

				49% {
					background-color: #ff0;
				}

				60% {
					background-color: transparent;
				}

				99% {
					background-color: transparent;
				}

				100% {
					background-color: #ff0;
				}
			}
		</style>
	</head>
	<?php
	function red_input_box($date, $code, $pcmid)
	{

		if (isset($code)) {
			include('../link.php');
			echo ' <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" size="1" id="pcm' . $pcmid . '" name="' . $pcmid . '" 
                    onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',false)"';
			$select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=$pcmid";
			$retval_select = mysqli_query($link, $select);
			if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
				while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
					echo 'value="' . $rowselect['value'] . '"';
				}
			}
			echo '/>';
		}
	}

	function red_check_box($date, $code, $checked, $disabled)
	{
		if (isset($code)) {
			include('../link.php');
			echo '<input type="checkbox" id="pcm' . $checked . '" name="pcmi' . $checked . '" value="' . $checked . '" 
                    onclick="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false)"';
			$select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=$checked";
			$retval_select = mysqli_query($link, $select);
			if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
				echo 'checked';
			}
			echo '>';
		}
	}
	?>

	<body>
		<img src="../img/31.jpg" id="bg" alt="">
		<?php
		include('../menu/menu.php');
		include('php/manage_identification.php');

		?>
		<div class="form-group row" style="width: 98%; margin-top:5px;">
			<div class="col-md-12" style="top:3%;background-color:#EFEFEF;border:1px solid #000;left:1%">
				<div class="form-group row" style="margin:5px; box-shadow:#999 0px 0px 0px 0px; width:98%;">
					<!---------------------------umwirondoro--------------------------------->
					<!-- <div class="card-header" style="box-shadow:#999 0px 2px 2px 0px;width:98%;left:54%;height:54px;"> -->
						<?php

						if (isset($_GET['code']) || isset($_POST['code'])) {

							$code = $_GET['code'] or $code = $_POST['code'];
							$date = $_GET['date'] or $date = $_POST['date'];
							$period = date("F-Y", strtotime($date));
							$_SESSION['period'] = $period;
							$service = $_POST['service'] or $service = $_GET['service'];
							$last = "SELECT client_id,sex,prisoner,disability,age,CURDATE(),TIMESTAMPDIFF(YEAR,age,CURDATE()) AS agee,insurance_code,categorie,beneficiary,insurance,department_aff,chef,famille,village,cellule,sector FROM clients WHERE insurance_code='$code' OR client_id='$code'";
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
								break;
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

							if (empty($id)) {
								header("Location: ../home.php");
								exit;
							}

							$time = date('Y-m-d H:i:s');
						}
						?>
						<a style="color:green; float:right;" href="../orderdelete-co.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>" onmouseover="getVote(this.value,<?php echo $id; ?>,<?php echo date('Ymd', strtotime($date)); ?>,<?php echo $service; ?>)" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
							<img src="../img/edit1.png" width="20" height="20" /><strong>Edit</strong></a>

						<div id="poll-no-need"></div>
					<!-- </div> -->
					<!---------------------------umwirondoro--------------------------------->
				</div>
				<!---------------------------CONSULTATION-------------------------------->

				<!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->

				<div class="card" style="background-color:#e99d9d; box-shadow:#999 0px 2px 2px 0px; width:25%;float:left;">
					<!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->
					<div class="card-header text-center text-white">
						<!-- Button -->
						<button id="rhiHistoryBtn" class="btn btn-info btn-lg"
							style="width: 80%; box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1); border-radius: 8px;"
							onclick="openPopup()">
							<i class="fas fa-eye"></i> Patient History (RHIE)
						</button>
					</div>
					<FORM STYLE="padding-left:5px"><br>
						<!-- header section -->
						<div class="row">
							<div class="col-md-5 mx-2">
								<?php
								require "../php/header.php";

								if ($service == 7)
									createHeader('PCMI');
								?>
							</div>
							<div class="col-md-6 bg-warning" style="border:1px solid #a21c1c;border-radius: 20px 20px 20px 20px;"><br>
								<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName9" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
								<label for="GroupName9">
									<font size="+2">Suggestions</font>
								</label>
							</div>
						</div>
						<!-- header section end -->
						<div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#FFF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName1" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName1">Possibilité d'infection Bactérienne,Diarrhée</label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName2" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName2">Problème d'alimentation,VIH/SIDA</label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName3" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName3">Etat vaccinal à jour,Autres problèmes &tem;</label>
						</div>
						<div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName4" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName4">Conseilller la mère,Quand revenir Immédiatement</label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName5" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName5">Réfère à,Visite de suivi (date),Fait le (date):resultats </label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName6" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName6">NOM, PRENOM ET SIGNATURE DU PRESTATAIRE</label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName7" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName7">Autre</label>
						</div>
						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName8" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName8">Historique</label>
						</div>
						<br>&nbsp;
					</FORM>
					<!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->
				</div>
				<?php include 'sections/modal.php'?>

				<div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:72%;left:2%; ">
					<div class="card-header" style="font-size:16px;background-color:#6be3e9;border:1px solid #a21c1c;">
						<form>
							<label>
								Age :
								<?php
								$year = strtotime(date('Y-m-d'));
								$age_d = round(($year - strtotime($age)) / 60 / 60 / 24, 0);
								if ($age_d <= 31) {

									echo round(($year - strtotime($age)) / 60 / 60 / 24, 0) . ' Days';
								} else {

									echo round(($year - strtotime($age)) / 60 / 60 / 24 / 30, 0) . ' Months';
								}
								?>
								,Sexe:
								<?php echo $sex; ?>
								, Poids: <?= red_input_box($date, $code, 218); ?>

							    NC: <input type="radio" name="ncac_selection" id="pcm220" 
							               onclick="updateNCACSelection(220, '<?= $date ?>', '<?= $code ?>')" />
							    , AC: <input type="radio" name="ncac_selection" id="pcm221" 
								               onclick="updateNCACSelection(221, '<?= $date ?>', '<?= $code ?>')" />

								<script>
								// Function to update NC/AC selection via API.
								function updateNCACSelection(selectedValue, date, client) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateNCACSelection.php",
								        type: "GET",
								        data: {
								            value: selectedValue,
								            date: date,
								            client: client,
								            type: "radio"
								        },
								        success: function(response) {
								            console.log("NC/AC selection updated: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating NC/AC selection: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve the existing NC/AC selection and pre-check the appropriate radio button.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateNCACSelection.php",
								        type: "GET",
								        data: {
								            action: "get",
								            date: "<?= $date ?>",
								            client: "<?= $code ?>"
								        },
								        success: function(response) {
								            if(response.status === 'success' && response.selected !== null) {
								                $("input[name='ncac_selection'][id='pcm" + response.selected + "']").prop("checked", true);
								            }
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            console.log("Error retrieving NC/AC selection: " + errorThrown);
								        }
								    });
								});
								</script>


								, Temperature: <?= red_input_box($date, $code, 219); ?> &deg;C
								, Tension:<?= red_input_box($date, $code, 403); ?>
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
							&nbsp;<br>
							<?php
							if (!empty($code)) {
							?>
								<textarea style="position:relative;top:10px;" col="20" rows="1" id="pcm222" name="222" placeholder="Plaintes....." onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)">
                                <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=222";
																$retval_select = mysqli_query($link, $select);
																/////
																if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																	while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
																		echo $rowselect['comment'];
																	}
																}
																?>
                                </textarea>
							<?php } ?>

							<!-- <input type="hidden" size="30" id="pcm" name="client"> -->
							<!-- <input type="submit" id="pcm" name="pcmi"> -->
						</form>
					</div>
					<DIV class="col-md-11" ID="GroupName1Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
						<section class="questions">
							<details style="width:60%;float:left;">
								<summary>Possibilité d'infection Bactérienne ou maladie grave</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
								    <tr bgcolor="#FFF">
								        <td scope="col">
								            <!-- Checkbox for indicator 223 -->
								            <input type="checkbox" id="pcm223" name="pcm223" value="223" 
								                   onchange="toggleBactCheckbox(223, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm223"> Incapacité de se nourrir</label><br>
								            
								            <!-- Checkbox for indicator 224 -->
								            <input type="checkbox" id="pcm224" name="pcm224" value="224" 
								                   onchange="toggleBactCheckbox(224, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm224"> Convulsion</label><br>
								            
								            *Fréquence respiratoire: &nbsp;<?= red_input_box($date, $code, 225); ?>/Minute <br>
								            
								            <!-- Checkbox for indicator 226 -->
								            <input type="checkbox" id="pcm226" name="pcm226" value="226" 
								                   onchange="toggleBactCheckbox(226, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm226"> Respiration rapide</label><br>
								            
								            NOM, PRENOM ET SIGNATURE DU PRESTATAIRE
								            <label for="pcm228"> Tirage sous-costal grave</label><br>
								            <input type="checkbox" id="pcm228" name="pcm228" value="228" 
								                   onchange="toggleBactCheckbox(228, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm228"> Battements des ailles du nez</label><br>
								            
								            <input type="checkbox" id="pcm229" name="pcm229" value="229" 
								                   onchange="toggleBactCheckbox(229, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm229"> Geignements</label><br>
								            
								            <input type="checkbox" id="pcm230" name="pcm230" value="230" 
								                   onchange="toggleBactCheckbox(230, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm230"> Fontanelle bombée</label><br>
								            
								            <input type="checkbox" id="pcm231" name="pcm231" value="231" 
								                   onchange="toggleBactCheckbox(231, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm231"> Ecoulement du pus de l'oreille</label><br>
								            
								            <input type="checkbox" id="pcm232" name="pcm232" value="232" 
								                   onchange="toggleBactCheckbox(232, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm232"> Rougeur omblicale s'étendants a la peau</label><br>
								            
								            <input type="checkbox" id="pcm233" name="pcm233" value="233" 
								                   onchange="toggleBactCheckbox(233, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm233"> Temp ≥ 37,5°C ou < 35,5°C</label><br>
								            
								            <input type="checkbox" id="pcm234" name="pcm234" value="234" 
								                   onchange="toggleBactCheckbox(234, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm234"> Pustule cutanees nombreuse ou severes</label><br>
								            
								            <input type="checkbox" id="pcm235" name="pcm235" value="235" 
								                   onchange="toggleBactCheckbox(235, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm235"> Léthargique ou inconsient</label><br>
								            
								            <input type="checkbox" id="pcm236" name="pcm236" value="236" 
								                   onchange="toggleBactCheckbox(236, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm236"> Movement Inferieurs à la normale</label><br>
								        </td>
								    </tr>
								    <tr bgcolor="#FEFEFE">
								        <td scope="col">
								            <input type="checkbox" id="pcm237" name="pcm237" value="237" 
								                   onchange="toggleBactCheckbox(237, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm237"> Possibilité d'infection bactérienne <br> grave ou maladie grave</label><br>
								            
								            <input type="checkbox" id="pcm238" name="pcm238" value="238" 
								                   onchange="toggleBactCheckbox(238, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm238"> Infection bactérienne locale</label><br>
								            
								            <input type="checkbox" id="pcm239" name="pcm239" value="239" 
								                   onchange="toggleBactCheckbox(239, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm239"> Infection bactérienne peu probable</label><br>
								        </td>
								    </tr>
								</table>

								<script>
								// Function to update bacterial infection checkboxes via API.
								function toggleBactCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateBact.php",
								        type: "GET",
								        data: {
								            value: indicatorId,
								            date: date,
								            client: client,
								            service: service,
								            checked: isChecked ? "true" : "false",
								            type: "checkbox"
								        },
								        success: function(response) {
								            console.log("Bacterial infection checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating bacterial infection checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all checked bacterial infection indicator IDs and mark the corresponding checkboxes as checked.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateBact.php",
								        type: "GET",
								        data: {
								            action: "get",
								            date: "<?= $date ?>",
								            client: "<?= $code ?>"
								        },
								        success: function(response) {
								            if(response.status === 'success' && response.selected) {
								                response.selected.forEach(function(indicatorId) {
								                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
								                });
								            }
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            console.log("Error retrieving bacterial infection selections: " + errorThrown);
								        }
								    });
								});
								</script>
							</details>
							<details style="width:35%;float:left;">
							    <summary>Diarrhée</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <!-- Replace the old checkbox and input for indicator 240/241 with the following radio group -->
											<label for="diarrhee_oui" style="float:left;margin-left:5px;">Oui&nbsp;</label>
											<input type="radio" id="diarrhee_oui" name="diarrhee_group" value="oui" 
											       onclick="updateDiarrheeOuiNo('oui', '')" />
											<label for="diarrhee_no" style="float:left;margin-left:5px;">No&nbsp;</label>
											<input type="radio" id="diarrhee_no" name="diarrhee_group" value="no" 
											       onclick="updateDiarrheeOuiNo('no', $('#diarrhee_days').val())" />
											<br><br>
											<input type="text" id="diarrhee_days" style="width:45px;padding:2px;border-radius:5px;border:0px;" placeholder="Jours"
											       onchange="if($('#diarrhee_no').is(':checked')) { updateDiarrheeOuiNo('no', this.value); }" />
							                <?= red_input_box($date, $code, 242, '') ?>
							                <label for="Signes2"> Diarhée durant 14 jours ou plus</label><br>
							                <!-- Checkbox for indicator 243 -->
							                <input type="checkbox" id="pcm243" name="pcm243" value="243"
							                       onchange="toggleDiarrheeCheckbox(243, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes3"> Sang dans les selles</label><br>
							                <!-- Checkbox for indicator 244 -->
							                <input type="checkbox" id="pcm244" name="pcm244" value="244"
							                       onchange="toggleDiarrheeCheckbox(244, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Léthargique ou inconsient</label><br>
							                <!-- Checkbox for indicator 245 -->
							                <input type="checkbox" id="pcm245" name="pcm245" value="245"
							                       onchange="toggleDiarrheeCheckbox(245, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Agité et irritable</label><br>
							                <!-- Checkbox for indicator 246 -->
							                <input type="checkbox" id="pcm246" name="pcm246" value="246"
							                       onchange="toggleDiarrheeCheckbox(246, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Les yeux enfoncés</label><br>
							                <!-- Checkbox for indicator 247 -->
							                <input type="checkbox" id="pcm247" name="pcm247" value="247"
							                       onchange="toggleDiarrheeCheckbox(247, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Boit avidement Pli cutane s'efface</label><br>
							                <!-- Checkbox for indicator 248 -->
							                <input type="checkbox" id="pcm248" name="pcm248" value="248"
							                       onchange="toggleDiarrheeCheckbox(248, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Très lentement</label><br>
							                <!-- Checkbox for indicator 249 -->
							                <input type="checkbox" id="pcm249" name="pcm249" value="249"
							                       onchange="toggleDiarrheeCheckbox(249, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Lentement</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <!-- Checkbox for indicator 250 -->
							                <input type="checkbox" id="pcm250" name="pcm250" value="250"
							                       onchange="toggleDiarrheeCheckbox(250, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Déshydratation Sévère</label><br>
							                <!-- Checkbox for indicator 251 -->
							                <input type="checkbox" id="pcm251" name="pcm251" value="251"
							                       onchange="toggleDiarrheeCheckbox(251, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Signes Evident de Déshydratation </label><br>
							                <!-- Checkbox for indicator 252 -->
							                <input type="checkbox" id="pcm252" name="pcm252" value="252"
							                       onchange="toggleDiarrheeCheckbox(252, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Pas de Déshydratation</label><br>
							                <!-- Checkbox for indicator 253 -->
							                <input type="checkbox" id="pcm253" name="pcm253" value="253"
							                       onchange="toggleDiarrheeCheckbox(253, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Diarhée Persistante Grave</label><br>
							                <!-- Checkbox for indicator 254 -->
							                <input type="checkbox" id="pcm254" name="pcm254" value="254"
							                       onchange="toggleDiarrheeCheckbox(254, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Diarhée Sanglante</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to handle the Oui/No radio buttons for Diarrhée.
								// When "Oui" is selected, we call the API with type "radio_oui_no" and no days value.
								// When "No" is selected, we pass the value from the days input box.
								function updateDiarrheeOuiNo(option, days) {
								    var daysVal = (option === 'no') ? days : '';
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateDiarrhee.php",
								        type: "GET",
								        data: {
								            value: 240,  // Always use indicator 240 for this record.
								            date: "<?= $date ?>",
								            client: "<?= $code ?>",
								            service: "<?= $service ?>",
								            type: "radio_oui_no",
								            days: daysVal
								        },
								        success: function(response) {
								            console.log("Diarrhée Oui/No update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Diarrhée Oui/No: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve the Diarrhée records and pre-check the radio buttons for indicator 240.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateDiarrhee.php",
								        type: "GET",
								        data: {
								            action: "get",
								            date: "<?= $date ?>",
								            client: "<?= $code ?>"
								        },
								        success: function(response) {
								            if(response.status === 'success' && response.selected) {
								                response.selected.forEach(function(rec) {
								                    if(rec.pcmid == 240) {
								                        // If a record exists for indicator 240.
								                        if(rec.value && rec.value.trim() != "") {
								                            // If the "value" is non-empty, then "No" was selected.
								                            $("#diarrhee_no").prop("checked", true);
								                            $("#diarrhee_days").val(rec.value);
								                        } else {
								                            // Otherwise, "Oui" was selected.
								                            $("#diarrhee_oui").prop("checked", true);
								                        }
								                    } else {
								                        // For all other indicators in Diarrhée, keep the existing logic.
								                        $("input[type='checkbox'][id='pcm" + rec.pcmid + "']").prop("checked", true);
								                    }
								                });
								            }
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            console.log("Error retrieving Diarrhée selections: " + errorThrown);
								        }
								    });
								});
							</script>

						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName2Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:65%;float:left;">
							    <summary>Problème d'alimentation et d'insuffisance pondérale</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <label><b>RECHERCHE LES DIFFUCULTES A SE NOURRIR</b></label><br>
							                <label>Combien de tetees en 24h: 
							                    <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" 
							                           id="pcm255" name="255" 
							                           onchange="updateAlim(255, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'text', this.value)" />
							                </label><br><br>
							                <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" 
							                       id="pcm256" name="256" 
							                       onchange="updateAlim(256, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'text', this.value)" />
							                <label> Allaitement au sein moins de 8 fois/ jours</label><br>
							                <input type="checkbox" id="pcm257" value="257" 
							                       onchange="updateAlim(257, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Reçoit d'autres aliments ou liquides</label><br>
							                <input type="checkbox" id="pcm258" value="258" 
							                       onchange="updateAlim(258, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Poids faible pour l'Âge</label><br><br>
							                <input type="checkbox" id="pcm259" value="259" 
							                       onchange="updateAlim(259, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Lésions buccales (Muguet)</label><br><br>
							            </td>
							            <td>
							                <input type="checkbox" id="pcm263" value="263" 
							                       onchange="updateAlim(263, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Menton touche le sein </label><br>
							                <input type="checkbox" id="pcm264" value="264" 
							                       onchange="updateAlim(264, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Bouche gradement ouverte</label><br>
							                <input type="checkbox" id="pcm265" value="265" 
							                       onchange="updateAlim(265, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Lèvre inferieur éversé</label><br><br>
							                <label> vers l'exterieur</label><br><br>
							                <input type="checkbox" id="pcm266" value="266" 
							                       onchange="updateAlim(266, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> L'aréole plus visible au dessus</label><br>
							                <label>- <b>Prise de sein:</b></label><br>
							                <input type="checkbox" id="pcm267" value="267" 
							                       onchange="updateAlim(267, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Bonne</label>
							                <input type="checkbox" id="pcm268" value="268" 
							                       onchange="updateAlim(268, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Mauvaise</label>
							                <input type="checkbox" id="pcm269" value="269" 
							                       onchange="updateAlim(269, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Pas du tout</label><br><br>
							                <label>- <b>Succion</b></label><br>
							                <input type="checkbox" id="pcm270" value="270" 
							                       onchange="updateAlim(270, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Efficace</label>
							                <input type="checkbox" id="pcm271" value="271" 
							                       onchange="updateAlim(271, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Non-Efficace</label>
							                <input type="checkbox" id="pcm272" value="272" 
							                       onchange="updateAlim(272, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Pas du tout</label><br><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col" colspan="2">
							                <input type="checkbox" id="pcm260" value="260" 
							                       onchange="updateAlim(260, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Possibilité d'infection bactérienne grave ou maladie grave</label><br>
							                <input type="checkbox" id="pcm261" value="261" 
							                       onchange="updateAlim(261, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Problème d'alimentation et du poids faible pour l'Âge</label><br>
							                <input type="checkbox" id="pcm262" value="262" 
							                       onchange="updateAlim(262, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Pas de probléme d'alimentation et pas de poids faible pour l'Âge</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update alimentation section via API.
							function updateAlim(indicatorId, date, client, service, type, data) {
							    var params = {
							        value: indicatorId,
							        date: date,
							        client: client,
							        service: service,
							        type: type
							    };
							    if (type === "text") {
							        params.data = data;
							    } else if (type === "checkbox") {
							        params.checked = data ? "true" : "false";
							    }
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateAlim.php",
							        type: "GET",
							        data: params,
							        success: function(response) {
							            console.log("Indicator " + indicatorId + " update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating indicator " + indicatorId + ": " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve all saved alimentation records and pre-populate the controls.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateAlim.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.records) {
							                response.records.forEach(function(rec){
							                    var el = $("#pcm" + rec.pcmid);
							                    if(el.length) {
							                        if(el.attr("type") === "text") {
							                            el.val(rec.value);
							                        } else if(el.attr("type") === "checkbox") {
							                            el.prop("checked", true);
							                        }
							                    }
							                });
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving alimentation records: " + errorThrown);
							        }
							    });
							});
							</script>
							<details style="width:32%;float:left;">
							    <summary>VIH/SIDA</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm273" name="pcmi273" value="273" 
							                       onchange="toggleVIHSidaCheckbox(273, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm273">PCR de confirmation positive</label><br>
							                <input type="checkbox" id="pcm274" name="pcmi274" value="274" 
							                       onchange="toggleVIHSidaCheckbox(274, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm274">Sérologie VIH de la mere et/ou du pere positive</label><br>
							                <input type="checkbox" id="pcm275" name="pcmi275" value="275" 
							                       onchange="toggleVIHSidaCheckbox(275, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm275">PCR ou Serologie du nourrison positive</label><br>
							                <input type="checkbox" id="pcm276" name="pcmi276" value="276" 
							                       onchange="toggleVIHSidaCheckbox(276, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm276">Sérologie des parents inconue</label><br>
							                <input type="checkbox" id="pcm277" name="pcmi277" value="277" 
							                       onchange="toggleVIHSidaCheckbox(277, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm277">Serologie VIH de la mere et du père negative pendant la grossesse ou l'allaitement</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm278" name="pcmi278" value="278" 
							                       onchange="toggleVIHSidaCheckbox(278, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm278">Inféction VIH Confirmée</label><br>
							                <input type="checkbox" id="pcm279" name="pcmi279" value="279" 
							                       onchange="toggleVIHSidaCheckbox(279, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm279">Inféction VIH Possible</label><br>
							                <input type="checkbox" id="pcm280" name="pcmi280" value="280" 
							                       onchange="toggleVIHSidaCheckbox(280, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm280">Inféction VIH Probable</label><br>
							                <input type="checkbox" id="pcm281" name="pcmi281" value="281" 
							                       onchange="toggleVIHSidaCheckbox(281, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm281">Inféction VIH peu Probable</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update VIH/SIDA checkbox via API.
							function toggleVIHSidaCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVIHSida.php",
							        type: "GET",
							        data: {
							            value: indicatorId,
							            date: date,
							            client: client,
							            service: service,
							            checked: isChecked ? "true" : "false",
							            type: "checkbox"
							        },
							        success: function(response) {
							            console.log("VIH/SIDA indicator " + indicatorId + " update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating VIH/SIDA indicator " + indicatorId + ": " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve all saved VIH/SIDA records and pre-check the corresponding checkboxes.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVIHSida.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected) {
							                response.selected.forEach(function(indicatorId) {
							                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
							                });
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving VIH/SIDA selections: " + errorThrown);
							        }
							    });
							});
							</script>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName3Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:40%;float:left;">
							    <summary>Etat vaccinal à jour</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <!-- BCG -->
							                <input type="checkbox" id="pcm282" name="pcmi282" value="282" 
							                       onchange="toggleVaccStatusCheckbox(282, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm282"> BCG</label><br>
							                <!-- Polio: 0 and 1 -->
							                <label>Polio:</label><br>
							                0 <input type="checkbox" id="pcm283" name="pcmi283" value="283" 
							                       onchange="toggleVaccStatusCheckbox(283, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                1 <input type="checkbox" id="pcm284" name="pcmi284" value="284" 
							                       onchange="toggleVaccStatusCheckbox(284, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" /><br><br>
							                <label>Pentavalent:</label><br>
							                <input type="checkbox" id="pcm285" name="pcmi285" value="285" 
							                       onchange="toggleVaccStatusCheckbox(285, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label style="float:left;margin-left:5px;"> 1</label><br><br>
							                <label>PCV:</label><br>
							                <input type="checkbox" id="pcm286" name="pcmi286" value="286" 
							                       onchange="toggleVaccStatusCheckbox(286, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label style="float:left;margin-left:5px;"> 1</label><br><br>
							                <label>Rotavirus:</label><br>
							                <input type="checkbox" id="pcm287" name="pcmi287" value="287" 
							                       onchange="toggleVaccStatusCheckbox(287, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label style="float:left;margin-left:5px;"> 1</label>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm288" name="pcmi288" value="288" 
							                       onchange="toggleVaccStatusCheckbox(288, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm288"> Vaccination pas à jour</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update vaccination status checkbox via API.
							function toggleVaccStatusCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVaccStatus.php",
							        type: "GET",
							        data: {
							            value: indicatorId,
							            date: date,
							            client: client,
							            service: service,
							            checked: isChecked ? "true" : "false",
							            type: "checkbox"
							        },
							        success: function(response) {
							            console.log("Vaccination indicator " + indicatorId + " update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating vaccination indicator " + indicatorId + ": " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve all saved vaccination status records and pre-check the corresponding checkboxes.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVaccStatus.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected) {
							                response.selected.forEach(function(indicatorId) {
							                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
							                });
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving vaccination status records: " + errorThrown);
							        }
							    });
							});
							</script>
							<details style="width:40%;float:left;">
							    <summary>Autres problèmes</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <!-- Text input for "Autres problèmes" (indicator 289) -->
							                <input type="text" id="pcm289" name="289" style="width:95%; padding:2px; border-radius:5px; border:1px solid #ccc;" 
							                       onchange="updateAutresProblemes(289, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.value)" />
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update "Autres problèmes" text input via API.
							function updateAutresProblemes(indicatorId, date, client, service, text) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateAutresProblemes.php",
							        type: "GET",
							        data: {
							            value: indicatorId,
							            date: date,
							            client: client,
							            service: service,
							            type: "text",
							            data: text
							        },
							        success: function(response) {
							            console.log("Autres problèmes update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Autres problèmes: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the saved "Autres problèmes" record and populate the input box.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateAutresProblemes.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.record !== null) {
							                $("#pcm289").val(response.record.value);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Autres problèmes record: " + errorThrown);
							        }
							    });
							});
							</script>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName4Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:30%;float:left;">
							    <summary>Conseiller la mère</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm290" name="pcmi290" value="290" 
							                       onchange="toggleConseilMereCheckbox(290, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm290"> Allaitement</label><br>
							                <input type="checkbox" id="pcm291" name="pcmi291" value="291" 
							                       onchange="toggleConseilMereCheckbox(291, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm291"> Chauffer l'enfant</label><br>
							                <input type="checkbox" id="pcm296" name="pcmi296" value="296" 
							                       onchange="toggleConseilMereCheckbox(296, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm296"> Espacement des naissances</label><br>
							                <input type="checkbox" id="pcm292" name="pcmi292" value="292" 
							                       onchange="toggleConseilMereCheckbox(292, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm292"> Conseil sur l'alimentation, position du sein et du traitement à domicile</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update "Conseiller la mère" checkboxes via API.
							function toggleConseilMereCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateConseilMere.php",
							        type: "GET",
							        data: {
							            value: indicatorId,
							            date: date,
							            client: client,
							            service: service,
							            checked: isChecked ? "true" : "false",
							            type: "checkbox"
							        },
							        success: function(response) {
							            console.log("Conseiller la mère indicator " + indicatorId + " update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating indicator " + indicatorId + ": " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve all saved "Conseiller la mère" records and pre-check the corresponding checkboxes.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateConseilMere.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected) {
							                response.selected.forEach(function(indicatorId) {
							                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
							                });
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving 'Conseiller la mère' records: " + errorThrown);
							        }
							    });
							});
							</script>
							<details style="width:35%;float:left;">
							    <summary>Quand revenir Immédiatement</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm293" name="pcmi293" value="293" 
							                       onchange="toggleRevenirCheckbox(293, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm293"> Ne s'alimente pas bien</label><br>
							                <input type="checkbox" id="pcm294" name="pcmi294" value="294" 
							                       onchange="toggleRevenirCheckbox(294, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm294"> De vient plus malade</label><br>
							                <input type="checkbox" id="pcm295" name="pcmi295" value="295" 
							                       onchange="toggleRevenirCheckbox(295, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm295"> Développe de la fièvre</label><br>
							                <input type="checkbox" id="pcm296" name="pcmi296" value="296" 
							                       onchange="toggleRevenirCheckbox(296, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm296"> Respire rapidement</label><br>
							                <input type="checkbox" id="pcm297" name="pcmi297" value="297" 
							                       onchange="toggleRevenirCheckbox(297, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm297"> Respire difficilement</label><br>
							                <input type="checkbox" id="pcm298" name="pcmi298" value="298" 
							                       onchange="toggleRevenirCheckbox(298, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm298"> Sang dans les selles</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update "Quand revenir Immédiatement" checkbox via API.
							function toggleRevenirCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateRevenirImmediatement.php",
							        type: "GET",
							        data: {
							            value: indicatorId,
							            date: date,
							            client: client,
							            service: service,
							            checked: isChecked ? "true" : "false",
							            type: "checkbox"
							        },
							        success: function(response) {
							            console.log("Revenir Immédiatement indicator " + indicatorId + " update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating indicator " + indicatorId + ": " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve all saved "Quand revenir Immédiatement" records and pre-check the corresponding checkboxes.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateRevenirImmediatement.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected) {
							                response.selected.forEach(function(indicatorId) {
							                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
							                });
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving 'Quand revenir Immédiatement' records: " + errorThrown);
							        }
							    });
							});
							</script>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName5Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:27%;float:left;">
							    <summary>Réfère à</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr>
							            <td>
							                <input type="text" id="pcm299" name="299" 
							                       style="width:90%; padding:2px; border-radius:5px; border:1px solid #ccc;"
							                       placeholder="Entrez le texte ici"
							                       onchange="updateRefer('<?= $date ?>','<?= $code ?>','<?= $service ?>', this.value)" />
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							function updateRefer(date, client, service, value) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateRefer.php",
							        type: "GET",
							        data: {
							            value: 299,
							            date: date,
							            client: client,
							            service: service,
							            type: "text",
							            data: value
							        },
							        success: function(response) {
							            console.log("Réfère à updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Réfère à: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the saved value for "Réfère à" and populate the input box.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateRefer.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.value !== null) {
							                $("#pcm299").val(response.value);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Réfère à: " + errorThrown);
							        }
							    });
							});
							</script>
							<details style="width:30%;float:left;">
							    <summary>Visite de suivi (date)</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td>
							                <input type="text" id="pcm300" name="300" style="width:100px; padding:2px; border-radius:5px; border:1px solid #ccc;"
							                       onchange="updateVisite(300, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.value)" />
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update Visite de suivi via API.
							function updateVisite(indicatorId, date, client, service, data) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVisite.php",
							        type: "GET",
							        data: {
							            value: indicatorId,
							            date: date,
							            client: client,
							            service: service,
							            type: "text",
							            data: data
							        },
							        success: function(response) {
							            console.log("Visite de suivi update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Visite de suivi: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the saved Visite de suivi value and pre-populate the input.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVisite.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.record) {
							                $("#pcm300").val(response.record.value);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Visite de suivi: " + errorThrown);
							        }
							    });
							});
							</script>
							<details style="width:40%;float:left;">
							    <summary>
							        Fait le (date): 
							        <input type="checkbox" id="pcm301" name="pcm301" value="301" 
							               onchange="toggleFaitLeCheckbox(301, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							        resultats
							    </summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm302" name="pcm302" value="302" 
							                       onchange="toggleFaitLeCheckbox(302, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm302">Amélioré</label><br>
							                <input type="checkbox" id="pcm303" name="pcm303" value="303" 
							                       onchange="toggleFaitLeCheckbox(303, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm303">Détélioré</label><br>
							                <input type="checkbox" id="pcm304" name="pcm304" value="304" 
							                       onchange="toggleFaitLeCheckbox(304, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm304">Stationnaire</label><br>
							                <input type="checkbox" id="pcm305" name="pcm305" value="305" 
							                       onchange="toggleFaitLeCheckbox(305, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm305">Non documenté</label><br>
							                <input type="checkbox" id="pcm306" name="pcm306" value="306" 
							                       onchange="toggleFaitLeCheckbox(306, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm306">Décédé</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update "Fait le" checkboxes via API.
							function toggleFaitLeCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateFaitLe.php",
							        type: "GET",
							        data: {
							            value: indicatorId,
							            date: date,
							            client: client,
							            service: service,
							            checked: isChecked ? "true" : "false",
							            type: "checkbox"
							        },
							        success: function(response) {
							            console.log("Fait le indicator " + indicatorId + " update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Fait le indicator " + indicatorId + ": " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve all saved "Fait le" records and pre-check the corresponding checkboxes.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateFaitLe.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected) {
							                response.selected.forEach(function(indicatorId) {
							                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
							                });
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Fait le records: " + errorThrown);
							        }
							    });
							});
							</script>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName6Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
				    <section class="questions">
							<details style="width:52%;float:left;">
								<summary>NOM, PRENOM ET SIGNATURE DU PRESTATAIRE</summary>
								<table width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<center>
											<?php
											echo '<span style="font-size:20px; margin:15px;">' . $fullname . '</span>';
											?>
										</center>
									</tr>
									<tr bgcolor="#FEFEFE">
										<center>
											<?php
											$sig = "SELECT * FROM signatures WHERE client_id='$use_id'";
											$retval = mysqli_query($link, $sig);
											if (!$retval) {
												die('Could not get data: ' . mysqli_error($link));
											}
											while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
												$sign = $row['signature'];
												$z = explode('=', $sign);
												$y = $z[1];
												$w = explode('&', $y);
												$t = $w[0];
												echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="../' . $t . '"/>';
											}
											?>
										</center>
									</tr>
								</table>
							</details>
					</section>
					</DIV>
					<IFRAME ID="GroupName9Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px;" onmouseover="autoRefresh(<?php echo $service; ?>)" src="../consultation/tabs-new-suggest.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></IFRAME>
					<IFRAME ID="GroupName7Div" STYLE="display:block;background-color:#FFF; top: 9%; width: 98%; height: 642px;" onmouseover="autoRefresh(<?php echo $service; ?>)" src="../consultation/tabs-new-consult.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></IFRAME>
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
							'<iframe style="position:absolute; border: 1px solid #F00; height: 50px; width: 178px; background-color: #FFF; top:292px; left:500px;" src="../numbering.php?id=' . $id . '&date=' . $date . '&insu=' . $insu . '"></iframe>';
						}
					}
					////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
					?>
					<DIV class="col-md-11" ID="GroupName8Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<?php
						if (isset($_GET['code']) || isset($_POST['code'])) {
							$code = $_GET['code'] or $code = $_POST['code'];
							$date = $_GET['date'] or $date = $_POST['date'];
							$period = date("F-Y", strtotime($date));
							$_SESSION['period'] = $period;
							$service = $_POST['service'] or $service = $_GET['service'];
							$code = $_POST['client'];
							$defper = "SELECT DISTINCT client_id, insurance, insurance_code, beneficiary FROM clients WHERE insurance_code='$code' OR client_id='$code' ";
							$retvalper = mysqli_query($link, $defper);
							if (!$retvalper) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
								$id = $defrowper['client_id'];
								echo '<b style="text-transform:uppercase;color:#000;"><center>' . $defrowper['beneficiary'] . ' - ' . $defrowper['insurance_code'] . ' - [' . $defrowper['insurance'] . '] - #' . $id . '</center></b>';
								echo '<hr>';
								echo '<center><table width="98%" class="table table-striped table-hover table-sm table-bordered text-dark" cellspacing="0" cellpadding="0">
                                                        <thead bgcolor="#09c" style="color:#fff;">
                                                        <th>MEDICAMENTS</th>
                                                        <th>Qty</th>						
                                                        <th>Unit Price</th>
                                                        <th colspan="0">Total</th>
                                                        <th colspan="">Consummation Date</th>
                                                        <th colspan="2">Time</th>
                                                        </thead>';
								$defper = "SELECT * FROM orders WHERE client_id=$id AND type IN ('med','consommable') ORDER BY time DESC ";
								$retvalper = mysqli_query($link, $defper);
								if (!$retvalper) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
									$typ = $defrowper['type'];
									$it = $defrowper['item'];
									$oid = $defrowper['order_id'];
									echo '<form action="clients.php" method="post">';
									if ($typ == 'consommable') {
										$defpe = "SELECT name_consommable,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
										$retvalpe = mysqli_query($link, $defpe);
										if (!$retvalpe) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
											echo '<tr>';
											echo '<td>' . $defrowpe['name_consommable'] . '</td>';
											echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
											echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
											$t = $defrowpe['quantity'] * $defrowpe['unityp'];
											echo '<td class="cent">' . $t . '</td>';
											echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
											echo '<input type="hidden" name="client2" value="' . $id . '">';
											echo '<td class="cent">' . $defrowpe['date'] . '</td>';
											echo '<td class="cent">' . $defrowpe['time'] . '</td>';
											echo '</form>';
											echo '</tr>';
										}
									}

									if ($typ == 'med') {
										$defpe = "SELECT description,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,products WHERE orders.client_id=$id AND orders.item=products.prod_id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
										$retvalpe = mysqli_query($link, $defpe);
										if (!$retvalpe) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
											echo '<tr>';
											echo '<td>' . $defrowpe['description'] . '</td>';
											echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
											echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
											$t = $defrowpe['quantity'] * $defrowpe['unityp'];
											echo '<td class="cent">' . $t . '</td>';
											echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
											echo '<input type="hidden" name="client2" value="' . $id . '">';
											echo '<td class="cent">' . $defrowpe['date'] . '</td>';
											echo '<td class="cent">' . $defrowpe['time'] . '</td>';
											echo '</form>';
											echo '</tr>';
										}
									}

									if ($typ == 'soins' || $typ == 'ambulance' || $typ == 'consultation' || $typ == 'laboratoire' || $typ == 'hospitalisation') {
										$defpe = "SELECT act,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
										$retvalpe = mysqli_query($link, $defpe);
										if (!$retvalpe) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
											echo '<tr>';
											echo '<td>' . $defrowpe['act'] . '</td>';
											echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
											echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
											$t = $defrowpe['quantity'] * $defrowpe['unityp'];
											echo '<td class="cent">' . $t . '</td>';
											echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
											echo '<input type="hidden" name="client2" value="' . $id . '">';
											echo '<td class="cent">' . $defrowpe['date'] . '</td>';
											echo '<td class="cent">' . $defrowpe['time'] . '</td>';
											echo '</form>';
											echo '</tr>';
										}
									}

									if ($typ == 'TM') {
										$defpe = "SELECT * FROM orders WHERE client_id=$id AND item='$it' AND order_id='$oid' ORDER BY time DESC ";
										$retvalpe = mysqli_query($link, $defpe);
										if (!$retvalpe) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
											echo '<tr>';
											echo '<td>' . $defrowpe['item'] . '</td>';
											echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
											echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
											$t = $defrowpe['quantity'] * $defrowpe['unityp'];
											echo '<td class="cent">' . $t . '</td>';
											echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
											echo '<input type="hidden" name="client2" value="' . $id . '">';
											echo '<td class="cent">' . $defrowpe['date'] . '</td>';
											echo '<td class="cent">' . $defrowpe['time'] . '</td>';
											echo '</form>';
											echo '</tr>';
										}
									}
								}
								echo '</table></center>';
							}
						}
						?>
					</DIV>
				</div>
			</div>
		</div>
		</div>
	<?php
} else {
	header("Location: no.php");
	exit;
}
	?>
	<script>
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

		function switchVisible() {
			if (document.getElementById('Div1')) {
				if (document.getElementById('Div1').style.display == 'none') {
					document.getElementById('Div1').style.display = 'block';
					document.getElementById('Div2').style.display = 'none';
					document.getElementById('Div3').style.display = 'none';
					document.getElementById('Div4').style.display = 'block';
					document.getElementById('Div5').style.display = 'none';
				} else {
					document.getElementById('Div5').style.display = 'block';
					document.getElementById('Div4').style.display = 'none';
					document.getElementById('Div3').style.display = 'none';
					document.getElementById('Div2').style.display = 'none';
					document.getElementById('Div1').style.display = 'none';
				}
			}
		}

		function switchVisible1() {
			if (document.getElementById('Div3')) {
				if (document.getElementById('Div3').style.display == 'none') {
					document.getElementById('Div3').style.display = 'block';
					document.getElementById('Div2').style.display = 'none';
					document.getElementById('Div1').style.display = 'block';
				} else {
					document.getElementById('Div1').style.display = 'none';
					document.getElementById('Div2').style.display = 'block';
					document.getElementById('Div3').style.display = 'none';
				}
			}
		}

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

		function openForm() {
			document.getElementById("myForm").style.display = "block";
		}

		function openLabo() {
			document.getElementById("labo").style.display = "block";
		}

		function openRec() {
			document.getElementById("rec").style.display = "block";
		}

		function openInfo() {
			document.getElementById("info").style.display = "block";
		}

		function closeForm() {
			document.getElementById("myForm").style.display = "none";
		}

		function closeLabo() {
			document.getElementById("labo").style.display = "none";
		}

		function closeRec() {
			document.getElementById("rec").style.display = "none";
		}

		function closeInfo() {
			document.getElementById("info").style.display = "none";
		}

		$(document).ready(function() {

			$('textarea').tokenfield({
				autocomplete: {
					source: function(request, response) {
						jQuery.get('fetch.php', {
							query: request.term
						}, function(data) {
							data = JSON.parse(data);
							response(data);
						});
					},
					delay: 100
				}
			});

			$('#search').click(function() {
				$('#country_name').text($('#search_data').val());
			});

		});
	</script>
	<link rel="stylesheet" type="text/css" href="../auto/jquery-ui.min.css">
	<link rel="stylesheet" type="text/css" href="../auto/bootstrap-tokenfield.min.css">
	<script src="../auto/jquery-ui.min.js"></script>
	<script src="../auto/bootstrap-tokenfield.js"></script>

	