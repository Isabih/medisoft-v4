<?php
require_once __DIR__ . '/../../link2.php';
// Get current date for "Today" calculations
$currentDate = date('Y-m-d');
$currentDateDisplay = date('d/m/Y');
$todayFormatted = date('M d, Y');

// Initialize filter values (these would come from POST/GET in production)
$fromDate = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$toDate = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
// get hc from address table
$db = (new Database())->connect();
$add = $db->prepare("SELECT hc FROM address WHERE address_id = 1");
$add->execute();
$address = $add->fetch(PDO::FETCH_ASSOC);


$facilityName = $address['hc'] . ' Health Center';

// Format dates for display (dd/mm/yyyy)
$fromDateDisplay = DateTime::createFromFormat('Y-m-d', $fromDate)->format('d/m/Y');
$toDateDisplay = DateTime::createFromFormat('Y-m-d', $toDate)->format('d/m/Y');

$metricsData = [
    'total_patients' => ['total' => 0, 'today' => 0],
    'opd_patients' => ['total' => 0, 'today' => 0],
    'lab_exams' => ['total' => 0, 'today' => 0],
    'pharmacy' => ['total' => 0, 'today' => 0],
    'imci_visits' => ['total' => 0, 'today' => 0],
    'sales_invoices' => ['total' => 0, 'today' => 0],
    'maternity_visits' => ['total' => 0, 'today' => 0],
    'anc_visits' => ['total' => 0, 'today' => 0],
    'family_planning' => ['total' => 0, 'today' => 0],
    'mental_health' => ['total' => 0, 'today' => 0],
    'ncds_management' => ['total' => 0, 'today' => 0],
    'ipd_visits' => ['total' => 0, 'today' => 0],
    'dentistry' => ['total' => 0, 'today' => 0],
    'transfer' => ['total' => 0, 'today' => 0],
    'ophthalmology' => ['total' => 0, 'today' => 0]
];


