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
/* 2026-10-11: the health center's name (address.hc) for the topbar chip; never blocks the page if it cannot be read. */
$hz_hc = '';
try { $hz_r = $link->query("SELECT hc FROM address WHERE address_id = 1 LIMIT 1"); if ($hz_r && ($hz_row = $hz_r->fetch_assoc())) { $hz_hc = trim((string) ($hz_row['hc'] ?? '')); } } catch (Throwable $e) { $hz_hc = ''; }

$user       = $_SESSION['user_id'] ?? '';
$offline    = getOffline();
$online     = (int)($offline['offline'] ?? 0);

/* Real, existing data for the Worklist > Insurance cards: how many patients
   are already linked to each insurance, via the same insurance_patients
   join table app/api/get_insurances.php already reads. This is a literal
   COUNT on an existing relation, not a computed/derived business rule -
   if it fails for any reason the cards below just show "—" instead. */
$hz_insurance_counts = [];
try {
  $hz_ic_res = $link->query("SELECT insu_id, COUNT(*) AS cnt FROM insurance_patients GROUP BY insu_id");
  if ($hz_ic_res) {
    while ($hz_ic_row = $hz_ic_res->fetch_assoc()) {
      $hz_insurance_counts[(int) $hz_ic_row['insu_id']] = (int) $hz_ic_row['cnt'];
    }
  }
} catch (Throwable $e) {
  $hz_insurance_counts = [];
}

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
  <link rel="stylesheet" href="reception/css/reception.css?v=<?= @filemtime(__DIR__ . '/css/reception.css') ?: '1' ?>">
  <!-- Reception's own modal controller (.hz-modal) - independent of the two
       conflicting Bootstrap JS versions loaded below; see reception-modals.js
       for why. Only attaches document-level delegated listeners, so load
       order relative to the modal markup itself doesn't matter. -->
  <script src="reception/js/reception-modals.js?v=<?= @filemtime(__DIR__ . '/js/reception-modals.js') ?: '1' ?>"></script>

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
          // same response, same queue: the Waiting List button's count
          // (reception/sections/waiting-list.php) reads it instead of a second request
          if (window.hzWaitingList) window.hzWaitingList.fromTodayFeed(data, today);
        })
        .fail(function () {
          // Never show a stale or invented number - hide it instead.
          badge.classList.add("d-none");
          if (window.hzWaitingList) window.hzWaitingList.fromTodayFeed(null, today);
        });
    };

    document.addEventListener("DOMContentLoaded", function () {
      window.refreshTriagePendingBadge();
    });
  </script>

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <!-- Modal centering fix (unchanged from homex.php) - only patientUpdateModal
       is still rendered on this page; insuranceEligibilityModal/mmiOtpModal
       moved to billing/insurance-eligibility.php along with the Insurance
       Eligibility content that renders them. -->
  <style id="force-modal-center-homex">
    #patientUpdateModal {
      position: fixed !important;
      inset: 0 !important;
      width: 100% !important;
      height: 100% !important;
      padding: 1rem !important;
      overflow-y: auto !important;
      z-index: 20000 !important;
    }

    #patientUpdateModal.modal.show {
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
    }

    #patientUpdateModal .modal-dialog {
      margin: 0 !important;
      width: min(95vw, 900px) !important;
      max-width: 900px !important;
    }

    #patientUpdateModal .modal-content {
      max-height: 90vh !important;
    }

    .modal-backdrop {
      position: fixed !important;
      inset: 0 !important;
      z-index: 19999 !important;
    }
  </style>
</head>

