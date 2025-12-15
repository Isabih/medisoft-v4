<!DOCTYPE html>
<html lang="en">
<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
error_reporting(1 | 0);
session_start();
if (!$_SESSION['valid_user']) {
<<<<<<< HEAD
	header("Location: ../login.php");
	exit;
=======
  header("Location: ../login.php");
  exit;
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
}
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
<<<<<<< HEAD
	$session_life = time() - $_SESSION['timeout'];
	if ($session_life > $idletime) {
		header("Location: ../logout.php");
	}
=======
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: ../logout.php");
  }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
}
$_SESSION['timeout'] = time();
////////////////////////
$date    = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code    = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = $_GET['service'] ?? null;


include '../link.php';
include __DIR__ . '/../link_base_url.php';
include __DIR__ . '/../link2.php'; // uses your Database class

include_once('../app/api/get_one_client_info.php');

$client = getClientInfo($code);
include __DIR__ . '../services/orientation.php';

$patient_id = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service_name = htmlspecialchars($client['service']);
include 'php/fun-opd.php';
?>

<head>
<<<<<<< HEAD
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="../labour-guide/labour.css">
  <link rel="stylesheet" href="css/accordion.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="../app/views/js/manage_consult.js"></script>

  <script src="js/opd.js"></script>
  <title>Medisoft Maternity</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    .mini-feedback {
      font-size: 12px;
    }

    .ts-dropdown {
      background-color: white !important;
      border: 1px solid #ccc;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15);
      z-index: 1050 !important;
      /* Do NOT override position */
    }

    .input_vitals {
      width: 55px;
      padding: 2px;
      border-radius: 5px;
      border: 1px solid #92f;
    }
  </style>
  <script>
    const base_url = "<?= BASE_URL ?>";
  </script>
</head>

<body>
  <!-- Hidden context for JS (used by auto-save/retrieve) -->
  <input type="hidden" id="client_id" value="<?= htmlspecialchars($code ?? '') ?>">
  <input type="hidden" id="service" value="<?= htmlspecialchars($service ?? '') ?>">
  <input type="hidden" id="record_date" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

  <div class="container-fluid">
    <div class="card-body" style="background-color: #EFEFEF;">
      <?php require_once __DIR__ . '/sections/navbar.php'; ?>
      <div class="row">
        <div class="col-md-12 rounded" style="background-color: #6be3e9;">
          <div class="row h5 bg-light m-2 border border-light p-2 rounded">
            <?php
=======
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="../labour-guide/labour.css">
    <link rel="stylesheet" href="css/accordion.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../app/views/js/manage_consult.js"></script>

    <script src="js/opd.js"></script>
    <title>Medisoft Maternity</title>
    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }

    .mini-feedback {
        font-size: 12px;
    }

    .ts-dropdown {
        background-color: white !important;
        border: 1px solid #ccc;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15);
        z-index: 1050 !important;
        /* Do NOT override position */
    }

    .input_vitals {
        width: 55px;
        padding: 2px;
        border-radius: 5px;
        border: 1px solid #92f;
    }
    </style>
    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
</head>

<body>
    <!-- Hidden context for JS (used by auto-save/retrieve) -->
    <input type="hidden" id="client_id" value="<?= htmlspecialchars($code ?? '') ?>">
    <input type="hidden" id="service" value="<?= htmlspecialchars($service ?? '') ?>">
    <input type="hidden" id="record_date" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

    <div class="container-fluid">
        <div class="card-body" style="background-color: #EFEFEF;">
            <?php require_once __DIR__ . '/sections/navbar.php'; ?>
            <div class="row">
                <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                    <div class="row h5 bg-light m-2 border border-light p-2 rounded">
                        <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
            require_once __DIR__ . '/sections/patient.php';
            $date_opd = $date;
            $period = date('F-Y', strtotime($date));
            ?>
<<<<<<< HEAD
          </div>

          <div class="col-md-12 rounded" style="background-color: #6be3e9;">
            <div class="row my-1 h6 bg-light border border-light p-2 rounded">
              <?php
=======
                    </div>

                    <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                        <div class="row my-1 h6 bg-light border border-light p-2 rounded">
                            <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              include 'zone.php';
              include 'input_vitals.php';
              ?>

<<<<<<< HEAD
              <?php //include_once(__DIR__ . '/../app/views/mate_form.php'); 
              ?>
            </div>
          </div>

          <div class="row m-2 d-flex justify-content-between align-items-center rounded">
            <?php if(!empty($client)){include __DIR__ . '/./plaintes.php';}else echo ""; ?>
            <div class="col-md-5 p-2 rounded text-center">
              <?php echo 'Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )'; ?>
            </div>
          </div>
        </div>

        <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
          <?php require_once __DIR__ . '/sections/doctor-notes.php'; ?>
        </div>

        <?php
=======
                            <?php //include_once(__DIR__ . '/../app/views/mate_form.php'); 
              ?>
                        </div>
                    </div>

                    <div class="row m-2 d-flex justify-content-between align-items-center rounded">
                        <?php if (!empty($client)) {
              include __DIR__ . '/./plaintes.php';
            } else echo ""; ?>
                        <div class="col-md-5 p-2 rounded text-center">
                            <?php echo 'Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )'; ?>
                        </div>
                    </div>
                </div>

                <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel"
                    aria-hidden="true">
                    <?php require_once __DIR__ . '/sections/doctor-notes.php'; ?>
                </div>

                <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
        require_once __DIR__ . '/../app/rhie/history_popup.php';
        // require_once __DIR__ . '/sections/followup.php';
        ?>



