<?php require_once __DIR__ . '/_common.php'; ?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>
<?php
// Get patient ID
$patient_id = $_GET['client_id'] ?? 0;

// Query to fetch vitals
$query = "
    SELECT vital_id, value
    FROM vital_sign
    WHERE patient_id = :pid
      AND date = CURDATE()
      AND service = 2
";

$stmt = $pdo->prepare($query);
$stmt->execute([':pid' => $patient_id]);
$vitals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize values
$bmi = $temperature = $muac = $height = $weight = $systolic = $diastolic = "";

// Map vital IDs → values
foreach ($vitals as $row) {
    switch ($row['vital_id']) {

        case 1: // BMI
            $bmi = $row['value'];
            break;

        case 29: // Temperature 
            $temperature = $row['value'];
            break;

        case 27: // MUAC
            $muac = $row['value'];
            break;

        case 2: // Height (cm)
            $height = $row['value'];
            break;

        case 3: // Weight (kg)
            $weight = $row['value'];
            break;

        case 11: // Diastolic BP
            $diastolic = $row['value'];
            break;

        case 12: // Systolic BP
            $systolic = $row['value'];
            break;
    }
}

// Construct BP display e.g. "120/80"
$bp_display = ($systolic && $diastolic) ? "$systolic/$diastolic" : "";
?>


<div class="anc-guard-container"></div>

