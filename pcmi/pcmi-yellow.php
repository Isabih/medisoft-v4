<?php include('../link.php') ?>
<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
include '../encounters/hie_credential.php';

if (!$_SESSION['valid_user']) {
	header("Location: ../login.php");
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
		<link rel="icon" type="image/png" sizes="16x16" href="../img/favicon-16x16.png">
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
						url: "pcmdata-yellow.php",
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
								url: "pcmdata-yellow.php",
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
								url: "pcmdata-yellow.php",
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
								url: "pcmdata-yellow.php",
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
								url: "pcmdata-yellow.php",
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
	function yellow_input_box($date, $code, $pcmid)
	{

		if (isset($code)) {
			include('../link.php');
			echo ' <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" size="1" id="pcm' . $pcmid . '" name="' . $pcmid . '" 
                    onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',false)"';
			$select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=$pcmid";
			$retval_select = mysqli_query($link, $select);
			if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
				while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
					echo 'value="' . $rowselect['value'] . '"';
				}
			}
			echo '/>';
		}
	}

	function yellow_check_box($date, $code, $checked, $disabled)
	{

		if (isset($code)) {
			include('../link.php');
			echo '<input type="checkbox" id="pcm' . $checked . '" name="pcmi' . $checked . '" value="' . $checked . '" 
                    onclick="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false)"';
			$select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=$checked";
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

						if (empty($id)) {
							header("Location: ../home.php");
							exit;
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

				<div class="card" style="background-color:#eee962; box-shadow:#999 0px 2px 2px 0px; width:25%;float:left;">
					<div class="card-header text-center text-white">
						<!-- Button -->
						<button id="rhiHistoryBtn" class="btn btn-info btn-lg"
							style="width: 80%; box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1); border-radius: 8px;"
							onclick="openPopup()">
							<i class="fas fa-eye"></i> Patient History (RHIE)
						</button>
					</div>
					<!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->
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
								<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName10" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
								<label for="GroupName10">
									<font size="+2">Suggestions</font>
								</label>
							</div>
						</div>
						<!-- header section end -->
						<div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#FFF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName1" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName1">Rechercher une maladie grave,d'une petit poids </label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName2" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName2">rechercher d'une Infection oculaire,l'ictère néonatal</label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName3" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName3">VIH/SIDA,Diffucltès d'alimentation</label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName4" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName4">Evaluer l'allaitement</label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName5" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName5">Etat vaccinal à jour,Autres problèmes</label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName6" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName6"> Conseilller la mère,Quand revenir Immédiatement </label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName7" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName7">Réfère à,Rendez-vous de suivi,resultats</label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName8" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName8">Autre</label>
						</div>

						<div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
							<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName9" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
							<label for="GroupName9">Historique</label>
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
						<?php //echo $upid . 'irahagera'; ?>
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
								, Poids: <?php yellow_input_box($date, $code, 307); ?>
								, Temperature: <?php yellow_input_box($date, $code, 308); ?> &deg;C
								, Tension:<?php yellow_input_box($date, $code, 403); ?>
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
							if (!empty($code)) { //one minute
							?>
								<textarea style="position:relative;top:10px;" col="20" rows="1" id="pcm309" name="309" placeholder="Plaintes....." onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)">
                                <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=309";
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
							<details style="width:50%;float:left;">
							    <summary>Rechercher une maladie grave</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm310" name="pcmi310" value="310" 
							                       onchange="toggleMaladieGraveCheckbox(310, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm310"> Convulsion</label><br>
							                <input type="checkbox" id="pcm311" name="pcmi311" value="311" 
							                       onchange="toggleMaladieGraveCheckbox(311, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm311"> Incapable de s'alimenter</label><br>
							                <input type="checkbox" id="pcm312" name="pcmi312" value="312" 
							                       onchange="toggleMaladieGraveCheckbox(312, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm312"> Respiration rapide (≥ 60 resp/min)</label><br>
							                <input type="checkbox" id="pcm313" name="pcmi313" value="313" 
							                       onchange="toggleMaladieGraveCheckbox(313, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm313"> Tirage sous-costal grave</label><br>
							                <input type="checkbox" id="pcm314" name="pcmi314" value="314" 
							                       onchange="toggleMaladieGraveCheckbox(314, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm314"> Geignement expiratoire</label><br>
							                <input type="checkbox" id="pcm315" name="pcmi315" value="315" 
							                       onchange="toggleMaladieGraveCheckbox(315, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm315"> Movement si stimulation </label><br>
							                <input type="checkbox" id="pcm316" name="pcmi316" value="316" 
							                       onchange="toggleMaladieGraveCheckbox(316, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm316"> Pas de mouvement même à la stimulation </label><br>
							                <input type="checkbox" id="pcm317" name="pcmi317" value="317" 
							                       onchange="toggleMaladieGraveCheckbox(317, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm317"> Température ≥ 37,5 °C</label><br>
							                <input type="checkbox" id="pcm318" name="pcmi318" value="318" 
							                       onchange="toggleMaladieGraveCheckbox(318, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm318"> Température < 35,5 °C</label><br>
							                <input type="checkbox" id="pcm319" name="pcmi319" value="319" 
							                       onchange="toggleMaladieGraveCheckbox(319, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm319"> Rougeur omblical s'étendants à la peau</label><br>
							                <input type="checkbox" id="pcm320" name="pcmi320" value="320" 
							                       onchange="toggleMaladieGraveCheckbox(320, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm320"> pustules cutanées</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm321" name="pcmi321" value="321" 
							                       onchange="toggleMaladieGraveCheckbox(321, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm321"> Infection bactérienne grave ou maladie grave</label><br>
							                <input type="checkbox" id="pcm322" name="pcmi322" value="322" 
							                       onchange="toggleMaladieGraveCheckbox(322, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm322"> Infection bactérienne locale</label><br>
							                <input type="checkbox" id="pcm323" name="pcmi323" value="323" 
							                       onchange="toggleMaladieGraveCheckbox(323, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm323"> Hypothermie modérée</label><br>
							                <input type="checkbox" id="pcm324" name="pcmi324" value="324" 
							                       onchange="toggleMaladieGraveCheckbox(324, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm324"> Infection bactérienne peu probable et pas d'hypothérmie</label><br>
							                <br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Maladie Grave checkboxes via API.
								function toggleMaladieGraveCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateMaladieGrave.php",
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
								            console.log("Maladie grave checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Maladie grave checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Maladie Grave records and pre-check the corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateMaladieGrave.php",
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
								            console.log("Error retrieving Maladie grave selections: " + errorThrown);
								        }
								    });
								});
							</script>
							<details style="width:35%;float:left;">
							    <summary>Recherche d'une petit poids</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm325" name="pcmi325" value="325"
							                       onchange="togglePetitPoidsCheckbox(325, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm325"> Poids actuel: < 1500g</label><br>
							                <input type="checkbox" id="pcm326" name="pcmi326" value="326"
							                       onchange="togglePetitPoidsCheckbox(326, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm326"> entre 1500g et 2500g</label><br>
							                <input type="checkbox" id="pcm327" name="pcmi327" value="327"
							                       onchange="togglePetitPoidsCheckbox(327, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm327"> ≥ 2500g</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm328" name="pcmi328" value="328"
							                       onchange="togglePetitPoidsCheckbox(328, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm328"> Trés Petit Poids</label><br>
							                <input type="checkbox" id="pcm329" name="pcmi329" value="329"
							                       onchange="togglePetitPoidsCheckbox(329, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm329"> Petit Poids</label><br>
							                <input type="checkbox" id="pcm330" name="pcmi330" value="330"
							                       onchange="togglePetitPoidsCheckbox(330, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm330"> Pas de Petit Poids</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update "Recherche d'une petit poids" checkboxes via API.
								function togglePetitPoidsCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updatePetitPoids.php",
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
								            console.log("Petit Poids indicator " + indicatorId + " update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Petit Poids indicator " + indicatorId + ": " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Petit Poids records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updatePetitPoids.php",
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
								            console.log("Error retrieving Petit Poids selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName2Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:35%;float:left;">
							    <summary>Recherche d'une Infection oculaire</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm331" name="pcmi331" value="331"
							                       onchange="toggleInfectionOculaireCheckbox(331, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm331"> Yeux anflés</label><br>
							                <input type="checkbox" id="pcm332" name="pcmi332" value="332"
							                       onchange="toggleInfectionOculaireCheckbox(332, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm332"> Yeux pulerents</label><br>
							                <input type="checkbox" id="pcm333" name="pcmi333" value="333"
							                       onchange="toggleInfectionOculaireCheckbox(333, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm333">Pas d'Yeux enflés ni pulurents</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm334" name="pcmi334" value="334"
							                       onchange="toggleInfectionOculaireCheckbox(334, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm334"> Gonococcie Oculaire Probable </label><br>
							                <input type="checkbox" id="pcm335" name="pcmi335" value="335"
							                       onchange="toggleInfectionOculaireCheckbox(335, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm335"> Conjoctivite</label><br>
							                <input type="checkbox" id="pcm336" name="pcmi336" value="336"
							                       onchange="toggleInfectionOculaireCheckbox(336, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm336"> Pas d'infection occulaire</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Infection Oculaire checkboxes via API.
								function toggleInfectionOculaireCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateInfectionOculaire.php",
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
								            console.log("Infection Oculaire checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Infection Oculaire checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Infection Oculaire records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateInfectionOculaire.php",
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
								            console.log("Error retrieving Infection Oculaire selections: " + errorThrown);
								        }
								    });
								});
							</script>
							<details style="width:35%;float:left;">
							    <summary>Rechercher l'ictère néonatal</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm337" name="pcmi337" value="337" 
							                       onchange="toggleIctereNeonatalCheckbox(337, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm337"> Quand la jaunisse a-t-elle apparu? < 24h de vie</label><br>
							                <input type="checkbox" id="pcm338" name="pcmi338" value="338" 
							                       onchange="toggleIctereNeonatalCheckbox(338, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm338"> > 24 h de vie</label><br>
							                <input type="checkbox" id="pcm339" name="pcmi339" value="339" 
							                       onchange="toggleIctereNeonatalCheckbox(339, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm339"> mains & pieds</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm340" name="pcmi340" value="340" 
							                       onchange="toggleIctereNeonatalCheckbox(340, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm340"> Ictère grave </label><br>
							                <input type="checkbox" id="pcm341" name="pcmi341" value="341" 
							                       onchange="toggleIctereNeonatalCheckbox(341, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm341"> Ictère</label><br>
							                <input type="checkbox" id="pcm342" name="pcmi342" value="342" 
							                       onchange="toggleIctereNeonatalCheckbox(342, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm342"> Pas d'Ictère</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Ictère Néonatal checkboxes via API.
								function toggleIctereNeonatalCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateIctereNeonatal.php",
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
								            console.log("Ictère Néonatal indicator " + indicatorId + " update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Ictère Néonatal indicator " + indicatorId + ": " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Ictère Néonatal records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateIctereNeonatal.php",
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
								            console.log("Error retrieving Ictère Néonatal selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName3Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:40%;float:left;">
							    <summary>VIH/SIDA</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm343" name="pcmi343" value="343" 
							                       onchange="toggleVIHSidaCheckbox(343, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm343"> Mère et/ou Père séropositif</label><br>
							                <input type="checkbox" id="pcm344" name="pcmi344" value="344" 
							                       onchange="toggleVIHSidaCheckbox(344, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm344"> Sérologie des 2 parents inconue</label><br>
							                <input type="checkbox" id="pcm345" name="pcmi345" value="345" 
							                       onchange="toggleVIHSidaCheckbox(345, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm345">Un parent séronégatif, l'autre Inconnu</label><br>
							                <input type="checkbox" id="pcm346" name="pcmi346" value="346" 
							                       onchange="toggleVIHSidaCheckbox(346, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm346">Sérologie des 2 parents négative</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm347" name="pcmi347" value="347" 
							                       onchange="toggleVIHSidaCheckbox(347, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm347"> Transmission VIH Possible </label><br>
							                <input type="checkbox" id="pcm348" name="pcmi348" value="348" 
							                       onchange="toggleVIHSidaCheckbox(348, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm348"> Transmisssion VIH Probable</label><br>
							                <input type="checkbox" id="pcm349" name="pcmi349" value="349" 
							                       onchange="toggleVIHSidaCheckbox(349, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm349"> Transmission VIH Peu Probable</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update VIH/SIDA checkboxes via API.
								function toggleVIHSidaCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateVIH_SIDA.php",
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

								// On page load, retrieve all saved VIH/SIDA records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateVIH_SIDA.php",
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
								            console.log("Error retrieving VIH/SIDA selections: " + errorThrown);
								        }
								    });
								});
							</script>
							<details style="width:35%;float:left;">
							    <summary>Diffucltès d'alimentation </summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm350" name="pcmi350" value="350" 
							                       onchange="toggleAlimentationCheckbox(350, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm350"> Incapable de se nourrir </label><br>
							                <input type="checkbox" id="pcm351" name="pcmi351" value="351" 
							                       onchange="toggleAlimentationCheckbox(351, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm351"> Incapable de têter</label><br>
							                <input type="checkbox" id="pcm352" name="pcmi352" value="352" 
							                       onchange="toggleAlimentationCheckbox(352, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm352">Mauvaise prise de sein</label><br>
							                <input type="checkbox" id="pcm353" name="pcmi353" value="353" 
							                       onchange="toggleAlimentationCheckbox(353, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm353">Pas de succion </label><br>
							                <input type="checkbox" id="pcm354" name="pcmi354" value="354" 
							                       onchange="toggleAlimentationCheckbox(354, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm354">Succion non efficace</label><br>
							                <input type="checkbox" id="pcm355" name="pcmi355" value="355" 
							                       onchange="toggleAlimentationCheckbox(355, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm355"> Reçoit d'autres aliments ou liquides Observer dans la bouche</label><br>
							                <input type="checkbox" id="pcm356" name="pcmi356" value="356" 
							                       onchange="toggleAlimentationCheckbox(356, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm356"> Muguet</label><br>
							                <input type="checkbox" id="pcm357" name="pcmi357" value="357" 
							                       onchange="toggleAlimentationCheckbox(357, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm357">Malformation au niveau dela bouche (bec de lièvre,...)</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm358" name="pcmi358" value="358" 
							                       onchange="toggleAlimentationCheckbox(358, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm358"> Maladie ou infection bactérienne grave </label><br>
							                <input type="checkbox" id="pcm359" name="pcmi359" value="359" 
							                       onchange="toggleAlimentationCheckbox(359, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm359"> Problème d'alimentation </label><br>
							                <input type="checkbox" id="pcm360" name="pcmi360" value="360" 
							                       onchange="toggleAlimentationCheckbox(360, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm360"> Pas de problème d'alimentation </label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update "Difficultés d'alimentation" checkboxes via API.
								function toggleAlimentationCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateAlimentation.php",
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
								            console.log("Alimentation indicator " + indicatorId + " update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Alimentation indicator " + indicatorId + ": " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Alimentation records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateAlimentation.php",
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
								            console.log("Error retrieving Alimentation selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName4Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:35%;float:left;">
							    <summary>Evaluer l'allaitement</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col" colspan="2">
							                <input type="checkbox" id="pcm361" name="pcmi361" value="361" 
							                       onchange="toggleAllaitementCheckbox(361, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm361"> Le menton touche le sein</label><br>
							                <input type="checkbox" id="pcm362" name="pcmi362" value="362" 
							                       onchange="toggleAllaitementCheckbox(362, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm362"> La bouche grandement ouverte </label><br>
							                <input type="checkbox" id="pcm363" name="pcmi363" value="363" 
							                       onchange="toggleAllaitementCheckbox(363, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm363"> lèvre inférieur éversée vers l'exterieur</label><br>
							                <input type="checkbox" id="pcm364" name="pcmi364" value="364" 
							                       onchange="toggleAllaitementCheckbox(364, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm364"> L'aréole plus visible au dessus qu'au dessous</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td>
							                <div style="display: flex;">
							                	<label for="Signes2"> Prise de sein </label><br>
							                	<input type="checkbox" id="pcm365" name="pcmi365" value="365" 
							                       onchange="toggleAllaitementCheckbox(365, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <div style="display: flex;">
							                	<label for="pcm365" style="float:left;margin-left:5px;"> Bonne </label>
							                	<input type="checkbox" id="pcm366" name="pcmi366" value="366" 
							                       onchange="toggleAllaitementCheckbox(366, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <div style="display: flex;">
							                	<label for="pcm366" style="float:left;margin-left:5px;"> Mauvaise </label>
							                	<input type="checkbox" id="pcm367" name="pcmi367" value="367" 
							                       onchange="toggleAllaitementCheckbox(367, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <label for="pcm367" style="float:left;margin-left:5px;"> Pas du tout</label> <br> <br>
							                <div style="display: flex;">
							                	<label for="Signes2">Succion </label><br>
							                	<input type="checkbox" id="pcm368" name="pcmi368" value="368" 
							                       onchange="toggleAllaitementCheckbox(368, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <div style="display: flex;">
							                	<label for="pcm368" style="float:left;margin-left:5px;"> Efficace </label>
							                	<input type="checkbox" id="pcm369" name="pcmi369" value="369" 
							                       onchange="toggleAllaitementCheckbox(369, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <div style="display: flex;">
							                	<label for="pcm369" style="float:left;margin-left:5px;"> Non-Efficace </label>
							                	<input type="checkbox" id="pcm370" name="pcmi370" value="370" 
							                       onchange="toggleAllaitementCheckbox(370, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <label for="pcm370" style="float:left;margin-left:5px;"> Pas du tout</label> <br> <br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Allaitement checkboxes via API.
								function toggleAllaitementCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateAllaitement.php",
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
								            console.log("Allaitement indicator " + indicatorId + " update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Allaitement indicator " + indicatorId + ": " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Allaitement records and pre-check the corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateAllaitement.php",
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
								            console.log("Error retrieving Allaitement selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName5Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:35%;float:left;">
							    <summary>Etat vaccinal à jour </summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col" colspan="2">
							                <input type="checkbox" id="pcm371" name="pcmi371" value="371" 
							                       onchange="toggleEtatVaccinalCheckbox(371, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm371"> BCG</label><br>
							                <input type="checkbox" id="pcm372" name="pcmi372" value="372" 
							                       onchange="toggleEtatVaccinalCheckbox(372, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm372"> Polio 0 </label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm373" name="pcmi373" value="373" 
							                       onchange="toggleEtatVaccinalCheckbox(373, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm373"> Vaccination pas à jour</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Etat Vaccinal checkboxes via API.
								function toggleEtatVaccinalCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateEtatVaccinal.php",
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
								            console.log("Etat Vaccinal indicator " + indicatorId + " update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Etat Vaccinal indicator " + indicatorId + ": " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Etat Vaccinal records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateEtatVaccinal.php",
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
								            console.log("Error retrieving Etat Vaccinal selections: " + errorThrown);
								        }
								    });
								});
							</script>
							<details style="width:32%;float:left;">
								<summary>Autres problèmes</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<?php yellow_input_box($date, $code, 374); ?>

									</tr>
									<tr bgcolor="#FEFEFE">

									</tr>
								</table>
							</details>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName6Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:35%;float:left;">
							    <summary>Conseils à la mère ou tuteur</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col" rowspan="2">
							                <input type="checkbox" id="pcm375" name="pcmi375" value="375"
							                       onchange="toggleConseilsCheckbox(375, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm375"> Allaitement</label><br>
							                <input type="checkbox" id="pcm376" name="pcmi376" value="376"
							                       onchange="toggleConseilsCheckbox(376, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm376"> Garde le nouveau-é à</label><br>
							                <input type="checkbox" id="pcm377" name="pcmi377" value="377"
							                       onchange="toggleConseilsCheckbox(377, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm377"> Espacement des naissances </label><br>
							                <input type="checkbox" id="pcm378" name="pcmi378" value="378"
							                       onchange="toggleConseilsCheckbox(378, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm378"> Soins du nouveau-né à domicile</label><br>
							                <input type="checkbox" id="pcm379" name="pcmi379" value="379"
							                       onchange="toggleConseilsCheckbox(379, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm379"> Quand revenir</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Conseils à la mère ou tuteur checkboxes via API.
								function toggleConseilsCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateConseils.php",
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
								            console.log("Conseils checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Conseils checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Conseils records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateConseils.php",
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
								            console.log("Error retrieving Conseils selections: " + errorThrown);
								        }
								    });
								});
							</script>
							<details style="width:35%;float:left;">
							    <summary>Quand revenir immédiatement</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col" rowspan="2">
							                <input type="checkbox" id="pcm380" name="pcmi380" value="380"
							                       onchange="toggleQuandRevenirCheckbox(380, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm380"> S'alimente difficilement </label><br>
							                <input type="checkbox" id="pcm381" name="pcmi381" value="381"
							                       onchange="toggleQuandRevenirCheckbox(381, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm381"> Devient plus malade</label><br>
							                <input type="checkbox" id="pcm382" name="pcmi382" value="382"
							                       onchange="toggleQuandRevenirCheckbox(382, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm382"> Dèveloppe de la fièvre</label><br>
							                <input type="checkbox" id="pcm383" name="pcmi383" value="383"
							                       onchange="toggleQuandRevenirCheckbox(383, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm383"> Respire rapidement</label><br>
							                <input type="checkbox" id="pcm384" name="pcmi384" value="384"
							                       onchange="toggleQuandRevenirCheckbox(384, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm384"> Respire Léthargique</label><br>
							                <input type="checkbox" id="pcm385" name="pcmi385" value="385"
							                       onchange="toggleQuandRevenirCheckbox(385, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm385"> Respiration difficile</label><br>
							                <input type="checkbox" id="pcm386" name="pcmi386" value="386"
							                       onchange="toggleQuandRevenirCheckbox(386, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm386"> L'abdomen semble froid</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Quand Revenir checkbox via API.
								function toggleQuandRevenirCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateQuandRevenir.php",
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
								            console.log("Quand revenir checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Quand revenir checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Quand Revenir records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateQuandRevenir.php",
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
								            console.log("Error retrieving Quand revenir selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
					</DIV>
					<DIV class="col-md-11" ID="GroupName7Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
						<section class="questions">
							<details style="width:27%;float:left;">
								<summary>Référé à</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<?= yellow_input_box($date, $code, 387); ?>
								</table>
							</details>
							<details style="width:30%;float:left;">
								<summary>Rendez-vous de suivi (date)</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<?= yellow_input_box($date, $code, 388); ?>
									</tr>
									<tr bgcolor="#FEFEFE">

									</tr>
								</table>
							</details>
							<details style="width:40%;float:left;">
							    <summary>Fait le (date): <?= yellow_check_box($date, $code, 389, ''); ?> resultats</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col" rowspan="2">
							                <input type="checkbox" id="pcm390" name="pcmi390" value="390"
							                       onchange="toggleFaitLeCheckbox(390, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm390"> Amélioré</label><br>
							                <input type="checkbox" id="pcm391" name="pcmi391" value="391"
							                       onchange="toggleFaitLeCheckbox(391, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm391"> Détélioré</label><br>
							                <input type="checkbox" id="pcm392" name="pcmi392" value="392"
							                       onchange="toggleFaitLeCheckbox(392, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm392"> Stationaire </label><br>
							                <input type="checkbox" id="pcm393" name="pcmi393" value="393"
							                       onchange="toggleFaitLeCheckbox(393, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm393"> Non documenté</label><br>
							                <input type="checkbox" id="pcm394" name="pcmi394" value="394"
							                       onchange="toggleFaitLeCheckbox(394, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm394"> Décédé</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Fait le (date) checkboxes via API.
								function toggleFaitLeCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateFaitLeDate.php",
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
								            console.log("Fait le checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Fait le checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Fait le (date) records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateFaitLeDate.php",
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
								            console.log("Error retrieving Fait le selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
					</DIV>
					<IFRAME ID="GroupName10Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px;" onmouseover="autoRefresh(<?php echo $service; ?>)" src="../consultation/tabs-new-suggest.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></IFRAME>

					<IFRAME ID="GroupName8Div" STYLE="display:block;background-color:#FFF; top: 9%; width: 98%; height: 642px;" onmouseover="autoRefresh(<?php echo $service; ?>)" src="../consultation/tabs-new-consult.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></IFRAME>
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
					<DIV class="col-md-11" ID="GroupName9Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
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
	</script>
	</body>

	</html>
	<!-- here -->
	<script>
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
