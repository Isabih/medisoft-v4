<?php
// appointment.php
?>

<!-- Bootstrap & Iconify -->
<script src="https://code.iconify.design/2/2.2.1/iconify.min.js"></script>

<style>
    .card-hover {
        transition: transform .3s ease, box-shadow .3s ease;
    }

    .card-hover:hover {
        transform: translateY(-6px);
        box-shadow: 0 0.75rem 1.5rem rgba(0, 0, 0, 0.15);
    }

    .gradient-1 {
        background: linear-gradient(135deg, #4e73df, #224abe);
        color: #fff;
    }

    .gradient-2 {
        background: linear-gradient(135deg, #EA5E22FF, #EA5E22FF);
        color: #fff;
    }

    .gradient-3 {
        background: linear-gradient(135deg, #7D8586FF, #7D8586FF);
        color: #fff;
    }

    .gradient-4 {
        background: linear-gradient(135deg, #E80707FF, #E80707FF);
        color: #fff;
    }

    .icon-xl {
        font-size: 2.25rem;
    }
</style>

<div class="container-fluid py-4">
    <!-- Top Summary Cards -->
    <div class="row g-4 mb-5">
        <div class="col-lg-3 col-md-6">
            <div class="card gradient-1 card-hover h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="iconify icon-xl me-3" data-icon="mdi:heart-pulse" data-inline="false"></span>
                    <div>
                        <h6 class="mb-1">diabetes</h6>
                        <h2 class="fw-bold mb-0">24</h2>
                        <h5>people</h5>
                        <!-- <small>Year 2025</small> -->
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card gradient-2 card-hover h-100">
                <div class="card-body d-flex align-items-center">
                    <span class='fas fa-chart-area' style='font-size:48px'></span>&nbsp;
                    <div>
                        <h6 class="mb-1">hypertansion</h6>
                        <h2 class="fw-bold mb-0">32</h2>
                        <h5>people</h5>
                        <!-- <small><?= date('Y-m-d') ?></small> -->
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card gradient-3 card-hover h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="fa fa-stethoscope" data-icon="mdi:pill" data-inline="false" style="font-size:45px;"></span>&nbsp;
                    <div>
                        <h6 class="mb-1">asthma</h6>
                        <h2 class="fw-bold mb-0">5 people</h2>
                        <h5>people</h5>
                        <!-- <small>Appointments</small> -->
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card gradient-4 card-hover h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="fa fa-heartbeat" data-icon="mdi:heart-pulse" data-inline="false" style="font-size:45px;"></span>
                    <div>
                        <h7 class="mb-1">heart failure</h7>
                        <h2 class="fw-bold mb-0">20</h2>
                        <h5>people</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content (Initially Hidden) -->
    <div id="mainContent" class="row" style="display:none; margin-top: 20px;">

        <!-- Left Side: Form -->
        <div class="col-md-5">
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

                        <div class="mx-4">
                            <form class="d-flex" action="ncds/appointment.php" method="post" onsubmit="setTodayDate()">
                                <!-- Hidden Inputs -->
                                <input type="hidden" name="client_id" value="<?= isset($_GET['client_id']) ? htmlspecialchars($_GET['client_id']) : '' ?>">
                                <input type="hidden" name="date" value="<?= isset($_GET['date']) ? htmlspecialchars($_GET['date']) : '' ?>">
                                <input type="hidden" name="service" value="10">
                                <input type="hidden" name="today_date" id="today_date">
                                <input type="text" name="cormobidity" id="cormobidity">

                                <!-- Visible Inputs -->

                                <!-- <label for="cormobidity" class="form-label ">Comorbidity</label>
                                <select name="cormobidity" id="cormobidity" class="form-control" required>
                                    <option value="" disabled selected>Select Comorbidity</option>
                                    <option value="diabetes">Diabetes</option>
                                    <option value="hypertension">Hypertension</option>
                                    <option value="asthma">Asthma</option>
                                </select> -->
                        </div>

                        <!-- Submit Button -->
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-success btn-sm w-150" id="submitBtn">✅ Book</button>
                        </div>
                    </div>
                </form>
                <!-- Output Message -->
                <div id="output" class="alert mt-3" style="display: none;"></div>
            </div>


            <!-- <div class="mx-2">
                <label for="app_date" class="form-label"><b>Appointment Date</b></label>
                <input type="date" name="app_date" id="app_date" class="form-control" required>
            </div> -->

            <!-- Buttons -->
            <!-- <div class="btn-group-vertical mx-3">
                <button type="submit" class="btn btn-success my-2">45 SMS</button>
                <button type="submit" class="btn btn-success my-2">6 last missed SMS</button>
                <button type="submit" class="btn btn-success my-2">2 more missed</button>
            </div> -->
            </form>
        </div>

        <!-- Right Side: Table -->
        <div class="col-md-5" style="overflow-y: auto; height: 380px;">
            <h5 class="text-center mb-3"><b>Appointment List</b></h5>
            <table class="table table-striped table-bordered">
                <thead style="background-color: aliceblue;">
                    <tr>
                        <th>Clients</th>
                        <th>Checkup</th>
                        <th>Last Time</th>
                        <th>Disease</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Example Data (Can be dynamic from PHP) -->
                    <tr>
                        <td>John</td>
                        <td>1 month</td>
                        <td>2025-04-22</td>
                        <td>Hypertension</td>
                        <td>
                            <form action="send_sms.php" method="post">
                                <input type="hidden" name="client_name" value="John">
                                <input type="hidden" name="phone_number" value="+1234567892">
                                <button type="submit" class="btn btn-danger">Messege</button>
                            </form>
                        </td>
                    </tr>
                    <!-- Repeat rows as needed -->
                </tbody>
            </table>
        </div>


        <hr>
        <!-- Tabs -->
        <!-- Tabs Section -->
<div class="col-md-12 mt-5">
    <ul class="nav nav-tabs" id="appointmentTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="today-tab" data-bs-toggle="tab" data-bs-target="#today"
                type="button" role="tab">Today</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="missed-tab" data-bs-toggle="tab" data-bs-target="#missed"
                type="button" role="tab">Missed</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="all-tab" data-bs-toggle="tab" data-bs-target="#all"
                type="button" role="tab">All</button>
        </li>
    </ul>

    <!-- 👇 This creates space around the tab content -->
    <div class="tab-content p-4 bg-white border border-top-0 shadow-sm rounded-bottom">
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

    </div>
</div>
</div>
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
<script>
    function showMainContent(comorbidity) {
        document.getElementById('mainContent').style.display = 'flex';
        document.getElementById('cormobidity').value = comorbidity;
        setTodayDate(); // update hidden input
    }

    // Attach event listeners
    document.querySelector('.gradient-1').addEventListener('click', () => showMainContent('diabetes'));
    document.querySelector('.gradient-2').addEventListener('click', () => showMainContent('hypertension'));
    document.querySelector('.gradient-3').addEventListener('click', () => showMainContent('asthma'));
    document.querySelector('.gradient-4').addEventListener('click', () => showMainContent('heart failure'));
</script>
<!-- Optional JS for hover effects etc. -->
<!-- <script>
    const tabs = document.querySelectorAll('.nav-link');
  const panes = document.querySelectorAll('.tab-pane');

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      // Remove active state from all
      tabs.forEach(t => t.classList.remove('active'));
      panes.forEach(p => p.classList.remove('active'));

      // Add active state to current
      tab.classList.add('active');
      document.getElementById(tab.getAttribute('data-target')).classList.add('active');
    });
  });
</script> -->