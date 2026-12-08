<?php require_once __DIR__ . '/../../../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><!DOCTYPE html>
<html lang="en">
<!-- ncds report frontend -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NCDS Report</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
            font-size: 14px;
        }

        .report-card {
            border: none;
            border-radius: 18px;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.08);
        }

        .title {
            font-weight: 700;
            color: #0d6efd;
            margin-bottom: 0;
        }

        .subtitle {
            color: #6c757d;
            font-size: 14px;
        }

        .toolbar .btn {
            min-width: 120px;
        }

        .table-responsive {
            max-height: 78vh;
            overflow: auto;
            border-radius: 12px;
            border: 1px solid #dee2e6;
            background: #fff;
        }

        table {
            min-width: 3000px;
            margin-bottom: 0;
        }

        thead th {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #0d6efd !important;
            color: #fff !important;
            text-align: center;
            vertical-align: middle !important;
            font-size: 12px;
            border: 1px solid #d7e3ff !important;
            white-space: normal;
        }

        tbody td {
            font-size: 12px;
            vertical-align: top;
            border: 1px solid #dee2e6;
            white-space: normal;
        }

        .meta-line {
            font-weight: 600;
            color: #212529;
        }

        .small-note {
            font-size: 12px;
            color: #6c757d;
        }

        .nowrap {
            white-space: nowrap !important;
        }

        .empty-state {
            display: none;
        }

        .badge-soft {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 999px;
            background: #eef4ff;
            color: #0d6efd;
            font-size: 12px;
            font-weight: 600;
        }

        @media print {
            body * {
                visibility: hidden;
            }

            #printArea,
            #printArea * {
                visibility: visible;
            }

            #printArea {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }

            .no-print {
                display: none !important;
            }

            .table-responsive {
                max-height: none !important;
                overflow: visible !important;
                border: none !important;
            }

            thead th {
                position: static !important;
                background: #e9ecef !important;
                color: #000 !important;
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid py-4">
        <div class="card report-card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <h2 class="title">NCDS Report</h2>
                    </div>
                    <div>
                        <span class="badge-soft">Service: NCDS</span>
                    </div>
                </div>

                <div class="row g-3 align-items-end no-print">
                    <div class="col-md-3">
                        <label for="dateFrom" class="form-label fw-semibold">From Date</label>
                        <input type="date" id="dateFrom" class="form-control">
                    </div>

                    <div class="col-md-3">
                        <label for="dateTo" class="form-label fw-semibold">To Date</label>
                        <input type="date" id="dateTo" class="form-control">
                    </div>

                    <div class="col-md-3">
                        <label for="searchInput" class="form-label fw-semibold">Search by Patient ID</label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Enter patient code">
                    </div>

                    <div class="col-md-3">
                        <div class="d-flex flex-wrap gap-2 toolbar">
                            <button id="loadBtn" class="btn btn-primary">
                                <i class="bi bi-search me-1"></i> Load Report
                            </button>
                            <button id="excelBtn" class="btn btn-success" disabled>
                                <i class="bi bi-file-earmark-excel me-1"></i> Excel
                            </button>
                            <button id="pdfBtn" class="btn btn-danger" disabled>
                                <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                            </button>
                            <button id="printBtn" class="btn btn-dark" disabled>
                                <i class="bi bi-printer me-1"></i> Print
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-3 no-print" id="messageBox"></div>

                <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="meta-line" id="reportRangeText">Showing report for: —</div>
                    <div class="small-note">Scroll horizontally to view all report columns.</div>
                </div>

                <div id="printArea" class="mt-3">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle" id="reportTable">
                            <thead>
                                <tr>
                                    <th rowspan="2">No</th>
                                    <th rowspan="2">Monthly Serial No</th>
                                    <th rowspan="2">Daily Serial No</th>
                                    <th rowspan="2">Date of Visit</th>
                                    <th rowspan="2">Patient ID</th>
                                    <th rowspan="2">Patient Name / Service / NCD Diagnosis</th>
                                    <th colspan="3">Address</th>
                                    <th rowspan="2">Referred by CHW</th>
                                    <th rowspan="2">Catchment Area</th>
                                    <th rowspan="2">NC / AC</th>
                                    <th rowspan="2">Registration Status</th>
                                    <th colspan="11">Age</th>
                                    <th rowspan="2">Sex</th>
                                    <th rowspan="2">Weight</th>
                                    <th rowspan="2">Height</th>
                                    <th rowspan="2">Complaints / Symptoms</th>
                                    <th rowspan="2">TB Screening</th>
                                    <th rowspan="2">HIV Screening</th>
                                    <th rowspan="2">STI Screening</th>
                                    <th rowspan="2">Nutrition Screening</th>
                                    <th rowspan="2">NCD Screening</th>
                                    <th rowspan="2">History of Fever within 48h</th>
                                    <th rowspan="2">Temperature</th>
                                    <th rowspan="2">Laboratory Exams</th>
                                    <th rowspan="2">Lab Results</th>
                                    <th rowspan="2">Parasitological Result</th>
                                    <th rowspan="2">Pregnancy Status</th>
                                    <th rowspan="2">Main Diagnosis</th>
                                    <th rowspan="2">ICD-10</th>
                                    <th rowspan="2">Secondary Diagnosis</th>
                                    <th rowspan="2">ICD-10</th>
                                    <th rowspan="2">Treatment / Action Taken</th>
                                    <th rowspan="2">Outcome</th>
                                    <th rowspan="2">Insurance Type / Code</th>
                                </tr>
                                <tr>
                                    <th>Family Head</th>
                                    <th>District / Sector</th>
                                    <th>Cell / Village</th>

                                    <th>0-11 months</th>
                                    <th>1-4 years</th>
                                    <th>5-9 years</th>
                                    <th>10-14 years</th>
                                    <th>15-19 years</th>
                                    <th>20-24 years</th>
                                    <th>25-29 years</th>
                                    <th>30-34 years</th>
                                    <th>35-49 years</th>
                                    <th>50-70 years</th>
                                    <th>70+ years</th>
                                </tr>
                            </thead>
                            <tbody id="reportBody">
                                <tr>
                                    <td colspan="46" class="text-center py-4 text-muted">
                                        Select date range and click <strong>Load Report</strong>.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="empty-state text-center py-4" id="emptyState">
                    <div class="alert alert-warning mb-0">No data found for the selected date range.</div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>

    <script>
        const API_URL = "../../api/reports/ncd_report_api.php";

        const dateFromInput = document.getElementById("dateFrom");
        const dateToInput = document.getElementById("dateTo");
        const searchInput = document.getElementById("searchInput");
        const loadBtn = document.getElementById("loadBtn");
        const excelBtn = document.getElementById("excelBtn");
        const pdfBtn = document.getElementById("pdfBtn");
        const printBtn = document.getElementById("printBtn");
        const reportBody = document.getElementById("reportBody");
        const reportRangeText = document.getElementById("reportRangeText");
        const messageBox = document.getElementById("messageBox");
        const emptyState = document.getElementById("emptyState");

        let reportRows = [];

        function todayString() {
            const d = new Date();
            const month = String(d.getMonth() + 1).padStart(2, "0");
            const day = String(d.getDate()).padStart(2, "0");
            return `${d.getFullYear()}-${month}-${day}`;
        }

        function showMessage(type, text) {
            messageBox.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${text}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        }

        function clearMessage() {
            messageBox.innerHTML = "";
        }

        function escapeHtml(value) {
            if (value === null || value === undefined) return "";
            return String(value)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        function nl2br(value) {
            return escapeHtml(value).replace(/\n/g, "<br>");
        }

        function listToHtml(value) {
            if (!value) return "";
            if (Array.isArray(value)) {
                return value.filter(Boolean).map(item => escapeHtml(item)).join("<br>");
            }
            return nl2br(String(value));
        }

        function labResultsToHtml(value) {
            if (!value) return "";
            if (!Array.isArray(value)) return escapeHtml(String(value));

            return value.map(item => {
                const exam = item.exam ?? "";
                const result = item.result ?? "";
                return `${escapeHtml(exam)}: ${escapeHtml(result)}`;
            }).join("<br>");
        }

        function treatmentToHtml(value) {
            if (!value) return "";
            if (!Array.isArray(value)) return escapeHtml(String(value));

            return value.map(item => {
                const itemName = item.item ?? "";
                const posology = item.posology ?? "";
                return posology ?
                    `${escapeHtml(itemName)} <span class="text-danger">(${escapeHtml(posology)})</span>` :
                    escapeHtml(itemName);
            }).join("<br>");
        }

        function normalizeRow(row, index) {
            const ageBuckets = row.age_buckets || {};

            return {
                no: row.row_no ?? (index + 1),
                monthly_serial_no: row.monthly_serial_no ?? "",
                daily_serial_no: row.daily_serial_no ?? "",
                date_of_visit: row.date_of_visit ?? "",
                patient_id: row.patient_id ?? "",

                patient_name_service: [
                    row.patient_name || `Patient ID: ${row.patient_id}`,
                    row.service_label ? `(${row.service_label})` : "",
                    row.disease ? `(${row.disease})` : "",
                    Array.isArray(row.ncd_diagnostics) && row.ncd_diagnostics.length ?
                    `[${row.ncd_diagnostics.join(", ")}]` :
                    ""


                ].filter(Boolean).join(" "),
                family_head: row.family_head ?? "",
                district_sector: [row.district, row.sector].filter(Boolean).join(" / "),
                cell_village: [row.cell, row.village].filter(Boolean).join(" / "),

                referred_by_chw: row.referred_by_chw ?? "",
                catchment_area: row.catchment_area ?? "",
                new_or_old_case: row.new_or_old_case ?? "",
                registration_status: row.registration_status ?? "",

                age_0_11_months: ageBuckets["0_11_months"] ?? "",
                age_1_4_years: ageBuckets["1_4_years"] ?? "",
                age_5_9_years: ageBuckets["5_9_years"] ?? "",
                age_10_14_years: ageBuckets["10_14_years"] ?? "",
                age_15_19_years: ageBuckets["15_19_years"] ?? "",
                age_20_24_years: ageBuckets["20_24_years"] ?? "",
                age_25_29_years: ageBuckets["25_29_years"] ?? "",
                age_30_34_years: ageBuckets["30_34_years"] ?? "",
                age_35_49_years: ageBuckets["35_49_years"] ?? "",
                age_50_70_years: ageBuckets["50_70_years"] ?? "",
                age_70_plus_years: ageBuckets["70_plus_years"] ?? "",

                sex: row.sex ?? "",
                weight: row.weight ?? "",
                height: row.height ?? "",
                complaints: row.complaints ?? "",

                tb_screening: row.tb_screening ?? "",
                hiv_screening: row.hiv_screening ?? "",
                sti_screening: row.sti_screening ?? "",
                nutrition_screening: row.nutrition_screening ?? "",
                ncd_screening: row.ncd_screening ?? "",
                history_of_fever_48h: row.history_of_fever_48h ?? "",
                temperature: row.temperature ?? "",

                lab_exams: row.lab_exams ?? [],
                lab_results: row.lab_results ?? [],

                parasitological_result: row.parasitological_result ?? "",
                pregnancy_status: row.pregnancy_status ?? "",

                main_diagnosis: row.main_diagnosis ?? [],
                main_icd10: row.main_icd10 ?? "",
                secondary_diagnosis: row.secondary_diagnosis ?? [],
                secondary_icd10: row.secondary_icd10 ?? "",

                treatment: row.treatment ?? [],
                outcome: row.outcome ?? "",

                insurance: [row.insurance_type, row.insurance_code].filter(Boolean).join(" / ")
            };
        }

        function renderTable(rows) {
            reportBody.innerHTML = "";

            if (!rows.length) {
                emptyState.style.display = "block";
                reportBody.innerHTML = `
                <tr>
                    <td colspan="46" class="text-center py-4 text-muted">No records found.</td>
                </tr>
            `;
                excelBtn.disabled = true;
                pdfBtn.disabled = true;
                printBtn.disabled = true;
                return;
            }

            emptyState.style.display = "none";
            excelBtn.disabled = false;
            pdfBtn.disabled = false;
            printBtn.disabled = false;

            rows.forEach((row) => {
                const tr = document.createElement("tr");
                tr.innerHTML = `
                <td class="nowrap">${escapeHtml(row.no)}</td>
                <td class="nowrap">${escapeHtml(row.monthly_serial_no)}</td>
                <td class="nowrap">${escapeHtml(row.daily_serial_no)}</td>
                <td class="nowrap">${escapeHtml(row.date_of_visit)}</td>
                <td class="nowrap">${escapeHtml(row.patient_id)}</td>

                <td>${nl2br(row.patient_name_service)}</td>

                <td>${escapeHtml(row.family_head)}</td>
                <td>${escapeHtml(row.district_sector)}</td>
                <td>${escapeHtml(row.cell_village)}</td>

                <td>${escapeHtml(row.referred_by_chw)}</td>
                <td>${escapeHtml(row.catchment_area)}</td>
                <td>${escapeHtml(row.new_or_old_case)}</td>
                <td>${escapeHtml(row.registration_status)}</td>

                <td>${escapeHtml(row.age_0_11_months)}</td>
                <td>${escapeHtml(row.age_1_4_years)}</td>
                <td>${escapeHtml(row.age_5_9_years)}</td>
                <td>${escapeHtml(row.age_10_14_years)}</td>
                <td>${escapeHtml(row.age_15_19_years)}</td>
                <td>${escapeHtml(row.age_20_24_years)}</td>
                <td>${escapeHtml(row.age_25_29_years)}</td>
                <td>${escapeHtml(row.age_30_34_years)}</td>
                <td>${escapeHtml(row.age_35_49_years)}</td>
                <td>${escapeHtml(row.age_50_70_years)}</td>
                <td>${escapeHtml(row.age_70_plus_years)}</td>

                <td>${escapeHtml(row.sex)}</td>
                <td>${escapeHtml(row.weight)}</td>
                <td>${escapeHtml(row.height)}</td>
                <td>${nl2br(row.complaints)}</td>

                <td>${escapeHtml(row.tb_screening)}</td>
                <td>${escapeHtml(row.hiv_screening)}</td>
                <td>${escapeHtml(row.sti_screening)}</td>
                <td>${escapeHtml(row.nutrition_screening)}</td>
                <td>${escapeHtml(row.ncd_screening)}</td>
                <td>${escapeHtml(row.history_of_fever_48h)}</td>
                <td>${escapeHtml(row.temperature)}</td>

                <td>${listToHtml(row.lab_exams)}</td>
                <td>${labResultsToHtml(row.lab_results)}</td>

                <td>${escapeHtml(row.parasitological_result)}</td>
                <td>${escapeHtml(row.pregnancy_status)}</td>

                <td>${listToHtml(row.main_diagnosis)}</td>
                <td>${escapeHtml(row.main_icd10)}</td>
                <td>${listToHtml(row.secondary_diagnosis)}</td>
                <td>${escapeHtml(row.secondary_icd10)}</td>

                <td>${treatmentToHtml(row.treatment)}</td>
                <td>${escapeHtml(row.outcome)}</td>
                <td>${escapeHtml(row.insurance)}</td>
            `;
                reportBody.appendChild(tr);
            });
        }

        function filterTable() {
            const q = searchInput.value.trim().toLowerCase();

            if (!q) {
                renderTable(reportRows);
                return;
            }

            const filtered = reportRows.filter(row =>
                String(row.patient_id).toLowerCase().includes(q)
            );

            renderTable(filtered);
        }

        async function loadReport() {
            clearMessage();

            const dateFrom = dateFromInput.value;
            const dateTo = dateToInput.value;

            if (!dateFrom || !dateTo) {
                showMessage("warning", "Please select both From Date and To Date.");
                return;
            }

            if (dateFrom > dateTo) {
                showMessage("warning", "From Date cannot be greater than To Date.");
                return;
            }

            loadBtn.disabled = true;
            loadBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Loading...`;

            try {
                const formData = new FormData();
                formData.append("p1", dateFrom);
                formData.append("p2", dateTo);
                formData.append("service", "10");

                const response = await fetch(API_URL, {
                    method: "POST",
                    body: formData
                });

                const text = await response.text();

                let result;
                try {
                    result = JSON.parse(text);
                } catch (e) {
                    showMessage("danger", `Invalid JSON returned by API:<br><pre class="mb-0">${escapeHtml(text)}</pre>`);
                    reportRows = [];
                    renderTable([]);
                    return;
                }

                let rows = [];

                if (Array.isArray(result)) {
                    rows = result;
                } else if (result?.data && Array.isArray(result.data.rows)) {
                    rows = result.data.rows;
                } else if (Array.isArray(result.rows)) {
                    rows = result.rows;
                } else if (Array.isArray(result.data)) {
                    rows = result.data;
                } else if (Array.isArray(result.records)) {
                    rows = result.records;
                } else if (Array.isArray(result.report)) {
                    rows = result.report;
                } else {
                    rows = [];
                }

                reportRows = rows.map((row, index) => normalizeRow(row, index));
                reportRangeText.textContent = `Showing report from: ${dateFrom} to ${dateTo}`;

                renderTable(reportRows);

                if (!reportRows.length) {
                    showMessage("warning", "No data found for the selected date range.");
                } else {
                    const totalText = result?.data?.total !== undefined ? result.data.total : reportRows.length;
                    showMessage("success", `${totalText} record(s) loaded successfully.`);
                }

                filterTable();
            } catch (error) {
                showMessage("danger", `Failed to load report. ${escapeHtml(error.message)}`);
                reportRows = [];
                renderTable([]);
            } finally {
                loadBtn.disabled = false;
                loadBtn.innerHTML = `<i class="bi bi-search me-1"></i> Load Report`;
            }
        }

        function buildExportData(rows) {
            return rows.map(row => ({
                "No": row.no,
                "Monthly Serial No": row.monthly_serial_no,
                "Daily Serial No": row.daily_serial_no,
                "Date of Visit": row.date_of_visit,
                "Patient ID": row.patient_id,
                "Patient Name / Service / NCD Diagnosis": row.patient_name_service,
                "Family Head": row.family_head,
                "District / Sector": row.district_sector,
                "Cell / Village": row.cell_village,
                "Referred by CHW": row.referred_by_chw,
                "Catchment Area": row.catchment_area,
                "NC / AC": row.new_or_old_case,
                "Registration Status": row.registration_status,
                "0-11 months": row.age_0_11_months,
                "1-4 years": row.age_1_4_years,
                "5-9 years": row.age_5_9_years,
                "10-14 years": row.age_10_14_years,
                "15-19 years": row.age_15_19_years,
                "20-24 years": row.age_20_24_years,
                "25-29 years": row.age_25_29_years,
                "30-34 years": row.age_30_34_years,
                "35-49 years": row.age_35_49_years,
                "50-70 years": row.age_50_70_years,
                "70+ years": row.age_70_plus_years,
                "Sex": row.sex,
                "Weight": row.weight,
                "Height": row.height,
                "Complaints / Symptoms": row.complaints,
                "TB Screening": row.tb_screening,
                "HIV Screening": row.hiv_screening,
                "STI Screening": row.sti_screening,
                "Nutrition Screening": row.nutrition_screening,
                "NCD Screening": row.ncd_screening,
                "History of Fever within 48h": row.history_of_fever_48h,
                "Temperature": row.temperature,
                "Laboratory Exams": Array.isArray(row.lab_exams) ? row.lab_exams.join(" | ") : row.lab_exams,
                "Lab Results": Array.isArray(row.lab_results) ?
                    row.lab_results.map(x => `${x.exam}: ${x.result}`).join(" | ") :
                    row.lab_results,
                "Parasitological Result": row.parasitological_result,
                "Pregnancy Status": row.pregnancy_status,
                "Main Diagnosis": Array.isArray(row.main_diagnosis) ? row.main_diagnosis.join(" | ") : row.main_diagnosis,
                "Main ICD-10": row.main_icd10,
                "Secondary Diagnosis": Array.isArray(row.secondary_diagnosis) ? row.secondary_diagnosis.join(" | ") : row.secondary_diagnosis,
                "Secondary ICD-10": row.secondary_icd10,
                "Treatment / Action Taken": Array.isArray(row.treatment) ?
                    row.treatment.map(x => `${x.item}${x.posology ? " (" + x.posology + ")" : ""}`).join(" | ") :
                    row.treatment,
                "Outcome": row.outcome,
                "Insurance Type / Code": row.insurance
            }));
        }

        function exportExcel() {
            if (!reportRows.length) return;

            const exportData = buildExportData(reportRows);
            const worksheet = XLSX.utils.json_to_sheet(exportData);
            const workbook = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(workbook, worksheet, "NCDS Report");
            XLSX.writeFile(workbook, `ncd_report_${dateFromInput.value}_to_${dateToInput.value}.xlsx`);
        }

        function exportPDF() {
            if (!reportRows.length) return;

            const {
                jsPDF
            } = window.jspdf;
            const doc = new jsPDF("l", "mm", "a4");

            doc.setFontSize(14);
            doc.text("NCDS Report", 14, 10);
            doc.setFontSize(10);
            doc.text(`From: ${dateFromInput.value}  To: ${dateToInput.value}`, 14, 16);

            const head = [
                [
                    "No",
                    "Date",
                    "Patient ID",
                    "Patient Name / Service",
                    "Sex",
                    "Weight",
                    "Height",
                    "Complaints",
                    "TB",
                    "HIV",
                    "STI",
                    "Nutrition",
                    "NCD",
                    "Temp",
                    "Main Diagnosis",
                    "Treatment",
                    "Outcome",
                    "Insurance"
                ]
            ];

            const body = reportRows.map(row => [
                row.no,
                row.date_of_visit,
                row.patient_id,
                row.patient_name_service,
                row.sex,
                row.weight,
                row.height,
                row.complaints,
                row.tb_screening,
                row.hiv_screening,
                row.sti_screening,
                row.nutrition_screening,
                row.ncd_screening,
                row.temperature,
                Array.isArray(row.main_diagnosis) ? row.main_diagnosis.join(", ") : row.main_diagnosis,
                Array.isArray(row.treatment) ?
                row.treatment.map(x => `${x.item}${x.posology ? " (" + x.posology + ")" : ""}`).join(", ") :
                row.treatment,
                row.outcome,
                row.insurance
            ]);

            doc.autoTable({
                head,
                body,
                startY: 22,
                styles: {
                    fontSize: 7,
                    cellPadding: 1.4
                },
                headStyles: {
                    fillColor: [13, 110, 253]
                },
                theme: "grid"
            });

            doc.save(`ncd_report_${dateFromInput.value}_to_${dateToInput.value}.pdf`);
        }

        function printReport() {
            if (!reportRows.length) return;
            window.print();
        }

        dateFromInput.value = todayString();
        dateToInput.value = todayString();

        loadBtn.addEventListener("click", loadReport);
        excelBtn.addEventListener("click", exportExcel);
        pdfBtn.addEventListener("click", exportPDF);
        printBtn.addEventListener("click", printReport);
        searchInput.addEventListener("keyup", filterTable);
    </script>

    <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
</body>

</html>