<<<<<<< HEAD
        <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
          <div class="row">
            <div class="col-md-2">
              <?php
=======
                <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
                    <div class="row">
                        <div class="col-md-2">
                            <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              echo '<span class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">';
              if (($_GET['service'] ?? null) == 10) {
                echo '';
              } else {
                echo '<font size=2 color=white>Should be in </font>' . $service_name;
              }
              echo '</span>';
              ?>
<<<<<<< HEAD
            </div>
            <div class="col-md-9 d-flex justify-content-end flex-wrap">
              <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History
                (RHIE)</button>
              <!-- <button class="btn btn-outline-dark position-relative m-2" onclick="openPopupNCDs()">Follow Up</button> -->
              <a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank"
                class="btn btn-secondary position-relative m-2">Fiche MUSA</a>
              <!-- <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche du Mate</a> -->
              <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank"
                class="btn btn-secondary position-relative m-2">Fiche du Patient</a>
              <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank"
                class="btn btn-secondary position-relative m-2">Fiche du Maternite</a>
              <button class="btn btn-info position-relative m-2" data-bs-toggle="modal"
                data-bs-target="#drsNoteModal">Dr's Note</button>
              <button class="btn btn-info position-relative m-2">Edit</button>
              <button class="btn btn-warning position-relative m-2">Complete</button>
            </div>
          </div>
        </div>

        <div class="col-md-12 mt-1 mx-1">
          <div class="d-flex align-items-start">
            <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist"
              aria-orientation="vertical" style="width: 20%;">
              <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>

              <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                aria-selected="true">
                Consultation (drugs,acts,diag,..)
              </button>
              <!-- Mother Dashboard -->
              <button class="nav-link mb-1" id="v-mothers-details-tab" data-bs-toggle="pill"
                data-bs-target="#v-mothers-details" type="button" role="tab" aria-controls="v-mothers-details"
                aria-selected="false">
                Mother's Details
              </button>
              <button class="nav-link mb-1" id="v-hospital-tab" data-bs-toggle="pill" data-bs-target="#v-hospital"
                type="button" role="tab" aria-controls="v-hospital" aria-selected="false">
                Hospitalization
              </button>


              <button class="nav-link mb-1" id="v-delivery-tab" data-bs-toggle="pill" data-bs-target="#v-delivery"
                type="button" role="tab" aria-controls="v-delivery" aria-selected="false">
                Delivery
              </button>

              <button class="nav-link mb-1" id="v-newborn-tab" data-bs-toggle="pill" data-bs-target="#v-newborn"
                type="button" role="tab" aria-controls="v-newborn" aria-selected="false">
                Newborn Details
              </button>



              <button class="nav-link mb-1" id="v-postnatals-tab" data-bs-toggle="pill" data-bs-target="#v-postnatals"
                type="button" role="tab" aria-controls="v-postnatals" aria-selected="false">
                Postnatal Consultation
              </button>
              <!--progress Note-->
              <button class="nav-link mb-1" id="v-pronote-tab" data-bs-toggle="pill" data-bs-target="#v-pronote"
                type="button" role="tab" aria-controls="v-pronote" aria-selected="false">
                progress Note
              </button>

              <button class="nav-link mb-1" id="v-discharge-tab" data-bs-toggle="pill" data-bs-target="#v-discharge"
                type="button" role="tab" aria-controls="v-discharge" aria-selected="false">
                Discharge
              </button>


              <div id="fpFeedFeedback" class="mini-feedback mt-2"></div>
            </div>

            <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent" style="width: 100%;">
              <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                aria-labelledby="v-pills-home-tab">
                <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
                <div class="border border-danger mt-5 shadow rounded">
                  <?php
                  require_once __DIR__ . '/../app/views/manage_invoice.php';
                  ?>
                </div>
              </div>

              <div class="tab-pane fade" id="v-discharge" role="tabpanel" aria-labelledby="v-discharge-tab"
                style="height: auto;">
                <section class="questions"><?php include '../labour-guide/discharge.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-postnatals" role="tabpanel" aria-labelledby="v-postnatals-tab"
                style="height: auto;">
                <section class="questions"><?php include '../labour-guide/postnatals.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-mother" role="tabpanel" aria-labelledby="v-mother-tab"
                style="height: auto;">
                <section class="questions"><?php include './mother_dashboard.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-mothers-details" role="tabpanel" aria-labelledby="v-mothers-details-tab"
                style="height: auto;">
                <section class="questions"><?php include '../labour-guide/mothers-details.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-hospital" role="tabpanel" aria-labelledby="v-hospital-tab"
                style="height: auto;">
                <section class="questions"><?php include '../labour-guide/hospitalization.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-delivery" role="tabpanel" aria-labelledby="v-delivery-tab"
                style="height: auto;">
                <section class="questions"><?php include '../labour-guide/delivery.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-newborn" role="tabpanel" aria-labelledby="v-newborn-tab"
                style="height: auto;">
                <section class="questions"><?php include '../labour-guide/newborn.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-postnatal" role="tabpanel" aria-labelledby="v-postnatal-tab"
                style="height: auto;">
                <section class="questions"><?php include '../labour-guide/postnatal.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-pronote" role="tabpanel" aria-labelledby="v-pronote-tab"
                style="height: auto;">
                <section class="questions"><?php include '../labour-guide/progress_note.php' ?></section>
              </div>
              <div class="border border-danger mt-5 shadow rounded">
                <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
              </div>
            </div>
          </div>
        </div>

      </div> <!-- /row -->
    </div> <!-- /card-body -->
  </div> <!-- /container-fluid -->
