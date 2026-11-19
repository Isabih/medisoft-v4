<?php
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../../link2.php';
$db = new Database();
$pdo = $db->connect();
$patient_id = get_patient_id();
// session_start();
?>
<link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<div class="anc-guard-container"></div>

<!--<div class="card anc-card mt-2">-->
<!--  <div class="card-header d-flex justify-content-between align-items-center">-->
<!--    <span>Consultation (ANC Visit)</span>-->
<!--    <div>-->
<!--      <button class="btn btn-sm btn-light anc-refresh" onclick="loadConsultations()">Refresh</button>-->
<!--    </div>-->
<!--  </div>-->
<div class="card-body two-col">

    <form id="form-anc-consultation" style="display:none;">
        <input type="hidden" name="patient_id" value="<?= (int)$patient_id ?>">
        <div class="row">
            <div class="col-md-6">
                <label class="form-label">Practitioner Name</label>
                <input type="text" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>
                    name="practitioner_name" value="<?= $_SESSION['name'] ?>" readonly>
            </div>
            <div class="col-md-6">
                <label class="form-label">Catchment Area</label>
                <select class="form-control" name="catchment_area" id=""
                    <?php if ($discharged === true) echo 'disabled'; ?> required>
                    <option value="">-- Select --</option>
                    <option value="zone" selected>Zone</option>
                    <option value="hors zone">Hors Zone</option>
                    <option value="hors district">Hors District</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Visit Date</label>
                <input type="date" class="form-control" name="visit_date" value="<?= date('Y-m-d') ?>"
                    <?php if ($discharged === true) echo 'disabled'; ?> required>
            </div>
        </div>
    </form>

    <div id="consultation-table" style="display:none;">
        <hr />
        <div class="form-section-title">Existing Visits</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Practitioner</th>
                        <th>Catchment Area</th>
                        <th>Risky</th>
                        <th class="text-end">Set Active</th>
                    </tr>
                </thead>
                <tbody id="tbl-consultations-body"></tbody>
            </table>
            <div class="small-note">Active consultation is stored in localStorage and used by all sub-forms below.</div>
        </div>
    </div>
</div>
<!--</div>-->

