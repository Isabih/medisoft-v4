<head>

    <meta charset="UTF-8">
    <title>Received Clients Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<?php
session_start();
if (!$_SESSION['valid_user']) {
    header("Location: ../login.php");
    exit;
}

$serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

$apiBaseUrl = $isHttps . '://' . $serverName;

// App root derived from the request instead of hardcoded (journal/ is a
// direct child of the install root), so it still resolves after a move.
$appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
$apiRoot = $apiBaseUrl . $appRoot . '/app/api/';
$iremboApi = $apiRoot . 'cashier/analysis/irembo_report_api.php';
?>
<div class="card shadow-sm mb-3">
    <div class="card-body">

        <div class="row g-3 align-items-end">

            <div class="col-md-3">
                <label class="form-label">From Date</label>
                <input type="date" id="dateFrom" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">To Date</label>
                <input type="date" id="dateTo" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="col-md-2">
                <button class="btn btn-primary w-100" onclick="loadIremboReport()">
                    Load Report
                </button>
            </div>

        </div>

    </div>
</div>
<div class="row mb-4">

    <!-- Gross Revenue -->

    <div class="col-md-4">

        <div class="card shadow-sm border-0 h-100">

            <div class="card-body">

                <small class="text-muted">
                    Gross Revenue
                </small>

                <div class="small text-secondary mt-1">
                    <span id="invoiceCount">0</span> Invoices
                </div>

                <h1 class="fw-bold mt-2 mb-0" id="grossRevenue">
                    0
                </h1>

                <small>RWF</small>

            </div>

        </div>

    </div>

    <!-- HC Share -->

    <div class="col-md-4">

        <div class="card shadow-sm border-success h-100">

            <div class="card-body">

                <small class="text-muted">
                    HC Revenue (97.64%)
                </small>

                <div class="small text-secondary mt-1">
                    Health Center Share
                </div>

                <h1 class="fw-bold mt-2 mb-0 text-success" id="hcRevenue">
                    0
                </h1>

                <small>RWF</small>

            </div>

        </div>

    </div>

    <!-- Irembo Share -->

    <div class="col-md-4">

        <div class="card shadow-sm border-warning h-100">

            <div class="card-body">

                <small class="text-muted">
                    Irembo Revenue (2.36%)
                </small>

                <div class="small text-secondary mt-1">
                    Irembo Commission
                </div>

                <h1 class="fw-bold mt-2 mb-0 text-warning" id="iremboRevenue">
                    0
                </h1>

                <small>RWF</small>

            </div>

        </div>

    </div>

</div>
<script>
const IREMBO_API = "<?= $iremboApi ?>";

function formatMoney(value) {
    return Number(value || 0).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

async function loadIremboReport() {

    const from = document.getElementById("dateFrom").value;
    const to = document.getElementById("dateTo").value;

    console.log("FROM:", from);
    console.log("TO:", to);

    const url = `${IREMBO_API}?action=list&from=${from}&to=${to}`;

    console.log("URL:", url);

    try {

        const response = await fetch(url);

        const data = await response.json();

        console.log(data);

        if (!data.ok) {
            alert(data.message || "Failed to load report");
            return;
        }

        renderSummary(data.data.summary);

    } catch (error) {

        console.error(error);
        alert("Error loading report");
    }
}

function renderSummary(summary) {

    document.getElementById("invoiceCount").textContent =
        summary.invoice_count ?? 0;

    document.getElementById("grossRevenue").textContent =
        formatMoney(summary.gross_revenue);

    document.getElementById("hcRevenue").textContent =
        formatMoney(summary.hc_revenue);

    document.getElementById("iremboRevenue").textContent =
        formatMoney(summary.irembo_revenue);
}

document.addEventListener("DOMContentLoaded", () => {
    loadIremboReport();
});
</script>