=======
                        </div>
                        <div class="col-md-9 d-flex justify-content-end flex-wrap">
                            <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History
                                (RHIE)</button>
                            <!-- <button class="btn btn-outline-dark position-relative m-2" onclick="openPopupNCDs()">Follow Up</button> -->
                            <a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank"
                                class="btn btn-secondary position-relative m-2">Fiche MUSA</a>
                            <!-- <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche du Mate</a> -->
                            <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank"
                                class="btn btn-secondary position-relative m-2">Fiche du Patient</a>
                            <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank"
                                class="btn btn-secondary position-relative m-2">Fiche du Maternite</a>
                            <button class="btn btn-info position-relative m-2" data-bs-toggle="modal"
                                data-bs-target="#drsNoteModal">Dr's Note</button>
                            <button class="btn btn-info position-relative m-2">Edit</button>
                            <button class="btn btn-warning position-relative m-2">Complete</button>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 mt-1 mx-1">
                    <div class="d-flex align-items-start">
                        <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist"
                            aria-orientation="vertical" style="width: 20%;">
                            <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>

                            <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                                aria-selected="true">
                                Consultation (drugs,acts,diag,..)
                            </button>
                            <!-- Mother Dashboard -->
                            <button class="nav-link mb-1" id="v-mothers-details-tab" data-bs-toggle="pill"
                                data-bs-target="#v-mothers-details" type="button" role="tab"
                                aria-controls="v-mothers-details" aria-selected="false">
                                Mother's Details
                            </button>
                            <button class="nav-link mb-1" id="v-hospital-tab" data-bs-toggle="pill"
                                data-bs-target="#v-hospital" type="button" role="tab" aria-controls="v-hospital"
                                aria-selected="false">
                                Hospitalization
                            </button>


                            <button class="nav-link mb-1" id="v-delivery-tab" data-bs-toggle="pill"
                                data-bs-target="#v-delivery" type="button" role="tab" aria-controls="v-delivery"
                                aria-selected="false">
                                Delivery
                            </button>
                            <button class="nav-link mb-1" id="v-investigation-tab" data-bs-toggle="pill"
                                data-bs-target="#v-investigation" type="button" role="tab"
                                aria-controls="v-investigation" aria-selected="false">
                                Investigation
                            </button>

                            <button class="nav-link mb-1" id="v-newborn-tab" data-bs-toggle="pill"
                                data-bs-target="#v-newborn" type="button" role="tab" aria-controls="v-newborn"
                                aria-selected="false">
                                Newborn Details
                            </button>



                            <button class="nav-link mb-1" id="v-postnatals-tab" data-bs-toggle="pill"
                                data-bs-target="#v-postnatals" type="button" role="tab" aria-controls="v-postnatals"
                                aria-selected="false">
                                Postnatal Consultation
                            </button>
                            <!--progress Note-->
                            <button class="nav-link mb-1" id="v-pronote-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pronote" type="button" role="tab" aria-controls="v-pronote"
                                aria-selected="false">
                                progress Note
                            </button>

                            <button class="nav-link mb-1" id="v-discharge-tab" data-bs-toggle="pill"
                                data-bs-target="#v-discharge" type="button" role="tab" aria-controls="v-discharge"
                                aria-selected="false">
                                Discharge
                            </button>


                            <div id="fpFeedFeedback" class="mini-feedback mt-2"></div>
                        </div>

                        <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent" style="width: 100%;">
                            <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                                aria-labelledby="v-pills-home-tab">
                                <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
                                <div class="border border-danger mt-5 shadow rounded">
                                    <?php
                  require_once __DIR__ . '/../app/views/manage_invoice.php';
                  ?>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="v-discharge" role="tabpanel"
                                aria-labelledby="v-discharge-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/discharge.php' ?></section>
                            </div>

                            <div class="tab-pane fade" id="v-postnatals" role="tabpanel"
                                aria-labelledby="v-postnatals-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/postnatals.php' ?></section>
                            </div>

                            <div class="tab-pane fade" id="v-mother" role="tabpanel" aria-labelledby="v-mother-tab"
                                style="height: auto;">
                                <section class="questions"><?php include './mother_dashboard.php' ?></section>
                            </div>

                            <div class="tab-pane fade" id="v-mothers-details" role="tabpanel"
                                aria-labelledby="v-mothers-details-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/mothers-details.php' ?>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-hospital" role="tabpanel" aria-labelledby="v-hospital-tab"
                                style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/hospitalization.php' ?>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-delivery" role="tabpanel" aria-labelledby="v-delivery-tab"
                                style="height: auto;">

                                <section class="questions"><?php include '../labour-guide/delivery.php' ?></section>
                            </div>
                            <div class="tab-pane fade" id="v-investigation" role="tabpanel"
                                aria-labelledby="v-investigation-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/investigation.php' ?>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-newborn" role="tabpanel" aria-labelledby="v-newborn-tab"
                                style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/newborn.php' ?></section>
                            </div>
                            <div class="tab-pane fade" id="v-postnatal" role="tabpanel"
                                aria-labelledby="v-postnatal-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/postnatal.php' ?></section>
                            </div>
                            <div class="tab-pane fade" id="v-pronote" role="tabpanel" aria-labelledby="v-pronote-tab"
                                style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/progress_note.php' ?>
                                </section>
                            </div>
                            <div class="border border-danger mt-5 shadow rounded">
                                <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div> <!-- /row -->
        </div> <!-- /card-body -->
    </div> <!-- /container-fluid -->
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

</body>

