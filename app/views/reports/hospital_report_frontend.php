<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hospitalisation Report</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #eef2f7;
        }

        .header-card {
            text-align: right;
        }

        .table-container {
            max-height: 75vh;
            overflow: auto;
            background: #fff;
            border-radius: 10px;
            border: 1px solid #ddd;
        }

        table {
            font-size: 13px;
        }

        th {
            position: sticky;
            top: 0;
            background: #e9ecef !important;
            z-index: 2;
        }
    </style>
</head>

<body>

<div class="container-fluid py-3">

    <!-- HEADER -->
    <div class="header-card p-2 rounded-4 mb-2">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="fw-bold mb-0">Hospitalisation Report</h2>

           
        </div>
    </div>

    <!-- FILTER -->
    <div class="card p-3 mb-4">
        <div class="row g-3 align-items-end">

            <div class="col-md-3">
                <label class="form-label fw-semibold">Select Period</label>
                <input type="month" id="periodInput" class="form-control">
            </div>

            <div class="col-md-1 d-grid">
                <button class="btn btn-primary" id="loadBtn">Load Report</button>
            </div>

            <div class="col-md-2">
                <input type="text" id="searchInput" class="form-control" placeholder="Search...">
            </div>
             <div class="col-md-2">
                <button class="btn btn-info" onclick="window.print()">Print</button>
                <button class="btn btn-warning" id="reloadBtn">Reload</button>
            </div>

        </div>

        <!-- <div class="mt-2 small text-muted" id="statusBox" style="color: #14B329;">
            Select period and load report
        </div> -->
    </div>

    <!-- TABLE -->
    <div class="table-container">
        <table class="table table-bordered table-sm" id="reportTable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Client ID</th>
                    <th>Name</th>
                    <th>Insurance</th>
                    <th>Age</th>
                    <th>Date</th>
                    <th>Plaintes</th>
                    <th>Diagnostics</th>
                    <th>Ambulance</th>
                    <th>Hospital Dates</th>
                </tr>
            </thead>
            <tbody id="reportBody">
                <tr>
                    <td colspan="10" class="text-center">No data loaded</td>
                </tr>
            </tbody>
        </table>
    </div>

</div>

<script>
const API_URL = '../../api/reports/hospital_report_api.php';

const loadBtn = document.getElementById('loadBtn');
const reloadBtn = document.getElementById('reloadBtn');
const periodInput = document.getElementById('periodInput');
const reportBody = document.getElementById('reportBody');
const searchInput = document.getElementById('searchInput');

function setDefaultPeriod() {
    const today = new Date();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const year = today.getFullYear();
    periodInput.value = `${year}-${month}`;
}

function escapeHtml(text) {
    if (!text) return '';
    return text.toString()
        .replace(/&/g,"&amp;")
        .replace(/</g,"&lt;")
        .replace(/>/g,"&gt;");
}

function joinArray(arr) {
    if (!arr || !arr.length) return '';
    return arr.map(item => escapeHtml(item)).join('<br>');
}

function renderHospital(h) {
    if (!h || !h.entry) return '';
    return `Entry: ${h.entry}<br>Exit: ${h.exit}`;
}

function renderRows(rows) {

    if (!rows.length) {
        reportBody.innerHTML =
            `<tr><td colspan="10" class="text-center">No data found</td></tr>`;
        return;
    }

    reportBody.innerHTML = rows.map(r => `
        <tr>
            <td>${r.no}</td>
            <td>${r.client_id}</td>
            <td>${escapeHtml(r.name)}</td>
            <td>${escapeHtml(r.insurance)}</td>
            <td>${escapeHtml(r.age)}</td>
            <td>${r.date}</td>
            <td>${joinArray(r.plaintes)}</td>
            <td>${joinArray(r.diagnostics)}</td>
            <td>${joinArray(r.ambulance)}</td>
            <td>${renderHospital(r.hospital)}</td>
        </tr>
    `).join('');
}

function loadReport() {

    const raw = periodInput.value;

    if (!raw) {
        alert("Select a period first");
        return;
    }

    const [year, month] = raw.split('-');

    const monthNames = [
        "January","February","March","April","May","June",
        "July","August","September","October","November","December"
    ];

    const monthName = monthNames[parseInt(month, 10) - 1];

    const formatted = `${monthName}-${year}`;

    reportBody.innerHTML =
        `<tr><td colspan="10" class="text-center">Loading...</td></tr>`;

    fetch(`${API_URL}?period=${encodeURIComponent(formatted)}`)
    .then(response => response.json())
    .then(result => {

        if (!result.ok) {
            throw new Error("API returned error");
        }

        const rows = result.data.rows;

        renderRows(rows);

    })
    .catch(error => {

        console.error(error);

        reportBody.innerHTML =
        `<tr>
            <td colspan="10" class="text-danger text-center">
                Failed to load data
            </td>
        </tr>`;

    });
}

function tableSearch() {

    const filter = searchInput.value.toUpperCase();
    const rows = document.querySelectorAll("#reportTable tbody tr");

    rows.forEach(tr => {
        const text = tr.innerText.toUpperCase();
        tr.style.display =
            text.includes(filter) ? "" : "none";
    });
}

loadBtn.addEventListener('click', loadReport);
reloadBtn.addEventListener('click', loadReport);
searchInput.addEventListener('keyup', tableSearch);

// init
setDefaultPeriod();
loadReport();

</script>

</body>
</html>