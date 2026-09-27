<?php

/**
 * reception/index.php
 *
 * Reception module — presentation-only reorganization of the former
 * medisoft/homex.php. Every include, query, session/auth check and business
 * rule below is IDENTICAL to the live homex.php; only path depth changed
 * (this file lives one directory deeper, at medisoft/reception/ instead of
 * medisoft/), and the visual chrome around them was rebuilt using the
 * Medisoft design system (docs/MEDISOFT_DESIGN_SYSTEM.md, reference
 * implementation in care/). See docs/CARE_DESIGN_SYSTEM.md for the source
 * design language this reuses.
 *
 * homex.php itself now redirects here (see its own header comment) so every
 * existing link/bookmark/menu item across Medisoft that points at
 * homex.php keeps working unchanged.
 *
 * NOTE ON INCLUDED TAB CONTENT: app/views/forms/registration.php,
 * app/views/list_patients.php, app/views/new_service.php,
 * app/views/ncds_patients.php, app/views/anc_patients.php,
 * app/views/triage.php and kosora/update-existing_patient.php are included
 * below EXACTLY as homex.php included them - none of those files were
 * edited (list_patients.php, new_service.php, ncds_patients.php,
 * anc_patients.php, triage.php and the kosora file are also shared with
 * homex_1.php, an older parallel copy of this page, so their internals are
 * out of scope for this reorg). Their bare-relative links/asset paths
 * (e.g. new_service.php's "detail/details.php" navigation) are kept
 * working purely via the <base href> tag below, computed to point at the
 * Medisoft application root — not by editing those files.
 */

error_reporting(1 | 0);
$title = "Register Patient";

/* ===== session ===== */
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
require_once __DIR__ . '/../cbhi/cbhi_role_guard.php';
cbhi_restrict_medisoft_access();

/* ===== includes (identical to homex.php, minus the Bootstrap-era layout
   header - its markup is replaced by sections/sidebar.php + sections/topbar.php
   below; its only functional export, the BASE_URL constant, is preserved by
   including link_base_url.php directly). ===== */
include __DIR__ . '/../link_base_url.php';
include __DIR__ . '/../link.php';
include __DIR__ . '/../encounters/hie_credential.php';
include_once __DIR__ . '/../app/api/get_one_client_info.php';

if (empty($_SESSION['name'])) {
  header("Location: ../login.php");
  exit;
}

$error = $error ?? ''; // avoid undefined notice

// stock inventory
include __DIR__ . "/../stock_inventory.php";

//////////////////////// session timeout
$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: ../logout.php");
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

/* include insurance components (functions) */
include __DIR__ . '/../app/views/components/insurance_component.php';
include __DIR__ . '/../app/views/components/insurance_modals_component.php';

/* ===== robust BASE URL — anchored to the Medisoft application ROOT
   (one level up from this file), not to reception/'s own directory, so
   every included tab's "base_url + 'app/api/...'" call and the <base href>
   tag below keep resolving exactly where they did when this logic lived
   directly at the Medisoft root. Same computation homex.php always used,
   just targeted one directory higher. ===== */
$doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$dir = realpath(__DIR__ . '/..');
if ($doc && $dir && strpos($dir, $doc) === 0) {
  $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen($doc)));
  $PHP_BASE = rtrim($rel, '/') . '/';
  if ($PHP_BASE === '//' || $PHP_BASE === '') $PHP_BASE = '/';
} else {
  $dirFromScript = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\');
  $PHP_BASE = ($dirFromScript === '' || $dirFromScript === '.') ? '/' : $dirFromScript . '/';
}

/* ===== origin ===== */
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$ORIGIN = $scheme . '://' . $host;

/* ===== RHIP Origin ===== */
$RHIP_ORIGIN = defined('RHIP_ORIGIN') ? RHIP_ORIGIN : ($_SERVER['RHIP_ORIGIN'] ?? 'http://localhost');

/* Preserved verbatim from homex.php (path corrected for the move); value is
   unused elsewhere in this file today, same as it was in homex.php. */
