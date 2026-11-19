<?php
include_once(__DIR__ . '/../../app/api/get_address.php');  // populates $ds (district), $hc (health center)
?>
<nav>
    <div class="nav nav-tabs mx-4" id="nav-tab" role="tablist">
        <button class="nav-link border border-info mr-1 active" id="nav-vital-sign-tab" data-bs-toggle="tab"
            data-bs-target="#nav-vital-sign" type="button" role="tab" aria-controls="nav-vital-sign"
            aria-selected="true"><?= substr('Vital Signs', 0, 10) . "...."; ?></button>

        <button class="nav-link border border-info mr-1" id="nav-consult-tab" data-bs-toggle="tab"
            data-bs-target="#nav-consult" type="button" role="tab" aria-controls="nav-consult"
            aria-selected="false"><?= substr('CONSULTATION', 0, 8); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-exam-tab" data-bs-toggle="tab"
            data-bs-target="#nav-exam" type="button" role="tab" aria-controls="nav-exam"
            aria-selected="false"><?= substr('EXAMS', 0, 5); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-diag-tab" data-bs-toggle="tab"
            data-bs-target="#nav-diag" type="button" role="tab" aria-controls="nav-diag"
            aria-selected="false"><?= substr('DIAGNOSTICS', 0, 8); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-med-tab" data-bs-toggle="tab" data-bs-target="#nav-med"
            type="button" role="tab" aria-controls="nav-med"
            aria-selected="false"><?= substr('MEDICAMENTS', 0, 8); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-consum-tab" data-bs-toggle="tab"
            data-bs-target="#nav-consum" type="button" role="tab" aria-controls="nav-consum"
            aria-selected="false"><?= substr('CONSUMMABLES', 0, 8); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-act-med-tab" data-bs-toggle="tab"
            data-bs-target="#nav-act-med" type="button" role="tab" aria-controls="nav-act-med"
            aria-selected="false"><?= substr('ACTS MEDICAL', 0, 10) . "..."; ?></button>
        <button class="nav-link border border-info mr-1" id="nav-hospital-tab" data-bs-toggle="tab"
            data-bs-target="#nav-hospital" type="button" role="tab" aria-controls="nav-hospital"
            aria-selected="false"><?= substr('HOSPITALISATION', 0, 10); ?></button>
<button type="button"
    class="nav-link border border-info mr-1"
    data-bs-toggle="modal"
    data-bs-target="#referralModal">
    <?= substr('REFERENCE', 0, 8); ?>
</button>
        <!-- Internal transfer (6 Nov 2026): moved here from the page's action bar. Like REFERENCE it is a tab that
             opens a dialog instead of a pane: the same shared dialog as before (care/sections/orientation-modal.php,
             openInternalOrientation() in care/js/host-orientation.js): service list + reason. The script below
             removes the tab on a page that has no such dialog (PCIME red / yellow). -->
        <button type="button" class="nav-link border border-info mr-1" id="nav-internal-tab"
            data-bs-target="#internalOrientationModal"
            onclick="if (typeof openInternalOrientation === 'function') openInternalOrientation();"
            title="Send this patient to another service in the facility"><?= substr('INTERNAL TRANSFER', 0, 8); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-sec-diag-tab" data-bs-toggle="tab"
            data-bs-target="#nav-sec-diag" type="button" role="tab" aria-controls="nav-sec-diag"
            aria-selected="false"><?= substr('2nd DIAG  FOUNDATION', 0, 10) . "...."; ?></button>
        <!-- <button class="nav-link border border-info mr-1" id="nav-ncds-followup-tab" data-bs-toggle="tab" data-bs-target="#nav-ncds-followup" type="button" role="tab" aria-controls="nav-ncds-followup" aria-selected="false"><?= substr('NCDs Followup', 0, 15); ?></button> -->
    </div>

</nav>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var b = document.getElementById('nav-internal-tab');
        if (b && !document.getElementById('internalOrientationModal')) b.remove();
    });
