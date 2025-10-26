<!DOCTYPE html>
<html lang="en">
<?php
session_start();

if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}

/* ---------------------------
   Idle timeout
---------------------------- */
$idletime = 900;
if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
        header("Location: ../logout.php");
        exit;
    }
}
$_SESSION['timeout'] = time();

/* ---------------------------
   Inputs & dependencies
---------------------------- */
$date     = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code     = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service  = isset($_GET['service']) ? trim($_GET['service']) : null;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include '../link.php';
include __DIR__ . '/../link_base_url.php';
include_once('../app/api/get_one_client_info.php');

$client = getClientInfo($code);
$service_name = htmlspecialchars($client['service'] ?? '');
$date_opd = $date;
$period = date('F-Y', strtotime($date));

/* ---------------------------
   Color triage redirection
---------------------------- */
if (!empty($client['age_group'])) {
    $redirService = $client['service_id'] ?? $service;
    $redirDate    = $client['date'] ?? date('Y-m-d');
    if ($client['age_group'] === 'White') {
        header("Location: ../pcmi/pcmi.php?service={$redirService}&client_id={$code}&date={$redirDate}");
        exit;
    } elseif ($client['age_group'] === 'Yellow') {
        header("Location: ../pcmi/pcmi-yellow.php?service={$redirService}&client_id={$code}&date={$redirDate}");
        exit;
    } elseif ($client['age_group'] === 'Red') {
        header("Location: ../pcmi/pcmi-red.php?service={$redirService}&client_id={$code}&date={$redirDate}");
        exit;
    }
}

include __DIR__ . '/php/fun-opd.php';
?>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Medisoft CPN</title>

  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/accordion.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script defer src="../app/views/js/manage_consult.js"></script>
  <script defer src="../app/views/js/manage_orders.js"></script>
  <script defer src="js/opd.js"></script>
  <script defer src="js/navbar.js"></script>

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }
    .input_vitals {
      width: 55px;
      padding: 2px;
      border-radius: 5px;
      border: 1px solid #92f;
    }
    .nav-pills .nav-link.active {
      background-color: #1b6ec2;
    }
  </style>

  <script>
    const BASE_URL   = "<?= BASE_URL ?>";
    const CLIENT_ID  = "<?= htmlspecialchars($code, ENT_QUOTES) ?>";
    const SERVICE_ID = "<?= htmlspecialchars($service ?? '', ENT_QUOTES) ?>";
    const VISIT_DATE = "<?= htmlspecialchars($date, ENT_QUOTES) ?>";
  </script>
</head>