<script>
<<<<<<< HEAD
  (() => {
=======
(() => {
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    console.log("✅ Autosave script initialized");

    const patientIdEl = document.getElementById('patient_id');
    const patientId = patientIdEl ? patientIdEl.value : null;

    const entryIdEl = document.getElementById('entry_id');
    const saveBadge = document.getElementById('saveBadge');
    const toastContainer = document.getElementById('toastContainer');
    const ENDPOINT = new URL('../labour-guide/save_field_maternity.php', window.location.href).toString();

    if (!entryIdEl) {
<<<<<<< HEAD
      console.error("❌ Missing #entry_id element. Aborting autosave.");
      return;
    }
    if (!patientId) {
      console.error("❌ Missing #patient_id value. Autosave will not work.");
    }
    if (!toastContainer) {
      console.warn("⚠️ Toast container #toastContainer not found. Toasts will not be shown.");
=======
        console.error("❌ Missing #entry_id element. Aborting autosave.");
        return;
    }
    if (!patientId) {
        console.error("❌ Missing #patient_id value. Autosave will not work.");
    }
    if (!toastContainer) {
        console.warn("⚠️ Toast container #toastContainer not found. Toasts will not be shown.");
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }

    const entryId = entryIdEl.value;
    const autosaveInputs = document.querySelectorAll('.autosave');
    const totalFields = autosaveInputs.length;

    const touchedFields = new Set();
    const savedData = {};

    // Utility: Calculate EDD from LMP (+280 days)
    const calculateEDD = (lmpDateStr) => {
<<<<<<< HEAD
      const lmpDate = new Date(lmpDateStr);
      if (isNaN(lmpDate)) return '';
      lmpDate.setDate(lmpDate.getDate() + 280);
      return lmpDate.toISOString().split('T')[0];
=======
        const lmpDate = new Date(lmpDateStr);
        if (isNaN(lmpDate)) return '';
        lmpDate.setDate(lmpDate.getDate() + 280);
        return lmpDate.toISOString().split('T')[0];
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    };

    // Utility: Calculate Gestational Age in weeks from LMP to today
    const calculateGestationalAgeWeeks = (lmpStr) => {
<<<<<<< HEAD
      if (!lmpStr) return '';
      const lmpDate = new Date(lmpStr);
      if (isNaN(lmpDate)) return '';

      const today = new Date();
      const diffTime = today - lmpDate;  // milliseconds difference
      if (diffTime < 0) return ''; // LMP can't be in the future

      const diffDays = diffTime / (1000 * 60 * 60 * 24);
      const weeks = Math.floor(diffDays / 7);
      return weeks.toString();
    };

    const showToast = (message, type = 'success') => {
      if (!toastContainer) return;
      const toast = document.createElement('div');
      toast.className = `toast align-items-center text-bg-${type} border-0 show m-1`;
      toast.setAttribute('role', 'alert');
      toast.innerHTML = `
=======
        if (!lmpStr) return '';
        const lmpDate = new Date(lmpStr);
        if (isNaN(lmpDate)) return '';

        const today = new Date();
        const diffTime = today - lmpDate; // milliseconds difference
        if (diffTime < 0) return ''; // LMP can't be in the future

        const diffDays = diffTime / (1000 * 60 * 60 * 24);
        const weeks = Math.floor(diffDays / 7);
        return weeks.toString();
    };

    const showToast = (message, type = 'success') => {
        if (!toastContainer) return;
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-bg-${type} border-0 show m-1`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    <div class="d-flex">
      <div class="toast-body">${message}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>`;
<<<<<<< HEAD
      toastContainer.appendChild(toast);
      setTimeout(() => toast.remove(), 3000);
    };

    const updateBadge = (text, type) => {
      if (!saveBadge) return;
      saveBadge.textContent = text;
      saveBadge.className = `badge bg-${type}`;
    };

    const saveField = async (field, value) => {
      if (!patientId) {
        console.warn("🚨 Cannot save3: patient ID is missing.");
        return;
      }

      console.log(`💾 Savingttt: ${field} =`, value);

      try {
        const response = await fetch(ENDPOINT, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            patient_id: patientId,
            field: field,
            value: value
          })
        });

        const result = await response.json();
        console.log("📬 Server response:", result);

        if (result.ok) {
          updateBadge('Saved', 'success');
          savedData[field] = value;
          showToast(`Saved: ${field}`, 'success');
        } else {
          updateBadge('Error', 'danger');
          showToast(`Failed to save ${field}: ${result.error || 'Unknown error'}`, 'danger');
        }
      } catch (err) {
        console.error("🚨 Save failed:", err);
        updateBadge('Error', 'danger');
        showToast('Network or server error while saving.', 'danger');
      }
    };

    const checkIfAllTouched = () => {
      if (touchedFields.size === totalFields) {
        console.log("🎉 All fields have been interacted with. Saved data summary:");
        console.table(savedData);
      }
    };

    autosaveInputs.forEach(input => {
      const field = input.dataset.field;
      if (!field) {
        console.warn("⚠️ Skipping element without data-field attribute:", input);
        return;
      }

      input.addEventListener('blur', async () => {
        touchedFields.add(field);

        let value;
        if (input.type === 'checkbox') {
          value = input.checked ? '1' : '0';
        } else if (input.type === 'radio') {
          if (!input.checked) return;
          value = input.value;
        } else {
          value = input.value.trim();
        }

        if (value !== '') {
          await saveField(field, value);

          if (field === 'lmp') {
            const edd = calculateEDD(value);
            const eddInput = document.getElementById('edd');
            if (edd && eddInput) {
              eddInput.value = edd;
              setTimeout(() => eddInput.dispatchEvent(new Event('blur')), 50);
            }

            const gestAgeWeeks = calculateGestationalAgeWeeks(value);
            const gestAgeInput = document.getElementById('gestational_age_weeks');
            if (gestAgeWeeks && gestAgeInput) {
              gestAgeInput.value = gestAgeWeeks;
              setTimeout(() => gestAgeInput.dispatchEvent(new Event('blur')), 50);
            }
          }
        } else {
          console.warn(`⚠️ Field "${field}" is empty on blur.`);
        }
        checkIfAllTouched();
      });
    });

    window.addEventListener('DOMContentLoaded', () => {
      const lmpInput = document.getElementById('lmp');
      const eddInput = document.getElementById('edd');
      const gestAgeInput = document.getElementById('gestational_age_weeks');

      if (lmpInput && lmpInput.value) {
        const edd = calculateEDD(lmpInput.value);
        if (edd && eddInput) {
          eddInput.value = edd;
          setTimeout(() => eddInput.dispatchEvent(new Event('blur')), 50);
        }
        const gestAgeWeeks = calculateGestationalAgeWeeks(lmpInput.value);
        if (gestAgeWeeks && gestAgeInput) {
          gestAgeInput.value = gestAgeWeeks;
          setTimeout(() => gestAgeInput.dispatchEvent(new Event('blur')), 50);
        }
      }
    });
  })();
</script>
<!-- hospitalization -->
<script>
  function bindAutosaveListeners() {
    document.querySelectorAll('.autosave').forEach(input => {
      if (!input.dataset.bound) {
        input.dataset.bound = "true"; // prevent re-binding

        input.addEventListener('blur', function () {
          const field = this.dataset.field;
          const value = this.value.trim();
          if (!field || value === '') return;

          const patientId = document.getElementById('patient_id')?.value;
          if (!patientId) return;

          fetch('../labour-guide/save_field_maternity.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ patient_id: patientId, field, value })
          }).then(res => res.json())
            .then(data => {
              if (data.ok) {
                console.log(`✅ Saved ${field}: ${value}`);
              } else {
                console.error(`❌ Failed to save ${field}:`, data.error);
              }
            }).catch(err => {
              console.error('🚨 Error during autosave:', err);
            });
        });
      }
    });
  }

  // Bind on page load
  document.addEventListener('DOMContentLoaded', () => {
    bindAutosaveListeners();
    updateTableJsonFields();
  });

=======
        toastContainer.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    };

    const updateBadge = (text, type) => {
        if (!saveBadge) return;
        saveBadge.textContent = text;
        saveBadge.className = `badge bg-${type}`;
    };

    const saveField = async (field, value) => {
        if (!patientId) {
            console.warn("🚨 Cannot save3: patient ID is missing.");
            return;
        }

        console.log(`💾 Savingttt: ${field} =`, value);

        try {
            const response = await fetch(ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    patient_id: patientId,
                    field: field,
                    value: value
                })
            });

            const result = await response.json();
            console.log("📬 Server response:", result);

            if (result.ok) {
                updateBadge('Saved', 'success');
                savedData[field] = value;
                showToast(`Saved: ${field}`, 'success');
            } else {
                updateBadge('Error', 'danger');
                showToast(`Failed to save ${field}: ${result.error || 'Unknown error'}`, 'danger');
            }
        } catch (err) {
            console.error("🚨 Save failed:", err);
            updateBadge('Error', 'danger');
            showToast('Network or server error while saving.', 'danger');
        }
    };

    const checkIfAllTouched = () => {
        if (touchedFields.size === totalFields) {
            console.log("🎉 All fields have been interacted with. Saved data summary:");
            console.table(savedData);
        }
    };

    autosaveInputs.forEach(input => {
        const field = input.dataset.field;
        if (!field) {
            console.warn("⚠️ Skipping element without data-field attribute:", input);
            return;
        }

        input.addEventListener('blur', async () => {
            touchedFields.add(field);

            let value;
            if (input.type === 'checkbox') {
                value = input.checked ? '1' : '0';
            } else if (input.type === 'radio') {
                if (!input.checked) return;
                value = input.value;
            } else {
                value = input.value.trim();
            }

            if (value !== '') {
                await saveField(field, value);

                if (field === 'lmp') {
                    const edd = calculateEDD(value);
                    const eddInput = document.getElementById('edd');
                    if (edd && eddInput) {
                        eddInput.value = edd;
                        setTimeout(() => eddInput.dispatchEvent(new Event('blur')), 50);
                    }

                    const gestAgeWeeks = calculateGestationalAgeWeeks(value);
                    const gestAgeInput = document.getElementById('gestational_age_weeks');
                    if (gestAgeWeeks && gestAgeInput) {
                        gestAgeInput.value = gestAgeWeeks;
                        setTimeout(() => gestAgeInput.dispatchEvent(new Event('blur')), 50);
                    }
                }
            } else {
                console.warn(`⚠️ Field "${field}" is empty on blur.`);
            }
            checkIfAllTouched();
        });
    });

    window.addEventListener('DOMContentLoaded', () => {
        const lmpInput = document.getElementById('lmp');
        const eddInput = document.getElementById('edd');
        const gestAgeInput = document.getElementById('gestational_age_weeks');

        if (lmpInput && lmpInput.value) {
            const edd = calculateEDD(lmpInput.value);
            if (edd && eddInput) {
                eddInput.value = edd;
                setTimeout(() => eddInput.dispatchEvent(new Event('blur')), 50);
            }
            const gestAgeWeeks = calculateGestationalAgeWeeks(lmpInput.value);
            if (gestAgeWeeks && gestAgeInput) {
                gestAgeInput.value = gestAgeWeeks;
                setTimeout(() => gestAgeInput.dispatchEvent(new Event('blur')), 50);
            }
        }
    });
})();
</script>
<!-- hospitalization -->
<script>
function bindAutosaveListeners() {
    document.querySelectorAll('.autosave').forEach(input => {
        if (!input.dataset.bound) {
            input.dataset.bound = "true"; // prevent re-binding

            input.addEventListener('blur', function() {
                const field = this.dataset.field;
                const value = this.value.trim();
                if (!field || value === '') return;

                const patientId = document.getElementById('patient_id')?.value;
                if (!patientId) return;

                fetch('../labour-guide/save_field_maternity.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            patient_id: patientId,
                            field,
                            value
                        })
                    }).then(res => res.json())
                    .then(data => {
                        if (data.ok) {
                            console.log(`✅ Saved ${field}: ${value}`);
                        } else {
                            console.error(`❌ Failed to save ${field}:`, data.error);
                        }
                    }).catch(err => {
                        console.error('🚨 Error during autosave:', err);
                    });
            });
        }
    });
}

// Bind on page load
document.addEventListener('DOMContentLoaded', () => {
    bindAutosaveListeners();
    updateTableJsonFields();
});
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
</script>

<!-- newborn -->
<script>
<<<<<<< HEAD
  document.addEventListener('DOMContentLoaded', function () {
=======
document.addEventListener('DOMContentLoaded', function() {
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    const showFormBtn = document.getElementById('showNewbornFormBtn');
    const formCard = document.getElementById('newbornAddForm');
    const saveBtn = document.getElementById('saveNewbornRecordBtn');
    const cancelBtn = document.getElementById('cancelNewbornFormBtn');
    const tableBody = document.getElementById('newbornTableBody');
    const patientId = document.getElementById('patient_id').value.trim();
    let editingId = null; // Track record being edited

    // --- Load newborn records ---
    async function loadNewborns() {
<<<<<<< HEAD
      if (!patientId) return;

      try {
        const res = await fetch(`../labour-guide/fetch_newborns.php?patient_id=${patientId}`);
        const data = await res.json();

        if (data.status === 'success') {
          tableBody.innerHTML = '';

          data.data.forEach((nb, i) => {
            // Map numeric values to text if needed
            const sexText = nb.newborn_sex_text ?? (nb.newborn_sex == 1 ? 'Female' : nb.newborn_sex == 2 ? 'Male' : '');
            const stateText = nb.newborn_state_text ?? (nb.newborn_state == 1 ? 'Alive' : nb.newborn_state == 2 ? 'Stillborn' : '');

            const tr = document.createElement('tr');
            tr.innerHTML = `
=======
        if (!patientId) return;

        try {
            const res = await fetch(`../labour-guide/fetch_newborns.php?patient_id=${patientId}`);
            const data = await res.json();

            if (data.status === 'success') {
                tableBody.innerHTML = '';

                data.data.forEach((nb, i) => {
                    // Map numeric values to text if needed
                    const sexText = nb.newborn_sex_text ?? (nb.newborn_sex == 1 ? 'Female' : nb
                        .newborn_sex == 2 ? 'Male' : '');
                    const stateText = nb.newborn_state_text ?? (nb.newborn_state == 1 ? 'Alive' : nb
                        .newborn_state == 2 ? 'Stillborn' : '');

                    const tr = document.createElement('tr');
                    tr.innerHTML = `
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
          <td>${i + 1}</td>
          <td>${nb.newborn_names || ''}</td>
          <td>${sexText}</td>
          <td>${stateText}</td>
          <td>${nb.newborn_height_cm || ''}</td>
          <td>${nb.newborn_weight_kg || ''}</td>
          <td>
            <button class="btn btn-sm btn-warning edit-btn" data-id="${nb.id}">Edit</button>
            <button class="btn btn-sm btn-danger delete-btn" data-id="${nb.id}">Delete</button>
          </td>
        `;
<<<<<<< HEAD
            tableBody.appendChild(tr);
          });

          attachRowActions();
        }
      } catch (err) {
        console.error('Error loading newborns:', err);
      }
=======
                    tableBody.appendChild(tr);
                });

                attachRowActions();
            }
        } catch (err) {
            console.error('Error loading newborns:', err);
        }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }



    // --- Attach edit/delete button actions ---
    function attachRowActions() {
<<<<<<< HEAD
      tableBody.querySelectorAll('.edit-btn').forEach(btn =>
        btn.addEventListener('click', () => editRecord(btn.dataset.id))
      );
      tableBody.querySelectorAll('.delete-btn').forEach(btn =>
        btn.addEventListener('click', () => deleteRecord(btn.dataset.id))
      );
=======
        tableBody.querySelectorAll('.edit-btn').forEach(btn =>
            btn.addEventListener('click', () => editRecord(btn.dataset.id))
        );
        tableBody.querySelectorAll('.delete-btn').forEach(btn =>
            btn.addEventListener('click', () => deleteRecord(btn.dataset.id))
        );
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }

    // --- Edit a record ---
    async function editRecord(id) {
<<<<<<< HEAD
      try {
        const res = await fetch(`../labour-guide/fetch_newborns.php?patient_id=${patientId}`);
        const all = await res.json();
        const record = all.data.find(r => r.id == id);
        if (!record) return;

        editingId = id;

        // Map PHP keys to form data-field attributes
        const fieldMap = {
          date_time_delivery: 'date_time_delivery',
          newborn_names: 'names',
          newborn_sex: 'sex',
          newborn_state: 'state_newborn',
          newborn_height_cm: 'height',
          newborn_weight_kg: 'weight',
          apgar_1: 'apgar_1',
          apgar_5: 'apgar_5',
          apgar_10: 'apgar_10',
          outcome_newborn: 'outcome_newborn',
          skin_after_birth: 'skin_after_birth',
          resuscitation_action: 'resuscitation_action',
          resuscitation_cry_5: 'resuscitation_cry_5',
          congenital_malformation: 'congenital_malformation',
          specification_malformation: 'specification_malformation',
          cleft_palate: 'cleft_palate',
          breast_fed_1hour: 'breast_fed_1hour',
          vit_k_delivery: 'vit_k_delivery',
          observation_24: 'observation_24',
          cry_birth: 'cry_birth',
          condition_birth: 'condition_birth',
          death_within_30: 'death_within_30'
        };

        document.querySelectorAll('#newbornForm [data-field]').forEach(el => {
          const field = el.getAttribute('data-field');
          const sourceKey = Object.keys(fieldMap).find(k => fieldMap[k] === field) || field;
          let value = record[sourceKey] ?? '';

          // Correctly format datetime for datetime-local input
          if (field === 'date_time_delivery' && value) {
            // value from DB is like "2025-10-28 14:30:00"
            value = value.split('.')[0].replace(' ', 'T').slice(0, 16); // "2025-10-28T14:30"
          }

          // Convert weight to grams for the form if needed
          if (field === 'weight' && value) value = value * 1000;

          el.value = value;
        });

        handleConditionalFields(record); // existing conditional logic
        saveBtn.innerHTML = '<i class="bi bi-save"></i> Update Record';
        showFormBtn.disabled = true;
        formCard.style.display = 'block';

      } catch (err) {
        console.error('Error editing record:', err);
      }
=======
        try {
            const res = await fetch(`../labour-guide/fetch_newborns.php?patient_id=${patientId}`);
            const all = await res.json();
            const record = all.data.find(r => r.id == id);
            if (!record) return;

            editingId = id;

            // Map PHP keys to form data-field attributes
            const fieldMap = {
                date_time_delivery: 'date_time_delivery',
                newborn_names: 'names',
                newborn_sex: 'sex',
                newborn_state: 'state_newborn',
                newborn_height_cm: 'height',
                newborn_weight_kg: 'weight',
                apgar_1: 'apgar_1',
                apgar_5: 'apgar_5',
                apgar_10: 'apgar_10',
                outcome_newborn: 'outcome_newborn',
                skin_after_birth: 'skin_after_birth',
                resuscitation_action: 'resuscitation_action',
                resuscitation_cry_5: 'resuscitation_cry_5',
                congenital_malformation: 'congenital_malformation',
                specification_malformation: 'specification_malformation',
                cleft_palate: 'cleft_palate',
                breast_fed_1hour: 'breast_fed_1hour',
                vit_k_delivery: 'vit_k_delivery',
                observation_24: 'observation_24',
                cry_birth: 'cry_birth',
                condition_birth: 'condition_birth',
                death_within_30: 'death_within_30'
            };

            document.querySelectorAll('#newbornForm [data-field]').forEach(el => {
                const field = el.getAttribute('data-field');
                const sourceKey = Object.keys(fieldMap).find(k => fieldMap[k] === field) || field;
                let value = record[sourceKey] ?? '';

                // Correctly format datetime for datetime-local input
                if (field === 'date_time_delivery' && value) {
                    // value from DB is like "2025-10-28 14:30:00"
                    value = value.split('.')[0].replace(' ', 'T').slice(0,
                    16); // "2025-10-28T14:30"
                }

                // Convert weight to grams for the form if needed
                if (field === 'weight' && value) value = value * 1000;

                el.value = value;
            });

            handleConditionalFields(record); // existing conditional logic
            saveBtn.innerHTML = '<i class="bi bi-save"></i> Update Record';
            showFormBtn.disabled = true;
            formCard.style.display = 'block';

        } catch (err) {
            console.error('Error editing record:', err);
        }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }


    // --- Delete a record ---
    async function deleteRecord(id) {
<<<<<<< HEAD
      if (!confirm('Are you sure you want to delete this newborn record?')) return;
      try {
        const res = await fetch('../labour-guide/save_newborn_details.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'delete_record', id })
        });
        const response = await res.json();
        if (response.status === 'success') loadNewborns();
        else alert('Error deleting record: ' + response.message);
      } catch (err) {
        console.error('Error deleting record:', err);
      }