<body class="hz-body hz-recp-page">
  <div class="hz-app">
    <?php include __DIR__ . '/sections/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/sections/topbar.php'; ?>

      <div class="hz-content">
        <div class="tab-content" id="receptionSectionsContent">

          <!-- ===================== WORKLIST ===================== -->
          <div class="tab-pane fade show active" id="worklistPane" role="tabpanel" aria-labelledby="worklist-tab">
            <!-- 2026-10-11: page title hidden on request (the "Worklist" label inside the Actions group below stays).
                 Restore by removing this comment wrapper:
            <div class="hz-recp-head"><h1>Worklist</h1></div>
            -->

            <!-- Actions, in two labelled groups. Every button opens the
                 EXISTING corresponding feature; none of the included files
                 were edited - only their container changed from an inline
                 tab pane to a modal body.
                   WORKLIST - Reception's own actions.
                   BILLING  - where a patient goes next: Waiting List (the
                              open-token queue, each row -> that patient's
                              existing Billing Details), and the Billing
                              module's two pages (the same links its own
                              sidebar, billing/sections/sidebar.php, uses). -->
            <div class="hz-recp-actions">
              <div class="hz-recp-group" role="group" aria-label="Worklist">
                <!-- 2026-10-11: "Worklist" group label hidden on request. Restore by removing this comment wrapper:
                <span class="hz-pwl-lbl" id="hzRecpGrpWorklist">Worklist</span>
                -->
                <div class="hz-recp-toolbar">
                  <button type="button" class="hz-btn hz-btn-primary" data-modal-open="#addPatientModal">
                    <i class="fas fa-plus"></i> Add New Patient
                  </button>
                  <button type="button" class="hz-btn" data-modal-open="#newServiceModal">
                    <i class="fas fa-clipboard-list"></i> Get New Service
                  </button>
                  <button type="button" class="hz-btn" data-modal-open="#ncdsModal">
                    <i class="fas fa-heartbeat"></i> NCDS Patients
                  </button>
                  <button type="button" class="hz-btn" data-modal-open="#ancModal">
                    <i class="fas fa-child"></i> ANC Patients
                  </button>
                  <button type="button" class="hz-btn" data-modal-open="#triageModal">
                    <i class="fas fa-stethoscope"></i> Triage
                    <span id="triage-pending-badge" class="hz-badge hz-badge-danger d-none">0</span>
                  </button>
                  <button type="button" class="hz-btn" data-modal-open="#upidModal">
                    <i class="fas fa-id-card"></i> Update UPID
                  </button>
                </div>
              </div>

              <div class="hz-recp-group hz-recp-group-inline" role="group" aria-labelledby="hzRecpGrpBilling">
                <span class="hz-pwl-lbl" id="hzRecpGrpBilling">Billing</span>
                <div class="hz-recp-toolbar">
                  <?php $hz_wl_btn_class = 'hz-btn'; include __DIR__ . '/sections/waiting-list-button.php'; ?>
                  <a class="hz-btn" href="billing/details.php">
                    <i class="fas fa-bolt"></i> Rapid Entry
                  </a>
                  <a class="hz-btn" href="billing/insurance-eligibility.php">
                    <i class="fas fa-notes-medical"></i> Insurance Eligibility
                  </a>
                </div>
              </div>
            </div>

            <!-- Patient status/navigation: Existing Patients, Paid and Not
                 Paid switch the card below; Insurance opens a modal instead
                 (it isn't a view of the same list, so it never gets the
                 .active highlight - same convention as any other modal
                 trigger in this page). -->
            <nav class="hz-rp-tabs" id="worklistStatusTabs" role="tablist" style="margin-bottom:14px;">
              <button type="button" class="active" id="existing-tab" data-bs-toggle="tab" data-bs-target="#existing"
                      role="tab" aria-controls="existing" aria-selected="true">
                <i class="fas fa-users"></i> Existing Patients
              </button>
              <button type="button" id="paid-tab" data-bs-toggle="tab" data-bs-target="#paid"
                      role="tab" aria-controls="paid" aria-selected="false">
                <i class="fas fa-check-circle"></i> Paid
                <span class="hz-badge hz-badge-info">—</span>
              </button>
              <button type="button" id="notpaid-tab" data-bs-toggle="tab" data-bs-target="#notpaid"
                      role="tab" aria-controls="notpaid" aria-selected="false">
                <i class="fas fa-exclamation-circle"></i> Not Paid
                <span class="hz-badge hz-badge-danger">—</span>
              </button>
              <button type="button" id="insurance-cards-trigger" data-modal-open="#insuranceCardsModal">
                <i class="fas fa-shield-alt"></i> Insurance
              </button>
            </nav>

            <div class="tab-content" id="worklistStatusContent">
              <!-- Existing Patients: the primary/default card -->
              <div class="tab-pane fade show active" id="existing" role="tabpanel" aria-labelledby="existing-tab">
                <div class="col-12" id="existingPatientList">
                  <?php include __DIR__ . '/../app/views/list_patients.php'; ?>
                </div>
              </div>

              <!-- Paid — UI-only placeholder: no reception-wide "paid" logic
                   exists yet (app/api/payment_status.php is scoped to a
                   single day on Get New Service; app/api/ncds_payment_status.php
                   is scoped to NCDS only - neither answers "all paid
                   patients" in general, so nothing is wired up here rather
                   than guessing). -->
              <div class="tab-pane fade" id="paid" role="tabpanel" aria-labelledby="paid-tab">
                <div class="hz-rp-state is-idle">
                  <i class="fas fa-info-circle"></i>
                  <b>Not connected yet</b>
                  <span>Reception doesn't have a single, reception-wide definition of "paid" yet. Per-day payment
                    status already exists behind the <b>Get New Service</b> and <b>NCDS Patients</b> actions — once a
                    general rule is confirmed, this view will list the patients it applies to.</span>
                </div>
              </div>

              <!-- Not Paid — same placeholder rationale as Paid above. -->
              <div class="tab-pane fade" id="notpaid" role="tabpanel" aria-labelledby="notpaid-tab">
                <div class="hz-rp-state is-idle">
                  <i class="fas fa-info-circle"></i>
                  <b>Not connected yet</b>
                  <span>Same as Paid: no reception-wide "not paid" rule is defined yet. Nothing is invented here
                    until one is confirmed.</span>
                </div>
              </div>
            </div>
          </div>

        </div>

        <?php if (!empty($error)): ?>
          <div class="hz-recp-error"><?= $error ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Add New Patient modal - wraps the EXISTING registration form
       (app/views/forms/registration.php) exactly as it rendered before;
       only its container changed. Its own Save button/JS (registration.js)
       is untouched. -->
  <div class="hz-modal" id="addPatientModal" hidden role="dialog" aria-modal="true" aria-labelledby="addPatientModalLabel">
    <div class="hz-modal-box">
      <div class="hz-modal-head">
        <h2 id="addPatientModalLabel">Add New Patient</h2>
        <button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
      </div>
      <div class="hz-modal-body">
        <div id="addPatientForm">
          <?php include __DIR__ . '/../app/views/forms/registration.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Insurance cards modal - real insurance names from the existing
       "insurances" table (already queried above as $insurances) and real
       per-insurance patient counts from the existing insurance_patients
       join table ($hz_insurance_counts, computed above). No providers or
       numbers are invented; a count shows "—" if it isn't available. -->
  <div class="hz-modal" id="insuranceCardsModal" hidden role="dialog" aria-modal="true" aria-labelledby="insuranceCardsModalLabel">
    <div class="hz-modal-box">
      <div class="hz-modal-head">
        <h2 id="insuranceCardsModalLabel">Insurance</h2>
        <button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
      </div>
      <div class="hz-modal-body">
        <?php
        $hz_insurance_rows = [];
        if ($insurances) {
          while ($hz_ins_row = $insurances->fetch_assoc()) {
            $hz_insurance_rows[] = $hz_ins_row;
          }
        }
        ?>
        <?php if (empty($hz_insurance_rows)): ?>
          <div class="hz-rp-state is-idle">
            <i class="fas fa-info-circle"></i>
            <b>No insurance providers found</b>
            <span>The "insurances" table has no rows yet.</span>
          </div>
        <?php else: ?>
          <div class="hz-recp-ins-grid">
            <?php foreach ($hz_insurance_rows as $hz_ins_row): ?>
              <?php $hz_ins_id = (int) ($hz_ins_row['id'] ?? 0); ?>
              <div class="hz-recp-ins-card">
                <div class="hz-recp-ins-icon"><i class="fas fa-shield-alt"></i></div>
                <div class="hz-recp-ins-name"><?= htmlspecialchars($hz_ins_row['insurance'] ?? '') ?></div>
                <div class="hz-recp-ins-count">
                  Patients:
                  <b><?= isset($hz_insurance_counts[$hz_ins_id]) ? number_format($hz_insurance_counts[$hz_ins_id]) : '—' ?></b>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Get New Service / NCDS / ANC / Triage / Update UPID modals - each
       wraps the EXACT SAME include homex.php always used; only the
       container changed. No business logic, markup, or JS inside these
       includes was touched. -->
  <div class="hz-modal" id="newServiceModal" hidden role="dialog" aria-modal="true" aria-labelledby="newServiceModalLabel">
    <div class="hz-modal-box">
      <div class="hz-modal-head">
        <h2 id="newServiceModalLabel">Get New Service</h2>
        <button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
      </div>
      <div class="hz-modal-body">
        <div class="col-12" id="newServicePatientList">
          <?php include __DIR__ . '/../app/views/new_service.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="hz-modal" id="ncdsModal" hidden role="dialog" aria-modal="true" aria-labelledby="ncdsModalLabel">
    <div class="hz-modal-box">
      <div class="hz-modal-head">
        <h2 id="ncdsModalLabel">NCDS Patients</h2>
        <button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
      </div>
      <div class="hz-modal-body">
        <div class="col-12" id="ncdsPatientList">
          <?php include __DIR__ . '/../app/views/ncds_patients.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="hz-modal" id="ancModal" hidden role="dialog" aria-modal="true" aria-labelledby="ancModalLabel">
    <div class="hz-modal-box">
      <div class="hz-modal-head">
        <h2 id="ancModalLabel">ANC Patients</h2>
        <button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
      </div>
      <div class="hz-modal-body">
        <div class="col-12" id="ancPatientList">
          <?php include __DIR__ . '/../app/views/anc_patients.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="hz-modal" id="triageModal" hidden role="dialog" aria-modal="true" aria-labelledby="triageModalLabel">
    <div class="hz-modal-box">
      <div class="hz-modal-head">
        <h2 id="triageModalLabel">Triage</h2>
        <button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
      </div>
      <div class="hz-modal-body">
        <div class="col-12" id="triageContent">
          <?php include __DIR__ . '/../app/views/triage.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="hz-modal" id="upidModal" hidden role="dialog" aria-modal="true" aria-labelledby="upidModalLabel">
    <div class="hz-modal-box">
      <div class="hz-modal-head">
        <h2 id="upidModalLabel">Update UPID for TP-NIDA Patients</h2>
        <button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
      </div>
      <div class="hz-modal-body">
        <div class="col-12" id="tpNidaContent">
          <?php include __DIR__ . '/../kosora/update-existing_patient.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Waiting List - the shared component (popup + list + count), the same
       one Billing includes: reception/sections/waiting-list.php. -->
  <?php include __DIR__ . '/sections/waiting-list.php'; ?>

  <!-- render modals + JS OUTSIDE the shell (component) -->
  <?php
  if (function_exists('renderInsuranceOverlaysAndScripts')) {
    renderInsuranceOverlaysAndScripts();
  }
  ?>

  <!-- MOVE MODALS TO BODY (prevents right-side pushing) - unchanged from
       homex.php, still only for the three modals insurance_modals_component.php
       and the kosora tab render (patientUpdateModal). Reception's own
       .hz-modal overlays (addPatientModal, insuranceCardsModal,
       newServiceModal, ncdsModal, ancModal, triageModal, upidModal) are
       already declared as direct children of <body> above and don't use
       Bootstrap's modal mechanism, so they don't need this. -->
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

  <!-- Sidebar as a drawer below 992px (topbar menu button) - presentation only -->
  <script src="reception/js/reception-nav.js?v=<?= @filemtime(__DIR__ . '/js/reception-nav.js') ?: '1' ?>"></script>
  <script src="app/views/js/locations.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Presentation only: keeps the topbar crumb text in sync with whichever
       sidebar section (Worklist/Billing) is active. Does not affect which
       pane is shown - Bootstrap's own tab.js (loaded above) still owns
       that. -->
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var crumb = document.getElementById('hzReceptionCrumb');
      var tabs = document.getElementById('receptionSections');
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
