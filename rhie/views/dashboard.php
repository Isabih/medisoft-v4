<?php
require_once __DIR__ . '/../../link2.php';
// usage-metrics.php
// Session and authentication would go here
// session_start();
// if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

// Database connection would be initialized here
// require_once 'config/database.php';
// require_once 'backend-integration.php';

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
    <div class="container-fluid p-3">
        <div class="dashboard-container">
            <!-- Page Title -->
            <h1 class="page-title">
                <i class="bi bi-bar-chart-line-fill me-2"></i>
                Usage Metrics Dashboard
            </h1>

            <!-- Facility display as logo section instead of with dates -->
            <div class="facility-logo">
                <div class="facility-logo-name">
                    <i class="bi bi-building me-2"></i><?php echo htmlspecialchars($facilityName); ?>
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

                        <div class="col-lg-2 col-md-3 col-sm-6">
                            <button type="button" class="btn btn-primary w-100 btn-sm-custom" onclick="loadMetrics()">
                                <i class="bi bi-funnel"></i> Filter
                            </button>
                        </div>

                        <div class="col-lg-2 col-md-3 col-sm-6">
                            <button type="button" class="btn btn-info w-100 btn-sm-custom" onclick="reloadStats()">
                                <i class="bi bi-arrow-clockwise"></i> Reload
                            </button>
                        </div>
                    </div>
                </form>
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

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    const API_PATIENT_METRICS = "<?= $apiPatientMetricsUrl ?>";
    const API_SERVICE_METRICS = "<?= $apiServiceMetricsUrl ?>";

    async function loadMetrics() {
        const fromDate = document.getElementById('from_date').value;
        const toDate = document.getElementById('to_date').value;

        // Validate dates
        if (fromDate && toDate && fromDate > toDate) {
            showError('From Date cannot be later than To Date');
            return;
        }

        // Show loading state
        showLoadingState();
        hideError();

        try {
            console.log('[v0] Starting metrics load with dates:', fromDate, 'to', toDate);

            // Fetch both APIs in parallel
            const [patientResponse, serviceResponse] = await Promise.all([
                fetch(`${API_PATIENT_METRICS}?from_date=${fromDate}&to_date=${toDate}`),
                fetch(`${API_SERVICE_METRICS}?from_date=${fromDate}&to_date=${toDate}`)
            ]);

            console.log('[v0] Patient Metrics Response:', patientResponse.status);
            console.log('[v0] Service Metrics Response:', serviceResponse.status);

            const patientText = await patientResponse.text();
            const serviceText = await serviceResponse.text();

            console.log('[v0] Patient Metrics Response Text:', patientText);
            console.log('[v0] Service Metrics Response Text:', serviceText);

            console.log('[v0] Patient API URL Called:',
                `${API_PATIENT_METRICS}?from_date=${fromDate}&to_date=${toDate}`);
            console.log('[v0] Service API URL Called:',
                `${API_SERVICE_METRICS}?from_date=${fromDate}&to_date=${toDate}`);

            if (!patientResponse.ok) {
                console.error('[v0] ❌ PATIENT API FAILED');
                console.error('[v0] Status Code:', patientResponse.status);
                console.error('[v0] Status Text:', patientResponse.statusText);
                console.error('[v0] Response Body:', patientText);
                console.error('[v0] API URL:', `${API_PATIENT_METRICS}?from_date=${fromDate}&to_date=${toDate}`);
                throw new Error(
                    `Patient Metrics API error: ${patientResponse.status} ${patientResponse.statusText}`);
            }

            if (!serviceResponse.ok) {
                console.error('[v0] ❌ SERVICE API FAILED');
                console.error('[v0] Status Code:', serviceResponse.status);
                console.error('[v0] Status Text:', serviceResponse.statusText);
                console.error('[v0] Response Body:', serviceText);
                console.error('[v0] API URL:', `${API_SERVICE_METRICS}?from_date=${fromDate}&to_date=${toDate}`);
                throw new Error(
                    `Service Metrics API error: ${serviceResponse.status} ${serviceResponse.statusText}`);
            }

            let patientData, serviceData;
            try {
                patientData = JSON.parse(patientText);
                console.log('[v0] ✅ Patient Data Parsed Successfully:', patientData);
            } catch (e) {
                console.error('[v0] ❌ Failed to parse Patient JSON');
                console.error('[v0] JSON Parse Error:', e.message);
                console.error('[v0] Raw Response (first 1000 chars):', patientText.substring(0, 1000));
                throw new Error('Patient API returned invalid JSON');
            }

            try {
                serviceData = JSON.parse(serviceText);
                console.log('[v0] ✅ Service Data Parsed Successfully:', serviceData);
            } catch (e) {
                console.error('[v0] ❌ Failed to parse Service JSON');
                console.error('[v0] JSON Parse Error:', e.message);
                console.error('[v0] Raw Response (first 1000 chars):', serviceText.substring(0, 1000));
                throw new Error('Service API returned invalid JSON');
            }

            // Map the data to dashboard
            mapDataToDashboard(patientData, serviceData);
            console.log('[v0] Metrics loaded successfully');
        } catch (error) {
            console.error('[v0] Error loading metrics:', error);
            showError('Failed to load metrics: ' + error.message);
        }
    }

    function showLoadingState() {
        document.querySelectorAll('.stat-value').forEach(el => {
            if (el.id) {
                el.textContent = '-';
            }
        });
    }

    function hideError() {
        const errorAlert = document.getElementById('errorAlert');
        errorAlert.style.display = 'none';
    }

    function showError(message) {
        const errorAlert = document.getElementById('errorAlert');
        const errorMessage = document.getElementById('errorMessage');
        errorMessage.textContent = message;
        errorAlert.style.display = 'block';
    }

    function mapDataToDashboard(patientData, serviceData) {
        console.log('[v0] Mapping data to dashboard...');
        console.log('[v0] Patient Data:', patientData);
        console.log('[v0] Service Data:', serviceData);

        // Map patient metrics - use the correct field names from API response
        if (patientData.metrics) {
            const pMetrics = patientData.metrics;
            document.getElementById('total_patients').textContent = (pMetrics.total_patients_range || 0)
                .toLocaleString();
            document.getElementById('total_patients_today').textContent = (pMetrics.total_patients_today || 0);
            console.log('[v0] ✅ Total patients mapped:', pMetrics.total_patients_range);
        } else {
            console.error('[v0] ❌ No metrics found in patient data');
        }

        // Map service metrics - API returns services array with service_group
        if (serviceData.services && Array.isArray(serviceData.services)) {
            const services = serviceData.services;

            console.log('[v0] Services array:', services);

            // Create a map of services by service name (which is the display name)
            const serviceMap = {};
            services.forEach(service => {
                const serviceName = service.service?.toLowerCase();
                if (serviceName) {
                    serviceMap[serviceName] = service;
                    console.log(`[v0] Mapped service: ${serviceName}`, service);
                }
            });

            console.log('[v0] Service Map:', serviceMap);

            // Map each service to dashboard using the service names from API
            updateServiceMetric('opd_patients', serviceMap, 'opd');
            updateServiceMetric('lab_exams', serviceMap, 'laboratory');
            updateServiceMetric('pharmacy', serviceMap, 'pharmacy');
            updateServiceMetric('imci_visits', serviceMap, 'imci');
            updateServiceMetric('maternity_visits', serviceMap, 'maternity');
            updateServiceMetric('anc_visits', serviceMap, 'anc');
            updateServiceMetric('family_planning', serviceMap, 'family planning');
            updateServiceMetric('mental_health', serviceMap, 'mental health');
            updateServiceMetric('ncds_management', serviceMap, 'ncds management');
            updateServiceMetric('ipd_visits', serviceMap, 'ipd');
            updateServiceMetric('dentistry', serviceMap, 'dentistry');
            updateServiceMetric('transfer', serviceMap, 'transfer');
            updateServiceMetric('ophthalmology', serviceMap, 'ophthalmology');

            // Note: Sales Invoices doesn't appear in your service data, set to 0
            document.getElementById('sales_invoices').textContent = '0';
            document.getElementById('sales_invoices_today').textContent = '0';
            console.log('[v0] Sales invoices set to 0 (not in API data)');
        } else {
            console.error('[v0] ❌ No services array found in service data');
        }
    }

    function updateServiceMetric(elementId, serviceMap, serviceKey) {
        const service = serviceMap[serviceKey.toLowerCase()];
        const element = document.getElementById(elementId);
        const todayElement = document.getElementById(elementId + '_today');

        console.log(`[v0] Updating ${elementId} with service key: ${serviceKey}`, service);

        if (service) {
            const totalValue = (service.total_patients_range || 0);
            const todayValue = (service.total_patients_today || 0);

            element.textContent = totalValue.toLocaleString();
            if (todayElement) {
                todayElement.textContent = todayValue;
            }
            console.log(`[v0] ✅ ${elementId} set to: ${totalValue} (today: ${todayValue})`);
        } else {
            element.textContent = '0';
            if (todayElement) {
                todayElement.textContent = '0';
            }
            console.log(`[v0] ⚠️ ${elementId} not found in service data, set to 0`);
        }
    }

    // Date validation
    document.getElementById('filterForm').addEventListener('submit', function(e) {
        const fromDate = document.getElementById('from_date').value;
        const toDate = document.getElementById('to_date').value;

        if (fromDate && toDate && fromDate > toDate) {
            e.preventDefault();
            alert('From Date cannot be later than To Date');
            return false;
        }
    });

    function reloadStats() {
        location.reload();
    }

    // Load metrics on page load
    document.addEventListener('DOMContentLoaded', function() {
        console.log('[v0] Page loaded, initializing metrics...');
        loadMetrics();
    });
    </script>
</body>

</html>