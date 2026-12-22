<?php
$referralClientId = isset($_GET['client_id'])
    ? (int) $_GET['client_id']
    : (isset($code) ? (int) $code : 0);

$referralVisitDateRaw = isset($_GET['date'])
    ? trim((string) $_GET['date'])
    : (isset($date) ? trim((string) $date) : '');

$referralVisitDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $referralVisitDateRaw)
    ? $referralVisitDateRaw
    : '';

$referralServiceId = isset($_GET['service'])
    ? (int) $_GET['service']
    : (isset($service) ? (int) $service : 5);
if ($referralServiceId <= 0) {
    $referralServiceId = 5;
}

$referralHasPlainte = false;
$referralHasDiagnostic = false;
if ($referralClientId > 0 && $referralVisitDate !== '') {
    $plaintePdo = null;
    if (isset($dbh) && $dbh instanceof PDO) {
        $plaintePdo = $dbh;
    } elseif (class_exists('Database')) {
        try {
            $plaintePdo = (new Database())->connect();
        } catch (Throwable $e) {
            $plaintePdo = null;
        }
    }

    if ($plaintePdo instanceof PDO) {
        try {
            $plainteStmt = $plaintePdo->prepare(
                'SELECT vital_sign_id
                 FROM vital_sign
                 WHERE patient_id = :client_id
                   AND vital_id = 9
                   AND date = :date
                 LIMIT 1'
            );
            $plainteStmt->execute([
                ':client_id' => $referralClientId,
                ':date' => $referralVisitDate,
            ]);
            $referralHasPlainte = (bool) $plainteStmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $referralHasPlainte = false;
        }

        if ($referralHasPlainte) {
            try {
                $diagStmt = $plaintePdo->prepare(
                    'SELECT id
                     FROM diag_client
                     WHERE client_id = :client_id
                       AND date = :date
                       AND deleted = 0
                       AND diag_id > 0
                     LIMIT 1'
                );
                $diagStmt->execute([
                    ':client_id' => $referralClientId,
                    ':date' => $referralVisitDate,
                ]);
                $referralHasDiagnostic = (bool) $diagStmt->fetch(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                $referralHasDiagnostic = false;
            }
        }
    }
}
// Send-blocking readiness (mirrors ReferralController::validateSendBlockingData):
// the transfer is sent immediately on save, so these must be complete first.
$referralHasVitals = false;
$referralHasValidUpid = false;
$referralHasVisitService = false;
$referralPatientComplete = false;
if (isset($plaintePdo) && $plaintePdo instanceof PDO && $referralClientId > 0 && $referralVisitDate !== '') {
    try {
        $vitalsStmt = $plaintePdo->prepare(
            'SELECT 1 FROM vital_sign
             WHERE patient_id = :client_id
               AND vital_id IN (2, 3, 5, 11, 12, 20, 27, 29, 30)
               AND date = :date
             LIMIT 1'
        );
        $vitalsStmt->execute([':client_id' => $referralClientId, ':date' => $referralVisitDate]);
        $referralHasVitals = (bool) $vitalsStmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $referralHasVitals = false;
    }

    try {
        $upidStmt = $plaintePdo->prepare(
            "SELECT 1 FROM upid_patients
             WHERE patient_id = :client_id
               AND upid NOT LIKE 'UP%'
               AND upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
             LIMIT 1"
        );
        $upidStmt->execute([':client_id' => $referralClientId]);
        $referralHasValidUpid = (bool) $upidStmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $referralHasValidUpid = false;
    }

    try {
        $visitServiceStmt = $plaintePdo->prepare(
            "SELECT 1 FROM clientts c
             INNER JOIN services s ON s.id = c.service_id
             WHERE c.client_id = :client_id
               AND c.date = :date
               AND c.deleted = 0
               AND s.service IS NOT NULL AND TRIM(s.service) != ''
             LIMIT 1"
        );
        $visitServiceStmt->execute([':client_id' => $referralClientId, ':date' => $referralVisitDate]);
        $referralHasVisitService = (bool) $visitServiceStmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $referralHasVisitService = false;
    }

    try {
        $patientStmt = $plaintePdo->prepare(
            'SELECT beneficiary, sex, age FROM patients WHERE patient_id = :client_id LIMIT 1'
        );
        $patientStmt->execute([':client_id' => $referralClientId]);
        $patientRow = $patientStmt->fetch(PDO::FETCH_ASSOC);
        $addressStmt = $plaintePdo->prepare(
            'SELECT 1 FROM patients p
             INNER JOIN districts_client d ON p.district = d.district_id
             INNER JOIN provinces pr ON d.province_id = pr.province_id
             INNER JOIN sectors_client s ON s.sector_id = p.sector AND s.district_id = d.district_id
             INNER JOIN cells_client ce ON ce.cell_id = p.cellule AND ce.sector_id = s.sector_id
             WHERE p.patient_id = :client_id LIMIT 1'
        );
        $addressStmt->execute([':client_id' => $referralClientId]);
        $hasAddress = (bool) $addressStmt->fetch(PDO::FETCH_ASSOC);

        $birthdate = trim((string) ($patientRow['age'] ?? ''));
        $gender = strtolower(trim((string) ($patientRow['sex'] ?? '')));
        $referralPatientComplete = $patientRow !== false
            && trim((string) ($patientRow['beneficiary'] ?? '')) !== ''
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthdate)
            && $birthdate <= date('Y-m-d')
            && in_array($gender, ['1', '2', 'm', 'f', 'male', 'female', 'other', 'unknown'], true)
            && $hasAddress;
    } catch (Throwable $e) {
        $referralPatientComplete = false;
    }
}

