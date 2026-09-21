<?php require_once __DIR__ . '/_common.php'; ?>
<link rel="stylesheet" href="../anc/assets/css/anc.css?v=2">
<script src="../anc/assets/js/anc.js"></script>
<?php
// Get patient ID
$patient_id = $_GET['client_id'] ?? 0;
$date_sql = $_GET['date'] ?? date('Y-m-d');
// Fetch LMP and EDD for this patient for today's visit
$ancSql = "SELECT lmp_date, edd_date 
           FROM anc_patient_details 
           WHERE patient_id = :pid AND visit_date = CURDATE()";
$ancStmt = $pdo->prepare($ancSql);
$ancStmt->execute([':pid' => $patient_id]);
$ancData = $ancStmt->fetch(PDO::FETCH_ASSOC);

$lmp = $ancData['lmp_date'] ?? '';
$edd = $ancData['edd_date'] ?? '';
// 2. Consultation acts for today
$consSql = "SELECT orders.item, acts.act  
              FROM orders
              JOIN acts ON orders.item = acts.act_id
              WHERE orders.client_id = ? 
                AND orders.type = 'consultation'
                AND DATE(orders.date) = ?";
$consStmt = $pdo->prepare($consSql);
$consStmt->execute([$patient_id, $date_sql]);
$cons = $consStmt->fetch(PDO::FETCH_ASSOC);
// Query to fetch vitals
$today = date('Y-m-d');

$query = "
     SELECT vital_id, value
    FROM vital_sign
    WHERE patient_id = :pid
      AND date = :today
      AND service = 2
";
$stmt = $pdo->prepare($query);
$stmt->execute([
    ':pid'   => $patient_id,
    ':today' => $today
]);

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

        case 11: // Systolic BP (host vital id 11 = systolic; was swapped, fixed 13 Sep 2026)
            $systolic = $row['value'];
            break;

        case 12: // Diastolic BP (host vital id 12 = diastolic)
            $diastolic = $row['value'];
            break;
        case 30: // Systolic BP
            $heart_rate = $row['value'];
            break;
    }
}

// Construct BP display e.g. "120/80"
$bp_display = ($systolic && $diastolic) ? "$systolic/$diastolic" : "";

require_once __DIR__ . '/../../app/models/anc/LabResultsModel.php';
// Use date from URL if provided, otherwise fallback

$date_sql = $_GET['date'];
echo ($date_sql);

$service = isset($_GET['service']) ? (int)$_GET['service'] : 2;
$labModel = new LabResultsModel();
$lab_results = $labModel->getLabResults($patient_id, $date_sql);

// Check if partner has rapid test data
$partner_id = $_GET['partner_id'] ?? 0;
$hasPartnerRapidTests = false;
if ($partner_id) {
    $partnerTestSql = "SELECT COUNT(*) as count FROM orders o 
                      JOIN acts a ON o.item = a.act_id 
                      WHERE o.client_id = ? AND a.act_id = 168 AND DATE(o.date) = ?";
    $partnerTestStmt = $pdo->prepare($partnerTestSql);
    $partnerTestStmt->execute([$partner_id, $date_sql]);
    $partnerTestResult = $partnerTestStmt->fetch(PDO::FETCH_ASSOC);
    $hasPartnerRapidTests = $partnerTestResult['count'] > 0;
}

// Check for ultrasound order
$ultrasoundSql = "SELECT orders.item, acts.act FROM orders JOIN acts ON orders.item = acts.act_id WHERE orders.client_id = ? AND orders.type = 'soins'";
$ultrasoundStmt = $pdo->prepare($ultrasoundSql);
$ultrasoundStmt->execute([$patient_id]);
$ultrasoundOrder = $ultrasoundStmt->fetch(PDO::FETCH_ASSOC);
$hasUltrasoundOrder = $ultrasoundOrder && stripos($ultrasoundOrder['act'], 'Obstetric ultrasound by midwife') !== false;

// Check ANC general info for risk status first, then consultation
$riskSql = "SELECT 
    COALESCE(g.is_risky, c.is_risky) as is_risky,
    c.anc_consultation_id,
    g.surgical_cervical_trauma, g.kidney_history, g.diabetes_history, 
    g.lung_disease_history, g.medical_allergies, g.hypertension_history,
    g.mental_illness, g.heart_disease_history, g.hiv_test, g.sti_screening
    FROM anc_consultation c
    LEFT JOIN anc_general_info g ON c.anc_consultation_id = g.consultation_id
    WHERE c.patient_id = ? 
    ORDER BY c.anc_consultation_id DESC LIMIT 1";
