<?php

error_reporting(1 | 0);
$title = "Register Patient";

/* ===== session ===== */
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
require_once __DIR__ . '/cbhi/cbhi_role_guard.php';
cbhi_restrict_medisoft_access();

/* ===== includes ===== */
include __DIR__ . '/app/views/layouts/header.php';
include __DIR__ . '/link.php';
include __DIR__ . '/encounters/hie_credential.php';
include_once __DIR__ . '/app/api/get_one_client_info.php';

if (empty($_SESSION['name'])) {
  header("Location: login.php");
  exit;
}

$error = $error ?? ''; // avoid undefined notice

// stock inventory 
include __DIR__ ."/stock_inventory.php";

//////////////////////// session timeout
$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: logout.php");
    exit;
  }
}
$_SESSION['timeout'] = time();

/* ===== data ===== */
$insurances = $link->query("SELECT id, insurance FROM insurances");
$services   = $link->query("SELECT id, service FROM services");
$stations   = $link->query("SELECT sector_id, sector FROM sectors_client");

$sections   = $link->query("SELECT fosaid FROM address");
$section    = $sections ? ($sections->fetch_assoc() ?: []) : [];

$user       = $_SESSION['user_id'] ?? '';
$offline    = getOffline();
$online     = (int)($offline['offline'] ?? 0);

/* ✅ include insurance components (functions) */
include __DIR__ . '/app/views/components/insurance_component.php';
include __DIR__ . '/app/views/components/insurance_modals_component.php';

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

      // ✅ eligibility endpoint (change filename if yours differs)
      insuranceEligibility: ROOT + 'app/api/insurance_eligibility.php',

      ROOT,
      rhipOrigin: <?= json_encode($RHIP_ORIGIN) ?>
    };

    window.base_url = BASE;
  })();
</script>

<!-- Triage tab: count of patients still Pending.
     Deliberately reuses app/api/triage_status.php and the same
     "not Completed" rule the Triage queue itself applies, so the badge can
     never drift from the table it summarises - the Pending/Completed decision
     lives in TriageStatusModel and nowhere else.
     Always reports TODAY, whatever date range the queue happens to be filtered
     to; a number that silently changed meaning with the filter would mislead.
     app/views/triage.php calls this again after a successful save. -->
<script>
  window.refreshTriagePendingBadge = function () {
    var badge = document.getElementById("triage-pending-badge");
    if (!badge || !window.jQuery || !window.base_url) return;

    var today = new Date().toISOString().split("T")[0];

    jQuery.get(window.base_url + "/app/api/triage_status.php", {
        from: today,
        to: today,
        search: ""
      })
      .done(function (data) {
        var n = Array.isArray(data) ? data.filter(function (c) {
          return c.triage_status !== "Completed";
        }).length : 0;
        badge.textContent = n;
        badge.classList.toggle("d-none", n === 0);
      })
      .fail(function () {
        // Never show a stale or invented number - hide it instead.
        badge.classList.add("d-none");
      });
  };

  document.addEventListener("DOMContentLoaded", function () {
    window.refreshTriagePendingBadge();
  });
</script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- ✅ FIX MODAL CENTERING (PUT HERE IN HOMEX.PHP) -->
<style id="force-modal-center-homex">
  /* Force modal overlay to cover full screen */
  #insuranceEligibilityModal,
  #mmiOtpModal,
  #patientUpdateModal {
    position: fixed !important;
    inset: 0 !important;
    width: 100% !important;
    height: 100% !important;
    padding: 1rem !important;
    overflow-y: auto !important;
    z-index: 20000 !important;
  }

  /* When modal is open, use flex to center dialog */
  #insuranceEligibilityModal.modal.show,
  #mmiOtpModal.modal.show,
  #patientUpdateModal.modal.show {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
  }

  /* Remove margins that may push it to the right */
  #insuranceEligibilityModal .modal-dialog,
  #mmiOtpModal .modal-dialog,
  #patientUpdateModal .modal-dialog {
    margin: 0 !important;
    width: min(95vw, 900px) !important;
    max-width: 900px !important;
  }

  /* OTP modal smaller */
  #mmiOtpModal .modal-dialog {
    width: min(95vw, 520px) !important;
    max-width: 520px !important;
  }

  /* keep content inside viewport */
  #insuranceEligibilityModal .modal-content,
  #mmiOtpModal .modal-content,
  #patientUpdateModal .modal-content {
    max-height: 90vh !important;
  }

  /* scroll inside eligibility modal body */
  #insuranceEligibilityModal .modal-body {
    max-height: 70vh !important;
    overflow: auto !important;
  }

  /* backdrop always full screen and behind modal */
  .modal-backdrop {
    position: fixed !important;
    inset: 0 !important;
    z-index: 19999 !important;
  }

  @media (max-width: 576px) {
    #insuranceEligibilityModal,
    #mmiOtpModal {
      padding: 0.75rem !important;
    }
  }
</style>