<div class="card anc-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>ANC Follow-up</span>
        <button class="btn btn-sm btn-light anc-refresh" onclick="loadFollowups()">Refresh</button>
    </div>
    <div class="card-body two-col">

        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Visit Type</th>
                        <th>Visit</th>
                        <th>Date</th>
                        <th>Rendezvous</th>
                        <th>Risky</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-followups"></tbody>
            </table>
        </div>

        <div class="mt-2 d-flex gap-2">
            <button class="btn btn-outline-primary" type="button" onclick="showFollowupPackage()">Add New Follow-up
                Package</button>
        </div>

        <form id="form-followup-package" class="mt-3" style="display:none;">
            <input type="hidden" name="consultation_id" value="">
            <input type="hidden" name="patient_id" value="<?= (int)$patient_id ?>">
            <!-- Hidden PKs for edit mode -->
            <input type="hidden" name="anc_followup_id">
            <input type="hidden" name="anc_ultrasound_id">
            <input type="hidden" name="anc_vitals_id">
            <input type="hidden" name="anc_lab_panel_id">
            <input type="hidden" name="anc_prevention_education_id">
            <div class="form-section-title">Follow-up</div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Visit Type&nbsp;<font color=red>*</font></label>
                    <select name="visit_type" id="visit_type" class="form-control" required>
                        <option value="">-- Select Visit Type --</option>
                        <option>Routine ANC Checkup (Standard)</option>
                        <option>Visit Due to Health Concern (Non-standard)</option>
                        <option>Continuing Care Visit (Non-standard)</option>
                    </select>
                </div>

                <div class="col-md-6" id="visit_div" style="display:none;">
                    <label class="form-label">Visit&nbsp;<font color=red>*</font></label>
                    <select name="visit_label" id="visit_label" class="form-control">
                        <option value="">-- Select Visit --</option>
                        <option value="">-- Select Visit --</option>
                        <option value="12">First Visit</option>
                        <option value="20">Second Visit</option>
                        <option value="26">Third Visit</option>
                        <option value="30">Fourth Visit</option>
                        <option value="34">Fifth Visit</option>
                        <option value="36">Sixth Visit</option>
                        <option value="38">Seventh Visit</option>
                        <option value="40">Eighth Visit</option>
                    </select>
                </div>

                <div class="col-md-6" id="health_concern_div" style="display:none;">
                    <label class="form-label">If Health Concern, details</label>
                    <textarea name="health_concern_details" id="health_concern_details" class="form-control"></textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Follow-up Date&nbsp;<font color="red">*</font></label>
                    <input type="date" name="followup_date" id="followup_date" class="form-control" required
                        value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-6"><label class="form-label">Rendezvous&nbsp;<font color=red>*</font></label><input
                        type="datetime-local" name="rendezvous" id="rendezvous" class="form-control" required></div>
                <!-- <div class="col-md-6"><label class="form-label">Practitioner</label><input name="practitioner" class="form-control"></div> -->
                <div class="col-md-6">
                    <label class="form-label">Practitioner Name</label>
                    <!-- <input name="practitioner_name" class="form-control"> -->
                    <input type="text" class="form-control" name="practitioner_name" value="<?= $_SESSION['name'] ?>"
                        readonly>
                </div>
                <div class="col-md-6"><label class="form-label">Consultation Type</label><input name="consultation_type"
                        class="form-control"></div>
                <div class="col-md-6">
                    <label class="form-label">Is pregnancy risky?&nbsp;<font color=red>*</font></label>
                    <select name="is_risky" class="form-control">
                        <option value="">-- Select --</option>
                        <option>Yes</option>
                        <option>No</option>
                    </select>
                </div>
            </div>

            <div class="form-section-title mt-3">Ultrasound</div>
            <!-- <div class="row">
        <div class="col-md-6"><label class="form-label">LMP</label><input type="date" name="us_lmp" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">EDD</label><input type="date" name="us_edd" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Pregnancy Week(s)</label><input name="us_pregnancy_weeks" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Ultrasound</label><select name="us_ultrasound" class="form-control"><option value="">-- Select --</option><option>Yes</option><option>No</option></select></div>
        <div class="col-md-12"><label class="form-label">Ultrasound Results</label><textarea name="us_ultrasound_results" class="form-control" rows="3"></textarea></div>
      </div> -->
            <div class="row">
                <!-- LMP Date -->
                <div class="col-md-6">
                    <label class="form-label">LMP Date</label>
                    <input type="date" name="us_lmp" id="lmp" class="form-control" required>
                </div>

                <!-- Pregnancy Weeks -->
                <div class="col-md-6">
                    <label class="form-label">Pregnancy Week(s)</label>
                    <input type="number" name="us_pregnancy_weeks_day" id="pregnancy_weeks_day" class="form-control"
                        readonly>
                </div>

                <!-- EDD Date -->
                <div class="col-md-6">
                    <label class="form-label">EDD Date</label>
                    <input type="date" name="us_edd" id="edd" class="form-control" readonly>
                </div>

                <!-- Ultrasound -->
                <div class="col-md-6">
                    <label class="form-label">Ultrasound</label>
                    <select name="us_ultrasound" id="ultrasound" class="form-control" required>
                        <option value="">Select</option>
                        <option value="Yes">Yes</option>
                        <option value="No">No</option>
                    </select>
                </div>
            </div>

            <!-- Ultrasound Details Section (hidden by default) -->
            <div id="ultrasound-section" style="display: none;">
                <div class="row mt-3">
                    <div class="col-md-12">
                        <label class="form-label">Ultrasound Results</label>
                        <textarea name="us_ultrasound_results" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Pregnancy location</label>
                        <select name="us_preg_location" class="form-control">
                            <option value=""> --- Select </option>
                            <option>Intrauterine</option>
                            <option>Ectopic</option>
                            <option>Not Visualized</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Fetal heart activity</label>
                        <select name="us_fhr_present" id="fhr_present" class="form-control">
                            <option value="">Select</option>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <!-- FHR Value (hidden by default) -->
                    <div class="col-md-12" id="fhr-value-section" style="display: none;">
                        <label class="form-label">If Yes, specify FHR</label>
                        <input name="us_fhr_value" class="form-control" placeholder="e.g., 140 bpm">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Number of fetuses</label>
                        <input type="number" name="us_fetuses_count" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Fetal presentation</label>
                        <select name="us_fetal_presentation" class="form-control">
                            <option value=""> --- Select </option>
                            <option>Cephalic</option>
                            <option>Breech</option>
                            <option>Transverse</option>
                            <option>Oblique</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Placental location</label>
                        <select name="us_placental_location" class="form-control">
                            <option value=""> --- Select </option>
                            <option>Fundal</option>
                            <option>Anterior</option>
                            <option>Posterior</option>
                            <option>Low-lying</option>
                            <option>Placenta previa</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Estimated Fetal Weight</label>
                        <input name="us_estimated_fetal_weight" class="form-control" placeholder="e.g., 2800 g">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Crown rump length</label>
                        <input name="us_crown_rump_length" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Amniotic fluid Index (cm)</label>
                        <input type="number" step="0.1" name="us_afi_cm" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Estimated Gestational age</label>
                        <input name="us_est_gest_age" class="form-control" placeholder="e.g., 32w + 4d">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ultrasound Due date (EDD)</label>
                        <input type="date" name="us_ultrasound_edd" class="form-control">
                    </div>
                </div>
            </div>
            <div class="form-section-title mt-3">Vitals</div>
            <div class="row">
                <div class="col-md-4">
                    <label class="form-label">Temperature&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_temperature" value="<?= $temperature ?>"
                        class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Height (cm)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_height_cm" id="height_cm" value="<?= $height ?>"
                        class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Weight (kg)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_weight_kg" id="weight_kg" value="<?= $weight ?>"
                        class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">BMI&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_anc_bmi" id="anc_bmi" value="<?= $bmi ?>"
                        class="form-control" readonly required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">BMI Status</label>
                    <input name="vt_bmi_status" id="bmi_status" class="form-control" readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">MUAC (cm)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_muac_cm" value="<?= $muac ?>" class="form-control"
                        required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Respiratory Rate&nbsp;<font color=red>*</font></label>
                    <input type="number" name="vt_rr" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Heart Rate&nbsp;<font color=red>*</font></label>
                    <input type="number" name="vt_hr" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Blood Pressure (mm Hg)&nbsp;<font color=red>*</font></label>
                    <input name="vt_bp" id="bp" value="<?= $bp_display ?>" class="form-control" required
                        placeholder="120/80">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Blood Pressure Status</label>
                    <input name="vt_bp_status" id="bp_status" class="form-control" readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fundal Height (cm)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_fundal_height_cm" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fetal Presentation&nbsp;<font color=red>*</font></label>
                    <select name="vt_fetal_presentation" class="form-control">
                        <option></option>
                        <option>Cephalic</option>
                        <option>Breech</option>
                        <option>Transverse</option>
                        <option>Oblique</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fetal heart beat (b/min)&nbsp;<font color=red>*</font></label>
                    <input type="number" name="vt_fetal_heartbeat_bpm" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fetal movement&nbsp;<font color=red>*</font></label>
                    <input name="vt_fetal_movement" class="form-control" required>
                </div>
            </div>

            <div class="form-section-title mt-3">Lab Panel</div>
            <div class="row">
                <?php
                $cols = [
                    'glucosuria',
                    'albuminuria',
                    'hiv_mother',
                    'rpr_mother',
                    'hepatitis_b',
                    'rbc',
                    'ecbu',
                    'gs_rhesus',
                    'hemoglobin',
                    'malaria',
                    'hiv_father',
                    'rpr_father',
                    'hepatitis_c',
                    'wbc',
                    'glycemia',
                    'platelets'
                ];
                foreach ($cols as $c) {
                    echo '<div class="col-md-6"><label class="form-label">' . ucwords(str_replace('_', ' ', $c)) . '</label><input name="lp_' . $c . '" class="form-control"></div>';
                }
                ?>
                <div class="col-md-12"><label class="form-label">Additional Information</label><textarea
                        name="lp_additional_info" class="form-control"></textarea></div>
            </div>

            <div class="form-section-title mt-3">Preventive Measures & Health Education</div>
            <div class="row">
                <?php
                $yn_fields = ['iron_folic', 'mebendazole', 'uti_treatment', 'mms', 'calcium', 'mosquito_net'];
                foreach ($yn_fields as $f) {
                    echo '<div class="col-md-4"><label class="form-label">' . ucwords(str_replace('_', ' ', $f)) . '</label><select name="pe_' . $f . '" class="form-control"><option value="">-- Select --</option><option>No</option><option>Yes</option></select></div>';
                }
                ?>
                <div class="col-md-4"><label class="form-label">Visit Completed</label><select name="pe_visit_completed"
                        class="form-control">
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select></div>
            </div>
            <div class="form-section-title">Health Education (check all that apply)</div>
            <div class="row mx-2">
                <?php
                $edus = [
                    'edu_family_planning' => 'Family planning',
                    'edu_ppfp' => 'Post partum family planning',
                    'edu_malaria_prevention' => 'Malaria Prevention',
                    'edu_hiv_prevention' => 'HIV Prevention',
                    'edu_nutrition' => 'Nutrition',
                    'edu_birth_preparedness' => 'Birth Preparedness',
                    'edu_anc_calendar' => 'ANC Calendar',
                    'edu_preg_complications' => 'Pregnancy complications',
                    'edu_danger_signs' => 'Danger signs',
                    'edu_mental_health' => 'Mental health',
                    'edu_avoid_violence' => 'Avoid domestic violence',
                    'edu_avoid_tobacco_alcohol_meds' => 'Avoid tobacco, alcohol & non-prescribed meds',
                    'edu_caffeine' => 'Caffeine prevention',
                    'edu_hygiene' => 'Hygiene'
                ];
                foreach ($edus as $k => $label) {
                    echo '<div class="col-md-6 form-check"><input class="form-check-input" type="checkbox" name="' . $k . '" id="' . $k . '"><label class="form-check-label" for="' . $k . '">' . $label . '</label></div>';
                }
                ?>
                <div class="col-md-6 form-check"><input class="form-check-input" type="checkbox"
                        name="vital_signs_fetched" id="vital_signs_fetched"><label class="form-check-label"
                        for="vital_signs_fetched">Vital Signs Fetched</label></div>
            </div>
            <div class="alert alert-info mt-3">
                <strong>Context:</strong> Patient ID = <span id="pkg-pid"></span>, Active Consultation ID = <span
                    id="pkg-cid"></span>
            </div>

            <div class="mt-3 d-flex gap-2">
                <button class="btn btn-primary mx-2" type="submit">Save All</button>
                <button class="btn btn-outline-secondary" type="button" onclick="hideFollowupPackage()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Antenatal Consultation / Ultrasound -->
