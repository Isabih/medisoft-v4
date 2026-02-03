<?php
session_start();
if (empty($_SESSION['valid_user']) || empty($_SESSION['name']) || empty($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$usr = $_SESSION['name'];
$user_id = $_SESSION['user_id'];
include_once __DIR__ . "/../../link_base_url.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>NCDS - Patients</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/sidenav.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />

    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: Arial, sans-serif;
    }

    .sidebar {
        width: 350px;
        height: 100vh;
        border-right: 2px solid #ddd;
        background-color: #fff;
    }

    #mainContent {
        background-color: #fff;
        min-height: 100vh;
        border-radius: 5px;
        padding: 20px;
        display: none;
    }

    .vital-card {
        background-color: #f8f9fa;
        border-radius: 5px;
        padding: 10px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        margin-bottom: 10px;
    }

    .vital-card label {
        font-size: 0.8rem;
        font-weight: 500;
    }

    .vital-card input {
        text-align: center;
    }

    .tab-content {
        margin-top: 20px;
    }
    </style>
</head>

<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar p-3">
            <h6 class="mb-3">Today's Patients</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Code</th>
                            <th>Beneficiary</th>
                            <th>Time</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="clientTable">
                        <!-- AJAX DATA GOES HERE -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Main Content -->
        <div id="mainContent" class="flex-grow-1">
            <h4 id="patientNameHeader" class="mb-3">Patient Details</h4>

            <!-- Tabs -->
            <ul class="nav nav-tabs" id="patientTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="vitals-tab" data-bs-toggle="tab" data-bs-target="#vitals"
                        type="button" role="tab" aria-controls="vitals" aria-selected="true">Vital Signs</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="complaints-tab" data-bs-toggle="tab" data-bs-target="#complaints"
                        type="button" role="tab" aria-controls="complaints" aria-selected="false">Complaints</button>
                </li>
            </ul>

            <!-- Tab content -->
            <div class="tab-content" id="patientTabContent">
                <!-- Vital Signs -->
                <div class="tab-pane fade show active" id="vitals" role="tabpanel" aria-labelledby="vitals-tab">
                    <form id="vitalSignsForm">
                        <div class="row g-2 mt-2">

                            <div class="col-6 col-md-2">
                                <div class="vital-card"><label>Height (cm)</label><input type="number" id="vital-height"
                                        data-vital-id="2" class="form-control form-control-sm vital-input"></div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="vital-card"><label>Weight (kg)</label><input type="number" id="vital-weight"
                                        data-vital-id="3" class="form-control form-control-sm vital-input"></div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="vital-card"><label>BMI</label><input type="text" id="vital-bmi"
                                        data-vital-id="1" class="form-control form-control-sm" readonly></div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="vital-card"><label>MUAC</label><input type="number" id="vital-muac"
                                        data-vital-id="27" class="form-control form-control-sm vital-input"></div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="vital-card"><label>Pain</label><input type="number" id="vital-pain"
                                        data-vital-id="28" class="form-control form-control-sm vital-input"></div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="vital-card"><label>Temp (°C)</label><input type="number" id="vital-temp"
                                        data-vital-id="29" class="form-control form-control-sm vital-input"></div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="vital-card"><label>Oxygen (%)</label><input type="number" id="vital-oxygen"
                                        data-vital-id="20" class="form-control form-control-sm vital-input"></div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="vital-card"><label>Systolic</label><input type="number" id="vital-systolic"
                                        data-vital-id="11" class="form-control form-control-sm vital-input"></div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="vital-card"><label>Diastolic</label><input type="number"
                                        id="vital-diastolic" data-vital-id="12"
                                        class="form-control form-control-sm vital-input"></div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="vital-card"><label>Heart Rate</label><input type="number" id="vital-heart"
                                        data-vital-id="30" class="form-control form-control-sm vital-input"></div>
                            </div>

                        </div>

                        <div class="mt-3 d-flex gap-2">
                            <button type="button" id="save-vitals-btn" class="btn btn-primary btn-sm">Save
                                Vitals</button>
                        </div>

                        <!-- Hidden fields -->
                        <input type="text" id="vital-patient-id" name="patient_id">
                        <input type="text" id="vital-user-id" name="user_id">
                        <input type="text" id="vital-service" name="service">
                        <input type="text" id="vital-date" name="date">


                        <p id="vital-status" class="mt-1 text-success"></p>
                    </form>
                </div>

                <!-- Complaints Tab -->
                <div class="tab-pane fade" id="complaints" role="tabpanel" aria-labelledby="complaints-tab">
                    <ul class="list-group mt-2" id="complaintsList">
                        <li class="list-group-item">No complaints recorded yet.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    const baseUrl = "<?= $base_url ?>"; // base URL to your API
    const userId = "<?= $_SESSION['user_id'] ?? 0 ?>"; // logged-in user ID
    const serviceId = 10; // service default
    alert(baseUrl); // welcome alert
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

    // Format timestamp
    function formatTime(timestamp) {
        let date = new Date(timestamp.replace(' ', 'T'));
        return date.toLocaleTimeString([], {
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    // Load today's clients
    function loadTodayClients() {
        $.ajax({
            url: baseUrl + '../Ncdsclient.php',
            type: 'GET',
            data: {
                action: 'todayClients'
            },
            dataType: 'json',
            success: function(data) {
                let rows = '';
                if (!data || data.length === 0) {
                    rows =
                        `<tr><td colspan="5" class="text-center text-muted">No records for today</td></tr>`;
                } else {
                    $.each(data, function(index, row) {
                        rows += `<tr>
                        <td>${index+1}</td>
                        <td>${row.code}</td>
                        <td>${row.beneficiary}</td>
                        <td>${formatTime(row.time)}</td>
                        <td>
                            <button class="btn btn-success btn-sm ok-btn" 
                                data-code="${row.code}" 
                                data-beneficiary="${row.beneficiary}">
                                OK
                            </button>
                        </td>
                    </tr>`;
                    });
                }
                $('#clientTable').html(rows);
            },
            error: function(xhr, status, error) {
                $('#clientTable').html(
                    `<tr><td colspan="5" class="text-danger text-center">Failed to load data</td></tr>`);
                console.error('Error loading clients:', error, xhr.responseText);
            }
        });
    }

    // Show patient details
    $(document).on('click', '.ok-btn', function() {
        const code = $(this).data('code'); // patient ID
        const beneficiary = $(this).data('beneficiary');

        $('#mainContent').fadeIn();

        // Preserve height & weight
        const heightVal = $('#vital-height').val();
        const weightVal = $('#vital-weight').val();

        // Reset form
        $('#vitalSignsForm')[0].reset();

        // Restore height & weight
        $('#vital-height').val(heightVal);
        $('#vital-weight').val(weightVal);

        // Set hidden inputs AFTER reset
        $('#vital-patient-id').val(code);
        $('#vital-user-id').val(userId);
        $('#vital-service').val(serviceId);
        $('#vital-date').val(new Date().toISOString().split('T')[0]);

        $('#patientNameHeader').text(`Patient Details: ${beneficiary}`);
        $('#vitals-tab').tab('show'); // activate first tab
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
            alert('Missing patient or session info.');
            return;
        }

        const vitals = [];
        let hasError = false;

        $('.vital-input').each(function() {
            const val = $(this).val();
            const vitalId = $(this).data('vital-id');

            // Validation for empty
            if (val === '') {
                alert(`${getVitalName(vitalId)} cannot be empty`);
                hasError = true;
                return false;
            }

            // Validation for range
            const [min, max] = vitalRanges[vitalId] || [null, null];
            if (min !== null && (val < min || val > max)) {
                alert(`${getVitalName(vitalId)} must be between ${min} and ${max}`);
                hasError = true;
                return false;
            }

            vitals.push({
                vital_id: vitalId,
                value: val
            });
        });

        // ---- Add BMI explicitly ----
        const bmiVal = $('#vital-bmi').val();
        if (bmiVal === '' || isNaN(bmiVal)) {
            alert("BMI is missing. Please enter Height & Weight.");
            return;
        }
        vitals.push({
            vital_id: 1, // BMI ID
            value: bmiVal
        });

        if (hasError) return;

        console.log("Patient ID:", patientId);
        console.log("Vitals array:", vitals);

        // Send to API
        $.ajax({
            url: baseUrl + "../opd/save_input_vitals.php",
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
                console.log("API response:", resp);
                if (resp.status === 'success') {
                    $('#vital-status').removeClass('text-danger').text('Vitals saved successfully!')
                        .fadeIn().delay(2000).fadeOut();
                } else {
                    $('#vital-status').addClass('text-danger').text(resp.message ||
                            'Failed to save vitals')
                        .fadeIn().delay(2000).fadeOut();
                }
            },
            error: function(xhr) {
                console.error(xhr.responseText);
                $('#vital-status').addClass('text-danger').text('Failed to save vitals')
                    .fadeIn().delay(2000).fadeOut();
            }
        });
    });

    // Initial load
    loadTodayClients();
    </script>

</body>

</html>