<?php
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../../link2.php';
$db = new Database();
$pdo = $db->connect();
$patient_id = get_patient_id();
// session_start();
?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js?v=<?= time() . rand(1000, 9999) ?>"></script>
<link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    .green-input {
        /* background-color: green; */
        border: 2px solid green;
    }
</style>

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
                <div class="row">
                    <?php
                    $yesno = '<option>... Select ...</option><option>Yes</option><option>No</option>';
                    ?>
                    <div class="col-md-6">
                        <label class="form-label">Surgical history or cervical trauma or cerclage&nbsp;<font color=red>*
                            </font></label>
                        <select name="surgical_cervical_trauma" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">History of kidney problems&nbsp;<font color=red>*
                            </font></label><select name="kidney_history" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select></div>
                    <!-- Taking Medicines -->
                    <div class="col-md-6">
                        <label class="form-label">Is she currently taking medicines? <span
                                style="color:red;">*</span></label>
                        <select name="taking_medicines" id="taking_medicines" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                            <?= $yesno ?>
                        </select>
                    </div>
                    <!-- History of Diabetes -->
                    <div class="col-md-6">
                        <label class="form-label">History of Diabetes <span style="color:red;">*</span></label>
                        <select name="diabetes_history" id="diabetes_history" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                            <?= $yesno ?>
                        </select>
                    </div>
                    <!-- Specify Medicines (hidden by default) -->
                    <div class="col-md-6 dependent-group" id="specify_medicines_group" style="display:none;">
                        <label class="form-label" id="specify_medicines_label">Specify Medicines</label>
                        <input type="text" name="specify_medicines" id="specify_medicines"
                            class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>

                    <!-- Currently on medication for diabetes -->
                    <div class="col-md-6 dependent-group" id="diabetes_med_group" style="display:none;">
                        <label class="form-label">Are you currently on medication for diabetes?</label>
                        <select name="diabetes_medication" id="diabetes_medication" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <?= $yesno ?>
                        </select>
                    </div>

                    <div class="col-md-6"><label class="form-label">Lung disease history&nbsp;<font color=red>*</font>
                        </label><select name="lung_disease_history" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select></div>
                    <!-- Specify diabetes medication -->
                    <div class="col-md-6 dependent-group" id="diabetes_specify_group" style="display:none;">
                        <label class="form-label" id="diabetes_specify_label">Please specify diabetes medication</label>
                        <input type="text" name="diabetes_medication_specify" id="diabetes_medication_specify"
                            class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>

                    <!-- Hypertension -->
                    <div class="col-md-6">
                        <label class="form-label">History/current hypertension? <span
                                style="color:red;">*</span></label>
                        <select name="hypertension_history" id="hypertension_history" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                            <?= $yesno ?>
                        </select>
                    </div>
                    <!-- Any medical allergies -->
                    <div class="col-md-6">
                        <label class="form-label">Any medical allergies <span style="color:red;">*</span></label>
                        <select name="medical_allergies" id="medical_allergies" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                            <?= $yesno ?>
                        </select>
                    </div>

                    <!-- On medication for hypertension -->
                    <div class="col-md-6 dependent-group" id="hypertension_med_group" style="display:none;">
                        <label class="form-label">Are you currently on medication for hypertension? <span
                                style="color:red;">*</span></label>
                        <select name="hypertension_medication" id="hypertension_medication" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <?= $yesno ?>
                        </select>
                    </div>


                    <!-- Specify allergies -->
                    <div class="col-md-6 dependent-group" id="allergies_specify_group" style="display:none;">
                        <label class="form-label" id="allergies_specify_label">Specify allergies</label>
                        <input type="text" name="allergy_spec" id="allergies_specify" class="form-control green-input
                     " <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>
                    <!-- Specify hypertension medication -->
                    <div class="col-md-6 dependent-group" id="hypertension_specify_group" style="display:none;">
                        <label class="form-label" id="hypertension_specify_label">Specify medication of
                            hypertension</label>
                        <input type="text" name="hypertension_medication_specify" id="hypertension_medication_specify"
                            class="form-control green-input " <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>
                    <div class="col-md-6"><label class="form-label">Does she take alcohol?&nbsp;<font color=red>*</font>
                        </label><select name="alcohol_use" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select></div>

                    <div class="col-md-6"><label class="form-label">Mental illness&nbsp;<font color=red>*</font>
                        </label><select name="mental_illness" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select></div>

                    <div class="col-md-6"><label class="form-label">Does she take tobacco?&nbsp;<font color=red>*</font>
                        </label><select name="tobacco_use" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required><?= $yesno ?></select></div>
                    <div class="col-md-6">
                        <label class="form-label">HIV Test&nbsp;<font color=red>*</font></label>
                        <select name="hiv_test" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>
                            required>
                            <option value="">-- Select --</option>
                            <option>Negative</option>
                            <option>Positive</option>
                            <option>Unknown</option>
                        </select>
                    </div>
                    <!-- dependency of hiv positive -->
                    <div id="hivPositiveSection" style="display:none;">

                        <div class="row mt-3">

                            <!-- Known or New -->
                            <div class="col-md-6">
                                <label class="form-label">HIV Status Type</label>
                                <select name="hiv_status_type" id="hivStatusType" class="form-control">
                                    <option value="">-- Select --</option>
                                    <option value="known">Known HIV Positive</option>
                                    <option value="new">Newly Diagnosed</option>
                                </select>
                            </div>

                            <!-- On ART -->
                            <div class="col-md-6">
                                <label class="form-label">On ART (Treatment)?</label>
                                <select name="on_art" id="onArt" class="form-control">
                                    <option value="">-- Select --</option>
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>

                        </div>

                        <!-- ART Start Date -->
                        <div class="row mt-3" id="artDateSection" style="display:none;">
                            <div class="col-md-6">
                                <label class="form-label">ART Start Date</label>
                                <input type="text" id="art_start_date" name="art_start_date" class="form-control"
                                    placeholder="Select date">
                            </div>
                        </div>

                    </div>
                    <!-- Heart Disease -->
                    <div class="col-md-6">
                        <label class="form-label">History of heart disease <span style="color:red;">*</span></label>
                        <select name="heart_disease_history" id="heart_disease_history" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                            <?= $yesno ?>
                        </select>
                    </div>
                    <!-- Select heart disease types -->
                    <div class="col-md-6" id="heart_disease_type_group" style="display:block;">
                        <label class="form-label">Select all that apply <span style="color:red;">*</span></label>
                        <select name="heart_disease_type[]" id="heart_disease_type" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> multiple>
                            <option value="">-- Select --</option>
                            <option value="Heart Disease 1">Heart Disease 1</option>
                            <option value="Heart Disease 2">Heart Disease 2</option>
                            <option value="Heart Disease 3">Heart Disease 3</option>
                            <option value="Congenital Heart Defect">Congenital Heart Defect</option>
                            <option value="Rheumatic Heart Disease">Rheumatic Heart Disease</option>
                        </select>

                        <!-- Container for selected tags -->
                        <div id="selected_tags" class="d-flex flex-wrap mt-2"></div>

                        <!-- Hidden input to submit all selected values -->
                        <input type="hidden" name="heart_disease_type[]" id="heart_disease_hidden">
                    </div>

                    <!-- Specify heart disease medication -->
                    <div class="col-md-6 dependent-group" id="heart_disease_med_group" style="display:none;">
                        <label class="form-label" id="heart_disease_med_label">Please specify heart disease
                            medication</label>
                        <input type="text" name="heart_disease_med_specify" id="heart_disease_med_specify"
                            class="form-control green-input" <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">TORCH Screening</label>
                        <select name="torch_screening" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value="">-- Select --</option>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>

                        </select>
                    </div>

                    <div class="col-md-6"><label class="form-label">STI Screening&nbsp;<font color=red>*</font></label>
                        <select name="sti_screening" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?> required>
                            <option value="">-- Select --</option>
                            <option>Negative</option>
                            <option>Positive</option>
                            <option>Not Done</option>
                            <option>Not Applicable</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Is Risky</label>
                        <select class="form-control" name="is_risky" id="is_risky_field"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value="">Unknown</option>
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <div id="risk-warning" class="alert alert-warning" style="display:none;">
                            <strong><i class="fas fa-exclamation-triangle"></i> This pregnancy is marked as RISKY
                                because:</strong>
                            <ul id="risk-reasons" class="mb-0 mt-2"></ul>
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
                <div class="row">
                    <?php
                    $yesno = '<option>... Select ...</option><option>Yes</option><option>No</option>';
                    ?>
                    <div class="col-md-6">
                        <label class="form-label">History of premature delivery&nbsp;<font color=red>*</font></label>
                        <select name="premature_delivery" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?><?= $yesno ?></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">History of macrosomia (>=4kg)&nbsp;<font color=red>*</font></label>
                        <select name="macrosomia" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?><?= $yesno ?></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Congenital fetal malformation&nbsp;<font color=red>*</font></label>
                        <select name="congenital_malformation" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?><?= $yesno ?></select>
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
                            <?php if ($discharged === true) echo 'disabled'; ?><?= $yesno ?></select></div>
                    <div class="col-md-6"><label class="form-label">Antepartum/Postpartum bleeding&nbsp;<font color=red>
                                *</font></label><select name="ante_post_bleeding" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?><?= $yesno ?></select></div>
                    <div class="col-md-6"><label class="form-label">Stillbirth or neonatal death&nbsp;<font color=red>*
                            </font></label><select name="stillbirth_or_neonatal_death" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?><?= $yesno ?></select></div>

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
                            <?php if ($discharged === true) echo 'disabled'; ?><?= $yesno ?></select></div>
                    <div class="col-md-6"><label class="form-label">&lt; 2.5 kg at term&nbsp;<font color=red>*</font>
                        </label><select name="lt_25kg_term" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?><?= $yesno ?></select></div>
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
                <div class="row">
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
                <div class="row">
                    <?php
                    $isRisk = ($year < 18 || $year > 35);
                    ?>

                    <div class="col-md-6">
                        <label class="form-label">Age &lt;18 or &gt;35 at first pregnancy</label>
                        <select name="age_risk" class="form-control"
                            <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value="">-- Select --</option>
                            <option value="Yes" <?= $isRisk ? 'selected' : '' ?>>Yes</option>
                            <option value="No" <?= !$isRisk ? 'selected' : '' ?>>No</option>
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
<script>
    const takingMedicinesSelect = document.getElementById('taking_medicines');
    const specifyGroup = document.getElementById('specify_medicines_group');
    const specifyInput = document.getElementById('specify_medicines');
    const specifyLabel = document.getElementById('specify_medicines_label');

    const heartSelect = document.getElementById('heart_disease_type');
    const tagContainer = document.getElementById('selected_tags');
    const hiddenInput = document.getElementById('heart_disease_hidden');
    let selectedValues = [];



    // When user selects an option (Heart disease types)
    if (heartSelect) {
        heartSelect.addEventListener('change', () => {
            const value = heartSelect.value;
            if (value && !selectedValues.includes(value)) {
                selectedValues.push(value);
                renderTags();
            }
            heartSelect.value = ""; // reset dropdown
        });
    }

    // Render selected tags visually
    function renderTags() {
        if (!tagContainer || !hiddenInput) return;
        tagContainer.innerHTML = '';
        selectedValues.forEach(val => {
            const tag = document.createElement('div');
            tag.className = 'badge bg-primary me-2 mb-2 d-flex align-items-center';
            tag.style.fontSize = '0.9rem';
            tag.innerHTML = `
      <span>${val}&nbsp;</span>
      <button type="button" class="btn-close btn-close-white btn-sm ms-2" aria-label="Remove">x</button>
    `;
            tag.querySelector('button').addEventListener('click', () => {
                removeTag(val);
            });
            tagContainer.appendChild(tag);
        });

        // Update hidden input with selected values (comma separated)
        hiddenInput.value = selectedValues.join(',');
    }

    // Remove tag
    function removeTag(value) {
        selectedValues = selectedValues.filter(v => v !== value);
        renderTags();
    }

    takingMedicinesSelect.addEventListener('change', function() {
        if (this.value === 'Yes') {
            specifyGroup.style.display = 'block';
            specifyInput.required = true;
            specifyLabel.innerHTML = "Specify Medicines <span style='color:red;'>*</span>";
        } else {
            specifyGroup.style.display = 'none';
            specifyInput.required = false;
            specifyInput.value = '';
            specifyLabel.innerHTML = "Specify Medicines";
        }
    });

    // Form validation function
    function validateForm(formId) {
        const form = document.getElementById(formId);
        const errors = [];

        // Get all required fields
        const requiredFields = form.querySelectorAll('[required]');

        requiredFields.forEach(field => {
            const label = form.querySelector(`label[for="${field.id}"]`) ||
                field.closest('.col-md-6, .col-md-4, .col-md-12')?.querySelector('label');
            const fieldName = label ? label.textContent.replace('*', '').trim() : field.name;

            if (!field.value || field.value.trim() === '' || field.value === '... Select ...') {
                errors.push(fieldName);
                field.classList.add('is-invalid');
            } else {
                field.classList.remove('is-invalid');
            }
        });

        if (errors.length > 0) {
            const errorMsg = `Please fill in the following required fields:\n\n• ${errors.join('\n• ')}`;
            alert(errorMsg);
            return false;
        }

        return true;
    }

    $(function() {
        ancGuardPatientDetails(function() {
            // enable forms
        });

        // Add validation to form submissions
        $('#form-anc-consultation').on('submit', function(e) {
            if (!validateForm('form-anc-consultation')) {
                e.preventDefault();
                return false;
            }
        });

        $('#form-anc-general-info').on('submit', function(e) {
            if (!validateForm('form-anc-general-info')) {
                e.preventDefault();
                return false;
            }
        });

        $('#form-anc-prev-preg').on('submit', function(e) {
            if (!validateForm('form-anc-prev-preg')) {
                e.preventDefault();
                return false;
            }
        });


        // ancBindForm('form-anc-general-info', 'anc_general_info');
        ancBindForm('form-anc-prev-preg', 'anc_previous_pregnancy');
        ancBindForm('form-anc-obst', 'anc_obstetrical_history');
        ancBindForm('form-anc-current', 'anc_current_pregnancy');

        // Direct form submission for general info
        $(document).ready(function() {

            /* ---------------------------
             DEPENDENCY TOGGLING
            ---------------------------- */

            function toggleGroup(show, groupSelector, inputSelector) {
                if (show) {
                    $(groupSelector).show();
                    $(inputSelector).prop('disabled', false);
                } else {
                    $(groupSelector).hide();
                    $(inputSelector).prop('disabled', true).val('');
                }
            }

            $('#taking_medicines').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#specify_medicines_group',
                    '#specify_medicines'
                );
            });

            $('#diabetes_history').on('change', function() {
                const show = $(this).val() === 'Yes';

                toggleGroup(show, '#diabetes_med_group', '#diabetes_medication');

                if (!show) {
                    toggleGroup(false, '#diabetes_specify_group', '#diabetes_medication_specify');
                }
            });


            $('#diabetes_medication').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#diabetes_specify_group',
                    '#diabetes_medication_specify'
                );
            });

            $('#hypertension_history').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#hypertension_med_group',
                    '#hypertension_medication'
                );
            });

            $('#hypertension_medication').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#hypertension_specify_group',
                    '#hypertension_medication_specify'
                );
            });

            $('#medical_allergies').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#allergies_specify_group',
                    '#allergies_specify'
                );
            });

            $('#heart_disease_history').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#heart_disease_med_group',
                    '#heart_disease_med_specify'
                );
            });

            /* ---------------------------
             CUSTOM VALIDATION
            ---------------------------- */

            function showError(msg) {
                alert(msg);
                return false;
            }

            function validateDependentFields() {

                if ($('#taking_medicines').val() === 'Yes' &&
                    !$('#specify_medicines').val().trim()) {
                    return showError('Please specify the medicines.');
                }

                if ($('#diabetes_history').val() === 'Yes') {
                    if (!$('#diabetes_medication').val()) {
                        return showError('Please indicate if you are on diabetes medication.');
                    }

                    if ($('#diabetes_medication').val() === 'Yes' &&
                        !$('#diabetes_medication_specify').val().trim()) {
                        return showError('Please specify diabetes medication.');
                    }
                }

                if ($('#hypertension_history').val() === 'Yes') {
                    if (!$('#hypertension_medication').val()) {
                        return showError('Please indicate if you are on hypertension medication.');
                    }

                    if ($('#hypertension_medication').val() === 'Yes' &&
                        !$('#hypertension_medication_specify').val().trim()) {
                        return showError('Please specify hypertension medication.');
                    }
                }

                if ($('#medical_allergies').val() === 'Yes' &&
                    !$('#allergies_specify').val().trim()) {
                    return showError('Please specify medical allergies.');
                }

                if ($('#heart_disease_history').val() === 'Yes' &&
                    !$('#heart_disease_med_specify').val().trim()) {
                    return showError('Please specify heart disease medication.');
                }

                return true;
            }

            /* ---------------------------
             FORM SUBMIT
            ---------------------------- */

            $('#form-anc-general-info').on('submit', function(e) {
                e.preventDefault();

                // Native validation for non-dependent required fields
                if (!this.checkValidity()) {
                    this.reportValidity();
                    return;
                }

                // Custom dependent validation
                if (!validateDependentFields()) {
                    return;
                }

                const formData = new FormData(this);
                const data = Object.fromEntries(formData.entries());

                data.patient_id = ancGetPatientId();
                data.consultation_id = ancGetConsultationId();

                if (!data.torch_screening || data.torch_screening.trim() === '') {
                    delete data.torch_screening;
                }

                $.ajax({
                        url: '../anc/api/anc_api.php?action=save&resource=anc_general_info',
                        type: 'POST',
                        data: JSON.stringify({
                            data
                        }),
                        contentType: 'application/json',
                        dataType: 'json'
                    })
                    .done(function(resp) {
                        if (resp.status === 'success') {
                            alert('Data saved successfully!');
                            $('#form-anc-general-info')[0].reset();
                            $('.dependent-group').hide()
                                .find('input, select')
                                .prop('disabled', true)
                                .val('');
                            loadGeneralInfo();
                        } else {
                            alert(resp.message || 'Error saving data');
                        }
                    })
                    .fail(function(xhr) {
                        alert(
                            xhr.responseJSON?.message ||
                            xhr.responseText ||
                            'Failed to save data'
                        );
                    });
            });

        });


        // Auto-create consultation on page load
        setTimeout(() => {
            console.log('🔍 Checking for existing consultation for patient:', ancGetPatientId());
            loadConsultations();
        }, 100);
        loadObstHistory();
        loadGeneralInfo();
        loadPrevPreg();
        loadCurrentPreg();

        // Initialize collapse state
        setTimeout(() => {
            $('.collapse.show').each(function() {
                $(this).closest('.card').find('.fa-chevron-down').removeClass('fa-chevron-down')
                    .addClass('fa-chevron-up');
            });
        }, 100);
    });

    function loadConsultations() {
        ancList('anc_consultation', {
            patient_id: ancGetPatientId()
        }, function(err, rows) {
            if (err) {
                alert(err);
                return;
            }

            if (!rows.length) {
                // Auto-create consultation if none exists
                const consultationData = {
                    patient_id: ancGetPatientId(),
                    practitioner_name: '<?= $_SESSION['name'] ?>',
                    catchment_area: 'zone',
                    visit_date: new Date().toISOString().split('T')[0]
                };

                ancSave('anc_consultation', consultationData, function(err, data) {
                    if (err) {
                        console.error('Failed to create consultation:', err);
                        return;
                    }
                    // Set the new consultation as active
                    ancSetConsultationId(data.inserted);
                    $('form input[name=consultation_id]').val(data.inserted);
                    console.log('✅ Auto-created consultation ID:', data.inserted, 'for patient:',
                        ancGetPatientId());
                });
                return;
            }

            // Remove duplicates based on consultation_id
            const uniqueRows = rows.filter((row, index, self) =>
                index === self.findIndex(r => r.anc_consultation_id === row.anc_consultation_id)
            );

            let active = ancGetConsultationId();

            // If no active consultation set, auto-set the first one
            if (!active && uniqueRows.length > 0) {
                active = uniqueRows[0].anc_consultation_id;
                ancSetConsultationId(active);
                console.log('✅ Auto-activated existing consultation ID:', active, 'for patient:',
                    ancGetPatientId());
            }

            // write consultation_id into all subforms
            $('form input[name=consultation_id]').val(active || '');
        });
    }

    function loadObstHistory() {
        const filters = {
            patient_id: ancGetPatientId()
        };
        const cid = ancGetConsultationId();
        if (cid) filters.consultation_id = cid;
        ancList('anc_obstetrical_history', filters, function(err, rows) {
            if (err) {
                alert(err);
                return;
            }
            // Remove duplicates and render with proper indexing
            const uniqueRows = rows.filter((row, index, self) =>
                index === self.findIndex(r => r.anc_obstetrical_history_id === row.anc_obstetrical_history_id)
            );
            const cols = ['pregnancy_number', 'gest_age_at_birth', 'outcome', 'birth_weight_kg', 'fetuses_count',
                'child_alive_now', 'delivery_mode'
            ];
            ancRenderRowsWithIndex($('#tbl-obst-body'), uniqueRows, cols, 'anc_obstetrical_history_id',
                'anc_obstetrical_history', 'form-anc-obst');
        });
    }

    function loadGeneralInfo() {
        const filters = {
            patient_id: ancGetPatientId()
        };
        const cid = ancGetConsultationId();
        if (cid) filters.consultation_id = cid;
        ancList('anc_general_info', filters, function(err, rows) {
            if (err) {
                alert(err);
                return;
            }
            // Remove duplicates and render with proper indexing
            const uniqueRows = rows.filter((row, index, self) =>
                index === self.findIndex(r => r.anc_general_info_id === row.anc_general_info_id)
            );
            // Convert is_risky from 1/0 to Yes/No
            uniqueRows.forEach(row => {
                row.is_risky = row.is_risky == 1 ? 'Yes' : 'No';
            });
            const cols = ['surgical_cervical_trauma', 'kidney_history', 'diabetes_history',
                'hypertension_history',
                'hiv_test', 'is_risky'
            ];
            ancRenderRowsWithIndex($('#tbl-general-info-body'), uniqueRows, cols, 'anc_general_info_id',
                'anc_general_info', 'form-anc-general-info');
        });
    }

    function loadPrevPreg() {
        const filters = {
            patient_id: ancGetPatientId()
        };
        const cid = ancGetConsultationId();
        if (cid) filters.consultation_id = cid;
        ancList('anc_previous_pregnancy', filters, function(err, rows) {
            if (err) {
                alert(err);
                return;
            }
            // Remove duplicates and render with proper indexing
            const uniqueRows = rows.filter((row, index, self) =>
                index === self.findIndex(r => r.anc_previous_pregnancy_id === row
                    .anc_previous_pregnancy_id)
            );
            const cols = ['premature_delivery', 'macrosomia', 'hypertension_disorders', 'previous_cs',
                'multiple_pregnancy'
            ];
            ancRenderRowsWithIndex($('#tbl-prev-preg-body'), uniqueRows, cols,
                'anc_previous_pregnancy_id',
                'anc_previous_pregnancy', 'form-anc-prev-preg');
        });
    }

    function loadCurrentPreg() {
        const filters = {
            patient_id: ancGetPatientId()
        };
        const cid = ancGetConsultationId();
        if (cid) filters.consultation_id = cid;
        ancList('anc_current_pregnancy', filters, function(err, rows) {
            if (err) {
                alert(err);
                return;
            }
            // Remove duplicates and render with proper indexing
            const uniqueRows = rows.filter((row, index, self) =>
                index === self.findIndex(r => r.anc_current_pregnancy_id === row
                    .anc_current_pregnancy_id)
            );
            const cols = ['age_risk', 'vaginal_bleeding'];
            ancRenderRowsWithIndex($('#tbl-current-preg-body'), uniqueRows, cols,
                'anc_current_pregnancy_id',
                'anc_current_pregnancy', 'form-anc-current');
        });
    }

    // Helper function for show/hide logic
    function toggleField(triggerId, targetId, whenValue = 'Yes', required = true, labelId = null, labelText =
        '', inputId =
        null) {
        const trigger = document.getElementById(triggerId);
        const target = document.getElementById(targetId);
        const label = labelId ? document.getElementById(labelId) : null;
        const input = inputId ? document.getElementById(inputId) : null;

        trigger.addEventListener('change', function() {
            if (this.value === whenValue) {
                target.style.display = 'block';
                if (input) input.required = required;
                if (label) label.innerHTML = labelText + ' <span style="color:red;">*</span>';
            } else {
                target.style.display = 'none';
                if (input) {
                    input.required = false;
                    input.value = '';
                }
                if (label) label.innerHTML = labelText;
            }
        });
    }

    // Diabetes logic
    toggleField('diabetes_history', 'diabetes_med_group');
    toggleField('diabetes_medication',
        'diabetes_specify_group', 'Yes', false, 'diabetes_specify_label',
        'Please specify diabetes medication', 'diabetes_medication_specify');

    // Allergies logic
    toggleField('medical_allergies', 'allergies_specify_group', 'Yes', true, 'allergies_specify_label',
        'Specify allergies',
        'allergies_specify');

    // Hypertension logic
    toggleField('hypertension_history', 'hypertension_med_group');
    toggleField('hypertension_medication',
        'hypertension_specify_group', 'Yes', true, 'hypertension_specify_label',
        'Specify medication of hypertension', 'hypertension_medication_specify');

    // Heart disease logic
    toggleField('heart_disease_history', 'heart_disease_type_group');
    toggleField('heart_disease_history',
        'heart_disease_med_group', 'Yes', true, 'heart_disease_med_label',
        'Please specify heart disease medication', 'heart_disease_med_specify');

    // Hypertension disorder: show textarea
    toggleField('hypertension_disorders', 'hypertension_disorder_specify_group', 'Yes', true,
        'hypertension_disorder_specify_label', 'Specify History', 'hypertension_disorder_specify');

    // Previous cesarean section: show date field
    toggleField('previous_cs', 'previous_cs_date_group', 'Yes', true, 'previous_cs_date_label', 'Specify Date',
        'previous_cs_date');

    // Family planning: show FP methods list
    toggleField('fp_before_pregnancy', 'fp_method_group', 'Yes', true, 'fp_method_label',
        'Select Family Planning Method',
        'fp_method');

    // Helper function to render rows with proper indexing (starting from 1)
    function ancRenderRowsWithIndex($tbody, rows, cols, idCol, resource, formId) {
        $tbody.empty();
        if (!rows.length) {
            $tbody.append(`<tr><td colspan="${cols.length + 2}"><em>No records yet.</em></td></tr>`);
            return;
        }
        rows.forEach((row, index) => {
            const cells = [`<td>${index + 1}</td>`]; // Start counting from 1
            cols.forEach(col => {
                cells.push(`<td>${row[col] || ''}</td>`);
            });
            const editBtn =
                `<button class="btn btn-sm btn-outline-primary" data-edit="${row[idCol]}" title="Edit"><i class="fas fa-edit"></i></button>`;
            const viewBtn =
                `<button class="btn btn-sm btn-outline-info" data-view="${row[idCol]}" title="View"><i class="fas fa-eye"></i></button>`;
            const deleteBtn =
                `<button class="btn btn-sm btn-outline-danger" data-del="${row[idCol]}" title="Delete"><i class="fas fa-trash"></i></button>`;
            cells.push(`<td class="text-end">${editBtn} ${viewBtn} ${deleteBtn}</td>`);
            $tbody.append(`<tr>${cells.join('')}</tr>`);
        });

        // Bind event handlers
        $tbody.find('button[data-view]').off('click').on('click', function() {
            const id = parseInt(this.getAttribute('data-view'), 10);
            const record = rows.find(r => r[idCol] == id);
            if (record) {
                console.log('Viewing record:', record);
                showRecordDetails(resource, record);
            }
        });

        $tbody.find('button[data-edit]').off('click').on('click', function() {
            const id = parseInt(this.getAttribute('data-edit'), 10);
            const record = rows.find(r => r[idCol] === id);
            if (record) editRecord(resource, record, formId);
        });

        $tbody.find('button[data-del]').off('click').on('click', function() {
            const id = parseInt(this.getAttribute('data-del'), 10);
            if (confirm('Are you sure you want to delete this record? This action cannot be undone.')) {
                deleteRecord(resource, id);
            }
        });
    }

    // Show record details function
    function showRecordDetails(resource, record) {
        const fieldLabels = {
            'surgical_cervical_trauma': 'Surgical/Cervical Trauma',
            'kidney_history': 'Kidney History',
            'taking_medicines': 'Taking Medicines',
            'specify_medicines': 'Specify Medicines',
            'diabetes_history': 'Diabetes History',
            'diabetes_medication': 'Diabetes Medication',
            'diabetes_medication_specify': 'Diabetes Medication Details',
            'lung_disease_history': 'Lung Disease History',
            'medical_allergies': 'Medical Allergies',
            'allergy_spec': 'Allergy Specification',
            'hypertension_history': 'Hypertension History',
            'hypertension_medication': 'Hypertension Medication',
            'hypertension_medication_specify': 'Hypertension Medication Details',
            'alcohol_use': 'Alcohol Use',
            'mental_illness': 'Mental Illness',
            'tobacco_use': 'Tobacco Use',
            'hiv_test': 'HIV Test',
            'heart_disease_history': 'Heart Disease History',
            'heart_disease_type': 'Heart Disease Type',
            'heart_disease_med_specify': 'Heart Disease Medication',
            'torch_screening': 'TORCH Screening',
            'sti_screening': 'STI Screening',
            'is_risky': 'Is Risky',
            'hiv_status_type': 'HIV Status Type',
            'on_art': 'On ART',
            'art_start_date': 'ART Start Date',
            'premature_delivery': 'Premature Delivery',
            'macrosomia': 'Macrosomia',
            'congenital_malformation': 'Congenital Malformation',
            'hypertension_disorders': 'Hypertension Disorders',
            'hypertension_specific': 'Hypertension Details',
            'previous_cs': 'Previous C/S',
            'previous_cs_date': 'Previous C/S Date',
            'multiple_pregnancy': 'Multiple Pregnancy',
            'ante_post_bleeding': 'Ante/Post Bleeding',
            'stillbirth_or_neonatal_death': 'Stillbirth/Neonatal Death',
            'fp_before_pregnancy': 'Family Planning Before Pregnancy',
            'fp_method': 'Family Planning Method',
            'recurrent_pregnancy_loss': 'Recurrent Pregnancy Loss',
            'lt_25kg_term': '< 2.5kg at Term',
            'pregnancy_number': 'Pregnancy Number',
            'gest_age_at_birth': 'Gestational Age at Birth',
            'outcome': 'Outcome',
            'birth_weight_kg': 'Birth Weight (kg)',
            'fetuses_count': 'Number of Fetuses',
            'child_alive_now': 'Child Alive Now',
            'delivery_mode': 'Delivery Mode',
            'child_death_time_months': 'Child Death Time (months)',
            'age_risk': 'Age Risk',
            'vaginal_bleeding': 'Vaginal Bleeding',
            'created_at': 'Created At',
            'updated_at': 'Updated At'
        };

        // Filter out unwanted fields and numeric keys
        const filteredRecord = {};
        Object.keys(record).forEach(key => {
            // Skip numeric keys, IDs, and system fields
            if (!isNaN(key) ||
                key.includes('_id') ||
                key === 'patient_id' ||
                key === 'consultation_id' ||
                key === 'created_at' ||
                key === 'updated_at') {
                return;
            }
            filteredRecord[key] = record[key];
        });

        let content = '<div class="table-responsive"><table class="table table-sm table-bordered">';

        Object.keys(filteredRecord).forEach(key => {
            const label = fieldLabels[key] || key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
            let value = filteredRecord[key];

            // Format values
            if (value === '1' || value === 1) {
                value = '<span class="badge bg-success">Yes</span>';
            } else if (value === '0' || value === 0) {
                value = '<span class="badge bg-secondary">No</span>';
            } else if (value === null || value === undefined || value === '') {
                value = '';
            } else if (key.includes('date') && value) {
                // Format dates
                value = new Date(value).toLocaleDateString();
            }

            content += `<tr><th style="width: 40%;">${label}</th><td>${value}</td></tr>`;
        });

        content += '</table></div>';

        // Create and show modal
        const modal = $(`
      <div class="modal fade" tabindex="-1">
        <div class="modal-dialog modal-lg">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">View Record Details</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">${content}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
          </div>
        </div>
      </div>
    `);

        modal.modal('show').on('hidden.bs.modal', function() {
            modal.remove();
        });
    }

    // Edit record function
    function editRecord(resource, record, formId) {
        const $form = $('#' + formId);
        if (!$form.length) {
            alert('Form not found: ' + formId);
            return;
        }

        // Populate form fields
        Object.keys(record).forEach(key => {
            const $field = $form.find(`[name="${key}"]`);
            if ($field.length) {
                $field.val(record[key]);
            }
        });

        // Scroll to form
        $form[0].scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

        // Trigger change events for conditional fields
        $form.find('select').trigger('change');
    }

    // Delete record function
    function deleteRecord(resource, id) {
        ancDelete(resource, id, function(err) {
            if (err) {
                alert('Delete failed: ' + err);
                return;
            }
            alert('Record deleted successfully!');
            // Refresh the appropriate table
            switch (resource) {
                case 'anc_general_info':
                    loadGeneralInfo();
                    break;
                case 'anc_previous_pregnancy':
                    loadPrevPreg();
                    break;
                case 'anc_obstetrical_history':
                    loadObstHistory();
                    break;
                case 'anc_current_pregnancy':
                    loadCurrentPreg();
                    break;
                default:
                    $('.anc-refresh').click();
            }
        });
    }

    // Auto-assess risk based on form selections
    function assessRisk() {
        const riskFactors = {
            'surgical_cervical_trauma': 'Surgical history or cervical trauma',
            'kidney_history': 'History of kidney problems',
            'diabetes_history': 'History of Diabetes',
            'lung_disease_history': 'Lung disease history',
            'medical_allergies': 'Medical allergies',
            'hypertension_history': 'History/current hypertension',
            'mental_illness': 'Mental illness',
            'heart_disease_history': 'History of heart disease'
        };

        let isRisky = false;
        const reasons = [];

        Object.keys(riskFactors).forEach(factor => {
            const field = document.querySelector(`[name="${factor}"]`);
            if (field && field.value === 'Yes') {
                isRisky = true;
                reasons.push(riskFactors[factor]);
            }
        });

        // Check HIV test for positive result
        const hivTest = document.querySelector('[name="hiv_test"]');
        if (hivTest && hivTest.value === 'Positive') {
            isRisky = true;
            reasons.push('HIV Test is Positive');
        }

        // Check STI screening for positive result
        const stiScreening = document.querySelector('[name="sti_screening"]');
        if (stiScreening && stiScreening.value === 'Positive') {
            isRisky = true;
            reasons.push('STI Screening is Positive');
        }

        // Update is_risky field
        const isRiskyField = document.querySelector('[name="is_risky"]');
        if (isRiskyField) {
            isRiskyField.value = isRisky ? '1' : '0';
        }

        // Show/hide warning with reasons
        const warningDiv = document.getElementById('risk-warning');
        const reasonsList = document.getElementById('risk-reasons');

        if (isRisky && reasons.length > 0) {
            reasonsList.innerHTML = reasons.map(r => `<li>${r}</li>`).join('');
            warningDiv.style.display = 'block';
        } else {
            warningDiv.style.display = 'none';
        }
    }

    // Add event listeners to all risk factor fields when document is ready
    $(document).ready(function() {
        const riskFields = document.querySelectorAll(
            '[name="surgical_cervical_trauma"], [name="kidney_history"], [name="diabetes_history"], [name="lung_disease_history"], [name="medical_allergies"], [name="hypertension_history"], [name="mental_illness"], [name="heart_disease_history"], [name="hiv_test"], [name="sti_screening"]'
        );

        riskFields.forEach(field => {
            field.addEventListener('change', assessRisk);
        });

        // Fix collapse functionality
        $('.card-header[data-toggle="collapse"]').on('click', function(e) {
            if (e.target.tagName === 'BUTTON') return; // Don't trigger on refresh button

            const target = $(this).data('target');
            const $target = $(target);
            const $icon = $(this).find('i');

            $target.collapse('toggle');

            $target.on('shown.bs.collapse', function() {
                $icon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
            });

            $target.on('hidden.bs.collapse', function() {
                $icon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
            });
        });
    });
