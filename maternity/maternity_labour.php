<?php require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><!DOCTYPE html>
<html lang="en">
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(1 | 0);
session_start();
$date    = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code    = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = $_GET['service'] ?? null;


include '../link.php';
include __DIR__ . '/../link_base_url.php';
include __DIR__ . '/../link2.php'; // uses your Database class

include_once('../app/api/get_one_client_info.php');

$client = getClientInfo($code);
if ($client['age_group'] == 'White') {
  $service = $client['service_id'];
  $date    = $client['date'] ?? date('Y-m-d');
  header("Location: ../pcmi/pcmi.php?service=$service&client_id=$code&date=$date");
  exit;
} elseif ($client['age_group'] == 'Yellow') {
  $service = $client['service_id'];
  $date    = $client['date'] ?? date('Y-m-d');
  header("Location: ../pcmi/pcmi-yellow.php?service=$service&client_id=$code&date=$date");
  exit;
} elseif ($client['age_group'] == 'Red') {
  $service = $client['service_id'];
  $date    = $client['date'] ?? date('Y-m-d');
  header("Location: ../pcmi/pcmi-red.php?service=$service&client_id=$code&date=$date");
  exit;
}

$patient_id = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service_name = htmlspecialchars($client['service']);
include 'php/fun-opd.php';
?>

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
  <script src="<?= ms_vendor('jquery') ?>"></script>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="../labour-guide/labour.css">
  <link rel="stylesheet" href="css/accordion.css">
  <script src="<?= ms_vendor('sweetalert2') ?>"></script>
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
            require_once __DIR__ . '/sections/patient.php';
            $date_opd = $date;
            $period   = date('F-Y', strtotime($date));
            ?>
          </div>

          <div class="col-md-12 rounded" style="background-color: #6be3e9;">
            <div class="row my-1 h6 bg-light border border-light p-2 rounded">
              <?php
              include 'zone.php';
              include 'input_vitals.php';
              ?>

              <?php //include_once(__DIR__ . '/../app/views/mate_form.php'); 
              ?>
            </div>
          </div>

          <div class="row m-2 d-flex justify-content-between align-items-center rounded">
            <?php include './plaintes.php' ?>
            <div class="col-md-5 p-2 rounded text-center">
              <?php echo 'Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )'; ?>
            </div>
          </div>
        </div>

        <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
          <?php require_once __DIR__ . '/sections/doctor-notes.php'; ?>
        </div>

        <?php
        require_once __DIR__ . '/../app/rhie/history_popup.php';
        // require_once __DIR__ . '/sections/followup.php';
        ?>



        <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
          <div class="row">
            <div class="col-md-2">
              <?php
              echo '<span class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">';
              if (($_GET['service'] ?? null) == 10) {
                echo '';
              } else {
                echo '<font size=2 color=white>Should be in </font>' . $service_name;
              }
              echo '</span>';
              ?>
            </div>
            <div class="col-md-9 d-flex justify-content-end flex-wrap">
              <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History (RHIE)</button>
              <!-- <button class="btn btn-outline-dark position-relative m-2" onclick="openPopupNCDs()">Follow Up</button> -->
              <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche MUSA</a>
              <!-- <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche du Mate</a> -->
              <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche du Patient</a>
              <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche du Maternite</a>
              <button class="btn btn-info position-relative m-2" data-bs-toggle="modal" data-bs-target="#drsNoteModal">Dr's Note</button>
              <button class="btn btn-info position-relative m-2">Edit</button>
              <button class="btn btn-warning position-relative m-2">Complete</button>
            </div>
          </div>
        </div>

        <div class="col-md-12 mt-1 mx-1">
          <div class="d-flex align-items-start">
            <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist" aria-orientation="vertical" style="width: 20%;">
              <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>

              <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home" aria-selected="true">
                Consultation (drugs,acts,diag,..)
              </button>
              <!-- Mother Dashboard -->
              <button class="nav-link mb-1" id="v-mothers-details-tab" data-bs-toggle="pill"
                data-bs-target="#v-mothers-details" type="button" role="tab" aria-controls="v-mothers-details" aria-selected="false">
                Mother's Details
              </button>
              <button class="nav-link mb-1" id="v-hospital-tab" data-bs-toggle="pill"
                data-bs-target="#v-hospital" type="button" role="tab" aria-controls="v-hospital" aria-selected="false">
                Hospitalization
              </button>


              <button class="nav-link mb-1" id="v-delivery-tab" data-bs-toggle="pill"
                data-bs-target="#v-delivery" type="button" role="tab" aria-controls="v-delivery" aria-selected="false">
                Delivery
              </button>

              <button class="nav-link mb-1" id="v-newborn-tab" data-bs-toggle="pill"
                data-bs-target="#v-newborn" type="button" role="tab" aria-controls="v-newborn" aria-selected="false">
                Newborn Details
              </button>

              <button class="nav-link mb-1" id="v-postnatal-tab" data-bs-toggle="pill"
                data-bs-target="#v-postnatal" type="button" role="tab" aria-controls="v-postnatal" aria-selected="false">
                Postnatal Consultation
              </button>


              <button class="nav-link mb-1" id="v-screening-tab" data-bs-toggle="pill"
                data-bs-target="#v-screening" type="button" role="tab" aria-controls="v-screening" aria-selected="false">
                screening Test
              </button>

              <button class="nav-link mb-1" id="v-baby-tab" data-bs-toggle="pill"
                data-bs-target="#v-baby" type="button" role="tab" aria-controls="v-baby" aria-selected="false">
                baby
              </button>

              <button class="nav-link mb-1" id="v-post-patrum-tab" data-bs-toggle="pill"
                data-bs-target="#v-post-patrum" type="button" role="tab" aria-controls="v-post-patrum" aria-selected="false">
                POST-PARTUM
              </button>
              <button class="nav-link mb-1" id="v-post-natal-tab" data-bs-toggle="pill"
                data-bs-target="#v-post-natal" type="button" role="tab" aria-controls="v-post-natal" aria-selected="false">
                POST-NATAL
              </button>

              <br />
              <button class="nav-link mb-1" id="v-supportive-care-tab" data-bs-toggle="pill"
                data-bs-target="#v-supportive-care" type="button" role="tab" aria-controls="v-supportive-care" aria-selected="false">
                Labour Care
              </button>
              <button class="nav-link mb-1" id="v-baby-care-tab" data-bs-toggle="pill"
                data-bs-target="#v-baby-care" type="button" role="tab" aria-controls="v-baby-care" aria-selected="false">
                Labour Summary
              </button>

              <div id="fpFeedFeedback" class="mini-feedback mt-2"></div>
            </div>

            <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent" style="width: 100%;">
              <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
                <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
                <div class="border border-danger mt-5 shadow rounded">
                  <?php
                  require_once __DIR__ . '/../app/views/manage_invoice.php';
                  ?>
                </div>
              </div>

              <div class="tab-pane fade" id="v-register" role="tabpanel" aria-labelledby="v-register-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/labour_table.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-pregnancy" role="tabpanel" aria-labelledby="v-pregnancy-tab" style="height: auto;">
                <section class="questions"><?php include './term_pregnancy.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-pph" role="tabpanel" aria-labelledby="v-pph-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/pph_diagnostic.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-labor" role="tabpanel" aria-labelledby="v-labor-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/woman.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-woman" role="tabpanel" aria-labelledby="v-woman-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/woman.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-born" role="tabpanel" aria-labelledby="v-born-tab" style="height: auto;">
                <section class="questions"> <?php include __DIR__ . '/../labour-guide/new_born.php'; ?></section>
              </div>

              <div class="tab-pane fade" id="v-screening" role="tabpanel" aria-labelledby="v-screening-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/screening.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-baby" role="tabpanel" aria-labelledby="v-baby-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/baby.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-post-patrum" role="tabpanel" aria-labelledby="v-post-patrum-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/post-patrum.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-post-natal" role="tabpanel" aria-labelledby="v-post-natal-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/post-natal.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-mother" role="tabpanel" aria-labelledby="v-mother-tab" style="height: auto;">
                <section class="questions"><?php include './mother_dashboard.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-child" role="tabpanel" aria-labelledby="v-child-tab" style="height: auto;">
                <section class="questions"><?php include './baby_dashboard.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-mothers-details" role="tabpanel" aria-labelledby="v-mothers-details-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/mothers-details.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-hospital" role="tabpanel" aria-labelledby="v-hospital-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/hospitalization.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-delivery" role="tabpanel" aria-labelledby="v-delivery-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/delivery.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-newborn" role="tabpanel" aria-labelledby="v-newborn-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/newborn.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-postnatal" role="tabpanel" aria-labelledby="v-postnatal-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/postnatal.php' ?></section>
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

</body>

<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="<?= ms_vendor('bootstrap-js') ?>"></script>
<script src="js/labour_guide.js"></script>