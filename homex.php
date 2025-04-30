<?php
$title = "Register Patient";
include 'app/views/layouts/header.php';
session_start();
include 'link.php';
include 'encounters/hie_credential.php';

$insurances = $link->query("SELECT id, insurance FROM insurances");
$services = $link->query("SELECT id, service FROM services");
$sections = $link->query("SELECT fosaid FROM address");
$section = $sections->fetch_assoc();
$users = $_SESSION['user_id'] ?? '';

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
                        <button id="addPatientBtn" class="btn btn-primary float-md-right float-lg-right h4">+ ADD New
                            Patient</button>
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
                            <a class="nav-link text-primary" id="eligibility-tab" data-bs-toggle="tab"
                                href="#eligibility" role="tab" aria-controls="eligibility" aria-selected="false">
                                Eligibility
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-primary" id="new-service-tab" data-bs-toggle="tab"
                                href="#newService" role="tab" aria-controls="newService" aria-selected="false">
                                Get New Service
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body border border-primary" style="height:600px; overflow-y:auto; background:#daf0f0;">
                    <div class="tab-content" id="patientTabContent">

                        <!-- Existing Patients -->
                        <div class="tab-pane fade show active" id="existing" role="tabpanel"
                            aria-labelledby="existing-tab">
                            <div class="row mt-3" id="patientList">
                                <?php include 'app/views/list_patients.php'; ?>
                            </div>
                        </div>

                        <!-- Add New Patient -->
                        <div class="tab-pane fade" id="addPatient" role="tabpanel" aria-labelledby="add-patient-tab">
                            <div id="addPatientForm" onmousemove="compareInputs()">
                                <?php include 'app/views/register_patient.php'; ?>
                            </div>
                        </div>

                        <!-- Eligibility -->
                        <div class="tab-pane fade" id="eligibility" role="tabpanel" aria-labelledby="eligibility-tab">
                            <div class="row mt-3" id="patientList">
                                <?php include 'app/views/list_patients.php'; ?>
                            </div>
                        </div>

                        <!-- New Service -->
                        <div class="tab-pane fade" id="newService" role="tabpanel" aria-labelledby="new-service-tab">
                            <div class="p-3">
                                <h5> New Service</h5>
                                <div class="row mt-3" id="patientList">
                                    <?php include 'app/views/new_service.php'; ?>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <ul class="nav nav-tabs" id="myTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a class="nav-link active" id="existing-tab" data-bs-toggle="tab" href="#existing" role="tab"
                            aria-controls="existing" aria-selected="true">Existing Patients</a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" id="add-patient-tab" data-bs-toggle="tab" href="#addPatient" role="tab"
                            aria-controls="addPatient" aria-selected="false">Add New Patient</a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" id="eligibility-tab" data-bs-toggle="tab" href="#eligibility" role="tab"
                            aria-controls="eligibility" aria-selected="false">Eligibility</a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" id="new-service-tab" data-bs-toggle="tab" href="#newService" role="tab"
                            aria-controls="newService" aria-selected="false">New Service</a>
                    </li>
                </ul>

            </div>


            <!-- Get New Service -->
            <div class="tab-pane fade" id="newService" role="tabpanel" aria-labelledby="new-service-tab">
                <div class="p-3">
                    <h5> New Service</h5>
                    <div class="row mt-3" id="patientList">
                        <?php include 'app/views/list_patients.php'; ?>
                    </div>

                </div>

            </div>

        </div>
    </div>
    </div>


    </div>
    <?php if (!empty($error)) : ?>
    <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    </div>
    </div>
    <?php include 'app/views/layouts/footer.php'; ?>