<div class="card anc-card mt-3" style="display:none;">
    <div class="card-header">Antenatal Consultation (Ultrasound)</div>
    <div class="card-body two-col">
        <form id="form-ultrasound">
            <input type="hidden" name="consultation_id">

            <div class="row">
                <!-- LMP Date -->
                <div class="col-md-6">
                    <label class="form-label">LMP Date</label>
                    <input type="date" name="lmp" id="lmp" class="form-control" required>
                </div>

                <!-- Pregnancy Weeks -->
                <div class="col-md-6">
                    <label class="form-label">Pregnancy Week(s)</label>
                    <input type="number" name="pregnancy_weeks_day" id="pregnancy_weeks_day" class="form-control"
                        readonly>
                </div>

                <!-- EDD Date -->
                <div class="col-md-6">
                    <label class="form-label">EDD Date</label>
                    <input type="date" name="edd" id="edd" class="form-control" readonly>
                </div>

                <!-- Ultrasound -->
                <div class="col-md-6">
                    <label class="form-label">Ultrasound</label>
                    <select name="ultrasound" id="ultrasound" class="form-control" required>
                        <option value="">Select</option>
                        <option value="Yes">Yes</option>
                        <option value="No">No</option>
                    </select>
                </div>
            </div>

            <!-- Ultrasound Details Section (hidden by default) -->
            <div id="ultrasound-section" style="display: none;">
                <div class="row mt-3">
                    <div class="col-md-12">
                        <label class="form-label">Ultrasound Results</label>
                        <textarea name="ultrasound_results" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Pregnancy location</label>
                        <select name="preg_location" class="form-control">
                            <option value=""> --- Select </option>
                            <option>Intrauterine</option>
                            <option>Ectopic</option>
                            <option>Not Visualized</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Fetal heart activity</label>
                        <select name="fhr_present" id="fhr_present" class="form-control">
                            <option value="">Select</option>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <!-- FHR Value (hidden by default) -->
                    <div class="col-md-12" id="fhr-value-section" style="display: none;">
                        <label class="form-label">If Yes, specify FHR</label>
                        <input name="fhr_value" class="form-control" placeholder="e.g., 140 bpm">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Number of fetuses</label>
                        <input type="number" name="fetuses_count" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Fetal presentation</label>
                        <select name="fetal_presentation" class="form-control">
                            <option value=""> --- Select </option>
                            <option>Cephalic</option>
                            <option>Breech</option>
                            <option>Transverse</option>
                            <option>Oblique</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Placental location</label>
                        <select name="placental_location" class="form-control">
                            <option value=""> --- Select </option>
                            <option>Fundal</option>
                            <option>Anterior</option>
                            <option>Posterior</option>
                            <option>Low-lying</option>
                            <option>Placenta previa</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Estimated Fetal Weight</label>
                        <input name="estimated_fetal_weight" class="form-control" placeholder="e.g., 2800 g">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Crown rump length</label>
                        <input name="crown_rump_length" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Amniotic fluid Index (cm)</label>
                        <input type="number" step="0.1" name="afi_cm" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Estimated Gestational age</label>
                        <input name="est_gest_age" class="form-control" placeholder="e.g., 32w + 4d">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ultrasound Due date (EDD)</label>
                        <input type="date" name="ultrasound_edd" class="form-control">
                    </div>
                </div>
            </div>

            <button class="btn btn-primary mt-3" type="submit">Save Ultrasound</button>
        </form>
    </div>