</script>
<div class="tab-content mx-4 rounded border border-secondary shadow-sm" id="nav-tabContent"
    style="height: 320px; background:#daf0f0;">
    <div class="tab-pane show active fade mx-1 my-2" id="nav-vital-sign" role="tabpanel"
        aria-labelledby="nav-vital-sign-tab">
        <form id="vitalSignsForm">

            <div class="row g-2" id="vitals-container">

                <!-- Height -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">Height (cm)</label>
                        <input type="number" id="vital-height" data-vital-id="2"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Weight -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">Weight (kg)</label>
                        <input type="number" id="vital-weight" data-vital-id="3"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- BMI -->
                <!-- ADDED: live condition badge (label + badge centered above the input), same pattern as vitals/triage-consult.php -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <div class="d-flex justify-content-center align-items-center gap-1 mb-1">
                            <label class="form-label small mb-0">BMI</label>
                            <span id="vital-bmi-category" class="modern-badge d-none"></span>
                        </div>
                        <input type="text" id="vital-bmi" data-vital-id="1"
                            class="form-control form-control-sm text-center" readonly>
                    </div>
                </div>

                <!-- MUAC -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <div class="d-flex justify-content-center align-items-center gap-1 mb-1">
                            <label class="form-label small mb-0">MUAC</label>
                            <span id="vital-muac-category" class="modern-badge d-none"></span>
                        </div>
                        <input type="number" id="vital-muac" data-vital-id="27"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Pain -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <div class="d-flex justify-content-center align-items-center gap-1 mb-1">
                            <label class="form-label small mb-0">Pain</label>
                            <span id="vital-pain-category" class="modern-badge d-none"></span>
                        </div>
                        <input type="number" id="vital-pain" data-vital-id="28"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Temperature -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <div class="d-flex justify-content-center align-items-center gap-1 mb-1">
                            <label class="form-label small mb-0">Temp (°C)</label>
                            <span id="vital-temp-category" class="modern-badge d-none"></span>
                        </div>
                        <input type="number" id="vital-temp" data-vital-id="29"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Oxygen -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <div class="d-flex justify-content-center align-items-center gap-1 mb-1">
                            <label class="form-label small mb-0">Oxygen (%)</label>
                            <span id="vital-oxygen-category" class="modern-badge d-none"></span>
                        </div>
                        <input type="number" id="vital-oxygen" data-vital-id="20"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Systolic -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <div class="d-flex justify-content-center align-items-center gap-1 mb-1">
                            <label class="form-label small mb-0">Systolic</label>
                            <span id="vital-systolic-category" class="modern-badge d-none"></span>
                        </div>
                        <input type="number" id="vital-systolic" data-vital-id="11"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Diastolic -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <div class="d-flex justify-content-center align-items-center gap-1 mb-1">
                            <label class="form-label small mb-0">Diastolic</label>
                            <span id="vital-diastolic-category" class="modern-badge d-none"></span>
                        </div>
                        <input type="number" id="vital-diastolic" data-vital-id="12"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Heart Rate -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <div class="d-flex justify-content-center align-items-center gap-1 mb-1">
                            <label class="form-label small mb-0">Heart Rate</label>
                            <span id="vital-heart-category" class="modern-badge d-none"></span>
                        </div>
                        <input type="number" id="vital-heart" data-vital-id="30"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>
                <!-- respiration rate -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <div class="d-flex justify-content-center align-items-center gap-1 mb-1">
                            <label class="form-label small mb-0">Respiration Rate</label>
                            <span id="vital-resp-category" class="modern-badge d-none"></span>
                        </div>
                        <input type="number" id="vital-resp" data-vital-id="5"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

            </div>
            <button type="button" id="edit-vitals-btn" class="btn btn-sm btn-warning mt-2" style="display:none;">
                <i class="fas fa-edit me-1"></i> Edit Vitals
            </button>

            <!-- Action Buttons -->
            <!-- <div class="mt-3 d-flex gap-2"> -->
            <button type="button" id="view-vitals-btn" class="btn btn-sm btn-outline-success" data-bs-toggle="modal"
                data-bs-target="#vitalsModal">View All Vitals</button>
            <!-- </div> -->

            <!-- Previous Vital Signs, shown inline right under the buttons (not just
                 inside the "View All Vitals" popup), so staff can see past readings
                 without an extra click. hzVitalsSummary() in care/js/care-modal.js
                 already builds this exact table for the modal; it now fills this box
                 too and leaves it empty when the patient has no earlier vitals, so
                 nothing takes up space for nothing. -->
            <div class="hz-vsum" id="hzVsumInline"></div>

            <!-- Hidden fields -->
            <input type="hidden" name="patient_id" id="vital-patient-id" value="<?= $code ?>">
            <input type="hidden" name="user_id" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" name="service" value="<?= $service ?>">

            <input type="hidden" name="date" value="<?= $date ?>">

            <p id="vital-status" class="mt-1"></p>
        </form>
    </div>

    <!-- Modal for viewing all vitals -->
    <div class="modal fade" id="vitalsModal" tabindex="-1" aria-labelledby="vitalsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-xl">
            <div class="modal-content">

                <!-- HEADER -->
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="vitalsModalLabel">Patient Vitals</h5>
                        <small class="text-muted" id="vitalsModalSub"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <!-- FILTER BAR -->
                <div class="modal-body border-bottom pb-2">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small">Date</label>
                            <input type="date" id="vitals-filter-date" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-primary w-100" id="filter-vitals-btn">
                                Load Vitals
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TABLE -->
                <div class="modal-body p-2">
                    <div id="vitals-loading" class="text-center py-3 d-none">
                        <div class="spinner-border spinner-border-sm"></div>
                        <div class="small text-muted mt-1">Loading vitals...</div>
                    </div>

                    <table class="table table-sm table-bordered align-middle text-center mb-0">
                        <thead class="table-light"></thead>
                        <tbody id="all-vitals-body"></tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <!-- end vitals -->
    <div class="tab-pane fade mx-2 m-3" id="nav-consult" role="tabpanel" aria-labelledby="nav-consult-tab">
        <form id="orderConsultForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchConsult"
                    placeholder="Search consultation..." autocomplete="off"
                    onkeyup="fetchConsults(this.value,<?= $insu_id ?>)">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsConsult" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="consult_id" readonly>
            <input type="hidden" name="type" value="consultation" readonly>
            <input type="hidden" name="unityp" id="price" readonly>
            <?php /* 6 Oct 2026: the seven order forms used to echo $_GET['service'] raw; with no ?service= in the URL
                     PHP 8 printed its warning INTO the value, which was then posted as the service of the order.
                     The including page's $service is the authoritative one (maternity defaults it to 5). */ ?>
            <input type="hidden" name="service" value="<?= htmlspecialchars((string) ($service ?? ($_GET['service'] ?? ''))) ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured" readonly>
            <input type="hidden" name="quantity" value="1" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
        </form>
        <input type="hidden" id="code" value="<?php echo $code; ?>" />
        <input type="hidden" id="date" value="<?php echo $date; ?>" />
        <input type="hidden" id="service" value="<?php echo $service; ?>" />
        <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
        <input type="hidden" id="percentage" value="<?php echo 0; ?>" />
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-exam" role="tabpanel" aria-labelledby="nav-exam-tab">

        <div class="row g-3">

            <div class="col-md-5 col-12">
                <form id="orderExamForm">
                    <fieldset>
                        <legend>Lab Exams</legend>
                        <div class="d-flex">
                            <input class="form-control border border-success" type="text" id="searchExams"
                                placeholder="Search Exams..." autocomplete="off"
                                onkeyup="fetchExam(this.value, <?= $insu_id ?>)">
                            <button type="submit" class="btn btn-primary mx-3">OK</button>
                        </div>
                    </fieldset>

                    <div id="searchResultsExams" class="suggestions-box w-75"></div>

                    <input type="hidden" name="client_id" value="<?= $code ?>">
                    <input type="hidden" name="item" id="act_id">
                    <input type="hidden" name="type" value="laboratoire">
                    <input type="hidden" name="unityp" id="priceExam">
                    <input type="hidden" name="service" value="<?= htmlspecialchars((string) ($service ?? ($_GET['service'] ?? ''))) ?>">
                    <input type="hidden" name="period" value="<?= $period ?>">
                    <input type="hidden" name="date" value="<?= $date ?>">
                    <input type="hidden" name="status" value="finished">
                    <input type="hidden" name="insured" id="insured_exam">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
                    <div id="exam-message" class="mt-2"></div>
                </form>
            </div>

            <!-- Rapid Exams Form -->
            <div class="col-md-7 col-12">
                <form id="orderRapidExamForm">
                    <fieldset>
                        <legend>Rapid Exams</legend>
                        <div class="d-flex">
                            <input class="form-control border border-success" type="text" id="searchRapidExams"
                                placeholder="Search Rapid Exams..." autocomplete="off"
                                onkeyup="fetchRapidExam(this.value, <?= $insu_id ?>)">

                            <select name="rapidResult" id="rapidResult" class="form-control border border-success mx-3">
                                <option value="">Select Result</option>
                                <option value="1">Positive</option>
                                <option value="3">Negative</option>
                                <option value="2">Indeterminate</option>
                                <option value="4">Not done</option>
                            </select>

                            <button type="submit" class="btn btn-primary mx-1">OK</button>
                        </div>
                    </fieldset>

                    <div id="searchResultsRapidExams" class="suggestions-box w-50 p-2"></div>

                    <input type="hidden" name="client_id" value="<?= $code ?>">
                    <input type="hidden" name="item" id="rapid_act_id">
                    <input type="hidden" name="type" value="laboratoire">
                    <input type="hidden" name="unityp" id="priceRapidExam">
                    <input type="hidden" name="service" value="<?= htmlspecialchars((string) ($service ?? ($_GET['service'] ?? ''))) ?>">
                    <input type="hidden" name="period" value="<?= $period ?>">
                    <input type="hidden" name="date" value="<?= $date ?>">
                    <input type="hidden" name="status" value="finished">
                    <input type="hidden" name="insured" id="rapid_insured_exam">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
                </form>
            </div>

        </div>

    </div>


    <div class="tab-pane fade mx-2 m-3" id="nav-diag" role="tabpanel" aria-labelledby="nav-diag-tab">
        <form id="orderDiagForm">
            <?php
            if ($service == 1 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 2 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [8, 9, 20, 2, 3, 11, 12, 5, 18], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 3 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 4 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 5 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 6 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 7 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 2, 1, 8], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 8 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 9 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 10 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 11 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 13 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 14 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 15 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif (in_array((int) $service, [19, 20], true) && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            elseif ($service == 18 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date, 'patient_id')):
                displayDiagnosticForm($code, $date, $service);
            ?>

            <?php
            else:
                echo '<div class="alert alert-danger">' . $date . ' You cannot add diagnostics to this patient. Please check the patient\'s complaints.</div>';
            endif;
            ?>
        </form>
    </div>
    <!-- Medicines -->
    <div class="tab-pane fade mx-2 m-3" id="nav-med" role="tabpanel" aria-labelledby="nav-med-tab"
        style="max-height: 200px; overflow-y: auto;">

        <form id="orderDrugForm">
            <div class="d-flex">
                <input type="text" name="item_poso" id="searchDrugs" class="col-5 form-control border border-success"
                    placeholder="Search Drug..." onkeyup="fetchDrugs(this.value)">
                <input type="number" name="quantity" id="quantity" class="col-1 mx-2 form-control border border-success"
                    placeholder="qtty" oninput="checkQuantity()">
                <input type="text" name="posologie" class="col-2 mx-2 form-control border border-success"
                    placeholder="posologie" oninput="checkQuantity()">
                <input type="number" name="duration" class="col-1 mx-2 form-control border border-success"
                    placeholder="duration" oninput="checkQuantity()">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsDrugs" class="searchResultsDrugs-box list-group col-5 ml-1 "></div>
            <input type="hidden" name="client_id" id="code" value="<?= $code ?>">
            <?php /* 28 Sep 2026: $encount_id was never defined on this page, so the PHP warning text
                     itself was being stored in encounters.encount_id on every medication order.
                     Empty until the RHIE pipeline supplies a visit encounter id. */ ?>
            <input type="hidden" name="encount_id" value="<?= htmlspecialchars((string) ($encount_id ?? '')) ?>">
            <input type="hidden" name="item" id="drug_id" readonly>
            <input type="hidden" name="type" value="med" readonly>
            <input type="hidden" name="type-encounter" value="medication" readonly>
            <input type="hidden" name="unityp" id="pricedrug" readonly>
            <input type="hidden" name="service" id="service" value="<?= htmlspecialchars((string) ($service ?? ($_GET['service'] ?? ''))) ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" id="date" value="<?= $date ?>">
            <input type="hidden" name="upid" value="<?= $upid ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_drug" readonly>
            <input type="hidden" name="availableqtty" id="qtty" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
            <div id="qty-feedback" class="col-5"></div>
            <div id="drugOrderMessage" class="text-danger mt-2"></div>
        </form>
    </div>
    <!-- Consumables -->
    <div class="tab-pane fade mx-2 m-3" id="nav-consum" role="tabpanel" aria-labelledby="nav-consum-tab">
        <form id="orderConsumForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchConsum"
                    placeholder="Search Consummables..." autocomplete="off" onkeyup="fetchConsum(this.value)">
                <input type="number" name="quantity" id="quantityConsum"
                    class="col-1 mx-2 form-control border border-success" placeholder="qtty"
                    oninput="checkQuantityConsum()">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsConsum" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="consum_id" readonly>
            <input type="hidden" name="type" value="consommable" readonly>
            <input type="hidden" name="unityp" id="priceConsum" readonly>
            <input type="hidden" name="service" value="<?= htmlspecialchars((string) ($service ?? ($_GET['service'] ?? ''))) ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured-consum" readonly>
            <input type="hidden" name="availableqtty" id="qttyConsum" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
            <div id="qtyconsum-feedback" class="col-5"></div>
        </form>
    </div>
    <!-- Acts -->
    <div class="tab-pane fade mx-2 m-3" id="nav-act-med" role="tabpanel" aria-labelledby="nav-act-med-tab">
        <form id="orderActForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchActs"
                    placeholder="Search Acts..." autocomplete="off" onkeyup="fetchActs(this.value,<?= $insu_id ?>)">
                <input type="number" name="quantity" id="" class="col-1 mx-2 form-control border border-success"
                    placeholder="qtty">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsActs" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="act_med_id" readonly>
            <input type="hidden" name="type" value="soins" readonly>
            <input type="hidden" name="unityp" id="priceActs" readonly>
            <input type="hidden" name="service" value="<?= htmlspecialchars((string) ($service ?? ($_GET['service'] ?? ''))) ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_acts" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
        </form>
    </div>
    <!-- Hospitalisation -->
    <div class="tab-pane fade mx-2 m-3" id="nav-hospital" role="tabpanel" aria-labelledby="nav-hospital-tab">
        <form id="orderHospForm">
            <div class="d-flex">
                <div class="col-5">
                    <label for="">Type</label>
                    <input class="form-control border border-success" type="text" id="searchHosp"
                        placeholder="Search Hospitalisation..." autocomplete="off"
                        onkeyup="fetchHosp(this.value,<?= $insu_id ?>)">
                </div>
                <div class="col-2">
                    <label for="">Entry </label>
                    <input type="date" name="entry_date" value="<?= $date ?>"
                        class="form-control border border-success">
                </div>
                <div class="col-2">
                    <label for="">Exit</label>
                    <input type="date" name="exit_date" value="<?= $date ?>" class="form-control border border-success">
                </div>
                <div class="col-1">
                    <label for="">&nbsp;</label>
                    <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
                </div>
            </div>
            <div id="searchResultsHosp" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="act_hosp_id" readonly>
            <input type="hidden" name="type" value="hospitalisation" readonly>
            <input type="hidden" name="unityp" id="priceHosp" readonly>
            <input type="hidden" name="service" value="<?= htmlspecialchars((string) ($service ?? ($_GET['service'] ?? ''))) ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_hosp" readonly>
            <input type="hidden" name="quantity" value="1" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
        </form>
    </div>
    <!-- Refer -->
    <?php 
    // include "components/reference.php"
    include "../transfert/referral.php"; 
    ?>

    <div class="tab-pane fade mx-2 m-3" id="nav-sec-diag" role="tabpanel" aria-labelledby="nav-sec-diag-tab">
        <form id="orderSecondDiagForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchSecondDiag"
                    placeholder="Search Second Diag..." autocomplete="off" onkeyup="fetchSecondDiag(this.value)">
                <button type=" submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsSecondDiag" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="diag_id" id="secdiagid" readonly>
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" name="online" value="0" readonly>
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
            <input type="hidden" name="rhie_status" value="0" readonly>
        </form>
    </div>

    <!-- vital signs -->
    <div class="tab-pane fade mx-1 my-2" id="nav-vital-sign" role="tabpanel" aria-labelledby="nav-vital-sign-tab">
        <form id="vitalSignsForm">

            <div class="row g-2" id="vitals-container">

                <!-- Height -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">Height (cm)</label>
                        <input type="number" id="vital-height" data-vital-id="2"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Weight -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">Weight (kg)</label>
                        <input type="number" id="vital-weight" data-vital-id="3"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- BMI -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">BMI</label>
                        <input type="text" id="vital-bmi" data-vital-id="1"
                            class="form-control form-control-sm text-center" readonly>
                    </div>
                </div>

                <!-- MUAC -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">MUAC</label>
                        <input type="number" id="vital-muac" data-vital-id="27"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Pain -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">Pain</label>
                        <input type="number" id="vital-pain" data-vital-id="28"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Temperature -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">Temp (°C)</label>
                        <input type="number" id="vital-temp" data-vital-id="29"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Oxygen -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">Oxygen (%)</label>
                        <input type="number" id="vital-oxygen" data-vital-id="20"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Systolic -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">Systolic</label>
                        <input type="number" id="vital-systolic" data-vital-id="11"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Diastolic -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">Diastolic</label>
                        <input type="number" id="vital-diastolic" data-vital-id="12"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

                <!-- Heart Rate -->
                <div class="col-6 col-md-2">
                    <div class="card p-2 shadow-sm">
                        <label class="form-label small mb-1">Heart Rate</label>
                        <input type="number" id="vital-heart" data-vital-id="30"
                            class="form-control form-control-sm vital-input text-center">
                    </div>
                </div>

            </div>

            <!-- Action Buttons -->
            <!-- <div class="mt-3 d-flex gap-2"> -->
            <button type="button" id="view-vitals-btn" class="btn btn-sm btn-outline-success" data-bs-toggle="modal"
                data-bs-target="#vitalsModal">View All Vitals</button>
            <!-- </div> -->

            <!-- Hidden fields -->
            <input type="hidden" name="patient_id" id="vital-patient-id" value="<?= $code ?>">
            <input type="hidden" name="user_id" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" name="service" value="5">
            <input type="hidden" name="date" value="<?= $date ?>">

            <p id="vital-status" class="mt-1"></p>
        </form>
    </div>

    <!-- Modal for viewing all vitals -->
    <div class="modal fade" id="vitalsModal" tabindex="-1" aria-labelledby="vitalsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-xl">

            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="vitalsModalLabel">All Vitals for the Day</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-2" aria-label="Close">
                    <table class="table table-sm table-striped">
                        <thead></thead> <!-- header dynamically generated -->
                        <tbody id="all-vitals-body"></tbody> <!-- rows dynamically generated -->
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- NCDs Followup -->
    <div class="tab-pane fade mx-2 m-3" id="nav-ncds-followup" role="tabpanel" aria-labelledby="nav-ncds-followup-tab">
        <!-- call form from app/views ncds_form.php -->
        <?php include_once(__DIR__ . '/../views/ncds_form.php'); ?>
    </div>

</div>

<?php
function displayDiagnosticForm($code, $date, $service)
{
?>
    <div class="d-flex">
        <input class="col-5 form-control border border-success" type="text" id="searchDiag"
            placeholder="Search diagnostic..." autocomplete="off" onkeyup="fetchDiag(this.value)">
        <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
    </div>
    <div id="searchResultsDiag" class="suggestions-box"></div>
    <input type="hidden" name="client_id" value="<?= $code ?>">
    <input type="hidden" name="diag_id" id="diagid" readonly>
    <input type="hidden" name="diag_id_sec" value="0" readonly>
    <input type="hidden" name="date" value="<?= $date ?>">
    <input type="hidden" name="ref" value="none" readonly>
    <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
    <input type="hidden" name="online" value="0" readonly>
    <input type="hidden" name="rhie_status" value="0" readonly>
    <input type="hidden" name="service" value="<?= $service ?>" readonly>
<?php
}
?>