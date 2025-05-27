<?php
// nurse-dashboard.php
?>

<div class="col-12">
    <!-- Top summary cards -->
    <div class="row mb-4">
        <!-- NCDs count -->
        <div class="col-md-3 mb-3">
            <div class="card text-white bg-primary h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">NCDs</h5>
                    <p class="display-6 mb-1">248</p>
                    <small>Year 2025</small>
                </div>
            </div>
        </div>
        <!-- Appointments today -->
        <div class="col-md-3 mb-3">
            <div class="card text-white bg-success h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Appointments</h5>
                    <p class="display-6 mb-1">32</p>
                    <small><?= date('Y-m-d') ?></small>
                </div>
            </div>
        </div>
        <!-- Missed yesterday -->
        <div class="col-md-3 mb-3">
            <div class="card text-white bg-warning h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Missed Yesterday</h5>
                    <p class="display-6 mb-1">5</p>
                    <small>Appointments</small>
                </div>
            </div>
        </div>
        <!-- Drug shortage alert -->
        <div class="col-md-3 mb-3">
            <div class="card text-white bg-danger h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Drug Shortage Alert</h5>
                    <p class="mb-2">3 items low in stock</p>
                    <ul class="mb-0 ps-3">
                        <li>Metformin</li>
                        <li>Aspirin</li>
                        <li>Atorvastatin</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content: shortage list + appointments table -->
    <div class="row">
        <!-- Left: Drugs low in stock -->
        <div class="col-md-4 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-exclamation-triangle me-2"></i>Drugs Low in Stock
                </div>
                <div class="list-group list-group-flush">
                    <div class="list-group-item">Metformin</div>
                    <div class="list-group-item">Lisinopril</div>
                    <div class="list-group-item">Atorvastatin</div>
                    <div class="list-group-item">Aspirin</div>
                    <div class="list-group-item">Hydrochlorothiazide</div>
                </div>
            </div>
        </div>

        <!-- Right: Appointments table -->
        <div class="col-md-8 mb-4">
            <div class="table-responsive shadow-sm rounded">
                <table class="table table-striped table-hover mb-0">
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
                        <tr>
                            <td>John Doe</td>
                            <td>Annual</td>
                            <td>2025-05-15</td>
                            <td>Metformin</td>
                            <td><button class="btn btn-sm btn-primary">View</button></td>
                        </tr>
                        <tr>
                            <td>Jane Smith</td>
                            <td>Quarterly</td>
                            <td>2025-05-10</td>
                            <td>Aspirin</td>
                            <td><button class="btn btn-sm btn-primary">View</button></td>
                        </tr>
                        <tr>
                            <td>Bob Johnson</td>
                            <td>Monthly</td>
                            <td>2025-05-01</td>
                            <td>Lisinopril</td>
                            <td><button class="btn btn-sm btn-primary">View</button></td>
                        </tr>
                        <tr>
                            <td>Alice Williams</td>
                            <td>Annual</td>
                            <td>2025-04-20</td>
                            <td>Atorvastatin</td>
                            <td><button class="btn btn-sm btn-primary">View</button></td>
                        </tr>
                        <tr>
                            <td>Michael Brown</td>
                            <td>Biannual</td>
                            <td>2025-03-30</td>
                            <td>Hydrochlorothiazide</td>
                            <td><button class="btn btn-sm btn-primary">View</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Optional JS for dynamic data loading -->
<script>
    // You can fetch real counts & lists via AJAX here and update textContent or innerHTML
</script>