</div>

<!-- Vitals -->
<div class="card anc-card mt-3" style="display:none;">
    <div class="card-header">Vital signs</div>
    <div class="card-body two-col">
        <form id="form-vitals">
            <input type="hidden" name="consultation_id">

            <div class="row">
                <div class="col-md-4">
                    <label class="form-label">Temperature&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="temperature" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Height (cm)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="height_cm" id="height_cm" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Weight (kg)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="weight_kg" id="weight_kg" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">BMI&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="bmi" id="bmi" class="form-control" readonly required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">BMI Status</label>
                    <input name="bmi_status" id="bmi_status" class="form-control" readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">MUAC (cm)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="muac_cm" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Respiratory Rate&nbsp;<font color=red>*</font></label>
                    <input type="number" name="rr" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Heart Rate&nbsp;<font color=red>*</font></label>
                    <input type="number" name="hr" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Blood Pressure (mm Hg)&nbsp;<font color=red>*</font></label>
                    <input name="bp" id="bp" class="form-control" required placeholder="120/80">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Blood Pressure Status</label>
                    <input name="bp_status" id="bp_status" class="form-control" readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fundal Height (cm)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="fundal_height_cm" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fetal Presentation&nbsp;<font color=red>*</font></label>
                    <select name="fetal_presentation" class="form-control">
                        <option></option>
                        <option>Cephalic</option>
                        <option>Breech</option>
                        <option>Transverse</option>
                        <option>Oblique</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fetal heart beat (b/min)&nbsp;<font color=red>*</font></label>
                    <input type="number" name="fetal_heartbeat_bpm" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fetal movement&nbsp;<font color=red>*</font></label>
                    <input name="fetal_movement" class="form-control" required>
                </div>
            </div>

            <button class="btn btn-primary mt-2" type="submit">Save Vitals</button>
        </form>
    </div>
