<?php
// homex.php — FINAL
// - MMI: success text ONLY in SweetAlert loader, then open modal with an inline OTP box
// - No separate “Verify OTP (MMI)” tab
// - RSSB/RAMA/CBHI unchanged (members modal)
// - No inline status message in the left panel

error_reporting(1 | 0);
$title = "Register Patient";

/* ===== session ===== */
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

/* ===== includes ===== */
include __DIR__ . '/app/views/layouts/header.php';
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

/* ===== data ===== */
$insurances = $link->query("SELECT id, insurance FROM insurances");
$services   = $link->query("SELECT id, service FROM services");
$stations    = $link->query("SELECT sector_id, sector FROM sectors_client");
$sections   = $link->query("SELECT fosaid FROM address");
$section    = $sections->fetch_assoc() ?: [];
$user       = $_SESSION['user_id'] ?? '';
$offline    = getOffline();
$online     = (int)($offline['offline'] ?? 0);

/* ===== robust BASE URL ===== */
$doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$dir = realpath(__DIR__);
if ($doc && $dir && strpos($dir, $doc) === 0) {
  $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen($doc)));
  $PHP_BASE = rtrim($rel, '/') . '/';
  if ($PHP_BASE === '//' || $PHP_BASE === '') $PHP_BASE = '/';
} else {
  $dirFromScript = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
  $PHP_BASE = ($dirFromScript === '' || $dirFromScript === '.') ? '/' : $dirFromScript . '/';
}

/* ===== origin ===== */
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$ORIGIN = $scheme . '://' . $host;