$referralReady = $referralHasPlainte && $referralHasDiagnostic && $referralHasVitals
    && $referralHasValidUpid && $referralHasVisitService && $referralPatientComplete;

$loggedInProvider = null;
if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
$loggedInUserId = (int) ($_SESSION['user_id'] ?? 0);
if ($loggedInUserId > 0) {
    require_once __DIR__ . '/models/ReferralModel.php';
    try {
        $loggedInProvider = (new ReferralModel())->getUserRhieProfile($loggedInUserId);
    } catch (Throwable $e) {
        $loggedInProvider = null;
    }
}
?>
<link rel="stylesheet" href="../transfert/css/referral-form.css">

<!-- Referral Modal -->

<div class="modal fade rounded referral-modal<?= $referralReady ? '' : ' referral-modal--requirements' ?>" id="referralModal" tabindex="-1" data-bs-focus="false" data-bs-backdrop="true" data-bs-keyboard="true"
    data-plainte-ready="<?= $referralHasPlainte ? '1' : '0' ?>"
    data-diagnostic-ready="<?= $referralHasDiagnostic ? '1' : '0' ?>"
    data-vitals-ready="<?= $referralHasVitals ? '1' : '0' ?>"
    data-upid-ready="<?= $referralHasValidUpid ? '1' : '0' ?>"
    data-visit-ready="<?= $referralHasVisitService ? '1' : '0' ?>"
    data-patient-ready="<?= $referralPatientComplete ? '1' : '0' ?>">

    <div class="modal-dialog modal-xl modal-dialog-scrollable" >

        <div class="modal-content">

            <div class="modal-header bg-secondary rounded text-white">

                <h5 class="modal-title">
                    Code: <?= $client_id = $_GET['client_id'] ?? '' ?> - Patient: <?= htmlspecialchars($name ?? '') ?>
                    service: <?= $service = $_GET['service'] ?? '' ?>
                </h5>
                <h6></h6>

                <button type="button" class="btn-close btn-close-white" id="referralModalCloseBtn"
                    aria-label="Close"></button>

            </div>

            <div class="modal-body">

                <!-- ALERT -->
                <div id="referralAlert" class="alert d-none">
                </div>

                <?php if (!empty($referralEditId)): ?>
                    <div class="alert alert-info py-2">
                        Editing transfer #<?= (int) $referralEditId ?>.
                    </div>
                <?php endif; ?>

                <div id="referralRequirementsNote" class="alert alert-warning mb-3<?= $referralReady ? ' d-none' : '' ?>">
                    <?php if (!$referralHasPlainte): ?>
                        Please select the patient's complaint before continuing with the referral.
                    <?php else: ?>
                        Please select a diagnostic before continuing with the referral.
                    <?php endif; ?>
                </div>

                <div id="referralSavedComplaintsWrap" class="referral-requirement-block d-none">
                    <div class="referral-requirement-label">Complaint</div>
                    <div id="referralSavedComplaints"></div>
                </div>

                <div id="referralPlainteGate" class="referral-plainte-gate<?= $referralHasPlainte ? ' d-none' : '' ?>">
                    <?php if ($referralVisitDate === ''): ?>
                        <div class="alert alert-danger mb-0">
                            Consultation date is missing from the URL, so a complaint cannot be recorded for this visit.
                        </div>
                    <?php else: ?>
                        <label class="form-label referral-field-label" for="referralPlainteSearch">
                            Patient complaint<span class="referral-required" aria-hidden="true">*</span>
                        </label>
                        <div class="referral-plainte-search-wrap">
                            <input type="text" id="referralPlainteSearch" class="form-control"
                                autocomplete="off" placeholder="Search existing complaints or type a new one">
                            <div id="referralPlainteResults" class="referral-plainte-results d-none" role="listbox"></div>
                        </div>
                        <div id="referralPlainteError" class="alert alert-danger mt-2 d-none"></div>
                        <div id="referralPlainteStatus" class="small text-muted mt-2 d-none"></div>
                    <?php endif; ?>
                </div>

                <div id="referralSavedDiagnosticsWrap" class="referral-requirement-block d-none">
                    <div class="referral-requirement-label">Diagnostic</div>
                    <div id="referralSavedDiagnostics"></div>
                </div>

                <div id="referralDiagnosticGate" class="referral-diagnostic-gate<?= ($referralHasPlainte && !$referralHasDiagnostic) ? '' : ' d-none' ?>">
                    <?php if ($referralVisitDate === ''): ?>
                        <div class="alert alert-danger mb-0">
                            Consultation date is missing from the URL, so a diagnostic cannot be recorded for this visit.
                        </div>
                    <?php else: ?>
                        <label class="form-label referral-field-label" for="referralDiagnosticSearch">
                            Diagnostic<span class="referral-required" aria-hidden="true">*</span>
                        </label>
                        <div class="referral-plainte-search-wrap">
                            <input type="text" id="referralDiagnosticSearch" class="form-control"
                                autocomplete="off" placeholder="Search English or French diagnostic">
                            <div id="referralDiagnosticResults" class="referral-plainte-results d-none" role="listbox"></div>
                        </div>
                        <div class="form-text">Search in English or French. Results are shown as English / French.</div>
                        <div id="referralDiagnosticError" class="alert alert-danger mt-2 d-none"></div>
                        <div id="referralDiagnosticStatus" class="small text-muted mt-2 d-none"></div>
                    <?php endif; ?>
                </div>

                <form id="referralForm" class="<?= $referralReady ? '' : 'd-none' ?>">

                    <div class="referral-form-legend" aria-label="Form field requirements">
                        <span class="referral-legend-item">
                            <span class="referral-required" aria-hidden="true">*</span>
                            Required fields
                        </span>
                        <span class="referral-legend-item">
                            <span class="referral-optional">(Optional)</span>
                            Optional fields
                        </span>
                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="referral_type">
                                Referral Type<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="referral_type" id="referral_type" class="select-consultation" required>

                                <option value="">Select</option>
                                <option value="1">Emergency</option>
                                <option value="2">Non-Emergency</option>
                                <option value="3">Follow-Up</option>

                            </select>
                            <input type="hidden" name="client_id" value="<?= $client_id ?>">
                            <input type="hidden" name="service" value="<?= $service ?>">
                            <input type="hidden" name="referral_id" id="referral_id" value="<?= (int) ($referralEditId ?? 0) ?>">
                            <input type="hidden" name="visit_date" id="referral_visit_date" value="<?= htmlspecialchars($referralVisitDate, ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="referral_date">
                                Referral Date<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <input type="datetime-local" name="referral_date" id="referral_date" class="form-control" required>

                        </div>

                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">

                            <label class="form-label referral-field-label" for="receiving_facility_id">
                                Receiving Facility<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="receiving_facility_id" id="receiving_facility_id" class="select-consultation"
                                required>
                                <option value="">
                                    Select receiving facility
                                </option>
                            </select>

                        </div>
                        <div class="col-md-8 mb-3">

                            <label class="form-label referral-field-label" for="referral_reason_id">
                                Referral Reason<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="referral_reason_id" id="referral_reason_id" class="select-consultation"
                                required>
                                <option value="">
                                    Select referral reason
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="rhie_transfer_type">
                                RHIE Transfer Type<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="rhie_transfer_type" id="rhie_transfer_type" class="select-consultation" required>
                                <option value="2" selected>Referral</option>
                                <option value="1">Normal Transfer</option>
                                <option value="3">Counter Referral</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3 referral-counter-parent d-none">

                            <label class="form-label referral-field-label" for="parent_referral_id">
                                Original Referral ID<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <input type="number" name="parent_referral_id" id="parent_referral_id" class="form-control"
                                placeholder="ID of the original outbound referral" min="1">

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="transport_type">
                                Transport Type<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="transport_type" id="transport_type" class="select-consultation" required>
                                <option value="">Select</option>
                                <option value="1">Ambulance</option>
                                <option value="2">Private vehicle</option>
                                <option value="3">Facility vehicle</option>
                                <option value="4">Air ambulance</option>
                                <option value="5">Other</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3 referral-transport-ambulance d-none">

                            <label class="form-label referral-field-label" for="ambulance_source">
                                Ambulance Source<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="ambulance_source" id="ambulance_source" class="select-consultation">
                                <option value="">Select</option>
                                <option value="1">Facility-owned ambulance</option>
                                <option value="2">Borrowed from another health facility</option>
                                <option value="3">Private ambulance provider</option>
                            </select>
                        </div>

                    </div>

                    <div class="row referral-transport-borrowed d-none">

                        <div class="col-md-12 mb-3">

                            <label class="form-label referral-field-label" for="provider_facility_id">
                                Ambulance Provider Facility<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="provider_facility_id" id="provider_facility_id" class="select-consultation">
                                <option value="">Select provider facility</option>
                            </select>
                        </div>

                    </div>

                    <div class="row referral-transport-private d-none">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="private_provider_name">
                                Private Provider Name<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <input type="text" name="private_provider_name" id="private_provider_name"
                                class="form-control" placeholder="Example Rwanda Ambulance Services">

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="provider_phone">
                                Provider Phone<span class="referral-optional">(Optional)</span>
                            </label>

                            <input type="text" name="provider_phone" id="provider_phone" class="form-control"
                                placeholder="+250788000000">

                        </div>

                    </div>

                    <div class="row referral-transport-extra">

                        <div class="col-md-4 mb-3">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="transport_required" id="transport_required" value="1">
                                <label class="form-check-label" for="transport_required">Transport required</label>
                            </div>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label referral-field-label" for="ambulance_id">Ambulance ID<span class="referral-optional">(Optional)</span></label>
                            <input type="text" name="ambulance_id" id="ambulance_id" class="form-control" placeholder="AMB-041-03">
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label referral-field-label" for="vehicle_registration">Vehicle Registration<span class="referral-optional">(Optional)</span></label>
                            <input type="text" name="vehicle_registration" id="vehicle_registration" class="form-control" placeholder="RAB 123 C">
                        </div>

                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label referral-field-label" for="transport_comments">Transport Comments<span class="referral-optional">(Optional)</span></label>
                            <textarea name="transport_comments" id="transport_comments" class="form-control" rows="2"
                                placeholder="e.g. Sending facility ambulance unavailable; borrowed from another facility."></textarea>
                        </div>
                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="referral_status">
                                Referral Status<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="referral_status" id="referral_status" class="select-consultation" required>

                                <option value="">Select</option>
                                <option value="1">Pending</option>
                                <option value="2">Completed</option>
                                <option value="3">Cancelled</option>

                            </select>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="insurance_type">
                                Insurance Type<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="insurance_type" id="insurance_type" class="select-consultation" required>
                                <option value="">Select</option>
                                <option value="1">MUSA</option>
                                <option value="2">RSSB</option>
                                <option value="3">PRIVE</option>
                                <option value="4">MMI</option>
                                <option value="5">INDIGENT</option>
                                <option value="6">PRIME</option>
                                <option value="7">UBF</option>
                                <option value="8">EDEN CARE</option>
                                <option value="9">UR</option>
                                <option value="10">SANLAM</option>
                                <option value="11">RADIANT</option>
                                <option value="12">PRISONER</option>
                                <option value="13">SAVE THE CHILDREN</option>
                            </select>

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="ambulance_call_time">
                                Ambulance Call Time
                            </label>

                            <input type="datetime-local" name="ambulance_call_time" id="ambulance_call_time" class="form-control">

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="departure_time">
                                Departure Time
                            </label>

                            <input type="datetime-local" name="departure_time" id="departure_time" class="form-control">

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="receiving_clinician_name">
                                Receiving Clinician Name<span class="referral-optional">(Optional)</span>
                            </label>

                            <input type="text" name="receiving_clinician_name" id="receiving_clinician_name" class="form-control">

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="receiving_clinician_contact">
                                Receiving Clinician Contact<span class="referral-optional">(Optional)</span>
                            </label>

                            <input type="text" name="receiving_clinician_contact" id="receiving_clinician_contact" class="form-control">

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="receiving_clinician_title">
                                Clinician Title<span class="referral-optional">(Optional)</span>
                            </label>

                            <select name="receiving_clinician_title" id="receiving_clinician_title" class="select-consultation">

                                <option value="">Select</option>
                                <option value="1">Doctor</option>
                                <option value="2">Nurse</option>
                                <option value="3">Paramedic</option>
                                <option value="4">Other</option>

                            </select>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="service_type">
                                Care setting (Inpatient / OPD / Emergency)<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="service_type" id="service_type" class="select-consultation" required>

                                <option value="">Select</option>
                                <option value="1">Inpatient</option>
                                <option value="2">Outpatient (OPD)</option>
                                <option value="3">Emergency</option>

                            </select>
                            <div class="form-text">HIE Encounter.class only. Pick Receiving service for the destination clinic when needed.</div>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="receiving_service">
                                Receiving service
                            </label>

                            <?php
                            if (!class_exists('RhieReceivingServices', false)) {
                                require_once __DIR__ . '/config/receiving_services.php';
                            }
                            ?>
                            <select name="receiving_service" id="receiving_service" class="select-consultation">
                                <?= RhieReceivingServices::optionsHtml() ?>
                            </select>

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="caregiver_id">
                                Referring Health Care Provider<span class="referral-required" aria-hidden="true">*</span>
                            </label>

                            <select name="caregiver_id" id="caregiver_id" class="select-consultation" required>
                                <option value="">
                                    Select referring health care provider
                                </option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label referral-field-label" for="caregiver_contact">
                                Caregiver Contact
                            </label>

                            <input type="text" name="caregiver_contact" id="caregiver_contact"
                                class="form-control referral-readonly-input" readonly
                                placeholder="Select a health care provider" tabindex="-1">

                            <div id="caregiverContactHint" class="form-text text-muted d-none">
                                Loaded from the provider's registered contact.
                            </div>

                            <div id="caregiverContactWarning" class="form-text text-danger d-none">
                                This health care provider does not have a registered phone number.
                            </div>

                        </div>

                    </div>

                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="alert alert-info py-2 mb-0 small" id="caregiverRhiePreview" role="status">
                                <strong>RHIE provider profile (sent on transfer):</strong>
                                <span id="caregiverRhiePreviewText">Loading logged-in user profile…</span>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($referralEditId)): ?>
                        <input type="hidden" name="resync_to_hie_present" value="1">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="resync_to_hie"
                                id="resync_to_hie" value="1" checked>
                            <label class="form-check-label" for="resync_to_hie">
                                Save and resync transfer to HIE (same transfer ID updates on HIE)
                            </label>
                        </div>
                    <?php endif; ?>

                </form>

            </div>

            <div class="modal-footer">

                <button type="button" class="btn btn-outline-primary d-none" id="caregiverPhoneBtn">
                    Update Phone Number
                </button>

                <button type="button" class="btn btn-outline-secondary d-none" id="openReferralFeedbackBtn">
                    Referral Feedback
                </button>

                <button type="button" class="btn btn-secondary" id="referralModalCancelBtn">

                    Close

                </button>

                <button type="button" class="btn btn-primary<?= $referralReady ? '' : ' d-none' ?>" id="saveReferralBtn"<?= $referralReady ? '' : ' disabled' ?>>

                    Save Referral

                </button>

            </div>

        </div>

    </div>

