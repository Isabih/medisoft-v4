<?php
<<<<<<< HEAD
// Start output buffering so we can capture all HTML and convert it to PDF
ob_start();

=======
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
session_start();
// $service = $_GET['service'];
?>
<!DOCTYPE html
    PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="shortcut icon" href="img//favicon.ico" type="image/x-icon" />
    <link href="dist/css/style.min.css" rel="stylesheet">
    <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
    <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
    <script type="text/javascript">
    hs.graphicsDir = 'highslide/graphics    /';
    hs.outlineType = 'rounded-    white';
    hs.wrapperClassName = 'draggable-header';
    </script>
    <style>
    @page {
        size: 25cm 31.7cm;
        margin: 25mm 35mm 25mm 35mm;
    }

    body {
        font-family: verdana, sans-serif;
        font-size: 10px;
        color: #000;

    }

    p {
        font-size: 1.5em;
    }

    .dropdown {
        position: absolute;
        display: inline-block;
        z-index: 1;
        top: 350px;
        left: -150px;
    }

    .dropdown-content {
        position: absolute;
        display: block;
        background-color: #f1f1f1;
        font-size: 16px;
        min-width: 140px;
        box-shadow: 0px 8px 16px 0px rgba(0, 0, 0, 0.2);
        z-index: 1;
        border-radius: 0px 10% 10% 0%;
        top: 350px;
        position: fixed;
    }

    .dropdown-content a {
        color: black;
        padding: 12px 16px;
        text-decoration: none;
        display: block;
    }

    .dropdown-content a:hover {
        background-color: #ddd;
        border-radius: 30%;
    }

    .dropdown:hover .dropdown-content {
        display: block;
        left: 0px;
    }

    .dropdown:hover .dropbtn {
        background-color: #3e8e41;
    }
    </style>
    <?php
	include(__DIR__ . '/link.php');
	// session_start();
	$percentage = $_SESSION['percentage'];

	error_reporting(E_ERROR | E_PARSE);
	$date = $_GET['date'];
	$id = $_GET['client_id'];
	$vn = $_GET['vn'];
	$section = "SELECT date,voucher_rssb,service FROM orders WHERE client_id='$id' AND date='$date'  /*AND service = '$service' */ ORDER BY time ASC LIMIT 1"; // get the location 
	$retval = mysqli_query($link, $section);
	if (!$retval) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
		$tim = $row['date'];
		$rssb_vn = $row['voucher_rssb'];
	}

	$qry = "UPDATE orders SET printed=1 WHERE client_id='$id' AND date='$date'";
	$qry_run = mysqli_query($link, $qry);
	if (!$qry_run) {
		die('Could not Update data :' . mysqli_error($link));
	}
	?>
    <?php
	$section = "SELECT p.patient_id,p.insurance_code,i.insurance,ip.categorie,p.famille,p.chef,p.beneficiary,p.serie,p.adherent,p.sex,p.department_aff,p.age,p.prisoner,p.tel
	FROM patients p
	LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
	LEFT JOIN insurances i ON ip.insu_id = i.id
	WHERE patient_id='$id'"; // get the location 
	$retval = mysqli_query($link, $section);
	if (!$retval) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
		$client_id = $row['patient_id'];
		$insurance = $row['insurance'];
		$insurance_code = $row['insurance_code'];
		$cate = $row['categorie'];
		$famille = $row['famille'];
		$chef = $row['chef'];
		$beneficiary = $row['beneficiary'];
		$serie = $row['serie'];
		$adherent = $row['adherent'];
		$department_aff = $row['department_aff'];
		$age = $row['age'];
		$prisoner = $row['prisoner'];
		$tel = $row['tel'];
		$sex = $row['sex'];
		// $police = $row['police'];
		// $date1 = $row['date'];
		// $mois = $row['mois'];
		// $time = $row['time'];
	}
	?>
    <title>MUSA FORM | <?php echo $insurance_code; ?> | CLIENT ID: <?php echo $id; ?> | DATE: <?php echo $date; ?>
    </title>

</head>

<body style="background-color:#666;">
    <div class="container" style="background-color:#FFF;">
        <!-- ===========================title============================================ -->
        <table border="0" class="ml-4 mb-1 " cellspacing="0" cellpadding="0" style="width:95%;">
            <col width="81" />
            <col width="100" />
            <col width="92" />
            <col width="107" />
            <col width="85" />
            <col width="102" />
            <col width="132" />
            <col width="95" />
            <tr>
<<<<<<< HEAD
                <th colspan="8" width="381">RWANDA SOCIAL SECURITY BOARD (RSSB) </th> <br>