/* ===== RHIP Origin ===== */
$RHIP_ORIGIN = defined('RHIP_ORIGIN') ? RHIP_ORIGIN : ($_SERVER['RHIP_ORIGIN'] ?? 'http://localhost');
?>
<script>
(function() {
    const ORIGIN = <?= json_encode($ORIGIN) ?>;
    const BASE = <?= json_encode($PHP_BASE) ?>;
    const ROOT = ORIGIN + (BASE.startsWith('/') ? BASE : ('/' + BASE));

    window.API = {
        rssbLookup: ROOT + 'app/api/rssb_lookup.php',
        mmiLookup: ROOT + 'app/api/mmi_lookup.php',
        mmiVerify: ROOT + 'app/api/mmi_verify_otp.php',
        mmiReception: ROOT + 'app/api/mmi_patient_reception.php',
        getServices: ROOT + 'app/api/get_services.php',
        nidaLookup1: ROOT + 'app/api/nida_lookup.php',
        nidaLookup2: ROOT + 'app/api/get_one_client_info.php',
        nidaLookup3: ROOT + 'app/api/nida_by_nid.php',
        ROOT,
        rhipOrigin: <?= json_encode($RHIP_ORIGIN) ?>
    };
    window.base_url = BASE;
})();
</script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<body>
    <!-- <div class="container-scroller mx-1 px-1 bg-danger"> -->
    <div class="container p-2 bg-info">
        <div class="card" style="min-height: 130vh; background-color: #EFEFEF;width:100%;">
            <div class="card-header">
                <!-- header section -->
                <?php
        require "php/header.php";
        createHeaderHome('home', 'Home', 'Insurance & UPID generate');
        $file = 'scrape_login/assets/' . DIRECTORY_SEPARATOR . 'familyInfo.json';
        $familyInfo = json_decode(file_get_contents('scrape_login/assets/familyInfo.json'));
        ?>
            </div>
            <div class="card-body">
                <div class="row border border-primary rounded p-2 mb-2">
                    <div class="col-12 col-md-3 col-lg-4 mb-2 p-2 border-bottom border-primary"
                        style="background-color: #D6E4FF;">
                        <h4 class="text-left mx-3 text-primary">Register Patient</h4>
                    </div>
                    <div class="col-12 col-md-3 col-lg-3 mb-2 border-bottom border-primary"
                        style="background-color: #D6E4FF;">

                        <!-- <button id="addPatientBtn" class="btn btn-primary float-md-right float-lg-right h4">+ ADD New -->
                        <!-- Patient</button> -->
                    </div>
                    <div class="col-12 col-md-5 mb-2 p-2 border-bottom border-primary rounded-end"
                        style="background-color: #D6E4FF;">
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

                    <div class="col-12 col-md-12 col-lg-12">
                        <ul class="nav nav-tabs my-2" id="patientTabs" role="tablist">

                            <li class="nav-item">
                                <a class="nav-link active text-primary border border-primary mx-1 bg-light"
                                    id="add-patient-tab" data-bs-toggle="tab" href="#addPatient" role="tab"
                                    aria-controls="addPatient" aria-selected="false">
                                    Add New Patient
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="existing-tab"
                                    data-bs-toggle="tab" href="#existing" role="tab" aria-controls="existing"
                                    aria-selected="true">
                                    Existing
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-primary border border-primary mx-1 bg-light"
                                    id="new-service-tab" data-bs-toggle="tab" href="#newService" role="tab"
                                    aria-controls="newService" aria-selected="false">
                                    Get New Service
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="ncds-tab"
                                    data-bs-toggle="tab" href="#ncds" role="tab" aria-controls="ncds"
                                    aria-selected="false">
                                    NCDS Patients
                                </a>
                            </li>
                            <!-- ANC PATIENTS -->
                            <li class="nav-item">
                                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="anc-tab"
                                    data-bs-toggle="tab" href="#anc" role="tab" aria-controls="anc"
                                    aria-selected="false">
                                    ANC Patients
                                </a>
                            </li>
                            <!-- Triage Tab -->
                            <li class="nav-item">
                                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="triage-tab"
                                    data-bs-toggle="tab" href="#triage" role="tab" aria-controls="triage"
                                    aria-selected="false">
                                    Triage
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-primary border border-primary mx-1 bg-light" id="tp-nida-tab"
                                    data-bs-toggle="tab" href="#tpNida" role="tab" aria-controls="tpNida"
                                    aria-selected="false">
                                    Update UPID
                                </a>
                        </ul>
                        <div class="tab-content w-100 p-2 bg-light border border-secondary m-1 rounded"
                            id="patientTabContent">

                            <!-- Add New Patient  onmousemove="compareInputs()" -->
                            <div class="tab-pane fade show active " id="addPatient" role="tabpanel"
                                aria-labelledby="add-patient-tab">
                                <div id="addPatientForm">
                                    <?php include __DIR__ . '/app/views/forms/registration.php'; ?>
                                </div>
                            </div>

                            <!-- Existing Patients -->
                            <div class="tab-pane fade" id="existing" role="tabpanel" aria-labelledby="existing-tab">
                                <div class="col-12" id="existingPatientList">
                                    <?php include __DIR__ . '/app/views/list_patients.php'; ?>
                                </div>
                            </div>

                            <!-- New Service -->
                            <div class="tab-pane fade" id="newService" role="tabpanel"
                                aria-labelledby="new-service-tab">
                                <div class="p-3">
                                    <h5>New Service</h5>
                                    <div class="col-12" id="newServicePatientList">
                                        <?php include __DIR__ . '/app/views/new_service.php'; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- NCDS Patients -->
                            <div class="tab-pane fade" id="ncds" role="tabpanel" aria-labelledby="ncds-tab">
                                <div class="p-3">
                                    <h5>NCDS Patients</h5>
                                    <div class="col-12" id="ncdsPatientList">
                                        <?php include __DIR__ . '/app/views/ncds_patients.php'; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- ANC Patients -->
                            <div class="tab-pane fade" id="anc" role="tabpanel" aria-labelledby="anc-tab">
                                <div class="p-3">
                                    <h5>ANC Patients</h5>
                                    <div class="col-12" id="ancPatientList">
                                        <?php include __DIR__ . '/app/views/anc_patients.php'; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Triage Tab Content -->
                            <div class="tab-pane fade" id="triage" role="tabpanel" aria-labelledby="triage-tab">
                                <div class="p-3">
                                    <h5>Triage</h5>
                                    <div class="col-12" id="triageContent">
                                        <?php include __DIR__ . '/app/views/triage.php'; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Update UPID for TP-NIDA Patients -->
                            <div class="tab-pane fade" id="tpNida" role="tabpanel" aria-labelledby="tp-nida-tab">
                                <div class="p-3">
                                    <h5>Update UPID for TP-NIDA Patients</h5>
                                    <div class="col-12" id="tpNidaContent">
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
        </div>
    </div>
</body>
<script src="app/views/js/register_patient.js"></script>
<script src="app/views/js/locations.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>