=======
        if (!confirm('Are you sure you want to delete this newborn record?')) return;
        try {
            const res = await fetch('../labour-guide/save_newborn_details.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'delete_record',
                    id
                })
            });
            const response = await res.json();
            if (response.status === 'success') loadNewborns();
            else alert('Error deleting record: ' + response.message);
        } catch (err) {
            console.error('Error deleting record:', err);
        }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }

    // --- Save or update a record ---
    saveBtn.addEventListener('click', async () => {
<<<<<<< HEAD
      const data = {};
      document.querySelectorAll('#newbornForm [data-field]').forEach(el => {
        data[el.getAttribute('data-field')] = el.value || null; // Allow nulls
      });

      // Convert weight to kg for DB if filled
      if (data.weight) data.weight = parseFloat(data.weight) / 1000;

      const payload = editingId
        ? { action: 'update_record', id: editingId, data }
        : { action: 'save_new_record', patient_id: patientId, data };

      try {
        const res = await fetch('../labour-guide/save_newborn_details.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const response = await res.json();
        if (response.status === 'success') {
          await loadNewborns();
          resetForm();
        } else {
          alert('Error: ' + response.message);
        }
      } catch (err) {
        console.error('Error saving record:', err);
      }
=======
        const data = {};
        document.querySelectorAll('#newbornForm [data-field]').forEach(el => {
            data[el.getAttribute('data-field')] = el.value || null; // Allow nulls
        });

        // Convert weight to kg for DB if filled
        if (data.weight) data.weight = parseFloat(data.weight) / 1000;

        const payload = editingId ? {
            action: 'update_record',
            id: editingId,
            data
        } : {
            action: 'save_new_record',
            patient_id: patientId,
            data
        };

        try {
            const res = await fetch('../labour-guide/save_newborn_details.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const response = await res.json();
            if (response.status === 'success') {
                await loadNewborns();
                resetForm();
            } else {
                alert('Error: ' + response.message);
            }
        } catch (err) {
            console.error('Error saving record:', err);
        }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    });

    // --- Cancel editing ---
    cancelBtn.addEventListener('click', resetForm);

    function resetForm() {
<<<<<<< HEAD
      editingId = null;
      document.getElementById('newbornForm').reset();
      formCard.style.display = 'none';
      showFormBtn.disabled = false;
      saveBtn.innerHTML = '<i class="bi bi-save"></i> Save Record';
=======
        editingId = null;
        document.getElementById('newbornForm').reset();
        formCard.style.display = 'none';
        showFormBtn.disabled = false;
        saveBtn.innerHTML = '<i class="bi bi-save"></i> Save Record';
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }

    // --- Show form for new record ---
    showFormBtn.addEventListener('click', () => {
<<<<<<< HEAD
      formCard.style.display = 'block';
      showFormBtn.disabled = true;
=======
        formCard.style.display = 'block';
        showFormBtn.disabled = true;
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    });

    // --- Handle conditional fields visibility ---
    function handleConditionalFields(record = {}) {
<<<<<<< HEAD
      // Map newborn_state numeric values to labels
      const stateMap = { 1: 'Alive', 2: 'Stillborn' };
      const state = stateMap[record.newborn_state] || '';

      // Show/hide containers based on newborn_state
      document.getElementById('conditionAtBirthContainer').style.display = (state === 'Alive') ? 'block' : 'none';
      document.getElementById('deathWithin30MinContainer').style.display = (state === 'Stillborn') ? 'block' : 'none';

      // Show/hide congenitalSpecifyContainer based on congenital_malformation
      const congenitalYes = record.congenital_malformation === 1;
      document.getElementById('congenitalSpecifyContainer').style.display = congenitalYes ? 'block' : 'none';

      // List of other yes/no fields and their containers (update with your actual container IDs)
      const yesNoFields = [
        { field: 'skin_after_birth', container: 'skinAfterBirthContainer' },
        { field: 'cry_birth', container: 'cryAtBirthContainer' },
        { field: 'resuscitation_action', container: 'resuscitationActionContainer' },
        { field: 'resuscitation_cry_5', container: 'resuscitationCry5Container' },
        { field: 'breast_fed_1hour', container: 'breastFed1hrContainer' },
        { field: 'vit_k_delivery', container: 'vitKDeliveryContainer' },
        { field: 'observation_24', container: 'observation24Container' },
        { field: 'death_within_30', container: 'deathWithin30Container' } // if applicable
      ];

      yesNoFields.forEach(item => {
        const value = record[item.field] === 1; // true if yes
        const el = document.getElementById(item.container);
        if (el) {
          el.style.display = value ? 'block' : 'none';
        }
      });
=======
        // Map newborn_state numeric values to labels
        const stateMap = {
            1: 'Alive',
            2: 'Stillborn'
        };
        const state = stateMap[record.newborn_state] || '';

        // Show/hide containers based on newborn_state
        document.getElementById('conditionAtBirthContainer').style.display = (state === 'Alive') ? 'block' :
            'none';
        document.getElementById('deathWithin30MinContainer').style.display = (state === 'Stillborn') ? 'block' :
            'none';

        // Show/hide congenitalSpecifyContainer based on congenital_malformation
        const congenitalYes = record.congenital_malformation === 1;
        document.getElementById('congenitalSpecifyContainer').style.display = congenitalYes ? 'block' : 'none';

        // List of other yes/no fields and their containers (update with your actual container IDs)
        const yesNoFields = [{
                field: 'skin_after_birth',
                container: 'skinAfterBirthContainer'
            },
            {
                field: 'cry_birth',
                container: 'cryAtBirthContainer'
            },
            {
                field: 'resuscitation_action',
                container: 'resuscitationActionContainer'
            },
            {
                field: 'resuscitation_cry_5',
                container: 'resuscitationCry5Container'
            },
            {
                field: 'breast_fed_1hour',
                container: 'breastFed1hrContainer'
            },
            {
                field: 'vit_k_delivery',
                container: 'vitKDeliveryContainer'
            },
            {
                field: 'observation_24',
                container: 'observation24Container'
            },
            {
                field: 'death_within_30',
                container: 'deathWithin30Container'
            } // if applicable
        ];

        yesNoFields.forEach(item => {
            const value = record[item.field] === 1; // true if yes
            const el = document.getElementById(item.container);
            if (el) {
                el.style.display = value ? 'block' : 'none';
            }
        });
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }


    // --- Initial load ---
    loadNewborns();
<<<<<<< HEAD
  });
=======
});
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
</script>





<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>