$riskStmt = $pdo->prepare($riskSql);
$riskStmt->execute([$patient_id]);
$riskData = $riskStmt->fetch(PDO::FETCH_ASSOC);
$isRiskyFromConsultation = $riskData && $riskData['is_risky'] !== null ? ($riskData['is_risky'] == 1 ? 'Yes' : 'No') : '';

// Build risk factors list
$riskFactors = [];
if ($riskData) {
    $riskMap = [
        'surgical_cervical_trauma' => 'Surgical history or cervical trauma',
        'kidney_history' => 'History of kidney problems',
        'diabetes_history' => 'History of Diabetes',
        'lung_disease_history' => 'Lung disease history',
        'medical_allergies' => 'Medical allergies',
        'hypertension_history' => 'History/current hypertension',
        'mental_illness' => 'Mental illness',
        'heart_disease_history' => 'History of heart disease'
    ];

    foreach ($riskMap as $field => $label) {
        if (isset($riskData[$field]) && $riskData[$field] === 'Yes') {
            $riskFactors[] = $label;
        }
    }

    if (isset($riskData['hiv_test']) && $riskData['hiv_test'] === 'Positive') {
        $riskFactors[] = 'HIV Test is Positive';
    }

    if (isset($riskData['sti_screening']) && $riskData['sti_screening'] === 'Positive') {
        $riskFactors[] = 'STI Screening is Positive';
    }
}
$riskFactorsJson = json_encode($riskFactors);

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
                        <th>No.</th>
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
            <div class="anc-grid">
                <div class="col-md-6">
                    <label class="form-label">Visit Type&nbsp;<font color=red>*</font></label>
                    <select name="visit_type" id="visit_type" class="form-control"  <?php if ($discharged === true) echo 'disabled'; ?> required>
                        <option value="">-- Select Visit Type --</option>
                        <option>Routine ANC Checkup (Standard)</option>
                        <option>Visit Due to Health Concern (Non-standard)</option>
                        <option>Continuing Care Visit (Non-standard)</option>
                    </select>
                </div>

                <div class="col-md-6" id="visit_div" style="display:none;">
                    <label class="form-label">Visit&nbsp;<font color=red>*</font></label>
                    <select name="visit_label" id="visit_label" class="form-control"    <?php if ($discharged === true) echo 'disabled'; ?>>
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
                    <textarea name="health_concern_details" id="health_concern_details" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Follow-up Date&nbsp;<font color="red">*</font></label>
                    <input type="date" name="followup_date" id="followup_date" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required
                        value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-6"><label class="form-label">Rendezvous&nbsp;<font color=red>*</font></label><input
                        type="datetime-local" name="rendezvous" id="rendezvous" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                    <div class="anc-field-note" id="rendezvous-note"></div></div>
                <!-- <div class="col-md-6"><label class="form-label">Practitioner</label><input name="practitioner" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div> -->
                <div class="col-md-6">
                    <label class="form-label">Practitioner Name</label>
                    <!-- <input name="practitioner_name" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>> -->
                    <input type="text" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> name="practitioner_name" value="<?= $_SESSION['name'] ?>"
                        readonly>
                </div>
                <div class="col-md-6"><label class="form-label">Consultation Type</label>
                    <input name="consultation_type" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>
                        value="<?= htmlspecialchars($cons['act'] ?? '') ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Is pregnancy risky?&nbsp;<font color=red>*</font></label>
                    <select name="is_risky" id="is_risky_auto" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> readonly required>
                        <option value="">-- Assessing --</option>
                        <option value="Yes" <?= $isRiskyFromConsultation === 'Yes' ? 'selected' : '' ?>>Yes</option>
                        <option value="No" <?= $isRiskyFromConsultation === 'No' ? 'selected' : '' ?>>No</option>
                    </select>
                </div>
                <?php if ($isRiskyFromConsultation === 'Yes' && !empty($riskFactors)): ?>
                <div class="col-md-12 anc-span-all">
                    <div class="alert alert-warning mt-3">
                        <strong><i class="fas fa-exclamation-triangle"></i> HIGH-RISK pregnancy detected from
                            consultation. Risk factors:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($riskFactors as $factor): ?>
                            <li><?= htmlspecialchars($factor) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="form-section-title mt-3">Ultrasound</div>
            <!-- <div class="row">
        <div class="col-md-6"><label class="form-label">LMP</label><input type="date" name="us_lmp" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
        <div class="col-md-6"><label class="form-label">EDD</label><input type="date" name="us_edd" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
        <div class="col-md-6"><label class="form-label">Pregnancy Week(s)</label><input name="us_pregnancy_weeks" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
        <div class="col-md-6"><label class="form-label">Ultrasound</label><select name="us_ultrasound" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>><option value="">-- Select --</option><option>Yes</option><option>No</option></select></div>
        <div class="col-md-12 anc-span-all"><label class="form-label">Ultrasound Results</label><textarea name="us_ultrasound_results" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> rows="3"></textarea></div>
      </div> -->
            <div class="anc-grid">
                <!-- LMP Date -->
                <div class="col-md-6">
                    <label class="form-label">LMP Date</label>
                    <input type="date" name="us_lmp" id="lmp" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> value="<?= $lmp ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Pregnancy Week(s)</label>
                    <input type="text" name="us_pregnancy_weeks_day" id="pregnancy_weeks_day" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>
                        readonly required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">EDD Date</label>
                    <input type="date" name="us_edd" id="edd" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> value="<?= $edd ?>" readonly>
                </div>


                <!-- Ultrasound -->
                <div class="col-md-6">
                    <label class="form-label">Ultrasound</label>
                    <select name="us_ultrasound" id="ultrasound" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required
                        onchange="toggleUltrasoundSection()">
                        <option value="">Select</option>
                        <option value="Yes">Yes</option>
                        <option value="No">No</option>
                    </select>
                    <div class="anc-field-note">"Yes" bills the obstetric ultrasound act (891 Frw) on this visit's invoice at once; "No" removes it.</div>
                </div>
            </div>

            <!-- Ultrasound Details Section -->
            <div id="ultrasound-section" style="display: none;">
                <div class="row mt-3">
                    <div class="col-md-12 anc-span-all">
                        <label class="form-label">Ultrasound Results</label>
                        <textarea name="us_ultrasound_results" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> rows="3"></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Pregnancy location</label>
                        <select name="us_preg_location" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value=""> --- Select </option>
                            <option>Intrauterine</option>
                            <option>Ectopic</option>
                            <option>Not Visualized</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Fetal heart activity</label>
                        <select name="us_fhr_present" id="fhr_present" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value="">Select</option>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <!-- FHR Value (hidden by default) -->
                    <div class="col-md-12 anc-span-all" id="fhr-value-section" style="display: none;">
                        <label class="form-label">If Yes, specify FHR</label>
                        <input name="us_fhr_value" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> placeholder="e.g., 140 bpm">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Number of fetuses</label>
                        <input type="number" name="us_fetuses_count" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>

                    <!-- <div class="col-md-6">
                        <label class="form-label">Fetal presentation</label>
                        <select name="us_fetal_presentation" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value=""> --- Select </option>
                            <option>Unknown</option>
                            <option>Cephalic</option>
                            <option>Breech</option>
                            <option>Transverse</option>
                            <option>Oblique</option>
                        </select>
                    </div> -->

                    <div class="col-md-6">
                        <label class="form-label">Placental location</label>
                        <select name="us_placental_location" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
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
                        <input name="us_estimated_fetal_weight" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> placeholder="e.g., 2800 g">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Crown rump length</label>
                        <input name="us_crown_rump_length" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Amniotic fluid Index (cm)</label>
                        <input type="number" step="0.1" name="us_afi_cm" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Estimated Gestational age</label>
                        <input name="us_est_gest_age" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> placeholder="e.g., 32w + 4d">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ultrasound Due date (EDD)</label>
                        <input type="date" name="us_ultrasound_edd" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>
                </div>
            </div>
            <div class="form-section-title mt-3">Vitals</div>
            <div class="anc-grid">
                <div class="col-md-4">
                    <label class="form-label">Temperature&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_temperature" value="<?= $temperature ?>"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Height (cm)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_height_cm" id="height_cm" value="<?= $height ?>"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Weight (kg)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_weight_kg" id="weight_kg" value="<?= $weight ?>"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">BMI&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_anc_bmi" id="anc_bmi" value="<?= $bmi ?>"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> readonly required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">BMI Status</label>
                    <input type="text" name="vt_bmi_status" id="bmi_status" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">MUAC (cm)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_muac_cm" value="<?= $muac ?>" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>
                        required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Respiratory Rate&nbsp;<font color=red>*</font></label>
                    <input type="number" name="vt_rr" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> value="<?= $heart_rate ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Heart Rate&nbsp;<font color=red>*</font></label>
                    <input type="number" name="vt_hr" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Blood Pressure (mm Hg)&nbsp;<font color=red>*</font></label>
                    <input type="text" name="vt_bp" id="bp" value="<?= $bp_display ?>" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required
                        placeholder="120/80">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Blood Pressure Status</label>
                    <input type="text" name="vt_bp_status" id="bp_status" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fundal Height (cm)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="vt_fundal_height_cm" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fetal Presentation&nbsp;<font color=red>*</font></label>
                    <select name="vt_fetal_presentation" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                        <option></option>
                        <option>Unknown</option>
                        <option>Cephalic</option>
                        <option>Breech</option>
                        <option>Transverse</option>
                        <option>Oblique</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fetal heart beat (b/min)&nbsp;<font color=red>*</font></label>
                    <input type="number" name="vt_fetal_heartbeat_bpm" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fetal movement&nbsp;<font color=red>*</font></label>
                    <select name="vt_fetal_movement" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                        <option value="">-- Select --</option>
                        <option value="Yes">Yes</option>
                        <option value="No">No</option>
                    </select>
                </div>
            </div>

            <div class="form-section-title mt-3">Lab Panel</div>

            <div class="anc-grid">
                <?php
                // Show only the expected ANC panel exams if they were taken on this date/service.
                // Mapping: Canonical Label => one or more lab exam names to match
                $panelSpecs = [
                    ['label' => 'Glucosuria',    'matches' => ['GLUCOSE GEN 3']],
                    ['label' => 'Hiv Mother',    'matches' => ['Hiv']],
                    ['label' => 'Hepatitis B',   'matches' => ['Hepatitis B']],
                    ['label' => 'Ecbu',          'matches' => ['Urinalysis microscopic panel (Urine sed)']],
                    ['label' => 'Hemoglobin',    'matches' => ['Hemoglobin']],
                    ['label' => 'Hiv Father',    'matches' => ['Hiv']],
                    ['label' => 'Hepatitis C',   'matches' => ['Hepatitis C']],
                    ['label' => 'Glycemia',      'matches' => ['Capillary blood sugar']],
                    // 'Additional Information' is user-entered, not a lab exam; excluded from lab display
                    ['label' => 'Albuminuria',   'matches' => ['Qualitative dipstick albumin/protein']],
                    ['label' => 'Rpr Mother',    'matches' => ['Syphilis [vdrl/rpr]']],
                    ['label' => 'Rbc',           'matches' => ['Red Blood Cell']],
                    ['label' => 'Gs Rhesus',     'matches' => ['Abo and rh blood group test']],
                    ['label' => 'Malaria',       'matches' => ['Blood thin smear']],
                    ['label' => 'Rpr Father',    'matches' => ['Syphilis [vdrl/rpr]']],
                    ['label' => 'Wbc',           'matches' => ['WHITE BLOOD CELL COUNT']],
                    ['label' => 'Platelets',     'matches' => ['Platelets']],
                ];

                if (is_array($lab_results) && !empty($lab_results)) {
                    // Helper to compute display value from a lab row
                    $computeVal = function ($lr) {
                        $val = '';
                        if (isset($lr['pos_neg_result']) && $lr['pos_neg_result'] !== '') {
                            $code = (int)$lr['pos_neg_result'];
                            if ($code === 1) {
                                $val = 'Positive';
                            } elseif ($code === 3) {
                                $val = 'Negative';
                            } elseif ($code === 2) {
                                $val = trim((string)($lr['comment'] ?? ''));
                            } elseif ($code === 4) {
                                // Not done: treat as not taken -> skip by returning empty
                                $val = '';
                            } else {
                                $val = (string)$lr['pos_neg_result'];
                            }
                        }
                        if ($val === '' && isset($lr['comment']) && $lr['comment'] !== '') $val = $lr['comment'];
                        return trim((string)$val);
                    };

                    foreach ($panelSpecs as $spec) {
                        $foundRow = null;
                        foreach ($lab_results as $lr) {
                            if (isset($lr['service']) && (int)$lr['service'] !== $service) continue;
                            $name = trim($lr['exam_name'] ?? ($lr['exam'] ?? ''));
                            if ($name === '') continue;
                            foreach ($spec['matches'] as $m) {
                                if (stripos($name, $m) !== false) {
                                    $foundRow = $lr;
                                    break;
                                }
                            }
                            if ($foundRow) break;
                        }
                        $val = '';
                        if ($foundRow) {
                            $val = $computeVal($foundRow); // may still be '' (e.g., Not done)
                        }

                        // For HIV Father, only show result if partner rapid tests exist
                        if ($spec['label'] === 'Hiv Father' && !$hasPartnerRapidTests) {
                            $val = '';
                        }

                        // All fields are read-only display fields
                        $displayStyle = '';
                        if ($spec['label'] === 'Hiv Mother' || $spec['label'] === 'Hiv Father') {
                            // Apply color styling for HIV rapid test results
                            if ($val === 'Negative') {
                                $displayStyle = 'style="color: green; font-weight: bold;"';
                            } elseif ($val === 'Positive') {
                                $displayStyle = 'style="color: salmon; font-weight: bold;"';
                            } elseif ($val === 'Pending') {
                                $displayStyle = 'style="color: orange; font-weight: bold;"';
                            } else {
                                $displayStyle = 'style="color: blue; font-weight: bold;"';
                            }
                        }

                        echo '<div class="col-md-6">'
                            . '<label class="form-label">' . htmlspecialchars($spec['label']) . '</label>'
                            . '<input class="form-control" value="' . htmlspecialchars($val, ENT_QUOTES) . '" readonly ' . $displayStyle . '>'
                            . '</div>';
                    }
                } else {
                    // Display all expected ANC panel exams even if no results
                    foreach ($panelSpecs as $spec) {
                        echo '<div class="col-md-6">'
                            . '<label class="form-label">' . htmlspecialchars($spec['label']) . '</label>'
                            . '<input class="form-control" value="" readonly placeholder="Not done">'
                            . '</div>';
                    }
                }
                ?>
            </div>

            <div class="form-section-title mt-3">Preventive Measures & Health Education</div>
            <?php
            // Check for mosquito net
            $mosquitoNetSql = "SELECT orders.item, orders.date, c.name_consommable 
                             FROM orders 
                             JOIN consommables c ON orders.item = c.id 
                             WHERE orders.client_id = :client_id 
                             AND orders.type = 'consommable' 
                             AND DATE(orders.date) = :visit_date";
            $mosquitoNetStmt = $pdo->prepare($mosquitoNetSql);
            $mosquitoNetStmt->execute([':client_id' => $patient_id, ':visit_date' => $date_sql]);
            $mosquitoNet = $mosquitoNetStmt->fetch(PDO::FETCH_ASSOC);

            // Check for medical supplies (iron, folic, mebendazole, etc.)
            $medicalSuppliesSql = "SELECT orders.item, p.description 
                                 FROM orders 
                                 JOIN products p ON orders.item = p.prod_id 
                                 WHERE orders.client_id = :client_id 
                                 AND orders.type = 'medical'
                                 AND DATE(orders.date) = :visit_date";
            $medicalSuppliesStmt = $pdo->prepare($medicalSuppliesSql);
            $medicalSuppliesStmt->execute([':client_id' => $patient_id, ':visit_date' => $date_sql]);
            $medicalSupplies = $medicalSuppliesStmt->fetchAll(PDO::FETCH_ASSOC);

            // Initialize flags for each item
            $hasMosquitoNet = !empty($mosquitoNet);
            $hasIronFolic = false;
            $hasMebendazole = false;
            $hasMMS = false;
            $hasCalcium = false;

            // Check medical supplies
            foreach ($medicalSupplies as $supply) {
                $desc = strtolower($supply['description'] ?? '');
                if (strpos($desc, 'iron') !== false && strpos($desc, 'folic') !== false) {
                    $hasIronFolic = true;
                } elseif (strpos($desc, 'mebendazole') !== false) {
                    $hasMebendazole = true;
                } elseif (strpos($desc, 'mms') !== false || strpos($desc, 'multiple micronutrient') !== false) {
                    $hasMMS = true;
                } elseif (strpos($desc, 'calcium') !== false) {
                    $hasCalcium = true;
                }
            }
            ?>
            <div class="anc-grid">
                <?php
                $yn_fields = [
                    'iron_folic' => $hasIronFolic ? 'Yes' : 'No',
                    'mebendazole' => $hasMebendazole ? 'Yes' : 'No',
                    'mms' => $hasMMS ? 'Yes' : 'No',
                    'calcium' => $hasCalcium ? 'Yes' : 'No',
                    'mosquito_net' => $hasMosquitoNet ? 'Yes' : 'No',
                    'uti_treatment' => '' // Keep UTI treatment as is since it's not in the queries
                ];

                foreach ($yn_fields as $field => $default_value) {
                    $hasProvided = ($default_value === 'Yes');
                    echo '<div class="col-md-4">';
                    echo '<label class="form-label">' . ucwords(str_replace('_', ' ', $field));
                    if ($hasProvided) echo ' <span class="badge bg-success">Provided</span>';
                    echo '</label>';
                    echo '<select name="pe_' . $field . '" class="form-control">';
                    echo '<option value="">-- Select --</option>';
                    echo '<option value="No"' . ($default_value === 'No' ? ' selected' : '') . '>No</option>';
                    echo '<option value="Yes"' . ($default_value === 'Yes' ? ' selected' : '') . '>Yes</option>';
                    echo '</select>';
                    echo '</div>';
                }
                ?>
                <div class="col-md-4"><label class="form-label">Visit Completed</label><select name="pe_visit_completed"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select></div>
            </div>
            <div class="form-section-title mt-3">Health Education (check all that apply)</div>
            <div class="anc-grid mx-2">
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

            <div class="anc-grid">
                <!-- LMP Date -->
                <div class="col-md-6">
                    <label class="form-label">LMP Date</label>
                    <input type="date" name="lmp" id="lmp" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <!-- Pregnancy Weeks -->
                <div class="col-md-6">
                    <label class="form-label">Pregnancy Week(s)</label>
                    <input type="number" name="pregnancy_weeks_day" id="pregnancy_weeks_day" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>
                        readonly>
                </div>

                <!-- EDD Date -->
                <div class="col-md-6">
                    <label class="form-label">EDD Date</label>
                    <input type="date" name="edd" id="edd" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> readonly>
                </div>

                <!-- Ultrasound -->
                <div class="col-md-6">
                    <label class="form-label">Ultrasound</label>
                    <select name="ultrasound" id="ultrasound" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                        <option value="">Select</option>
                        <option value="Yes">Yes</option>
                        <option value="No">No</option>
                    </select>
                </div>
            </div>

            <!-- Ultrasound Details Section (hidden by default) -->
            <div id="ultrasound-section" style="display: none;">
                <div class="row mt-3">
                    <div class="col-md-12 anc-span-all">
                        <label class="form-label">Ultrasound Results</label>
                        <textarea name="ultrasound_results" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> rows="3"></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Pregnancy location</label>
                        <select name="preg_location" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value=""> --- Select </option>
                            <option>Intrauterine</option>
                            <option>Ectopic</option>
                            <option>Not Visualized</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Fetal heart activity</label>
                        <select name="fhr_present" id="fhr_present" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value="">Select</option>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <!-- FHR Value (hidden by default) -->
                    <div class="col-md-12 anc-span-all" id="fhr-value-section" style="display: none;">
                        <label class="form-label">If Yes, specify FHR</label>
                        <input name="fhr_value" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> placeholder="e.g., 140 bpm">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Number of fetuses</label>
                        <input type="number" name="fetuses_count" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Fetal presentation</label>
                        <select name="fetal_presentation" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                            <option value=""> --- Select </option>
                            <option>Cephalic</option>
                            <option>Breech</option>
                            <option>Transverse</option>
                            <option>Oblique</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Placental location</label>
                        <select name="placental_location" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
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
                        <input name="estimated_fetal_weight" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> placeholder="e.g., 2800 g">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Crown rump length</label>
                        <input name="crown_rump_length" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Amniotic fluid Index (cm)</label>
                        <input type="number" step="0.1" name="afi_cm" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Estimated Gestational age</label>
                        <input name="est_gest_age" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> placeholder="e.g., 32w + 4d">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ultrasound Due date (EDD)</label>
                        <input type="date" name="ultrasound_edd" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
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

            <div class="anc-grid">
                <div class="col-md-4">
                    <label class="form-label">Temperature&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="temperature" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <div class="col-md-4">
                    <label for="height_cm" class="form-label">
                        Height (cm) <span class="text-danger">*</span>
                    </label>
                    <input type="number" step="0.1" name="vt_height_cm" id="height_cm" value="<?= $height ?>"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <!-- Weight -->
                <div class="col-md-4">
                    <label for="weight_kg" class="form-label">
                        Weight (kg) <span class="text-danger">*</span>
                    </label>
                    <input type="number" step="0.1" name="vt_weight_kg" id="weight_kg" value="<?= $weight ?>"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <!-- BMI (auto-calculated) -->
                <div class="col-md-4">
                    <label for="anc_bmi" class="form-label">
                        BMI <span class="text-danger">*</span>
                    </label>
                    <input type="number" step="0.1" name="vt_anc_bmi" id="anc_bmi" value="<?= $bmi ?>"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> readonly required>
                </div>

                <!-- BMI Status -->
                <div class="col-md-4">
                    <label for="bmi_status" class="form-label">BMI Status</label>
                    <input type="text" name="vt_bmi_status" id="bmi_status" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> readonly>
                </div>

                <!-- MUAC -->
                <div class="col-md-4">
                    <label for="muac_cm" class="form-label">
                        MUAC (cm) <span class="text-danger">*</span>
                    </label>
                    <input type="number" step="0.1" name="vt_muac_cm" id="muac_cm" value="<?= $muac ?>"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <!-- Respiratory Rate -->
                <div class="col-md-4">
                    <label for="vt_rr" class="form-label">
                        Respiratory Rate <span class="text-danger">*</span>
                    </label>
                    <input type="number" name="vt_rr" id="vt_rr" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <!-- Heart Rate -->
                <div class="col-md-4">
                    <label for="vt_hr" class="form-label">
                        Heart Rate <span class="text-danger">*</span>
                    </label>
                    <input type="number" name="vt_hr" id="vt_hr" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <!-- Blood Pressure -->
                <div class="col-md-4">
                    <label for="bp" class="form-label">
                        Blood Pressure (mm Hg) <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="vt_bp" id="bp" placeholder="120/80" value="<?= $bp_display ?>"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <!-- BP Status -->
                <div class="col-md-4">
                    <label for="bp_status" class="form-label">Blood Pressure Status</label>
                    <input type="text" name="vt_bp_status" id="bp_status" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fundal Height (cm)&nbsp;<font color=red>*</font></label>
                    <input type="number" step="0.1" name="fundal_height_cm" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fetal Presentation&nbsp;<font color=red>*</font></label>
                    <select name="fetal_presentation" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                        <option></option>
                        <option>Cephalic</option>
                        <option>Breech</option>
                        <option>Transverse</option>
                        <option>Oblique</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fetal heart beat (b/min)&nbsp;<font color=red>*</font></label>
                    <input type="number" name="fetal_heartbeat_bpm" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fetal movement&nbsp;<font color=red>*</font></label>
                    <input name="fetal_movement" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required>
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
            <div class="anc-grid">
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
                <div class="col-md-12 anc-span-all"><label class="form-label">Additional Information</label><textarea
                        name="additional_info" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></textarea></div>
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
            <div class="anc-grid">
                <?php
                $yesno = '<option>No</option><option>Yes</option>';
                $yn_fields = ['iron_folic', 'mebendazole', 'uti_treatment', 'mms', 'calcium', 'mosquito_net'];
                foreach ($yn_fields as $f) {
                    echo '<div class="col-md-4"><label class="form-label">' . ucwords(str_replace('_', ' ', $f)) . '</label><select name="' . $f . '" class="form-control">' . $yesno . '</select></div>';
                }
                ?>
                <div class="col-md-4">
                    <label class="form-label">Visit Completed</label>
                    <select name="visit_completed" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                        <option></option>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
            </div>

            <div class="form-section-title">Health Education (check all that apply)</div>
            <div class="anc-grid">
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
// Make functions global so they can be called from other scripts
window.calculateBMI = function() {
    const heightInput = document.getElementById("height_cm");
    const weightInput = document.getElementById("weight_kg");
    const bmiInput = document.getElementById("anc_bmi");
    const bmiStatusInput = document.getElementById("bmi_status");

    if (!heightInput || !weightInput || !bmiInput || !bmiStatusInput) return;

    const height = parseFloat(heightInput.value);
    const weight = parseFloat(weightInput.value);

    if (!isNaN(height) && height > 0 && !isNaN(weight) && weight > 0) {
        const bmi = weight / Math.pow(height / 100, 2);
        bmiInput.value = bmi.toFixed(1);

        bmiStatusInput.value =
            bmi < 18.5 ? "Underweight" :
            bmi < 25 ? "Normal" :
            bmi < 30 ? "Overweight" :
            "Obese";
    }
};