=======
                <th colspan="8" width="381">RWANDA SOCIAL SECURITY BOARD (RSSB) </th> <br>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
            </tr>
            <tr>
                <th colspan="8" width="449">Community Based Health Insurance (CBHI)</th>
            </tr>
            <tr>
                <th colspan="2">Tel: 4044</th>
                <th colspan="6"></th>
            </tr>
            <tr>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th colspan="6" width="549">HEALTH CARE INVOICE/FACTURE POUR SOINS DE SANTE
                    Nº<?php echo '<u><b style="color:#07B029; font-size:22px">&nbsp;' . $rssb_vn . '</b></u><i><font color="blue">&nbsp;&nbsp;CODE:' . $id . '</font></i><br>'; ?>
                </th>
            </tr>
        </table>
        <!-- ==========================end title========================================= -->
        <!-- ====================HEALTH FACILITY INFORMATION============================= -->
        <table border="0" class="mt-2 ml-4" style="border:0px solid #000; width:95%">
            <thead>
                <tr class="table-secondary">
                    <th scope="col" colspan="12">I. HEALTH FACILITY INFORMATION/INFORMATION SUR LA FORMATION</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th scope="row" colspan="5">Health facility name/Nom de la formation sanitaire: </th>
                    <th style="width:16%;" colspan="5">
                        <?php
						$section = "SELECT * FROM address  LIMIT 1"; // get the location 
						$retval = mysqli_query($link, $section);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$district = $row['district'];
							$section1 = $row['hc'];
							echo strtoupper($row['hc']);
						}
						?>
                        HC
                    </th>
                    <th style="width:6%;"></th>
                    <th style="width:30%;"></th>
                </tr>

                <tr>
                    <th scope="row" colspan="3">District name/Nom du District: <?php echo strtoupper($district); ?></th>
                    <th style="width:6%;" colspan=""></th>
                    <!-- <th style="width:6%;"></th> 
					<th style="width:6%;"></th>-->
                    <th style="width:6%;"></th>
                    <th style="width:6%;"></th>
                    <th style="width:6%;"></th>
                    <th style="width:6%;"></th>
                    <!-- <th style="width:6%;"></th> -->
                    <th colspan="2">ID Number:</th>
                    <th style="width:6%;"></th>
                    <th style="width:1%;"></th>
                    <th style="width:6%;color:#3e8e41;">Receptionist:</th>
                    <th style="width:6%;color:#3e8e41;">
                        <?php
						$q = "SELECT fullname FROM orders,users WHERE orders.user=users.id AND orders.insured=0 AND orders.client_id=$id AND orders.date='$date' LIMIT 1";
						$retv = mysqli_query($link, $q);
						if (!$retv) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
							$rec = $row['fullname'];
							echo $rec;
						}
						?>
                </tr>
                <tr>
                    <th scope="row" colspan="5">Type of health facility/Type de formation sanitaire:</th>
                    <th class="align-right"> HC/CS</th>
                    <th>
                        <table border="1" class=" mt-1 ml-1">
                            <tr>
                                <th style="width:20px;"> <?php echo '&nbsp;<b>&#10004;</b>'; ?> </th>
                            </tr>
                        </table>
                    </th>
                    <th>HP/PS</th>
                    <th>
                        <table border="1" class=" mt-1 ml-1">
                            <tr>
                                <th style="width:20px;"> &nbsp;&nbsp; </th>
                            </tr>
                        </table>
                    </th>
                    <th colspan="3"></th>
                </tr>
            </tbody>
        </table>
        <!-- =======================END HEALTH FACILITY INFORMATION====================== -->

        <!-- ============================PATIENT INFORMATION================================ -->
        <table class="ml-4 mr-2 mt-1" style="border-collapse:collapse; border:2px solid #000; width:95%" cellpadding="0"
            cellspacing="0" border="1">
            <tr style="border:2px solid #000;">
                <th style="padding-left:1px;" colspan="5">
                    <div style="background-color:#CCC;"><strong>II. PATIENT INFORMATION/INFORMATION SUR LE
                            PATIENT</strong></div>
                    <table border="0" class="border border-white" style="width:100%;" cellspacing="0" cellpadding="0">
                        <col width="81" />
                        <col width="100" />
                        <col width="92" />
                        <col width="107" />
                        <col width="85" />
                        <col width="68" />
                        <col width="102" />
                        <col width="95" />
                        <tr>
                            <th colspan="3" style="width:57%;">Name Head of the Household/Nom du chef de
                                ménage:<u><b><?php echo strtoupper($chef); ?></b></u>
                            </th>
                            <th>
                                ID Number:
                            </th>
                            <th colspan="3" width="449">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr class="border border-left-0 border-right-0 border-bottom-0">
                                        <th style="width:280px;"> <?php echo '&nbsp;' . $insurance_code; ?> </th>
                                    </tr>
                                </table>
                            </th>
                        </tr>
                        <tr>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                        </tr>
                        <tr>
                            <th colspan="3"></th>
                            <th colspan="2">Application Number (if no ID):</th>
                            <th colspan="2">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr class="border border-left-0 border-right-0 border-bottom-0">
                                        <th style="width:180px;"> &nbsp;&nbsp; </th>
                                    </tr>
                                </table>
                            </th>
                        </tr>
                        <tr>
                            <th colspan="3">Beneficiary name/Nom du
                                bénéficiaire:<b><u><?php echo '&nbsp;' . strtoupper($beneficiary); ?></u></b></th>
                            <th colspan="" style="width:14%;">ID Number : <br> (If exists)
                            </th>
                            <th colspan="2">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr class="border border-left-0 border-right-0 border-bottom-0">
                                        <th style="width:280px;"> <?php echo '&nbsp;' . $famille; ?> </th>
                                    </tr>
                                </table>
                            </th>
                        </tr>
                        <tr>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                        </tr>
                    </table>
                    <table border="0" class="border border-white mb-3" style="width:100%;">
                        <tr>
                            <th colspan="1" style="width:33%;">Catchment area/Zone de
                                rayonnement:&nbsp;&nbsp;&nbsp;&nbsp; Z
                            </th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;">
                                            <?php if ($department_aff == 'Z') {
												echo '<b>&nbsp;&#10004;</b>';
											} else {
												echo '&nbsp;&nbsp;';
											} ?>
                                        </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="">HZ</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;">
                                            <?php if ($department_aff == 'HZ') {
												echo '<b>&nbsp;&#10004;</b>';
											} else {
												echo '&nbsp;&nbsp;';
											} ?>
                                        </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="">HD</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;">
                                            <?php if ($department_aff == 'HD') {
												echo '<b>&nbsp;&#10004;</b>';
											} else {
												echo '&nbsp;&nbsp;';
											} ?>
                                        </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="7" style="width:40%;">
                                &nbsp;&nbsp;&nbsp;Telephone number/Numéro de
                                téléphone:<?php if ($tel !== '') {
												echo '&nbsp;<u><b>' . $tel . '</b></u>';
											} else {
												echo '________________';
											} ?>
                            </th>
                        </tr>
                        <tr>
                            <th colspan="">Sex/Sexe:</th>
                            <th colspan=""> Female</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;">
                                            <?php if ($sex == 2) {
												echo '&nbsp;<b>&#10004;</b>';
											} else {
												echo '&nbsp;&nbsp;';
											} ?>
                                        </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="">Male</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;">
                                            <?php if ($sex == 1) {
												echo '&nbsp;<b>&#10004;</b>';
											} else {
												echo '&nbsp;&nbsp;';
											} ?>
                                        </th>
                                    </tr>
                                </table>
                            </th>
                            <th></th>
                            <th colspan="6" style="width:34%;">
                                &nbsp;&nbsp;&nbsp;Ubudehe category/Catégorie Ubudehe (1, 2, 3 or 4):
                            </th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:30px;">
                                            <center> <?php echo $cate; ?> </center>
                                        </th>
                                    </tr>
                                </table>
                            </th>
                        </tr>
                        <tr>
                            <th colspan="6" style="width:47%;">Age:&nbsp;&nbsp;<b><?php echo $age; ?></b></th>
                            <th colspan="">
                                &nbsp;&nbsp;&nbsp;&nbsp;Prisonner/Prisonnier:
                            </th>
                            <th colspan="">
                                Yes
                            </th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;">
                                            <?php if ($prisoner == 'Oui') {
												echo '<b>&nbsp;&#10004;</b>';
											} else {
												echo '&nbsp;&nbsp;';
											} ?>
                                        </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="">
                                NO
                            </th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;">
                                            <?php if ($prisoner == 'Non') {
												echo '<b>&nbsp;&#10004;</b>';
											} else {
												echo '<b>&nbsp;&#10004;</b>';
											} ?>
                                        </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="" style="width:35px;"></th>
                            <th colspan="" style="width:20px;"> </th>
                        </tr>
                    </table>
                </th>
            </tr>
        </table>
        <!-- ===========================END PATIENT INFORMATION ===========================  -->

        <!-- =========================== DETAILS OF MEDICAL ============================= -->
        <table class="ml-4 mr-2 mt-1" style="border-collapse:collapse; border:2px solid #000; width:95%" cellpadding="0"
            cellspacing="0" border="1">
            <tr style="border:2px solid #000;">
                <th style="padding-left:1px;" colspan="5">
                    <div style="background-color:#CCC;"><strong>III. DETAILS OF MEDICAL CARE RECEIVED/DETAILS DES SOINS
                            RECUS</strong></div>
                    <table border="0" class="mt-1 border border-white">
                        <tr>
                            <th colspan="4">Type of medical visit/Type de visite médicale:</th>
                            <th colspan="15"> </th>
                        </tr>
                        <tr>
                            <?php
							if (!empty($id)) {
								$products = "SELECT client_id FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date' AND deleted=0";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								if ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC) > 0) {
									echo '<th colspan="">Outpatient/Ambulatoire</th>
									<th colspan="">
									<table border="1" class=" mt-1 ml-1">
									<tr>
									<th style="width:20px;"> &nbsp;&nbsp; </th> 
									</tr> 
									</table>
									</th>
									<th colspan="">Inpatient/Hospitalisation</th>
									<th colspan="">
									<table border="1" class=" mt-1 ml-1">
									<tr>
									<th style="width:20px;">&nbsp;<b>&#10004;</b></th>  
									</tr> 
									</table>
									</th>
									<th colspan="15"></th>';
								} else {
									echo '<th colspan="">Outpatient/Ambulatoire</th>
									<th colspan="">
<<<<<<< HEAD
									<table border="1" class=" mt-1 ml-1>
=======
									<table border="1" class=" mt-1 ml-1">
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
									<tr>
									<th style="width:20px;">&nbsp;<b>&#10004;</b> </th> 
									</tr> 
									</table>
									</th>
									<th colspan="">Inpatient/Hospitalisation</th>
									<th colspan="">
									<table border="1" class=" mt-1 ml-1">
									<tr>
									<th style="width:20px;"> &nbsp;&nbsp; </th>  
									</tr> 
									</table>
									</th>
									<th colspan="15"></th>';
								}
							}
							?>
                        </tr>
                        <tr>
                            <th colspan="">Disease episode/Episode de la maladie:</th>
                            <th colspan=6> </th>
                        </tr>
                        <tr>
                            <th colspan="">New case/Nouveaux cas</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <?php
										$pos = "SELECT cases FROM orders WHERE date='$date' AND client_id='$id' AND cases=1";
										$retval1 = mysqli_query($link, $pos);
										if (!$retval1) {
											die('Could not get data: ' . mysqli_error($link));
										}
										if (mysqli_num_rows($retval1) > 0) {
											while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
												$cas = $rowp['cases'];
											}
										}
										?>
                                        <th style="width:20px;">
                                            <?php if ($cas == 0) {
												echo '&nbsp;<b>&#10004;</b>';
											} else {
												echo '&nbsp;&nbsp;';
											} ?>
                                        </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="">Old case/Ancien cas</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;">
                                            <?php if ($cas == 1) {
												echo '&nbsp;<b>&#10004;</b>';
											} else {
												echo '&nbsp;&nbsp;';
											} ?>
                                        </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="5"> </th>
                        </tr>
                        <tr>
                            <th colspan="">Purpose of the visit/Motif de la visite:</th>
                            <th colspan="6"></th>
                        </tr>
                        <tr>
                            <th colspan=""> Natural disease/Maladie naturelle</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;"> &nbsp;&nbsp; </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="">Occupational disease/Maladie professionelle</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;"> &nbsp;&nbsp; </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="5"> </th>
                        </tr>
                        <tr>
                            <th colspan="">Road traffic accident/Accident de la circulation</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;"> &nbsp;&nbsp; </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="">Work accident/Accident de travail</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;"> &nbsp;&nbsp; </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="">Other/Autre</th>
                            <th colspan="">
                                <table border="1" class=" mt-1 ml-1">
                                    <tr>
                                        <th style="width:20px;"> &nbsp;&nbsp; </th>
                                    </tr>
                                </table>
                            </th>
                            <th colspan="5"></th>
                        </tr>
                    </table>
                </th>
            </tr>
        </table>
        <?php
		$query = "SELECT COUNT(*) AS cnt FROM orders WHERE client_id=$id AND insured=1 AND date='$date'";
		$retval = mysqli_query($link, $query);
		if (!$retval) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
			$cnt = $row['cnt'];
			if ($cnt >= 20 && $cnt <= 23) {
				echo '<center><div style="background-color:#FFF;position:inherit;width:95%;height:437px;border:1px solid #000;margin-left:-5px;font-size:8.5px;">';
			} elseif ($cnt >= 24 && $cnt <= 28) {
				echo '<center><div style="background-color:#FFF;position:inherit;width:95%;height:437px;border:1px solid #000;margin-left:-5px;font-size:7.5px;">';
			} elseif ($cnt >= 29) {
				echo '<center><div style="background-color:#FFF;position:inherit;width:95%;height:437px;border:1px solid #000;margin-left:-5px;font-size:7px;">';
			} else {
				echo '<center><div style="background-color:#FFF;position:inherit;width:95%;height:437px;border:1px solid #000;margin-left:-5px;">';
			}
		}
		?>
        <div style="background-color:#CCC;text-align:left;"><strong>DIAGNOSIS/DIAGNOSTIC</strong></div>
        <?php
		if (!empty($id)) {
			$products = "SELECT dc.user AS nurse, d.english FROM diag_client dc INNER JOIN diags d ON dc.diag_id = d.id WHERE dc.client_id = $id AND dc.date = '$date' AND dc.deleted = 0";
			$retval = mysqli_query($link, $products);

			if (!$retval) {
				die('Could not get data: ' . mysqli_error($link));
			}

			$isFirstRow = true;
			while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
				if ($isFirstRow) {
					echo '<b><i>First</i></b>';
					$isFirstRow = false;
				} else {
					echo ', ';
				}
				echo '<i><b>- <font color="blue">' . $row['english'] . '</font></b></i> / ';
			}

			$products1 = "SELECT dc.user AS nurse, d.diagnostic FROM diag_client_s dc INNER JOIN diagnostic d ON dc.diag_id = d.id WHERE dc.client_id = $id AND dc.date = '$date'";
			$retval2 = mysqli_query($link, $products1);

			if (!$retval2) {
				die('Could not get data: ' . mysqli_error($link));
			}

			$isFirstRow = true;
			while ($row = mysqli_fetch_array($retval2, MYSQLI_ASSOC)) {
				if ($isFirstRow) {
					echo '<br><b><i>Second</i></b>';
					$isFirstRow = false;
				} else {
					echo ', ';
				}
				echo '<i><b>- <font color="blue">' . $row['diagnostic'] . '</font></b></i>';
			}
		}
		?>
        <table border="1">
            <tr style="border:2px solid #000;">
                <th colspan="2" style="width:75%">Description</th>
                <th>Quantity/Days Quantité/Jour</th>
                <th>Unit cost/ Coût unitaire</th>
                <th>Total cost/ Coût total</th>
            </tr>

            <tr>
                <th style="width:8%">Consultation</th>
                <th>
                    <?php
					$cons = 0;
					$tot = 0;
					if (!empty($id)) {
						// use join to get the act name from acts table and orders table
						$products = "SELECT o.user,o.unityp,a.act,o.service FROM orders o INNER JOIN acts a ON o.item=a.act_id WHERE client_id=$id AND o.type='consultation' AND o.date='$date' AND o.deleted=0 /*AND o.service = '$service'*/";
						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$nurse_id = $row['user'];
							$cons += $row['unityp'];
							echo '<b>&nbsp;' . $row['act'] . '</b><br>';
						}
					}
					?>
                </th>
                <th>
                    <center><b>
                            <?php
							if (!empty($id)) {
								$products = "SELECT quantity FROM orders WHERE client_id=$id AND type='consultation' AND date='$date' AND deleted=0";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									echo '&nbsp;' . $row['quantity'] . '<br>';
								}
							}
							?>
                            <b></center>
                </th>
                <th>
                    <center><b>
                            <?php
							if (!empty($id)) {
								$products = "SELECT unityp FROM orders WHERE client_id=$id AND type='consultation' AND date='$date' AND deleted=0";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									echo '&nbsp;' . $row['unityp'] . 'Frw<br>';
								}
							}
							?>
                            <b></center>
                </th>
                <th>
                    <center><b>
                            <?php
							if (!empty($id)) {
								$products = "SELECT unityp,quantity FROM orders WHERE client_id=$id AND type='consultation' AND date='$date' AND deleted=0";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									echo '<b>&nbsp;' . $row['unityp'] * $row['quantity'] . 'Frw</b><br>';
								}
							}
							echo '<div style=" border-top:1px solid #000;">' . $cons . 'Frw</div>'
							?>
                        </b></center>
                </th>
            </tr>

            <tr>
                <th>Laboratory tests/Examens de laboratoire</th>
                <th>
                    <?php
					$lab = 0;
					$lab_not = 0; //lab not covered by the insurance 
					$i = 0;
					$total = 0;
					if (!empty($id)) {
						// use join to get the act name from acts table and orders table
						$products = "SELECT o.unityp,o.item,a.act_id,o.insured,a.act, o.service FROM orders o
							INNER JOIN acts a ON o.item=a.act_id WHERE client_id=$id AND o.type='laboratoire' AND o.date='$date' AND o.deleted=0 /*AND o.service = '$service'*/";
						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							// $i++;
							$actid = $row['act_id'];
							$unitpl = $row['unityp'];
							$itm = $row['item'];
							$qttyl = $row['quantity'];
							if ($row['insured'] == '1') {
								$retval1s = mysqli_query($link, "SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$actid' AND client_id='$id' AND date='$date' ");
								if (!$retval1s) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC)) {
									$azjm = $rowz['cn'];
									if ($azjm < 1) {
										$lab += 0;
									} else {
										$lab += $row['unityp'];
									}
								}
							} //calculation for insured services 
							else {
								$lab_not += $row['unityp'];
							} //calculation for not insured services 
							if ($actid == 10 || $actid == 11 || $actid == 12 || $actid == 113 || $actid == 114 || $actid == 115 || $actid == 110 || $actid == 111 || $actid == 112 || $actid == 127 || $actid == 125 || $actid == 124 || $actid == 126 || $actid == 133 || $actid == 130 || $actid == 131 || $actid == 132) {
								echo '<b>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-&nbsp;' . $row['act'];
							} else {
								$i++;
								echo '<b>&nbsp;' . $i . '-' . $row['act'];
							}

							$pos = "SELECT pos_neg_result,comment FROM lab_results WHERE exam_id='$itm' AND client_id='$id' AND date='$date' ";
							$retval1 = mysqli_query($link, $pos);
							if (!$retval1) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
								$azm = $rowp['pos_neg_result'];
								$azc = $rowp['comment'];
								// }
								if ($azm == 1) {
									echo '<b>(<font color="red">Positive</font>)</b>';
									'</b><br>';
								} elseif ($azm == 3) {
									echo '<b>(<font color="green">Negative</font>)</b>';
									'</b><br>';
								} elseif ($azm == 4) {
									echo '<b>(<font color="red">Not Done</font>)</b>';
									'</b><br>';
								} else {
									if ($azm == 2) {
										echo '<b>(<font color="blue">' . $azc . '</font>)</b>';
										'</b><br>';
									} else {
										echo '<b>(<font color="red">' . $azm . '</font>)</b>';
										'</b><br>';
									}
								}
							}
							echo '<br>';
						}
						$total += $lab;
					}
					?>
                </th>
                <th>
                    <center><b>
                            <?php
							if (!empty($id)) {
								$products = "SELECT unityp,quantity,insured FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date' AND deleted=0";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									$i++;
									$unitpl = $row['unityp'];
									$qttyl = $row['quantity'];
									if ($row['insured'] == '1')
										$lab += $row['unityp']; //calculation for insured services 
									else
										$lab_not += $row['unityp']; //calculation for not insured services 
									echo '&nbsp;' . $row['quantity'] . '<br>';
								}
							}
							?>
                        </b></center>
                </th>
                <th>
                    <center><b>
                            <?php
							if (!empty($id)) {
								$products = "SELECT item,unityp,quantity,insured FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date' AND deleted=0";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									$i++;
									$ite = $row['item'];
									$unitpl = $row['unityp'];
									$qttyl = $row['quantity'];
									if ($row['insured'] == '1') {
										$lab += $row['unityp'];
									} //calculation for insured services 
									else {
										$lab_not += $row['unityp'];
									} //calculation for not insured services 

									$retval1s = mysqli_query($link, "SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$ite' AND client_id='$id' AND date='$date'");
									if (!$retval1s) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC)) {
										$azjm = $rowz['cn'];
										if ($azjm < 1) {
											echo '&nbsp;0Frw<br>';
										} else {
											echo '&nbsp;' . $row['unityp'] . 'Frw<br>';
										}
									}
								}
							}
							?>
                        </b></center>
                </th>
                <th>
                    <center>
                        <?php
						if (!empty($id)) {
							$products = "SELECT item FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date' AND deleted=0";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$ite = $row['item'];
								$retval1s = mysqli_query($link, "SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$ite' AND client_id='$id' AND date='$date'");
								if (!$retval1s) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC)) {
									$azjm = $rowz['cn'];
									if ($azjm < 1) {
										echo '&nbsp;0Frw<br>';
									} else {
										echo '<b>&nbsp;' . $row['quantity'] * $row['unityp'] . 'Frw</b><br>';
									}
								}
							}
						}
						echo '<div style=" border-top:1px solid #000;"><strong>' . $total . 'Frw</strong></div>';
						?>
                    </center>
                </th>
            </tr>

            <tr>
                <th>Hospitalization/Hospitalisation <br> From/Du
                    <?php
					if (!empty($id)) {
						$products = "SELECT h.entry_date
							FROM hospitals h
							INNER JOIN orders o ON h.order_id = o.order_id
							WHERE h.client_id = $id
							AND h.date = '$date'
							AND o.deleted = 0
							/* AND h.deleted = 0 */ 
						";

						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						if (mysqli_num_rows($retval) > 0) {
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								echo ':<b><u>&nbsp;' . $row['entry_date'] . '</u></b>';
							}
						} else {
							echo ': ...................';
						}
					}
					?>
                    <br> To/Au
                    <?php
					if (!empty($id)) {
						$products = "  SELECT h.exit_date
						FROM hospitals h
						INNER JOIN orders o ON h.order_id = o.order_id
						WHERE h.client_id = $id
						AND h.date = '$date'
						AND o.deleted = 0
						/* AND h.deleted = 0 */ 
					";

						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						if (mysqli_num_rows($retval) > 0) {
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								echo ':<b><u>&nbsp;' . $row['exit_date'] . '</u></b>';
							}
						} else {
							echo ': ...................';
						}
					}
					?>
                </th>
                <th>
                    <?php
					$i = 0;
					$tot = 0;
					$hosp = 0;
					$hosp_not = 0;
					$total3 = 0;
					if (!empty($id)):
						// use join to get the act name from acts table and hospitals table
						$products = "SELECT o.unityp, o.quantity, a.act, o.insured FROM orders o JOIN acts a ON o.item=a.act_id JOIN hospitals h ON o.client_id=h.client_id WHERE o.client_id=$id AND o.type='hospitalisation' AND h.order_id = o.order_id AND o.date='$date' AND o.deleted = 0  ";
						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$unitph = $row['unityp'];
							$qttyh = $row['quantity'];
							$tot = $row['quantity'] * $row['unityp'];
							if ($row['insured'] == '1')
								$hosp += $tot;
							else
								$hosp_not += $tot;
							$i++;
							echo '<b>&nbsp;' . $i . '-' . $row['act'] . '</b><br>';
						}
						$total3 += $hosp;
					endif;
					?>
                </th>
                <th>
                    <center><b>
                            <?php
							if (!empty($id)) {
								// use join to get the act name from acts table and hospitals table
								$products = "SELECT o.unityp, o.quantity, a.act, o.insured FROM orders o JOIN acts a ON o.item=a.act_id JOIN hospitals h ON o.client_id=h.client_id WHERE o.client_id=$id AND o.type='hospitalisation' AND h.order_id = o.order_id AND o.date='$date' AND o.deleted = 0 ";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									$unitph = $row['unityp'];
									$qttyh = $row['quantity'];
									$tot = $row['quantity'] * $row['unityp'];
									if ($row['insured'] == '1')
										$hosp += $tot;
									else
										$hosp_not += $tot;
									$i++;
									echo '&nbsp;' . $row['quantity'] . '<br>';
								}
							}
							?>
                        </b></center>
                </th>
                <th>
                    <center><b>
                            <?php
							if (!empty($id)) {

								// use join to get the act name from acts table and hospitals table
								$products = "SELECT o.unityp, o.quantity, a.act, o.insured FROM orders o JOIN acts a ON o.item=a.act_id JOIN hospitals h ON o.client_id=h.client_id WHERE o.client_id=$id AND o.type='hospitalisation' AND h.order_id = o.order_id AND o.date='$date' AND o.deleted = 0 ";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									$unitph = $row['unityp'];
									$qttyh = $row['quantity'];
									$tot = $row['quantity'] * $row['unityp'];
									if ($row['insured'] == '1')
										$hosp += $tot;
									else
										$hosp_not += $tot;
									$i++;
									echo '&nbsp;' . $row['unityp'] . 'Frw<br>';
								}
							}
							?>
                        </b></center>
                </th>
                <th>
                    <center><b>
                            <?php
							if (!empty($id)) {
								// use join to get the act name from acts table and hospitals table
								$products = "SELECT o.unityp, o.quantity, a.act, o.insured FROM orders o JOIN acts a ON o.item=a.act_id JOIN hospitals h ON o.client_id=h.client_id WHERE o.client_id=$id AND o.type='hospitalisation' AND h.order_id = o.order_id  AND o.date='$date' AND o.deleted = 0 ";

								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									$tot = $row['quantity'] * $row['unityp'];
									echo '<b>&nbsp;' . $tot . 'Frw</b><br>';
								}
							}
							echo '<div style=" border-top:1px solid #000;">' . $total3 . 'Frw</div>';
							?>
                        </b></center>
                </th>
            </tr>

            <tr>
                <th>Medical procedures & consumables/Actes & consommables médicaux</th>
                <th>
                    <?php
					$i = 0;
					$totc = 0;
					$conso = 0;
					$conso_not = 0;
					$total1 = 0;
					if (!empty($id)) {
						$products = "SELECT item,type,unityp,quantity,insured,deleted FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date' AND deleted=0";
						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$ity = $row['item'];
							$tp = $row['type'];
							$unitpc = $row['unityp'];
							$qttyc = $row['quantity'];
							$totc = $row['quantity'] * $row['unityp'];
							if ($row['insured'] == '1')
								$conso += $totc;
							else
								$conso_not += $totc;
							if ($row['insured'] == '1') {
								if ($tp == 'soins') {
									$pr = "SELECT act FROM acts WHERE act_id='$ity'";
									$re = mysqli_query($link, $pr);
									if (!$re) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($rxow = mysqli_fetch_array($re, MYSQLI_ASSOC)) {
										$i++;
										echo '<b>&nbsp;' . $i . '-' . $rxow['act'] . '</b><br>';
									}
								}

								if ($tp == 'consommable') {
									$pr = "SELECT name_consommable FROM consommables WHERE id='$ity'";
									$re = mysqli_query($link, $pr);
									if (!$re) {
										die('Could not get data: ' . mysqli_error($link));
									}
									while ($rxow = mysqli_fetch_array($re, MYSQLI_ASSOC)) {
										$i++;
										echo '<b>&nbsp;' . $i . '-' . $rxow['name_consommable'] . '</b><br>';
									}
								}
							}
						}
						$total1 += $conso;
					}
					?>
                </th>
                <th>
                    <center>
                        <?php
						if (!empty($id)) {
							$products = "SELECT unityp,quantity,insured,service,deleted FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date' AND deleted=0 /*AND service = '$service'*/";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$unitpc = $row['unityp'];
								$qttyc = $row['quantity'];
								$totc = $row['quantity'] * $row['unityp'];
								if ($row['insured'] == '1')
									$conso += $totc;
								else
									$conso_not += $totc;
								$i++;
								if ($row['insured'] == '1')
									echo '<b>&nbsp;' . $row['quantity'] . '</b><br>';
							}
						}
						?>
                    </center>
                </th>
                <th>
                    <center>
                        <?php
						if (!empty($id)) {
							$products = "SELECT unityp,quantity,insured,deleted FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date' AND deleted=0";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$unitpc = $row['unityp'];
								$qttyc = $row['quantity'];
								$totc = $row['quantity'] * $row['unityp'];
								if ($row['insured'] == '1')
									$conso += $totc;
								else
									$conso_not += $totc;
								$i++;
								if ($row['insured'] == '1')
									echo '<b>&nbsp;' . $row['unityp'] . 'Frw</b><br>';
							}
						}
						?>
                    </center>
                </th>
                <th>
                    <center>
                        <?php
						if (!empty($id)) {
							$products = "SELECT unityp,quantity,insured,deleted FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date' AND deleted=0";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$unitpc = $row['unityp'];
								$qttyc = $row['quantity'];
								$totc = $row['quantity'] * $row['unityp'];
								if ($row['insured'] == '1') {
									echo '<b>&nbsp;' . $totc . 'Frw</b><br>';
								}
							}
						}
						echo '<div style=" border-top:1px solid #000;"><strong>' . $total1 . 'Frw</strong></div>';
						?>
                    </center>
                </th>
            </tr>

            <tr>
                <th>Medicines/Médicaments (Form/Forme & dosage)</th>
                <th>
                    <?php
					$i = 0;
					$tot = 0;
					$med = 0;
					$med_not = 0; // not insured medicines
					$total2 = 0;

					if (!empty($id)) {
						// Get order details including order_id to fetch posologie
						$products = "SELECT o.order_id, o.unityp, o.quantity, p.description, o.insured, o.service 
									FROM orders o 
									JOIN products p ON o.item = p.prod_id 
									WHERE o.client_id = $id 
									AND o.type = 'med' 
									AND o.date = '$date' 
									AND o.deleted = 0 
									/*AND o.service = '$service'*/";

						$retval = mysqli_query($link, $products);

						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}

						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$order_id = $row['order_id'];
							$unitpm = $row['unityp'];
							$itm = $row['description'];
							$qtty = $row['quantity'];
							$tot = $qtty * $unitpm;

							if ($row['insured'] == '1')
								$med += $tot;
							else
								$med_not += $tot;

							$i++;

							// Get posologie for the specific order_id
							$pos = "SELECT posologie,deleted FROM posologies WHERE order_id = $order_id AND deleted=0 LIMIT 1";
							$retval1 = mysqli_query($link, $pos);
							$posol = '';

							if ($retval1 && mysqli_num_rows($retval1) > 0) {
								$rowp = mysqli_fetch_assoc($retval1);
								$posol = $rowp['posologie'];
							}

							// Output medicine and its posologie
							echo '<b>&nbsp;' . $i . '-' . htmlspecialchars($itm) . '</b>';
							echo '<b>(<font color="green">' . htmlspecialchars($posol) . '</font>)</b><br>';
						}

						$total2 += $med;
					}
					?>
                </th>

                <th>
                    <!-- <th> -->
                    <center>
                        <?php
						if (!empty($id)) {
							$products = "SELECT unityp,quantity,insured,service,deleted FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1 AND deleted=0 /*AND service = '$service'*/";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$unitpm = $row['unityp'];
								$qtty = $row['quantity'];
								$tot = $row['quantity'] * $row['unityp'];
								if ($row['insured'] == '1')
									$med += $tot;
								else
									$med_not += $tot;
								$i++;
								echo '<b>&nbsp;' . $row['quantity'] . '</b><br>';
							}
						}
						?>
                    </center>
                </th>
                <th>
                    <center>
                        <?php
						if (!empty($id)) {
							$products = "SELECT unityp,quantity,insured,deleted FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1 AND deleted=0";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$unitpm = $row['unityp'];
								$qtty = $row['quantity'];
								$tot = $row['quantity'] * $row['unityp'];
								if ($row['insured'] == '1')
									$med += $tot;
								else
									$med_not += $tot;
								$i++;
								echo '<b>&nbsp;' . $row['unityp'] . 'Frw</b><br>';
							}
						}
						?>
                    </center>
                </th>
                <th>
                    <center>
                        <?php
						if (!empty($id)) {
							$products = "SELECT unityp,quantity,deleted FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1 AND deleted=0";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$unitpm = $row['unityp'];
								$qtty = $row['quantity'];
								$tot = $row['quantity'] * $row['unityp'];
								echo '<b>&nbsp;' . $tot . 'Frw</b><br>';
							}
						}
						echo '<div style=" border-top:1px solid #000;"><strong>' . $total2 . 'Frw</strong></div>';
						?>
                    </center>

                </th>
            </tr>

            <tr>
                <th>Ambulance <br> Date:.........................</th>
                <th>
                    <?php
					$i = 0;
					$tot = 0;
					$amb = 0;
					$amb_not = 0;
					if (!empty($id)) {
						// use join to get the act name from acts table and orders table
						$products = "SELECT o.unityp, o.quantity, a.act, o.insured, o.service, o.deleted FROM orders o JOIN acts a ON o.item=a.act_id WHERE o.client_id=$id AND o.type='ambulance' AND o.date='$date' AND o.deleted = 0 /*AND o.service = '$service'*/";
						$retval = mysqli_query($link, $products);
						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							$qttya = $row['quantity'];
							$unitpa = $row['unityp'];
							$tot = $row['quantity'] * $row['unityp'];
							if ($row['insured'] == '1')
								$amb += $tot;
							else
								$amb_not += $tot;
							if ($row['insured'] == '1') {
								$i++;
								echo '<b>&nbsp;' . $i . '-' . $row['act'] . '</b><br>';
							}
						}
					}
					?>
                </th>
                <th>
                    <center><b>
                            <?php
							if (!empty($id)) {
								// use join to get the act name from acts table and orders table
								$products = "SELECT o.unityp, o.quantity, a.act, o.insured,o.service, o.deleted FROM orders o JOIN acts a ON o.item=a.act_id WHERE o.client_id=$id AND o.type='ambulance' AND o.date='$date' AND o.deleted = 0 /*AND o.service = '$service'*/ ";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}

								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									$qttya = $row['quantity'];
									$unitpa = $row['unityp'];
									$tot = $row['quantity'] * $row['unityp'];
									if ($row['insured'] == '1')
										$amb += $tot;
									else
										$amb_not += $tot;
									if ($row['insured'] == '1') {
										$i++;
										echo '&nbsp;' . $row['quantity'] . 'KM<br>';
									}
								}
							}
							?>
                        </b></center>
                </th>
                <th>
                    <center><b>
                            <?php
							if (!empty($id)) {
								$qttya = 0;
								$unitpa = 0;
								// use join to get the act name from acts table and orders table
								$products = "SELECT o.unityp, o.quantity, a.act, o.insured, o.service, o.deleted FROM orders o JOIN acts a ON o.item=a.act_id WHERE o.client_id=$id AND o.type='ambulance' AND o.date='$date' AND o.deleted = 0 /*AND o.service = '$service' */";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									$qttya = $row['quantity'];
									$unitpa = $row['unityp'];
									$tot = $row['quantity'] * $row['unityp'];
									if ($row['insured'] == '1')
										$amb += $tot;
									else
										$amb_not += $tot;
									if ($row['insured'] == '1') {
										$i++;
										echo '&nbsp;' . $row['unityp'] . 'Frw<br>';
									}
								}
							}
							?>
                        </b></center>
                </th>
                <th>
                    <center><b>
                            <?php
							$total4 = $qttya * $unitpa;
							if (!empty($id)) {
								$qttya = 0;
								$unitpa = 0;
								$products = "SELECT insured, deleted FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date' AND deleted=0";
								$retval = mysqli_query($link, $products);
								if (!$retval) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									if ($row['insured'] == '1') {
										echo $total4 . 'Frw';
									}
								}
							}
							?>
                        </b></center>
                </th>
            </tr>

            <tr>
                <th>Other/Autre <br> (to specify/à spécifier)</th>
                <th>
                    <?php
					if (!empty($id)) {
						$products = "SELECT ref FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> '' AND deleted = 0";
						$retval = mysqli_query($link, $products);

						if (!$retval) {
							die('Could not get data: ' . mysqli_error($link));
						}

						$found = false;
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							if (strtolower(trim($row['ref'])) !== 'none') {
								$found = true;
								echo '<i>&nbsp;- ' . $row['ref'] . '</i><br>';
							}
						}
						if (!$found) {
							echo '<i>&nbsp;</i><br>';
						}
					} else {
						echo '<i>&nbsp;- ID is empty</i><br>';
					}
					?>
                </th>

                <th></th>
                <th></th>
                <th></th>
                <th></th>
            </tr>

            <tr>
                <th colspan="2" style="margin-top:2%">
                    <table cellspacing="0" style="border-collapse:collapse; width:90%;" border="1" cellpadding="0">
                        <tr>
                            <th colspan="16">Total amount billed/Montant total facture (100%)</th>
                            <th>
                                <center><b>
                                        <?php
										$gt = $cons + $total + $total3 + $total1 + $total2 + $total4;
										echo $gt;
										?> Rwf</b>
                                </center>
                            </th>
                        </tr>
                        <tr>
                            <th colspan="16">Patient contribution/Ticket modérateur (200 Rwf/0 Rwf)</th>
                            <th>
                                <center><b>
                                        <?php
										$tm = 0;
										$ttm = 0;

										$products = "SELECT unityp FROM orders WHERE client_id='$id' AND item='TM-MUSA' AND date='$date' AND deleted=0";
										$retval = mysqli_query($link, $products);
										if (!$retval) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
											$tm = $row['unityp'];
										}
										/////////////
										$products = "SELECT unityp,quantity FROM orders WHERE client_id='$id' AND type='ambulance' AND date='$date' AND deleted=0";
										$retval = mysqli_query($link, $products);
										if (!$retval) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
											if ($cate != 1) {
												$tma = ($row['unityp'] * $row['quantity']) / 10;
											} else {
												$tma = 0;
											}
										}
										if ($percentage == 1) {
											$ttm = $gt * 0.1;
											echo $ttm;
										} else {

											$ttm = $tma + $tm;
											echo $ttm;
										}
										?>
                                        Rwf</b>
                                </center>
                            </th>
                        </tr>
                        <tr>