<body>
  <div class="container p-2 bg-info">
    <div class="card" style="min-height: 130vh; background-color: #EFEFEF;width:100%;">
      <div class="card-header">
        <?php
        require "php/header.php";
        createHeaderHome('home', 'Home', 'Insurance & UPID generate');
        $file = 'scrape_login/assets/' . DIRECTORY_SEPARATOR . 'familyInfo.json';
        $familyInfo = json_decode(@file_get_contents('scrape_login/assets/familyInfo.json'));
        ?>
      </div>

      <div class="card-body">
        <div class="row border border-primary rounded p-2 mb-2">
          <div class="col-12 col-md-3 col-lg-4 mb-2 p-2 border-bottom border-primary" style="background-color: #D6E4FF;">
            <h4 class="text-left mx-3 text-primary">Register Patient</h4>
          </div>

          <div class="col-12 col-md-3 col-lg-3 mb-2 border-bottom border-primary" style="background-color: #D6E4FF;">
            <!-- reserved -->
          </div>

          <div class="col-12 col-md-5 mb-2 p-2 border-bottom border-primary rounded-end" style="background-color: #D6E4FF;">
            
            <form class="row" method="POST" action="" onsubmit="senddata(event);alert('You are logged in..!')">
              <div class="col-sm-8 d-flex">
                <label for="" class="mt-2 mx-2">Kwivuza</label>
                <input type="text" class="form-control" placeholder="Tel" name="username" id="username" value="">
                <input type="password" class="form-control ml-2" placeholder="Enter password" name="pswd" id="pswd" value="">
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
                   id="add-patient-tab" data-bs-toggle="tab"
                   href="#addPatient" role="tab" aria-controls="addPatient" aria-selected="true">
                  Add New Patient
                </a>
              </li>

              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light"
                   id="existing-tab" data-bs-toggle="tab"
                   href="#existing" role="tab" aria-controls="existing" aria-selected="false">
                  Existing
                </a>
              </li>

              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light"
                   id="new-service-tab" data-bs-toggle="tab"
                   href="#newService" role="tab" aria-controls="newService" aria-selected="false">
                  Get New Service
                </a>
              </li>

              <!-- ✅ Insurance Tab Button -->
              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light"
                   id="insurance-tab" data-bs-toggle="tab"
                   href="#insuranceTab" role="tab" aria-controls="insuranceTab" aria-selected="false">
                  Insurance Tab
                </a>
              </li>

              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light"
                   id="ncds-tab" data-bs-toggle="tab"
                   href="#ncds" role="tab" aria-controls="ncds" aria-selected="false">
                  NCDS Patients
                </a>
              </li>

              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light"
                   id="anc-tab" data-bs-toggle="tab"
                   href="#anc" role="tab" aria-controls="anc" aria-selected="false">
                  ANC Patients
                </a>
              </li>

              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light"
                   id="triage-tab" data-bs-toggle="tab"
                   href="#triage" role="tab" aria-controls="triage" aria-selected="false">
                  Triage
                  <span id="triage-pending-badge" class="badge bg-warning text-dark ms-1 d-none">0</span>
                </a>
              </li>

              <li class="nav-item">
                <a class="nav-link text-primary border border-primary mx-1 bg-light"
                   id="tp-nida-tab" data-bs-toggle="tab"
                   href="#tpNida" role="tab" aria-controls="tpNida" aria-selected="false">
                  Update UPID
                </a>
              </li>

            </ul>

            <div class="tab-content w-100 p-2 bg-light border border-secondary m-1 rounded" id="patientTabContent">

              <!-- Add New Patient -->
              <div class="tab-pane fade show active" id="addPatient" role="tabpanel" aria-labelledby="add-patient-tab">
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
              <div class="tab-pane fade" id="newService" role="tabpanel" aria-labelledby="new-service-tab">
                <div class="p-3">
                  <h5>New Service</h5>
                  <div class="col-12" id="newServicePatientList">
                    <?php include __DIR__ . '/app/views/new_service.php'; ?>
                  </div>
                </div>
              </div>

              <!-- ✅ INSURANCE TAB (render from component) -->
              <div class="tab-pane fade" id="insuranceTab" role="tabpanel" aria-labelledby="insurance-tab">
                <?php
                if (function_exists('renderInsuranceTab')) {
                  renderInsuranceTab($section);
                } else {
                  echo '<div class="alert alert-danger">Insurance component not loaded.</div>';
                }
                ?>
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

              <!-- Triage -->
              <div class="tab-pane fade" id="triage" role="tabpanel" aria-labelledby="triage-tab">
                <div class="p-3">
                  <h5>Triage</h5>
                  <div class="col-12" id="triageContent">
                    <?php include __DIR__ . '/app/views/triage.php'; ?>
                  </div>
                </div>
              </div>

              <!-- Update UPID -->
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

  <!-- ✅ render modals + JS OUTSIDE tab content (component) -->
  <?php
  if (function_exists('renderInsuranceOverlaysAndScripts')) {
    renderInsuranceOverlaysAndScripts();
  }
  ?>

  <!-- ✅ MOVE MODALS TO BODY (prevents right-side pushing) -->
  <script>
    window.addEventListener("load", function () {
      ["insuranceEligibilityModal", "mmiOtpModal", "patientUpdateModal"].forEach(function (id) {
        const el = document.getElementById(id);
        if (!el) return;

        if (el.parentElement !== document.body) {
          document.body.appendChild(el);
        }
      });
    });
  </script>

  <script src="app/views/js/locations.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