$file = 'scrape_login/assets/' . DIRECTORY_SEPARATOR . 'familyInfo.json';
$familyInfo = json_decode(@file_get_contents(__DIR__ . '/../scrape_login/assets/familyInfo.json'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <!-- Every relative href/src/action on this page (including inside the
       untouched legacy tab includes below) resolves against the Medisoft
       application root via this tag, computed the same directory-independent
       way $PHP_BASE is above - so this keeps working under any install
       folder/facility name. -->
  <base href="<?= htmlspecialchars($ORIGIN . $PHP_BASE) ?>">
  <title><?= htmlspecialchars($title) ?> &middot; Medisoft Reception</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />

  <!-- Bootstrap + icon/table libraries (same versions/sources homex.php's
       shared layout header loaded) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="bootstrap/js/bootstrap.min.js"></script>

  <!-- Legacy Medisoft stylesheet (kept so any styling the untouched tab
       content still relies on continues to apply) -->
  <link rel="stylesheet" href="css/home.css">

  <!-- Medisoft design system: tokens + reusable components (care is the
       reference implementation), then Reception's own theming layer on top -->
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="reception/css/reception.css">

  <!-- Shared age formatter + patient-list script (unchanged dependency of
       the "Existing" tab) -->
  <script src="app/views/js/age_display.js?v=<?= @filemtime(__DIR__ . '/../app/views/js/age_display.js') ?: '1' ?>"></script>
  <script src="app/views/js/list_patient.js?v=<?= @filemtime(__DIR__ . '/../app/views/js/list_patient.js') ?: '1' ?>"></script>
  <script src="script.js"></script>
  <script src="scrape_login/suggestions.js"></script>
  <script src="app/views/js/getvote.js"></script>

  <script>
    var filePath = 'scrape_login/assets/familyInfo.json';
    var previousModifiedTime = null;
    function checkFileUpdated(callback) {
      var xhr = new XMLHttpRequest();
      xhr.open('GET', filePath, true);
      xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) {
          var modifiedTime = xhr.getResponseHeader('Last-Modified');
          if (modifiedTime !== previousModifiedTime) { callback('0'); } else { callback('1'); }
          previousModifiedTime = modifiedTime;
        }
      };
      xhr.send();
    }
    const base_url = <?= json_encode($PHP_BASE) ?>;
  </script>

  <script>
    (function () {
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
        insuranceEligibility: ROOT + 'app/api/insurance_eligibility.php',
        ROOT,
        rhipOrigin: <?= json_encode($RHIP_ORIGIN) ?>
      };
      window.base_url = BASE;
    })();
  </script>

  <!-- Triage tab: count of patients still Pending. Deliberately reuses
       app/api/triage_status.php and the same "not Completed" rule the
       Triage queue itself applies, so the badge can never drift from the
       table it summarises - the Pending/Completed decision lives in
       TriageStatusModel and nowhere else. Always reports TODAY, whatever
       date range the queue happens to be filtered to; a number that
       silently changed meaning with the filter would mislead.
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

  <!-- Modal centering fix (unchanged from homex.php) -->
  <style id="force-modal-center-homex">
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

    #insuranceEligibilityModal.modal.show,
    #mmiOtpModal.modal.show,
    #patientUpdateModal.modal.show {
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
    }

    #insuranceEligibilityModal .modal-dialog,
    #mmiOtpModal .modal-dialog,
    #patientUpdateModal .modal-dialog {
      margin: 0 !important;
      width: min(95vw, 900px) !important;
      max-width: 900px !important;
    }

    #mmiOtpModal .modal-dialog {
      width: min(95vw, 520px) !important;
      max-width: 520px !important;
    }

    #insuranceEligibilityModal .modal-content,
    #mmiOtpModal .modal-content,
    #patientUpdateModal .modal-content {
      max-height: 90vh !important;
    }

    #insuranceEligibilityModal .modal-body {
      max-height: 70vh !important;
      overflow: auto !important;
    }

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
</head>

