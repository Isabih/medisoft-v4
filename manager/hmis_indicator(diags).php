<?php
// app/views/hmis_indicator_frontend.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HMIS Indicator Diagnosis Mapping</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f6f8fb;
        }

        .page-wrap {
            max-width: 1100px;
            margin: 40px auto;
        }

        .card-box {
            border: 0;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .header-bar {
            background: linear-gradient(135deg, #0d6efd, #0a58ca);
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
        }

        .indicator-title {
            font-weight: 700;
        }
    </style>
</head>
<body>
<div class="container page-wrap">
    <div class="card card-box">
        <div class="header-bar">
            <h3 class="mb-1">HMIS Indicator Diagnosis Mapping</h3>
            <p class="mb-0">Select one HMIS indicator to display its corresponding Medisoft diagnoses.</p>
        </div>

        <div class="card-body p-4">
            <div class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label for="hmisIndicator" class="form-label fw-semibold">HMIS Indicator</label>
                    <select id="hmisIndicator" class="form-select">
                        <option value="">Loading indicators...</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <button type="button" id="reloadIndicatorsBtn" class="btn btn-primary w-100">
                        Reload Indicators
                    </button>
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
                        <small class="text-muted" id="selectedIndicatorSubtitle">
                            Mapped diagnoses for the selected HMIS indicator will appear here
                        </small>
                    </div>
                    <span class="badge text-bg-primary diag-badge" id="diagCountBadge">0 diagnoses</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 90px;">#</th>
                                <th style="width: 120px;">Diag ID</th>
                                <th style="width: 160px;">Code</th>
                                <th>English Diagnosis Name</th>
                            </tr>
                        </thead>
                        <tbody id="diagnosisTableBody"></tbody>
                    </table>
                </div>
            </div>

            <div id="emptyState" class="empty-state mt-4">
                Select an HMIS indicator to display its mapped diagnoses.
            </div>
        </div>
    </div>
</div>

<script>
    const API_URL = "/hie/medisoft/app/api/hmis/hmis_indicator_api.php";

    const hmisIndicator = document.getElementById("hmisIndicator");
    const reloadIndicatorsBtn = document.getElementById("reloadIndicatorsBtn");
    const messageBox = document.getElementById("messageBox");
    const loader = document.getElementById("loader");
    const resultSection = document.getElementById("resultSection");
    const emptyState = document.getElementById("emptyState");
    const selectedIndicatorTitle = document.getElementById("selectedIndicatorTitle");
    const selectedIndicatorSubtitle = document.getElementById("selectedIndicatorSubtitle");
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

    function resetDiagnosesView() {
        diagnosisTableBody.innerHTML = "";
        resultSection.style.display = "none";
        emptyState.style.display = "block";
        selectedIndicatorTitle.textContent = "No HMIS indicator selected";
        selectedIndicatorSubtitle.textContent = "Mapped diagnoses for the selected HMIS indicator will appear here";
        diagCountBadge.textContent = "0 diagnoses";
    }

    async function fetchJson(url) {
        const response = await fetch(url, {
            method: "GET",
            headers: { "Accept": "application/json" }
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

    async function loadIndicators() {
        clearMessage();
        resetDiagnosesView();
        showLoader();

        try {
            const data = await fetchJson(`${API_URL}?action=indicators`);

            console.log("Indicators API response:", data);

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
                showMessage("warning", "Indicators response was successful, but no valid indicator names were found in data.");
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

    async function loadDiagnosesByIndicator(indicatorName) {
        clearMessage();

        indicatorName = String(indicatorName || "").trim();

        if (!indicatorName) {
            resetDiagnosesView();
            return;
        }

        showLoader();
        resultSection.style.display = "none";
        emptyState.style.display = "none";

        try {
            const url = `${API_URL}?action=diagnoses&hmis_indicator=${encodeURIComponent(indicatorName)}`;
            const data = await fetchJson(url);

            console.log("Diagnoses API response:", data);

            if (data.status !== "success") {
                throw new Error(data.message || "Failed to load mapped diagnoses.");
            }

            const rows = Array.isArray(data.data) ? data.data : [];

            selectedIndicatorTitle.textContent = data.hmis_indicator || indicatorName;
            selectedIndicatorSubtitle.textContent = `Mapped diagnoses for ${data.hmis_indicator || indicatorName}`;
            diagCountBadge.textContent = `${rows.length} diagnosis${rows.length === 1 ? "" : "es"}`;

            diagnosisTableBody.innerHTML = "";

            if (rows.length === 0) {
                resultSection.style.display = "none";
                emptyState.style.display = "block";
                emptyState.innerHTML = `
                    <div class="empty-state">
                        No mapped diagnoses were found for <strong>${indicatorName}</strong>.
                    </div>
                `;
                return;
            }

            rows.forEach((row, index) => {
                diagnosisTableBody.innerHTML += `
                    <tr>
                        <td>${index + 1}</td>
                        <td>${row.id ?? ""}</td>
                        <td>${row.code ?? ""}</td>
                        <td>${row.english ?? ""}</td>
                    </tr>
                `;
            });

            resultSection.style.display = "block";
            emptyState.style.display = "none";
        } catch (error) {
            resetDiagnosesView();
            showMessage("danger", error.message);
            console.error(error);
        } finally {
            hideLoader();
        }
    }

    hmisIndicator.addEventListener("change", function () {
        loadDiagnosesByIndicator(this.value);
    });

    reloadIndicatorsBtn.addEventListener("click", function () {
        loadIndicators();
    });

    loadIndicators();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>