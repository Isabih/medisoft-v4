<?php
include('../link.php');
include '../encounters/hie_credential.php';
include 'history_popup.php';
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
	header("Location: ../login.php");
	exit;
}
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
	$session_life = time() - $_SESSION['timeout'];
	if ($session_life > $idletime) {
		header("Location: ../logout.php");
	}
}
$_SESSION['timeout'] = time();
/////////////////////
if ($_SESSION['nurse'] == 'nurse' || $_SESSION['phar'] == 'pharmacist' || $_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') {
	$service = $_GET['service'];
	switch ($service) {
		case "1":
			$service1 = 'OPD ADULTS';
			break;
		case "2":
			$service1 = 'CPN';
			break;
		case "3":
			$service1 = 'IPD';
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
		case "13":
			$service1 = 'EMERGENCY';
			break;
		case "14":
			$service1 = 'ECHOGRAPHY';
			break;
		case "15":
			$service1 = 'PHYSIOTHERAPY';
			break;
		default:
		//echo "No Insurance";
	}
	if (isset($_POST["noted"])) {
		// Retrieve data from the form
		$client_id = mysqli_real_escape_string($link, $_POST['client_id']); // Sanitize input
		$doctor_id = mysqli_real_escape_string($link, $_POST['doctor_id']);
		$note = mysqli_real_escape_string($link, $_POST['note']);
		$date_note = mysqli_real_escape_string($link, $_POST['date']);
		$sql = "INSERT INTO doctors_notes (client_id, doctor_id, note, date) VALUES ('$client_id', '$doctor_id', '$note', '$date_note')";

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
<!DOCTYPE html
	PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<script src="../auto/jquery.min.js"></script>
	<script src="../auto/bootstrap.min.js"></script>
	<link href="../css.css" rel="stylesheet" type="text/css" media="screen" />
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<meta http-equiv="refresh" content="">
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<script type="text/javascript" src="../highslide/highslide-with-html.js"></script>
	<link rel="stylesheet" type="text/css" href="../highslide/highslide.css" />
	<!-- <link href="../dist/css/select2.min.css" rel="stylesheet" />
	<script src="../dist/js/select2.min.js"></script> -->
	<link href="../dist/css/style.min.css" rel="stylesheet">
	<link href="../accordion.css" rel="stylesheet" type="text/css" media="screen" />
	<title> .::CONSULTATION::. </title>
	<script type="text/javascript">
		hs.graphicsDir = 'highslide/graphics/';
		hs.outlineType = 'rounded-white';
		hs.wrapperClassName = 'draggable-header';
		// $(document).ready(function() {
		// 	$('.js-example-basic-single').select2();
		// });
	</script>
	<style>
		.iframe-container {
			display: none;
			background-color: #FFF;
			position: absolute;
			top: 9%;
			width: 98%;
			height: 642px;
		}

		.custom-container {
			display: inline-block;
			background-color: #ffc107;
			border: 1px solid #a21c1c;
			border-radius: 10px;

		}

		.custom-container label {
			height: 25%;
			margin-left: 5px;
			font-size: 4px;
			font-family: Arial, sans-serif;
			cursor: pointer;
		}
	</style>
	<link rel="stylesheet" href="opd.css">
	<script src="../js/jquery.js"></script>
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

		function getVote1(int, id, date, insu) {
			if (window.XMLHttpRequest) {
				// code for IE7+, Firefox, Chrome, Opera, Safari
				xmlhttp = new XMLHttpRequest();
			} else { // code for IE6, IE5
				xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
			}
			xmlhttp.onreadystatechange = function () {
				if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
					document.getElementById("poll1").innerHTML = xmlhttp.responseText;
				}
			}
			xmlhttp.open("GET", "find_diag.php?product=" + int + "&id=" + id + "&date=" + date + "&insu=" + insu, true);
			xmlhttp.send();
		}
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
					console.log(data);
				},
				error: function (jXHR, textStatus, errorThrown) {
					alert(errorThrown);
				}
			}); // AJAX Get Jquery statment   
		}

		function run(service, id, date) {
			window.location = "consultation.php?service=" + service + "&code=" + id + "&date=" + date;
		}

		// New JavaScript function to update the zone selection
		function updateZoneSelection(selectedValue, date, client, service) {
		    // The "selectedValue" is one of 39, 40, or 41 indicating which option was selected.
		    // Using AJAX we send the new selection to the server.
		    $.ajax({
		        url: "pcmdata_old.php", // Server-side handler
		        type: "GET",
		        // Pass the selected indicator id (value), the date, client, service,
		        // and add a group parameter to indicate this is the zone group update.
		        data: "value=" + selectedValue + 
		              "&date=" + date + 
		              "&group=zone" + 
		              "&client=" + client + 
		              "&service=" + service + 
		              "&type=radio", 
		        success: function(data) {
		            console.log("Server response: " + data);
		        },
		        error: function(jXHR, textStatus, errorThrown) {
		            alert("Error: " + errorThrown);
		        }
		    });
		}

		function updateNACSelection(selectedValue, date, client, service) {
		    // selectedValue is 2 for NC or 3 for AC.
		    // We send an AJAX request with a "group" parameter set to "nac" so the server can handle it appropriately.
		    $.ajax({
		        url: "pcmdata_old.php", // Backend handler
		        type: "GET",
		        data: "value=" + selectedValue +
		              "&date=" + date +
		              "&group=nac" +
		              "&client=" + client +
		              "&service=" + service +
		              "&type=radio",
		        success: function(data) {
		            console.log("Server response: " + data);
		        },
		        error: function(jXHR, textStatus, errorThrown) {
		            alert("Error: " + errorThrown);
		        }
		    });
		}

		// New JavaScript function to update TB screening selection
		function updateTBSelection(selectedValue, date, client, service) {
		    // selectedValue: 26 (Y) or 27 (N)
		    $.ajax({
		        url: "pcmdata_old.php", // Server-side handler
		        type: "GET",
		        data: "value=" + selectedValue +
		              "&date=" + date +
		              "&group=tb" +  // Group flag for TB screening
		              "&client=" + client +
		              "&service=" + service +
		              "&type=radio",
		        success: function(data) {
		            console.log("Server response: " + data);
		        },
		        error: function(jXHR, textStatus, errorThrown) {
		            alert("Error: " + errorThrown);
		        }
		    });
		}


		function checkthis(type, date, value, name, client, comment, service) {
			if (type == 'text' || type == 'textarea' || type == 'date' || type == 'select-one') {
				$.ajax({
					url: "pcmdata_old.php",
					type: "GET",
					data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&service=" +
						service + "&type=" + type + "&comment=" + comment,
					success: function (data) {
						console.log(data);
					},
					error: function (jXHR, textStatus, errorThrown) {
						alert(errorThrown);
					}
				});
			} else {
				var y = document.getElementById('pcm' + value).type;
				if (y == 'checkbox') {
					var x = document.getElementById('pcm' + value).checked;
					if (x) {
						$.ajax({
							url: "pcmdata_old.php",
							type: "GET",
							data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client +
								"&service=" + service + "&type=" + y + "&comment=" + comment + "&action=" + x,
							success: function (data) {
								console.log(data);
							},
							error: function (jXHR, textStatus, errorThrown) {
								alert(errorThrown);
							}
						});
					}

					if (!x) {
						$.ajax({
							url: "pcmdata_old.php",
							type: "GET",
							data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client +
								"&service=" + service + "&type=" + y + "&comment=" + comment + "&action=" + x,
							success: function (data) {
								console.log(data);
							},
							error: function (jXHR, textStatus, errorThrown) {
								alert(errorThrown);
							}
						});
					}
				}

				if (y == 'radio') {
					var x = document.getElementById('pcm' + value).checked;
					if (x) {
						$.ajax({
							url: "pcmdata_old.php",
							type: "GET",
							data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client +
								"&service=" + service + "&type=" + y + "&comment=" + comment + "&action=" + x,
							success: function (data) {
								console.log(data);
							},
							error: function (jXHR, textStatus, errorThrown) {
								alert(errorThrown);
							}
						});
					}

					if (!x) {
						$.ajax({
							url: "pcmdata_old.php",
							type: "GET",
							data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client +
								"&service=" + service + "&type=" + y + "&comment=" + comment + "&action=" + x,
							success: function (data) {
								console.log(data);
							},
							error: function (jXHR, textStatus, errorThrown) {
								alert(errorThrown);
							}
						});
					}
				}
			}
		}
	</script>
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

	function plaintes($date, $code, $ind_id, $service)
	{
		include('../link.php');

		echo ' <textarea style="position:relative;top:10px;width;100px;" col="20" rows="1" id="pcm' . $ind_id . '" name="' . $ind_id . '" value="' . $ind_id . '" placeholder="Plaintes....." onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',true,' . $service . ')">';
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
</head>