</div>

<!-- Lab panel -->
<div class="card anc-card mt-3" style="display:none;">
    <div class="card-header">Laboratory Exam (Panel)</div>
    <div class="card-body two-col">
        <form id="form-lab-panel">
            <input type="hidden" name="consultation_id">
            <div class="row">
                <?php
                $cols = [
                    'glucosuria',
                    'albuminuria',
                    'hiv_mother',
                    'rpr_mother',
                    'hepatitis_b',
                    'rbc',
                    'ecbu',
                    'gs_rhesus',
                    'hemoglobin',
                    'malaria',
                    'hiv_father',
                    'rpr_father',
                    'hepatitis_c',
                    'wbc',
                    'glycemia',
                    'platelets'
                ];
                foreach ($cols as $c) {
                    echo '<div class="col-md-6"><label class="form-label">' . ucwords(str_replace('_', ' ', $c)) . '</label><input name="' . $c . '" class="form-control"></div>';
                }
                ?>
                <div class="col-md-12"><label class="form-label">Additional Information</label><textarea
                        name="additional_info" class="form-control"></textarea></div>
            </div>
            <button class="btn btn-primary mt-2" type="submit">Save Lab Panel</button>
        </form>
    </div>
</div>

<!-- Preventive Measures + Health Education -->
<div class="card anc-card mt-3" style="display:none;">
    <div class="card-header">Preventive Measures & Health Education</div>
    <div class="card-body two-col">
        <form id="form-prevent-edu">
            <input type="hidden" name="consultation_id">
            <div class="row">
                <?php
                $yesno = '<option>No</option><option>Yes</option>';
                $yn_fields = ['iron_folic', 'mebendazole', 'uti_treatment', 'mms', 'calcium', 'mosquito_net'];
                foreach ($yn_fields as $f) {
                    echo '<div class="col-md-4"><label class="form-label">' . ucwords(str_replace('_', ' ', $f)) . '</label><select name="' . $f . '" class="form-control">' . $yesno . '</select></div>';
                }
                ?>
                <div class="col-md-4">
                    <label class="form-label">Visit Completed</label>
                    <select name="visit_completed" class="form-control">
                        <option></option>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
            </div>

            <div class="form-section-title">Health Education (check all that apply)</div>
            <div class="row">
                <?php
                $edus = [
                    'edu_family_planning' => 'Family planning',
                    'edu_ppfp' => 'Post partum family planning',
                    'edu_malaria_prevention' => 'Malaria Prevention',
                    'edu_hiv_prevention' => 'HIV Prevention',
                    'edu_nutrition' => 'Nutrition',
                    'edu_birth_preparedness' => 'Birth Preparedness',
                    'edu_anc_calendar' => 'ANC Calendar',
                    'edu_preg_complications' => 'Pregnancy complications',
                    'edu_danger_signs' => 'Danger signs',
                    'edu_mental_health' => 'Mental health',
                    'edu_avoid_violence' => 'Avoid domestic violence',
                    'edu_avoid_tobacco_alcohol_meds' => 'Avoid tobacco, alcohol & non-prescribed meds',
                    'edu_caffeine' => 'Caffeine prevention',
                    'edu_hygiene' => 'Hygiene'
                ];
                foreach ($edus as $k => $label) {
                    echo '<div class="col-md-6 form-check"><input class="form-check-input" type="checkbox" name="' . $k . '" id="' . $k . '"><label class="form-check-label" for="' . $k . '">' . $label . '</label></div>';
                }
                ?>
                <div class="col-md-6 form-check"><input class="form-check-input" type="checkbox"
                        name="vital_signs_fetched" id="vital_signs_fetched"><label class="form-check-label"
                        for="vital_signs_fetched">Vital Signs Fetched</label></div>
            </div>

            <button class="btn btn-primary mt-2" type="submit">Save Preventive & Education</button>
        </form>
    </div>
