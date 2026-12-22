<?php
session_start();
if (empty($_SESSION['name'])) {
    header('Location: ../login.php');
    exit;
}
$fromDefault = date('Y-m-d');
$toDefault = date('Y-m-d');
$tdCssVer = @filemtime(__DIR__ . '/css/transfers-dashboard.css') ?: time();
$tdJsVer = @filemtime(__DIR__ . '/js/transfers-dashboard.js') ?: time();
$hzlUser = isset($_SESSION['name']) ? (string) $_SESSION['name'] : '';
$hzlPost = isset($_SESSION['post']) ? (string) $_SESSION['post'] : '';
$hzlInitials = $hzlUser !== '' ? strtoupper(substr(trim($hzlUser), 0, 1)) : '?';
if (preg_match('/\s([A-Za-z])/', trim($hzlUser), $hzlM)) $hzlInitials .= strtoupper($hzlM[1]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transfers Dashboard — Medisoft</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/hearts-launcher.css?v=14">
    <link rel="stylesheet" href="../care/css/hearts.css?v=114"> <!-- only for .hz-acctmodal-* (the My Account popup) -->
    <link rel="stylesheet" href="css/transfers-dashboard.css?v=<?= (int) $tdCssVer ?>">
    <link rel="stylesheet" href="../rhie-local/assets/css/upload-manager.css?v=<?= (int) (@filemtime(__DIR__ . '/../rhie-local/assets/css/upload-manager.css') ?: time()) ?>">
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>
<body class="td-page td-dash">
<header class="hzl-topbar no-print">
    <a href="../applicationsx.php" class="hzl-brand">
        <img src="../img/medisoft.jpeg" alt="Medisoft" class="hzl-logo">
    </a>
    <div class="hzl-head-text">
        <h1>Transfers Dashboard</h1>
        <p>Referrals, normal transfers and counter-referrals &middot; <?= date('l, j F Y') ?></p>
    </div>
    <div class="hzl-spacer d-flex align-items-center justify-content-center"></div>
    <a href="../applications1x.php" class="hzl-btn" title="Clinical Services"><i class="bi bi-grid"></i> Services</a>
    <a href="../rhie-local/upload-manager.php" class="hzl-btn"><i class="bi bi-cloud-upload"></i> HIE Upload Manager</a>
    <a href="transfer_metrics.php" class="hzl-btn"><i class="bi bi-bar-chart-line"></i> View Metrics</a>
    <span data-ms-lang-slot></span>
    <a href="../homex.php" class="hzl-icon-btn" title="Reception"><i class="bi bi-house-door-fill"></i></a>
    <a href="../applicationsx.php" class="hzl-icon-btn" title="All applications"><i class="bi bi-grid-3x3-gap-fill"></i></a>
    <?php if ($hzlUser !== ''): ?>
        <a class="hzl-user" id="hzAcctBtn" href="../care/myaccount.php" title="My account" aria-haspopup="dialog" aria-controls="hzAcctModal">
            <span class="hzl-avatar"><?= htmlspecialchars($hzlInitials) ?></span>
            <span>
                <b><?= htmlspecialchars(substr($hzlUser, 0, 28)) ?></b>
                <i><?= htmlspecialchars($hzlPost) ?></i>
            </span>
        </a>
    <?php endif; ?>
    <a href="../logout.php" class="hzl-btn hzl-btn-primary">Logout</a>
</header>
<div class="container-fluid px-3 px-lg-4">
    <div class="td-shell">

        <div class="td-cards no-print">
            <div class="td-card" style="--card-accent:#0b5ed7">
                <div class="td-card-label">Total Transfers</div>
                <div class="td-card-value" id="cardTotal">0</div>
            </div>
            <div class="td-card" style="--card-accent:#0b5ed7">
                <div class="td-card-label">Referrals</div>
                <div class="td-card-value" id="cardReferral">0</div>
            </div>
            <div class="td-card" style="--card-accent:#198754">
                <div class="td-card-label">Normal Transfer</div>
                <div class="td-card-value" id="cardNormal">0</div>
            </div>
            <div class="td-card" style="--card-accent:#6f42c1">
                <div class="td-card-label">Counter Referral</div>
                <div class="td-card-value" id="cardCounter">0</div>
            </div>
            <div class="td-card" style="--card-accent:#0f5132">
                <div class="td-card-label">Completed</div>
                <div class="td-card-value" id="cardCompleted">0</div>
            </div>
            <div class="td-card" style="--card-accent:#856404">
                <div class="td-card-label">Referral Pending</div>
                <div class="td-card-value" id="cardPending">0</div>
            </div>
            <div class="td-card" style="--card-accent:#842029">
                <div class="td-card-label">Cancelled</div>
                <div class="td-card-value" id="cardCancelled">0</div>
            </div>
            <div class="td-card" style="--card-accent:#198754">
                <div class="td-card-label">RHIE Uploaded</div>
                <div class="td-card-value" id="cardRhieUploaded">0</div>
            </div>
            <div class="td-card" style="--card-accent:#0d6efd">
                <div class="td-card-label">Avg time to HIE</div>
                <div class="td-card-value" id="cardAvgUpload">—</div>
            </div>
            <div class="td-card" style="--card-accent:#6610f2">
                <div class="td-card-label">Fastest / Slowest</div>
                <div class="td-card-value" id="cardMinMaxUpload" style="font-size:1.1rem">—</div>
            </div>
            <div class="td-card" style="--card-accent:#d39e00">
                <div class="td-card-label">RHIE Pending</div>
                <div class="td-card-value" id="cardRhiePending">0</div>
            </div>
            <div class="td-card" style="--card-accent:#dc3545">
                <div class="td-card-label">RHIE Error</div>
                <div class="td-card-value" id="cardRhieError">0</div>
            </div>
            <div class="td-card" style="--card-accent:#6c757d">
                <div class="td-card-label">Not Queued</div>
                <div class="td-card-value" id="cardRhieNotQueued">0</div>
            </div>
            <div class="td-card" style="--card-accent:#fd7e14">
                <div class="td-card-label">Missing Transfer ID</div>
                <div class="td-card-value" id="cardMissingId">0</div>
            </div>
            <div class="td-card" style="--card-accent:#fd7e14">
                <div class="td-card-label">With Transport</div>
                <div class="td-card-value" id="cardTransport">0</div>
            </div>
        </div>

        <div class="td-filters no-print">
            <div>
                <label for="filterFrom">From</label>
                <input type="date" id="filterFrom" class="form-control form-control-sm" value="<?= htmlspecialchars($fromDefault) ?>">
            </div>
            <div>
                <label for="filterTo">To</label>
                <input type="date" id="filterTo" class="form-control form-control-sm" value="<?= htmlspecialchars($toDefault) ?>">
            </div>
            <div>
                <label for="filterType">Transfer Type</label>
                <select id="filterType" class="form-select form-select-sm">
                    <option value="">All types</option>
                    <option value="2">Referral</option>
                    <option value="1">Normal Transfer</option>
                    <option value="3">Counter Referral</option>
                </select>
            </div>
            <div>
                <label for="filterStatus">Referral Status</label>
                <select id="filterStatus" class="form-select form-select-sm">
                    <option value="">All statuses</option>
                    <option value="1">Pending</option>
                    <option value="2">Completed</option>
                    <option value="3">Cancelled</option>
                </select>
            </div>
            <div>
                <label for="filterRhieStatus">RHIE Status</label>
                <select id="filterRhieStatus" class="form-select form-select-sm">
                    <option value="">All RHIE</option>
                    <option value="1">Uploaded</option>
                    <option value="2">Pending</option>
                    <option value="3">Error</option>
                    <option value="-1">Not queued</option>
                </select>
            </div>
            <div>
                <label for="filterUpid">Search UPID</label>
                <input type="text" id="filterUpid" class="form-control form-control-sm" placeholder="e.g. 123456-1234-1234">
            </div>
            <div>
                <button type="button" id="applyFiltersBtn" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel"></i> Apply
                </button>
            </div>
            <div>
                <button type="button" id="collectAllMissingBtn" class="btn btn-warning btn-sm">
                    <i class="bi bi-collection"></i> Collect all missing IDs
                    <span class="badge text-bg-dark ms-1" id="missingIdCount">0</span>
                </button>
            </div>
            <div>
                <button type="button" id="pushAllReadyBtn" class="btn btn-success btn-sm">
                    <i class="bi bi-cloud-upload"></i> Push ready transfers
                    <span class="badge text-bg-dark ms-1" id="pushReadyCount">0</span>
                </button>
            </div>
        </div>
        <div class="td-updated no-print" id="tdUpdated" role="status">Auto-refresh every minute</div>
        <div id="collectAllStatus" class="alert d-none no-print py-2" role="status"></div>
        <div id="pushAllStatus" class="alert d-none no-print py-2" role="status"></div>

        <div id="transfersLoading" class="text-center py-3 d-none no-print">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        <div class="td-table-wrap">
            <table class="table table-hover td-table">
                <thead>
                    <tr>
                        <th style="width:44px">#</th>
                        <th>Date</th>
                        <th>Transfer ID</th>
                        <th>Patient</th>
                        <th>UPID</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>RHIE Status</th>
                        <th>Time to HIE</th>
                        <th>Destination</th>
                        <th>Provider</th>
                        <th class="no-print">Action</th>
                    </tr>
                </thead>
                <tbody id="transfersTableBody"></tbody>
            </table>
            <div id="transfersEmpty" class="td-empty d-none">
                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                No transfers found for the selected range.
            </div>
            <div id="transfersPager" class="td-pager no-print d-none">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnTdPrev">Prev</button>
                <span id="tdPageLabel" class="td-pager-label">Page 1</span>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnTdNext">Next</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="transferDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-file-medical me-2"></i>Transfer Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="transferDetailBody"></div>
            <div class="modal-footer no-print">
                <button type="button" class="btn btn-danger d-none" id="detailForceBtn">
                    <i class="bi bi-send-exclamation me-1"></i>Force Transfer
                </button>
                <button type="button" class="btn btn-outline-info d-none" id="detailEditBtn">
                    <i class="bi bi-pencil-square me-1"></i>Edit transfer
                </button>
                <button type="button" class="btn btn-outline-primary d-none" id="detailPreviewBtn">
                    <i class="bi bi-eye me-1"></i>Preview form
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="forceTransferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="bi bi-send-exclamation me-2"></i>Force Transfer to HIE</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="forceTransferBody"></div>
            <div class="modal-footer no-print">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="transferEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form class="modal-content" id="transferEditForm">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Transfer</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editReferralId">
                <div id="editFormAlert" class="alert d-none py-2" role="status"></div>
                <div id="editClinicalChecks" class="alert alert-secondary py-2" role="status" aria-live="polite">
                    Checking same-day clinical records…
                </div>

                <div class="row g-3 mb-2">
                    <div class="col-md-4">
                        <label class="form-label">Patient</label>
                        <input type="text" class="form-control" id="editPatientName" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">UPID</label>
                        <input type="text" class="form-control" id="editUpid" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Transfer ID</label>
                        <input type="text" class="form-control" id="editTransferId" readonly>
                    </div>
                </div>

                <div class="td-section-title mt-2">Transfer</div>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label" for="editReferralType">Referral type<span class="text-danger">*</span></label>
                        <select class="form-select" id="editReferralType" required>
                            <option value="">Select</option>
                            <option value="1">Emergency</option>
                            <option value="2">Non-Emergency</option>
                            <option value="3">Follow-Up</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="editRhieType">RHIE transfer type<span class="text-danger">*</span></label>
                        <select class="form-select" id="editRhieType" required>
                            <option value="2">Referral</option>
                            <option value="1">Normal Transfer</option>
                            <option value="3">Counter Referral</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="editReferralDate">Referral date<span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" id="editReferralDate" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="editReferralStatus">Status<span class="text-danger">*</span></label>
                        <select class="form-select" id="editReferralStatus" required>
                            <option value="">Select</option>
                            <option value="1">Pending</option>
                            <option value="2">Completed</option>
                            <option value="3">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="editReasonId">Referral reason<span class="text-danger">*</span></label>
                        <select class="form-select" id="editReasonId" required>
                            <option value="">Select reason</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="editFacilityId">Receiving facility<span class="text-danger">*</span></label>
                        <select class="form-select" id="editFacilityId" required>
                            <option value="">Select facility</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="editParentReferralId">Original referral ID</label>
                        <input type="number" class="form-control" id="editParentReferralId" min="1" placeholder="Counter-referral only">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="editServiceType">Care setting<span class="text-danger">*</span></label>
                        <select class="form-select" id="editServiceType" required>
                            <option value="">Select</option>
                            <option value="1">Inpatient</option>
                            <option value="2">Outpatient (OPD)</option>
                            <option value="3">Emergency</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="editReceivingService">Receiving service</label>
                        <?php
                        if (!class_exists('RhieReceivingServices', false)) {
                            require_once __DIR__ . '/config/receiving_services.php';
                        }
                        ?>
                        <select class="form-select" id="editReceivingService">
                            <?= RhieReceivingServices::optionsHtml() ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editClinicianName">Receiving clinician name</label>
                        <input type="text" class="form-control" id="editClinicianName" maxlength="120">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editClinicianContact">Receiving clinician contact</label>
                        <input type="text" class="form-control" id="editClinicianContact" maxlength="80">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editClinicianTitle">Clinician title</label>
                        <select class="form-select" id="editClinicianTitle">
                            <option value="">Select</option>
                            <option value="1">Doctor</option>
                            <option value="2">Nurse</option>
                            <option value="3">Paramedic</option>
                            <option value="4">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="editCaregiverId">Referring provider<span class="text-danger">*</span></label>
                        <select class="form-select" id="editCaregiverId" required>
                            <option value="">Select provider</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="editCaregiverContact">Provider contact</label>
                        <input type="text" class="form-control" id="editCaregiverContact" maxlength="80">
                    </div>
                </div>

                <div class="td-section-title mt-3">Transport</div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="editTransportType">Transport type</label>
                        <select class="form-select" id="editTransportType">
                            <option value="">Select</option>
                            <option value="1">Ambulance</option>
                            <option value="2">Private vehicle</option>
                            <option value="3">Facility vehicle</option>
                            <option value="4">Air ambulance</option>
                            <option value="5">Other</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editAmbulanceSource">Ambulance source</label>
                        <select class="form-select" id="editAmbulanceSource">
                            <option value="">Select</option>
                            <option value="1">Facility-owned ambulance</option>
                            <option value="2">Borrowed from another health facility</option>
                            <option value="3">Private ambulance provider</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editProviderFacilityId">Ambulance provider facility</label>
                        <select class="form-select" id="editProviderFacilityId">
                            <option value="">Select facility</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editPrivateProvider">Private provider name</label>
                        <input type="text" class="form-control" id="editPrivateProvider" maxlength="160">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editProviderPhone">Provider phone</label>
                        <input type="text" class="form-control" id="editProviderPhone" maxlength="40">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="editTransportRequired" value="1">
                            <label class="form-check-label" for="editTransportRequired">Transport required</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editAmbulanceId">Ambulance ID</label>
                        <input type="text" class="form-control" id="editAmbulanceId" maxlength="60">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editVehicleReg">Vehicle registration</label>
                        <input type="text" class="form-control" id="editVehicleReg" maxlength="60">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editCallTime">Ambulance call time</label>
                        <input type="datetime-local" class="form-control" id="editCallTime">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editDepartureTime">Departure time</label>
                        <input type="datetime-local" class="form-control" id="editDepartureTime">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="editTransportComments">Transport comments</label>
                        <textarea class="form-control" id="editTransportComments" rows="2" maxlength="500"></textarea>
                    </div>
                </div>

                <div class="td-section-title mt-3">Insurance</div>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="editInsurancePatientId">Insurance type / category<span class="text-danger">*</span></label>
                        <select class="form-select" id="editInsurancePatientId" required>
                            <option value="">Select insurance</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editInsuranceCode">Card / insurance number</label>
                        <input type="text" class="form-control" id="editInsuranceCode" maxlength="80">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editNida">NIDA</label>
                        <input type="text" class="form-control" id="editNida" maxlength="50">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editPhone">Phone</label>
                        <input type="text" class="form-control" id="editPhone" maxlength="40">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editNumAffiliation">Num. affiliation</label>
                        <input type="text" class="form-control" id="editNumAffiliation" maxlength="50">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="editChef">Chef de ménage</label>
                        <input type="text" class="form-control" id="editChef" maxlength="200">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="editFamille">Famille / Beneficiary ID</label>
                        <input type="text" class="form-control" id="editFamille" maxlength="50">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editSerie">Serie</label>
                        <input type="text" class="form-control" id="editSerie" maxlength="30">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editAdherent">Adherent</label>
                        <input type="text" class="form-control" id="editAdherent" maxlength="200">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editDepartment">Department / Zone</label>
                        <input type="text" class="form-control" id="editDepartment" maxlength="80">
                    </div>
                </div>

                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" id="editResync" checked>
                    <label class="form-check-label" for="editResync">
                        Save and resync transfer to HIE (same transfer id updates on HIE)
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="editSaveBtn">
                    <i class="bi bi-save me-1"></i>Save transfer
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="transferPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="bi bi-file-earmark-medical me-2"></i>Transfer Preview</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="transferPreviewMeta" class="small text-muted mb-2"></div>
                <div id="transferPreviewForm" class="xfer-paper" aria-label="External Transfer Form"></div>
                <div id="transferPreviewPhotoWrap" class="d-none mt-4 text-center">
                    <div class="d-inline-block p-3 border rounded bg-white shadow-sm">
                        <img id="transferPreviewPhoto" alt="Citizen photo"
                             style="width:220px;height:280px;object-fit:cover;background:#eee;display:block;border-radius:4px;">
                        <div class="small text-muted mt-2">Citizen photo (National ID Registry)</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer no-print">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
  window.TRANSFER_DASHBOARD_BASE = "api/";
  window.RHIE_UPLOAD_API = "../rhie-local/api/upload_manager_api.php";
  window.FETCH_CITIZEN_URL = "../app/views/forms/fetch_citizen.php";
  window.MOH_SEAL_URL = "../rhie-local/assets/img/moh.png";
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/transfers-dashboard.js?v=<?= (int) $tdJsVer ?>"></script>

<!-- "My Account" popup: same markup and script as the other launcher pages -->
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
<script src="../care/js/account-modal.js?v=1"></script>
</body>
</html>
