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

    <style>
        body {
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        #mainContent {
            background: white;
            min-height: 100vh;
            border-radius: 0 15px 15px 0;
            padding: 30px;
            display: none;
            box-shadow: -5px 0 20px rgba(0, 0, 0, 0.1);
        }

        @media (max-width: 768px) {
            #mainContent {
                padding: 15px;
                border-radius: 0;
                box-shadow: none;
            }
            
            .d-flex {
                flex-direction: column;
            }
            
            .patient-header {
                padding: 15px;
                margin-bottom: 20px;
            }
            
            .nav-tabs .nav-link {
                padding: 8px 15px;
                font-size: 0.9rem;
            }
            
            .btn {
                padding: 8px 16px;
                font-size: 0.9rem;
            }
            
            .vital-card {
                padding: 12px;
                margin-bottom: 10px;
            }
            
            .info-panel {
                margin-top: 20px;
            }
        }

        .patient-header {
            background: linear-gradient(135deg, #87CEEB 0%, #4682B4 100%);
            color: #2c3e50;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(135, 206, 235, 0.3);
        }

        .nav-tabs {
            border: none;
            margin-bottom: 25px;
        }

        .nav-tabs .nav-link {
            border: none;
            border-radius: 5px;
            margin-right: 10px;
            padding: 12px 25px;
            background: #f8f9fa;
            color: #6c757d;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, #87CEEB 0%, #4682B4 100%);
            color: #2c3e50;
            box-shadow: 0 4px 15px rgba(135, 206, 235, 0.4);
        }

        .vital-card {
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .vital-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border-color: #87CEEB;
        }

        .vital-card label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
            display: block;
        }

        .vital-card input {
            text-align: center;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .vital-card input:focus {
            border-color: #87CEEB;
            box-shadow: 0 0 0 0.2rem rgba(135, 206, 235, 0.25);
        }

        .btn-primary {
            background: linear-gradient(135deg, #87CEEB 0%, #4682B4 100%);
            border: none;
            border-radius: 5px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(135, 206, 235, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            border-radius: 5px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
            color: white;
        }

        .btn-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            border: none;
            border-radius: 5px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            color: white;
        }

        .btn-info:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(23, 162, 184, 0.4);
            color: white;
        }

        .complaints-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }

        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border: none;
            border-radius: 12px;
            color: #155724;
        }

        .welcome-message {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .welcome-message i {
            font-size: 4rem;
            color: #87CEEB;
            margin-bottom: 20px;
        }

        .info-panel {
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: none;
            overflow: hidden;
        }

        .info-panel-header {
            background: linear-gradient(135deg, #87CEEB 0%, #4682B4 100%);
            color: #2c3e50;
            padding: 15px 20px;
            border: none;
        }

        .info-section {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #87CEEB;
        }

        .info-section:last-child {
            margin-bottom: 0;
        }

        .info-title {
            color: #4682B4;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }

        .info-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f1f3f4;
            font-size: 0.85rem;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 500;
            color: #495057;
        }

        .info-value {
            color: #6c757d;
            font-weight: 400;
        }

        .modern-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            margin-left: 8px;
        }
    </style>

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
        <div id="mainContent" class="flex-grow-1">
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
                        <i class="mx-2 fas fa-clipboard-list me-2"></i>Complaints
                    </button>
                </li>
            </ul>

            <!-- Tab content -->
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
                                    <input type="text" id="vital-bmi" data-vital-id="1" class="form-control" readonly>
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
                                    <label><i class="mx-2 fas fa-exclamation-triangle me-1"></i>Pain (0-10)</label>
                                    <input type="number" id="vital-pain" data-vital-id="28"
                                        class="form-control vital-input" min="0" max="10">
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="vital-card">
                                    <label><i class="mx-2 fas fa-thermometer-half me-1"></i>Temperature (°C)</label>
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
                            <input type="hidden" id="vital-patient-id" name="patient_id">
                            <input type="hidden" id="vital-user-id" name="user_id">
                            <input type="hidden" id="vital-service" name="service">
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
                                <button type="button" id="continue-cpn-btn" class="btn btn-success" style="display: none;">
                                    <i class="mx-2 fas fa-arrow-right me-2"></i>&nbsp;Continue to CPN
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
                    <div class="complaints-section">
                        <h5><i class="mx-2 fas fa-clipboard-list me-2"></i>Patient Complaints</h5>
                        <ul class="list-group mt-3" id="complaintsList">
                            <li class="list-group-item text-muted">
                                <i class="mx-2 fas fa-info-circle me-2"></i>No complaints recorded yet.
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Welcome Message (shown when no patient selected) -->
        <div id="welcomeMessage" class="flex-grow-1">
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
            27: [5, 60], // MUAC
            28: [0, 10], // Pain
            29: [25, 45], // Temperature
            20: [50, 100], // Oxygen
            11: [50, 250], // Systolic
            12: [30, 150], // Diastolic
            30: [30, 200], // Heart Rate
            5: [10, 60], // Respiration Rate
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
            "Height": 2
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

                        // Remove units like "23 breaths/min", "91 bpm"
                        const numericValue = parseFloat(vitalValue);

                        const onlineVitalMap = {
                            "Respiration Rate": 5,
                            "PRQ": 31,
                            "Stress Level": 32,
                            "Mean R-R Interval": 33,
                            "HRV": 34,
                            "Heart Rate": 30,
                            "2": 2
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

        /* ===============================
           OK BUTTON (SELECT PATIENT)
        ================================ */
        $(document).on('click', '.ok-btn', function() {
            const patientId = $(this).data('code');
            const beneficiary = $(this).data('beneficiary');

            $('#welcomeMessage').hide();
            $('#mainContent').fadeIn();

            $('#vitalSignsForm')[0].reset();

            $('#vital-patient-id').val(patientId);
            $('#vital-user-id').val(userId);
            $('#vital-service').val(serviceId);
            $('#vital-date').val(new Date().toISOString().split('T')[0]);

            $('#patientNameHeader').html(
                `<i class="mx-2 fas fa-user-md me-2"></i>Patient: ${beneficiary}`
            );

            loadExistingVitals(patientId);
            
            // Hide Continue to CPN button initially
            $('#continue-cpn-btn').hide();

            $('#vitals-tab').tab('show');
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
            const patientId = $('#vital-patient-id').val();
            const userIdVal = $('#vital-user-id').val();
            const service = $('#vital-service').val();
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
                        setTimeout(() => {
                            window.location.href = base_url + `../cpn/cpn.php?service=2&client_id=${patientId}&date=${date}`;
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
                        
                        // Fill inputs with synced data
                        if (resp.data && resp.data.length > 0) {
                            resp.data.forEach(function(vital) {
                                const vitalId = vital.vital_id || vital.id;
                                const value = vital.value || vital.vital_value;
                                
                                if (vitalId && value) {
                                    const input = $(`[data-vital-id="${vitalId}"]`);
                                    if (input.length) {
                                        input.val(value).trigger('input');
                                    }
                                }
                            });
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
            const patientId = $('#vital-patient-id').val();
            const service = $('#vital-service').val();
            const date = $('#vital-date').val();
            
            window.location.href = base_url + `../cpn/cpn.php?service=${service}&client_id=${patientId}&date=${date}`;
        });

        /* ===============================
           ALERT HELPER
        ================================ */
        function showAlert(message, type) {
            const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
            const icon = type === 'success' ?
                'fas fa-check-circle' :
                'fas fa-exclamation-triangle';

            $('#vital-status').html(`
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="${icon} me-2"></i>${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `);

            setTimeout(() => {
                $('.alert').fadeOut();
            }, 3000);
        }
    </script>

</body>

</html>