</div>
<script>
document.addEventListener("DOMContentLoaded", function() {

    const heightInput = document.getElementById("height_cm");
    const weightInput = document.getElementById("weight_kg");
    const bmiInput = document.getElementById("anc_bmi");
    const bmiStatusInput = document.getElementById("bmi_status");
    const bpInput = document.getElementById("bp");
    const bpStatusInput = document.getElementById("bp_status");

    // Calculate BMI & status
    function calculateBMI() {
        const height = parseFloat(heightInput.value.trim());
        const weight = parseFloat(weightInput.value.trim());

        if (!isNaN(height) && height > 0 && !isNaN(weight) && weight > 0) {
            const bmi = weight / Math.pow(height / 100, 2);
            bmiInput.value = bmi.toFixed(1);

            let status = "";
            if (bmi < 18.5) status = "Underweight";
            else if (bmi < 25) status = "Normal";
            else if (bmi < 30) status = "Overweight";
            else status = "Obese";

            bmiStatusInput.value = status;

            // **Log to console**
            console.log(
                `BMI Calculation -> Height: ${height}, Weight: ${weight}, BMI: ${bmi.toFixed(1)}, Status: ${status}`
            );
        } else {
            bmiInput.value = "";
            bmiStatusInput.value = "";
            console.log("BMI Calculation -> Missing or invalid values.");
        }
    }

    // Calculate BP & status
    function calculateBPStatus() {
        const bp = bpInput.value.trim();

        if (bp.includes("/")) {
            const [systolic, diastolic] = bp.split("/").map(v => parseInt(v.trim()));

            if (!isNaN(systolic) && !isNaN(diastolic)) {
                let status = "";
                if (systolic < 90 || diastolic < 60) status = "Low Blood Pressure";
                else if (systolic < 120 && diastolic < 80) status = "Normal";
                else if (systolic < 140 && diastolic < 90) status = "Pre-hypertension";
                else status = "High Blood Pressure";

                bpStatusInput.value = status;

                // **Log to console**
                console.log(
                    `BP Calculation -> Systolic: ${systolic}, Diastolic: ${diastolic}, Status: ${status}`);
            } else {
                bpStatusInput.value = "";
                console.log("BP Calculation -> Invalid systolic/diastolic values.");
            }
        } else {
            bpStatusInput.value = "";
            console.log("BP Calculation -> Missing or invalid format (expected X/Y).");
        }
    }

    // Event listeners for live updates
    [heightInput, weightInput].forEach(input => input.addEventListener("input", calculateBMI));
    bpInput.addEventListener("input", calculateBPStatus);

    // Immediately calculate on page load if values exist
    if (heightInput.value.trim() || weightInput.value.trim()) {
        calculateBMI();
    }

    if (bpInput.value.trim()) {
        calculateBPStatus();
    }

});
</script>

</script>
<script src="../anc/js/followup.js"></script>