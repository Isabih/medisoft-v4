<<<<<<< HEAD
<!DOCTYPE html>
<html lang="en">
<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
error_reporting(1 | 0);
session_start();
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = $_GET['service'] ?? null;


include '../link.php';
include __DIR__ . '/../link_base_url.php';
include __DIR__ . '/../link2.php'; // uses your Database class

include_once('../app/api/get_one_client_info.php');

$client = getClientInfo($code);
if ($client['age_group'] == 'White') {
  $service = $client['service_id'];
  $date = $client['date'] ?? date('Y-m-d');
  header("Location: ../pcmi/pcmi.php?service=$service&client_id=$code&date=$date");
  exit;
} elseif ($client['age_group'] == 'Yellow') {
  $service = $client['service_id'];
  $date = $client['date'] ?? date('Y-m-d');
  header("Location: ../pcmi/pcmi-yellow.php?service=$service&client_id=$code&date=$date");
  exit;
} elseif ($client['age_group'] == 'Red') {
  $service = $client['service_id'];
  $date = $client['date'] ?? date('Y-m-d');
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
            $period = date('F-Y', strtotime($date));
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
             
<form action="../app/views/complete_token.php" method="post" onsubmit="turnGreen(this)">
  <input type="hidden" name="client_id" value="<?= $code ?>">
  <input type="hidden" name="date" value="<?= $date ?>">
  <input type="hidden" name="service" value="<?= $service ?>">

  <button 
    type="submit" 
    name="completed" 
    class="btn btn-warning position-relative m-2"
    id="completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>"
  >
    Complete
  </button>
</form>

<script>
document.addEventListener("DOMContentLoaded", function() {
  const btnId = "completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>";
  const button = document.getElementById(btnId);
  const urlParams = new URLSearchParams(window.location.search);

  // If already marked as completed in localStorage
  if (localStorage.getItem(btnId) === "completed") {
    markButtonCompleted(button);
  }

  // If redirected with ?completed=1, mark it now
  if (urlParams.get("completed") === "0") {
    markButtonCompleted(button);
    localStorage.setItem(btnId, "completed");
  }
});

function markButtonCompleted(button) {
  if (!button) return;
  button.classList.remove("btn-warning");
  button.classList.add("btn-success");
  button.textContent = "Completed";
  // button.disabled = true; // optional
}

function turnGreen(form) {
  // Do nothing visually here — only change after successful PHP redirect
}
</script>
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
  (() => {
    console.log("✅ Autosave script initialized");

    const patientIdEl = document.getElementById('patient_id');
    const patientId = patientIdEl ? patientIdEl.value : null;

    const entryIdEl = document.getElementById('entry_id');
    const saveBadge = document.getElementById('saveBadge');
    const toastContainer = document.getElementById('toastContainer');
    const ENDPOINT = new URL('../labour-guide/save_field_maternity.php', window.location.href).toString();

    if (!entryIdEl) {
      console.error("❌ Missing #entry_id element. Aborting autosave.");
      return;
    }
    if (!patientId) {
      console.error("❌ Missing #patient_id value. Autosave will not work.");
    }
    if (!toastContainer) {
      console.warn("⚠️ Toast container #toastContainer not found. Toasts will not be shown.");
    }

    const entryId = entryIdEl.value;
    const autosaveInputs = document.querySelectorAll('.autosave');
    const totalFields = autosaveInputs.length;

    const touchedFields = new Set();
    const savedData = {};

    // Utility: Calculate EDD from LMP (+280 days)
    const calculateEDD = (lmpDateStr) => {
      const lmpDate = new Date(lmpDateStr);
      if (isNaN(lmpDate)) return '';
      lmpDate.setDate(lmpDate.getDate() + 280);
      return lmpDate.toISOString().split('T')[0];
    };

    // Utility: Calculate Gestational Age in weeks from LMP to today
    const calculateGestationalAgeWeeks = (lmpStr) => {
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
    <div class="d-flex">
      <div class="toast-body">${message}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>`;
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
        console.warn("🚨 Cannot save: patient ID is missing.");
        return;
      }

      console.log(`💾 Saving: ${field} =`, value);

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

</script>
<script>
  function updateLaborJsonInput() {
    const data = {};
    document.querySelectorAll('[data-field]:not(.autosave)').forEach(input => {
      const field = input.getAttribute('data-field');
      if (field) data[field] = input.value.trim();
    });

    const hiddenInput = document.getElementById('labor_and_delivery_json');
    if (hiddenInput) {
      hiddenInput.value = JSON.stringify(data);
      hiddenInput.dispatchEvent(new Event('blur')); // Trigger autosave
    }
  }

  document.querySelectorAll('[data-field]:not(.autosave)').forEach(input => {
    input.addEventListener('input', updateLaborJsonInput);
  });

  document.addEventListener('DOMContentLoaded', updateLaborJsonInput);
</script>
<!-- newborn -->
<script>
  // Debounce helper
  function debounce(func, wait) {
    let timeout;
    return function (...args) {
      clearTimeout(timeout);
      timeout = setTimeout(() => func.apply(this, args), wait);
    };
  }

  // Save form data locally and send to server
  function saveFormData() {
    const data = {};

    document.querySelectorAll('.autosave').forEach(input => {
      const tableRow = input.closest('tr');
      const table = input.closest('table');

      if (table && table.id) {
        // If input inside a table, group data by table id and row index
        if (!data[table.id]) data[table.id] = [];
        const rowIndex = Array.from(table.tBodies[0].rows).indexOf(tableRow);
        if (!data[table.id][rowIndex]) data[table.id][rowIndex] = {};
        data[table.id][rowIndex][input.getAttribute('data-field')] = input.value;
      } else {
        // Regular inputs outside tables
        data[input.getAttribute('data-field')] = input.value;
      }
    });

    // Save to localStorage
    localStorage.setItem('maternity_form_data', JSON.stringify(data));
    console.log('Autosaved locally:', data);

    // Send to server
    saveToServer(data);
  }

  function saveToServer(data) {
    fetch('../labour-guide/save_field_maternity.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    })
      .then(res => res.json())
      .then(response => {
        console.log('Saved to server:', response);
      })
      .catch(err => {
        console.error('Save error:', err);
      });
  }

  // Debounced version to avoid excessive server calls
  const debouncedSaves = debounce(saveFormData, 500);

  // Attach autosave listeners to inputs/selects with .autosave class
  function attachAutosaveListeners() {
    document.querySelectorAll('.autosave').forEach(input => {
      input.removeEventListener('input', debouncedSaves); // avoid duplicates
      input.addEventListener('input', debouncedSaves);
    });
  }

  // On page load, attach listeners
  document.addEventListener('DOMContentLoaded', () => {
    attachAutosaveListeners();
  });

  // Debounce function to limit how often save triggers
  function debounce(fn, delay) {
    let timeout;
    return function (...args) {
      clearTimeout(timeout);
      timeout = setTimeout(() => fn.apply(this, args), delay);
    };
  }

  // Save form data locally and send to server
  function saveFormData() {
    const data = {};
    // Select all inputs and textareas with data-field attribute
    document.querySelectorAll('[data-field]').forEach(el => {
      data[el.getAttribute('data-field')] = el.value;
    });

    // Save locally
    localStorage.setItem('maternity_form_data', JSON.stringify(data));
    console.log('Autosaved locally:', data);

    // Send to server
    fetch('../labour-guide/save_field_maternity.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    })
    .then(res => res.json())
    .then(resp => console.log('Saved to server:', resp))
    .catch(err => console.error('Save error:', err));
  }

  // Debounced version (500ms)
  const debouncedSave = debounce(saveFormData, 500);

  // Attach listeners on page load
  window.addEventListener('DOMContentLoaded', () => {
    // Prefill saved data
    const savedData = localStorage.getItem('maternity_form_data');
    if (savedData) {
      const data = JSON.parse(savedData);
      Object.keys(data).forEach(key => {
        const el = document.querySelector(`[data-field="${key}"]`);
        if (el) el.value = data[key];
      });
    }

    // Attach input/change events for autosave
    document.querySelectorAll('[data-field]').forEach(el => {
      el.removeEventListener('input', debouncedSave); // prevent duplicates
      el.addEventListener('input', debouncedSave);
    });
  });
</script>


<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
=======
<!DOCTYPE html>
<html lang="en">
<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
error_reporting(1 | 0);
session_start();
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = $_GET['service'] ?? null;


include '../link.php';
include __DIR__ . '/../link_base_url.php';
include __DIR__ . '/../link2.php'; // uses your Database class

include_once('../app/api/get_one_client_info.php');

$client = getClientInfo($code);
if ($client['age_group'] == 'White') {
  $service = $client['service_id'];
  $date = $client['date'] ?? date('Y-m-d');
  header("Location: ../pcmi/pcmi.php?service=$service&client_id=$code&date=$date");
  exit;
} elseif ($client['age_group'] == 'Yellow') {
  $service = $client['service_id'];
  $date = $client['date'] ?? date('Y-m-d');
  header("Location: ../pcmi/pcmi-yellow.php?service=$service&client_id=$code&date=$date");
  exit;
} elseif ($client['age_group'] == 'Red') {
  $service = $client['service_id'];
  $date = $client['date'] ?? date('Y-m-d');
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
            $period = date('F-Y', strtotime($date));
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
             
<form action="../app/views/complete_token.php" method="post" onsubmit="turnGreen(this)">
  <input type="hidden" name="client_id" value="<?= $code ?>">
  <input type="hidden" name="date" value="<?= $date ?>">
  <input type="hidden" name="service" value="<?= $service ?>">

  <button 
    type="submit" 
    name="completed" 
    class="btn btn-warning position-relative m-2"
    id="completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>"
  >
    Complete
  </button>
</form>

<script>
document.addEventListener("DOMContentLoaded", function() {
  const btnId = "completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>";
  const button = document.getElementById(btnId);
  const urlParams = new URLSearchParams(window.location.search);

  // If already marked as completed in localStorage
  if (localStorage.getItem(btnId) === "completed") {
    markButtonCompleted(button);
  }

  // If redirected with ?completed=1, mark it now
  if (urlParams.get("completed") === "0") {
    markButtonCompleted(button);
    localStorage.setItem(btnId, "completed");
  }
});

function markButtonCompleted(button) {
  if (!button) return;
  button.classList.remove("btn-warning");
  button.classList.add("btn-success");
  button.textContent = "Completed";
  // button.disabled = true; // optional
}

function turnGreen(form) {
  // Do nothing visually here — only change after successful PHP redirect
}
</script>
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
  (() => {
    console.log("✅ Autosave script initialized");

    const patientIdEl = document.getElementById('patient_id');
    const patientId = patientIdEl ? patientIdEl.value : null;

    const entryIdEl = document.getElementById('entry_id');
    const saveBadge = document.getElementById('saveBadge');
    const toastContainer = document.getElementById('toastContainer');
    const ENDPOINT = new URL('../labour-guide/save_field_maternity.php', window.location.href).toString();

    if (!entryIdEl) {
      console.error("❌ Missing #entry_id element. Aborting autosave.");
      return;
    }
    if (!patientId) {
      console.error("❌ Missing #patient_id value. Autosave will not work.");
    }
    if (!toastContainer) {
      console.warn("⚠️ Toast container #toastContainer not found. Toasts will not be shown.");
    }

    const entryId = entryIdEl.value;
    const autosaveInputs = document.querySelectorAll('.autosave');
    const totalFields = autosaveInputs.length;

    const touchedFields = new Set();
    const savedData = {};

    // Utility: Calculate EDD from LMP (+280 days)
    const calculateEDD = (lmpDateStr) => {
      const lmpDate = new Date(lmpDateStr);
      if (isNaN(lmpDate)) return '';
      lmpDate.setDate(lmpDate.getDate() + 280);
      return lmpDate.toISOString().split('T')[0];
    };

    // Utility: Calculate Gestational Age in weeks from LMP to today
    const calculateGestationalAgeWeeks = (lmpStr) => {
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
    <div class="d-flex">
      <div class="toast-body">${message}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>`;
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
        console.warn("🚨 Cannot save: patient ID is missing.");
        return;
      }

      console.log(`💾 Saving: ${field} =`, value);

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

</script>
<script>
  function updateLaborJsonInput() {
    const data = {};
    document.querySelectorAll('[data-field]:not(.autosave)').forEach(input => {
      const field = input.getAttribute('data-field');
      if (field) data[field] = input.value.trim();
    });

    const hiddenInput = document.getElementById('labor_and_delivery_json');
    if (hiddenInput) {
      hiddenInput.value = JSON.stringify(data);
      hiddenInput.dispatchEvent(new Event('blur')); // Trigger autosave
    }
  }

  document.querySelectorAll('[data-field]:not(.autosave)').forEach(input => {
    input.addEventListener('input', updateLaborJsonInput);
  });

  document.addEventListener('DOMContentLoaded', updateLaborJsonInput);
</script>
<!-- newborn -->
<script>
  // Debounce helper
  function debounce(func, wait) {
    let timeout;
    return function (...args) {
      clearTimeout(timeout);
      timeout = setTimeout(() => func.apply(this, args), wait);
    };
  }

  // Save form data locally and send to server
  function saveFormData() {
    const data = {};

    document.querySelectorAll('.autosave').forEach(input => {
      const tableRow = input.closest('tr');
      const table = input.closest('table');

      if (table && table.id) {
        // If input inside a table, group data by table id and row index
        if (!data[table.id]) data[table.id] = [];
        const rowIndex = Array.from(table.tBodies[0].rows).indexOf(tableRow);
        if (!data[table.id][rowIndex]) data[table.id][rowIndex] = {};
        data[table.id][rowIndex][input.getAttribute('data-field')] = input.value;
      } else {
        // Regular inputs outside tables
        data[input.getAttribute('data-field')] = input.value;
      }
    });

    // Save to localStorage
    localStorage.setItem('maternity_form_data', JSON.stringify(data));
    console.log('Autosaved locally:', data);

    // Send to server
    saveToServer(data);
  }

  function saveToServer(data) {
    fetch('../labour-guide/save_field_maternity.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    })
      .then(res => res.json())
      .then(response => {
        console.log('Saved to server:', response);
      })
      .catch(err => {
        console.error('Save error:', err);
      });
  }

  // Debounced version to avoid excessive server calls
  const debouncedSaves = debounce(saveFormData, 500);

  // Attach autosave listeners to inputs/selects with .autosave class
  function attachAutosaveListeners() {
    document.querySelectorAll('.autosave').forEach(input => {
      input.removeEventListener('input', debouncedSaves); // avoid duplicates
      input.addEventListener('input', debouncedSaves);
    });
  }

  // On page load, attach listeners
  document.addEventListener('DOMContentLoaded', () => {
    attachAutosaveListeners();
  });

  // Debounce function to limit how often save triggers
  function debounce(fn, delay) {
    let timeout;
    return function (...args) {
      clearTimeout(timeout);
      timeout = setTimeout(() => fn.apply(this, args), delay);
    };
  }

  // Save form data locally and send to server
  function saveFormData() {
    const data = {};
    // Select all inputs and textareas with data-field attribute
    document.querySelectorAll('[data-field]').forEach(el => {
      data[el.getAttribute('data-field')] = el.value;
    });

    // Save locally
    localStorage.setItem('maternity_form_data', JSON.stringify(data));
    console.log('Autosaved locally:', data);

    // Send to server
    fetch('../labour-guide/save_field_maternity.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    })
    .then(res => res.json())
    .then(resp => console.log('Saved to server:', resp))
    .catch(err => console.error('Save error:', err));
  }

  // Debounced version (500ms)
  const debouncedSave = debounce(saveFormData, 500);

  // Attach listeners on page load
  window.addEventListener('DOMContentLoaded', () => {
    // Prefill saved data
    const savedData = localStorage.getItem('maternity_form_data');
    if (savedData) {
      const data = JSON.parse(savedData);
      Object.keys(data).forEach(key => {
        const el = document.querySelector(`[data-field="${key}"]`);
        if (el) el.value = data[key];
      });
    }

    // Attach input/change events for autosave
    document.querySelectorAll('[data-field]').forEach(el => {
      el.removeEventListener('input', debouncedSave); // prevent duplicates
      el.addEventListener('input', debouncedSave);
    });
  });
</script>


<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>