<div id="anc-accordion">
    <!-- General Info -->
    <div class="card anc-card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center" data-toggle="collapse"
            data-target="#general-info-collapse" style="cursor: pointer;">
            <span>General Information Of Pregnant Woman <i class="fas fa-chevron-down"></i></span>
            <button class="btn btn-sm btn-light anc-refresh"
                onclick="event.stopPropagation(); loadGeneralInfo()">Refresh</button>
        </div>
        <div class="card-body collapse show" id="general-info-collapse">
            <div class="table-responsive mb-3">
                <table class="table table-sm table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Surgical/Cervical</th>
                            <th>Kidney</th>
                            <th>Diabetes</th>
                            <th>Hypertension</th>
                            <th>HIV Test</th>
                            <th>Risky</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tbl-general-info-body"></tbody>
                </table>
            </div>
            <hr />
            <form id="form-anc-general-info">
                <input type="hidden" name="anc_general_info_id" value="">
                <input type="hidden" name="consultation_id" value="">
                <?php $yesno = '<option value="">... Select ...</option><option>Yes</option><option>No</option>'; ?>

                <!-- ===== Group: History & chronic conditions ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">History &amp; chronic conditions</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Surgical history / cervical trauma / cerclage&nbsp;<font color=red>*</font></label>
                            <select name="surgical_cervical_trauma" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">History of kidney problems&nbsp;<font color=red>*</font></label>
                            <select name="kidney_history" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Lung disease history&nbsp;<font color=red>*</font></label>
                            <select name="lung_disease_history" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Mental illness&nbsp;<font color=red>*</font></label>
                            <select name="mental_illness" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">History of heart disease <span style="color:red;">*</span></label>
                            <select name="heart_disease_history" id="heart_disease_history" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f" id="heart_disease_type_group" style="display:block;">
                            <label class="form-label">Heart disease — select all that apply <span style="color:red;">*</span></label>
                            <select name="heart_disease_type[]" id="heart_disease_type" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> multiple>
                                <option value="">-- Select --</option>
                                <option value="Heart Disease 1">Heart Disease 1</option>
                                <option value="Heart Disease 2">Heart Disease 2</option>
                                <option value="Heart Disease 3">Heart Disease 3</option>
                                <option value="Congenital Heart Defect">Congenital Heart Defect</option>
                                <option value="Rheumatic Heart Disease">Rheumatic Heart Disease</option>
                            </select>
                            <div id="selected_tags" class="d-flex flex-wrap mt-2"></div>
                            <input type="hidden" name="heart_disease_type" id="heart_disease_hidden">
                        </div>
                        <div class="anc-f dependent-group" id="heart_disease_med_group" style="display:none;">
                            <label class="form-label" id="heart_disease_med_label">Please specify heart disease medication</label>
                            <input type="text" name="heart_disease_med_specify" id="heart_disease_med_specify" class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">History of Diabetes <span style="color:red;">*</span></label>
                            <select name="diabetes_history" id="diabetes_history" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="diabetes_med_group" style="display:none;">
                            <label class="form-label">Currently on medication for diabetes?</label>
                            <select name="diabetes_medication" id="diabetes_medication" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="diabetes_specify_group" style="display:none;">
                            <label class="form-label" id="diabetes_specify_label">Please specify diabetes medication</label>
                            <input type="text" name="diabetes_medication_specify" id="diabetes_medication_specify" class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">History / current hypertension? <span style="color:red;">*</span></label>
                            <select name="hypertension_history" id="hypertension_history" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="hypertension_med_group" style="display:none;">
                            <label class="form-label">Currently on medication for hypertension? <span style="color:red;">*</span></label>
                            <select name="hypertension_medication" id="hypertension_medication" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="hypertension_specify_group" style="display:none;">
                            <label class="form-label" id="hypertension_specify_label">Specify medication of hypertension</label>
                            <input type="text" name="hypertension_medication_specify" id="hypertension_medication_specify" class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                        </div>
                    </div>
                </div>

                <!-- ===== Group: Medication & allergies ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">Medication &amp; allergies</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Is she currently taking medicines? <span style="color:red;">*</span></label>
                            <select name="taking_medicines" id="taking_medicines" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="specify_medicines_group" style="display:none;">
                            <label class="form-label" id="specify_medicines_label">Specify Medicines</label>
                            <input type="text" name="specify_medicines" id="specify_medicines" class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Any medical allergies <span style="color:red;">*</span></label>
                            <select name="medical_allergies" id="medical_allergies" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f dependent-group" id="allergies_specify_group" style="display:none;">
                            <label class="form-label" id="allergies_specify_label">Specify allergies</label>
                            <input type="text" name="allergy_spec" id="allergies_specify" class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                        </div>
                    </div>
                </div>

                <!-- ===== Group: Lifestyle ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">Lifestyle</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Does she take alcohol?&nbsp;<font color=red>*</font></label>
                            <select name="alcohol_use" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">Does she take tobacco?&nbsp;<font color=red>*</font></label>
                            <select name="tobacco_use" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                        </div>
                    </div>
                </div>

                <!-- ===== Group: HIV, STI & screening ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">HIV, STI &amp; screening</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">HIV Test&nbsp;<font color=red>*</font></label>
                            <select name="hiv_test" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                                <option value="">-- Select --</option>
                                <option>Negative</option>
                                <option>Positive</option>
                                <option>Unknown</option>
                            </select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">STI Screening&nbsp;<font color=red>*</font></label>
                            <select name="sti_screening" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                                <option value="">-- Select --</option>
                                <option>Negative</option>
                                <option>Positive</option>
                                <option>Not Done</option>
                                <option>Not Applicable</option>
                            </select>
                        </div>
                        <div class="anc-f">
                            <label class="form-label">TORCH Screening</label>
                            <select name="torch_screening" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                                <option value="">-- Select --</option>
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                            </select>
                        </div>
                        <!-- dependency of hiv positive -->
                        <div id="hivPositiveSection" class="anc-span-all anc-branch" style="display:none;">
                            <div class="anc-grp-h full">HIV positive — details</div>
                            <div class="row">
                                <div class="col-md-6">
                                    <label class="form-label">HIV Status Type</label>
                                    <select name="hiv_status_type" id="hivStatusType" class="form-control">
                                        <option value="">-- Select --</option>
                                        <option value="known">Known HIV Positive</option>
                                        <option value="new">Newly Diagnosed</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">On ART (Treatment)?</label>
                                    <select name="on_art" id="onArt" class="form-control">
                                        <option value="">-- Select --</option>
                                        <option value="1">Yes</option>
                                        <option value="0">No</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mt-3" id="artDateSection" style="display:none;">
                                <div class="col-md-6">
                                    <label class="form-label">ART Start Date</label>
                                    <input type="text" id="art_start_date" name="art_start_date" class="form-control" placeholder="Select date">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ===== Group: Risk assessment ===== -->
                <div class="anc-grp">
                    <div class="anc-grp-h">Risk assessment</div>
                    <div class="anc-grid">
                        <div class="anc-f">
                            <label class="form-label">Is Risky</label>
                            <select class="form-control" name="is_risky" id="is_risky_field" <?php if ($discharged === true) echo 'disabled'; ?>>
                                <option value="">Unknown</option>
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                        <div class="anc-f anc-span-all">
                            <div id="risk-warning" class="alert alert-warning" style="display:none;">
                                <strong><i class="fas fa-exclamation-triangle"></i> This pregnancy is marked as RISKY because:</strong>
                                <ul id="risk-reasons" class="mb-0 mt-2"></ul>
                            </div>
                        </div>
                    </div>
                </div>

                <button class="btn btn-primary mt-2" type="submit">Save General Info</button>
            </form>
        </div>
    </div>

    <!-- Previous History -->
    <div class="card anc-card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center" data-toggle="collapse"
            data-target="#clinical-consideration-collapse" style="cursor: pointer;">
            <span>Clinical Consideration of Pregnant Woman Consultation <i class="fas fa-chevron-down"></i></span>
            <button class="btn btn-sm btn-light anc-refresh"
                onclick="event.stopPropagation(); loadPrevPreg()">Refresh</button>
        </div>
        <div class="card-body collapse show" id="clinical-consideration-collapse">
            <div class="table-responsive mb-3">
                <table class="table table-sm table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Premature Delivery</th>
                            <th>Macrosomia</th>
                            <th>Hypertension</th>
                            <th>Previous C/S</th>
                            <th>Multiple Pregnancy</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tbl-prev-preg-body"></tbody>
                </table>
            </div>
            <hr />
            <form id="form-anc-prev-preg">
                <input type="hidden" name="anc_previous_pregnancy_id" value="">
                <input type="hidden" name="consultation_id" value="">
                <div class="anc-grid">
                    <?php
                    $yesno = '<option value="">... Select ...</option><option>Yes</option><option>No</option>';
                    ?>
                    <div class="col-md-6">
                        <label class="form-label">History of premature delivery&nbsp;<font color=red>*</font></label>
                        <select name="premature_delivery" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">History of macrosomia (>=4kg)&nbsp;<font color=red>*</font></label>
                        <select name="macrosomia" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Congenital fetal malformation&nbsp;<font color=red>*</font></label>
                        <select name="congenital_malformation" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select>
                    </div>
                    <!-- Hypertension Disorders -->
                    <div class="col-md-6">
                        <label class="form-label">Hypertension disorders <span style="color:red;">*</span></label>
                        <select name="hypertension_disorders" id="hypertension_disorders" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                            <?= $yesno ?>
                        </select>
                    </div>

                    <!-- Specify Hypertension Disorder (textarea) -->
                    <div class="col-md-6" id="hypertension_disorder_specify_group" style="display:none;">
                        <label class="form-label" id="hypertension_disorder_specify_label">Specify History</label>
                        <textarea name="hypertension_specific" id="hypertension_disorder_specify" class="form-control"
                            rows="2" <?php if ($discharged === true) echo 'disabled'; ?>></textarea>
                    </div>


                    <!-- Previous Cesarean Section -->
                    <div class="col-md-6">
                        <label class="form-label">Previous cesarean section <span style="color:red;">*</span></label>
                        <select name="previous_cs" id="previous_cs" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                            <?= $yesno ?>
                        </select>
                    </div>

                    <!-- Specify Date of Previous C-section -->
                    <div class="col-md-6" id="previous_cs_date_group" style="display:none;">
                        <label class="form-label" id="previous_cs_date_label">Specify Date</label>
                        <input type="date" name="previous_cs_date" id="previous_cs_date" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>

                    <!-- <div class="col-md-6"><label class="form-label">If yes, date</label><input type="date" name="previous_cs_date" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div> -->
                    <div class="col-md-6"><label class="form-label">Multiple pregnancy?&nbsp;<font color=red>*</font>
                        </label><select name="multiple_pregnancy" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select></div>
                    <div class="col-md-6"><label class="form-label">Antepartum/Postpartum bleeding&nbsp;<font color=red>
                                *</font></label><select name="ante_post_bleeding" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select></div>
                    <div class="col-md-6"><label class="form-label">Stillbirth or neonatal death&nbsp;<font color=red>*
                            </font></label><select name="stillbirth_or_neonatal_death" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select></div>

                    <!-- Family Planning Before Pregnancy -->
                    <div class="col-md-6">
                        <label class="form-label">Family planning before this pregnancy? <span
                                style="color:red;">*</span></label>
                        <select name="fp_before_pregnancy" id="fp_before_pregnancy" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                            <?= $yesno ?>
                        </select>
                    </div>

                    <!-- FP Method List -->
                    <div class="col-md-6" id="fp_method_group" style="display:none;">
                        <label class="form-label" id="fp_method_label">Select Family Planning Method</label>
                        <select name="fp_method" id="fp_method" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value="">-- Select Method --</option>
                            <option value="Pills">Pills</option>
                            <option value="Injectable">Injectable</option>
                            <option value="Implant">Implant</option>
                            <option value="IUD">IUD</option>
                            <option value="Condoms">Condoms</option>
                            <option value="Natural Method">Natural Method</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <!-- <div class="col-md-6"><label class="form-label">If yes, method used</label><input type="text" name="fp_method" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div> -->
                    <div class="col-md-6"><label class="form-label">Recurrent pregnancy loss (≥3)&nbsp;<font color=red>*
                            </font></label><select name="recurrent_pregnancy_loss" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select></div>
                    <div class="col-md-6"><label class="form-label">&lt; 2.5 kg at term&nbsp;<font color=red>*</font>
                        </label><select name="lt_25kg_term" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select></div>
                </div>
                <button class="btn btn-primary mt-2" type="submit">Save Clinical Considerations</button>
            </form>
        </div>
    </div>

    <!-- Obstetrical History (list + add) -->
    <div class="card anc-card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center" data-toggle="collapse"
            data-target="#obstetrical-history-collapse" style="cursor: pointer;">
            <span>Obstetrical History (Previous Pregnancies) <i class="fas fa-chevron-down"></i></span>
            <button class="btn btn-sm btn-light anc-refresh"
                onclick="event.stopPropagation(); loadObstHistory()">Refresh</button>
        </div>
        <div class="card-body collapse show" id="obstetrical-history-collapse">
            <div class="table-responsive">
                <table class="table table-sm table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Pregnancy #</th>
                            <th>Gest Age at Birth</th>
                            <th>Outcome</th>
                            <th>Weight (kg)</th>
                            <th>Fetuses</th>
                            <th>Child Alive</th>
                            <th>Delivery Mode</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tbl-obst-body"></tbody>
                </table>
            </div>

            <form id="form-anc-obst" class="mt-3">
                <input type="hidden" name="anc_obstetrical_history_id" value="">
                <input type="hidden" name="consultation_id" value="">
                <div class="anc-grid">
                    <div class="col-md-6"><label class="form-label">Pregnancy Number</label><input type="number"
                            name="pregnancy_number" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required></div>
                    <div class="col-md-6"><label class="form-label">Ante/Post Bleeding</label><select
                            name="ante_post_bleeding" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option></option>
                            <option>Yes</option>
                            <option>No</option>
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Gestational Age at Birth</label>
                        <select name="gest_age_at_birth" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option></option>
                            <option>Preterm</option>
                            <option>Term</option>
                            <option>Post Term</option>
                            <option>Abortion</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Outcome</label>
                        <select name="outcome" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option></option>
                            <option>Stillbirth</option>
                            <option>Alive birth</option>
                            <option>N/A</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Hypertension Disorders</label><select
                            name="hypertension_disorders" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option></option>
                            <option>Yes</option>
                            <option>No</option>
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Birth Weight (kg)</label><input type="number"
                            step="0.01" name="birth_weight_kg" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>></div>
                    <div class="col-md-6"><label class="form-label"># Fetuses</label><input type="number"
                            name="fetuses_count" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>></div>
                    <div class="col-md-6"><label class="form-label">Child Alive Now</label><select
                            name="child_alive_now" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option></option>
                            <option>Yes</option>
                            <option>No</option>
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Delivery Mode</label><select name="delivery_mode"
                            class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option></option>
                            <option>C/S</option>
                            <option>AVD</option>
                            <option>SVD</option>
                            <option>N/A</option>
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Child Death Time (months)</label><input
                            type="number" name="child_death_time_months" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>></div>
                </div>
                <button class="btn btn-primary mt-2" type="submit">Add Obstetrical Record</button>
            </form>
        </div>
    </div>

    <!-- Current pregnancy -->
    <div class="card anc-card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center" data-toggle="collapse"
            data-target="#current-pregnancy-collapse" style="cursor: pointer;">
            <span>Information on Current Pregnancy <i class="fas fa-chevron-down"></i></span>
            <button class="btn btn-sm btn-light anc-refresh"
                onclick="event.stopPropagation(); loadCurrentPreg()">Refresh</button>
        </div>
        <div class="card-body collapse show" id="current-pregnancy-collapse">
            <div class="table-responsive mb-3">
                <table class="table table-sm table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Age Risk</th>
                            <th>Vaginal Bleeding</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tbl-current-preg-body"></tbody>
                </table>
            </div>
            <hr />
            <form id="form-anc-current">
                <input type="hidden" name="anc_current_pregnancy_id" value="">
                <input type="hidden" name="consultation_id" value="">
                <div class="anc-grid">
                    <?php
                    // 7 Oct 2026: $year was never defined, so every woman was pre-marked "Yes". The age comes from the
                    // page ($hz_years, cpn.php) — no pre-selection when it is unknown.
                    $ancYears = isset($hz_years) && $hz_years !== null && $hz_years !== '' ? (int) $hz_years : (isset($year) ? (int) $year : null);
                    $isRisk = $ancYears === null ? null : ($ancYears < 18 || $ancYears > 35);
                    ?>

                    <div class="col-md-6">
                        <label class="form-label">Age &lt;18 or &gt;35 at first pregnancy</label>
                        <select name="age_risk" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value="">-- Select --</option>
                            <option value="Yes" <?= $isRisk === true ? 'selected' : '' ?>>Yes</option>
                            <option value="No" <?= $isRisk === false ? 'selected' : '' ?>>No</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Vaginal bleeding?</label>
                        <select name="vaginal_bleeding" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option></option>
                            <option>Yes</option>
                            <option>No</option>
                        </select>
                    </div>
                </div>
                <button class="btn btn-primary mt-2" type="submit">Save Current Pregnancy Info</button>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>


<script>window.ANC_CTX = Object.assign(window.ANC_CTX || {}, { practitionerName: <?= json_encode((string) ($_SESSION['name'] ?? ''), JSON_UNESCAPED_UNICODE) ?> });</script>
<script src="../anc/assets/js/sections/consultation.js?v=1"></script>


</script>