</script>
<script>
    document.addEventListener("DOMContentLoaded", function() {

        const hivSelect = document.querySelector('[name="hiv_test"]');
        const hivSection = document.getElementById('hivPositiveSection');
        const onArt = document.getElementById('onArt');
        const artDateSection = document.getElementById('artDateSection');

        // Show/hide HIV section
        hivSelect.addEventListener('change', function() {
            if (this.value === 'Positive') {
                hivSection.style.display = 'block';
            } else {
                hivSection.style.display = 'none';

                // reset values
                document.getElementById('hivStatusType').value = '';
                onArt.value = '';
                artDateSection.style.display = 'none';
            }
        });

        // Show ART date only if ON ART
        onArt.addEventListener('change', function() {
            if (this.value === '1') {
                artDateSection.style.display = 'block';
            } else {
                artDateSection.style.display = 'none';
            }
        });


    });
</script>
<script>
    flatpickr("#art_start_date", {
        dateFormat: "Y-m-d",
        maxDate: "today"
    });
</script>

<style>
    .is-invalid {
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
    }

    .is-invalid:focus {
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
    }

    .validation-error {
        color: #dc3545;
        font-size: 0.875em;
        margin-top: 0.25rem;
    }
</style>

</script>

<style>
    .is-invalid {
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
    }

    .is-invalid:focus {
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
    }

    .validation-error {
        color: #dc3545;
        font-size: 0.875em;
        margin-top: 0.25rem;
    }
</style>