<body>
  <div class="container-fluid">
    <div class="card-body" style="background-color:#EFEFEF;">
      <?php require_once __DIR__ . '/sections/navbar.php'; ?>

      <div class="row">
        <div class="col-md-12 rounded" style="background-color:#6be3e9;">
          <div class="row h5 bg-light m-2 border border-light p-2 rounded">
            <?php require_once __DIR__ . '/sections/patient.php'; ?>
          </div>

          <div class="col-md-12 rounded" style="background-color:#6be3e9;">
            <div class="row my-1 h6 bg-light border border-light p-2 rounded">
              <?php include 'zone.php'; ?>

              <!-- NAC selection (persists via API) -->
              <div class="col-md-2 py-2 ps-4">
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="nac_selection" id="pcm2"
                         onclick="updateNACSelection(2, VISIT_DATE, CLIENT_ID, SERVICE_ID)">
                  <label class="form-check-label" for="pcm2">NC</label>
                </div>
                <div class="form-check form-check-inline ms-3">
                  <input class="form-check-input" type="radio" name="nac_selection" id="pcm3"
                         onclick="updateNACSelection(3, VISIT_DATE, CLIENT_ID, SERVICE_ID)">
                  <label class="form-check-label" for="pcm3">AC</label>
                </div>
              </div>

              <?php include 'input_vitals.php'; ?>

              <!-- CHW transfer (persist) -->
              <div class="col-md-3 py-2 ps-4">
                <label class="me-2">Transferée par CHW:</label>
                <input type="checkbox" id="chwCheckbox" onchange="updateChwTransfer(this.checked)">
              </div>

              <script>
                function updateNACSelection(selectedValue, date, client, service) {
                  $.ajax({
                    url: `${BASE_URL}APIs/opd/updateNACSelection.php`,
                    type: "GET",
                    data: { value: selectedValue, date, client, service, type: 'radio' },
                    success: function (response) {
                      if (response && response.message) {
                        console.log("NAC selection updated:", response.message);
                      }
                    },
                    error: function (_, __, errorThrown) {
                      console.error("Error updating NAC selection:", errorThrown);
                    }
                  });
                }

                function updateChwTransfer(checked) {
                  $.get(`${BASE_URL}APIs/pcm/updateChwTransfer.php`,
                    { value: checked ? 1 : 0, client: CLIENT_ID, service: SERVICE_ID, date: VISIT_DATE },
                    function (response) { console.log("CHW transfer updated:", response); }
                  );
                }

                function fetchChwTransfer() {
                  $.get(`${BASE_URL}APIs/pcm/updateChwTransfer.php`,
                    { action: 'get', client: CLIENT_ID, service: SERVICE_ID, date: VISIT_DATE },
                    function (response) {
                      if (response && response.status === 'success') {
                        document.getElementById('chwCheckbox').checked = !!response.chwTransfer;
                      }
                    }
                  );
                }

                $(document).ready(function () {
                  // hydrate NAC radio
                  $.ajax({
                    url: `${BASE_URL}APIs/opd/updateNACSelection.php`,
                    type: "GET",
                    data: { action: 'get', date: "<?= $date_opd ?>", client: CLIENT_ID, service: SERVICE_ID },
                    success: function (response) {
                      if (response && response.status === 'success' && response.selected != null) {
                        $(`input[name='nac_selection'][id='pcm${response.selected}']`).prop("checked", true);
                      }
                    }
                  });

                  // hydrate CHW checkbox
                  fetchChwTransfer();
                });
              </script>

            </div>
          </div>

          <div class="row m-2 d-flex justify-content-between align-items-center rounded">
            <?php include __DIR__ . '/plaintes.php'; ?>
            <div class="col-md-5 p-2 rounded text-center">
              <?php
              // define $district/$sector/$cell/$vill in patient.php or here.
              echo 'Adrress( District: ' . ($district ?? '-') .
                   '; Sector: '   . ($sector ?? '-') .
                   '; Cellule: '  . ($cell ?? '-') .
                   '; Village: '  . ($vill ?? '-') . ' )';
              ?>
            </div>
          </div>
        </div>

        <!-- Dr's Note modal -->
        <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
          <?php require_once __DIR__ . '/sections/doctor-notes.php'; ?>
        </div>

        <?php
          require_once __DIR__ . '/../app/rhie/history_popup.php';
          require_once __DIR__ . '/sections/CPN_followup.php';
        ?>

        <!-- Action bar -->
        <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
          <div class="row">
            <div class="col-md-3">
              <span class="p-2 h6 m-2 shadow-sm d-inline-block"
                    style="background-color:salmon;border-radius:0px 10px 0px 10px;">
                <?php
                  if (($service ?? '') !== '10') {
                    echo '<span class="text-white-50">Should be in </span>' . $service_name;
                  }
                ?>
              </span>
            </div>
            <div class="col-md-9 d-flex justify-content-end flex-wrap">
              <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History (RHIE)</button>

              <a href="../form_copy_nurse.php?client_id=<?= urlencode($code) ?>&date=<?= urlencode($date) ?>"
                 target="_blank" class="btn btn-secondary position-relative m-2">Fiche MUSA</a>

              <!-- FIX: missing & between client_id and date -->
              <a href="../cpn/sections/anc.php?client_id=<?= urlencode($code) ?>&date=<?= urlencode($date) ?>"
                 target="_blank" class="btn btn-secondary position-relative m-2">Fiche du CPN</a>

              <a href="../fiche_display2.php?client_id=<?= urlencode($code) ?>"
                 target="_blank" class="btn btn-secondary position-relative m-2">Fiche du Patient</a>

              <button class="btn btn-info position-relative m-2" data-bs-toggle="modal" data-bs-target="#drsNoteModal">
                Dr's Note
              </button>
              <button class="btn btn-info position-relative m-2">Edit</button>
              <button class="btn btn-warning position-relative m-2">Complete</button>
            </div>
          </div>
        </div>

        <!-- MAIN: Sidebar + Tab content -->
        <div class="col-md-12 mt-1 mx-1">
          <div class="d-flex align-items-start">
            <!-- SIDEBAR -->
            <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded"
                 id="v-pills-tab" role="tablist" aria-orientation="vertical" style="width: 22%;">

              <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>

              <!-- 0. General OPD -->
              <button class="nav-link mb-1 active" id="tab-consultation-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-consultation" type="button" role="tab"
                      aria-controls="tab-consultation" aria-selected="true">
                Consultation (drugs, acts, diag)
              </button>

              <!-- 1. Pregnancy (anc_pregnancy) -->
              <button class="nav-link mb-1" id="tab-pregnancy-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-pregnancy" type="button" role="tab"
                      aria-controls="tab-pregnancy" aria-selected="false">
                Pregnancy Summary
              </button>

              <!-- 2. Visits (anc_visit) -->
              <button class="nav-link mb-1" id="tab-visits-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-visits" type="button" role="tab"
                      aria-controls="tab-visits" aria-selected="false">
                ANC Contacts / Visits
              </button>

              <!-- 3. Ultrasound (anc_ultrasound) -->
              <button class="nav-link mb-1" id="tab-ultrasound-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-ultrasound" type="button" role="tab"
                      aria-controls="tab-ultrasound" aria-selected="false">
                Ultrasound
              </button>

              <!-- 4. Vital signs (anc_vital_signs) -->
              <button class="nav-link mb-1" id="tab-vitals-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-vitals" type="button" role="tab"
                      aria-controls="tab-vitals" aria-selected="false">
                Vital Signs
              </button>

              <!-- 5. Labs (anc_lab_request / anc_lab_result) -->
              <button class="nav-link mb-1" id="tab-labs-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-labs" type="button" role="tab"
                      aria-controls="tab-labs" aria-selected="false">
                Laboratory Exams
              </button>

              <!-- 6. Screening (anc_screening) -->
              <button class="nav-link mb-1" id="tab-screening-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-screening" type="button" role="tab"
                      aria-controls="tab-screening" aria-selected="false">
                Baseline Screening
              </button>

              <!-- 7. Preventive (anc_preventive_measures) -->
              <button class="nav-link mb-1" id="tab-preventive-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-preventive" type="button" role="tab"
                      aria-controls="tab-preventive" aria-selected="false">
                Preventive Measures
              </button>

              <!-- 8. Health Education (anc_health_education) -->
              <button class="nav-link mb-1" id="tab-education-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-education" type="button" role="tab"
                      aria-controls="tab-education" aria-selected="false">
                Health Education
              </button>

              <!-- 9. Vaccination (anc_vaccination_td) -->
              <button class="nav-link mb-1" id="tab-vaccination-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-vaccination" type="button" role="tab"
                      aria-controls="tab-vaccination" aria-selected="false">
                TD Vaccination
              </button>

              <!-- 10. Danger Signs (anc_danger_sign) -->
              <button class="nav-link mb-1" id="tab-danger-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-danger" type="button" role="tab"
                      aria-controls="tab-danger" aria-selected="false">
                Danger Signs
              </button>

              <!-- 11. Discharge (anc_pregnancy outcome) -->
              <button class="nav-link mb-1" id="tab-discharge-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-discharge" type="button" role="tab"
                      aria-controls="tab-discharge" aria-selected="false">
                Discharge / Outcome
              </button>

              <!-- 12. Previous Pregnancies (legacy/linked) -->
              <button class="nav-link mb-1" id="tab-previous-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-previous" type="button" role="tab"
                      aria-controls="tab-previous" aria-selected="false">
                Previous Pregnancies
              </button>
            </div>

            <!-- CONTENT -->
            <div class="tab-content ms-3 bg-white p-2 rounded" id="v-pills-tabContent" style="width:78%;">

              <!-- 0. OPD -->
              <div class="tab-pane fade show active" id="tab-consultation" role="tabpanel" aria-labelledby="tab-consultation-tab">
                <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
              </div>

              <!-- 1. Pregnancy (anc_pregnancy) -->
              <div class="tab-pane fade" id="tab-pregnancy" role="tabpanel" aria-labelledby="tab-pregnancy-tab">
                <?php require_once  '../anc/sections/anc_pregnancy_summary.php'; ?>
              </div>

              <!-- 2. Visits (anc_visit) -->
              <div class="tab-pane fade" id="tab-visits" role="tabpanel" aria-labelledby="tab-visits-tab">
                <?php require_once '../anc/sections/anc_visits.php'; ?>
              </div>

              <!-- 3. Ultrasound (anc_ultrasound) -->
              <div class="tab-pane fade" id="tab-ultrasound" role="tabpanel" aria-labelledby="tab-ultrasound-tab">
                <?php require_once  '../anc/sections/anc_ultrasound.php'; ?>
              </div>

              <!-- 4. Vital signs (anc_vital_signs) -->
              <div class="tab-pane fade" id="tab-vitals" role="tabpanel" aria-labelledby="tab-vitals-tab">
                <?php require_once  '../anc/sections/anc_vital_signs.php'; ?>
              </div>

              <!-- 5. Labs (anc_lab_request / anc_lab_result) -->
              <div class="tab-pane fade" id="tab-labs" role="tabpanel" aria-labelledby="tab-labs-tab">
                <?php require_once  '../anc/sections/anc_labs.php'; ?>
              </div>

              <!-- 6. Screening (anc_screening) -->
              <div class="tab-pane fade" id="tab-screening" role="tabpanel" aria-labelledby="tab-screening-tab">
                <?php require_once '../anc/sections/anc_screening.php'; ?>
              </div>

              <!-- 7. Preventive measures -->
              <div class="tab-pane fade" id="tab-preventive" role="tabpanel" aria-labelledby="tab-preventive-tab">
                <?php require_once '../anc/sections/anc_preventive_measures.php'; ?>
              </div>

              <!-- 8. Health education -->
              <div class="tab-pane fade" id="tab-education" role="tabpanel" aria-labelledby="tab-education-tab">
                <?php require_once '../anc/sections/anc_health_education.php'; ?>
              </div>

              <!-- 9. Vaccination TD -->
              <div class="tab-pane fade" id="tab-vaccination" role="tabpanel" aria-labelledby="tab-vaccination-tab">
                <?php require_once  '../anc/sections/anc_vaccination_td.php'; ?>
              </div>

              <!-- 10. Danger Signs -->
              <div class="tab-pane fade" id="tab-danger" role="tabpanel" aria-labelledby="tab-danger-tab">
                <?php require_once  '../anc/sections/anc_danger_signs.php'; ?>
              </div>

              <!-- 11. Discharge -->
              <div class="tab-pane fade" id="tab-discharge" role="tabpanel" aria-labelledby="tab-discharge-tab">
                <?php require_once  '../anc/sections/anc_discharge.php'; ?>
              </div>

              <!-- 12. Previous pregnancies -->
              <div class="tab-pane fade" id="tab-previous" role="tabpanel" aria-labelledby="tab-previous-tab">
                <?php require_once '/../anc/details_information_previous_pregnancies.php'; ?>
              </div>

              <!-- Invoice block -->
              <div class="border border-danger mt-4 shadow rounded">
                <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
              </div>
            </div>
          </div>
        </div>
      </div><!-- row -->
    </div><!-- card-body -->
  </div><!-- container -->