<body class="hz-body">
  <div class="hz-app">
    <?php include __DIR__ . '/sections/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/sections/topbar.php'; ?>

      <div class="hz-content">
        <div class="tab-content" id="patientTabContent">

          <!-- Add New Patient -->
          <div class="tab-pane fade show active" id="addPatient" role="tabpanel" aria-labelledby="add-patient-tab">
            <div class="hz-recp-head"><h1>Add New Patient</h1></div>
            <div id="addPatientForm">
              <?php include __DIR__ . '/../app/views/forms/registration.php'; ?>
            </div>
          </div>

          <!-- Existing Patients -->
          <div class="tab-pane fade" id="existing" role="tabpanel" aria-labelledby="existing-tab">
            <div class="hz-recp-head"><h1>Existing</h1></div>
            <div class="col-12" id="existingPatientList">
              <?php include __DIR__ . '/../app/views/list_patients.php'; ?>
            </div>
          </div>

          <!-- New Service -->
          <div class="tab-pane fade" id="newService" role="tabpanel" aria-labelledby="new-service-tab">
            <div class="hz-recp-head"><h1>Get New Service</h1></div>
            <div class="col-12" id="newServicePatientList">
              <?php include __DIR__ . '/../app/views/new_service.php'; ?>
            </div>
          </div>

          <!-- Insurance -->
          <div class="tab-pane fade" id="insuranceTab" role="tabpanel" aria-labelledby="insurance-tab">
            <div class="hz-recp-head"><h1>Insurance</h1></div>
            <?php
            if (function_exists('renderInsuranceTab')) {
              renderInsuranceTab($section);
            } else {
              echo '<div class="hz-recp-error">Insurance component not loaded.</div>';
            }
            ?>
          </div>

          <!-- NCDS Patients -->
          <div class="tab-pane fade" id="ncds" role="tabpanel" aria-labelledby="ncds-tab">
            <div class="hz-recp-head"><h1>NCDS Patients</h1></div>
            <div class="col-12" id="ncdsPatientList">
              <?php include __DIR__ . '/../app/views/ncds_patients.php'; ?>
            </div>
          </div>

          <!-- ANC Patients -->
          <div class="tab-pane fade" id="anc" role="tabpanel" aria-labelledby="anc-tab">
            <div class="hz-recp-head"><h1>ANC Patients</h1></div>
            <div class="col-12" id="ancPatientList">
              <?php include __DIR__ . '/../app/views/anc_patients.php'; ?>
            </div>
          </div>

          <!-- Triage -->
          <div class="tab-pane fade" id="triage" role="tabpanel" aria-labelledby="triage-tab">
            <div class="hz-recp-head"><h1>Triage</h1></div>
            <div class="col-12" id="triageContent">
              <?php include __DIR__ . '/../app/views/triage.php'; ?>
            </div>
          </div>

          <!-- Update UPID -->
          <div class="tab-pane fade" id="tpNida" role="tabpanel" aria-labelledby="tp-nida-tab">
            <div class="hz-recp-head"><h1>Update UPID for TP-NIDA Patients</h1></div>
            <div class="col-12" id="tpNidaContent">
              <?php include __DIR__ . '/../kosora/update-existing_patient.php'; ?>
            </div>
          </div>

        </div>

        <?php if (!empty($error)): ?>
          <div class="hz-recp-error"><?= $error ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- render modals + JS OUTSIDE the shell (component) -->
  <?php
  if (function_exists('renderInsuranceOverlaysAndScripts')) {
    renderInsuranceOverlaysAndScripts();
  }
  ?>

  <!-- MOVE MODALS TO BODY (prevents right-side pushing) -->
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

  <!-- Presentation only: keeps the topbar crumb text in sync with whichever
       sidebar section is active. Does not affect which pane is shown -
       Bootstrap's own tab.js (loaded above) still owns that. -->
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var crumb = document.getElementById('hzReceptionCrumb');
      var tabs = document.getElementById('patientTabs');
      if (!crumb || !tabs) return;
      tabs.querySelectorAll('[data-bs-toggle="tab"]').forEach(function (link) {
        link.addEventListener('shown.bs.tab', function (e) {
          crumb.textContent = e.target.dataset.label || e.target.textContent.trim();
        });
      });
    });
  </script>
</body>
</html>
