<?php
date_default_timezone_set('Africa/Kigali');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Appointment Manager</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
</head>

<body class="p-3">

    <div class="container">
        <h4 class="mb-4">📅 Manage Appointments</h4>

        <!-- Appointment Form -->
        <form id="appointmentForm" class="card p-3 shadow-sm mb-4">
            <!-- Hidden Fields -->
            <input type="hidden" id="client_id" name="client_id"
                value="<?= isset($_GET['client_id']) ? htmlspecialchars($_GET['client_id']) : '' ?>">
            <input type="hidden" id="date" name="date" value="<?= date('Y-m-d') ?>">
            <input type="hidden" id="service" name="service" value="10">

            <div class="row align-items-end g-2">
                <!-- Appointment Date -->
                <div class="col-md-4">
                    <label for="app_date" class="form-label fw-semibold">Date</label>
                    <input type="date" name="app_date" id="app_date" class="form-control form-control-sm" required>
                </div>

                <!-- Comorbidity Dropdown -->
                <div class="col-md-4">
                    <label for="comorbidity" class="form-label fw-semibold">Comorbidity</label>
                    <select name="comorbidity" id="comorbidity" class="form-control">
                        <option value="">Select Comorbidity</option>
                        <option value="2">Diabetes</option>
                        <option value="3">Hypertension</option>
                        <option value="1">Asthma</option>
                    </select>



                </div>

                <!-- Submit Button -->
                <div class="col-md-4">
                    <button type="submit" class="btn btn-success btn-sm w-100" id="submitBtn">✅ Book</button>
                </div>
            </div>
        </form>



        <!-- Output Message -->
        <div id="output" class="alert mt-3" style="display: none;"></div>


        <hr>

        <!-- Tabs -->
        <ul class="nav nav-tabs" id="appointmentTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" id="today-tab" data-bs-toggle="tab" data-bs-target="#today"
                    type="button" role="tab">Today</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="missed-tab" data-bs-toggle="tab" data-bs-target="#missed" type="button"
                    role="tab">Missed</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="all-tab" data-bs-toggle="tab" data-bs-target="#all" type="button"
                    role="tab">All</button>
            </li>
        </ul>

        <div class="tab-content mt-3">
            <div class="tab-pane fade show active" id="today" role="tabpanel">
                <?php include 'today_appointments.php'; ?>
            </div>
            <div class="tab-pane fade" id="missed" role="tabpanel">
                <?php include 'missed_appointments.php'; ?>
            </div>
            <div class="tab-pane fade" id="all" role="tabpanel">
                <?php include 'all_appointments.php'; ?>
            </div>
        </div>
    </div>


    <!-- Bootstrap JS -->
    <script src=" https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js">
    </script>

    <!-- Appointment Logic -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('appointmentForm');
            const output = document.getElementById('output');
            const submitBtn = document.getElementById('submitBtn');

            if (!form || !output || !submitBtn) {
                console.error('Required DOM elements not found.');
                return;
            }

            form.addEventListener('submit', async function(e) {
                e.preventDefault();

                // Clear previous messages
                output.style.display = 'none';
                output.innerText = '';
                output.className = '';

                // Get trimmed input values
                const client_id = (document.getElementById('client_id')?.value || '').trim();
                const date = (document.getElementById('date')?.value || '').trim();
                const service = (document.getElementById('service')?.value || '').trim();
                const app_date = (document.getElementById('app_date')?.value || '').trim();
                const comorbidity = (document.getElementById('comorbidity')?.value || '').trim();

                console.log('Selected comorbidity value:', comorbidity);

                // Validate all fields
                if (!client_id) return showError('Client ID is missing.');
                if (!date) return showError('Date is missing.');
                if (!service) return showError('Service is missing.');
                if (!app_date) return showError('Please select an appointment date.');
                if (!comorbidity) return showError('Please select a comorbidity.');

                const appointment = app_date + " 10:00:00";
                const message =
                    `Your appointment for service ${service} is confirmed on ${appointment}.`;

                const payload = {
                    client_id,
                    date,
                    service,
                    app_date,
                    message,
                    sender: "Medisoft",
                    comorbidity
                };

                // Disable button during request
                submitBtn.disabled = true;
                submitBtn.innerText = '⏳ Booking...';

                try {
                    const res = await fetch('../detail/get-phone.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });

                    if (!res.ok) throw new Error(`HTTP error! Status: ${res.status}`);

                    const data = await res.json();

                    output.style.display = 'block';

                    if (data.status) {
                        output.innerText = data.status;
                        output.className = 'alert alert-success mt-3';
                    } else {
                        output.innerText = data.error || 'Unknown error occurred.';
                        output.className = 'alert alert-danger mt-3';
                    }
                } catch (err) {
                    console.error('Request failed:', err);
                    showError('Failed to send request.');
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.innerText = '✅ Book';
                }

                function showError(msg) {
                    output.style.display = 'block';
                    output.innerText = msg;
                    output.className = 'alert alert-warning mt-3';
                }
            });
        });
    </script>







</body>

</html>