<body>
	<img src="../img/31.jpg" id="bg" alt="">
	<?php
	include('../menu/menu.php');
	include('php/manage_identification.php');
	echo 'where are we ?';

	?>
	<div class="form-group row" style="width: 98%; margin-top:5px;">
		<div class="col-md-12" style="top:3%;background-color:#EFEFEF;border:1px solid #000;left:1%">
			<div class="form-group row" style="margin:5px; box-shadow:#999 0px 0px 0px 0px; width:100%;">
				<!---------------------------umwirondoro--------------------------------->
				<div class="card-header" style="width:97%;background-color:#6be3e9;box-shadow:#999 0px 2px 2px 0px;">
					<?php

					if (isset($_GET['code']) || isset($_POST['code'])) {

						$code = $_GET['code'] or $code = $_POST['code'];
						$date_opd = $_GET['date'] or $date_opd = $_POST['date'];
						$period = date("F-Y", strtotime($date_opd));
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
							$nida = $rowlast['nida'];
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

							client_identity($code, $date_opd);
							// echo '<b>&nbsp;<font size="4">' . ucfirst($rowlast['beneficiary']) . '&nbsp;&nbsp;---></b>[' . strtoupper($rowlast['insurance']) . ']';
					
							break;
						}

						if (empty($id)) {
							header("Location: ../home.php");
							exit;
						}

						$time = date('Y-m-d H:i:s');
					}
					?>
					<label>
					    Zone:
					    <input type="radio" name="zone_selection" id="pcm39" 
					           onclick="updateZoneSelection(39, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />

					    HZ:
					    <input type="radio" name="zone_selection" id="pcm40" 
					           onclick="updateZoneSelection(40, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />

					    HD:
					    <input type="radio" name="zone_selection" id="pcm41" 
						           onclick="updateZoneSelection(41, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />

						<script>
						// Function to update zone selection via API.
						function updateZoneSelection(selectedValue, date, client, service) {
						    $.ajax({
						        url: "http://localhost/RHIE-medisoft/APIs/opd/updateZoneSelection.php",
						        type: "GET",
						        data: "value=" + selectedValue +
						              "&date=" + date +
						              "&client=" + client +
						              "&service=" + service +
						              "&type=radio",
						        success: function(response) {
						            console.log("Zone selection updated: " + response.message);
						        },
						        error: function(jXHR, textStatus, errorThrown) {
						            alert("Error updating zone selection: " + errorThrown);
						        }
						    });
						}

						// On page load, retrieve the existing zone selection and pre-check the radio button.
						$(document).ready(function(){
						    $.ajax({
						        url: "http://localhost/RHIE-medisoft/APIs/opd/updateZoneSelection.php",
						        type: "GET",
						        data: "action=get" +
						              "&date=" + "<?= $date_opd ?>" +
						              "&client=" + "<?= $code ?>" +
						              "&service=" + "<?= $service ?>",
						        success: function(response) {
						            if(response.status === 'success' && response.selected !== null) {
						                $("input[name='zone_selection'][id='pcm" + response.selected + "']").prop("checked", true);
						            }
						        },
						        error: function(jXHR, textStatus, errorThrown) {
						            console.log("Error retrieving zone selection: " + errorThrown);
						        }
						    });
						});
						</script>
						,&nbsp;&nbsp;
						Poids:
						<?= input_box(7, $code, $date_opd, 45, $service); ?>, &nbsp;&nbsp;
					    NC:
					    <input type="radio" name="nac_selection" id="pcm2" 
					           onclick="updateNACSelection(2, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />

					    AC:
					    <input type="radio" name="nac_selection" id="pcm3" 
						           onclick="updateNACSelection(3, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />

						<script>
						// Function to update NAC selection via API.
						function updateNACSelection(selectedValue, date, client, service) {
						    $.ajax({
						        url: "http://localhost/RHIE-medisoft/APIs/opd/updateNACSelection.php",
						        type: "GET",
						        data: "value=" + selectedValue +
						              "&date=" + date +
						              "&client=" + client +
						              "&service=" + service +
						              "&type=radio",
						        success: function(response) {
						            console.log("NAC selection updated: " + response.message);
						        },
						        error: function(jXHR, textStatus, errorThrown) {
						            alert("Error updating NAC selection: " + errorThrown);
						        }
						    });
						}

						// On page load, retrieve the existing NAC selection and pre-check the radio button.
						$(document).ready(function(){
						    $.ajax({
						        url: "http://localhost/RHIE-medisoft/APIs/opd/updateNACSelection.php",
						        type: "GET",
						        data: "action=get" +
						              "&date=" + "<?= $date_opd ?>" +
						              "&client=" + "<?= $code ?>" +
						              "&service=" + "<?= $service ?>",
						        success: function(response) {
						            if(response.status === 'success' && response.selected !== null) {
						                $("input[name='nac_selection'][id='pcm" + response.selected + "']").prop("checked", true);
						            }
						        },
						        error: function(jXHR, textStatus, errorThrown) {
						            console.log("Error retrieving NAC selection: " + errorThrown);
						        }
						    });
						});
						</script>

						,&nbsp;&nbsp;
						Taille:
						<?= input_box(8, $code, $date_opd, 45, $service); ?>,
						Temperature:
						<?= input_box(37, $code, $date_opd, 45, $service); ?> &deg;C,
						Tension:
						<?= input_box_depistage(45, $code, $date_opd, 45, $service); //input_box(403, $code, $date_opd, 45, $service); 
						?>&nbsp;,
						Oxygen:
						<?= input_box(38, $code, $date_opd, 45, $service); ?>&nbsp;,
						Transferée par CHW:
						Oui
						<?= check_box(1, '', $code, $date_opd, $service); ?>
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
						$nida = $rowlast['nida'];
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

											// $code = htmlspecialchars($_GET['code']);
										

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
														value="<?= htmlspecialchars($date_opd12); ?>">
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
									if (isset($code) && isset($date_opd12)) {
										$i = 0;
										$sql = "SELECT id, note, date FROM doctors_notes WHERE client_id = '$code'";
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
														<input type="hidden" name="date" value="' . $date_opd12 . '">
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
					<!--------->
					<?php
					if (isset($code)) {
						$zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$code' AND orders.date='$date_opd' LIMIT 1";
						$retvalid = mysqli_query($link, $zid);
						if (!$retvalid) {
							die('Error: ' . mysqli_error($link));
						}
						while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
							$checked = $rowid['checked'];
							if ($checked == 0) {
								?>
					<a style="color:green; float:right;"
						href="../orderdelete-co.php?id=<?= $id; ?>&date=<?= $date_opd; ?>"
						onmouseover="getVote(this.value,<?= $id; ?>,<?= date('Ymd', strtotime($date_opd)); ?>,<?= $service; ?>)"
						onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
						<img src="../img/edit1.png" width="20" height="20" /><strong>Edit</strong>
					</a>
					<?php }
						}
					}
					?>
					<!--------->
					<div id="poll-no-need"></div>
					<?php if (!empty($code)) { ?>
					<div style="width:85% !important;">
						<?= plaintes($date_opd, $code, 9, $service); ?>
					</div>
					<?php } ?>
				</div>
				<!---------------------------umwirondoro--------------------------------->
			</div>
			<!---------------------------CONSULTATION-------------------------------->



			<div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:25%;float:left;"><br>
				<div class="card-header text-center text-white">
					<!-- Button -->
					<!-- <form action="" method="post"> -->
						<button id="rhiHistoryBtn" class="btn btn-info btn-lg"
							style="width: 80%; box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1); border-radius: 8px;"
							onclick="openPopup()">
							<i class="fas fa-eye"></i> Patient History (RHIE)
						</button>
					<!-- </form> -->
				</div>
				<!-- Button to Open the External Encounter Modal -->
				<button class="btn btn-warning mt-3" onclick="openExternalPopup()">
					<i class="fas fa-search"></i> External Patient Encounter
				</button>

				<!-- header section -->
				<div class="row">

					<div class="col-md-6 mx-2">
						<?php
						require "../php/header.php";
						if ($service == 1)
							createHeader('OPD');
						if ($service == 3)
							createHeader('OPHTALMOLOGY');
						if ($service == 9)
							createHeader('DENTISTRY');
						if ($service == 10)
							createHeader('NCDs');
						if ($service == 11)
							createHeader('MENTAL HEALTH');
						if ($service == 12)
							createHeader('BABYL');
						if ($service == 13)
							createHeader('EMERGENCY');
						if ($service == 14)
							createHeader('ECHOGRAPHY');
						if ($service == 15)
							createHeader('PHYSIOTHERAPY');

						// echo'<div class="d-flex mt-2">';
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
						// echo $upid;
						?>

						<span class="p-3 bg-info text-white" style="border-radius: 14px;">
							was here in <font size=+1 color=salmon><?= $dayts ?></font> days
						</span><br>
					</div>
					<!-- <div class="custom-container "> -->
					<!-- <button onclick="showIframe('GroupName9Div')">Show Suggest</button>
					<button onclick="showIframe('GroupName7Div')">Show Consult</button> -->
					<!-- <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName9"
							onclick="showIframe('GroupName9Div')" />
						<label for="GroupName9">
							<font size=+1 color=black>Second Diag</font>
						</label>
					</div> -->
				</div>
				<!-- header section end -->
				<div class="col-md-11"
					style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;">
					<br>
					<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName1"
						ONCLICK="ShowRadioButtonDiv('GroupName', 12)" />
					<label for="GroupName1">Dépistage TB, TB Screening </label>
				</div>
				<div class="col-md-11"
					style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;">
					<br>
					<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName2"
						ONCLICK="ShowRadioButtonDiv('GroupName', 12)" />
					<label for="GroupName2">Dépistage VIH /HIV Screening </label>
				</div>
				<div class="col-md-11"
					style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;">
					<br>
					<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName3"
						ONCLICK="ShowRadioButtonDiv('GroupName', 12)" />
					<label for="GroupName3">Dépistage OEIL /EYE Screening </label>
				</div>
				<div class="col-md-11"
					style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;">
					<br>
					<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName4"
						ONCLICK="ShowRadioButtonDiv('GroupName', 12)" />
					<label for="GroupName4">Dépistage IST,IST SCREENING</label>
				</div>
				<div class="col-md-11"
					style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;">
					<br>
					<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName5"
						ONCLICK="ShowRadioButtonDiv('GroupName', 12)" />
					<label for="GroupName5">Depistage NCDs/Screening NCDs</label>
				</div>
				<div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;">
				    <br>
				    History of fever within 48 hours <br>
				    O = Oui 
				    <input type="radio" name="fever_history" id="pcm35" 
				           onclick="updateFeverHistorySelection(35, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
				    N = Non 
				    <input type="radio" name="fever_history" id="pcm36" 
				           onclick="updateFeverHistorySelection(36, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
				</div>

				<script>
				// Function to update fever history selection via API.
				function updateFeverHistorySelection(selectedValue, date, client, service) {
				    $.ajax({
				        url: "http://localhost/RHIE-medisoft/APIs/opd/updateFeverHistorySelection.php",
				        type: "GET",
				        data: {
				            value: selectedValue,
				            date: date,
				            client: client,
				            service: service,
				            type: "radio"
				        },
				        success: function(response) {
				            console.log("Fever history updated: " + response.message);
				        },
				        error: function(jXHR, textStatus, errorThrown) {
				            alert("Error updating fever history: " + errorThrown);
				        }
				    });
				}

				// On page load, retrieve the existing fever history selection and pre-check the corresponding radio button.
				$(document).ready(function(){
				    $.ajax({
				        url: "http://localhost/RHIE-medisoft/APIs/opd/updateFeverHistorySelection.php",
				        type: "GET",
				        data: {
				            action: "get",
				            date: "<?= $date_opd ?>",
				            client: "<?= $code ?>",
				            service: "<?= $service ?>"
				        },
				        success: function(response) {
				            if(response.status === 'success' && response.selected !== null) {
				                $("input[name='fever_history'][id='pcm" + response.selected + "']").prop("checked", true);
				            }
				        },
				        error: function(jXHR, textStatus, errorThrown) {
				            console.log("Error retrieving fever history selection: " + errorThrown);
				        }
				    });
				});
				</script>
				<div class="col-md-11"
					style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;">
					<br>
					<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName6"
						ONCLICK="ShowRadioButtonDiv('GroupName', 12)" />
					<label for="GroupName6">Statut d'enregistrement,Etat Gravidique <br>
						Resultat Ex Parasitologique (TDR ou GE)
					</label>
				</div>

				<div class="col-md-11"
				     style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;">
				    <br>
				    <label>Résultats outcome [
				        A <input type="radio" name="outcome_selection" id="pcm21" 
				                onclick="updateOutcomeSelection(21, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
				        H <input type="radio" name="outcome_selection" id="pcm22" 
				                onclick="updateOutcomeSelection(22, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
				        R <input type="radio" name="outcome_selection" id="pcm23" 
				                onclick="updateOutcomeSelection(23, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
				        C <input type="radio" name="outcome_selection" id="pcm24" 
				                onclick="updateOutcomeSelection(24, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
				        D <input type="radio" name="outcome_selection" id="pcm25" 
				                onclick="updateOutcomeSelection(25, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
				    ]
				    </label>
				</div>

				<script>
				// Function to update outcome selection via API.
				function updateOutcomeSelection(selectedValue, date, client, service) {
				    $.ajax({
				        url: "http://localhost/RHIE-medisoft/APIs/opd/updateOutcomeSelection.php",
				        type: "GET",
				        data: "value=" + selectedValue +
				              "&date=" + date +
				              "&client=" + client +
				              "&service=" + service +
				              "&type=radio",
				        success: function(response) {
				            console.log("Outcome selection updated: " + response.message);
				        },
				        error: function(jXHR, textStatus, errorThrown) {
				            alert("Error updating outcome selection: " + errorThrown);
				        }
				    });
				}

				// On page load, retrieve the existing outcome selection and pre-check the corresponding radio button.
				$(document).ready(function(){
				    $.ajax({
				        url: "http://localhost/RHIE-medisoft/APIs/opd/updateOutcomeSelection.php",
				        type: "GET",
				        data: "action=get" +
				              "&date=" + "<?= $date_opd ?>" +
				              "&client=" + "<?= $code ?>" +
				              "&service=" + "<?= $service ?>",
				        success: function(response) {
				            if(response.status === 'success' && response.selected !== null) {
				                $("input[name='outcome_selection'][id='pcm" + response.selected + "']").prop("checked", true);
				            }
				        },
				        error: function(jXHR, textStatus, errorThrown) {
				            console.log("Error retrieving outcome selection: " + errorThrown);
				        }
				    });
				});
				</script>
				<div class="col-md-11"
					style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;">
					<br>
					<INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName7"
						ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
					<label for="GroupName7">Autre</label>
				</div>
				<div class="col-md-11"
					style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;">
					<br>
					<?php

					echo
						'<td>
				  <a href="../new.php?client=' . $code . '" target="_blank">
				  <span class="badge badge-success" style="height:15px;padding:5%; width:50%; display:inline-block; font-size: 15px;">Historique</span>
				  </a>
				  </td>';
					?>
				</div>
				<br>
			</div>
			<?php include 'sections/history_popup.php'?>
			<div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:70%;left:2%; ">
				<DIV class="col-md-11" ID="GroupName1Div"
					STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
					<section class="questions">
						<details style="width:40%;float:left;">
							<summary>
							    Dépistage TB, TB Screening <br>
							    Y = Presumptive TB
							    <!-- Radio button for Y selection (indicator id 26) -->
							    <input type="radio" name="tb_selection" id="pcm26" 
							           onclick="updateTBSelection(26, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    N = not presumptive
							    <!-- Radio button for N selection (indicator id 27) -->
							    <input type="radio" name="tb_selection" id="pcm27" 
							           onclick="updateTBSelection(27, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							</summary>

							<script>
							// Function to update TB screening selection via API.
							function updateTBSelection(selectedValue, date, client, service) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateTBSelection.php",
							        type: "GET",
							        data: "value=" + selectedValue +
							              "&date=" + date +
							              "&client=" + client +
							              "&service=" + service +
							              "&type=radio",
							        success: function(response) {
							            console.log("TB screening updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating TB screening: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the existing TB screening selection and pre-check the radio button.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateTBSelection.php",
							        type: "GET",
							        data: "action=get" +
							              "&date=" + "<?= $date_opd ?>" +
							              "&client=" + "<?= $code ?>" +
							              "&service=" + "<?= $service ?>",
							        success: function(response) {
							            if(response.status === 'success' && response.selected !== null) {
							                $("input[name='tb_selection'][id='pcm" + response.selected + "']").prop("checked", true);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving TB screening selection: " + errorThrown);
							        }
							    });
							});
							</script>

						</details>
					</section>
					<br><br><br><?= $date_opd ?><br><br><br>
					<iframe
						style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;"
						src="../consultation/invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date_opd; ?>&period=<?= $period; ?>"></iframe>
				</DIV>
				<!-- end div1 -->
				<!-- div2 -->
				<DIV class="col-md-11" ID="GroupName2Div"
					STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
					<section class="questions">
						<details style="width:40%;float:left;">
							<summary>
							    Dépistage VIH /HIV Screening:<br>
							    <!-- Option for Positif (indicator id 28) -->
							    Positif
							    <input type="radio" name="hiv_selection" id="pcm28" 
							           onclick="updateHIVSelection(28, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							    <br>
							    <!-- Option for Négatif (indicator id 29) -->
							    Négatif
							    <input type="radio" name="hiv_selection" id="pcm29" 
							           onclick="updateHIVSelection(29, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							    <br>
							    <!-- Option for Pas fait (indicator id 30) -->
							    Pas fait
							    <input type="radio" name="hiv_selection" id="pcm30" 
							           onclick="updateHIVSelection(30, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							</summary>

							<script>
							// Function to update HIV selection via API.
							function updateHIVSelection(selectedValue, date, client, service) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateHIVSelection.php",
							        type: "GET",
							        data: "value=" + selectedValue +
							              "&date=" + date +
							              "&client=" + client +
							              "&service=" + service +
							              "&type=radio",
							        success: function(response) {
							            console.log("HIV selection updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating HIV selection: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the existing HIV screening selection and pre-check the radio button.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateHIVSelection.php",
							        type: "GET",
							        data: "action=get" +
							              "&date=" + "<?= $date_opd ?>" +
							              "&client=" + "<?= $code ?>" +
							              "&service=" + "<?= $service ?>",
							        success: function(response) {
							            if(response.status === 'success' && response.selected !== null) {
							                // Pre-check the radio button corresponding to the selected indicator.
							                $("input[name='hiv_selection'][id='pcm" + response.selected + "']").prop("checked", true);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving HIV selection: " + errorThrown);
							        }
							    });
							});
							</script>
						</details>
					</section>
					<br><br><br><br><br><br>
					<iframe
						style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;"
						src="../consultation/invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date_opd; ?>&period=<?= $period; ?>"></iframe>
				</DIV>
				<!-- end div2 -->
				<!-- div3 -->
				<DIV class="col-md-11" ID="GroupName3Div"
					STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
					<section class="questions">
						<details style="width:40%;float:left;">
							<summary>
							    Dépistage OEIL / EYE Screening:<br>
							    YES
							    <input type="radio" name="eye_selection" id="pcm42" 
							           onclick="updateEyeSelection(42, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    NO
							    <input type="radio" name="eye_selection" id="pcm43" 
							           onclick="updateEyeSelection(43, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Pas fait
							    <input type="radio" name="eye_selection" id="pcm44" 
							           onclick="updateEyeSelection(44, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							</summary>

							<script>
							// Function to update Eye screening selection via API.
							function updateEyeSelection(selectedValue, date, client, service) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateEyeSelection.php",
							        type: "GET",
							        data: "value=" + selectedValue +
							              "&date=" + date +
							              "&client=" + client +
							              "&service=" + service +
							              "&type=radio",
							        success: function(response) {
							            console.log("Eye screening updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Eye screening: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the existing Eye screening selection and pre-check the radio button.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateEyeSelection.php",
							        type: "GET",
							        data: "action=get" +
							              "&date=" + "<?= $date_opd ?>" +
							              "&client=" + "<?= $code ?>" +
							              "&service=" + "<?= $service ?>",
							        success: function(response) {
							            if(response.status === 'success' && response.selected !== null) {
							                $("input[name='eye_selection'][id='pcm" + response.selected + "']").prop("checked", true);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Eye screening selection: " + errorThrown);
							        }
							    });
							});
							</script>
						</details>
					</section>
					<br><br><br><br><br><br>
					<iframe
						style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;"
						src="../consultation/invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date_opd; ?>&period=<?= $period; ?>"></iframe>
				</DIV>
				<!-- end div3 -->
				<!-- div 4 -->

				<DIV class="col-md-11" ID="GroupName4Div"
					STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
					<section class="questions">
						<details style="width:40%;float:left;">
							<summary>
							    Dépistage IST :<br>
							    Positif (PRESISE IST &nbsp;
							    <input type="text" id="ist_comment" placeholder="Type IST details" style="width:140px;"
							           onblur="if(this.value.trim() != '') {
							                        $('#pcm13').prop('checked', true);
							                        updateISTSelection(13, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', this.value);
							                    }" />
							    <input type="radio" name="ist_selection" id="pcm13" 
							           onclick="updateISTSelection(13, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', $('#ist_comment').val())" />
							    )<br>
							    Négatif 
							    <input type="radio" name="ist_selection" id="pcm14" 
							           onclick="updateISTSelection(14, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Pas fait 
							    <input type="radio" name="ist_selection" id="pcm15" 
							           onclick="updateISTSelection(15, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Pas Applicable 
							    <input type="radio" name="ist_selection" id="pcm16" 
							           onclick="updateISTSelection(16, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							</summary>

							<script>
							// Function to update IST screening selection via API.
							function updateISTSelection(selectedValue, date, client, service, comment="") {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateISTSelection.php",
							        type: "GET",
							        data: {
							            value: selectedValue,
							            date: date,
							            client: client,
							            service: service,
							            comment: comment,
							            type: "radio"
							        },
							        success: function(response) {
							            console.log("IST screening updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating IST screening: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the existing IST screening selection and pre-check the radio button.
							// If indicator 13 is selected and a comment exists, populate the input box.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateISTSelection.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date_opd ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected !== null) {
							                $("input[name='ist_selection'][id='pcm" + response.selected + "']").prop("checked", true);
							                if(response.selected == 13 && response.comment) {
							                    $("#ist_comment").val(response.comment);
							                }
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving IST screening selection: " + errorThrown);
							        }
							    });
							});
							</script>
						</details>
						<details style="width:40%;float:left;">
							<summary>
							    Dépistage Nutrition :<br>
							    Positif
							    <input type="radio" name="nutrition_selection" id="pcm17" 
							           onclick="updateNutritionSelection(17, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Négatif
							    <input type="radio" name="nutrition_selection" id="pcm18" 
							           onclick="updateNutritionSelection(18, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Pas fait
							    <input type="radio" name="nutrition_selection" id="pcm19" 
							           onclick="updateNutritionSelection(19, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Pas Applicable
							    <input type="radio" name="nutrition_selection" id="pcm20" 
							           onclick="updateNutritionSelection(20, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							</summary>

							<script>
							// Function to update Nutrition screening selection via API.
							function updateNutritionSelection(selectedValue, date, client, service) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateNutritionSelection.php",
							        type: "GET",
							        data: {
							            value: selectedValue,
							            date: date,
							            client: client,
							            service: service,
							            type: "radio"
							        },
							        success: function(response) {
							            console.log("Nutrition screening updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Nutrition screening: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the existing Nutrition screening selection and pre-check the radio button.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateNutritionSelection.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date_opd ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected !== null) {
							                $("input[name='nutrition_selection'][id='pcm" + response.selected + "']").prop("checked", true);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Nutrition screening selection: " + errorThrown);
							        }
							    });
							});
							</script>
						</details>
					</section>
					<br><br><br><br><br><br>
					<iframe
						style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;"
						src="../consultation/invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date_opd; ?>&period=<?= $period; ?>"></iframe>
				</DIV>
				<!-- end div4 -->
				<!-- div5 -->
				<DIV class="col-md-11" ID="GroupName5Div"
					STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
					<section class="questions">
						<details style="width:40%;float:left;">
							<summary>
							    Depistage NCDs/Screening NCDs:<br>
							    Positif (préciser NCD &nbsp;
							    <input type="text" id="ncd_comment" placeholder="Type NCD details" style="width:140px;" 
							           onblur="if(this.value.trim()!=''){ 
							                        $('#pcm31').prop('checked', true); 
							                        updateNCDsSelection(31, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', this.value);
							                    }" />
							    <input type="radio" name="ncd_selection" id="pcm31" 
							           onclick="updateNCDsSelection(31, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', $('#ncd_comment').val())" />
							    )<br>
							    Négatif
							    <input type="radio" name="ncd_selection" id="pcm32" 
							           onclick="updateNCDsSelection(32, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Pas fait
							    <input type="radio" name="ncd_selection" id="pcm33" 
							           onclick="updateNCDsSelection(33, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Pas Applicable
							    <input type="radio" name="ncd_selection" id="pcm34" 
							           onclick="updateNCDsSelection(34, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							</summary>

							<script>
							// Function to update NCDs screening selection via API.
							function updateNCDsSelection(selectedValue, date, client, service, comment="") {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateNCDsSelection.php",
							        type: "GET",
							        data: {
							            value: selectedValue,
							            date: date,
							            client: client,
							            service: service,
							            comment: comment,
							            type: "radio"
							        },
							        success: function(response) {
							            console.log("NCDs selection updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating NCDs selection: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the existing NCDs screening selection and pre-check the radio button,
							// and if the selection is 31, fill the input box with the stored comment.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateNCDsSelection.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date_opd ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected !== null) {
							                $("input[name='ncd_selection'][id='pcm" + response.selected + "']").prop("checked", true);
							                if(response.selected == 31 && response.comment) {
							                    $("#ncd_comment").val(response.comment);
							                }
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving NCDs selection: " + errorThrown);
							        }
							    });
							});
							</script>
						</details>
					</section>
					<br><br><br><br><br><br>
					<iframe
						style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;"
						src="../consultation/invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date_opd; ?>&period=<?= $period; ?>"></iframe>
				</DIV>
				<!-- end div 5 -->
				<!-- div6 -->
				<DIV class="col-md-11" ID="GroupName6Div"
					STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
					<section class="questions">
						<details style="width:26%;float:left;">
							<summary>
							    Statut d'enregistrement:<br>
							    Referée
							    <input type="radio" name="status_selection" id="pcm4" 
							           onclick="updateStatusEnregistrement(4, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Patient habituel
							    <input type="radio" name="status_selection" id="pcm5" 
							           onclick="updateStatusEnregistrement(5, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Contre référe
							    <input type="radio" name="status_selection" id="pcm6" 
							           onclick="updateStatusEnregistrement(6, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							</summary>

							<script>
							// Function to update registration status via API.
							function updateStatusEnregistrement(selectedValue, date, client, service) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateStatusEnregistrement.php",
							        type: "GET",
							        data: {
							            value: selectedValue,
							            date: date,
							            client: client,
							            service: service,
							            type: "radio"
							        },
							        success: function(response) {
							            console.log("Registration status updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating registration status: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the existing registration status and pre-check the radio button.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateStatusEnregistrement.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date_opd ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected !== null) {
							                $("input[name='status_selection'][id='pcm" + response.selected + "']").prop("checked", true);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving registration status: " + errorThrown);
							        }
							    });
							});
							</script>
						</details>
						<details style="width:24%;float:left;">
							<summary>
							    Etat Gravidique:<br>
							    Enceinte
							    <input type="radio" name="gravidique_selection" id="pcm10" 
							           onclick="updateGravidiqueSelection(10, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Non Enceinte
							    <input type="radio" name="gravidique_selection" id="pcm11" 
							           onclick="updateGravidiqueSelection(11, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Non applicable
							    <input type="radio" name="gravidique_selection" id="pcm12" 
							           onclick="updateGravidiqueSelection(12, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							</summary>

							<script>
							// Function to update Gravidique selection via API.
							function updateGravidiqueSelection(selectedValue, date, client, service) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateGravidiqueSelection.php",
							        type: "GET",
							        data: "value=" + selectedValue +
							              "&date=" + date +
							              "&client=" + client +
							              "&service=" + service +
							              "&type=radio",
							        success: function(response) {
							            console.log("Gravidique selection updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Gravidique selection: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the existing Gravidique selection and pre-check the radio button.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateGravidiqueSelection.php",
							        type: "GET",
							        data: "action=get" +
							              "&date=" + "<?= $date_opd ?>" +
							              "&client=" + "<?= $code ?>" +
							              "&service=" + "<?= $service ?>",
							        success: function(response) {
							            if(response.status === 'success' && response.selected !== null) {
							                $("input[name='gravidique_selection'][id='pcm" + response.selected + "']").prop("checked", true);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Gravidique selection: " + errorThrown);
							        }
							    });
							});
							</script>
						</details>
						<details style="width:43%;float:left;">
							<summary>
							    Resultat Ex Parasitologique (TDR ou GE):<br>
							    Positif (with details &nbsp;
							    <input type="text" id="ex_paras_comment" placeholder="Type details" style="width:140px;"
							           onblur="if(this.value.trim() != '') {
							                        $('#pcm38').prop('checked', true);
							                        updateExParasitologiqueSelection(46, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', this.value);
							                    }" />
							    <input type="radio" name="ex_parasitologique" id="pcm46" 
							           onclick="updateExParasitologiqueSelection(46, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', $('#ex_paras_comment').val())" />
							    )<br>
							    Negatif 
							    <input type="radio" name="ex_parasitologique" id="pcm47" 
							           onclick="updateExParasitologiqueSelection(47, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
							    Non applicable 
							    <input type="radio" name="ex_parasitologique" id="pcm48" 
							           onclick="updateExParasitologiqueSelection(48, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
							</summary>

							<script>
							// Function to update Ex Parasitologique selection via API.
							function updateExParasitologiqueSelection(selectedValue, date, client, service, comment="") {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateExParasitologiqueSelection.php",
							        type: "GET",
							        data: {
							            value: selectedValue,
							            date: date,
							            client: client,
							            service: service,
							            comment: comment,
							            type: "radio"
							        },
							        success: function(response) {
							            console.log("Ex Parasitologique selection updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Ex Parasitologique selection: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the existing Ex Parasitologique selection and pre-check the radio button.
							// If indicator 38 is selected and a comment exists, populate the input box.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/opd/updateExParasitologiqueSelection.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date_opd ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected !== null) {
							                $("input[name='ex_parasitologique'][id='pcm" + response.selected + "']").prop("checked", true);
							                if(response.selected == 38 && response.comment) {
							                    $("#ex_paras_comment").val(response.comment);
							                }
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Ex Parasitologique selection: " + errorThrown);
							        }
							    });
							});
							</script>
						</details>
					</section>
					<br><br><br><br><br><br>
					<iframe
						style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;"
						src="../consultation/invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date_opd; ?>&period=<?= $period; ?>"></iframe>
				</DIV>
				<!-- end div6 -->
				<!-- div 7 -->
				<iframe id="GroupName7Div" class="iframe-container" style="display: block;"
					src="../consultation/tabs-new-consult.php?id=<?= $id; ?>&insu=<?= $insu; ?>&date=<?= $date_opd; ?>&categorie=<?= $categorie; ?>&service=<?= $service; ?>&uid=<?= $use_id; ?>">
				</iframe>
				<?php
				////////////////////////////////////////Voucher-numbering//////////////////////////////////////////////////   
				// if (!empty($date_opd)) {
				// 	$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date_opd' AND insured=1");
				// 	if (!$az) {
				// 		die('Could not Insert data: 8' . mysqli_error($link));
				// 	}
				// 	while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
				// 		$numb = $rowv['voucher_no'];
				// 	}
				
				// 	if ($insu == 'MUSA') {
				// 		// echo '<iframe style="position:absolute; border: 0px solid #F00; height: 0px; width: 0px; background-color: #FFF; top:292px; left:500px;" src="../numbering.php?id=' . $id . '&date=' . $date_opd . '&insu=' . $insu . '"></iframe>';
				// 	}
				// }
				////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
				?>
				<!-- end div7 -->
				<!-- div8 -->
				<DIV class="col-md-11" ID="GroupName8Div"
					STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
					<br>
					<?php
					if (isset($_GET['code']) || isset($_POST['code'])) {
						$code = $_GET['code'] or $code = $_POST['code'];
						$defper = "SELECT DISTINCT client_id, insurance, insurance_code, beneficiary FROM clients WHERE insurance_code='$code' OR client_id='$code' ";
						$retvalper = mysqli_query($link, $defper);
						if (!$retvalper) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
							$id = $defrowper['client_id'];
							echo '<b style="text-transform:uppercase;color:#000;"><center>' . $defrowper['beneficiary'] . ' - ' . $defrowper['insurance_code'] . ' - [' . $defrowper['insurance'] . '] - #' . $id . '</center></b>';
							echo '<hr>';
							echo '<center>
							<table width="98%" class="table table-striped table-hover table-sm table-bordered text-dark" cellspacing="0" cellpadding="0">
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
				<!-- end div 8 -->
				<!-- div9 -->

				<iframe id="GroupName9Div" class="iframe-container"
					src="../consultation/tabs-new-suggest.php?id=<?= $id; ?>&insu=<?= $insu; ?>&date=<?= $date_opd; ?>&categorie=<?= $categorie; ?>&service=<?= $service; ?>&uid=<?= $use_id; ?>">
				</iframe>
				<!-- end div 9 -->
				<!-- div 10 -->
				<DIV class="col-md-11" ID="GroupName10Div"
					STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
					<iframe src="../diagno.php?code=<?= $code; ?>&insu=<?= $insu; ?>&date=<?= $date_opd; ?>"
						style=" overflow:hidden; background-color:#FFF; left: 10px; top: 12%; width: 110%; height: 420px;"
						frameborder="0"></iframe>
					<br>
					<iframe
						style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 110%; height: 275px;"
						src="../invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date_opd; ?>&period=<?= $period; ?>"></iframe>
				</DIV>
				<!-- end div 10 -->
				<!-- div 11 -->
				<DIV class="col-md-11" ID="GroupName11Div"
					STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
					<section class="questions">
						<br>
						<br>
						<br>
						<br>
						<br>
						<br>
						suggestion <br>
						<br>
						<br>
						<br>
						<br>
						<br>
						<br>
						<br>
					</section>

				</DIV>
				<!-- end div 11 -->
			</div>
		</div>
	</div>
	</div>
	<script>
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
	</SCRIPT>
</body>

</html>

<script>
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

	function openNote() {
		document.getElementById("note").style.display = "block";
	}

	function closeNote() {
		document.getElementById("note").style.display = "none";
	}
	// function showIframe(id) {
	// 	var iframes = document.querySelectorAll('.iframe-container');
	// 	iframes.forEach(function (iframe) {
	// 		iframe.style.display = 'none'; // Hide all iframes
	// 	});
	// 	var iframeToShow = document.getElementById(id);
	// 	if (iframeToShow) {
	// 		iframeToShow.style.display = 'block'; // Show the selected iframe
	// 	}
	// 	if (iframeToShow == 'GroupName9Div') {
	// 		iframeToShow.contentWindow.location.reload();

	// 	}
	// }

	// function handleIframeClick(iframeToShow) {
	// 	if (iframeToShow.id === 'GroupName9Div') {
	// 		iframeToShow.contentWindow.location.reload();

	// 	}
	// }

	// window.onload = function () {
	// 	var params = new URLSearchParams(window.location.search);
	// 	var showIframe = params.get('showIframe');
	// 	var defaultIframe = 'GroupName7Div';

	// 	var iframes = document.querySelectorAll('.iframe-container');
	// 	iframes.forEach(function (iframe) {
	// 		iframe.style.display = 'none';
	// 	});

	// 	var iframeToShow = showIframe ? document.getElementById(showIframe) : document.getElementById(defaultIframe);
	// 	if (iframeToShow) {
	// 		iframeToShow.style.display = 'block';

	// 	}
	// };
</script>
<link rel="stylesheet" type="text/css" href="../auto/jquery-ui.min.css">
<link rel="stylesheet" type="text/css" href="../auto/bootstrap-tokenfield.min.css">
<script src="../auto/jquery-ui.min.js"></script>
<script src="../auto/bootstrap-tokenfield.js"></script>

<link rel="stylesheet" href="../css/all.min.css">