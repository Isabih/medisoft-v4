<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCMI Report</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body { margin: 0; background: #f4f7fb; color: #1f2937; }
        .container { width: 96%; max-width: 1600px; margin: 24px auto; }
        .card {
            background: #fff; border-radius: 14px; box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            padding: 20px; margin-bottom: 20px;
        }
        h1 { margin: 0 0 12px; font-size: 26px; color: #0b4f6c; }
        .subtext { color: #6b7280; margin-bottom: 18px; }

        .filters {
            display: grid;
            grid-template-columns: 1.2fr 1fr 1fr auto auto auto;
            gap: 12px;
            align-items: end;
        }

        .field { display: flex; flex-direction: column; gap: 6px; }
        .field label { font-size: 14px; font-weight: 600; }

        .field select, .field input {
            height: 42px; border: 1px solid #cbd5e1; border-radius: 10px;
            padding: 0 12px; font-size: 14px; outline: none;
        }

        .field select:focus, .field input:focus {
            border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2,132,199,0.12);
        }

        .btn {
            height: 42px; border: none; border-radius: 10px; padding: 0 18px;
            font-size: 14px; font-weight: 700; cursor: pointer; color: #fff;
        }

        .btn-load { background: #0b7a75; }
        .btn-load:hover { background: #096b67; }

        .btn-excel { background: #15803d; }
        .btn-excel:hover { background: #166534; }

        .btn-pdf { background: #b91c1c; }
        .btn-pdf:hover { background: #991b1b; }

        .meta { margin-top: 14px; font-size: 14px; color: #374151; }
        .status {
            margin-top: 14px; padding: 12px 14px; border-radius: 10px;
            display: none; font-size: 14px;
        }
        .status.show { display: block; }
        .status.error { background: #fee2e2; color: #991b1b; }
        .status.success { background: #dcfce7; color: #166534; }

        .table-wrap {
            overflow: auto; border: 1px solid #e5e7eb; border-radius: 12px;
        }

        table {
            width: 100%; min-width: 1850px; border-collapse: collapse; background: #fff;
        }

        thead th {
            position: sticky; top: 0; background: #dbeafe; color: #111827;
            font-size: 13px; padding: 10px 8px; border: 1px solid #cbd5e1;
            text-align: left; vertical-align: top;
        }

        .range-row th {
            background: #aad5ff !important;
            text-align: center !important;
            font-size: 14px;
            font-weight: 700;
        }

        tbody td {
            font-size: 13px; padding: 8px; border: 1px solid #e5e7eb; vertical-align: top;
        }

        tbody tr:nth-child(even) { background: #f9fafb; }

        .badge {
            display: inline-block; padding: 3px 8px; border-radius: 999px;
            font-size: 12px; font-weight: 700; color: #fff;
        }
        .badge-red { background: #dc2626; }
        .badge-green { background: #16a34a; }
        .badge-orange { background: #f97316; }

        ul.compact { margin: 0; padding-left: 18px; }
        ul.compact li { margin: 0 0 4px; }

        .empty { text-align: center; padding: 30px; color: #6b7280; }

        @media (max-width: 1100px) {
            .filters { grid-template-columns: 1fr; }
            .btn { width: 100%; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h1>PCMI Report</h1>
        <form id="filterForm">
            <div class="filters">
                <div class="field">
                    <label for="color">PCMI Service Range</label>
                    <select id="color" name="color" required>
                        <option value="">Select service range</option>
                        <option value="white">PCMI | 2 Months - 5 Years</option>
                        <option value="red">PCMI | 7 Days - 2 Months</option>
                        <option value="yellow">PCMI | 0 - 7 Days</option>
                    </select>
                </div>

                <div class="field">
                    <label for="date_from">From</label>
                    <input type="date" id="date_from" name="date_from" value="2026-02-01" required>
                </div>

                <div class="field">
                    <label for="date_to">To</label>
                    <input type="date" id="date_to" name="date_to" value="2026-03-30" required>
                </div>

                <div class="field">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-load">Load Report</button>
                </div>

                <div class="field">
                    <label>&nbsp;</label>
                    <button type="button" id="excelBtn" class="btn btn-excel">Download Excel</button>
                </div>

                <div class="field">
                    <label>&nbsp;</label>
                    <button type="button" id="pdfBtn" class="btn btn-pdf">Download PDF</button>
                </div>
            </div>
        </form>

        <div id="meta" class="meta"></div>
        <div id="status" class="status"></div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table id="reportTable">
                <thead>
                    <tr class="range-row">
                        <th colspan="25" id="rangeTitle">Selected range will appear here</th>
                    </tr>
                    <tr>
                        <th>No</th>
                        <th>CID</th>
                        <th>Beneficiary</th>
                        <th>District</th>
                        <th>Sector</th>
                        <th>Cell</th>
                        <th>Village</th>
                        <th>Sex</th>
                        <th>D.O.B</th>
                        <th>Age</th>
                        <th>Z/HZ/HD</th>
                        <th>Outcome [A,H,R,C,D]</th>
                        <th>Insurance</th>
                        <th>Date</th>
                        <th>Service</th>
                        <th>Temperature</th>
                        <th id="muacHeader" style="display:none;">MUAC</th>
                        <th>Complaints</th>
                        <th>Diagnosis</th>
                        <th>Medicines</th>
                        <th>Exams</th>
                        <th>Acts</th>
                        <th>Température ≥ 37,5°C</th>
                        <th>New/Old Case</th>
                        <th>Consultant</th>
                    </tr>
                </thead>
                <tbody id="reportBody">
                    <tr>
                        <td colspan="25" class="empty">Choose filters and load the report.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const form = document.getElementById('filterForm');
    const statusBox = document.getElementById('status');
    const metaBox = document.getElementById('meta');
    const reportBody = document.getElementById('reportBody');
    const muacHeader = document.getElementById('muacHeader');
    const rangeTitle = document.getElementById('rangeTitle');
    const excelBtn = document.getElementById('excelBtn');
    const pdfBtn = document.getElementById('pdfBtn');

    function showStatus(message, type = 'error') {
        statusBox.className = 'status show ' + type;
        statusBox.textContent = message;
    }

    function clearStatus() {
        statusBox.className = 'status';
        statusBox.textContent = '';
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    }

    function getColorLabel(value) {
        if (value === 'white') return 'PCMI | 2 Months - 5 Years';
        if (value === 'red') return 'PCMI | 7 Days - 2 Months';
        if (value === 'yellow') return 'PCMI | 0 - 7 Days';
        return value || '';
    }

    function updateRangeTitle() {
        const color = document.getElementById('color').value;
        const dateFrom = document.getElementById('date_from').value;
        const dateTo = document.getElementById('date_to').value;

        if (!color || !dateFrom || !dateTo) {
            rangeTitle.textContent = 'Selected range will appear here';
            return;
        }

        rangeTitle.textContent = `${getColorLabel(color)} | From ${dateFrom} To ${dateTo}`;
    }

    function listHtml(items) {
        if (!items || items.length === 0) {
            return '<span style="color:#f97316;font-weight:700;">N/A</span>';
        }
        return `<ul class="compact">${items.map(item => `<li>${escapeHtml(String(item))}</li>`).join('')}</ul>`;
    }

    function medicinesHtml(items) {
        if (!items || items.length === 0) {
            return '<span style="color:#f97316;font-weight:700;">N/A</span>';
        }
        return `<ul class="compact">${
            items.map(item => `<li>${escapeHtml(item.description)} (Qtty = ${escapeHtml(String(item.quantity))})</li>`).join('')
        }</ul>`;
    }

    function actsHtml(items) {
        if (!items || items.length === 0) {
            return '<span style="color:#f97316;font-weight:700;">N/A</span>';
        }
        return `<ul class="compact">${
            items.map(item => `<li>${escapeHtml(item.act)} (Qtty = ${escapeHtml(String(item.quantity))})</li>`).join('')
        }</ul>`;
    }

    function examsHtml(items) {
        if (!items || items.length === 0) {
            return '<span style="color:#f97316;font-weight:700;">N/A</span>';
        }
        return `<ul class="compact">${
            items.map(item => `<li>${escapeHtml(item.exam)}${item.result ? ' - ' + escapeHtml(item.result) : ''}</li>`).join('')
        }</ul>`;
    }

    function feverBadge(value) {
        if (value === 'YES') return '<span class="badge badge-red">YES</span>';
        if (value === 'NO') return '<span class="badge badge-green">NO</span>';
        return '<span class="badge badge-orange">NO TEMP</span>';
    }

    function renderTable(data, color) {
        muacHeader.style.display = color === 'white' ? '' : 'none';
        rangeTitle.colSpan = color === 'white' ? 25 : 24;

        if (!data || data.length === 0) {
            const colspan = color === 'white' ? 25 : 24;
            reportBody.innerHTML = `<tr><td colspan="${colspan}" class="empty">No data found for the selected filters.</td></tr>`;
            return;
        }

        reportBody.innerHTML = data.map(row => {
            const muacCell = color === 'white'
                ? `<td>${listHtml(row.muac)}</td>`
                : '';

            return `
                <tr>
                    <td>${escapeHtml(String(row.no))}</td>
                    <td>${escapeHtml(String(row.client_id))}</td>
                    <td>${escapeHtml(row.beneficiary)}</td>
                    <td>${escapeHtml(row.district)}</td>
                    <td>${escapeHtml(row.sector)}</td>
                    <td>${escapeHtml(row.cell)}</td>
                    <td>${escapeHtml(row.village)}</td>
                    <td>${escapeHtml(row.sex)}</td>
                    <td>${escapeHtml(row.dob)}</td>
                    <td>${escapeHtml(row.age_label)}</td>
                    <td>${escapeHtml(row.department)}</td>
                    <td>${listHtml(row.outcomes)}</td>
                    <td>${escapeHtml(row.insurance)}</td>
                    <td>${escapeHtml(row.date)}</td>
                    <td>${escapeHtml(row.service)}</td>
                    <td>${listHtml(row.temperature)}</td>
                    ${muacCell}
                    <td>${listHtml(row.complaints)}</td>
                    <td>${listHtml(row.diagnosis)}</td>
                    <td>${medicinesHtml(row.medicines)}</td>
                    <td>${examsHtml(row.exams)}</td>
                    <td>${actsHtml(row.acts)}</td>
                    <td>${feverBadge(row.fever_status)}</td>
                    <td>${listHtml(row.case_type)}</td>
                    <td>${listHtml(row.consultants)}</td>
                </tr>
            `;
        }).join('');
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        clearStatus();
        updateRangeTitle();

        const color = document.getElementById('color').value;
        const dateFrom = document.getElementById('date_from').value;
        const dateTo = document.getElementById('date_to').value;

        if (!color || !dateFrom || !dateTo) {
            showStatus('Please select service range and both dates.');
            return;
        }

        reportBody.innerHTML = `<tr><td colspan="25" class="empty">Loading report...</td></tr>`;

        try {
            const url = `../../api/reports/clientpcmi_report_api.php
            ?color=${encodeURIComponent(color)}&date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`;
            const response = await fetch(url);
            const result = await response.json();

            if (!result.success) {
                showStatus(result.message || 'Failed to load report.');
                reportBody.innerHTML = `<tr><td colspan="25" class="empty">Unable to load data.</td></tr>`;
                metaBox.textContent = '';
                return;
            }

            showStatus(result.message, 'success');
            metaBox.textContent = `Total Records: ${result.total}`;
            renderTable(result.data, result.filters.color);

        } catch (error) {
            showStatus('Invalid JSON or server error while loading report.');
            reportBody.innerHTML = `<tr><td colspan="25" class="empty">Server error.</td></tr>`;
            metaBox.textContent = '';
        }
    });

    excelBtn.addEventListener('click', function () {
        const color = document.getElementById('color').value;
        const dateFrom = document.getElementById('date_from').value;
        const dateTo = document.getElementById('date_to').value;

        if (!color || !dateFrom || !dateTo) {
            showStatus('Please select service range and date range first.');
            return;
        }

        window.location.href = `../../pdf-excel/clientpcmi_pdf.php?color=${encodeURIComponent(color)}&date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`;
    });

    pdfBtn.addEventListener('click', function () {
        const color = document.getElementById('color').value;
        const dateFrom = document.getElementById('date_from').value;
        const dateTo = document.getElementById('date_to').value;

        if (!color || !dateFrom || !dateTo) {
            showStatus('Please select service range and date range first.');
            return;
        }

        window.open(`../../pdf-excel/clientpcmi_pdf.php?color=${encodeURIComponent(color)}&date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`, '_blank');
    });

    document.getElementById('color').addEventListener('change', updateRangeTitle);
    document.getElementById('date_from').addEventListener('change', updateRangeTitle);
    document.getElementById('date_to').addEventListener('change', updateRangeTitle);

    updateRangeTitle();
</script>
</body>
</html>