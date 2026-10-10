<?php
error_reporting(1 | 0);
// ini_set('display_errors', 1);
error_reporting(1 | 0);
// ini_set('display_errors', 1);
$title = "Register Patient";
include __DIR__ . '/app/views/layouts/header.php';
session_start();
include __DIR__ . '/link.php';
include __DIR__ . '/encounters/hie_credential.php';
include_once __DIR__ . '/app/api/get_one_client_info.php';

if (!$_SESSION['name']) {
	header("Location: login.php");
	exit;
}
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
$insurances = $link->query("SELECT id, insurance FROM insurances");
$services = $link->query("SELECT id, service FROM services");
$sections = $link->query("SELECT fosaid FROM address");
$section = $sections->fetch_assoc();
$users = $_SESSION['user_id'] ?? '';
$offline = getOffline();
$online = $offline['offline'];
?>

<body>
    <div class="container-fluid bg-info" style="overflow-y:auto;">
        <div class="container pb-3">
            <!-- header section -->
            <?php
			require "php/header.php";
			createHeaderHome('home', 'Home', 'Insurance & UPID generate');
			$file = 'scrape_login/assets/' . DIRECTORY_SEPARATOR . 'familyInfo.json';
			$familyInfo = json_decode(file_get_contents('scrape_login/assets/familyInfo.json'));
			?>
            <!-- header section end -->
            <div class="card-header border border-primary">
                <div class="row">
                    <div class="col-12 col-md-3 col-lg-4">
                        <h4 class="text-left mx-3 text-primary">Register Patient</h4>
                    </div>
                    <div class="col-12 col-md-5">
                        <form class="row" method="POST" action=""
                            onsubmit="senddata(event);alert('You are logged in..!')">
                            <div class="col-sm-8 d-flex">
                                <label for="" class="mt-2 mx-2">Kwivuza</label>
                                <input type="text" class="form-control" placeholder="Tel" name="username" id="username"
                                    value="">
                                <input type="password" class="form-control ml-2" placeholder="Enter password"
                                    name="pswd" id="pswd" value="">
                            </div>
                            <div class="col-sm-1">
                                <button type="submit" id="login_btn" class="btn btn-primary">Login</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-12 col-md-3 col-lg-3">

                        <!-- <button id="addPatientBtn" class="btn btn-primary float-md-right float-lg-right h4">+ ADD New -->
                        <!-- Patient</button> -->
                    </div>
                </div>
            </div>

            <div class="card border-primary">
                <div class="card-header bg-white">
                    <ul class="nav nav-tabs card-header-tabs" id="patientTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active text-primary" id="existing-tab" data-bs-toggle="tab"
                                href="#existing" role="tab" aria-controls="existing" aria-selected="true">
                                Existing
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-primary" id="add-patient-tab" data-bs-toggle="tab"
                                href="#addPatient" role="tab" aria-controls="addPatient" aria-selected="false">
                                Add New Patient
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-primary" id="new-service-tab" data-bs-toggle="tab"
                                href="#newService" role="tab" aria-controls="newService" aria-selected="false">
                                Get New Service
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-primary" id="ncds-tab" data-bs-toggle="tab" href="#ncds" role="tab"
                                aria-controls="ncds" aria-selected="false">
                                NCDS Patients
                            </a>
                        </li>
                        <!-- ANC PATIENTS -->
                        <li class="nav-item">
                            <a class="nav-link text-primary" id="anc-tab" data-bs-toggle="tab" href="#anc" role="tab"
                                aria-controls="anc" aria-selected="false">
                                ANC Patients
                            </a>
                        </li>
                        <!-- Triage Tab -->
                        <li class="nav-item">
                            <a class="nav-link text-primary" id="triage-tab" data-bs-toggle="tab" href="#triage"
                                role="tab" aria-controls="triage" aria-selected="false">
                                Triage
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-primary" id="tp-nida-tab" data-bs-toggle="tab" href="#tpNida"
                                role="tab" aria-controls="tpNida" aria-selected="false">
                                Update UPID
                            </a>
                    </ul>
                </div>

                <div class="card-body border border-primary" style="height:600px; overflow-y:auto; background:#daf0f0;">
                    <div class="tab-content" id="patientTabContent">

                        <!-- Existing Patients -->
                        <div class="tab-pane fade show active" id="existing" role="tabpanel"
                            aria-labelledby="existing-tab">
                            <div class="row mt-3" id="existingPatientList">
                                <?php include __DIR__ . '/app/views/list_patients.php'; ?>
                            </div>
                        </div>

                        <!-- Add New Patient -->
                        <div class="tab-pane fade" id="addPatient" role="tabpanel" aria-labelledby="add-patient-tab">
                            <div id="addPatientForm" onmousemove="compareInputs()">
                                <?php include __DIR__ . '/app/views/register_patient.php'; ?>
                            </div>
                        </div>

                        <!-- New Service -->
                        <div class="tab-pane fade" id="newService" role="tabpanel" aria-labelledby="new-service-tab">
                            <div class="p-3">
                                <h5>New Service</h5>
                                <div class="row mt-3" id="newServicePatientList">
                                    <?php include __DIR__ . '/app/views/new_service.php'; ?>
                                </div>
                            </div>
                        </div>

                        <!-- NCDS Patients -->
                        <div class="tab-pane fade" id="ncds" role="tabpanel" aria-labelledby="ncds-tab">
                            <div class="p-3">
                                <h5>NCDS Patients</h5>
                                <div class="row mt-3" id="ncdsPatientList">
                                    <?php include __DIR__ . '/app/views/ncds_patients.php'; ?>
                                </div>
                            </div>
                        </div>
                        <!-- ANC Patients -->
                        <div class="tab-pane fade" id="anc" role="tabpanel" aria-labelledby="anc-tab">
                            <div class="p-3">
                                <h5>ANC Patients</h5>
                                <div class="row mt-3" id="ancPatientList">
                                    <?php include __DIR__ . '/app/views/anc_patients.php'; ?>
                                </div>
                            </div>
                        </div>
                        <!-- Triage Tab Content -->
                        <div class="tab-pane fade" id="triage" role="tabpanel" aria-labelledby="triage-tab">
                            <div class="p-3">
                                <h5>Triage</h5>
                                <div class="row mt-3" id="triageContent">
                                    <?php include __DIR__ . '/app/views/triage.php'; ?>
                                </div>
                            </div>
                        </div>
                        <!-- Update UPID for TP-NIDA Patients -->
                        <div class="tab-pane fade" id="tpNida" role="tabpanel" aria-labelledby="tp-nida-tab">
                            <div class="p-3">
                                <h5>Update UPID for TP-NIDA Patients</h5>
                                <div class="row mt-3" id="tpNidaContent">
                                    <?php include __DIR__ . '/kosora/update-existing_patient.php'; ?>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>
                <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

			</div>
		</div>
		<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>
