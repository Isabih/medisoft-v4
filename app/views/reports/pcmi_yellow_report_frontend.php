<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCMI Yellow Report</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>

    <style>
        body {
            background: #f5f7fb;
            font-size: 13px;
        }

        .page-title {
            font-weight: 700;
            color: #1f2937;
        }

        .report-card {
            border: 0;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,.08);
        }

        .toolbar .btn {
            min-width: 110px;
        }

        .table-wrap {
            overflow: auto;
            max-height: 75vh;
            border-radius: 14px;
        }

        table.report-table {
            min-width: 2600px;
            background: #fff;
        }

        table.report-table th,
        table.report-table td {
            vertical-align: top;
            font-size: 12px;
        }

        table.report-table thead th {
            position: sticky;
            top: 0;
            z-index: 3;
            background: #fff8b3;
            color: #111827;
            border-color: #d1d5db;
            text-align: center;
        }

        .subhead th {
            background: #fff2a8 !important;
        }

        .check-yes {
            color: #dc2626;
            font-weight: 700;
        }

        .check-no {
            color: #6b7280;
            font-weight: 700;
        }

        .section-list div {
            line-height: 1.45;
            margin-bottom: 2px;
            white-space: nowrap;
        }

        .muted-box {
            color: #6b7280;
        }

        .loading-box,
        .empty-box {
            padding: 40px 20px;
            text-align: center;
            color: #6b7280;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #fff;
            }

            .report-card {
                box-shadow: none;
                border-radius: 0;
            }

            .table-wrap {
                overflow: visible;
                max-height: none;
            }

            table.report-table {
                min-width: 100%;
            }

            table.report-table th,
            table.report-table td {
                font-size: 10px;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid py-4">
    <div class="card report-card">
        <div class="card-body">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
                <div>
                    <h3 class="page-title mb-1">PCMI Yellow Register Report</h3>
                </div>

                <div class="toolbar d-flex flex-wrap gap-2 no-print">
                    <button class="btn btn-primary" id="loadReportBtn">Load Report</button>
                    <button class="btn btn-success" id="excelBtn">Excel</button>
                    <button class="btn btn-danger" id="pdfBtn">PDF</button>
                    <button class="btn btn-dark" id="printBtn">Print</button>
                </div>
            </div>

            <div class="row g-3 align-items-end mb-4 no-print">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Date From</label>
                    <input type="date" id="dateFrom" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Date To</label>
                    <input type="date" id="dateTo" class="form-control">
                </div>
                <!-- <div class="col-md-3">
                    <label class="form-label fw-semibold">Client Code</label>
                    <input type="text" id="clientId" class="form-control" placeholder="Optional">
                </div> -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Search in Loaded Table</label>
                    <input type="text" id="tableSearchInput" class="form-control" placeholder="Search client code">
                </div>
            </div>

            <div class="d-flex flex-wrap gap-3 align-items-center mb-3">
                <div class="fw-semibold">Selected Range:</div>
                <div id="selectedRange" class="text-muted">Not loaded yet</div>
                <div class="ms-auto fw-semibold">Rows: <span id="rowCount">0</span></div>
            </div>

            <div id="feedbackBox" class="mb-3"></div>

            <div class="table-wrap">
                <table class="table table-bordered table-sm report-table align-middle mb-0" id="reportTable">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th rowspan="2">Code</th>
                        <th>Nom</th>
                        <th>Age / Sexe</th>
                        <th>Poids / Température</th>
                        <th rowspan="2">Plaintes actuelles</th>
                        <th colspan="7">EVALUATION ET CLASSIFICATION</th>
                        <th rowspan="2">Etat vaccinal à jour</th>
                        <th rowspan="2">Autres problèmes</th>
                        <th>Traitement</th>
                        <th rowspan="2">Conseiller la mère</th>
                        <th rowspan="2">Quand revenir immédiatement</th>
                        <th rowspan="2">Réfère à</th>
                        <th colspan="2">SUIVI</th>
                    </tr>
                    <tr class="subhead">
                        <th>No de série</th>
                        <th>Adresse</th>
                        <th>Détails</th>
                        <th>Détails</th>
                        <th>Maladie grave / infection bactérienne grave</th>
                        <th>Petit poids</th>
                        <th>Infection oculaire</th>
                        <th>Ictère néonatal</th>
                        <th>VIH/SIDA</th>
                        <th>Difficultés d'alimentation</th>
                        <th>Evaluer l'allaitement</th>
                        <th>Médicament reçu</th>
                        <th>Rendez-vous de suivi</th>
                        <th>Fait le date / résultats</th>
                    </tr>
                    </thead>
                    <tbody id="reportTableBody">
                    <tr>
                        <td colspan="20" class="loading-box">Choose a date range and click Load Report.</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    const API_URL = "../../api/reports/pcmi_yellow_api.php";

    const loadReportBtn = document.getElementById("loadReportBtn");
    const excelBtn = document.getElementById("excelBtn");
    const pdfBtn = document.getElementById("pdfBtn");
    const printBtn = document.getElementById("printBtn");
    const tableBody = document.getElementById("reportTableBody");
    const feedbackBox = document.getElementById("feedbackBox");
    const rowCount = document.getElementById("rowCount");
    const selectedRange = document.getElementById("selectedRange");
    const tableSearchInput = document.getElementById("tableSearchInput");

    let currentRows = [];

    function escapeHtml(value) {
        if (value === null || value === undefined) return "";
        return String(value)
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;")
            .replaceAll("'", "&#039;");
    }

    function showFeedback(message, type = "info") {
        feedbackBox.innerHTML = `<div class="alert alert-${type} mb-0">${message}</div>`;
    }

    function clearFeedback() {
        feedbackBox.innerHTML = "";
    }

    function yesNoMark(checked) {
        return checked
            ? `<span class="check-yes">☑</span>`
            : `<span class="check-no">☐</span>`;
    }

    function renderBooleanItems(items) {
        if (!Array.isArray(items) || items.length === 0) {
            return `<span class="muted-box">No data</span>`;
        }

        return `
            <div class="section-list">
                ${items.map(item => `
                    <div>${yesNoMark(item.checked)} ${escapeHtml(item.label ?? "")}</div>
                `).join("")}
            </div>
        `;
    }

    function renderMedicines(meds) {
        if (!Array.isArray(meds) || meds.length === 0) {
            return `<span class="muted-box">No medicine</span>`;
        }

        return meds.map(med => {
            const posology = med.posology ? ` <strong class="text-danger">(${escapeHtml(med.posology)})</strong>` : "";
            return `<div>${escapeHtml(med.index)} - ${escapeHtml(med.description)}${posology}</div>`;
        }).join("");
    }

    function buildRow(row) {
        const client = row.client || {};
        const measurements = row.measurements || {};
        const evaluation = row.evaluation || {};
        const suivi = row.suivi || {};

        return `
            <tr>
                <td class="text-center">
                    ${escapeHtml(row.date ?? "")}
                    <hr class="my-1">
                    ${escapeHtml(row.serial_no ?? "")}
                </td>
                <td class="text-center client-code">${escapeHtml(client.code ?? "")}</td>
                <td class="text-center">
                    ${escapeHtml(client.beneficiary ?? "")}
                    <br><br>
                    ${escapeHtml(client.address ?? "")}
                </td>
                <td class="text-center">
                    ${escapeHtml(client.age_months ?? "")}
                    <br><br>
                    ${escapeHtml(client.sex ?? "")}
                </td>
                <td class="text-center">
                    <div style="border-bottom:1px solid #000;">
                        ${escapeHtml(measurements.poids ?? "")} Kg
                        <br><br>
                    </div>
                    <br><br>
                    ${escapeHtml(measurements.temperature ?? "")} °C
                </td>
                <td>${escapeHtml(row.plaintes_actuelles ?? "")}</td>
                <td>${renderBooleanItems(evaluation.maladie_grave_ou_infection_bacterienne_grave)}</td>
                <td>${renderBooleanItems(evaluation.petit_poids)}</td>
                <td>${renderBooleanItems(evaluation.infection_oculaire)}</td>
                <td>${renderBooleanItems(evaluation.ictere_neonatal)}</td>
                <td>${renderBooleanItems(evaluation.vih_sida)}</td>
                <td>${renderBooleanItems(evaluation.difficultes_alimentation)}</td>
                <td>${renderBooleanItems(evaluation.allaitement)}</td>
                <td>${renderBooleanItems(row.vaccination)}</td>
                <td>${escapeHtml(row.autres_problemes ?? "")}</td>
                <td>${renderMedicines(row.traitement?.medicaments || [])}</td>
                <td>${renderBooleanItems(row.conseiller_la_mere)}</td>
                <td>${renderBooleanItems(row.quand_revenir_immediatement)}</td>
                <td>${escapeHtml(row.refere_a ?? "")}</td>
                <td>${escapeHtml(suivi.rendez_vous_suivi_date ?? "")}</td>
                <td>
                    <div><strong>Fait le:</strong> ${escapeHtml(suivi.fait_le_date ?? "")}</div>
                    <hr class="my-1">
                    ${renderBooleanItems(suivi.resultats)}
                </td>
            </tr>
        `;
    }

    function renderTable(rows) {
        currentRows = Array.isArray(rows) ? rows : [];
        rowCount.textContent = currentRows.length;

        if (!currentRows.length) {
            tableBody.innerHTML = `<tr><td colspan="20" class="empty-box">No data found for the selected filters.</td></tr>`;
            return;
        }

        tableBody.innerHTML = currentRows.map(buildRow).join("");
    }

    async function loadReport() {
        const dateFrom = document.getElementById("dateFrom").value;
        const dateTo = document.getElementById("dateTo").value;
        const clientId = document.getElementById("clientId").value.trim();

        if (!dateFrom || !dateTo) {
            showFeedback("Please select both date_from and date_to.", "warning");
            return;
        }

        clearFeedback();
        selectedRange.textContent = `${dateFrom} to ${dateTo}${clientId ? " | Client: " + clientId : ""}`;
        tableBody.innerHTML = `<tr><td colspan="20" class="loading-box">Loading report...</td></tr>`;

        try {
            const params = new URLSearchParams({
                date_from: dateFrom,
                date_to: dateTo
            });

            if (clientId !== "") {
                params.append("client_id", clientId);
            }

            const response = await fetch(`${API_URL}?${params.toString()}`, {
                method: "GET"
            });

            const rawText = await response.text();
            let result;

            try {
                result = JSON.parse(rawText);
            } catch (e) {
                showFeedback(`Invalid JSON returned by API: ${escapeHtml(rawText.substring(0, 500))}`, "danger");
                tableBody.innerHTML = `<tr><td colspan="20" class="empty-box">Failed to load report.</td></tr>`;
                return;
            }

            if (!response.ok || result.success === false) {
                showFeedback(escapeHtml(result.message || "Failed to fetch report."), "danger");
                tableBody.innerHTML = `<tr><td colspan="20" class="empty-box">Failed to load report.</td></tr>`;
                return;
            }

            renderTable(result.data || []);
            showFeedback(`Report loaded successfully. ${result.data?.length || 0} row(s) found.`, "success");
        } catch (error) {
            showFeedback(`Error: ${escapeHtml(error.message)}`, "danger");
            tableBody.innerHTML = `<tr><td colspan="20" class="empty-box">Failed to load report.</td></tr>`;
        }
    }

    function filterTableByClientCode() {
        const filter = tableSearchInput.value.trim().toUpperCase();
        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(row => {
            const cell = row.querySelector(".client-code");
            if (!cell) return;

            const text = (cell.textContent || "").trim().toUpperCase();
            row.style.display = text.includes(filter) ? "" : "none";
        });
    }

    function exportExcel() {
        const table = document.getElementById("reportTable");
        const workbook = XLSX.utils.table_to_book(table, { sheet: "PCMI Yellow Report" });
        XLSX.writeFile(workbook, "pcmi_yellow_report.xlsx");
    }

    function exportPDF() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF("landscape", "mm", "a4");

        doc.setFontSize(12);
        doc.text("PCMI Yellow Report", 14, 12);
        doc.setFontSize(9);
        doc.text(`Range: ${selectedRange.textContent}`, 14, 18);

        const headers = [[
            "Date / Serial",
            "Code",
            "Nom / Adresse",
            "Age / Sexe",
            "Poids / Temp",
            "Plaintes",
            "Traitement",
            "Réfère à",
            "Suivi"
        ]];

        const body = currentRows.map(row => {
            const client = row.client || {};
            const measurements = row.measurements || {};
            const suivi = row.suivi || {};
            const meds = (row.traitement?.medicaments || [])
                .map(m => `${m.index}-${m.description}${m.posology ? ` (${m.posology})` : ""}`)
                .join(", ");

            return [
                `${row.date || ""} / ${row.serial_no || ""}`,
                client.code || "",
                `${client.beneficiary || ""} / ${client.address || ""}`,
                `${client.age_months || ""} / ${client.sex || ""}`,
                `${measurements.poids || ""}Kg / ${measurements.temperature || ""}°C`,
                row.plaintes_actuelles || "",
                meds,
                row.refere_a || "",
                `${suivi.rendez_vous_suivi_date || ""} / ${suivi.fait_le_date || ""}`
            ];
        });

        doc.autoTable({
            head: headers,
            body,
            startY: 24,
            styles: {
                fontSize: 7,
                cellPadding: 2
            },
            headStyles: {
                fillColor: [255, 242, 168],
                textColor: 20
            }
        });

        doc.save("pcmi_yellow_report.pdf");
    }

    loadReportBtn.addEventListener("click", loadReport);
    excelBtn.addEventListener("click", exportExcel);
    pdfBtn.addEventListener("click", exportPDF);
    printBtn.addEventListener("click", () => window.print());
    tableSearchInput.addEventListener("keyup", filterTableByClientCode);
</script>
</body>
</html>