<?php
// Start output buffering so we can capture all HTML and convert it to PDF
ob_start();

session_start();

// Include database connection
require_once __DIR__ . '/link2.php';
require_once __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class MusaPDFController {
    private $model;
    
    public function __construct($db) {
        $this->model = new MusaDataModel($db);
    }
    
    public function generatePDF() {
        try {
            // Validate input
            $clientId = $_GET['client_id'] ?? null;
            $date = $_GET['date'] ?? null;
            
            if (!$clientId || !$date) {
                throw new Exception("Missing required parameters: client_id and date");
            }
            
            // Validate date format
            if (!$this->isValidDate($date)) {
                throw new Exception("Invalid date format. Use YYYY-MM-DD");
            }
            
            // Fetch all data
            $data = $this->model->getAllMusaData($clientId, $date);
            
            if (!$data['patient']) {
                throw new Exception("Patient not found");
            }
            
            // Generate PDF
            $pdfGenerator = new MusaPDFGenerator();
            $pdfGenerator->generate($data, $clientId, $date);
            
        } catch (Exception $e) {
            // Clear any output
            ob_end_clean();
            
            // Return error as JSON in development, or redirect in production
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
            exit;
        }
    }
    
    private function isValidDate($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}

class MusaDataModel {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db->connect();
    }
    
    public function getAllMusaData($clientId, $date) {
        return [
            'patient' => $this->getPatientInfo($clientId),
            'address' => $this->getAddressInfo(),
            'orders' => $this->getOrderInfo($clientId, $date),
            'diagnoses' => $this->getDiagnoses($clientId, $date),
            'diagnoses_secondary' => $this->getSecondaryDiagnoses($clientId, $date),
            'consultation' => $this->getConsultation($clientId, $date),
            'laboratory' => $this->getLaboratory($clientId, $date),
            'hospitalization' => $this->getHospitalization($clientId, $date),
            'procedures' => $this->getProcedures($clientId, $date),
            'medicines' => $this->getMedicines($clientId, $date),
            'ambulance' => $this->getAmbulance($clientId, $date),
            'referral' => $this->getReferral($clientId, $date),
            'signature' => $this->getSignature($clientId, $date),
            'nurse_info' => $this->getNurseInfo($clientId, $date),
            'receptionist' => $this->getReceptionist($clientId, $date)
        ];
    }
    
    private function getPatientInfo($clientId) {
        $stmt = $this->conn->prepare("
            SELECT p.patient_id, p.insurance_code, i.insurance, ip.categorie, 
                   p.famille, p.chef, p.beneficiary, p.serie, p.adherent, 
                   p.sex, p.department_aff, p.age, p.prisoner, p.tel
            FROM patients p
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE p.patient_id = ?
        ");
        $stmt->execute([$clientId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getAddressInfo() {
        $stmt = $this->conn->prepare("SELECT * FROM address LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getOrderInfo($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT date, voucher_rssb, service, cases
            FROM orders 
            WHERE client_id = ? AND date = ? AND deleted = 0
            ORDER BY time ASC 
            LIMIT 1
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getDiagnoses($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT dc.user AS nurse, d.english
            FROM diag_client dc
            INNER JOIN diags d ON dc.diag_id = d.id
            WHERE dc.client_id = ? AND dc.date = ? AND dc.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getSecondaryDiagnoses($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT dc.user AS nurse, d.diagnostic
            FROM diag_client_s dc
            INNER JOIN diagnostic d ON dc.diag_id = d.id
            WHERE dc.client_id = ? AND dc.date = ?
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getConsultation($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT o.user, o.unityp, o.quantity, a.act, o.service
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = ? AND o.type = 'consultation' 
                  AND o.date = ? AND o.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getLaboratory($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT o.unityp, o.quantity, o.item, a.act_id, o.insured, a.act
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = ? AND o.type = 'laboratoire' 
                  AND o.date = ? AND o.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get lab results for each test
        foreach ($results as &$lab) {
            $stmt2 = $this->conn->prepare("
                SELECT pos_neg_result, comment
                FROM lab_results
                WHERE exam_id = ? AND client_id = ? AND date = ?
            ");
            $stmt2->execute([$lab['item'], $clientId, $date]);
            $lab['result'] = $stmt2->fetch(PDO::FETCH_ASSOC);
        }
        
        return $results;
    }
    
    private function getHospitalization($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT o.unityp, o.quantity, a.act, o.insured, 
                   h.entry_date, h.exit_date
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            JOIN hospitals h ON o.client_id = h.client_id AND o.order_id = h.order_id
            WHERE o.client_id = ? AND o.type = 'hospitalisation' 
                  AND o.date = ? AND o.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
                <th colspan="8" width="381">RWANDA SOCIAL SECURITY BOARD (RSSB) </th> <br>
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
									<table border="1" class=" mt-1 ml-1>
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

            <!-- CONSULTATION -->
            <tr>
                <th>Consultation</th>
                <th>
                    <?php foreach ($data['consultation'] as $cons): ?>
                        <b><?php echo htmlspecialchars($cons['act']); ?></b><br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['consultation'] as $cons): ?>
                        <?php echo htmlspecialchars($cons['quantity']); ?><br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['consultation'] as $cons): ?>
                        <?php echo htmlspecialchars($cons['unityp']); ?> Frw<br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $consTotal = 0;
                    foreach ($data['consultation'] as $cons): 
                        $total = $cons['unityp'] * $cons['quantity'];
                        $consTotal += $total;
                        echo $total . ' Frw<br>';
                    endforeach; 
                    ?>
                    <hr style="border-top: 1px solid #000;">
                    <b><?php echo $consTotal; ?> Frw</b>
                </th>
            </tr>

            <!-- LABORATORY -->
            <tr>
                <th>Laboratory tests</th>
                <th>
                    <?php 
                    $i = 0;
                    foreach ($data['laboratory'] as $lab): 
                        $i++;
                        echo '<b>' . $i . '- ' . htmlspecialchars($lab['act']) . '</b>';
                        
                        if ($lab['result']) {
                            $result = $lab['result'];
                            if ($result['pos_neg_result'] == 1) echo ' <b>(<span style="color:red;">Positive</span>)</b>';
                            elseif ($result['pos_neg_result'] == 3) echo ' <b>(<span style="color:green;">Negative</span>)</b>';
                            elseif ($result['pos_neg_result'] == 4) echo ' <b>(<span style="color:red;">Not Done</span>)</b>';
                            elseif ($result['pos_neg_result'] == 2) echo ' <b>(<span style="color:blue;">' . htmlspecialchars($result['comment']) . '</span>)</b>';
                        }
                        echo '<br>';
                    endforeach; 
                    ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['laboratory'] as $lab): ?>
                        <?php echo htmlspecialchars($lab['quantity']); ?><br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['laboratory'] as $lab): ?>
                        <?php echo ($lab['result']) ? htmlspecialchars($lab['unityp']) . ' Frw' : '0 Frw'; ?><br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $labTotal = 0;
                    foreach ($data['laboratory'] as $lab): 
                        if ($lab['result']) {
                            $total = $lab['unityp'] * $lab['quantity'];
                            $labTotal += $total;
                            echo $total . ' Frw<br>';
                        } else {
                            echo '0 Frw<br>';
                        }
                    endforeach; 
                    ?>
                    <hr style="border-top: 1px solid #000;">
                    <b><?php echo $labTotal; ?> Frw</b>
                </th>
            </tr>

            <!-- HOSPITALIZATION -->
            <?php if (!empty($data['hospitalization'])): ?>
            <tr>
                <th>
                    Hospitalization<br>
                    From: <?php echo $data['hospitalization'][0]['entry_date'] ?? '...........'; ?><br>
                    To: <?php echo $data['hospitalization'][0]['exit_date'] ?? '...........'; ?>
                </th>
                <th>
                    <?php 
                    $i = 0;
                    foreach ($data['hospitalization'] as $hosp): 
                        if ($hosp['insured'] == 1) {
                            $i++;
                            echo '<b>' . $i . '- ' . htmlspecialchars($hosp['act']) . '</b><br>';
                        }
                    endforeach; 
                    ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['hospitalization'] as $hosp): ?>
                        <?php if ($hosp['insured'] == 1) echo htmlspecialchars($hosp['quantity']) . '<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['hospitalization'] as $hosp): ?>
                        <?php if ($hosp['insured'] == 1) echo htmlspecialchars($hosp['unityp']) . ' Frw<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $hospTotal = 0;
                    foreach ($data['hospitalization'] as $hosp): 
                        if ($hosp['insured'] == 1) {
                            $total = $hosp['unityp'] * $hosp['quantity'];
                            $hospTotal += $total;
                            echo $total . ' Frw<br>';
                        }
                    endforeach; 
                    ?>
                    <hr style="border-top: 1px solid #000;">
                    <b><?php echo $hospTotal; ?> Frw</b>
                </th>
            </tr>
            <?php endif; ?>

            <!-- PROCEDURES -->
            <tr>
                <th>Medical procedures & consumables</th>
                <th>
                    <?php 
                    $i = 0;
                    foreach ($data['procedures'] as $proc): 
                        if ($proc['insured'] == 1) {
                            $i++;
                            echo '<b>' . $i . '- ' . htmlspecialchars($proc['name']) . '</b><br>';
                        }
                    endforeach; 
                    ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['procedures'] as $proc): ?>
                        <?php if ($proc['insured'] == 1) echo htmlspecialchars($proc['quantity']) . '<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['procedures'] as $proc): ?>
                        <?php if ($proc['insured'] == 1) echo htmlspecialchars($proc['unityp']) . ' Frw<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $procTotal = 0;
                    foreach ($data['procedures'] as $proc): 
                        if ($proc['insured'] == 1) {
                            $total = $proc['unityp'] * $proc['quantity'];
                            $procTotal += $total;
                            echo $total . ' Frw<br>';
                        }
                    endforeach; 
                    ?>
                    <hr style="border-top: 1px solid #000;">
                    <b><?php echo $procTotal; ?> Frw</b>
                </th>
            </tr>

            <!-- MEDICINES -->
            <tr>
                <th>Medicines</th>
                <th>
                    <?php 
                    $i = 0;
                    foreach ($data['medicines'] as $med): 
                        $i++;
                        echo '<b>' . $i . '- ' . htmlspecialchars($med['description']) . '</b>';
                        echo '<b>(<span style="color:green;">' . htmlspecialchars($med['posologie']) . '</span>)</b><br>';
                    endforeach; 
                    ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['medicines'] as $med): ?>
                        <?php echo htmlspecialchars($med['quantity']); ?><br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['medicines'] as $med): ?>
                        <?php echo htmlspecialchars($med['unityp']); ?> Frw<br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $medTotal = 0;
                    foreach ($data['medicines'] as $med): 
                        $total = $med['unityp'] * $med['quantity'];
                        $medTotal += $total;
                        echo $total . ' Frw<br>';
                    endforeach; 
                    ?>
                    <hr style="border-top: 1px solid #000;">
                    <b><?php echo $medTotal; ?> Frw</b>
                </th>
            </tr>

            <!-- AMBULANCE -->
            <?php if (!empty($data['ambulance'])): ?>
            <tr>
                <th>Ambulance</th>
                <th>
                    <?php 
                    $i = 0;
                    foreach ($data['ambulance'] as $amb): 
                        if ($amb['insured'] == 1) {
                            $i++;
                            echo '<b>' . $i . '- ' . htmlspecialchars($amb['act']) . '</b><br>';
                        }
                    endforeach; 
                    ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['ambulance'] as $amb): ?>
                        <?php if ($amb['insured'] == 1) echo htmlspecialchars($amb['quantity']) . ' KM<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['ambulance'] as $amb): ?>
                        <?php if ($amb['insured'] == 1) echo htmlspecialchars($amb['unityp']) . ' Frw<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $ambTotal = 0;
                    foreach ($data['ambulance'] as $amb): 
                        if ($amb['insured'] == 1) {
                            $total = $amb['unityp'] * $amb['quantity'];
                            $ambTotal += $total;
                            echo $total . ' Frw';
                        }
                    endforeach; 
                    ?>
                </th>
            </tr>
            <?php endif; ?>

            <!-- REFERRAL -->
            <tr>
                <th>Other/Autre</th>
                <th colspan="4">
                    <?php foreach ($data['referral'] as $ref): ?>
                        <i>- <?php echo htmlspecialchars($ref); ?></i><br>
                    <?php endforeach; ?>
                </th>
            </tr>

            <!-- TOTALS -->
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
                            <th colspan="15">Amount to be paid by RSSB-CBHI/Montant à payer par RSSB-CBHI </th>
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
							echo '&nbsp;&nbsp;<font color="blue">Signed</font>';
						else
							echo '&nbsp;&nbsp;<font color="red">No Signature</font>';
						?>
                    </div>

                    <!-- RIGHT SIDE: SIGNATURE IMAGE -->
                    <div>
                        <?php
						if ($retval && mysqli_num_rows($retval) > 0) {
							mysqli_data_seek($retval, 0);
							while ($row = mysqli_fetch_assoc($retval)) {
								$sign = $row['signature'];
								echo '<img style="width:120px; height:45px; border:0px solid #ccc;" 
                         src="' . $sign . '" />';
							}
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
			$imageSrc = '';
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