<<<<<<< HEAD
                            <th colspan="15">Amount to be paid by RSSB-CBHI/Montant à payer par RSSB-CBHI </th>
=======
                            <th colspan="15">Amount to be paid by RSSB-CBHI/Montant à payer par RSSB-CBHI </th>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                            <th colspan="5">
                                <center><b><?php echo $gt - $ttm; ?> Rwf</b></center>
                            </th>
                        </tr>
                    </table><br />
                </th>
                <th colspan="3"> <br>&nbsp;&nbsp; Date: <u><b><?php echo date('d/m/Y', strtotime($date)); ?></b></u>
                </th>
            </tr>
        </table>
    </div>
    <!-- =============================END DETAILS OF MEDICAL============================ -->
    <table border="0" class="ml-4 mb-3 border border-white" cellspacing="0" cellpadding="0" style="width:95%;">
        <col width="81" />
        <col width="100" />
        <col width="92" />
        <col width="107" />
        <col width="85" />
        <col width="102" />
        <col width="132" />
        <col width="95" />
        <tr>
            <th colspan="6" width="381" style="padding:6px;">

                <div style="display:flex; align-items:center; justify-content:space-between; width:100%;">

                    <!-- LEFT SIDE: NAME + SIGNED/NO SIGN -->
                    <div>
                        Beneficiary name & signature / Nom et signature du bénéficiaire:
                        <u><b><?php echo strtoupper($beneficiary); ?></b></u>

                        <?php
						$sig = "SELECT * FROM signatures WHERE client_id = $id AND date = '$date'";
						$retval = mysqli_query($link, $sig);

						if (!$retval) die('Could not get data: ' . mysqli_error($link));

						if (mysqli_num_rows($retval) > 0)
