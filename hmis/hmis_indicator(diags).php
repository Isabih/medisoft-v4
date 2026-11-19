<?php
require_once __DIR__ . '/../config/app_paths.php';
// hmis/hmis_indicator(diags).php
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HMIS Indicator Diagnosis Summary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            height: 100%;
            width: 100%;
            margin: 0;
            background: #f6f8fb;
        }

        .page-wrap {
            width: 100%;
            min-height: 100vh;
            padding: 20px;
        }

        .card-box {
            border: 0;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            height: 100%;
        }

        .header-bar {
            background: #298083;
            color: #fff;
            border-radius: 18px 18px 0 0;
            padding: 20px 24px;
        }

        .diag-badge {
            font-size: 12px;
            padding: 6px 10px;
            border-radius: 999px;
        }

        .empty-state {
            text-align: center;
            color: #6c757d;
            padding: 40px 15px;
        }

        .loader {
            display: none;
        }

        .table thead th {
            vertical-align: middle;
            background: #6ACBF1;
        }

        .indicator-title {
            font-weight: 700;
        }

        .summary-meta {
            font-size: 14px;
            color: #6c757d;
        }

        .tot-cell {
            font-weight: 700;
        }
    </style>
</head>

<body class="d-flex flex-column">
    <div class="container-fluid page-wrap">
        <div class="card card-box">
            <div class="header-bar">
                <h3 class="mb-1">HMIS Indicator Diagnosis Summary</h3>
            </div>

            <div class="card-body p-4">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="reportDate" class="form-label fw-semibold">Date from</label>
                        <input type="date" id="reportDate" class="form-control">
                    </div>

                    <div class="col-md-3">
                        <label for="reportDateTo" class="form-label fw-semibold">Date to</label>
                        <input type="date" id="reportDateTo" class="form-control">
                    </div>

                    <div class="col-md-3">
                        <label for="hmisIndicator" class="form-label fw-semibold">HMIS Indicator</label>
                        <select id="hmisIndicator" class="form-select">
                            <option value="">Loading indicators...</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <div class="d-grid gap-2 d-md-flex">
                            <button type="button" id="loadSummaryBtn" class="btn btn-success flex-fill">
                                Load Report
                            </button>
                            <button type="button" id="reloadIndicatorsBtn" class="btn btn-primary flex-fill">
                                Reload Indicators
                            </button>
                        </div>
                    </div>
                </div>

                <div id="messageBox" class="mt-3"></div>

                <div class="loader mt-4" id="loader">
                    <div class="d-flex align-items-center gap-2 text-primary">
                        <div class="spinner-border spinner-border-sm" role="status"></div>
                        <span>Loading data...</span>
                    </div>
                </div>

                <div id="resultSection" class="mt-4" style="display:none;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="mb-1 indicator-title" id="selectedIndicatorTitle">No HMIS indicator selected</h5>
                            <div class="summary-meta mt-1" id="selectedDateRange"></div>
                        </div>
                        <span class="badge text-bg-primary diag-badge" id="diagCountBadge">0 diagnoses</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th rowspan="2" style="width: 50px;">#</th>
                                    <th rowspan="2" style="width: 100px;">Diag-id</th>
                                    <th rowspan="2" style="width: 120px;">Code</th>
                                    <th rowspan="2" style="min-width: 240px;">English Diagnosis Name</th>
                                    <th colspan="4" class="text-center">female</th>
                                    <th colspan="4" class="text-center">male</th>
                                    <th rowspan="2" class="text-center" style="width: 100px;">Total</th>
                                </tr>
                                <tr>
                                    <th class="text-center" style="width: 80px;">0-4</th>
                                    <th class="text-center" style="width: 80px;">5-19</th>
                                    <th class="text-center" style="width: 80px;">20-39</th>
                                    <th class="text-center" style="width: 80px;">40+</th>
                                    <th class="text-center" style="width: 80px;">0-4</th>
                                    <th class="text-center" style="width: 80px;">5-19</th>
                                    <th class="text-center" style="width: 80px;">20-39</th>
                                    <th class="text-center" style="width: 80px;">40+</th>

                                </tr>
                            </thead>
                            <tbody id="diagnosisTableBody"></tbody>
                        </table>
                    </div>
                </div>

                <div id="emptyState" class="empty-state mt-4">
                    Select date range and HMIS indicator, then click <strong>Load Report</strong>.
                </div>
            </div>
        </div>
    </div>

    <script>
        const API_URL = <?= json_encode(app_href('app/api/hmis/hmis_indicator_api.php')) ?>;

        const reportDate = document.getElementById("reportDate");
        const reportDateTo = document.getElementById("reportDateTo");
        const hmisIndicator = document.getElementById("hmisIndicator");
        const loadSummaryBtn = document.getElementById("loadSummaryBtn");
        const reloadIndicatorsBtn = document.getElementById("reloadIndicatorsBtn");
        const messageBox = document.getElementById("messageBox");
        const loader = document.getElementById("loader");
        const resultSection = document.getElementById("resultSection");
        const emptyState = document.getElementById("emptyState");
        const selectedIndicatorTitle = document.getElementById("selectedIndicatorTitle");
        const selectedIndicatorSubtitle = document.getElementById("selectedIndicatorSubtitle");
        const selectedDateRange = document.getElementById("selectedDateRange");
        const diagCountBadge = document.getElementById("diagCountBadge");
        const diagnosisTableBody = document.getElementById("diagnosisTableBody");

        function showLoader() {
            loader.style.display = "block";
        }

        function hideLoader() {
            loader.style.display = "none";
        }

        function showMessage(type, text) {
            messageBox.innerHTML = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${text}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;
        }

        function clearMessage() {
            messageBox.innerHTML = "";
        }

        function resetSummaryView() {
            diagnosisTableBody.innerHTML = "";
            resultSection.style.display = "none";
            emptyState.style.display = "block";
            selectedIndicatorTitle.textContent = "No HMIS indicator selected";
            selectedDateRange.textContent = "";
            diagCountBadge.textContent = "0 diagnoses";
        }

        async function fetchJson(url) {
            const response = await fetch(url, {
                method: "GET",
                headers: {
                    "Accept": "application/json"
                }
            });

            const text = await response.text();

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${text}`);
            }

            try {
                return JSON.parse(text);
            } catch (error) {
                throw new Error("Invalid JSON returned by API: " + text);
            }
        }

        function extractIndicatorName(item) {
            if (typeof item === "string") {
                return item.trim();
            }

            if (!item || typeof item !== "object") {
                return "";
            }

            return String(
                item.hmis_indicator_name ??
                item.hmis_indicator ??
                item.name ??
                ""
            ).trim();
        }

        function toInt(value) {
            const num = parseInt(value, 10);
            return Number.isNaN(num) ? 0 : num;
        }

        function validateInputs() {
            const dateFrom = String(reportDate.value || "").trim();
            const dateTo = String(reportDateTo.value || "").trim();
            const indicatorName = String(hmisIndicator.value || "").trim();

            if (!dateFrom) {
                showMessage("warning", "Please select Date from.");
                return null;
            }

            if (!dateTo) {
                showMessage("warning", "Please select Date to.");
                return null;
            }

            if (dateFrom > dateTo) {
                showMessage("warning", "Date from cannot be greater than Date to.");
                return null;
            }

            if (!indicatorName) {
                showMessage("warning", "Please select an HMIS indicator.");
                return null;
            }

            return {
                dateFrom,
                dateTo,
                indicatorName
            };
        }

        async function loadIndicators() {
            clearMessage();
            resetSummaryView();
            showLoader();

            try {
                const data = await fetchJson(`${API_URL}?action=indicators`);

                if (data.status !== "success") {
                    throw new Error(data.message || "Failed to load HMIS indicators.");
                }

                const indicators = Array.isArray(data.data) ? data.data : [];

                hmisIndicator.innerHTML = `<option value="">Select HMIS Indicator...</option>`;

                let added = 0;

                indicators.forEach(item => {
                    const name = extractIndicatorName(item);

                    if (!name) return;

                    const option = document.createElement("option");
                    option.value = name;
                    option.textContent = name;
                    hmisIndicator.appendChild(option);
                    added++;
                });

                if (added === 0) {
                    hmisIndicator.innerHTML = `<option value="">No indicators found</option>`;
                    showMessage("warning", "Indicators response was successful, but no valid indicator names were found.");
                    return;
                }

                showMessage("success", `${added} HMIS indicators loaded successfully.`);
            } catch (error) {
                hmisIndicator.innerHTML = `<option value="">Failed to load indicators</option>`;
                showMessage("danger", error.message);
                console.error(error);
            } finally {
                hideLoader();
            }
        }

        async function loadSummary() {
            clearMessage();

            const input = validateInputs();
            if (!input) {
                resetSummaryView();
                return;
            }

            const {
                dateFrom,
                dateTo,
                indicatorName
            } = input;

            showLoader();
            resultSection.style.display = "none";
            emptyState.style.display = "none";

            try {
                const url =
                    `${API_URL}?action=summary` +
                    `&hmis_indicator=${encodeURIComponent(indicatorName)}` +
                    `&date_from=${encodeURIComponent(dateFrom)}` +
                    `&date_to=${encodeURIComponent(dateTo)}`;

                const data = await fetchJson(url);

                if (data.status !== "success") {
                    throw new Error(data.message || "Failed to load HMIS diagnosis summary.");
                }

                const rows = Array.isArray(data.data) ? data.data : [];

                selectedIndicatorTitle.textContent = data.hmis_indicator || indicatorName;

                diagCountBadge.textContent = `${rows.length} diagnosis${rows.length === 1 ? "" : "es"}`;

                diagnosisTableBody.innerHTML = "";

                if (rows.length === 0) {
                    resultSection.style.display = "none";
                    emptyState.style.display = "block";
                    emptyState.innerHTML = `
                        <div class="empty-state">
                            No diagnosis summary was found for <strong>${indicatorName}</strong> between
                            <strong>${dateFrom}</strong> and <strong>${dateTo}</strong>.
                        </div>
                    `;
                    return;
                }

                rows.forEach((row, index) => {
                    const F04 = toInt(row.f_0_4);
                    const F519 = toInt(row.f_5_19);
                    const F2039 = toInt(row.f_20_39);
                    const F40 = toInt(row.f_40);
                    const M04 = toInt(row.m_0_4);
                    const M519 = toInt(row.m_5_19);
                    const M2039 = toInt(row.m_20_39);
                    const M40 = toInt(row.m_40);
                    const total =
                        F04 + F519 + F2039 + F40 +
                        M04 + M519 + M2039 + M40;

                    diagnosisTableBody.innerHTML += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${row.diag_id ?? ""}</td>
                            <td>${row.code ?? ""}</td>
                            <td>${row.english_diagnosis_name ?? ""}</td>

                            <td class="text-center">${F04}</td>
                            <td class="text-center">${F519}</td>
                            <td class="text-center">${F2039}</td>
                            <td class="text-center">${F40}</td>
                            <td class="text-center">${M04}</td>
                            <td class="text-center">${M519}</td>
                            <td class="text-center">${M2039}</td>
                            <td class="text-center">${M40}</td> 
                            
                            <td class="text-center tot-cell">${total}</td>
                        </tr>
                    `;
                });

                resultSection.style.display = "block";
                emptyState.style.display = "none";
            } catch (error) {
                resetSummaryView();
                showMessage("danger", error.message);
                console.error(error);
            } finally {
                hideLoader();
            }
        }

        loadSummaryBtn.addEventListener("click", function() {
            loadSummary();
        });

        reloadIndicatorsBtn.addEventListener("click", function() {
            loadIndicators();
        });

        loadIndicators();
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>