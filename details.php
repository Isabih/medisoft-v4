<?php
session_start();
$percentage = $_SESSION['percentage'];

if (!$_SESSION['valid_user']) {
	header("Location: login.php");
	exit;
}
include('lib/library.php');
include('link.php');

// require 'insurances/php/insert_upids.php';

// include('./kwivuza/php/test.php');
?>
<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
    <!--popup iframe settings -->
    <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
    <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <!-- Bootstrap CSS -->
    <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> -->

    <!-- Bootstrap JavaScript (required for modal) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script src="http://code.jquery.com/jquery-latest.min.js" type="text/javascript"></script>
    <script src="script.js"></script>
    <script>
    function getVote(int, id, date) {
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
        console.log('hello');
        // xmlhttp.open("GET","details/orderdelete.php?product="+int+"&id="+id+"&date="+date,true);
        xmlhttp.send();
    }
    </script>
    <title>.::DETAILS::.</title>
    <?php
	include("head.php");
	?>
    <?php
	////////////////////////
	$idletime = 900;
	if (isset($_SESSION['timeout'])) {
		$session_life = time() - $_SESSION['timeout'];
		if ($session_life > $idletime) {
			header("Location: logout.php");
		}
	}
	$_SESSION['timeout'] = time();
	/////////////////////
	if (!$_SESSION['name']) {
		header("Location: login.php");
		exit;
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
	// error_reporting(E_ERROR | E_PARSE);
	$loss = 0;
	if (isset($_POST['loss'])) {
		$loss = $_POST['loss'];
	}
	$status = "SELECT COUNT(total) AS bkp  FROM orders WHERE total=0 ";
	$retval_status = mysqli_query($link, $status);
	if (!$retval_status) {
		die('Could not get data: 1' . mysqli_error($link));
	}
	while ($rowstatus = mysqli_fetch_array($retval_status, MYSQLI_ASSOC)) {
		$bkp = $rowstatus['bkp'];
	}
	// if ($bkp>=30)
	// { include('bkp.php'); }

	$user = $_SESSION['user'];
	if (isset($_POST['nida']) && ($_POST['beneficiary'])) {
		$insurance = $_POST['insurance'];
		$date = $_POST['date'];
		$real_date = $_POST['date'];
		$district = $_POST['district'];
		$section = $_POST['section'];
		if (empty($_POST['section'])) {
			$section = $_POST['section2'];
		}

		$sector = $_POST['sector'];
		$cell = $_POST['cell'];
		$village = $_POST['village'];
		$nida = $_POST['nida'];
		$insurance_code1 = trim($_POST['insurance_code']);
		$num_affiliation = $_POST['num_affiliation'];
		$insurance_code = str_replace(' ', '', $insurance_code1);
		$categorie = $_POST['categorie']; //new 
		$famille = $_POST['famille']; //new       
		$beneficiary = $link->real_escape_string($_POST['beneficiary']);
		$ageday = $_POST['d'];
		$prison = $_POST['prisoner'];
		$disability = $_POST['disability'];
		$agemonth = $_POST['m'];
		$ageyear = $_POST['age'];
		$age = $ageyear . '-' . $agemonth . '-' . $ageday;
		$age = date('Y-m-d', strtotime($age));
		$gender = $_POST['sex'];
		$sex = ($gender == "MALE") ? "M" : "F";
		$serie = $_POST['serie'];
		$tel = $_POST['tel'];
		$adherent = $_POST['adherent'];
		$department_aff = $_POST['department_aff'];
		$police = $_POST['police'];
		$period = date("F-Y", strtotime($date));
		$user = $_SESSION['name'];
		$chef = $_POST['chef']; //new
		if ($insurance == 'MUSA') {
			$last = "SELECT * FROM patients WHERE beneficiary='$beneficiary' 
               AND insurance='$insurance' AND nida='$nida' AND sex='$sex'";
			$retval_last = mysqli_query($link, $last);
			if (!$retval_last) {
				die('Could not get data: 2' . mysqli_error($link));
			}
			if ($rowlast = mysqli_num_rows($retval_last) > 0) {
				$res = mysqli_fetch_assoc($retval_last);
				$idc = $res['patient_id'];
				$sexx = $res['sex'];
				if ($sexx == 'M') {
					$msg = 'Client already exist! His id is: ' . $idc;
				} else {
					$msg = 'Client already exist! Her id is: ' . $idc;
				}
				header('location:musa.php?msg=' . $msg);
			} else {
				$z = mysqli_query($link, "INSERT INTO patients (district,section,sector,cellule,village,nida,insurance, insurance_code, categorie, famille, chef, beneficiary, serie,adherent, department_aff, age, sex,tel, police,prisoner,disability, date, mois,user) VALUES ('$district','$section',$sector,'$cell','$village','$nida','$insurance','$insurance_code', '$categorie', '$famille', '$chef', '$beneficiary','$serie', '$adherent', '$department_aff', '$age', '$sex','$tel','$police','$prison','$disability','$date','$period','$user')");
				if (!$z) {
					die('ErRoR: ' . mysqli_error($link));
				} else
					$get_last_id = mysqli_insert_id($link);
				// if(strlen($nida) >= 16)
				// mysqli_query($link, "UPDATE upids SET client_id = $get_last_id WHERE document_number='$nida'");
				// else
				// mysqli_query($link, "UPDATE upids AS u JOIN (SELECT MAX(created_at) AS latest_created_at FROM upids WHERE document_type = 'TEMPID') AS subquery ON u.created_at = subquery.latest_created_at SET u.client_id = $get_last_id WHERE u.document_type = 'TEMPID'");

			}
		} else {
			$last = "SELECT * FROM patients WHERE beneficiary='$beneficiary' AND insurance='$insurance' AND nida='$nida' AND sex='$sex'";
			$retval_last = mysqli_query($link, $last);
			if (!$retval_last) {
				die('Could not get data: 2' . mysqli_error($link));
			}
			if ($rowlast = mysqli_num_rows($retval_last) > 0) {
				$res = mysqli_fetch_assoc($retval_last);
				$idc = $res['patient_id'];
				$sexx = $res['sex'];
				if ($sexx == 'M') {
					$msg = 'Client already exist! His id is: ' . $idc;
				} else {
					$msg = 'Client already exist! Her id is: ' . $idc;
				}
				header('location:musa.php?msg=' . $msg);
			} else {
				$p = mysqli_query($link, "INSERT INTO patients (district,section,sector,cellule,village,nida,insurance,insurance_code,num_affiliation,categorie,famille,chef,beneficiary,serie,adherent, department_aff,age,sex,tel,police,prisoner,disability,date,mois,user)VALUES ('$district','$section',$sector,'$cell','$village','$nida','$insurance','$insurance_code','$num_affiliation','$categorie','$famille', '$chef', '$beneficiary','$serie', '$adherent', '$department_aff', '$age', '$sex', '$tel','$police','$disability','$prison','$date','$period','$user')");
				if (!$p) {
					die('Could not insert data: 3' . mysqli_error($link));
				} else
					$get_last_id = mysqli_insert_id($link);
				// if(strlen($nida) >= 16)
				// mysqli_query($link, "UPDATE upids SET client_id = $get_last_id WHERE document_number='$nida'");
				// else
				// mysqli_query($link,"UPDATE upids AS u JOIN (SELECT MAX(created_at) AS latest_created_at FROM upids WHERE document_type = 'TEMPID') AS subquery ON u.created_at = subquery.latest_created_at SET u.client_id = $get_last_id WHERE u.document_type = 'TEMPID'");
				// $sql =

				// mysqli_query($link, "UPDATE upids SET client_id = $get_last_id WHERE document_type='TEMPID' AND created_at = (SELECT MAX(created_at) FROM upids WHERE document_type = 'TEMPID')");
			}
		}
	}
	$_SESSION['period'] = $period;
	$_SESSION['date'] = $date;
	?>
</head>

<body id="home" class="text-dark">
    <!-- Bootstrap service Modal -->
    <div class="modal fade" id="updateServiceModal" tabindex="-1" aria-labelledby="updateServiceModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="updateServiceModalLabel">Update Service</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="update_service.php" method="POST">
                        <input type="hidden" name="service_id" id="service_id">

                        <div class="mb-3">
                            <label for="service_name" class="form-label">Service Name</label>
                            <input type="text" class="form-control" id="service_name" name="service_name" required>
                        </div>

                        <button type="submit" class="btn btn-primary">Update Service</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <nav class="navbar navbar-expand-sm bg-primary navbar-dark fixed-top show">
        <div class="container">

            <?php
			if (isset($_POST['code']) || ($_GET['code1'])) {
				if (isset($_POST['code'])) {
					$code = $_POST['code'];
					$date = $_POST['date'];
					$real_date = $_POST['date'];
				} else {
					$code = $_GET['code1'];
					$date = $_GET['date'];
					$real_date = $_GET['date'];
				}
			}
			if ($loss == 0) {
				if (isset($_POST['code']) || ($_GET['code1'])) {
					if (isset($_POST['code'])) {
						$code = $_POST['code'];
						$date = $_POST['date'];
						$zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$code' AND orders.date='$date' LIMIT 1";
						$retvalid = mysqli_query($link, $zid);
						if (!$retvalid) {
							die('Error: ' . mysqli_error($link));
						}
						while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
							$checked = $rowid['checked'];
							if ($checked == 0) {
			?>
            <a style="color:white;font-size:18px;"
                href="details/orderdelete.php?id=<?php echo $code; ?>&date=<?php echo $date; ?>"
                onmouseover="getVote(this.value,<?php echo $code; ?>,<?php echo date('Ymd', strtotime($date)); ?>)"
                onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                <img src="img/edit1.png" width="20" height="20" />Modifier
            </a>

            <?php
							}
						}
					} else {

						$code = $_GET['code1'];
						$date = $_GET['date'];
						$zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$code' AND orders.date='$date' LIMIT 1";
						$retvalid = mysqli_query($link, $zid);
						if (!$retvalid) {
							die('Error: ' . mysqli_error($link));
						}
						while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
							$checked = $rowid['checked'];
							if ($checked == 0) {
							?>
            <a style="color:white;font-size:18px;"
                href="details/orderdelete.php?id=<?php echo $code; ?>&date=<?php echo $date; ?>"
                onmouseover="getVote(this.value,<?php echo $code; ?>,<?php echo date('Ymd', strtotime($date)); ?>)"
                onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                <img src="img/edit1.png" width="20" height="20" />Modifier
            </a>
            <?php
							}
						}
					}
				} else {
					$lasti = "SELECT * FROM patients ORDER BY patient_id DESC LIMIT 1";
					$retval_lasti = mysqli_query($link, $lasti);
					if (!$retval_lasti) {
						die('Could not get data: 2' . mysqli_error($link));
					}
					while ($rowlasti = mysqli_fetch_assoc($retval_lasti)) {
						$code = $rowlasti['patient_id'];
						?>
            <a style="color:white;font-size:18px;"
                href="details/orderdelete.php?id=<?php echo $code; ?>&date=<?php echo $date; ?>"
                onmouseover="getVote(this.value,<?php echo $code; ?>,<?php echo date('Ymd', strtotime($date)); ?>)"
                onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                <img src="img/edit1.png" width="20" height="20" />Modifier
            </a>
            <?php
					}
				}
			}
			?>

            <button class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                <span class="navbar-toggler-icon">
                    <?php
					$products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
					$retval = mysqli_query($link, $products);
					if (!$retval) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
						$msgs = $row['msgs'];
						if ($msgs > 0) {
							echo '<span class="badge blink badge-warning" style="background-color:#FF0; border-radius:60%; ">';
							echo $msgs;
							echo '</span>';
						}
					}
					?>
                </span>
            </button>
            <div class="collapse navbar-collapse" id="navbarCollapse">
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item ml-auto">
                        <?php
						if ($_SESSION['post'] != 'nurse' && $_SESSION['post'] != 'pharmacist' && $_SESSION['post'] != 'laboratin') {
							echo '<a href="homex.php" class="nav-link text-dark"><span class="fas fa-home h3"></span> </a>';
						}
						?>
                    </li>
                    <li class="nav-item ml-auto">
                        <a href="applicationsx.php" class="nav-link text-dark"><i class="fas fa-qrcode h3"></i> </a>
                    </li>
                    <li class="nav-item ml-auto">
                        <a href="logout.php" class="nav-link text-dark"><i class="fas fa-power-off h3"></i> </a>
                    </li>
                    <li class="nav-item ml-auto">
                        <a href="inbox.php"
                            onclick="return hs.htmlExpand(this, { objectType:'iframe', width:1400,height:600} )"
                            class="nav-link text-dark"><i class="far fa-comment-alt h3"></i>
                            <?php
							$products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$msgs = $row['msgs'];
								if ($msgs > 0) {
									echo '<span class="badge blink badge-warning" style="background-color:#FF0; border-radius:60%; ">';
									echo $msgs;
									echo '</span>';
								}
							}
							?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">

        <div class="card">
            <div class="card-body">
                <?php
				if (!empty($code)) {
					$days = mysqli_query($link, "SELECT * FROM diag_client WHERE client_id=$code");
					$day = mysqli_fetch_array($days);

					$startDate = new DateTime($day['date']);
					$endDate = new DateTime();
					$endDate->modify('+0 months');
					$interval = $startDate->diff($endDate);
					$dayts = $interval->days;
				} else {
					$dayts = "...";
				}
				?>

                <div class="row">
                    <div class="col-12 mb-3">
                        <div class="d-flex justify-content-between align-items-center p-3"
                            style="background-color:#CAE4FF; border-radius:10px; border:1px solid #F00; font-size:20px;">

                            <?php
							if (isset($_POST['code']) || ($_GET['code1'])) {
								if (isset($_POST['code'])) {
									$code = $_POST['code'];
									$date = $_POST['date'];
									$real_date = $_POST['date'];
								} else {
									$code = $_GET['code1'];
									$date = $_GET['date'];
									$real_date = $_GET['date'];
								}
								$period = date("F-Y", strtotime($date));
								$_SESSION['period'] = $period;
								/////////////////////////////////////check for debts////////////////////////////////////////////////
								$med = "SELECT * FROM dettes2,patients WHERE patients.patient_id=dettes2.client_id AND dettes2.client_id='$code'  AND reste>0 ";
								$rtvalmed = mysqli_query($link, $med);
								if (!$rtvalmed) {
									die('Could not get data: 5' . mysqli_error($link));
								}
								if (mysqli_num_rows($rtvalmed) > 0) {
									$res = mysqli_fetch_array($rtvalmed, MYSQLI_ASSOC);
									echo '<script>alert("This client has a debt of ' . abs($res['reste']) . 'Rwf")</script>';
									echo '<div class="blink2" style="position:absolute;background-color:#F00;box-shadow:0px 0px 7px 0px #F00;width:200px;border:1px solid #red; right:1%;top:7px;z-index:50;color:#FFF;">Client\'s debt: ' . abs($res['reste']) . 'Rwf</div>';
								}
								///////////////////////////////////////////////////////////////////////////////////////////////////
								$sql = "SELECT MAX(patient_id) AS last_id FROM patients WHERE nida='$nida'";
								$result = $link->query($sql);
								$row = $result->fetch_assoc();
								$last_cli_id = $row['last_id'];
								$last = "SELECT DISTINCT *  FROM patients WHERE nida='$nida' OR patient_id='$code'";
								$retval_last = mysqli_query($link, $last);
								if (!$retval_last) {
									die('Could not get data: 6' . mysqli_error($link));
								}
								while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
									$id = $rowlast['patient_id'];
									$categorie = $rowlast['categorie'];
									$nida = $rowlast['nida'];
									$insu = $rowlast['insurance'];
									$cname = $rowlast['beneficiary'];
									$agez = $rowlast['age'];
									$day = date('d', strtotime($rowlast['age']));
									$mon = date('F', strtotime($rowlast['age']));
									$year = date('Y', strtotime($rowlast['age']));
									$nowyear = date('Y');
									$dobDateTime = new DateTime($rowlast['age']);
									$currentDate = new DateTime();
									$diff = $currentDate->diff($dobDateTime);
									$mons = $diff->m;
									$years = $diff->y;
									$gender = $rowlast['sex'];

									echo '<div class="row h4 bg-light m-2 border border-light p-2 rounded">';
									require_once __DIR__ . '/app/views/layouts/patient.php';
									echo '</div>';
							?>
                            <!-- <div class="p-2 bd-highlight"><b><?= strtoupper($rowlast['beneficiary']); ?></b></div>
									<div class="p-2 bd-highlight d-none d-md-block">- <?= $rowlast['famille']; ?></div>
									<div class="p-2 bd-highlight"><b>DATE:</b><?= $date; ?></div>
									<div class="p-2 bd-highlight"><b>AGE:</b><font color=salmon size=+1><?php if (($nowyear - $year) < 1) {
																																												echo $mons . ' mons';
																																											} else {
																																												echo $years . ' yrs';
																																											}
																																											echo ' </font>' ?>&nbsp;</div>
									<div class="p-2 bd-highlight d-none d-md-block"><strong>Sex:</strong> <?= $gender ?>&nbsp;</div>
									<div class="p-2 bd-highlight"><strong>CODE:</strong><b style="color: salmon;"><?= $rowlast['client_id']; ?></b></div>
									<div class="p-2 bd-highlight d-none d-md-block"> (<strong><?= $rowlast['insurance'] . ' </strong>: ' . $rowlast['insurance_code'] ?>)&nbsp;</div>
									<div class="p-2 bd-highlight d-none d-md-block"><strong>Tel:</strong> <?= $rowlast['tel']; ?>&nbsp;</div> -->
                            <?php
									// echo'||| <a href="nu1.php?client_id2=' . $id . '" class="button2" style="text-decoration:none; left: 300px;" ><span>UPDATE</span></a></center></b>';
									// break;
								}

								// if (empty($id)) {
								// 	// var_dump("id to be check by condition" . $id);
								// 	header("Location: homex.php");
								// 	exit;
								// } else {
								// if(strlen($nida) >= 16)
								// $upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_number='$nida'");
								// else
								// $upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_type='TEMPID' AND client_id = $id");
								// $upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);
								// if ($upid == 0) {
								// 	// echo '<script>alert("This Patient has no UPID")</script>';
								// } else {
								// 	$type_encounter = "encounter";
								// 	include "encounters/create_encounters.php";
								// }
								// }
								// echo $date;
							} else {
								$sql = "SELECT MAX(patient_id) AS last_id FROM patients WHERE nida='$nida'";
								$result = $link->query($sql);
								$row = $result->fetch_assoc();
								$last_cli_id = $row['last_id'];
								$last = "SELECT * FROM patients WHERE nida='$nida' AND user='$user' ORDER BY patient_id DESC LIMIT 1 ";
								$retval_last = mysqli_query($link, $last);
								if (!$retval_last) {
									die('Could not get data: 7' . mysqli_error($link));
								}
								while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
									$id = $rowlast['patient_id'];
									$nida = $rowlast['nida'];
									$categorie = $rowlast['categorie'];
									$insu = $rowlast['insurance'];
									$cname = $rowlast['beneficiary'];
									$day = date('d', strtotime($rowlast['age']));
									$mon = date('F', strtotime($rowlast['age']));
									$year = date('Y', strtotime($rowlast['age']));
									$nowyear = date('Y');
									$dobDateTime = new DateTime($rowlast['age']);
									$currentDate = new DateTime();
									$diff = $currentDate->diff($dobDateTime);
									$mons = $diff->m;
									$years = $diff->y;
									$gender = $rowlast['sex'];

								?>
                            <div class="p-2 bd-highlight"><b><?= strtoupper($rowlast['beneficiary']); ?></b></div>
                            <div class="p-2 bd-highlight d-none d-md-block">- <?= $rowlast['famille']; ?></div>
                            <div class="p-2 bd-highlight"><b>DATE:</b><?= $date; ?></div>
                            <div class="p-2 bd-highlight"><b>AGE:</b>
                                <font color=salmon size=+1><?php if (($nowyear - $year) < 1) {
																									echo $mons . ' mons';
																								} else {
																									echo $years . ' yrs';
																								}
																								echo ' </font>' ?>&nbsp;
                            </div>
                            <div class="p-2 bd-highlight d-none d-md-block"><strong>Sex:</strong> <?= $gender ?>&nbsp;
                            </div>
                            <div class="p-2 bd-highlight"><strong>CODE:</strong><b
                                    style="color: salmon;"><?= $rowlast['patient_id']; ?></b></div>
                            <div class="p-2 bd-highlight d-none d-md-block">
                                (<strong><?= $rowlast['insurance'] . ' </strong>: ' . $rowlast['insurance_code'] ?>)&nbsp;
                            </div>
                            <div class="p-2 bd-highlight d-none d-md-block"><strong>Tel:</strong>
                                <?= $rowlast['tel']; ?>&nbsp;</div>
                            <?php
									echo '||| <a href="nu1.php?client_id2=' . $id . '" class="button2" style="text-decoration:none; left: 300px;" ><span>UPDATE</span></a></center></b>';
									break;
								}

								// var_dump("id to be check by condition" . $id);

								// if (empty($id)) {
								// 	header("Location: homex.php");
								// 	exit;
								// } else {
								// if(strlen($nida) >= 16)
								// $upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_number='$nida'");
								// else
								// $upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_type='TEMPID' AND client_id = $id");
								// $upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);
								// if ($upid == 0) {
								// 	echo '<script>alert("This Patient has no UPID")</script>';
								// } else {
								// 	$type_encounter = "encounter";
								// 	include "encounters/create_encounters.php";
								// }
								// }

							}
							?>


                            <form method="get" action="homex.php" class="ml-3">
                                <button class="btn btn-info" style="width:auto;">
                                    <span> SUIVANT/NEXT</span>
                                </button>
                            </form>
                            <!-- </div> -->
                        </div>
                        <a href="#" class="p-2 h3 m-2 bd-highlight shadow-sm text-decoration-none"
                            style="background-color: salmon; border-radius: 0px 10px 0px 10px; " data-bs-toggle="modal"
                            data-bs-target="#updateServiceModal"
                            data-service="<?= htmlspecialchars($data['service']); ?>"><?= strtoupper(htmlspecialchars($data['service'])); ?>:</a>
                        <span class="shadow p-3 mt-2 "
                            style="font-size: 1.8em; color: black; flex-grow: 1; margin-left: 10px;;">
                            |||
                            <!-- <font size="+2" color="salmon"><?= $dayts ?> -->
                            <!-- </font> days ago. -->
                            <?php
							function convertDaysToYearsMonthsDays($dayts)
							{
								$years = intdiv($dayts, 365); // Get the number of full years
								$remaining_days = $dayts % 365; // Remaining days after extracting years
								$months = intdiv($remaining_days, 30); // Approximate months (assuming 30 days per month)
								$days = $remaining_days % 30; // Remaining days after extracting months

								return [
									'years' => $years,
									'months' => $months,
									'days' => $days,
								];
							}

							// Example usage
							// $dayts = 20097;
							$result = convertDaysToYearsMonthsDays($dayts);
							if ($dayts <= 365) {
								if ($result['years'] == 0 && $result['months'] == 0 && $result['days'] == 0)
									echo "First time";
								elseif ($result['years'] == 0 && $result['months'] == 0 && $result['days'] == 1)
									echo "was here Yesterday";
								elseif ($result['years'] == 0 && $result['months'] == 0)
									echo "was here " . $result['days'] . " days ago";
								elseif ($result['years'] == 0 && $result['months'] == 1)
									echo "was here Last month";
								elseif ($result['years'] == 0)
									echo "was here " . $result['months'] . " months ago";
								else
									echo "was here {$result['years']} years, {$result['months']} months, and {$result['days']} days.";
							} else
								echo "More than Year";
							?>

                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-8 ml-3">
            <br /><br /><br />
            <br />
            <?php
			$med = "SELECT * FROM signatures WHERE client_id=$id AND date='$date'";
			$rtvalmed = mysqli_query($link, $med);
			if (!$rtvalmed) {
				die('Could not get data: 314' . mysqli_error($link));
			}
			if (mysqli_num_rows($rtvalmed) == 0) {
			?>
            <a href="docs/index.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>"
                onclick="return hs.htmlExpand(this,{objectType:'iframe'})">
                <div class="blink2"
                    style="z-index:1;position:absolute;background-color:#F00;box-shadow:0px 0px 7px 0px #F00;width:470px;text-align:center;left:700px;top:42px;">
                    Click To Upload Clients Signature &nbsp;<font color=""><br>NB: NI ICYAHA GIHANWA N'AMATEGEKO
                        GUSINYIRA UNDI MUNTU</font>&nbsp;&nbsp;&nbsp;&nbsp;</div>
            </a>
            <?php } else { ?>
            <a href="docs/index_edit.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>"
                onclick="return hs.htmlExpand(this,{objectType:'iframe',height:800})">
                <div
                    style="z-index:1;position:absolute; background-color:#0F0;box-shadow:0px 0px 7px 0px #00F;width:370px;left:900px;top:97px;text-align:center;">
                    Click To Update Clients Signature &nbsp;<font color=""><br>NB: NI ICYAHA GIHANWA N'AMATEGEKO
                        GUSINYIRA UNDI MUNTU</font>&nbsp;&nbsp;&nbsp;&nbsp;</div>
            </a>

            <?php } ?>

            <?php // echo $real_date; 
			if ($percentage == 1) {
			?>
            <iframe style="overflow:hidden;background-color:#FFF;width:99.45%;height:300px;border:0;margin-top:-80px;"
                src="details-ten/tabs.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $real_date; ?>">
            </iframe>
            <?php } else { ?>

            <iframe style="overflow:hidden;background-color:#FFF;width:99.45%;height:300px;border:0;margin-top:-80px;"
                src="details/tabs.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $real_date; ?>">
            </iframe>
            <?php }	?>

            <!-- <div style="position:absolute;border-radius:0px 200px 10px 10px;width:266px;border:1px solid #09F;height:25px;background-color:#FFF;left: 1px; top: 309px;"><b>FACTURE</b></div> -->
            <iframe
                style="overflow:hidden;box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF;width:99.45%; height: 390px;"
                src="details/invoice.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $real_date; ?>&period=<?php echo $period; ?>&uid=<?php echo $use_id; ?>"></iframe>
            <!-- </div> -->
            <!-- <div
				style="position:absolute;background-color:#F00; box-shadow: 0px 0px 7px 0px #F00; width:auto; border: 1px solid #f00; left:1130px; top: 95px;">
				<form method="" action="homex.php">
					<button class="button" style="padding:0 5px;"><span> SUIVANT/NEXT</span></button>
				</form>
			</div> -->
        </div>
        <div class="col-3 bg-white m-1">
            <div class=" col-md-12 form-group d-flex mt-2">
                <input type="text" class="form-control border border-warning" placeholder="Search " id="searchInput">
            </div>
            <div class="m-1" style="height:610px;">
                <table width="100%" border="1" style="font-size:15px; border-collapse: collapse;">
                    <?php
					echo '<tr bgcolor="#FFFFFF"><td colspan="7"> <font color="#FF0000"><strong><center>TODAY\'S NOT PAID ITEMS</center></strong></font></td></tr>';
					?>
                    <?php // echo 'ni hano'. $real_date
					?>
                    <tr bgcolor="#CCCCCC">
                        <td><strong>No</strong></td>
                        <td><strong>CODE</strong></td>
                        <td><strong>BENEFICIARY</strong></td>
                        <td><strong>INSURANCE</strong></td>
                        <td><strong>Action</strong></td>

                    </tr>
                    <tbody id="tableBody">
                        <?php
						$p1 = date('Y-m-d');
						// $p1 = $date;
						$k = insured($link, $code, $date);

						$analy = "SELECT DISTINCT patient.patient_id,patient.categorie, patient.beneficiary,patient.insurance, orders.date,orders.insured FROM patient, orders WHERE patient.patient_id=orders.patient_id AND orders.date='$p1' AND item NOT IN(288) AND orders.status!=1";

						$retvalanaly = mysqli_query($link, $analy);
						if (!$retvalanaly) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
							$code = $rowanaly['patient_id'];
							$insu = $rowanaly['insurance'];
							$insured = $rowanaly['insured'];
							$date = $rowanaly['date'];
							$cat = $rowanaly['categorie'];
							$i++;
							if ($insu == 'MUSA' && $insured > 0) {
								waitinglist($i, $rowanaly, $code, $date);
							} elseif ($insu != 'MUSA') {
								waitinglist($i, $rowanaly, $code, $date);
							}
						}

						function waitinglist($i, $rowanaly, $code, $date)
						{

							if ($i % 2 == 0)
								echo '<tr bgcolor="#F1F1F1">';
							else
								echo '<tr bgcolor="">';
							echo '<td>' . $i . '</td>';
							echo ' <td>' . $rowanaly['patient_id'] . '</td>';
							echo '<td>' . $rowanaly['beneficiary'] . '</td>';
							echo '<td>' . $rowanaly['insurance'] . '</td>';
							echo '<td>					  
							<form action="" method="post">
							<input type="hidden" name="code" value="' . $code . '" >
							<input type="hidden" name="date" value="' . $date . '" >
							<input type="hidden" name="loss" value="1" >
							<button style="submit" class="btn btn-info m-1" ><span>OK</span></button>
							</form>					  
							</td>';
							echo '</tr>';
						}

						function insured($link, $code, $date)
						{
							$insure = mysqli_query($link, "SELECT orders.insured FROM orders,patients WHERE orders.client_id=$code AND orders.date='$date' AND insured=0 AND insurance='MUSA'");
							$avail_insu = mysqli_num_rows($insure);

							return $avail_insu;
						}
						?>
                    </tbody>
                </table>
            </div><br />
        </div>
    </div>
    </div>

    <?php
	$_SESSION['id'] = $id;
	$_SESSION['date'] = $date;
	$_SESSION['cname'] = $cname;
	$_SESSION['insurance'] = $insu;
	?>
    <script>
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.getElementById('tableBody');

    searchInput.addEventListener('input', function() {
        const searchValue = this.value.toLowerCase();

        // Loop through each row in the table body
        const rows = tableBody.getElementsByTagName('tr');
        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const cells = row.getElementsByTagName('td');

            // Check if any cell in the row contains the search value
            let found = false;
            for (let j = 0; j < cells.length; j++) {
                const cellValue = cells[j].textContent.toLowerCase();
                if (cellValue.includes(searchValue)) {
                    found = true;
                    break;
                }
            }

            // Show or hide the row based on search result
            if (found) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });

    // a pop up for the services
    document.addEventListener("DOMContentLoaded", function() {
        var updateModal = document.getElementById('updateServiceModal');
        updateModal.addEventListener('show.bs.modal', function(event) {
            var button = event.relatedTarget;
            var serviceName = button.getAttribute('data-service');

            // Set modal input values
            document.getElementById('service_name').value = serviceName;
        });
    });
    </script>
    <script type="text/javascript" src="js/jquery.js"></script>
    <script type="text/javascript" src="js/bootstrap.js"></script>
    <!-- <script type="text/javascript" src="../lib/search.js"></script> -->
</body>

</html>