<<<<<<< HEAD
							echo '&nbsp;&nbsp;<font color="blue">Signed</font>';
						else
							echo '&nbsp;&nbsp;<font color="red">No Signature</font>';
=======
							echo '&nbsp;&nbsp;<font color="blue" id="sign">Signed</font>';
						else
							echo '&nbsp;&nbsp;<font color="red" id="nosign">No Signature</font>';
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
						?>
                    </div>

                    <!-- RIGHT SIDE: SIGNATURE IMAGE -->
                    <div>
                        <?php
<<<<<<< HEAD
						if ($retval && mysqli_num_rows($retval) > 0) {
							mysqli_data_seek($retval, 0);
							while ($row = mysqli_fetch_assoc($retval)) {
								$sign = $row['signature'];
								echo '<img style="width:120px; height:45px; border:0px solid #ccc;" 
                         src="' . $sign . '" />';
							}
=======
						while ($row = mysqli_fetch_assoc($retval)) {
							$sign = $row['signature'];
							echo '<img id="signature" style="width:120px; height:45px; border:0px solid #ccc; display:none;" 
                         src="' . $sign . '" />';
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
						}
						?>
                    </div>

                </div>
            </th>

        </tr>

        <tr>
            <?php
			// 1) Fetch all nurse fullnames from diag_client
			$query = "SELECT DISTINCT user FROM `diag_client` WHERE client_id = ? AND date = ? AND deleted = 0";
			$stmt = mysqli_prepare($link, $query);

			if ($stmt === false) {
				die('Prepare failed: ' . mysqli_error($link));
			}

			mysqli_stmt_bind_param($stmt, 'is', $client_id, $date);
			mysqli_stmt_execute($stmt);
			$result = mysqli_stmt_get_result($stmt);

			if ($result === false) {
				die('Could not get data: ' . mysqli_error($link));
			}

			$nurse_names = [];
			while ($row = mysqli_fetch_assoc($result)) {
				$nurse_names[] = $row['user'];  // fullname stored here
			}

			mysqli_stmt_close($stmt);

			// Display all nurses
			$treated_by_text = !empty($nurse_names)
				? strtoupper(implode(', ', array_unique($nurse_names)))
				: 'N/A';

			// Choose ONE nurse for signature (last nurse)
			$chosen_nurse = end($nurse_names);
			?>

            <th colspan="3" width="449">
                Treated By:
                <u><b><?php echo $treated_by_text; ?></b></u>
            </th>

            <?php
			// 2) Fetch chosen nurse's signature using FULLNAME (string)
<<<<<<< HEAD
			$imageSrc = '';
=======
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
			if ($chosen_nurse) {

				if ($stmt = $link->prepare("SELECT fullname, signature FROM users WHERE fullname = ?")) {

					$stmt->bind_param("s", $chosen_nurse);  // fullname is STRING
					$stmt->execute();
					$stmt->bind_result($nurse, $signature);

					if ($stmt->fetch()) {
						$nurse = strtoupper($nurse);

						// Extract image URL safely
						preg_match('/=(.*?)(&|$)/', $signature, $matches);
						$imageSrc = $matches[1] ?? '';
					} else {
						$nurse = 'Unknown';
						$imageSrc = '';
					}

					$stmt->close();
				} else {
					die('Error preparing statement: ' . $link->error);
				}
<<<<<<< HEAD
=======
			} else {
				$imageSrc = '';
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
			}
			?>

            <th colspan="3" width="449">
                <?php if ($imageSrc): ?>
                <img style="width:120px; height:49px; border:0px solid #f00;"
                    src="<?php echo htmlspecialchars($imageSrc); ?>" />
                <?php endif; ?>
            </th>

        </tr>

        <th colspan="7" width="849" style="text-align:right;">
            Approval of CBHI Verification agent / Approbation du Vérificateur CBHI<br>
            CBHI stamp / Cachet
        </th>
        </tr>
        <tr>
            <th colspan="3">Health facility stamp/Cachet du CS/PS</th>
            <!--<th colspan="6">CBHI stamp/Cachet</th>-->
        </tr>
        <tr>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
        </tr>
    </table>
    <br>
    <!--//pppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppp//-->
    <div class="dropdown">
        <div class="dropdown-content">
            <?php $period = date('F-Y', strtotime($date)); ?>
            <!-- <a href="addcoment_back.php?cid=<?php echo $id ?>&odate=<?php echo $date ?>&period=<?php echo $period ?>&name=<?php echo $beneficiary ?>&insu=<?php echo $insurance_code ?>" onClick="return hs.htmlExpand(this, { objectType:'iframe', width:1400})">Add a Comment</a>     -->
        </div>
    </div>
    <!--///pppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppp//-->
</body>

</html>
<<<<<<< HEAD
<?php
// ===================== PDF GENERATION SECTION (SINGLE FILE) =====================

// 1) Grab all the HTML we just rendered
$html = ob_get_clean();   // this gets everything from the start of the file

// 2) Load Dompdf (you must install it once with: composer require dompdf/dompdf)
require_once __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// 3) Configure Dompdf
$options = new Options();
$options->set('isRemoteEnabled', true); // allows loading images/CSS if needed

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');

// You can keep your custom @page size in CSS; here we just pick something close:
$dompdf->setPaper('A4', 'portrait'); // or adjust to match your actual paper

$dompdf->render();

// 4) Stream PDF to browser (inline, not forced download)
$filename = "fiche_musa_{$id}_{$date}.pdf";
$dompdf->stream($filename, ['Attachment' => false]);

exit; // make sure nothing else is sent
?>


=======
<script type="text/javascript">
let a = document.getElementById('sign')
let b = document.getElementById('nosign')
let c = document.getElementById('signature')

window.print();
window.addEventListener('beforeprint', (event) => {
    if (a) {
        a.style.display = 'none'
        c.style.display = 'block'
    }
});

window.addEventListener('afterprint', (event) => {
    if (a) {
        a.style.display = 'block'
        c.style.display = 'none'
    }
});
</script>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