window.calculateBPStatus = function() {
    const bpInput = document.getElementById("bp");
    const bpStatusInput = document.getElementById("bp_status");

    if (!bpInput || !bpStatusInput) return;

    const [sys, dia] = bpInput.value.split("/").map(v => parseInt(v));

    if (!isNaN(sys) && !isNaN(dia)) {
        bpStatusInput.value =
            sys < 90 || dia < 60 ? "Low Blood Pressure" :
            sys < 120 && dia < 80 ? "Normal" :
            sys < 140 && dia < 90 ? "Pre-hypertension" :
            "High Blood Pressure";
    }
};

document.addEventListener("DOMContentLoaded", function() {
    const heightInput = document.getElementById("height_cm");
    const weightInput = document.getElementById("weight_kg");
    const bpInput = document.getElementById("bp");

    // Listeners
    if (heightInput) heightInput.addEventListener("input", calculateBMI);
    if (weightInput) weightInput.addEventListener("input", calculateBMI);
    if (bpInput) bpInput.addEventListener("input", calculateBPStatus);

    // FORCE calculation after prefilled values load
    setTimeout(() => {
        calculateBMI();
        calculateBPStatus();
    }, 50);

    // Also recalculate when form becomes visible
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.target.id === 'form-followup-package' &&
                mutation.target.style.display !== 'none') {
                setTimeout(() => {
                    calculateBMI();
                    calculateBPStatus();
                }, 100);
            }
        });
    });

    const formElement = document.getElementById('form-followup-package');
    if (formElement) {
        observer.observe(formElement, {
            attributes: true,
            attributeFilter: ['style']
        });
    }
});
</script>
<script>
window.calculatePregnancyWeeks = function() {
    const lmpInput = document.getElementById('lmp');
    const weeksInput = document.getElementById('pregnancy_weeks_day');

    if (!lmpInput || !weeksInput) return;
    if (!lmpInput.value) {
        weeksInput.value = "";
        return;
    }

    const lmpDate = new Date(lmpInput.value);
    const today = new Date();

    const diffTime = today - lmpDate; // difference in ms
    if (diffTime < 0) {
        weeksInput.value = "0.0";
        return;
    }

    const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));
    const weeks = Math.floor(diffDays / 7);
    const days = diffDays % 7;

    weeksInput.value = `${weeks}.${days}`; // e.g., 12.3
};

