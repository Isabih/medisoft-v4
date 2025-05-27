<?php
// nurse-dashboard.php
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
  .gradient-2 { background: linear-gradient(135deg, #1cc88a, #17a673); color: #fff; }
  .gradient-3 { background: linear-gradient(135deg, #36b9cc, #2c9faf); color: #fff; }
  .gradient-4 { background: linear-gradient(135deg, #f6c23e, #dda20a); color: #fff; }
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
            <h6 class="mb-1">NCDs</h6>
            <h2 class="fw-bold mb-0">248</h2>
            <small>Year 2025</small>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="card gradient-2 card-hover h-100">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:calendar-check" data-inline="false"></span>
          <div>
            <h6 class="mb-1">Appointments</h6>
            <h2 class="fw-bold mb-0">32</h2>
            <small><?= date('Y-m-d') ?></small>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="card gradient-3 card-hover h-100">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:alert-circle-outline" data-inline="false"></span>
          <div>
            <h6 class="mb-1">Missed Yesterday</h6>
            <h2 class="fw-bold mb-0">5</h2>
            <small>Appointments</small>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="card gradient-4 card-hover h-100">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:pill" data-inline="false"></span>
          <div>
            <h6 class="mb-1">Drug Shortage</h6>
            <h2 class="fw-bold mb-0">3 Items</h2>
            <small>Low Stock</small>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Content -->
  <div class="row g-4">
    <!-- Left: Drugs Low in Stock -->
    <div class="col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-header bg-light">
          <span class="iconify me-2" data-icon="mdi:medicine-box-outline" data-inline="false"></span>
          Drugs Low in Stock
        </div>
        <ul class="list-group list-group-flush">
          <li class="list-group-item">Metformin</li>
          <li class="list-group-item">Lisinopril</li>
          <li class="list-group-item">Atorvastatin</li>
          <li class="list-group-item">Aspirin</li>
          <li class="list-group-item">Hydrochlorothiazide</li>
        </ul>
      </div>
    </div>

    <!-- Right: Appointments Table -->
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header bg-light">
          <span class="iconify me-2" data-icon="mdi:account-group-outline" data-inline="false"></span>
          Upcoming Appointments
        </div>
        <div class="table-responsive">
          <table class="table mb-0 align-middle">
            <thead class="table-light">
              <tr>
                <th>Name</th>
                <th>Checkup</th>
                <th>Last Time</th>
                <th>Drug</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php
                // Sample data; replace with real query loop
                $patients = [
                  ['John Doe','Annual','2025-05-15','Metformin'],
                  ['Jane Smith','Quarterly','2025-05-10','Aspirin'],
                  ['Bob Johnson','Monthly','2025-05-01','Lisinopril'],
                  ['Alice Williams','Annual','2025-04-20','Atorvastatin'],
                  ['Michael Brown','Biannual','2025-03-30','Hydrochlorothiazide'],
                ];
                foreach($patients as $p){
                  echo "<tr>
                          <td>{$p[0]}</td>
                          <td>{$p[1]}</td>
                          <td>{$p[2]}</td>
                          <td>{$p[3]}</td>
                          <td><button class=\"btn btn-sm btn-primary\">View</button></td>
                        </tr>";
                }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Optional JS for hover effects etc. -->
<script>
  // Future: fetch live data via AJAX and update counts/tables
</script>