// Get the current request path and adjust API base path accordingly
$serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$apiBaseUrl = $isHttps . '://' . $serverName;
$base_url = $apiBaseUrl . '/hie/medisoft/app/api/patients/';
$apiPatientMetricsUrl =  $base_url . '/patientMetrics.php';
$apiServiceMetricsUrl = $base_url . '/serviceMetrics.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
    <title>Usage Metrics Dashboard</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        background-position: center;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        min-height: 100vh;
    }

    .dashboard-container {
        background: rgba(255, 255, 255, 0.95);
        border-radius: 15px;
        padding: 25px;
        margin: 20px auto;
        max-width: 1400px;
        min-height: calc(90vh - 30px);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        margin-left: 240px;
    }

    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 15px;
        text-align: center;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* Facility display as logo section */
    .facility-logo {
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .facility-logo-name {
        font-size: 1.3rem;
        font-weight: 700;
        letter-spacing: 0.5px;
    }

    .filter-bar {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .form-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: #6c757d;
        margin-bottom: 4px;
    }

    .form-control,
    .form-select {
        font-size: 0.85rem;
        padding: 6px 10px;
        border-radius: 6px;
    }

    .btn-sm-custom {
        padding: 6px 12px;
        font-size: 0.85rem;
        font-weight: 500;
    }

    .stat-card {
        background: #fff;
        border-radius: 10px;
        padding: 15px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        position: relative;
        height: 100%;
        transition: transform 0.2s, box-shadow 0.2s;
        border-left: 4px solid;
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
    }

    .stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        position: absolute;
        right: 15px;
        top: 15px;
        font-size: 18px;
    }

    .stat-title {
        font-size: 0.7rem;
        color: #6c757d;
        text-transform: uppercase;
        font-weight: 600;
        letter-spacing: 0.5px;
        margin-bottom: 5px;
        padding-right: 50px;
    }

    .stat-value {
        font-size: 1.75rem;
        font-weight: 700;
        color: #2c3e50;
        margin: 3px 0;
    }

    .stat-today {
        font-size: 0.75rem;
        font-weight: 600;
        margin-top: 5px;
    }

    /* Add loading skeleton style */
    .stat-value.loading {
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 100%;
        animation: loading 1.5s infinite;
        min-height: 1.75rem;
        border-radius: 4px;
    }

    @keyframes loading {
        0% {
            background-position: 200% 0;
        }

        100% {
            background-position: -200% 0;
        }
    }

    /* Border colors */
    .border-red {
        border-left-color: #dc3545;
    }

    .border-cyan {
        border-left-color: #17a2b8;
    }

    .border-yellow {
        border-left-color: #ffc107;
    }

    .border-green {
        border-left-color: #28a745;
    }

    .border-blue {
        border-left-color: #0d6efd;
    }

    .border-dark {
        border-left-color: #212529;
    }

    .border-pink {
        border-left-color: #e83e8c;
    }

    .border-gray {
        border-left-color: #6c757d;
    }

    .border-teal {
        border-left-color: #20c997;
    }

    .border-orange {
        border-left-color: #fd7e14;
    }

    /* Icon backgrounds */
    .bg-red {
        background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    }

    .bg-cyan {
        background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    }

    .bg-yellow {
        background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
    }

    .bg-green {
        background: linear-gradient(135deg, #28a745 0%, #218838 100%);
    }

    .bg-blue {
        background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
    }

    .bg-dark-gradient {
        background: linear-gradient(135deg, #343a40 0%, #212529 100%);
    }

    .bg-pink {
        background: linear-gradient(135deg, #e83e8c 0%, #c2185b 100%);
    }

    .bg-gray {
        background: linear-gradient(135deg, #6c757d 0%, #545b62 100%);
    }

    .bg-teal {
        background: linear-gradient(135deg, #20c997 0%, #17a589 100%);
    }

    .bg-orange {
        background: linear-gradient(135deg, #fd7e14 0%, #e8590c 100%);
    }

    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 15px;
    }

    /* Add error message styling */
    .alert-error {
        display: none;
        margin-bottom: 20px;
    }

    @media (max-width: 768px) {
        .dashboard-container {
            margin: 10px;
            padding: 15px;
        }

        .stat-value {
            font-size: 1.5rem;
        }

        .metrics-grid {
            grid-template-columns: 1fr;
        }

        .facility-logo-name {
            font-size: 1.1rem;
        }
    }

    @media (min-width: 1200px) {
        .metrics-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    </style>
</head>

<body>

            <!-- Facility display as logo section instead of with dates -->
            <div class="facility-logo d-flex align-items-center justify-content-between">
                <div class="facility-logo-name d-flex align-items-center">
                    <i class="bi bi-building me-2"></i>
                    <?php echo htmlspecialchars($facilityName); ?>
                </div>
                <div id="dashboard-date-range" class="text-white px-3 py-1 rounded"
                    style="background-color: #0d6efd; font-size: 0.9em; text-align: center;">
                    <!-- Date range will be displayed here -->
                </div>
            </div>




            <!-- Add error alert container -->
            <div id="errorAlert" class="alert alert-danger alert-error" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <span id="errorMessage"></span>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
                <form method="GET" action="" id="filterForm">
                    <div class="row g-2 align-items-end">
                        <div class="col-lg-3 col-md-4 col-sm-6">
                            <label for="from_date" class="form-label">
                                <i class="bi bi-calendar-event"></i> From Date
                            </label>
                            <input type="date" name="from_date" id="from_date" class="form-control"
                                value="<?php echo htmlspecialchars($fromDate); ?>" required>
                        </div>

                        <div class="col-lg-3 col-md-4 col-sm-6">
                            <label for="to_date" class="form-label">
                                <i class="bi bi-calendar-check"></i> To Date
                            </label>
                            <input type="date" name="to_date" id="to_date" class="form-control"
                                value="<?php echo htmlspecialchars($toDate); ?>" required>
                        </div>

      <div class="col-md-1">
        <button class="btn btn-primary w-100">
          <i class="bi bi-funnel"></i> Filter
        </button>
      </div>

      <div class="col-md-3 ms-auto">
        <select class="form-select">
          <option>Select District</option>
        </select>
      </div>

            <!-- Metrics Grid -->
            <div class="metrics-grid">
                <!-- Total Patients Received -->
                <div class="stat-card border-red">
                    <div class="stat-title">Total Patient Received</div>
                    <div class="stat-value" id="total_patients">-</div>
                    <div class="stat-today text-danger">
                        <span id="total_patients_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-red">
                        <i class="bi bi-hospital"></i>
                    </div>
                </div>

                <!-- OPD Patients -->
                <div class="stat-card border-cyan">
                    <div class="stat-title">Total OPD Patients</div>
                    <div class="stat-value" id="opd_patients">-</div>
                    <div class="stat-today text-info">
                        <span id="opd_patients_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-cyan">
                        <i class="bi bi-stethoscope"></i>
                    </div>
                </div>

                <!-- Lab Exams -->
                <div class="stat-card border-yellow">
                    <div class="stat-title">Total Lab Exams</div>
                    <div class="stat-value" id="lab_exams">-</div>
                    <div class="stat-today text-warning">
                        <span id="lab_exams_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-yellow">
                        <i class="bi bi-beaker"></i>
                    </div>
                </div>

                <!-- Pharmacy Dispensed -->
                <div class="stat-card border-green">
                    <div class="stat-title">Total Pharmacy Dispensed</div>
                    <div class="stat-value" id="pharmacy">-</div>
                    <div class="stat-today text-success">
                        <span id="pharmacy_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-green">
                        <i class="bi bi-capsule"></i>
                    </div>
                </div>

                <!-- IMCI Visits -->
                <div class="stat-card border-blue">
                    <div class="stat-title">IMCI Visits</div>
                    <div class="stat-value" id="imci_visits">-</div>
                    <div class="stat-today text-primary">
                        <span id="imci_visits_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-blue">
                        <i class="bi bi-person-check"></i>
                    </div>
                </div>

                <!-- Sales Invoices -->
                <div class="stat-card border-dark">
                    <div class="stat-title">Sales Invoices</div>
                    <div class="stat-value" id="sales_invoices">-</div>
                    <div class="stat-today text-dark">
                        <span id="sales_invoices_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-dark-gradient">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>

                <!-- Maternity Visits -->
                <div class="stat-card border-pink">
                    <div class="stat-title">Maternity Visits</div>
                    <div class="stat-value" id="maternity_visits">-</div>
                    <div class="stat-today text-danger">
                        <span id="maternity_visits_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-pink">
                        <i class="bi bi-gender-female"></i>
                    </div>
                </div>

                <!-- ANC Visits -->
                <div class="stat-card border-gray">
                    <div class="stat-title">ANC Visits</div>
                    <div class="stat-value" id="anc_visits">-</div>
                    <div class="stat-today text-secondary">
                        <span id="anc_visits_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-gray">
                        <i class="bi bi-people"></i>
                    </div>
                </div>

                <!-- Family Planning -->
                <div class="stat-card border-teal">
                    <div class="stat-title">Family Planning</div>
                    <div class="stat-value" id="family_planning">-</div>
                    <div class="stat-today text-info">
                        <span id="family_planning_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-teal">
                        <i class="bi bi-heart"></i>
                    </div>
                </div>

                <!-- Mental Health Care -->
                <div class="stat-card border-orange">
                    <div class="stat-title">Mental Health Care</div>
                    <div class="stat-value" id="mental_health">-</div>
                    <div class="stat-today text-warning">
                        <span id="mental_health_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-orange">
                        <i class="bi bi-brain"></i>
                    </div>
                </div>

                <!-- NCDs Management -->
                <div class="stat-card border-cyan">
                    <div class="stat-title">NCDs Management</div>
                    <div class="stat-value" id="ncds_management">-</div>
                    <div class="stat-today text-info">
                        <span id="ncds_management_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-cyan">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </div>
                </div>

                <!-- IPD Visits -->
                <div class="stat-card border-blue">
                    <div class="stat-title">IPD Visits</div>
                    <div class="stat-value" id="ipd_visits">-</div>
                    <div class="stat-today text-primary">
                        <span id="ipd_visits_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-blue">
                        <i class="bi bi-hospital-fill"></i>
                    </div>
                </div>
                <!-- Dentistry -->
                <div class="stat-card border-green">
                    <div class="stat-title">Dentistry</div>
                    <div class="stat-value" id="dentistry">-</div>
                    <div class="stat-today text-success">
                        <span id="dentistry_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-green">
                        <i class="bi bi-tooth"></i>
                    </div>
                </div>
                <!-- Transfer -->
                <div class="stat-card border-purple">
                    <div class="stat-title">INTERNAL Transfer</div>
                    <div class="stat-value" id="transfer">-</div>
                    <div class="stat-today text-info">
                        <span id="transfer_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-purple">
                        <i class="bi bi-arrow-right-circle"></i>
                    </div>
                </div>
                <!-- Ophthalmology -->
                <div class="stat-card border-pink">
                    <div class="stat-title">Ophthalmology</div>
                    <div class="stat-value" id="ophthalmology">-</div>
                    <div class="stat-today text-danger">
                        <span id="ophthalmology_today">0</span> <?php echo htmlspecialchars($todayFormatted); ?>
                    </div>
                    <div class="stat-icon bg-pink">
                        <i class="bi bi-eye-fill"></i>
                    </div>
                </div>

            </div>
        </div>
    </div>
  </div>

  <!-- STAT CARDS -->
  <div class="row g-4 bg-light">

    <!-- CARD -->
    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Total Patient Received</div>
        <div class="stat-value">1,384.0</div>
        <div class="stat-today text-danger">30.0 Today</div>
        <div class="stat-icon bg-danger">
          <i class="bi bi-hospital"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Total OPD Patients</div>
        <div class="stat-value">710</div>
        <div class="stat-today text-success">23 Today</div>
        <div class="stat-icon bg-info">
          <i class="bi bi-stethoscope"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Total Lab Exams</div>
        <div class="stat-value">610</div>
        <div class="stat-today text-warning">0 Today</div>
        <div class="stat-icon bg-warning">
          <i class="bi bi-beaker"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Total Pharmacy Dispensed</div>
        <div class="stat-value">935</div>
        <div class="stat-today text-success">0 Today</div>
        <div class="stat-icon bg-success">
          <i class="bi bi-capsule"></i>
        </div>
      </div>
    </div>

    <!-- SECOND ROW -->
    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">IMCI Visits</div>
        <div class="stat-value">195</div>
        <div class="stat-today text-primary">7 Today</div>
        <div class="stat-icon bg-primary">
          <i class="bi bi-person"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Sales Invoices</div>
        <div class="stat-value">1,556</div>
        <div class="stat-today text-dark">31 Today</div>
        <div class="stat-icon bg-dark">
          <i class="bi bi-receipt"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">Maternity Visits</div>
        <div class="stat-value">3</div>
        <div class="stat-today text-danger">0 Today</div>
        <div class="stat-icon bg-pink" style="background:#e83e8c">
          <i class="bi bi-gender-female"></i>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="stat-card">
        <div class="stat-title">ANC Visits</div>
        <div class="stat-value">36</div>
        <div class="stat-today text-muted">0 Today</div>
        <div class="stat-icon bg-secondary">
          <i class="bi bi-heart-pulse"></i>
        </div>
      </div>
    </div>

  </div>
</div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    const API_PATIENT_METRICS = "<?= $apiPatientMetricsUrl ?>";
    const API_SERVICE_METRICS = "<?= $apiServiceMetricsUrl ?>";

    // Map service group names from API to dashboard element IDs
    const serviceKeyMap = {
        'OPD': 'opd_patients',
        'LABORATORY': 'lab_exams', // Laboratory included
        'PHARMACY': 'pharmacy', // Pharmacy included
        'IMCI': 'imci_visits',
        'MATERNITY': 'maternity_visits',
        'ANC': 'anc_visits',
        'FAMILY PLANNING': 'family_planning',
        'MENTAL HEALTH': 'mental_health',
        'NCDS MANAGEMENT': 'ncds_management',
        'IPD': 'ipd_visits',
        'DENTISTRY': 'dentistry',
        'TRANSFER': 'transfer',
        'OPHTALMOLOGY': 'ophthalmology'
    };

    // Load metrics from APIs
    async function loadMetrics() {
        const fromDate = document.getElementById('from_date').value;
        const toDate = document.getElementById('to_date').value;

        if (fromDate && toDate && fromDate > toDate) {
            showError('From Date cannot be later than To Date');
            return;
        }

        showLoadingState();
        hideError();

        // Update date range display
        const el = document.getElementById('dashboard-date-range');
        if (el) {
            if (fromDate && toDate) {
                el.textContent = `From ${fromDate} to ${toDate}`;
            } else if (fromDate) {
                el.textContent = `From ${fromDate}`;
            } else if (toDate) {
                el.textContent = `Up to ${toDate}`;
            } else {
                el.textContent = '';
            }
        }

        try {
            const [patientResp, serviceResp] = await Promise.all([
                fetch(`${API_PATIENT_METRICS}?from_date=${fromDate}&to_date=${toDate}`),
                fetch(`${API_SERVICE_METRICS}?from_date=${fromDate}&to_date=${toDate}`)
            ]);

            if (!patientResp.ok) throw new Error(`Patient API error: ${patientResp.status}`);
            if (!serviceResp.ok) throw new Error(`Service API error: ${serviceResp.status}`);

            const patientData = await patientResp.json();
            const serviceData = await serviceResp.json();

            mapDataToDashboard(patientData, serviceData);

        } catch (err) {
            console.error('Error loading metrics:', err);
            showError('Failed to load metrics: ' + err.message);
        }
    }


    // Show loading placeholder
    function showLoadingState() {
        document.querySelectorAll('.stat-value').forEach(el => {
            if (el.id) el.textContent = '-';
        });
    }


    // Hide error alert
    function hideError() {
        const errorAlert = document.getElementById('errorAlert');
        if (errorAlert) errorAlert.style.display = 'none';
    }

    // Show error alert
    function showError(message) {
        const errorAlert = document.getElementById('errorAlert');
        const errorMessage = document.getElementById('errorMessage');
        if (errorAlert && errorMessage) {
            errorMessage.textContent = message;
            errorAlert.style.display = 'block';
        }
    }

    // Map API data to dashboard elements
    function mapDataToDashboard(patientData, serviceData) {
        // Patient totals
        if (patientData.metrics) {
            setText('total_patients', patientData.metrics.total_patients_range ?? 0);
            setText('total_patients_today', patientData.metrics.total_patients_today ?? 0);
        }

        // Service metrics
        if (serviceData.services && Array.isArray(serviceData.services)) {
            const serviceMap = {};
            serviceData.services.forEach(s => {
                if (s.service) serviceMap[s.service.toUpperCase()] = s; // <-- FIXED
            });

            Object.entries(serviceKeyMap).forEach(([apiKey, elementId]) => {
                const service = serviceMap[apiKey.toUpperCase()]; // match 'service' field
                setText(elementId, service?.total_patients_range ?? 0);
                setText(elementId + '_today', service?.total_patients_today ?? 0);
            });

            // Sales invoices default to 0
            setText('sales_invoices', 0);
            setText('sales_invoices_today', 0);
        }
    }


    // Safely set text for an element
    function setText(id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value.toLocaleString ? value.toLocaleString() : value;
    }

    // Reload metrics without refreshing page
    function reloadStats() {
        const fromInput = document.getElementById('from_date');
        const toInput = document.getElementById('to_date');

        // Get today in YYYY-MM-DD format
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0'); // months are 0-based
        const dd = String(today.getDate()).padStart(2, '0');

        const todayStr = `${yyyy}-${mm}-${dd}`;
        const firstOfMonth = `${yyyy}-${mm}-01`;

        // Reset input fields to default month range
        if (fromInput) fromInput.value = firstOfMonth;
        if (toInput) toInput.value = todayStr;

        // Reset dashboard numbers while fetching new data
        document.querySelectorAll('.stat-value').forEach(el => el.textContent = '-');

        // Reload metrics
        loadMetrics();
    }



    // Date validation on form submit
    document.getElementById('filterForm').addEventListener('submit', function(e) {
        const fromDate = document.getElementById('from_date').value;
        const toDate = document.getElementById('to_date').value;
        if (fromDate && toDate && fromDate > toDate) {
            e.preventDefault();
            alert('From Date cannot be later than To Date');
        }
    });

    // Load metrics when page loads
    document.addEventListener('DOMContentLoaded', loadMetrics);
    </script>


</body>

</html>