</div>

<!-- Unsaved changes confirmation -->
<div class="modal fade" id="referralUnsavedModal" tabindex="-1" aria-labelledby="referralUnsavedModalLabel"
    aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="referralUnsavedModalLabel">Unsaved referral information</h5>
            </div>
            <div class="modal-body">
                You have unsaved referral information.<br>
                If you leave now, all entered information will be lost.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="referralUnsavedContinueBtn">Continue Editing</button>
                <button type="button" class="btn btn-outline-danger" id="referralUnsavedDiscardBtn">Discard Changes</button>
            </div>
        </div>
    </div>
</div>

<!-- Cancel confirmation (second step after Discard Changes / intentional Close) -->
<div class="modal fade" id="referralCancelConfirmModal" tabindex="-1"
    aria-labelledby="referralCancelConfirmModalLabel" aria-hidden="true"
    data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="referralCancelConfirmModalLabel">Cancel this referral?</h5>
            </div>
            <div class="modal-body">
                Are you sure you want to cancel this referral?<br><br>
                All entered information will be permanently lost.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="referralCancelContinueBtn">Continue Editing</button>
                <button type="button" class="btn btn-danger" id="referralCancelConfirmBtn">Yes, Cancel Referral</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete requirement confirmation -->
<div class="modal fade" id="referralDeleteConfirmModal" tabindex="-1"
    aria-labelledby="referralDeleteConfirmModalLabel" aria-hidden="true"
    data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="referralDeleteConfirmModalLabel">Delete this requirement?</h5>
            </div>
            <div class="modal-body" id="referralDeleteConfirmBody">
                Are you sure you want to delete this requirement?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="referralDeleteCancelBtn">Cancel</button>
                <button type="button" class="btn btn-danger" id="referralDeleteConfirmBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- Caregiver phone update modal (moved to document.body via JS for proper stacking) -->
