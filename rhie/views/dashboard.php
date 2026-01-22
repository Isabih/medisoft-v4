<?php
// usage-metrics.php
// Session and authentication would go here
// session_start();
// if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

// Database connection would be initialized here
// require_once 'config/database.php';
// require_once 'backend-integration.php';

// Include DB link and initialize PDO connection


// Get current date for "Today" calculations
$currentDate = date('Y-m-d');
$currentDateDisplay = date('d/m/Y');
$todayFormatted = date('M d, Y');

// Initialize filter values (these would come from POST/GET in production)
$fromDate = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$toDate = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
include(__DIR__ . '/../../link.php');
include(__DIR__ . '/../../link_base_url.php');
$facilities   = $link->query("SELECT hc FROM address");
$facility    = $facilities->fetch_assoc() ?: [];


$facilityName = $facility['hc']. ' Health Center';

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
    'ipd_visits' => ['total' => 0, 'today' => 0]
];

// Get the current request path and adjust API base path accordingly
$serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$apiBaseUrl = $isHttps . '://' . $serverName;

$apiPatientMetricsUrl = BASE_URL . 'app/api/patientMetrics.php';
$apiServiceMetricsUrl = BASE_URL . 'app/api/serviceMetrics.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <!-- Favicon icon -->
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <title>Health Dashboard</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    .filter-bar {
      background: #fff;
      border-radius: 10px;
      padding: 15px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    }

    .stat-card {
      background: #fff;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.08);
      position: relative;
      height: 100%;
    }

    .stat-icon {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      position: absolute;
      right: 20px;
      top: 20px;
      font-size: 20px;
    }

    .stat-title {
      font-size: 12px;
      color: #8c9aa5;
      text-transform: uppercase;
      font-weight: 600;
    }

    .stat-value {
      font-size: 28px;
      font-weight: 700;
      margin: 5px 0;
    }

    .stat-today {
      font-size: 13px;
      font-weight: 600;
    }
  </style>
</head>
<body>

<div class="container-fluid p-4">

  <!-- FILTER BAR -->
  <div class="filter-bar mb-4 bg-light">
    <div class="row g-2 align-items-center">
      <div class="col-md-2">
        <select class="form-select">
          <option>Select Facility</option>
        </select>
      </div>

      <div class="col-md-2">
        <input type="date" class="form-control">
      </div>

      <div class="col-md-2">
        <input type="date" class="form-control">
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

      <div class="col-md-2">
        <button class="btn btn-primary w-100">
          <i class="bi bi-download"></i> Download CSV
        </button>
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
		const base_url = "<?= BASE_URL ?>";

        const API_PATIENT_METRICS = base_url + '../../app/api/patients/patientMetrics.php';
        const API_SERVICE_METRICS = base_url + '../../app/api/patients/serviceMetrics.php';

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
                
                console.log('[v0] Patient API URL Called:', `${API_PATIENT_METRICS}?from_date=${fromDate}&to_date=${toDate}`);
                console.log('[v0] Service API URL Called:', `${API_SERVICE_METRICS}?from_date=${fromDate}&to_date=${toDate}`);

                if (!patientResponse.ok) {
                    console.error('[v0] ❌ PATIENT API FAILED');
                    console.error('[v0] Status Code:', patientResponse.status);
                    console.error('[v0] Status Text:', patientResponse.statusText);
                    console.error('[v0] Response Body:', patientText);
                    console.error('[v0] API URL:', `${API_PATIENT_METRICS}?from_date=${fromDate}&to_date=${toDate}`);
                    throw new Error(`Patient Metrics API error: ${patientResponse.status} ${patientResponse.statusText}`);
                }

                if (!serviceResponse.ok) {
                    console.error('[v0] ❌ SERVICE API FAILED');
                    console.error('[v0] Status Code:', serviceResponse.status);
                    console.error('[v0] Status Text:', serviceResponse.statusText);
                    console.error('[v0] Response Body:', serviceText);
                    console.error('[v0] API URL:', `${API_SERVICE_METRICS}?from_date=${fromDate}&to_date=${toDate}`);
                    throw new Error(`Service Metrics API error: ${serviceResponse.status} ${serviceResponse.statusText}`);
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
                document.getElementById('total_patients').textContent = (pMetrics.total_patients_range || 0).toLocaleString();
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
