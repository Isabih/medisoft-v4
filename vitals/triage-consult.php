<!DOCTYPE html>
<html lang="en" dir="ltr">
<?php
include_once __DIR__ . '/../link_base_url.php';
error_reporting(E_ALL);
ini_set('display_errors', '1');
?>
<head>
    <meta charset="utf-8">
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
        box-shadow: -5px 0 20px rgba(0,0,0,0.1);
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
        border-radius: 25px;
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
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .vital-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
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
        border-radius: 25px;
        padding: 12px 30px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(135, 206, 235, 0.4);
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
            <div class="patient-header">
                <h4 id="patientNameHeader" class="mb-0">
                    <i class="fas fa-user-md me-2"></i>Patient Details
                </h4>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-tabs" id="patientTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="vitals-tab" data-bs-toggle="tab" data-bs-target="#vitals"
                        type="button" role="tab" aria-controls="vitals" aria-selected="true">
                        <i class="fas fa-heartbeat me-2"></i>Vital Signs
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="complaints-tab" data-bs-toggle="tab" data-bs-target="#complaints"
                        type="button" role="tab" aria-controls="complaints" aria-selected="false">
                        <i class="fas fa-clipboard-list me-2"></i>Complaints
                    </button>
                </li>
            </ul>

            <!-- Tab content -->
            <div class="tab-content" id="patientTabContent">
                <!-- Vital Signs -->
                <div class="tab-pane fade show active" id="vitals" role="tabpanel" aria-labelledby="vitals-tab">
                    <form id="vitalSignsForm">
                        <div class="row g-3">
                            <div class="col-6 col-lg-3">
                                <div class="vital-card">
                                    <label><i class="fas fa-ruler-vertical me-1"></i>Height (cm)</label>
                                    <input type="number" id="vital-height" data-vital-id="2" class="form-control vital-input" placeholder="170">
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="vital-card">
                                    <label><i class="fas fa-weight me-1"></i>Weight (kg)</label>
                                    <input type="number" id="vital-weight" data-vital-id="3" class="form-control vital-input" placeholder="70">
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="vital-card">
                                    <label><i class="fas fa-calculator me-1"></i>BMI</label>
                                    <input type="text" id="vital-bmi" data-vital-id="1" class="form-control" readonly>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="vital-card">
                                    <label><i class="fas fa-tape me-1"></i>MUAC (cm)</label>
                                    <input type="number" id="vital-muac" data-vital-id="27" class="form-control vital-input" placeholder="25">
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="vital-card">
                                    <label><i class="fas fa-exclamation-triangle me-1"></i>Pain (0-10)</label>
                                    <input type="number" id="vital-pain" data-vital-id="28" class="form-control vital-input" placeholder="0" min="0" max="10">
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="vital-card">
                                    <label><i class="fas fa-thermometer-half me-1"></i>Temperature (°C)</label>
                                    <input type="number" id="vital-temp" data-vital-id="29" class="form-control vital-input" placeholder="36.5" step="0.1">
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="vital-card">
                                    <label><i class="fas fa-lungs me-1"></i>Oxygen (%)</label>
                                    <input type="number" id="vital-oxygen" data-vital-id="20" class="form-control vital-input" placeholder="98">
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="vital-card">
                                    <label><i class="fas fa-arrow-up me-1"></i>Systolic</label>
                                    <input type="number" id="vital-systolic" data-vital-id="11" class="form-control vital-input" placeholder="120">
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="vital-card">
                                    <label><i class="fas fa-arrow-down me-1"></i>Diastolic</label>
                                    <input type="number" id="vital-diastolic" data-vital-id="12" class="form-control vital-input" placeholder="80">
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="vital-card">
                                    <label><i class="fas fa-heartbeat me-1"></i>Heart Rate</label>
                                    <input type="number" id="vital-heart" data-vital-id="30" class="form-control vital-input" placeholder="72">
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 d-flex gap-3">
                            <button type="button" id="save-vitals-btn" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Vitals
                            </button>
                        </div>

                        <!-- Hidden fields -->
                        <input type="hidden" id="vital-patient-id" name="patient_id">
                        <input type="hidden" id="vital-user-id" name="user_id">
                        <input type="hidden" id="vital-service" name="service">
                        <input type="hidden" id="vital-date" name="date">

                        <div id="vital-status" class="mt-3"></div>
                    </form>
                </div>

                <!-- Complaints Tab -->
                <div class="tab-pane fade" id="complaints" role="tabpanel" aria-labelledby="complaints-tab">
                    <div class="complaints-section">
                        <h5><i class="fas fa-clipboard-list me-2"></i>Patient Complaints</h5>
                        <ul class="list-group mt-3" id="complaintsList">
                            <li class="list-group-item text-muted">
                                <i class="fas fa-info-circle me-2"></i>No complaints recorded yet.
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Welcome Message (shown when no patient selected) -->
        <div id="welcomeMessage" class="flex-grow-1">
            <div class="welcome-message">
                <i class="fas fa-stethoscope"></i>
                <h3>Triage Consultation</h3>
                <p>Select a patient from the sidebar to begin consultation</p>
            </div>
        </div>
    </div>


    <script>
    // Vital ranges for validation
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
        30: [30, 200] // Heart Rate
    };

    // Human-readable names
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
            30: "Heart Rate"
        };
        return names[vitalId] || "Unknown";
    }

    // Show patient details
    $(document).on('click', '.ok-btn', function() {
        const code = $(this).data('code');
        const beneficiary = $(this).data('beneficiary');

        $('#welcomeMessage').hide();
        $('#mainContent').fadeIn();

        // Reset form but preserve height & weight
        const heightVal = $('#vital-height').val();
        const weightVal = $('#vital-weight').val();
        $('#vitalSignsForm')[0].reset();
        $('#vital-height').val(heightVal);
        $('#vital-weight').val(weightVal);

        // Set hidden inputs
        $('#vital-patient-id').val(code);
        $('#vital-user-id').val(userId);
        $('#vital-service').val(serviceId);
        $('#vital-date').val(new Date().toISOString().split('T')[0]);

        $('#patientNameHeader').html(`<i class="fas fa-user-md me-2"></i>Patient: ${beneficiary}`);
        $('#vitals-tab').tab('show');
    });

    // Auto-calculate BMI
    $('#vital-weight, #vital-height').on('input', function() {
        const height = parseFloat($('#vital-height').val());
        const weight = parseFloat($('#vital-weight').val());
        if (height && weight) {
            const bmi = weight / ((height / 100) ** 2);
            $('#vital-bmi').val(bmi.toFixed(1));
        } else {
            $('#vital-bmi').val('');
        }
    });

    // Save vitals
    $('#save-vitals-btn').on('click', function() {
        const patientId = $('#vital-patient-id').val();
        const service = $('#vital-service').val();
        const userIdVal = $('#vital-user-id').val();
        const date = $('#vital-date').val();

        if (!patientId || !userIdVal || !service || !date) {
            showAlert('Missing patient or session info.', 'danger');
            return;
        }

        const vitals = [];
        let hasError = false;

        $('.vital-input').each(function() {
            const val = $(this).val();
            const vitalId = $(this).data('vital-id');

            if (val === '') {
                showAlert(`${getVitalName(vitalId)} cannot be empty`, 'danger');
                hasError = true;
                return false;
            }

            const [min, max] = vitalRanges[vitalId] || [null, null];
            if (min !== null && (val < min || val > max)) {
                showAlert(`${getVitalName(vitalId)} must be between ${min} and ${max}`, 'danger');
                hasError = true;
                return false;
            }

            vitals.push({
                vital_id: vitalId,
                value: val
            });
        });

        const bmiVal = $('#vital-bmi').val();
        if (bmiVal === '' || isNaN(bmiVal)) {
            showAlert("BMI is missing. Please enter Height & Weight.", 'danger');
            return;
        }
        vitals.push({
            vital_id: 1,
            value: bmiVal
        });

        if (hasError) return;

        // Send to API
        $.ajax({
            url: base_url + "../opd/save_input_vitals.php",
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                patient_id: patientId,
                service: service,
                user_id: userIdVal,
                date: date,
                vitals: vitals
            }),
            success: function(resp) {
                if (resp.status === 'success') {
                    showAlert('Vitals saved successfully!', 'success');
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

    function showAlert(message, type) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const icon = type === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-triangle';
        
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