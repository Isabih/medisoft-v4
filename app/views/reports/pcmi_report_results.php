<?php
// app/views/reports/pcmi_report_results.php

$apiUrl = '../../api/reports/clientpcmi_report_api.php';

$color = trim($_GET['color'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCMI Report Results</title>
    <link rel="shortcut icon" href="../../../img/favicon.ico" type="image/x-icon" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* 10 Dec 2026: same design as the OPD report (client_servicesx.php) */
        body {
            padding: 15px;
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container-fluid.page-wrap {
            width: 100%;
            max-width: 100%;
            padding: 0;
        }

        .report-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
            width: 100%;
            margin: 10px auto;
            overflow: hidden;
        }

        .report-header {
            padding: 14px;
            border-bottom: 1px solid #dbe3ea;
            background: #f8fafc;
        }

        .report-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
            text-align: center;
        }

        .toolbar {
            padding: 18px;
        }

        .label-text {
            font-size: .85rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }

        .toolbar input {
            border: 1px solid #7aa7c7;
            height: 38px;
            padding: 5px 10px;
            font-size: 14px;
            border-radius: 5px;
            width: 100%;
        }

        .button {
            border: none;
            border-radius: 5px;
            background-color: #096;
            color: #fff;
            font-size: 15px;
            padding: 8px 14px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.3s;
            white-space: nowrap;
        }

        .button:hover {
            background-color: #0b8;
        }

        .button.btn-excel {
            background-color: #28a745;
        }

        .button.btn-excel:hover {
            background-color: #34c058;
        }

        .button.btn-pdf {
            background-color: #dc3545;
        }

        .button.btn-pdf:hover {
            background-color: #e4606d;
        }

        .table-shell {
            overflow: auto;
            max-height: 78vh;
            margin: 10px;
        }

        .pcmi-table {
            width: 100%;
            min-width: 2200px;
            margin-bottom: 0;
            border-collapse: collapse;
            font-size: 13px;
        }

        .pcmi-table thead th {
            background: #e9f2fb;
            color: #1f2d3d;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
            text-transform: uppercase;
            border-top: 2px solid #4a6fa5;
            border-bottom: 2px solid #4a6fa5;
            border-left: 1px solid #b8c7d9;
            border-right: 1px solid #b8c7d9;
            padding: 8px 6px;
            position: sticky;
            top: 0;
            z-index: 5;
        }

        .pcmi-table td {
            border: 1px solid #c7d3df;
            padding: 6px;
            vertical-align: middle;
            white-space: normal;
        }

        .pcmi-table tbody tr:nth-child(even) {
            background: #f7fbff;
        }

        .pcmi-table tbody tr:hover {
            background: #fff7cc;
        }

        .pcmi-table tbody tr:nth-child(even) td,
        .pcmi-table tbody tr:hover td {
            background: transparent;
        }

        .pcmi-table .qty {
            color: red;
        }

        .rec-badge {
            display: inline-block;
            border: 0;
            border-radius: .25rem;
            background-color: #28a745;
            color: #fff;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            padding: .25em .4em;
            cursor: pointer;
        }

        .rec-badge:hover {
            background-color: #1e7e34;
        }

        .state-box {
            padding: 30px 20px;
            text-align: center;
        }

        .wide-cell {
            min-width: 220px;
        }

        @media print {

            .toolbar,
            #statusArea {
                display: none !important;
            }

            body {
                background: #fff;
                padding: 0;
            }

            .report-card {
                box-shadow: none;
                border-radius: 0;
            }

            .rec-col {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid page-wrap">
        <div class="report-card">
            <div class="report-header">
                <h3 class="report-title" id="reportTitle">PCMI Report Results</h3>
            </div>

            <div class="toolbar">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-3 col-md-4" style="display: none;">
                        <label class="label-text">Service Range</label>
                        <input type="text" id="selectedColorLabel" class="form-control" readonly>
                    </div>

                    <div class="col-lg-2 col-md-3" style="display: none;">
                        <label class="label-text">Date From</label>
                        <input type="date" id="dateFrom" class="form-control" readonly>
                    </div>

                    <div class="col-lg-2 col-md-3" style="display: none;">
                        <label class="label-text">Date To</label>
                        <input type="date" id="dateTo" class="form-control" readonly>
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <label class="label-text">Search Code / Name</label>
                        <input type="text" id="searchInput" placeholder="Client code or name">
                    </div>

                    <div class="col-lg-3 col-md-6 d-flex align-items-end" style="gap:20px;">
                        <!-- <a href="clientpcmi_report_frontend.php" class="btn btn-secondary">Back</a> -->
                        <button type="button" class="button btn-excel flex-fill" id="btnExcel">Export Excel</button>
                        <button type="button" class="button btn-pdf flex-fill" id="btnPdf">PDF</button>
                    </div>
                </div>
            </div>

            <div id="statusArea"></div>

            <div class="table-shell">
                <table class="table pcmi-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Client Code</th>
                            <th>Child Name</th>
                            <th>Sex</th>
                            <th>Age</th>
                            <th>Date</th>
                            <th>Service</th>
                            <th>District / Sector / Cell / Village</th>
                            <th>Department</th>
                            <th>Insurance</th>
                            <th>Temperature</th>
                            <th>MUAC</th>
                            <th>Fever Status</th>
                            <th>Case Type</th>
                            <th>Complaints</th>
                            <th>Diagnosis</th>
                            <th>Medicines</th>
                            <th>Laboratory Exams</th>
                            <th>Acts / Soins</th>
                            <!-- <th>Hospital <br>Entry-Exit</th> -->
                            <th>Outcomes</th>
                            <th>Consultants</th>
                            <th class="rec-col">Records</th>
                        </tr>
                    </thead>
                    <tbody id="reportBody">
                        <tr>
                            <td colspan="22" class="state-box">Loading data...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const API_URL = <?= json_encode($apiUrl) ?>;
        const PRESET_COLOR = <?= json_encode($color) ?>;
        const PRESET_DATE_FROM = <?= json_encode($dateFrom) ?>;
        const PRESET_DATE_TO = <?= json_encode($dateTo) ?>;

        const selectedColorLabel = document.getElementById('selectedColorLabel');
        const dateFromInput = document.getElementById('dateFrom');
        const dateToInput = document.getElementById('dateTo');
        const searchInput = document.getElementById('searchInput');
        const btnExcel = document.getElementById('btnExcel');
        const btnPdf = document.getElementById('btnPdf');
        const statusArea = document.getElementById('statusArea');
        const reportBody = document.getElementById('reportBody');

        let allRows = [];
        let filteredRows = [];

        function esc(value) {
            if (value === null || value === undefined) return '';
            return String(value)
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function colorLabel(color) {
            if (color === 'white') return 'PCIME | 2 Moths - 5 Years';
            if (color === 'red') return 'PCIME | 7 Days - 2 Months';
            if (color === 'yellow') return 'PCIME | 0 - 7 Days';
            return '';
        }

        function showStatus(type, message) {
            if (!message) {
                statusArea.innerHTML = '';
                return;
            }

            const cls = type === 'error' ?
                'alert alert-danger m-3' :
                type === 'success' ?
                'alert alert-success m-3' :
                'alert alert-info m-3';

            statusArea.innerHTML = `<div class="${cls}">${esc(message)}</div>`;
        }

        function setEmptyMessage(message) {
            reportBody.innerHTML = `<tr><td colspan="22" class="state-box">${esc(message)}</td></tr>`;
        }

        function arrToHtml(value) {
            if (!Array.isArray(value) || value.length === 0) {
                return '';
            }
            return value.map(item => `- ${esc(item)}`).join('<br>');
        }

        function locationHtml(row) {
            return [
                row.district || '',
                row.sector || '',
                row.cell || '',
                row.village || ''
            ].filter(Boolean).map(esc).join(' / ');
        }

        function medicinesHtml(medicines) {
            if (!Array.isArray(medicines) || medicines.length === 0) {
                return '';
            }

            return medicines.map((m, index) => {
                const description = esc(m.description ?? '');
                const quantity = esc(m.quantity ?? '');
                return `- ${description}${quantity ? ` <span class="qty">(${quantity})</span>` : ''}`;
            }).join('<br>');
        }

        function examsHtml(exams) {
            if (!Array.isArray(exams) || exams.length === 0) {
                return '';
            }

            return exams.map((e, index) => {
                const exam = esc(e.exam ?? '');
                const result = esc(e.result ?? '');
                return `- ${exam}${result ? `: ${result}` : ''}`;
            }).join('<br>');
        }

        function actsHtml(acts) {
            if (!Array.isArray(acts) || acts.length === 0) {
                return '';
            }

            return acts.map((a, index) => {
                const rawAct = String(a.act ?? '');
                const quantity = esc(a.quantity ?? '');

                let actHtml = esc(rawAct);

                if (rawAct.startsWith('Hospital Entry:')) {
                    const datePart = rawAct.replace('Hospital Entry:', '').trim();
                    actHtml = `<strong>Hospital Entry:</strong> ${esc(datePart)}`;
                } else if (rawAct.startsWith('Hospital Exit:')) {
                    const datePart = rawAct.replace('Hospital Exit:', '').trim();
                    actHtml = `<strong>Hospital Exit:</strong> ${esc(datePart)}`;
                }

                return `- ${actHtml}${quantity ? ` ${quantity}` : ''}`;
            }).join('<br>');
        }

        function renderTable(rows) {
            if (!rows.length) {
                setEmptyMessage('No data found for the selected filters.');
                return;
            }

            reportBody.innerHTML = rows.map((row) => `
        <tr>
            <td>${esc(row.no ?? '')}</td>
            <td>${esc(row.client_id ?? '')}</td>
            <td>${esc(row.beneficiary ?? '')}</td>
            <td>${esc(row.sex ?? '')}</td>
            <td>${esc(row.age_label ?? '')}</td>
            <td>${esc(row.date ?? '')}</td>
            <td>${esc(row.service ?? '')}</td>
            <td class="wide-cell">${locationHtml(row)}</td>
            <td>${esc(row.department ?? '')}</td>
            <td>${esc(row.insurance ?? '')}</td>
            <td>${arrToHtml(row.temperature ?? [])}</td>
            <td>${arrToHtml(row.muac ?? [])}</td>
            <td>${esc(row.fever_status ?? '')}</td>
            <td>${arrToHtml(row.case_type ?? [])}</td>
            <td class="wide-cell">${arrToHtml(row.complaints ?? [])}</td>
            <td class="wide-cell">${arrToHtml(row.diagnosis ?? [])}</td>
            <td class="wide-cell">${medicinesHtml(row.medicines ?? [])}</td>
            <td class="wide-cell">${examsHtml(row.exams ?? [])}</td>
            <td class="wide-cell">${actsHtml(row.acts ?? [])}</td>
            <td>${arrToHtml(row.outcomes ?? [])}</td>
            <td>${arrToHtml(row.consultants ?? [])}</td>
            <td class="rec-col"><button type="button" class="rec-badge" data-client="${esc(row.client_id ?? '')}">RECORDS</button></td>
        </tr>
    `).join('');
        }

        function applySearch() {
            const keyword = searchInput.value.trim().toUpperCase();

            if (!keyword) {
                filteredRows = [...allRows];
            } else {
                filteredRows = allRows.filter(row => {
                    const code = String(row.client_id ?? '').toUpperCase();
                    const name = String(row.beneficiary ?? '').toUpperCase();
                    return code.includes(keyword) || name.includes(keyword);
                });
            }

            renderTable(filteredRows);
        }

        /* 7 Dec 2026: Excel - the old button opened app/pdf-excel/pcmi_excel.php, an older export with other columns
           that did not follow the chosen PCIME group. It now downloads the report on screen: same 21 columns, the rows
           after the search box, lists in one cell separated by ";". CSV with BOM: opens in Excel with accents intact. */
        function exportToExcel() {
            if (/Loading/.test(statusArea.textContent)) {
                showStatus('info', 'Loading report... Excel will be ready when the table is filled.');
                return;
            }
            if (!allRows.length) {
                showStatus('error', 'Nothing to export: load a report with data first.');
                return;
            }
            const rows = filteredRows.length ? filteredRows : allRows;
            const list = v => Array.isArray(v) ? v.filter(x => x !== null && x !== '').join('; ') : (v ?? '');
            const meds = v => Array.isArray(v) ? v.map(m => `${m.description ?? ''}${m.quantity ? ` (${m.quantity})` : ''}`).join('; ') : '';
            const exams = v => Array.isArray(v) ? v.map(e => `${e.exam ?? ''}${e.result ? `: ${e.result}` : ''}`).join('; ') : '';
            const acts = v => Array.isArray(v) ? v.map(a => `${a.act ?? ''}${a.quantity ? ` (${a.quantity})` : ''}`).join('; ') : '';
            const cell = v => {
                v = String(v ?? '').replace(/\s+/g, ' ').trim();
                if (/^0\d+$/.test(v)) v = '="' + v + '"';
                return '"' + v.replace(/"/g, '""') + '"';
            };
            const head = ['No', 'Client Code', 'Child Name', 'Sex', 'Age', 'Date', 'Service', 'District / Sector / Cell / Village',
                'Department', 'Insurance', 'Temperature', 'MUAC', 'Fever Status', 'Case Type', 'Complaints', 'Diagnosis',
                'Medicines', 'Laboratory Exams', 'Acts / Soins', 'Outcomes', 'Consultants'];
            const lines = [[`PCMI Report Results of ${colorLabel(PRESET_COLOR)} - ${PRESET_DATE_FROM} to ${PRESET_DATE_TO}`], [], head];
            rows.forEach(r => lines.push([r.no, r.client_id, r.beneficiary, r.sex, r.age_label, r.date, r.service,
                [r.district, r.sector, r.cell, r.village].filter(Boolean).join(' / '), r.department, r.insurance,
                list(r.temperature), list(r.muac), r.fever_status, list(r.case_type), list(r.complaints), list(r.diagnosis),
                meds(r.medicines), exams(r.exams), acts(r.acts), list(r.outcomes), list(r.consultants)]));
            const csv = '\uFEFF' + lines.map(l => l.map(cell).join(',')).join('\r\n');
            const a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
            a.download = `PCIME_${PRESET_COLOR}_${PRESET_DATE_FROM}_${PRESET_DATE_TO}.csv`;
            document.body.appendChild(a); a.click(); a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 1000);
        }

        function exportToPdf() {
            if (!PRESET_COLOR || !PRESET_DATE_FROM || !PRESET_DATE_TO) {
                showStatus('error', 'Missing report parameters.');
                return;
            }

            window.open(
                `../../pdf-excel/pcmi_pdf.php?color=${encodeURIComponent(PRESET_COLOR)}&date_from=${encodeURIComponent(PRESET_DATE_FROM)}&date_to=${encodeURIComponent(PRESET_DATE_TO)}`,
                '_blank'
            );
        }

        async function loadReport() {
            if (!PRESET_COLOR || !PRESET_DATE_FROM || !PRESET_DATE_TO) {
                showStatus('error', 'Missing color, date_from or date_to.');
                setEmptyMessage('Missing required parameters.');
                return;
            }

            showStatus('info', 'Loading report...');
            setEmptyMessage('Loading data, please wait...');

            try {
                const params = new URLSearchParams();
                params.set('color', PRESET_COLOR);
                params.set('date_from', PRESET_DATE_FROM);
                params.set('date_to', PRESET_DATE_TO);

                const response = await fetch(`${API_URL}?${params.toString()}`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const raw = await response.text();
                let json;

                try {
                    json = JSON.parse(raw);
                } catch (e) {
                    throw new Error(`Invalid JSON returned by API: ${raw.substring(0, 300)}`);
                }

                if (!response.ok || !json.success) {
                    throw new Error(json.message || 'Failed to load report.');
                }

                allRows = Array.isArray(json.data) ? json.data : [];
                filteredRows = [...allRows];
                renderTable(filteredRows);
                showStatus('success', `Loaded ${allRows.length} record(s).`);
            } catch (error) {
                setEmptyMessage(error.message || 'Failed to load data.');
                showStatus('error', error.message || 'Failed to load data.');
            }
        }

        selectedColorLabel.value = colorLabel(PRESET_COLOR);
        const reportTitle = document.getElementById('reportTitle');
        const label = colorLabel(PRESET_COLOR);

        if (label) {
            reportTitle.textContent = `PCMI Report Results of ${label}`;
        }
        dateFromInput.value = PRESET_DATE_FROM;
        dateToInput.value = PRESET_DATE_TO;

        /* 10 Dec 2026: RECORDS opens the client's record (Records -> Client record) in a new tab */
        function openRecord(clientId) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '../../../clientsx.php';
            form.target = '_blank';
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'client_id';
            input.value = clientId;
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
            form.remove();
        }
        reportBody.addEventListener('click', e => {
            const btn = e.target.closest('.rec-badge');
            if (btn && btn.dataset.client) openRecord(btn.dataset.client);
        });

        searchInput.addEventListener('input', applySearch);
        btnExcel.addEventListener('click', exportToExcel);
        btnPdf.addEventListener('click', exportToPdf);

        loadReport();
    </script>
</body>

</html>