<div class="modal fade" id="caregiverPhoneModal" tabindex="-1" aria-labelledby="caregiverPhoneModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="caregiverPhoneModalLabel">Provider Phone Number</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="caregiverPhoneAlert" class="alert alert-danger d-none py-2"></div>
                <p class="small text-muted mb-2" id="caregiverPhoneProviderName"></p>
                <label class="form-label" for="caregiverPhoneInput">
                    Phone Number<span class="referral-required" aria-hidden="true">*</span>
                </label>
                <input type="text" id="caregiverPhoneInput" class="form-control referral-phone-input" maxlength="10"
                    inputmode="numeric" placeholder="0781234567" autocomplete="off">
                <div class="form-text">Enter 10 digits starting with 07 (e.g. 0781234567).</div>
                <label class="form-label mt-3" for="caregiverLicenseInput">License Number<span class="referral-optional">(Optional)</span></label>
                <input type="text" id="caregiverLicenseInput" class="form-control" placeholder="MDC-RW-12345">
                <label class="form-label mt-2" for="caregiverQualificationInput">Qualification Code<span class="referral-optional">(Optional)</span></label>
                <input type="text" id="caregiverQualificationInput" class="form-control" placeholder="MD">
                <label class="form-label mt-2" for="caregiverSpecialtyInput">Specialty Code<span class="referral-optional">(Optional)</span></label>
                <input type="text" id="caregiverSpecialtyInput" class="form-control" placeholder="NEUROLOGY">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveCaregiverPhoneBtn">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Referral feedback / counter-referral (receiving facility) -->
