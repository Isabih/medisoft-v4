<?php

// mothers-details.php
error_reporting(1 | 0);
ini_set('display_errors', '1');

$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM maternity ORDER BY id DESC LIMIT 45")->fetchAll();

$labor = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$labor->execute([':pid' => $patient_id]);
$labor = $labor->fetch(PDO::FETCH_ASSOC);

// data from patient table
$patient = $db->prepare("SELECT p.age, p.beneficiary, dc.province_id AS province,
            d.district AS district, s.sector AS sector, c.cell AS cell, v.village AS village 
    FROM patients p JOIN districts_client dc ON dc.district_id = p.district  JOIN districts_client d ON p.district = d.district_id JOIN sectors_client s ON p.sector = s.sector_id JOIN cells_client c ON p.cellule = c.cell_id
    JOIN villages v ON p.village = v.village_id WHERE p.patient_id = :pid");
$patient->execute([':pid' => $patient_id]);
$patient = $patient->fetch(PDO::FETCH_ASSOC);
// data from address tables
$add = $db->prepare("SELECT hc FROM address WHERE address_id = 1");
$add->execute();
$address = $add->fetch(PDO::FETCH_ASSOC);
// logged-in user
session_start();

if (!isset($_SESSION['user_id'])) {
    // not logged in
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$username = $_SESSION['name'];
$today = date('Y-m-d');

// vitals
$query = "
    SELECT vital_id, value
    FROM vital_sign
    WHERE patient_id = :pid
      AND date = :today
      AND service = 5
";

$stmt = $db->prepare($query);
$stmt->execute([
    ':pid'   => $patient_id,
    ':today' => $today
]);

$vitals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize values
$height = $weight = $systolic = $diastolic = $heart_rate = "";
$zone_case = "";   // <-- corrected

// Map vitals
foreach ($vitals as $row) {
    switch ($row['vital_id']) {

        case 2:
            $height = $row['value'];
            break;

        case 3:
            $weight = $row['value'];
            break;

        case 11:
            $diastolic = $row['value'];
            break;

        case 12:
            $systolic = $row['value'];
            break;

        case 8:
            $zone_case = $row['value'];
            break;

            // Heart Rate — activate when vital_id is known
            // case 4:
            //     $heart_rate = $row['value'];
            //     break;
    }
}

// Convert zone case value AFTER loop
if ($zone_case !== "") {
    $zone_case = ($zone_case == 1)
        ? 'Z'
        : (($zone_case == 2)
            ? 'Hors Zone'
            : 'Hors District');
}
// else keep as empty string
$case = $zone_case;



?>

<div class="container-fluid py-4">
    <!-- Hidden current entry id (set after first insert) -->
    <div id="toastContainer" style="position: fixed; top: 10px; right: 10px; z-index: 1050;"></div>

    <input type="hidden" id="entry_id" value="">
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Personal Information</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Mother ID</label>
                    <input type="text" class="form-control autosave" data-field="mother_id"
                        value="<?= htmlspecialchars($labor['mother_id'] ?? '') ?>" placeholder="Enter Mother ID">
                    <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Admission Date</label>
                    <input type="date" id="admission_date" name="admission_date" class="form-control autosave"
                        data-field="admission_date" value="<?= isset($labor['admission_date']) && !empty($labor['admission_date'])
                                                                ? htmlspecialchars(date('Y-m-d', strtotime($labor['admission_date'])))
                                                                : date('Y-m-d') ?>" placeholder="Enter Admission Date">
                    <p>Africa/Kigali</p>
                </div>

            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Mother Names</label>
                    <input type="text" class="form-control autosave" data-field="mother_name"
                        value="<?= htmlspecialchars($patient['beneficiary'] ?? '') ?>" readonly>
                </div>
                <div class="col-md-6 d-flex align-items-center">
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" id="postnatal" name="postnatal">
                        <label class="form-check-label" for="postnatal">Postnatal Consultation?</label>
                    </div>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">ANC Number</label>
                    <input type="text" class="form-control autosave" data-field="anc_number"
                        value="<?= htmlspecialchars($labor['anc_number'] ?? '') ?>" placeholder="Enter ANC Number">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Facility</label>
                    <input type="text" class="form-control autosave" data-field="facility"
                        value="<?= htmlspecialchars($address['hc'] ?? '') ?>" placeholder="Enter Facility Name">
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Date of Birth</label>
                    <input type="date" class="form-control autosave" data-field="dob" id="dob"
                        value="<?= htmlspecialchars($patient['age'] ?? '') ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Healthcare Practitioner ID</label>
                    <input type="text" class="form-control autosave" data-field="hcp_id" value="<?= $userId ?>"
                        placeholder="Enter Practitioner ID">
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Age</label>
                    <input type="number" class="form-control autosave" data-field="age" id="age" placeholder="Enter Age"
                        readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Practitioner Names</label>
                    <input type="text" class="form-control autosave" data-field="practitioner_name"
                        value="<?= htmlspecialchars($username ?? '') ?>" placeholder="Enter Practitioner Names">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Head of Family ID</label>
                    <input type="text" class="form-control autosave" data-field="hof_id"
                        value="<?= htmlspecialchars($labor['hof_id'] ?? '') ?>" placeholder="Enter Head of Family ID">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Head of Family Names</label>
                    <input type="text" class="form-control autosave" data-field="hof_name"
                        value="<?= htmlspecialchars($labor['hof_name'] ?? '') ?>"
                        placeholder="Enter Head of Family Names">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Mother's residence</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Country</label>
                    <input type="text" class="form-control autosave" value="Rwanda" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">province</label>
                    <input type="text" class="form-control autosave" data-field="province"
                        value="<?= htmlspecialchars($patient['province'] ?? '') ?>" readonly>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">District</label>
                    <input type="text" class="form-control autosave" data-field="district"
                        value="<?= htmlspecialchars($patient['district'] ?? '') ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Cell</label>
                    <input type="text" class="form-control autosave" data-field="cell"
                        value="<?= htmlspecialchars($patient['cell'] ?? '') ?>" readonly>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Sector</label>
                    <input type="text" class="form-control autosave" data-field="sector"
                        value="<?= htmlspecialchars($patient['sector'] ?? '') ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">village</label>
                    <input type="text" class="form-control autosave" data-field="village"
                        value="<?= htmlspecialchars($patient['village'] ?? '') ?>" readonly>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Registration</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="form-group col-md-6">
                    <label class="form-label" for="area">Catchment Area</label>

                    <input type="text" id="area" class="form-control" value="<?= htmlspecialchars($case) ?>" readonly>
                </div>

                <div class="form-group col-md-6">
                    <label class="form-label" for="asm">Admitted Accompanied by ASM</label>
                    <select id="asm" name="asm" class="form-control autosave" data-field="asm">
                        <option value="">-- Select --</option>
                        <option value="Yes" <?= (isset($labor['asm']) && $labor['asm'] === 'Yes') ? 'selected' : '' ?>>
                            Yes</option>
                        <option value="No" <?= (isset($labor['asm']) && $labor['asm'] === 'No') ? 'selected' : '' ?>>
                            No</option>
                    </select>
                </div>

            </div>


        </div>
    </div>
    <!-- vitals -->
    <div class="card mb-4" id="vitalSignsCard">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Vital Signs</span>

            <!-- Refresh Button -->
            <button class="btn btn-sm btn-light" onclick="refreshVitals()">
                <i class="bi bi-arrow-clockwise"></i> Refresh
            </button>
        </div>

        <div class="card-body" id="vitalSignsContent">
            <form>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="weight" class="form-label">Weight</label>
                        <input type="text" id="weight" class="form-control" value="<?= htmlspecialchars($weight) ?>"
                            readonly>
                    </div>
                    <div class="col-md-6">
                        <label for="bpSystolic" class="form-label">Blood Pressure (Systolic)</label>
                        <input type="text" id="bpSystolic" class="form-control"
                            value="<?= htmlspecialchars($systolic) ?>" readonly>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="height" class="form-label">Height</label>
                        <input type="text" id="height" class="form-control" value="<?= htmlspecialchars($height) ?>"
                            readonly>
                    </div>
                    <div class="col-md-6">
                        <label for="bpDiastolic" class="form-label">Blood Pressure (Diastolic)</label>
                        <input type="text" id="bpDiastolic" class="form-control"
                            value="<?= htmlspecialchars($diastolic) ?>" readonly>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="heartRate" class="form-label">Heart Rate</label>
                        <input type="text" id="heartRate" class="form-control"
                            value="<?= htmlspecialchars($heart_rate) ?>" readonly>
                    </div>
                </div>
            </form>
        </div>
    </div>



    <!-- Confirmation message container -->
    <div id="confirmationMessage" class="alert alert-success d-none" role="alert"></div>
    <span id="saveBadge" class="badge bg-secondary">Not saved</span>
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Obstetrics</span>

        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">LMP</label>
                    <input type="date" class="form-control autosave" id="lmp" data-field="lmp"
                        value="<?= htmlspecialchars($labor['lmp'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Gestity</label>
                    <input type="number" class="form-control autosave" data-field="gestity" placeholder="gestity"
                        value="<?= htmlspecialchars($labor['gestity'] ?? '') ?>">
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">EDD</label>
                    <input type="date" class="form-control autosave" id="edd" data-field="edd" readonly
                        value="<?= htmlspecialchars($labor['edd'] ?? '') ?>">
                </div>


                <div class="col-md-6">
                    <label class="form-label">Parity</label>
                    <input type="numbers" class="form-control autosave" data-field="parity"
                        value="<?= htmlspecialchars($labor['parity'] ?? '') ?>" placeholder="parity">
                </div>
                <div class="form-group col-md-6">
                    <label for="foetus">Foetus Presentation</label>
                    <select id="foetus" name="foetus" class="form-control autosave" data-field="foetus">
                        <option value="">-- Select presentation --</option>
                        <option value="cephalique"
                            <?= (isset($labor['foetus']) && $labor['foetus'] === 'cephalique') ? 'selected' : '' ?>>
                            Cephalique</option>
                        <option value="siege"
                            <?= (isset($labor['foetus']) && $labor['foetus'] === 'siege') ? 'selected' : '' ?>>
                            Siege</option>
                        <option value="transverse"
                            <?= (isset($labor['foetus']) && $labor['foetus'] === 'transverse') ? 'selected' : '' ?>>
                            Transverse</option>
                        <option value="inconnu"
                            <?= (isset($labor['foetus']) && $labor['foetus'] === 'inconnu') ? 'selected' : '' ?>>
                            Inconnu</option>
                    </select>
                </div>

                <!-- <div class="col-md-6">
                    <label class="form-label">Giostinnal Age In weeks</label>
                    <input type="text" class="form-control autosave" id="gestational_age_weeks"
                        data-field="gestational_age_weeks" placeholder="age">
                </div> -->
                <div class="col-md-6">
                    <label class="form-label">Giostinnal Age In weeks</label>
                    <input type="text" class="form-control autosave" id="gestational_age_weeks"
                        data-field="gestational_age_weeks" placeholder="age" readonly
                        value="<?= htmlspecialchars($labor['gestational_age_weeks'] ?? '') ?>">
                </div>

                <div class="form-group col-md-6">
                    <label for="hiv_status_admission">HIV Status at Admission</label>
                    <select id="hiv_status_admission" name="hiv_status_admission" class="form-control autosave"
                        data-field="hiv_status_admission">
                        <option value="">-- Select --</option>
                        <option value="positive"
                            <?= (isset($labor['hiv_status_admission']) && $labor['hiv_status_admission'] === 'positive') ? 'selected' : '' ?>>
                            Positive</option>
                        <option value="negative"
                            <?= (isset($labor['hiv_status_admission']) && $labor['hiv_status_admission'] === 'negative') ? 'selected' : '' ?>>
                            Negative</option>
                        <option value="not done"
                            <?= (isset($labor['hiv_status_admission']) && $labor['hiv_status_admission'] === 'not done') ? 'selected' : '' ?>>
                            Not Done</option>
                    </select>
                </div>


                <div class="form-group col-md-6">
                    <label for="hiv_status_partner">HIV Status of Partner</label>
                    <select id="hiv_status_partner" name="hiv_status_partner" class="form-control autosave"
                        data-field="hiv_status_partner">
                        <option value="">-- Select --</option>
                        <option value="positive"
                            <?= (isset($labor['hiv_status_partner']) && $labor['hiv_status_partner'] === 'positive') ? 'selected' : '' ?>>
                            Positive</option>
                        <option value="negative"
                            <?= (isset($labor['hiv_status_partner']) && $labor['hiv_status_partner'] === 'negative') ? 'selected' : '' ?>>
                            Negative</option>
                        <option value="not done"
                            <?= (isset($labor['hiv_status_partner']) && $labor['hiv_status_partner'] === 'not done') ? 'selected' : '' ?>>
                            Not Done</option>
                    </select>
                </div>


                <div class="form-group col-md-6">
                    <label class="form-label">Number of C-Sections</label>
                    <input type="number" class="form-control autosave" data-field="number_c_section"
                        placeholder="C-section count" value="<?= htmlspecialchars($labor['number_c_section'] ?? '') ?>">
                </div>


                <div class="form-group col-md-6">
                    <label for="pregnancy_terms">Term of Pregnancy</label>
                    <select id="pregnancy_terms" name="pregnancy_terms" class="form-control autosave"
                        data-field="pregnancy_terms">
                        <option value="">-- Select --</option>
                        <option value="term 37 - 42 weeks"
                            <?= (isset($labor['pregnancy_terms']) && $labor['pregnancy_terms'] === 'term 37 - 42 weeks') ? 'selected' : '' ?>>
                            Term Delivery(37 - 42 Weeks)</option>
                        <option value="premature < weeks"
                            <?= (isset($labor['pregnancy_terms']) && $labor['pregnancy_terms'] === 'premature < weeks') ? 'selected' : '' ?>>
                            Premature( < 37 Weeks)</option>
                        <option value="post term > 42 weeks"
                            <?= (isset($labor['pregnancy_terms']) && $labor['pregnancy_terms'] === 'post term > 42 weeks') ? 'selected' : '' ?>>
                            Post Term ( > 42 Weeks)</option>
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label for="lastborn_dob" class="form-label">Date of Birth for Lastborn</label>
                    <input type="date" id="lastborn_dob" name="lastborn_dob" class="form-control autosave"
                        data-field="lastborn_dob" value="<?= htmlspecialchars($labor['lastborn_dob'] ?? '') ?>"
                        placeholder="Select date">
                </div>

                <div class="form-group col-md-6">
                    <label class="form-label">Any Vaginal Discharge</label>
                    <select id="vaginal_discharge" name="vaginal_discharge" class="form-control autosave"
                        data-field="vaginal_discharge">
                        <option value="">-- Select --</option>
                        <option value="Yes"
                            <?= (isset($labor['vaginal_discharge']) && $labor['vaginal_discharge'] === 'Yes') ? 'selected' : '' ?>>
                            Yes</option>
                        <option value="No"
                            <?= (isset($labor['vaginal_discharge']) && $labor['vaginal_discharge'] === 'No') ? 'selected' : '' ?>>
                            No</option>
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label class="form-label">Number of Premature Births</label>
                    <input type="text" class="form-control autosave" data-field="number_premature"
                        placeholder="Premature births"
                        value="<?= htmlspecialchars($labor['number_premature'] ?? '') ?>">
                </div>
                <div class="form-group col-md-6" id="specify_discharge_group" style="display: none;">
                    <label class="form-label" for="specify_discharge">If Yes, Specify</label>
                    <textarea class="form-control autosave" data-field="specify_discharge" id="specify_discharge"
                        rows="2">
            <?= htmlspecialchars($labor['specify_discharge'] ?? '') ?>
          </textarea>
                </div>



                <div class="form-group col-md-6">
                    <label class="form-label">Number of Stillbirths</label>
                    <input type="text" class="form-control autosave" data-field="number_still_births"
                        placeholder="Stillbirths" value="<?= htmlspecialchars($labor['number_still_births'] ?? '') ?>">
                </div>

                <div class="form-group col-md-6">
                    <label class="form-label">Number of Abortions</label>
                    <input type="text" class="form-control autosave" data-field="number_abortions"
                        placeholder="Abortions" value="<?= htmlspecialchars($labor['number_abortions'] ?? '') ?>">
                </div>


            </div>
        </div>
    </div>
    <script>
    document.getElementById('dob').addEventListener('change', function() {
        const dob = new Date(this.value);
        const today = new Date();
        let age = today.getFullYear() - dob.getFullYear();
        const m = today.getMonth() - dob.getMonth();

        if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
            age--;
        }

        document.getElementById('age').value = age;
    });

    window.addEventListener('DOMContentLoaded', () => {
        const dobInput = document.getElementById('dob');
        if (dobInput.value) {
            dobInput.dispatchEvent(new Event('change'));
        }
    });
    </script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const dischargeSelect = document.getElementById('vaginal_discharge');
        const specifyGroup = document.getElementById('specify_discharge_group');

        function toggleSpecify() {
            if (dischargeSelect.value === 'Yes') {
                specifyGroup.style.display = 'block';
            } else {
                specifyGroup.style.display = 'none';
            }
        }

        // Run once on page load (to handle pre-filled data)
        toggleSpecify();

        // Run whenever the user changes the dropdown
        dischargeSelect.addEventListener('change', toggleSpecify);
    });
    </script>
    <script>
    function refreshVitals() {
        const patientId = "<?= $patient_id ?>"; // PHP variable for current patient

        const btn = document.querySelector("#vitalSignsCard .btn");
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Refreshing...';

        fetch('../labour-guide/get_vital_signs.php?pid=' + patientId)
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    alert("Server error: " + (data.error || "Unknown"));
                    return;
                }

                // Update form fields
                const map = {
                    weight: data.weight,
                    bpSystolic: data.systolic,
                    bpDiastolic: data.diastolic,
                    height: data.height,
                    heartRate: data.heart_rate
                };

                for (const id in map) {
                    document.getElementById(id).value = map[id] !== "" ? map[id] : "-";
                }
            })
            .catch(err => {
                console.error("Error fetching vitals:", err);
                alert("Could not refresh vital signs.");
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh';
            });
    }

    // -------------------- Initial load --------------------
    refreshVitals();
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>