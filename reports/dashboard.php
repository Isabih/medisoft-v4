<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insurance Dashboard</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Chart.js -->

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../css/home.css">

    <style>
    body {
        background: #f5f7fb;
    }

    .tab-content {
        background: #fff;
        padding: 20px;
        border-radius: 10px;
    }

    .card {
        border-radius: 12px;
    }

    canvas {
        max-height: 300px;
    }
    </style>
</head>

<body>

    <?php
    $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    $apiBaseUrl = $isHttps . '://' . $serverName;
    // App root derived from the request instead of hardcoded (reports/ is a
    // direct child of the install root), so it still resolves after a move.
    $appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
    $apiRoot = $apiBaseUrl . $appRoot . '/app/api/';
    $facturesBase = $apiRoot . 'invoice/';
    $invoicereporturl = $facturesBase . 'factures-data.php';
    ?>


    <div class="container-fluid py-4">
        <!-- HEADER -->
        <?php
        require "../php/reports-header.php";
        createHeaderDash('home', 'Factures', 'All insurance bills');
        ?>

        <!-- HEADER -->
        <!-- <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>🏥 Insurance Dashboard</h4>
        </div> -->

        <!-- ERROR -->
        <div id="errorBox" class="alert alert-danger d-none"></div>

        <!-- LOADER -->
        <div id="loader" class="text-center py-5">
            <div class="spinner-border text-primary"></div>
            <p class="mt-2">Loading dashboard...</p>
        </div>

        <!-- TABS -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#dashboardTab">Dashboard</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#invoicesTab">Invoices</button>
            </li>
            <!-- <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#revenuesTab">Revenues</button>
            </li> -->
        </ul>

        <!-- CONTENT -->
        <div class="tab-content">

            <!-- DASHBOARD -->
            <div class="tab-pane fade show active" id="dashboardTab">

                <!-- KPI -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card p-3 shadow-sm">
                            <h6>Total Revenue</h6>
                            <h4 id="totalRevenue">0 RWF</h4>
                        </div>
                    </div>
                </div>

                <div class="row g-4">

                    <!-- MONTHLY -->
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header">Monthly Revenue</div>
                            <div class="card-body">
                                <canvas id="monthlyChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- INSURANCE -->
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header">Insurance Distribution</div>
                            <div class="card-body">
                                <canvas id="insuranceChart"></canvas>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

            <!-- EMPTY TABS -->
            <div class="tab-pane fade" id="invoicesTab">
                <div id="invoicesLoader" class="text-center py-4 d-none">
                    <div class="spinner-border text-primary"></div>
                    <p class="mt-2">Loading invoices...</p>
                </div>

                <div id="invoicesContent"></div>
            </div>

            <div class="tab-pane fade" id="revenuesTab">
                <p>Revenues content coming soon...</p>
            </div>

        </div>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    const INVOICE_REPORT_URL = <?= json_encode($invoicereporturl); ?>;

    let monthlyChartInstance = null;
    let insuranceChartInstance = null;
    let cachedData = null;

    const loader = document.getElementById("loader");
    const errorBox = document.getElementById("errorBox");

    function showError(msg) {
        errorBox.classList.remove("d-none");
        errorBox.innerText = msg;
    }

    function transformData(apiData) {
        let monthly = {};
        let insuranceTotals = {};

        apiData.forEach(row => {
            const period = row.period;
            const insurance = row.insurance || "UNKNOWN";
            const amount = parseFloat(row.total_amount || 0);

            if (!monthly[period]) monthly[period] = 0;
            monthly[period] += amount;

            if (!insuranceTotals[insurance]) insuranceTotals[insurance] = 0;
            insuranceTotals[insurance] += amount;
        });

        return {
            monthly,
            insuranceTotals
        };
    }

    function renderCharts(data) {

        const {
            monthly,
            insuranceTotals
        } = transformData(data);

        const months = Object.keys(monthly).sort();
        const monthTotals = months.map(m => monthly[m]);

        const insurances = Object.keys(insuranceTotals);
        const insuranceTotalsArr = Object.values(insuranceTotals);

        // KPI
        const total = monthTotals.reduce((a, b) => a + b, 0);
        document.getElementById("totalRevenue").innerText =
            total.toLocaleString() + " RWF";

        // Destroy old charts
        if (monthlyChartInstance) monthlyChartInstance.destroy();
        if (insuranceChartInstance) insuranceChartInstance.destroy();

        // Monthly chart
        monthlyChartInstance = new Chart(
            document.getElementById('monthlyChart'), {
                type: 'line',
                data: {
                    labels: months,
                    datasets: [{
                        label: 'Revenue',
                        data: monthTotals,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13,110,253,0.2)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            ticks: {
                                callback: value => value.toLocaleString() + " RWF"
                            }
                        }
                    }
                }
            }
        );

        // Insurance chart
        insuranceChartInstance = new Chart(
            document.getElementById('insuranceChart'), {
                type: 'doughnut',
                data: {
                    labels: insurances,
                    datasets: [{
                        data: insuranceTotalsArr,
                        backgroundColor: [
                            '#0d6efd', '#198754', '#ffc107',
                            '#dc3545', '#6f42c1', '#20c997'
                        ]
                    }]
                },
                options: {
                    responsive: true
                }
            }
        );
    }

    async function loadCharts() {
        loader.style.display = "block";

        try {
            if (cachedData) {
                renderCharts(cachedData);
                return;
            }

            const res = await fetch(INVOICE_REPORT_URL);

            if (!res.ok) {
                throw new Error("HTTP error " + res.status);
            }

            let response;

            try {
                response = await res.json();
            } catch {
                showError("Invalid server response (not JSON)");
                return;
            }

            if (response.status !== "success" || !Array.isArray(response.data)) {
                showError("Invalid API format");
                return;
            }

            cachedData = response.data;

            renderCharts(response.data);

        } catch (err) {
            console.error(err);
            showError("Failed to load dashboard data");
        } finally {
            loader.style.display = "none";
        }
    }

    // Load on start
    loadCharts();
    let invoicesLoaded = false;

    async function loadInvoices() {
        if (invoicesLoaded) return;

        const loader = document.getElementById("invoicesLoader");
        const container = document.getElementById("invoicesContent");

        loader.classList.remove("d-none");

        try {
            const res = await fetch("factures.php");

            if (!res.ok) {
                throw new Error("Failed to load invoices");
            }

            const html = await res.text();

            container.innerHTML = html;
            invoicesLoaded = true;

        } catch (err) {
            container.innerHTML = `
            <div class="alert alert-danger">
                Failed to load invoices
            </div>
        `;
            console.error(err);
        } finally {
            loader.classList.add("d-none");
        }
    }
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
        tab.addEventListener("shown.bs.tab", function(e) {

            const target = e.target.getAttribute("data-bs-target");

            if (target === "#invoicesTab") {
                loadInvoices();
            }

        });
    });
    </script>

</body>

</html>