<div class="modal fade" id="referralFeedbackModal" tabindex="-1" aria-labelledby="referralFeedbackModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title" id="referralFeedbackModalLabel">Referral Feedback / Counter-Referral</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="referralFeedbackAlert" class="alert d-none"></div>
                <form id="referralFeedbackForm">
                    <input type="hidden" name="referral_id" id="feedback_referral_id">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="feedback_outcome">Outcome<span class="referral-required">*</span></label>
                            <select name="outcome" id="feedback_outcome" class="form-control" required>
                                <option value="">Select</option>
                                <option value="1">Stabilized</option>
                                <option value="2">Cured</option>
                                <option value="3">Died</option>
                                <option value="4">Escaped</option>
                                <option value="5">To be followed up</option>
                                <option value="6">Referred to higher-level facility</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="feedback_follow_up_date">Follow-up Date</label>
                            <input type="date" name="follow_up_date" id="feedback_follow_up_date" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="feedback_final_diagnosis">Final Diagnosis Comment</label>
                        <textarea name="final_diagnosis" id="feedback_final_diagnosis" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="feedback_treatment_given">Overall Treatment Summary<span class="referral-required">*</span></label>
                        <textarea name="treatment_given" id="feedback_treatment_given" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Treatment Lines (optional)</label>
                        <div id="feedbackTreatmentLines"></div>
                        <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="addFeedbackTreatmentBtn">Add Treatment Line</button>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="feedback_comments">Clinical Comments</label>
                        <textarea name="comments" id="feedback_comments" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="feedback_recommendation">Counter-Referral Recommendation</label>
                        <textarea name="recommendation" id="feedback_recommendation" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="feedback_referred_back_facility_id">Refer Back To Facility</label>
                        <select name="referred_back_facility_id" id="feedback_referred_back_facility_id" class="form-control">
                            <option value="">Select facility</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="feedback_admission_date">Admission Date</label>
                            <input type="datetime-local" name="admission_date" id="feedback_admission_date" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="feedback_discharge_date">Discharge Date</label>
                            <input type="datetime-local" name="discharge_date" id="feedback_discharge_date" class="form-control">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveReferralFeedbackBtn">Save Feedback</button>
            </div>
        </div>
    </div>
</div>

<script>
window.LOGGED_IN_PROVIDER = <?= json_encode($loggedInProvider, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
