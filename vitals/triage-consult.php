<!DOCTYPE html>
<html lang="en" dir="ltr">
<?php
include_once __DIR__ . '/../link_base_url.php';
error_reporting(E_ALL);
ini_set('display_errors', '1');
session_start();

?>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Triage Consultation - Medisoft HIS</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../css/triage.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>


    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
    <!-- jQuery FIRST -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Bootstrap JS (optional, depends on jQuery if using BS4) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Your page script LAST -->

</head>

<body>
    <div class="d-flex">
        <?php include __DIR__ . "/sections/sidenav.php"; ?>

        <!-- Main Content -->
        <div id="mainContent" class="flex-grow-1"
            style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
            <?php
            require __DIR__ . "/../php/reports-header.php";
            createHeaderTriage('home', 'Patient Triage', '');
            ?>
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
            <div class="tab-content" id="patientTabContent">

                <!-- Vital Signs -->
                <div class="tab-pane fade show active" id="vitals" role="tabpanel" aria-labelledby="vitals-tab">
                    <div class="row">
                        <div class="col-lg-9 col-md-8">
                            <form id="vitalSignsForm">
                                <div class="row g-3">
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
                                            <label><i class="mx-2 fas fa-calculator me-1"></i>BMI</label>
                                            <input type="text" id="vital-bmi" data-vital-id="1" class="form-control"
                                                readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-tape me-1"></i>MUAC (cm)</label>
                                            <input type="number" id="vital-muac" data-vital-id="27"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-exclamation-triangle me-1"></i>Pain
                                                (0-10)</label>
                                            <input type="number" id="vital-pain" data-vital-id="28"
                                                class="form-control vital-input" min="0" max="10">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-thermometer-half me-1"></i>Temperature
                                                (°C)</label>
                                            <input type="number" id="vital-temp" data-vital-id="29"
                                                class="form-control vital-input" step="0.1">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-lungs me-1"></i>Oxygen (%)</label>
                                            <input type="number" id="vital-oxygen" data-vital-id="20"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-arrow-up me-1"></i>Systolic</label>
                                            <input type="number" id="vital-systolic" data-vital-id="11"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-arrow-down me-1"></i>Diastolic</label>
                                            <input type="number" id="vital-diastolic" data-vital-id="12"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-heartbeat me-1"></i>Heart Rate</label>
                                            <input type="number" id="vital-heart" data-vital-id="30"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="vital-card">
                                            <label><i class="mx-2 fas fa-lungs me-1"></i>Respiration Rate</label>
                                            <input type="number" id="vital-respiration" data-vital-id="5"
                                                class="form-control vital-input">
                                        </div>
                                    </div>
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

                                    <!-- Hidden fields -->

                                    <input type="hidden" id="vital-date" name="date">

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
                                        <button type="button" id="continue-cpn-btn" class="btn btn-secondary" disabled>
                                            <i class="mx-2 fas fa-arrow-right me-2"></i>
                                            Continue to CPN
                                        </button>


                                    </div>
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

        <!-- Welcome Message (shown when no patient selected) -->
        <div id="welcomeMessage" class="flex-grow-1"
            style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
            <?php
            createHeaderTriage('home', 'Patient Triage', '');
            ?>
            <div class="welcome-message">
                <i class="mx-2 fas fa-stethoscope"></i>
                <h3>Triage Consultation</h3>
                <p>Select a patient from the sidebar to begin consultation</p>
            </div>
        </div>
    </div>


    <script>
    /* ===============================
       VITAL RANGES
    ================================ */
    const vitalRanges = {
        1: [5, 80], // BMI
        2: [30, 300], // Height
        3: [1, 500], // Weight
        5: [10, 60], // Respiration Rate
        11: [50, 250], // Systolic
        12: [30, 150], // Diastolic
        20: [50, 100], // Oxygen
        27: [5, 60], // MUAC
        28: [0, 10], // Pain
        29: [25, 45], // Temperature
        30: [30, 200], // Heart Rate
        31: [0, 100], // PRQ
        32: [1, 100], // Stress Level
        33: [300, 2000], // Mean R-R Interval
        34: [10, 300] // HRV
    };
    // digital vitals
    const onlineVitalMap = {
        "Respiration Rate": 5,
        "PRQ": 31,
        "Stress Level": 32,
        "Mean R-R Interval": 33,
        "HRV": 34,
        "Heart Rate": 30,
        "Blood Pressure": "bp",
        "Height": 2,
        "Weight": 3,
        "Temperature": 29,
        "Oxygen": 20,
        "Pain": 28
    };

    /* ===============================
       HUMAN READABLE NAMES
    ================================ */
    function getVitalName(vitalId) {
        const names = {
            1: "BMI",
            2: "Height (cm)",
            3: "Weight (kg)",
            27: "MUAC (cm)",
            28: "Pain",
            29: "Temperature (°C)",
            20: "Oxygen (%)",
            11: "Systolic",
            12: "Diastolic",
            30: "Heart Rate",
            5: "Respiration Rate",
            31: "PRQ",
            32: "Stress Level",
            33: "Mean R-R Interval",
            34: "HRV"
        };
        return names[vitalId] || "Unknown";
    }

    /* ===============================
       LOAD EXISTING VITALS
    ================================ */
    function loadExistingVitals(patientId) {
        console.log("Fetching existing vitals for patient:", patientId);

        $.ajax({
            url: base_url + "../app/api/opd/get_patient_vitals.php",
            type: "GET",
            data: {
                patient_id: patientId
            },
            dataType: "json",
            success: function(resp) {
                console.log("API response:", resp);

                if (resp.status !== 'success' || !resp.data) {
                    console.warn("No vitals returned");
                    return;
                }

                // resp.data is an OBJECT, not array
                Object.entries(resp.data).forEach(([vitalName, vitalValue]) => {
                    console.log("Processing:", vitalName, vitalValue);

                    // Blood Pressure: "112/73 mmHg"
                    if (vitalName === "Blood Pressure") {
                        const match = vitalValue.match(/(\d+)\s*\/\s*(\d+)/);
                        if (match) {
                            $('#vital-systolic').val(match[1]);
                            $('#vital-diastolic').val(match[2]);
                        }
                        return;
                    }
                    // Height as vital_id 2
                    if (vitalName === 2) {
                        const numericHeight = parseFloat(vitalValue);
                        if (!isNaN(numericHeight)) {
                            $('#vital-height').val(numericHeight);
                        }
                        return;
                    }

                    // Today vitals may have been given as vital_id (3,4,5,9,20,27) → map directly
                    if (vitalName === 3 || vitalName === 4 || vitalName === 5 || vitalName === 9 ||
                        vitalName === 20 || vitalName === 27 || vitalName === 28 || vitalName ===
                        29 || vitalName === 30 || vitalName === 31 || vitalName === 32 ||
                        vitalName === 33 || vitalName === 34) {
                        const numericVal = parseFloat(vitalValue);
                        alert(numericVal);
                        if (!isNaN(numericVal)) {
                            $(`[data-vital-id="${vitalName}"]`).val(numericVal);
                        }
                        return;

                    }

                    // Remove units like "23 breaths/min", "91 bpm"
                    const numericValue = parseFloat(vitalValue);

                    const onlineVitalMap = {
                        "Respiration Rate": 5,
                        "PRQ": 31,
                        "Stress Level": 32,
                        "Mean R-R Interval": 33,
                        "HRV": 34,
                        "Heart Rate": 30,
                        "2": 2, // Height
                        "3": 3, // Weight
                        "27": 27, // MUAC
                        "28": 28, // Pain
                        "29": 29, // Temperature
                        "20": 20, // Oxygen
                        "11": 11, // Systolic
                        "12": 12, // Diastolic
                        "30": 30, // Heart Rate
                        "31": 31, // PRQ
                        "32": 32, // Stress Level
                        "33": 33, // Mean R-R Interval
                        "34": 34 // HRV
                    };

                    const vitalId = onlineVitalMap[vitalName];
                    if (!vitalId) {
                        console.warn("Unmapped vital:", vitalName);
                        return;
                    }

                    const input = $(`[data-vital-id="${vitalId}"]`);
                    if (input.length && !isNaN(numericValue)) {
                        input.val(numericValue);
                    }
                });

                // Recalculate BMI if needed
                $('#vital-height, #vital-weight').trigger('input');

                // Show Continue to CPN button if vitals exist
                $('#continue-cpn-btn').show();
            },
            error: function(xhr) {
                console.error("Failed to fetch vitals:", xhr.responseText);
            }
        });
    }
    // check if patient already has vitals for today and show continue button
    function checkTodayVitals(patientId, serviceId, date) {

        fetch(base_url + "../app/api/opd/check_today_vitals.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    patient_id: patientId,
                    service: serviceId,
                    date: date
                })
            })
            .then(res => res.json())
            .then(resp => {

                console.log("CHECK TODAY RESPONSE:", resp);

                const btn = $('#continue-cpn-btn');

                if (resp.status === "success" && resp.exists === true) {

                    btn.prop('disabled', false)
                        .removeClass('btn-secondary')
                        .addClass('btn-success');

                } else {

                    btn.prop('disabled', true)
                        .removeClass('btn-success')
                        .addClass('btn-secondary');
                }

            })
            .catch(err => {
                console.error("Check vitals error:", err);
            });
    }


    // plaintes
    function loadPlaintes(patientId, serviceId, date) {

        $('#plaintes-container').html(`
        <div class="text-center p-3">
            <i class="fas fa-spinner fa-spin me-2"></i> Loading complaints...
        </div>
    `);

        $.ajax({
            url: base_url + '../opd/plaintes.php',
            type: 'POST',
            data: {
                client_id: patientId,
                service: serviceId,
                date: date
            },
            success: function(response) {

                $('#plaintes-container').html(response);

                // Wait a bit to ensure DOM is ready
                setTimeout(function() {

                    if (typeof TomSelect !== "undefined") {

                        new TomSelect('#plaintes-select', {
                            plugins: ['remove_button'],
                            create: true,
                            persist: true
                        });

                    } else {
                        console.error("TomSelect failed to load.");
                    }

                }, 100);

            },
            error: function() {
                $('#plaintes-container').html(`
                <div class="alert alert-danger">
                    Failed to load complaints.
                </div>
            `);
            }
        });
    }
    $('a[data-bs-toggle="tab"][href="#complaints"]').on('shown.bs.tab', function() {

        const patientId = $('#global-patient-id').val();
        const serviceId = $('#global-service-id').val();
        const date = $('#vital-date').val();

        if (!patientId) {
            $('#plaintes-container').html(`
            <div class="alert alert-warning">
                Please select a patient first.
            </div>
        `);
            return;
        }

        loadPlaintes(patientId, serviceId, date);
    });

    /* ===============================
       OK BUTTON (SELECT PATIENT)
    ================================ */
    $(document).on('click', '.ok-btn', function() {

        const patientId = $(this).data('code');
        const beneficiary = $(this).data('beneficiary');

        $('#welcomeMessage').hide();
        $('#mainContent').fadeIn();

        $('#vitalSignsForm')[0].reset();

        $('#global-patient-id').val(patientId);
        $('#global-user-id').val(userId);
        $('#global-service-id').val(serviceId);

        const today = new Date().toISOString().split('T')[0];
        $('#vital-date').val(today);

        $('#patientNameHeader').html(
            `<i class="mx-2 fas fa-user-md me-2"></i>Patient: ${beneficiary}`
        );

        loadExistingVitals(patientId);
        // $('#continue-cpn-btn').hide();

        $('#continue-cpn-btn')
            .prop('disabled', true)
            .removeClass('btn-success')
            .addClass('btn-secondary');

        checkTodayVitals(patientId, serviceId, today);


        // Load complaints dynamically
        loadPlaintes(patientId, serviceId, today);

        $('#vitals-tab').tab('show');

        console.log(
            $('#global-patient-id').val(),
            $('#global-user-id').val(),
            $('#global-service-id').val()
        );
    });


    /* ===============================
       BMI AUTO CALCULATION
    ================================ */
    $('#vital-weight, #vital-height').on('input', function() {
        const height = parseFloat($('#vital-height').val());
        const weight = parseFloat($('#vital-weight').val());

        if (height && weight) {
            const bmi = weight / Math.pow(height / 100, 2);
            $('#vital-bmi').val(bmi.toFixed(1));
        } else {
            $('#vital-bmi').val('');
        }
    });

    /* ===============================
       SAVE VITALS
    ================================ */
    $('#save-vitals-btn').on('click', function() {
        const patientId = $('#global-patient-id').val();
        const userIdVal = $('#global-user-id').val();
        const service = $('#global-service-id').val();
        const date = $('#vital-date').val();

        if (!patientId || !userIdVal || !service || !date) {
            showAlert('Missing patient or session info.', 'danger');
            return;
        }

        const vitals = [];
        let hasError = false;

        $('.vital-input').each(function() {
            const vitalId = parseInt($(this).data('vital-id'));
            const val = $(this).val().trim();

            const optionalVitals = [31, 32, 33, 34];

            // OPTIONAL vitals → skip if empty
            if (optionalVitals.includes(vitalId) && val === '') {
                return; // continue loop
            }

            // REQUIRED vitals → must not be empty
            if (!optionalVitals.includes(vitalId) && val === '') {
                showAlert(`${getVitalName(vitalId)} cannot be empty`, 'danger');
                hasError = true;
                return false; // break loop
            }

            const numVal = parseFloat(val);
            const range = vitalRanges[vitalId];

            // Validate range ONLY if value exists
            if (range && !isNaN(numVal)) {
                const [min, max] = range;
                if (numVal < min || numVal > max) {
                    showAlert(
                        `${getVitalName(vitalId)} must be between ${min} and ${max}`,
                        'danger'
                    );
                    hasError = true;
                    return false;
                }
            }

            // Push only valid, non-empty vitals
            vitals.push({
                vital_id: vitalId,
                value: numVal
            });
        });


        // BMI (MANDATORY)
        const bmiVal = $('#vital-bmi').val();
        if (!bmiVal || isNaN(bmiVal)) {
            showAlert("BMI is missing. Please enter Height & Weight.", 'danger');
            return;
        }

        vitals.push({
            vital_id: 1,
            value: bmiVal
        });

        if (hasError) return;

        console.log("Saving vitals:", vitals);

        $.ajax({
            url: base_url + "../app/api/opd/save_input_vitals.php",
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify({
                patient_id: patientId,
                user_id: userIdVal,
                service: service,
                date: date,
                vitals: vitals
            }),
            success: function(resp) {
                if (resp.status === 'success') {

                    showAlert('Vitals saved successfully!', 'success');

                    // Enable continue button
                    $('#continue-cpn-btn')
                        .prop('disabled', false)
                        .removeClass('btn-secondary')
                        .addClass('btn-success')
                        .show();

                    setTimeout(() => {
                        if (service == 1) {
                            window.location.href = base_url +
                                `../opd/opd-adult.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 2) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 3) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 4) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 5) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 6) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 7) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 8) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 9) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 10) {
                            window.location.href = base_url +
                                `../ncds/ncds.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 11) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 13) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 14) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else if (service == 15) {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        } else {
                            window.location.href = base_url +
                                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
                        }
                    }, 1000);
                } else {
                    showAlert(resp.message || 'Failed to save vitals', 'danger');
                }
            },
            error: function(xhr) {
                console.error(xhr.responseText);
                showAlert('Failed to save vitals', 'danger');
            }
        });
    });

    /* ===============================
       SYNC VITALS BUTTON
    ================================ */
    $('#sync-vitals-btn').on('click', function() {
        const btn = $(this);
        const originalText = btn.html();

        btn.prop('disabled', true).html('<i class="mx-2 fas fa-spinner fa-spin me-2"></i>Syncing...');

        $.ajax({
            url: base_url + '../app/api/zakhealth/sync_vital_sign_online.php',
            type: 'POST',
            dataType: 'json',
            success: function(resp) {
                if (resp.status === 'success') {
                    showAlert('Vitals synced successfully!', 'success');

                    // Reload existing vitals after sync
                    const patientId = $('#global-patient-id').val();
                    if (patientId) {
                        loadExistingVitals(patientId);
                    }
                } else {
                    showAlert(resp.message || 'Sync failed', 'danger');
                }
            },
            error: function(xhr) {
                console.error('Sync error:', xhr.responseText);
                showAlert('Failed to sync vitals', 'danger');
            },
            complete: function() {
                btn.prop('disabled', false).html(originalText);
            }
        });
    });

    /* ===============================
       CONTINUE TO CPN BUTTON
    ================================ */
    $('#continue-cpn-btn').on('click', function() {
        if ($(this).prop('disabled')) {
            showAlert("Please save today's vitals first.", 'danger');
            return;
        }
        const patientId = $('#global-patient-id').val();
        const service = $('#global-service-id').val();
        const date = $('#vital-date').val();

        if (service === '1') {
            window.location.href = base_url +
                `../opd/opd-adult.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '2') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '3') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '4') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '5') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '6') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '7') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '8') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '9') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '10') {
            window.location.href = base_url +
                `../ncds/ncds.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '11') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '13') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '14') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else if (service === '15') {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        } else {
            window.location.href = base_url +
                `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        }

    });

    /* ===============================
       ALERT HELPER
    ================================ */
    function showAlert(message, type = 'success', containerId = 'vital-status') {

        const alertClass = type === 'success' ?
            'alert-success' :
            'alert-danger';

        const icon = type === 'success' ?
            'fas fa-check-circle' :
            'fas fa-exclamation-triangle';

        const container = $('#' + containerId);

        if (!container.length) return;

        container.html(`
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="${icon} me-2"></i>${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`);

        setTimeout(() => {
            container.find('.alert').fadeOut();
        }, 3000);
    }

    /* ===============================
       MEDICAL History
    ================================ */
    // ===============================
    // YES / NO DEPENDENCY HANDLER
    // ===============================
    document.querySelectorAll('.yes-no').forEach(select => {

        select.addEventListener('change', function() {

            const targetId = this.dataset.target;
            const targetInput = document.getElementById(targetId);

            if (!targetInput) return;

            if (this.value === 'Yes') {

                // Show input
                targetInput.classList.remove('d-none');
                targetInput.required = true;

                // Reset state
                targetInput.value = '';
                targetInput.classList.remove('is-valid');
                targetInput.classList.add('is-invalid');

                // Focus automatically
                setTimeout(() => targetInput.focus(), 100);

            } else {

                // Hide input
                targetInput.classList.add('d-none');
                targetInput.required = false;
                targetInput.value = '';

                // Remove validation styles
                targetInput.classList.remove('is-invalid', 'is-valid');
            }

        });

    });


    // ===============================
    // LIVE INPUT VALIDATION
    // ===============================
    document.querySelectorAll('.dependent-field').forEach(input => {

        input.addEventListener('input', function() {

            const value = this.value.trim();

            if (value.length === 0) {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            }

        });

    });


    // ===============================
    // EXTRA: FORM SUBMIT SAFETY CHECK
    // (Prevents saving if required dependent field empty)
    // ===============================
    document.getElementById('saveMedicalHistory').addEventListener('click', function() {

        let hasError = false;

        document.querySelectorAll('.dependent-field').forEach(input => {

            if (!input.classList.contains('d-none') && input.required) {

                if (input.value.trim() === '') {
                    input.classList.add('is-invalid');
                    hasError = true;
                }

            }

        });

        if (hasError) {
            alert("Please complete all required medical history details.");
            return;
        }

        // If no validation errors → proceed with AJAX save
        saveMedicalHistoryAjax();

    });


    // ===============================
    // AJAX SAVE FUNCTION
    // ===============================
    function saveMedicalHistoryAjax() {

        const form = document.getElementById('medicalHistoryForm');
        const formData = new FormData(form);

        formData.append('patient_id', $('#global-patient-id').val());
        formData.append('user_id', $('#global-user-id').val());
        formData.append('service', $('#global-service-id').val());

        fetch(base_url + '../app/api/opd/save_medical_history.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(response => {
                if (response.status === 'success') {

                    showAlert(
                        'Medical history saved successfully.',
                        'success',
                        'medical-history-status'
                    );

                    form.reset();

                    document.querySelectorAll('.dependent-field').forEach(input => {
                        input.classList.add('d-none');
                        input.required = false;
                        input.classList.remove('is-valid', 'is-invalid');
                    });

                } else {

                    showAlert(
                        response.message || 'Failed to save medical history.',
                        'danger',
                        'medical-history-status'
                    );
                }
                console.log(response);
            });
    }
    </script>

</body>

</html>