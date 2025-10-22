<!DOCTYPE html>
<html lang="en">
<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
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
              <a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche MUSA</a>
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


              
    <button class="nav-link mb-1" id="v-postnatals-tab" data-bs-toggle="pill"
                data-bs-target="#v-postnatals" type="button" role="tab" aria-controls="v-postnatals" aria-selected="false">
                Postnatal Consultation
              </button>


    <button class="nav-link mb-1" id="v-discharge-tab" data-bs-toggle="pill"
                data-bs-target="#v-discharge" type="button" role="tab" aria-controls="v-discharge" aria-selected="false">
                Discharge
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

              <div class="tab-pane fade" id="v-discharge" role="tabpanel" aria-labelledby="v-discharge-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/discharge.php' ?></section>
              </div>

               <div class="tab-pane fade" id="v-postnatals" role="tabpanel" aria-labelledby="v-postnatals-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/postnatals.php' ?></section>
              </div>
      
              <div class="tab-pane fade" id="v-mother" role="tabpanel" aria-labelledby="v-mother-tab" style="height: auto;">
                <section class="questions"><?php include './mother_dashboard.php' ?></section>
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

<script>
(function () {
  console.log("✅ Autosave script loaded (on-blur version)");

  const entryIdEl = document.getElementById('entry_id');
  const saveBadge = document.getElementById('saveBadge');
  const toastsEl = document.getElementById('toastContainer');

  const ENDPOINT = new URL('../labour-guide/save_field.php', window.location.href).toString();

  if (!entryIdEl) {
    console.error("❌ entry_id element not found in DOM.");
    return;
  }

  const entryId = entryIdEl.value;
  console.log("🆔 Entry ID:", entryId);

  const touchedFields = new Set(); // track interacted fields

  // Helper to show toast
  function showToast(message, type = 'success') {
    console.log("🔔 Toast:", message, "Type:", type);
    const div = document.createElement('div');
    div.className = `toast align-items-center text-bg-${type} border-0 show m-1`;
    div.role = 'alert';
    div.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${message}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>`;
    toastsEl.appendChild(div);
    setTimeout(() => div.remove(), 3000);
  }

  // Save field value to backend
  async function saveField(field, value) {
    console.log(`💾 Saving field "${field}" with value:`, value);

    try {
      const response = await fetch(ENDPOINT, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          entry_id: entryId,
          field: field,
          value: value
        })
      });

      const data = await response.json();
      console.log("📬 Response:", data);

      if (data.status === 'success') {
        saveBadge.textContent = 'Saved';
        saveBadge.className = 'badge bg-success';
        showToast(`Saved: ${field}`, 'success');
      } else {
        saveBadge.textContent = 'Error';
        saveBadge.className = 'badge bg-danger';
        showToast(`Error saving ${field}`, 'danger');
      }
    } catch (error) {
      console.error("🚨 Save failed:", error);
      saveBadge.textContent = 'Error';
      saveBadge.className = 'badge bg-danger';
      showToast('Network error while saving', 'danger');
    }
  }

  // Attach blur listeners to autosave inputs
  const autosaveInputs = document.querySelectorAll('.autosave');
  console.log(`🧩 Found ${autosaveInputs.length} autosave elements`);

  autosaveInputs.forEach(input => {
    const field = input.dataset.field;
    if (!field) {
      console.warn("⚠️ Skipping element without data-field:", input);
      return;
    }

    console.log("📌 Tracking field:", field, "| Type:", input.type);

    // On blur → save the value if changed or non-empty
    input.addEventListener('blur', e => {
      touchedFields.add(field); // mark as interacted
      let value = '';

      if (input.type === 'checkbox') {
        value = input.checked ? '1' : '0';
      } else if (input.type === 'radio') {
        if (!input.checked) return; // only handle selected one
        value = input.value;
      } else {
        value = input.value.trim();
      }

      console.log(`🖋 Blur event → Field: "${field}" | Value: "${value}"`);
      if (value !== '') {
        saveField(field, value);
      } else {
        console.warn(`⚠️ Field "${field}" left empty on blur`);
      }
    });
  });

  // Periodically log untouched fields for debugging
  setInterval(() => {
    const allFields = Array.from(autosaveInputs).map(i => i.dataset.field);
    const untouched = allFields.filter(f => !touchedFields.has(f));
    if (untouched.length > 0) {
      console.log("🧐 Fields not yet interacted:", untouched);
    }
  }, 10000); // every 10 seconds

})();
</script>


<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
