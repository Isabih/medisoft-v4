<?php
include "../link2.php";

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
    'irembo_transactions' => ['total' => 0, 'today' => 0],
    'maternity_visits' => ['total' => 0, 'today' => 0],
    'anc_visits' => ['total' => 0, 'today' => 0],
    'family_planning' => ['total' => 0, 'today' => 0],
    'mental_health' => ['total' => 0, 'today' => 0],
    'ncds_management' => ['total' => 0, 'today' => 0],
    'ipd_visits' => ['total' => 0, 'today' => 0],
    'dentistry' => ['total' => 0, 'today' => 0],
    'transfer' => ['total' => 0, 'today' => 0],
    'surgery' => ['total' => 0, 'today' => 0],
    'echography' => ['total' => 0, 'today' => 0],
    'ophthalmology' => ['total' => 0, 'today' => 0],
    'e_transfer' => ['total' => 0, 'today' => 0],
    'e_transfer_shared' => ['total' => 0, 'today' => 0],
    'e_transfer_not_shared' => ['total' => 0, 'today' => 0]
];


// Get the current request path and adjust API base path accordingly
$serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$apiBaseUrl = $isHttps . '://' . $serverName;
// App root derived from the request instead of hardcoded (manager/ is a
// direct child of the install root), so it still resolves after a move.
$appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
$base_url = $apiBaseUrl . $appRoot . '/app/api/patients/';
$apiPatientMetricsUrl =  $base_url . '/patientMetrics.php';
$apiServiceMetricsUrl = $base_url . '/serviceMetrics.php';
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Usage Metrics Dashboard</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <script src="../bootstrap/js/jquery.min.js"></script>
    <script src="../bootstrap/js/bootstrap.min.js"></script>
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../css/sidenav-home.css">
    <link rel="stylesheet" href="../css/sidemenu.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url("../img/31.jpg");
        background-size: cover;
        background-attachment: fixed;
        font-family: "Arial", sans-serif;
    }
    </style>

</head>

<body>

    <?php include "sections/sidenav.html"; ?>
    <div class="container-fluid">
        <div class="container p-4">

            <?php
            require "../php/reports-header.php";
            createHeaderDash('home', 'Dashboard', 'Usage Metrics Dashboard');
            ?>
            <div class="row">
                <div class="col-md-10">

                </div>
                <div class="col-md-2">

                    <button id="screenshotBtn" class="btn btn-warning mb-2">
                        📸 Screenshot
                    </button>
                </div>
            </div>
            <div class="row p-3" id="captureArea" style="background: rgba(156, 227, 236, 0.95); border-radius: 15px;">

                <!-- DASHBOARD CONTENT INCLUDED (ADDED ONLY) -->
                <?php include "../rhie/views/dashboard.php"; ?>
                <!-- END DASHBOARD INCLUDE -->

            </div>
        </div>



    </div>


    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>

    <script>
    const API_PATIENT_METRICS = "<?= $apiPatientMetricsUrl ?>";
    const API_SERVICE_METRICS = "<?= $apiServiceMetricsUrl ?>";

    // Map service group names from API to dashboard element IDs
    const serviceKeyMap = {
        'OPD': 'opd_patients',
        'LABORATORY': 'lab_exams',
        'PHARMACY': 'pharmacy',
        'SALES INVOICES': 'sales_invoices',
        'IREMBO TRANSACTIONS': 'irembo_transactions',
        'IMCI': 'imci_visits',
        'MATERNITY': 'maternity_visits',
        'ANC': 'anc_visits',
        'FAMILY PLANNING': 'family_planning',
        'MENTAL HEALTH': 'mental_health',
        'NCDS MANAGEMENT': 'ncds_management',
        'IPD': 'ipd_visits',
        'DENTISTRY': 'dentistry',
        'SURGERY': 'surgery',
        'ECHOGRAPHY': 'echography',
        'TRANSFER': 'transfer',
        'OPHTALMOLOGY': 'ophthalmology',
        'E-TRANSFER': 'e_transfer',
        'E-TRANSFER SHARED': 'e_transfer_shared',
        'E-TRANSFER NOT SHARED': 'e_transfer_not_shared'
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
            // setText('sales_invoices', 0);
            // setText('sales_invoices_today', 0);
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

    function getDateTimeName() {
        const d = new Date();

        const pad = n => n.toString().padStart(2, "0");

        return (
            d.getFullYear() + "-" +
            pad(d.getMonth() + 1) + "-" +
            pad(d.getDate()) + "_" +
            pad(d.getHours()) + "-" +
            pad(d.getMinutes()) + "-" +
            pad(d.getSeconds())
        );
    }

    document.getElementById("screenshotBtn").addEventListener("click", function() {
        const element = document.getElementById("captureArea");

        html2canvas(element, {
            scale: 2,
            useCORS: true
        }).then(canvas => {
            const link = document.createElement("a");
            link.download = "screenshot_" + getDateTimeName() + ".png";
            link.href = canvas.toDataURL("image/png");
            link.click();
        });
    });
    </script>
</body>

</html>