<script>
  // Persist active tab per-client
  document.addEventListener('DOMContentLoaded', function () {
    const tabButtons = document.querySelectorAll('#v-pills-tab button');
    const storedClientId = localStorage.getItem('activeClientId');
    const currentClientId = CLIENT_ID;

    if (storedClientId !== currentClientId) {
      localStorage.removeItem('activeTabId');
      localStorage.setItem('activeClientId', currentClientId);
    }

    function setActiveTab(tabId) {
      const tabButton = document.getElementById(tabId + '-tab');
      const tabPane   = document.getElementById(tabId);
      if (!tabButton || !tabPane) return;

      tabButtons.forEach(btn => {
        btn.classList.remove('active');
        btn.setAttribute('aria-selected', 'false');
      });
      document.querySelectorAll('.tab-pane').forEach(pane => {
        pane.classList.remove('show', 'active');
      });

      tabButton.classList.add('active');
      tabButton.setAttribute('aria-selected', 'true');
      tabPane.classList.add('show', 'active');
    }

    const storedActiveTabId = localStorage.getItem('activeTabId');
    if (storedActiveTabId) {
      setActiveTab(storedActiveTabId);
    } else {
      setActiveTab('tab-consultation');
      localStorage.setItem('activeTabId', 'tab-consultation');
    }

    tabButtons.forEach(button => {
      button.addEventListener('click', function () {
        const targetTabId = this.getAttribute('data-bs-target').substring(1);
        localStorage.setItem('activeTabId', targetTabId);
      });
    });
  });
</script>
</body>
</html>