// Calculate on page load
window.addEventListener('DOMContentLoaded', function() {
    calculatePregnancyWeeks();
    const lmpInput = document.getElementById('lmp');
    if (lmpInput) {
        lmpInput.addEventListener('change', calculatePregnancyWeeks);
    }
});
</script>



<script>
function toggleUltrasoundSection() {
    const ultrasoundSelect = document.getElementById('ultrasound');
    const ultrasoundSection = document.getElementById('ultrasound-section');

    if (ultrasoundSelect.value === 'Yes') {
        ultrasoundSection.style.display = 'block';
    } else {
        ultrasoundSection.style.display = 'none';
    }
}
</script>
<script>
// Risk factors from consultation
window.consultationRiskFactors = <?= $riskFactorsJson ?>;
window.isRiskyFromConsultation = '<?= $isRiskyFromConsultation ?>';

// Auto-select risk status when form loads
document.addEventListener('DOMContentLoaded', function() {
    const riskySelect = document.getElementById('is_risky_auto');
    if (riskySelect && window.isRiskyFromConsultation) {
        riskySelect.value = window.isRiskyFromConsultation;
        // Trigger change event to update any dependent fields
        riskySelect.dispatchEvent(new Event('change'));
    }
});
</script>
<script src="../anc/js/followup.js?v=2"></script>