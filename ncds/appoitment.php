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
    box-shadow: 0 0.75rem 1.5rem rgba(0,0,0,0.15);
  }
  .gradient-1 { background: linear-gradient(135deg, #4e73df, #224abe); color: #fff; }
  .gradient-2 { background: linear-gradient(135deg, #EA5E22FF, #EA5E22FF); color: #fff; }
  .gradient-3 { background: linear-gradient(135deg, #7D8586FF, #7D8586FF); color: #fff; }
  .gradient-4 { background: linear-gradient(135deg, #E80707FF, #E80707FF); color: #fff; }
  .icon-xl { font-size: 2.25rem; }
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
        <form class="d-flex" action="ncds/appointment.php" method="post" onsubmit="setTodayDate()">
            <!-- Hidden Inputs -->
            <input type="hidden" name="client_id" value="<?= isset($_GET['client_id']) ? htmlspecialchars($_GET['client_id']) : '' ?>">
            <input type="hidden" name="date" value="<?= isset($_GET['date']) ? htmlspecialchars($_GET['date']) : '' ?>">
            <input type="hidden" name="service" value="10">
            <input type="hidden" name="today_date" id="today_date">

            <!-- Visible Inputs -->
            <div class="mx-2">
                <label for="cormobidity" class="form-label"><b>Comorbidity</b></label>
                <select name="cormobidity" id="cormobidity" class="form-control" required>
                    <option value="" disabled selected>Select Comorbidity</option>
                    <option value="diabetes">Diabetes</option>
                    <option value="hypertension">Hypertension</option>
                    <option value="asthma">Asthma</option>
                </select>
            </div>

            <div class="mx-2">
                <label for="app_date" class="form-label"><b>Appointment Date</b></label>
                <input type="date" name="app_date" id="app_date" class="form-control" required>
            </div>

            <!-- Buttons -->
            <div class="btn-group-vertical mx-3">
                <button type="submit" class="btn btn-success my-2">45 SMS</button>
                <button type="submit" class="btn btn-success my-2">6 last missed SMS</button>
                <button type="submit" class="btn btn-success my-2">2 more missed</button>
            </div>
        </form>
    </div>

    <!-- Right Side: Table -->
    <div class="col-md-7" style="overflow-y: auto; height: 380px;">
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
                            <button type="submit" class="btn btn-danger">SMS</button>
                        </form>
                    </td>
                </tr>
                <!-- Repeat rows as needed -->
            </tbody>
        </table>
    </div>
</div>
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
<script>
  // Future: fetch live data via AJAX and update counts/tables
</script>
