<!DOCTYPE html>
<html lang="en" dir="ltr">
<?php

use OpenApi\Annotations\Get;

include_once __DIR__ . '/../link_base_url.php';
error_reporting(E_ALL);
ini_set('display_errors', '1');
session_start();

// 2026-09-25: initials for the "My Account" badge added below (see the body
// comment near it) - same computation care/sections/navbar.php already uses
// for its own badge. This page has no HEARTS-shell top bar of its own (it
// predates that shell - see the badge comment), so this is added here
// specifically rather than reused from there.
$hz_user_name = isset($_SESSION['name']) ? $_SESSION['name'] : '';
$hz_initials  = strtoupper(substr(trim($hz_user_name), 0, 1));
if (preg_match('/\s([A-Za-z])/', trim($hz_user_name), $hz_m)) { $hz_initials .= strtoupper($hz_m[1]); }

$services = $_GET['service'];
/* 24 Nov 2026: Ecography / Ultra-sound now uses the same worklist and consultation page as the other
   services. Old links and bookmarks to this page land there. */
if ((int) $services === 14) {
    $hzTo = '../care/worklist.php?service=14' . (isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date']) ? '&date=' . $_GET['date'] : '');
    if (!headers_sent()) header('Location: ' . $hzTo);   // the page prints <!DOCTYPE> first: fall back to a meta/JS redirect
    echo '<head><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($hzTo) . '"><script>location.replace(' . json_encode($hzTo) . ')</script></head><body><a href="' . htmlspecialchars($hzTo) . '">Open the Ecography worklist</a></body></html>';
    exit;
}
if ($services == 1)
    $consltation = "OPD";
elseif ($services == 2) {
    $consltation = "CPN";
} elseif ($services == 3) {
    $consltation = "OPHTALMOLOGY";
} elseif ($services == 4) {
    $consltation = "PF";
} else if ($services == 5) {
    $consltation = "MATERNITY";
} else if ($services == 6) {
    $consltation = "ARV";
} else if ($services == 7) {
    $consltation = "PCMIE";
} else if ($services == 8) {
    $consltation = "SURGERY";
} else if ($services == 9) {
    $consltation = "DENTISTRY";
} else if ($services == 10) {
    $consltation = "NCDs";
} else if ($services == 11) {
    $consltation = "MENTAL HEALTH";
} else if ($services == 12) {
    $consltation = "BABYL";
} else if ($services == 13) {
    $consltation = "EMERGENCY";
} else if ($services == 14) {
    $consltation = "ECOGRAPHY";
} else if ($services == 15) {
    $consltation = "PHYSIOTHERAPY";
} else if ($services == 16) {
    $consltation = "LABORATORY";
} else if ($services == 17) {
    $consltation = "RECEPTION";
} else if ($services == 18) {
    $consltation = "INTERNAL TRANSFER";
} else if ($services == 19) {
    $consltation = "ASRH";
} else {
    $consltation = "CPN";
}

?>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Triage Consultation - Medisoft HIS</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../css/triage.css">
    <link rel="stylesheet" href="../care/css/hearts.css?v=122"> <!-- 2026-09-25: only for .hz-acctmodal-* (the My Account popup) - this page has no other HEARTS-shell styling -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>


    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Bootstrap JS (optional, depends on jQuery if using BS4) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Your page script LAST -->

<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
    <!-- 2026-09-25: "My Account" entry point added to this page specifically (it has
         no HEARTS-shell top bar/badge like care/sections/navbar.php's pages do) so
         Maternity/ARV/Surgery/NCDs/Ultra-sound - the five services that all share
         this one triage/consultation page - get the same popup. Self-contained:
         reuses care/js/account-modal.js and the .hz-acctmodal-* classes from
         care/css/hearts.css (linked above just for this), but the button itself is
         a small fixed circle in the corner rather than part of a shared topbar,
         since this page doesn't have one. -->
    <a class="hz-acct-fab" id="hzAcctBtn" href="../care/myaccount.php" title="My account" aria-haspopup="dialog" aria-controls="hzAcctModal">
        <span class="hz-avatar"><?= htmlspecialchars($hz_initials) ?></span>
    </a>
    <div class="hz-acctmodal" id="hzAcctModal" hidden>
        <div class="hz-acctmodal-box" role="dialog" aria-modal="true" aria-labelledby="hzAcctModalTitle">
            <div class="hz-acctmodal-head">
                <div>
                    <h2 id="hzAcctModalTitle">My Account</h2>
                    <p class="hz-acctmodal-sub">Profile, password and security questions.</p>
                </div>
                <button type="button" class="hz-acctmodal-x" data-acct-close aria-label="Close">&times;</button>
            </div>
            <div class="hz-acctmodal-body">
                <div class="hz-acctmodal-msg" id="hzAcctMsg">Loading your account&hellip;</div>
                <iframe id="hzAcctFrame" title="My Account" src="about:blank"></iframe>
            </div>
        </div>
    </div>
    <style>
    .hz-acct-fab {
        position: fixed; top: 14px; right: 18px; z-index: 1070;
        display: flex; align-items: center; justify-content: center;
        width: 40px; height: 40px; border-radius: 50%;
        background: #fff; box-shadow: 0 2px 10px rgba(16,28,48,.22);
        text-decoration: none;
    }
    .hz-acct-fab .hz-avatar {
        width: 34px; height: 34px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        background: linear-gradient(135deg, #2C7BE5, #35c2a8); color: #fff;
        font-size: 13px; font-weight: 700;
    }
    </style>
    <script src="../care/js/account-modal.js?v=1"></script>
    <div class="d-flex">
        <?php include __DIR__ . "/sections/sidenav.php"; ?>

        <!-- ADDED: visual connector between the patient queue and the entry
             form, reinforcing the left-to-right "pick a patient, then record
             their vitals" flow. It sits once in the DOM here, between the
             sidebar and #mainContent; because #mainContent starts hidden
             (display:none in triage.css) and #welcomeMessage follows later
             in the DOM, this same divider ends up positioned correctly next
             to whichever of the two is actually showing. -->
        <div class="panel-flow-divider" aria-hidden="true">
            <i class="fas fa-arrow-right"></i>
        </div>

        <!-- Main Content -->
        <div id="mainContent" class="flex-grow-1"
            style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
            <?php
            require __DIR__ . "/../php/reports-header.php";
            createHeaderDash('home', 'Patient Triage', '');
            ?>
            <!-- ADDED: "STEP 2" banner, mirroring the sidebar's "STEP 1" -
                 labels this panel as where vitals get recorded, for whichever
                 patient was picked on the left. -->
            <div class="step-banner step-banner-entry">
                <span class="step-number">2</span>
                <span>Vital Signs Entry &mdash; Record for Selected Patient</span>
            </div>

            <div class="patient-header">
                <h4 id="patientNameHeader" class="mb-0">
                    <i class="mx-2 fas fa-user-md me-2"></i>&nbsp;Patient Details
                </h4>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-tabs" id="patientTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="vitals-tab" data-bs-toggle="tab" data-bs-target="#vitals"
                        type="button" role="tab" aria-controls="vitals" aria-selected="true">
                        <i class="mx-2 fas fa-heartbeat me-2"></i>&nbsp;Vital Signs
                    </button>
                </li>
                
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="complaints-tab" data-bs-toggle="tab" data-bs-target="#complaints"
                        type="button" role="tab" aria-controls="complaints" aria-selected="false">
                        <i class="mx-2 fas fa-clipboard-list me-2"></i>Medical Interview
                    </button>
                </li>
            </ul>

            <!-- Tab content -->
            <input type="hidden" id="global-patient-id">
            <input type="hidden" id="global-user-id">
            <input type="hidden" id="global-service-id">
            <input type="hidden" id="global-patient-age">
            <div class="tab-content" id="patientTabContent">

                <!-- Vital Signs -->
                <div class="tab-pane fade show active" id="vitals" role="tabpanel" aria-labelledby="vitals-tab">

                    <div class="row">
                        <div class="col-lg-9 col-md-8">
                            <form id="vitalSignsForm">
                                <div class="row g-3">
                                    <!-- Record date (shown only for clients whose last visit is not today) -->
                                    <div class="col-12 d-none" id="record-date-card">
                                        <div class="vital-card" style="border-left: 4px solid #ffc107;">
                                            <label><i class="mx-2 fas fa-calendar-alt me-1"></i>Record Date</label>
                                            <input type="date" id="vital-date" name="date" class="form-control"
                                                style="max-width: 220px;">
                                            <small class="text-muted">This client is not from today — pick the date
                                                these records belong to.</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-ruler-vertical me-1"></i>Height (cm)</label>
                                            <input type="number" id="vital-height" data-vital-id="2"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-weight me-1"></i>Weight (kg)</label>
                                            <input type="number" id="vital-weight" data-vital-id="3"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <!-- MODIFIED: label and badge now share one row instead of the
                                                 badge sitting on its own line - label on the left, the
                                                 matching condition on the right, same line. It is the
                                                 condition that applies to the BMI value below - not the
                                                 full BMI Categories legend in the side panel, the ONE
                                                 category this number actually falls into. Filled in live by
                                                 js/triage.js as height/weight change; hidden (d-none) until
                                                 there is a BMI to judge. -->
                                            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                                                <label class="mb-0"><i class="mx-2 fas fa-calculator me-1"></i>BMI</label>
                                                <span id="vital-bmi-category" class="modern-badge d-none"></span>
                                            </div>
                                            <input type="text" id="vital-bmi" data-vital-id="1" class="form-control"
                                                readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <!-- ADDED: MUAC condition badge.
                                                 CAVEAT (see js/triage.js muacCategoryFor for the full note):
                                                 malnutrition MUAC cutoffs differ for children under 5 vs
                                                 adults. This uses the patient's age (already captured in
                                                 #global-patient-age when a client is selected) to pick the
                                                 right cutoff set - verify these thresholds against your
                                                 facility's actual protocol before relying on them
                                                 clinically. -->
                                            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                                                <label class="mb-0"><i class="mx-2 fas fa-tape me-1"></i>MUAC (cm)</label>
                                                <span id="vital-muac-category" class="modern-badge d-none"></span>
                                            </div>
                                            <input type="number" id="vital-muac" data-vital-id="27"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <!-- MODIFIED: same one-line layout as the BMI card above -
                                                 label on the left, the matching Pain Scale category
                                                 (Mild/Moderate/Severe) on the right, same row, shown live
                                                 as the nurse types. -->
                                            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                                                <label class="mb-0"><i class="mx-2 fas fa-exclamation-triangle me-1"></i>Pain
                                                    (0-10)</label>
                                                <span id="vital-pain-category" class="modern-badge d-none"></span>
                                            </div>
                                            <input type="number" id="vital-pain" data-vital-id="28"
                                                class="form-control vital-input" min="0" max="10">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <!-- ADDED: Temperature condition badge - Hypothermia / Low /
                                                 Normal / Elevated / Fever, live from js/triage.js. -->
                                            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                                                <label class="mb-0"><i class="mx-2 fas fa-thermometer-half me-1"></i>Temperature
                                                    (°C)</label>
                                                <span id="vital-temp-category" class="modern-badge d-none"></span>
                                            </div>
                                            <input type="number" id="vital-temp" data-vital-id="29"
                                                class="form-control vital-input" step="0.1">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <!-- ADDED: Oxygen saturation condition badge - Severe Hypoxemia
                                                 / Low / Normal, live from js/triage.js. -->
                                            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                                                <label class="mb-0"><i class="mx-2 fas fa-lungs me-1"></i>Oxygen (%)</label>
                                                <span id="vital-oxygen-category" class="modern-badge d-none"></span>
                                            </div>
                                            <input type="number" id="vital-oxygen" data-vital-id="20"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <!-- ADDED: id on the column wrapper so js/triage.js can hide the whole
                                         Systolic card for PCIME (pediatric) patients under 5 years old -
                                         see updateBpFieldsVisibility() in js/triage.js. -->
                                    <div class="col-md-4 col-sm-6" id="systolic-vital-col">
                                        <div class="vital-card">
                                            <!-- ADDED: Blood Pressure condition badge.
                                                 Systolic and Diastolic are judged TOGETHER as one reading,
                                                 not independently - the same category is shown on both the
                                                 Systolic and Diastolic cards, computed in js/triage.js from
                                                 whichever of the two fields have values, and kept in sync as
                                                 either one changes. -->
                                            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                                                <label class="mb-0"><i class="mx-2 fas fa-arrow-up me-1"></i>Systolic</label>
                                                <span id="vital-systolic-category" class="modern-badge d-none"></span>
                                            </div>
                                            <input type="number" id="vital-systolic" data-vital-id="11"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <!-- ADDED: id on the column wrapper - see note on the Systolic column above. -->
                                    <div class="col-md-4 col-sm-6" id="diastolic-vital-col">
                                        <div class="vital-card">
                                            <!-- ADDED: same Blood Pressure category as the Systolic card -
                                                 see the note there. -->
                                            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                                                <label class="mb-0"><i class="mx-2 fas fa-arrow-down me-1"></i>Diastolic</label>
                                                <span id="vital-diastolic-category" class="modern-badge d-none"></span>
                                            </div>
                                            <input type="number" id="vital-diastolic" data-vital-id="12"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <!-- ADDED: Heart Rate condition badge - Bradycardia / Normal /
                                                 Tachycardia, live from js/triage.js. -->
                                            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                                                <label class="mb-0"><i class="mx-2 fas fa-heartbeat me-1"></i>Heart Rate</label>
                                                <span id="vital-heart-category" class="modern-badge d-none"></span>
                                            </div>
                                            <input type="number" id="vital-heart" data-vital-id="30"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <!-- ADDED: Respiration Rate condition badge - Low / Normal /
                                                 High, live from js/triage.js. -->
                                            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                                                <label class="mb-0"><i class="mx-2 fas fa-lungs me-1"></i>Respiration Rate</label>
                                                <span id="vital-respiration-category" class="modern-badge d-none"></span>
                                            </div>
                                            <input type="number" id="vital-respiration" data-vital-id="5"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <?php /* ================================================================
                                     * HIDDEN: PRQ, Stress Level, Mean R-R Interval, HRV.
                                     *
                                     * Not used at this facility - commented out rather than deleted, so
                                     * they can be switched back on by removing this comment block if that
                                     * ever changes.
                                     *
                                     * Left ALONE on purpose: the inputs' data-vital-id values (31-34), the
                                     * matching entries in js/triage.js (vitalRanges, vitalUnits,
                                     * onlineVitalMap, getVitalName, optionalVitals) and the online-sync
                                     * mapping. None of those needed to change - optionalVitals already
                                     * treats 31-34 as non-required, so hiding the fields here does not
                                     * affect validation, and get_patient_vitals.php simply has nothing to
                                     * fill them with if a synced device ever reports these values.
                                     * ================================================================
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-pulse me-1"></i>PRQ</label>
                                            <input type="number" id="vital-prq" data-vital-id="31"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-brain me-1"></i>Stress Level</label>
                                            <input type="number" id="vital-stress-level" data-vital-id="32"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-clock me-1"></i>Mean R-R Interval (ms)</label>
                                            <input type="number" id="vital-rr-interval" data-vital-id="33"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-wave-square me-1"></i>HRV</label>
                                            <input type="number" id="vital-hrv" data-vital-id="34"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    */ ?>

                                    <div id="vital-status" class="mt-3"></div>
                                </div>
                                <div class="row">
                                    <div class="mt-4 d-flex gap-3">
                                        <button type="button" id="sync-vitals-btn" class="btn btn-info">
                                            <i class="mx-2 fas fa-sync me-2"></i>&nbsp;Sync
                                        </button>
                                        <button type="button" id="save-vitals-btn" class="btn btn-primary mx-2">
                                            <i class="mx-2 fas fa-save me-2"></i>&nbsp;Save Vitals
                                        </button>
                                        <button type="button" id="continue-consult-btn" class="btn btn-secondary"
                                            style="display: none;" disabled>
                                            <i class="mx-2 fas fa-arrow-right me-2"></i>
                                            Continue to Consultation
                                        </button>

                                    </div>
                                </div>

                                <!-- Previous Vital Signs - the same history table the
                                     Triage tab renders (app/views/triage.php), placed
                                     under the action buttons. Filled by
                                     loadVitalsHistoryTable() in vitals/js/triage.js, and
                                     left empty when the patient has no earlier records
                                     so nothing takes up space for nothing. -->
                                <div class="row">
                                    <div class="col-12" id="previous-vitals-history"></div>
                                </div>
                            </form>
                        </div>

                        <!-- Quick Info Panel -->
                        <div class="col-lg-3 col-md-4">
                            <div class="info-panel h-100">
                                <div class="info-panel-header">
                                    <h6 class="mb-0"><i class="mx-2 fas fa-chart-line me-2"></i>Clinical Reference</h6>
                                </div>
                                <div class="p-3">
                                    <div class="info-section">
                                        <div class="info-title">
                                            <i class="mx-2 fas fa-heartbeat me-2"></i>Normal Ranges
                                        </div>
                                        <ul class="info-list">
                                            <li class="info-item">
                                                <span class="info-label">BMI</span>
                                                <span class="info-value">18.5-24.9</span>
                                            </li>
                                            <li class="info-item">
                                                <span class="info-label">Blood Pressure</span>
                                                <span class="info-value">120/80 mmHg</span>
                                            </li>
                                            <li class="info-item">
                                                <span class="info-label">Heart Rate</span>
                                                <span class="info-value">60-100 bpm</span>
                                            </li>
                                            <li class="info-item">
                                                <span class="info-label">Temperature</span>
                                                <span class="info-value">36.1-37.2°C</span>
                                            </li>
                                            <li class="info-item">
                                                <span class="info-label">Oxygen</span>
                                                <span class="info-value">95-100%</span>
                                            </li>
                                            <li class="info-item">
                                                <span class="info-label">Respiration</span>
                                                <span class="info-value">12-20/min</span>
                                            </li>
                                        </ul>
                                    </div>

                                    <div class="info-section">
                                        <div class="info-title">
                                            <i class="mx-2 fas fa-weight me-2"></i>BMI Categories
                                        </div>
                                        <ul class="info-list">
                                            <li class="info-item">
                                                <span class="info-label">Underweight</span>
                                                <span class="modern-badge bg-info text-white">&lt;18.5</span>
                                            </li>
                                            <li class="info-item">
                                                <span class="info-label">Normal</span>
                                                <span class="modern-badge bg-success text-white">18.5-24.9</span>
                                            </li>
                                            <li class="info-item">
                                                <span class="info-label">Overweight</span>
                                                <span class="modern-badge bg-warning text-white">25-29.9</span>
                                            </li>
                                            <li class="info-item">
                                                <span class="info-label">Obese</span>
                                                <span class="modern-badge bg-danger text-white">≥30</span>
                                            </li>
                                        </ul>
                                    </div>

                                    <div class="info-section">
                                        <div class="info-title">
                                            <i class="mx-2 fas fa-exclamation-triangle me-2"></i>Pain Scale
                                        </div>
                                        <ul class="info-list">
                                            <li class="info-item">
                                                <span class="info-label">Mild</span>
                                                <span class="modern-badge bg-success text-white">0-3</span>
                                            </li>
                                            <li class="info-item">
                                                <span class="info-label">Moderate</span>
                                                <span class="modern-badge bg-warning text-white">4-6</span>
                                            </li>
                                            <li class="info-item">
                                                <span class="info-label">Severe</span>
                                                <span class="modern-badge bg-danger text-white">7-10</span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Complaints Tab -->
                <div class="tab-pane fade" id="complaints" role="tabpanel" aria-labelledby="complaints-tab">

                    <div class="container-fluid mt-4">
                        <h5 class="mb-4">
                            <i class="fas fa-notes-medical me-2 text-primary"></i>
                            Medical History
                        </h5>
                        <div class="col-md-6 p-3 rounded bg-white shadow-sm">
                            <div id="plaintes-container">
                                <div class="alert alert-info">
                                    <i class="fas fa-user me-2"></i>
                                    Select a patient to load complaints.
                                </div>
                            </div>
                        </div>

                        <form id="medicalHistoryForm">

                            <div class="row">

                                <!-- LEFT COLUMN -->
                                <div class="col-md-6">

                                    <!-- Surgical History -->
                                    <div class="form-group mb-3">
                                        <label>Surgical history / cervical trauma / cerclage *</label>
                                        <select class="form-control yes-no" name="surgical_history"
                                            data-target="surgical_details">
                                            <option value="">-- Select --</option>
                                            <option value="No">No</option>
                                            <option value="Yes">Yes</option>
                                        </select>
                                        <input type="text" class="form-control mt-2 dependent-field d-none"
                                            id="surgical_details" name="surgical_details" placeholder="Specify details">
                                    </div>

                                    <!-- Medicines -->
                                    <div class="form-group mb-3">
                                        <label>Is He/ she currently taking medicines? *</label>
                                        <select class="form-control yes-no" name="medicines"
                                            data-target="medicine_details">
                                            <option value="">-- Select --</option>
                                            <option value="No">No</option>
                                            <option value="Yes">Yes</option>
                                        </select>
                                        <input type="text" class="form-control mt-2 dependent-field d-none"
                                            id="medicine_details" name="medicine_details"
                                            placeholder="Specify medicines">
                                    </div>

                                    <!-- Lung Disease -->
                                    <div class="form-group mb-3">
                                        <label>Lung disease history *</label>
                                        <select class="form-control yes-no" name="lung_disease"
                                            data-target="lung_details">
                                            <option value="">-- Select --</option>
                                            <option value="No">No</option>
                                            <option value="Yes">Yes</option>
                                        </select>
                                        <input type="text" class="form-control mt-2 dependent-field d-none"
                                            id="lung_details" name="lung_details" placeholder="Specify lung condition">
                                    </div>

                                    <!-- Allergies -->
                                    <div class="form-group mb-3">
                                        <label>Any medical allergies *</label>
                                        <select class="form-control yes-no" name="allergies"
                                            data-target="allergy_details">
                                            <option value="">-- Select --</option>
                                            <option value="No">No</option>
                                            <option value="Yes">Yes</option>
                                        </select>
                                        <input type="text" class="form-control mt-2 dependent-field d-none"
                                            id="allergy_details" name="allergy_details" placeholder="Specify allergies">
                                    </div>

                                </div>


                                <!-- RIGHT COLUMN -->
                                <div class="col-md-6">

                                    <!-- Kidney -->
                                    <div class="form-group mb-3">
                                        <label>History of kidney problems *</label>
                                        <select class="form-control yes-no" name="kidney_problem"
                                            data-target="kidney_details">
                                            <option value="">-- Select --</option>
                                            <option value="No">No</option>
                                            <option value="Yes">Yes</option>
                                        </select>
                                        <input type="text" class="form-control mt-2 dependent-field d-none"
                                            id="kidney_details" name="kidney_details"
                                            placeholder="Specify kidney problem">
                                    </div>

                                    <!-- Diabetes -->
                                    <div class="form-group mb-3">
                                        <label>History of Diabetes *</label>
                                        <select class="form-control yes-no" name="diabetes"
                                            data-target="diabetes_details">
                                            <option value="">-- Select --</option>
                                            <option value="No">No</option>
                                            <option value="Yes">Yes</option>
                                        </select>
                                        <input type="text" class="form-control mt-2 dependent-field d-none"
                                            id="diabetes_details" name="diabetes_details"
                                            placeholder="Specify diabetes type">
                                    </div>

                                    <!-- Hypertension -->
                                    <div class="form-group mb-3">
                                        <label>History/current hypertension? *</label>
                                        <select class="form-control yes-no" name="hypertension"
                                            data-target="hypertension_details">
                                            <option value="">-- Select --</option>
                                            <option value="No">No</option>
                                            <option value="Yes">Yes</option>
                                        </select>
                                        <input type="text" class="form-control mt-2 dependent-field d-none"
                                            id="hypertension_details" name="hypertension_details"
                                            placeholder="Specify details">
                                    </div>

                                    <!-- Heart disease -->
                                    <div class="form-group mb-3">
                                        <label>History of heart disease *</label>
                                        <select class="form-control yes-no" name="heart_disease"
                                            data-target="heart_details">
                                            <option value="">-- Select --</option>
                                            <option value="No">No</option>
                                            <option value="Yes">Yes</option>
                                        </select>
                                        <input type="text" class="form-control mt-2 dependent-field d-none"
                                            id="heart_details" name="heart_details"
                                            placeholder="Specify heart condition">
                                    </div>

                                </div>
                                <div id="medical-history-status" class="mt-3"></div>


                            </div>

                            <!-- SAVE BUTTON -->
                            <div class="text-end mt-4">
                                <button type="button" id="saveMedicalHistory" class="btn btn-primary px-4">
                                    <i class="fas fa-save me-1"></i> Save Medical History
                                </button>
                            </div>

                        </form>
                    </div>

                </div>

</div>
            </div>
        </div>

        <!-- Welcome Message (shown when no patient selected) -->
        <div id="welcomeMessage" class="flex-grow-1"
            style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
            <?php
            createHeaderDash('home', 'Patient Triage', '');
            ?>
            <!-- ADDED: same "STEP 2" banner as #mainContent above, so the
                 label is present from the very first load, before any
                 patient has been picked - not just after. -->
            <div class="step-banner step-banner-entry mx-4 mt-2">
                <span class="step-number">2</span>
                <span>Vital Signs Entry &mdash; Record for Selected Patient</span>
            </div>
            <div class="welcome-message">
                <i class="mx-2 fas fa-stethoscope"></i>
                <h3>Triage Consultation</h3>
                <p>Select a patient from the sidebar to begin consultation</p>
            </div>
        </div>
    </div>
    <script src="js/triage.js?v=<?= @filemtime(__DIR__ . '/js/triage.js') ?: '1' ?>"></script>
</body>

</html>