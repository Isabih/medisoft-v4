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
							onclick="showRhiHistory()">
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
				<div id="historyPopup" class="modal"
					style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">

					<?php
					// $upid = "250114-0212-2299";

					function fetchApiData($url)
					{
						include '../encounters/hie_credential.php';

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
					$view_encounter = fetchApiData($encountersUrl);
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
								<?php foreach ($groupedEncounters as $date => $locations): ?>
									<?php foreach ($locations as $location => $encounters): ?>
										<div class="card">
											<div class="card-header bg-info h3">
												<h5 class="mb-0">
													<button class="btn btn-link text-white" type="button" data-toggle="collapse" data-target="#collapse<?= md5($date . $location) ?>" style="text-decoration: none;" aria-expanded="true">
														📍 <font size=+1><?= htmlspecialchars($location) ?></font> | 📅
														<font size=+1><?= htmlspecialchars($date) ?></font> | <strong>(<?= count($encounters) ?>
															Encounter<?= count($encounters) > 1 ? 's' : '' ?>)</strong>
													</button>
												</h5>
											</div>

											<div id="collapse<?= md5($date . $location) ?>" class="collapse" data-parent="#encounterAccordion">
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
																			onclick="toggleDetails('details<?= $date . $location . $index ?>')">
																			<i class="fas fa-eye"></i> View More
																		</button>
																	</td>
																</tr>
																<tr id="details<?= $date . $location . $index ?>" style="display: none;">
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
				</div>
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
							                <?= red_input_box($date, $code, 240, '') ?>
							                <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
							                <!-- Checkbox for indicator 240 -->
							                <input type="checkbox" id="pcm240" name="pcm240" value="240"
							                       onchange="toggleDiarrheeCheckbox(240, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes3"> No</label> <br><br>
							                <?php red_input_box($date, $code, 241); ?>/>Jours <br><br>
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
							// Function to update Diarrhée checkboxes via API.
							function toggleDiarrheeCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateDiarrhee.php",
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
							            console.log("Diarrhée checkbox (" + indicatorId + ") update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Diarrhée checkbox: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve all checked Diarrhée indicator IDs and pre-check the corresponding checkboxes.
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
							                response.selected.forEach(function(indicatorId) {
							                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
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
											<label for="Signes1"><b>RECHERCHE LES DIFFUCULTES A SE NOURRIR</b></label><br>
											<label for="Signes3"> Combien de tetees en 24h: <?= red_input_box($date, $code, 255, '') ?></label><br> <br>
											<?= red_input_box($date, $code, 256) ?>
											<label for="Signes1"> Allaitement au sein moins de 8 fois/ jours</label><br>
											<?= red_check_box($date, $code, 257, '') ?>
											<label for="Signes2"> Reçoit d'autres aliments ou liquides</label><br>
											<?= red_check_box($date, $code, 258, '') ?>
											<label for="Signes3"> Poids faible pour l'Âge</label><br> <br>
											<?= red_check_box($date, $code, 259, '') ?>
											<label for="Signes3"> Lésions buccales (Muguet)</label><br> <br>
										</td>
										<td>
											<?= red_check_box($date, $code, 263, '') ?>
											<label for="Signes1"> Menton touche le sein </label><br>
											<?= red_check_box($date, $code, 264, '') ?>
											<label for="Signes1"> Bouche gradement ouverte</label><br>
											<?= red_check_box($date, $code, 265, '') ?>
											<label for="Signes3"> Lèvre inferieur éversé</label><br> <br>
											<label for="Signes1"> vers l'exterieur</label><br><br>
											<?= red_check_box($date, $code, 266, '') ?>
											<label for="Signes1"> L'aréole plus visible au dessus</label><br>
											<label for="Signes2"> - <b>Prise de sein:</b></label><br>
											<!-- <span for="Signes3" style="float:left;margin-left:5px;">  -->
											<?= red_check_box($date, $code, 267, '') ?>
											Bonne &nbsp;
											<!-- </span>  -->
											<?= red_check_box($date, $code, 268, '') ?>
											Mauvaise
											<!-- <span for="Signes3" style="float:left;margin-left:5px;">  -->
											<!-- </span> -->
											<?= red_check_box($date, $code, 269, '') ?>
											Pas du tout
											<!-- <label for="Signes3" style="float:left;margin-left:5px;">  -->
											<!-- </label>  -->
											<br> <br>
											<label for="Signes2">- <b>Succion</b></label><br>
											<?= red_check_box($date, $code, 270, '') ?>
											<!-- <label for="Signes3" style="float:left;margin-left:5px;">  -->
											Efficace&nbsp;
											<!-- </label>  -->
											<?= red_check_box($date, $code, 271, '') ?>
											<!-- <label for="Signes3" style="float:left;margin-left:5px;">  -->
											Non-Efficace
											<!-- </label> -->
											<?= red_check_box($date, $code, 272, '') ?>
											<!-- <label for="Signes3" style="float:left;margin-left:5px;">  -->
											Pas du tout
											<!-- </label>  -->
											<br> <br>
										</td>
									</tr>
									<tr bgcolor="#FEFEFE">
										<td scope="col" colspan="2">
											<?= red_check_box($date, $code, 260, '') ?>
											<label for="Signes1"> Possibilité d'infection bactérienne grave ou maladie grave</label><br>
											<?= red_check_box($date, $code, 261, '') ?>
											<label for="Signes2"> Problème d'alimentation et du poids faible pour l'Âge</label><br>
											<?= red_check_box($date, $code, 262, '') ?>
											<label for="Signes3"> Pas de probléme d'alimentation et pas de pois faible pour l'Âge</label><br>
										</td>
									</tr>
								</table>
							</details>
							<details style="width:32%;float:left;">
								<summary>VIH/SIDA</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<td scope="col">
											<?= red_check_box($date, $code, 273, '') ?>
											<label for="Signes2">PCR de confirmation positive</label><br>
											<?= red_check_box($date, $code, 274, '') ?>
											<label for="Signes3"> Sérologie VIH de la mere et/ou du pere positive</label><br>
											<?= red_check_box($date, $code, 275, '') ?>
											<label for="Signes4"> PCR ou Serologie du nourrison positive</label><br>
											<?= red_check_box($date, $code, 276, '') ?>
											<label for="Signes5"> Sérologie des parents inconue</label><br>
											<?= red_check_box($date, $code, 277, '') ?>
											<label for="Signes5"> Serologie VIH de la mere et du père negative pendant la grossesse ou l'allaitement</label><br>
										</td>
									</tr>
									<tr bgcolor="#FEFEFE">
										<td scope="col">
											<?= red_check_box($date, $code, 278, '') ?>
											<label for="Signes1"> Inféction VIH Confirmée</label><br>
											<?= red_check_box($date, $code, 279, '') ?>
											<label for="Signes2"> Inféction VIH Possible</label><br>
											<?= red_check_box($date, $code, 280, '') ?>
											<label for="Signes3"> Inféction VIH Probable</label><br>
											<?= red_check_box($date, $code, 281, '') ?>
											<label for="Signes4"> Inféction VIH peu Probable</label><br>
										</td>
									</tr>
								</table>
							</details>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName3Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:40%;float:left;">
								<summary>Etat vaccinal à jour</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<td scope="col">
											<?= red_check_box($date, $code, 282, '') ?>
											<label for="Signes1"> BCG</label><br>
											<label for="Signes1">Polio:</label><br>
											0
											<?= red_check_box($date, $code, 283, '') ?>
											<!-- <label for="Signes2" style="float:left;margin-left:5px;">  -->
											<!-- </label> -->
											1
											<?= red_check_box($date, $code, 284, '') ?>
											<!-- <label for="Signes2" style="float:left;margin-left:5px;">  -->
											<!-- </label> -->
											<br><br>
											<label for="Signes2"> Pentavalent:</label><br>
											<?= red_check_box($date, $code, 285, '') ?>
											<label for="Signes3" style="float:left;margin-left:5px;"> 1</label> <br><br>
											<label for="Signes2"> PCV:</label><br>
											<?= red_check_box($date, $code, 286, '') ?>
											<label for="Signes3" style="float:left;margin-left:5px;"> 1</label><br><br>
											<label for="Signes2"> Rotavirus:</label><br>
											<?= red_check_box($date, $code, 287, '') ?>
											<label for="Signes3" style="float:left;margin-left:5px;"> 1</label>
										</td>
									</tr>
									<tr bgcolor="#FEFEFE">
										<td scope="col">
											<?= red_check_box($date, $code, 288, '') ?>
											<label for="Signes1"> Vaccination pas à jour</label><br>
										</td>
									</tr>
								</table>
							</details>
							<details style="width:40%;float:left;">
								<summary>Autres problèmes</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<?= red_input_box($date, $code, 289, '') ?>
									</tr>
									<tr bgcolor="#FEFEFE">

									</tr>
								</table>
							</details>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName4Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:30%;float:left;">
								<summary>Conseilller la mère</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<td scope="col">
											<?= red_check_box($date, $code, 290, '') ?>
											<label for="Signes2"> Allaitement</label><br>
											<?= red_check_box($date, $code, 291, '') ?>
											<label for="Signes3"> Chauffer l'enfant</label><br>
											<?= red_check_box($date, $code, 296, '') ?>
											<label for="Signes3"> Espacement des naissances</label><br>
											<?= red_check_box($date, $code, 292, '') ?>
											<label for="Signes4"> Conseil sur l'alimentation, position du sein et du traitement à domicile</label><br>
										</td>
									</tr>
								</table>
							</details>
							<details style="width:35%;float:left;">
								<summary>Quand revenir Immédiatement</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<td scope="col">
											<?= red_check_box($date, $code, 293, '') ?>
											<label for="Signes2"> Ne s'alimente pas bien </label><br>
											<?= red_check_box($date, $code, 294, '') ?>
											<label for="Signes3"> De vient plus malade</label><br>
											<?= red_check_box($date, $code, 295, '') ?>
											<label for="Signes3"> Développe de la fièvre</label><br>
											<?= red_check_box($date, $code, 296, '') ?>
											<label for="Signes3"> Respire rapidement</label><br>
											<?= red_check_box($date, $code, 297, '') ?>
											<label for="Signes3"> Respire Difficilement</label><br>
											<?= red_check_box($date, $code, 298, '') ?>
											<label for="Signes4"> Sang dans les selles</label><br>
										</td>
									</tr>
								</table>
							</details>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName5Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:27%;float:left;">
								<summary>Réfère à</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<?= red_input_box($date, $code, 299) ?>
								</table>
							</details>
							<details style="width:30%;float:left;">
								<summary>Visite de suivi (date)</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<?= red_input_box($date, $code, 300) ?>
									</tr>
									<tr bgcolor="#FEFEFE">

									</tr>
								</table>
							</details>
							<details style="width:40%;float:left;">
								<summary>Fait le (date): <?= red_check_box($date, $code, 301, '') ?>
									resultats</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<td scope="col">
											<?= red_check_box($date, $code, 302, '') ?>
											<label for="Signes2">Amélioré </label><br>
											<?= red_check_box($date, $code, 303, '') ?>
											<label for="Signes3"> Détélioré</label><br>
											<?= red_check_box($date, $code, 304, '') ?>
											<label for="Signes3"> Stationaire</label><br>
											<?= red_check_box($date, $code, 305, '') ?>
											<label for="Signes3"> Non documenté</label><br>
											<?= red_check_box($date, $code, 306, '') ?>
											<label for="Signes3"> Décédé</label><br>
										</td>
									</tr>
								</table>
							</details>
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
	</body>

	</html>
	<!-- here is where it starts -->