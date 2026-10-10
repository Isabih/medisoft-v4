<?php
// app/views/reports/opd_report_frontend.php
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>OPD Report</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="../../../img/favicon.ico" type="image/x-icon" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #eef2f7;
            font-size: 12px;
        }

        .report-wrapper {
            background: transparent;
            border-radius: 10px;
            padding: 0;
        }

        .table-responsive {
            max-height: 75vh;
            overflow: auto;
            border: 1px solid #dee2e6;
            background: #fff;
            border-radius: 12px;
        }

        table.opd-table {
            border-collapse: collapse;
            width: max-content;
            min-width: 100%;
        }

        table.opd-table th,
        table.opd-table td {
            border: 1px solid #555 !important;
            padding: 4px 6px;
            vertical-align: top;
            font-size: 12px;
            background: #fff;
        }

        table.opd-table th {
            text-align: center;
            background: #e9ecef;
            font-weight: 700;
        }

        .split-top {
            border-bottom: 1px solid #000;
            margin-bottom: 2px;
            padding-bottom: 2px;
            text-align: center;
        }

        .small-cell {
            min-width: 38px;
            text-align: center;
        }

        .medium-cell {
            min-width: 80px;
        }

        .wide-cell {
            min-width: 160px;
        }

        .xwide-cell {
            min-width: 220px;
        }

        .xxwide-cell {
            min-width: 320px;
        }

        .status-text {
            font-size: 13px;
        }

        .sticky-head thead th {
            position: sticky;
            top: 0;
            z-index: 2;
        }

        .header-card {
            background: linear-gradient(135deg, #1f6feb 0%, #0d5bd7 100%);
            box-shadow: 0 10px 25px rgba(13, 91, 215, 0.18);
        }

        .filter-card {
            background: #fff;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
        }

        .stats-badge {
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: 999px;
            padding: 0.7rem 1rem;
        }

        @media print {
            .header-card,
            .filter-card,
            .stats-row,
            #statusBox,
            #metaBox {
                display: none !important;
            }

            body {
                background: #fff;
            }

            .container-fluid {
                padding: 0 !important;
            }

            .table-responsive {
                max-height: none;
                overflow: visible;
                border: none;
                border-radius: 0;
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid py-3">
        <div class="report-wrapper">

            <!-- PREMIUM HEADER -->
            <div class="header-card mb-4 rounded-4 p-4 text-white">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                    <div>
                        <h1 class="mb-1 fw-bold" style="font-size: 2.2rem;">OPD Register</h1>
                        <div class="opacity-75 fs-5"> <h3 class="text-center mb-3">Registre des Consultations Externes (Register for Out Patient Department)</h3></div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-light fw-semibold px-3" onclick="window.print()">Print</button>
                        <button class="btn btn-info text-white fw-semibold px-3" id="downloadPdfBtn">Download PDF</button>
                        <button class="btn btn-success fw-semibold px-3" id="downloadExcelBtn">Download Excel</button>
                        <button class="btn btn-warning fw-semibold px-3" id="reloadBtn">Reload</button>
                    </div>
                </div>
            </div>

            <!-- FILTER CARD -->
            <div class="filter-card rounded-4 p-3 p-md-4 mb-4">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Date From</label>
                        <input type="date" class="form-control form-control-lg rounded-4" id="date_from">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Date To</label>
                        <input type="date" class="form-control form-control-lg rounded-4" id="date_to">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Search</label>
                        <input type="text" class="form-control form-control-lg rounded-4" id="searchInput"
                            placeholder="Search by code, beneficiary, parent, date...">
                    </div>

                    <div class="col-md-2 d-grid">
                        <button class="btn btn-primary btn-lg rounded-4 fw-semibold" id="loadBtn">
                            Load Report
                        </button>
                    </div>
                </div>

                <div class="mt-3">
                    <div id="statusBox" class="small text-muted">Choose range and click Load Report.</div>
                    <div id="metaBox" class="small text-muted"></div>
                </div>
            </div>

            <!-- STATS -->
            <div class="d-flex flex-wrap gap-2 mb-3 stats-row">
                <span class="badge text-primary bg-primary-subtle border border-primary-subtle stats-badge" id="rowsBadge">Rows: 0</span>
                <span class="badge text-primary bg-primary-subtle border border-primary-subtle stats-badge" id="filtersBadge">No filters applied</span>
            </div>

            <!-- TABLE -->
            <div class="table-responsive">
                <table class="opd-table sticky-head" id="myTable">
                    <thead>
                        <tr>
                            <th rowspan="2">N<sup>o</sup></th>
                            <th rowspan="2" class="small-cell">N<sup>o</sup><br>mensuel<br>Month<br>serial<br>number</th>
                            <th rowspan="2" class="small-cell">N<sup>o</sup><br>JOURNALIER<br>Day serial number</th>
                            <th rowspan="2" class="medium-cell">Date de visite<br><br>date of visit</th>
                            <th rowspan="2" class="medium-cell">N<sup>o</sup> dossier du malade<br><br>patient file number</th>
                            <th rowspan="2" class="xwide-cell">
                                nom et prénom<br>name in full<br><br>
                                En haut:Nom<br>upper space surname<br>
                                En bas:prenom<br>lower space given name
                                <hr>Service
                            </th>
                            <th colspan="3">Addresse</th>
                            <th rowspan="2" class="medium-cell">transferé(e) par les ASC<br>refered CHW</th>
                            <th rowspan="2" class="medium-cell">Provenance/catchement area<br>(Z,HZ,HD)</th>
                            <th rowspan="2" class="medium-cell">Nouveau cas (NC)<br>Ancien Cas(AC)</th>
                            <th rowspan="2" class="wide-cell">
                                Statut d'enregistrement<br>
                                1.referé(e)<br>
                                2.patient habituel<br>
                                3.contre référe
                            </th>
                            <th colspan="11">Age</th>
                            <th rowspan="2" class="small-cell">Sexe<br>Sex<br>(M/F)</th>
                            <th rowspan="2" class="small-cell">Poids<br>Weight<br>(KG)</th>
                            <th rowspan="2" class="small-cell">Taille<br>(height)<br>cm</th>
                            <th rowspan="2" class="xwide-cell">
                                Plaintes/smptomes et signes cliniques<br><br>
                                presentation/clinical signs and symptoms
                            </th>
                            <th rowspan="2" class="medium-cell">Dépistage TB<br>TB Screening<br>Y = Presumptive TB<br>N = not presumptive</th>
                            <th rowspan="2" class="medium-cell">Dépistage VIH<br>HIV Screening<br>P=positif<br>N=Négatif<br>PF=pas fait</th>
                            <th rowspan="2" class="medium-cell">Dépistage IST<br>IST SCREENING<br>P=POSITIF<br>N=Negatif<br>PF=pas fait<br>PA=pas applicable</th>
                            <th rowspan="2" class="medium-cell">Dépistage Nutrition<br>nutrition screening<br>P=positif<br>N=Négatif<br>PF=pas fait<br>PA=Applicable</th>
                            <th rowspan="2" class="medium-cell">Depistage NCDs<br>Screening NCDs<br>P=positif<br>N=Négatif<br>PF=pas fait<br>PA=Applicable</th>
                            <th rowspan="2" class="small-cell">History of fever within 48hours<br>O=Oui<br>N=Non</th>
                            <th rowspan="2" class="small-cell">T<sup>O</sup><br>Temperature</th>
                            <th rowspan="2" class="wide-cell">Examen complémentaires/laboratoire</th>
                            <th rowspan="2" class="wide-cell">Resultat d'Examens<br>Examination results</th>
                            <th rowspan="2" class="medium-cell">Resultat Ex Parasitologique<br>(thR ou GE)<br>1.Enceinte<br>2.Non Enceinte<br>3.Non applicable</th>
                            <th rowspan="2" class="medium-cell">Etat Gravidique<br>pregnancy status<br>1.Enceinte<br>2.Non Enceinte<br>3.Non applicable</th>
                            <th rowspan="2" class="wide-cell">Principale / Main</th>
                            <th rowspan="2" class="small-cell">ICD-10 (CODE)</th>
                            <th rowspan="2" class="wide-cell">Secondaires / secondary</th>
                            <th rowspan="2" class="small-cell">ICD-10</th>
                            <th rowspan="2" class="xxwide-cell">Traitment/Measure prises<br>Traitment /Action taken</th>
                            <th rowspan="2" class="small-cell">Résultats<br>outcome<br>[A,H,R,C,D]</th>
                            <th rowspan="2" class="medium-cell">Type d'Assurence maladies<br>Type of health insurance</th>
                        </tr>
                        <tr>
                            <th class="wide-cell">Chef de Famille (Nom et prénom)<br>Family head (full names)</th>
                            <th class="medium-cell">En haut :district<br>upper row:distrct<br><br>En bas :secteur<br>Lower low :sector</th>
                            <th class="medium-cell">En hout:cellule<br>upper row:cell<br><br>En bas :umudugudu<br>lower low:village</th>

                            <th class="small-cell">0-11 mois</th>
                            <th class="small-cell">1-4 ans</th>
                            <th class="small-cell">5-9 ans</th>
                            <th class="small-cell">10-14 ans</th>
                            <th class="small-cell">15-19 ans</th>
                            <th class="small-cell">20-24 ans</th>
                            <th class="small-cell">25-29 ans</th>
                            <th class="small-cell">30-34 ans</th>
                            <th class="small-cell">35-49 ans</th>
                            <th class="small-cell">50-70 ans</th>
                            <th class="small-cell">70+..ans</th>
                        </tr>
                    </thead>
                    <tbody id="reportBody">
                        <tr>
                            <td colspan="46" class="text-center">No data loaded yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const API_URL = '../../api/reports/opd_report_api.php';

        const loadBtn = document.getElementById('loadBtn');
        const reloadBtn = document.getElementById('reloadBtn');
        const downloadPdfBtn = document.getElementById('downloadPdfBtn');
        const downloadExcelBtn = document.getElementById('downloadExcelBtn');
        const dateFromInput = document.getElementById('date_from');
        const dateToInput = document.getElementById('date_to');
        const searchInput = document.getElementById('searchInput');
        const statusBox = document.getElementById('statusBox');
        const metaBox = document.getElementById('metaBox');
        const reportBody = document.getElementById('reportBody');
        const rowsBadge = document.getElementById('rowsBadge');
        const filtersBadge = document.getElementById('filtersBadge');

        function setDefaultDates() {
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);

            dateFromInput.value = formatDate(firstDay);
            dateToInput.value = formatDate(today);
        }

        function formatDate(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function escapeHtml(value) {
            if (value === null || value === undefined) return '';
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function showValue(value) {
            return value === null || value === undefined ? '' : escapeHtml(value);
        }

        function joinArray(arr, formatter = null) {
            if (!Array.isArray(arr) || !arr.length) return '';
            return arr.map((item, index) => formatter ? formatter(item, index) : escapeHtml(item)).join('<br>');
        }

        function renderPatientCell(row) {
            const serviceLabel = row.services === '1' ? '(OPD)' : '';
            return `
                ${showValue(row.patient_name)}
                <hr class="my-1">
                <strong>${serviceLabel}</strong>
            `;
        }

        function renderAddress1(row) {
            return `
                <div class="split-top">${showValue(row.district)}</div>
                ${showValue(row.sector)}
            `;
        }

        function renderAddress2(row) {
            return `
                <div class="split-top">${showValue(row.cellule)}</div>
                ${showValue(row.village)}
            `;
        }

        function ageGroup(row, key) {
            return showValue(row.age_groups?.[key] ?? '');
        }

        function renderLabExams(items) {
            return joinArray(items, (item, index) => `${index + 1} - ${escapeHtml(item.act ?? '')}`);
        }

        function renderLabResults(items) {
            return joinArray(items, (item, index) => `${index + 1} - ${escapeHtml(item.result ?? '')}`);
        }

        function renderTreatments(items) {
            return joinArray(items, (item, index) => {
                const med = escapeHtml(item.item ?? '');
                const pos = escapeHtml(item.posologie ?? '');
                return pos ? `${index + 1} - ${med} <b>(<span style="color:red">${pos}</span>)</b>` : `${index + 1} - ${med}`;
            });
        }

        function renderRows(rows) {
            if (!rows.length) {
                reportBody.innerHTML = `<tr><td colspan="46" class="text-center">No records found for selected date range.</td></tr>`;
                return;
            }

            reportBody.innerHTML = rows.map(row => `
                <tr>
                    <td>${showValue(row.no)}</td>
                    <td>${showValue(row.month_serial)}</td>
                    <td>${showValue(row.day_serial)}</td>
                    <td>${showValue(row.date)}</td>
                    <td>${showValue(row.client_id)}</td>
                    <td>${renderPatientCell(row)}</td>
                    <td>${showValue(row.family_head)}</td>
                    <td>${renderAddress1(row)}</td>
                    <td>${renderAddress2(row)}</td>
                    <td>${showValue(row.chw_referred)}</td>
                    <td>${showValue(row.department_aff)}</td>
                    <td>${showValue(row.nc_ac)}</td>
                    <td>${showValue(row.registration_status)}</td>

                    <td>${ageGroup(row, '0_11_months')}</td>
                    <td>${ageGroup(row, '1_4_years')}</td>
                    <td>${ageGroup(row, '5_9_years')}</td>
                    <td>${ageGroup(row, '10_14_years')}</td>
                    <td>${ageGroup(row, '15_19_years')}</td>
                    <td>${ageGroup(row, '20_24_years')}</td>
                    <td>${ageGroup(row, '25_29_years')}</td>
                    <td>${ageGroup(row, '30_34_years')}</td>
                    <td>${ageGroup(row, '35_49_years')}</td>
                    <td>${ageGroup(row, '50_70_years')}</td>
                    <td>${ageGroup(row, '70_plus')}</td>

                    <td>${showValue(row.sex)}</td>
                    <td>${showValue(row.weight)}</td>
                    <td>${showValue(row.height)}</td>
                    <td>${joinArray(row.plaintes)}</td>
                    <td>${showValue(row.tb)}</td>
                    <td>${showValue(row.vih)}</td>
                    <td>${showValue(row.sti)}</td>
                    <td>${showValue(row.nutrition)}</td>
                    <td>${showValue(row.ncd)}</td>
                    <td>${showValue(row.fever_48h)}</td>
                    <td>${showValue(row.temperature)}</td>
                    <td>${renderLabExams(row.lab_exams)}</td>
                    <td>${renderLabResults(row.lab_results)}</td>
                    <td>${showValue(row.pregnancy_status)}</td>
                    <td>${showValue(row.pregnancy_status)}</td>
                    <td>${joinArray(row.primary_diagnosis, (item, index) => `${index + 1} - ${escapeHtml(item)}`)}</td>
                    <td></td>
                    <td>${joinArray(row.secondary_diagnosis, (item, index) => `${index + 1} - ${escapeHtml(item)}`)}</td>
                    <td></td>
                    <td>${renderTreatments(row.treatments)}</td>
                    <td>${showValue(row.outcome)}</td>
                    <td>${showValue(row.insurance)}<br>${showValue(row.insurance_code)}</td>
                </tr>
            `).join('');
        }

        async function loadReport() {
            const dateFrom = dateFromInput.value;
            const dateTo = dateToInput.value;

            if (!dateFrom || !dateTo) {
                statusBox.innerHTML = `<span class="text-danger fw-bold">Please select both dates.</span>`;
                rowsBadge.textContent = 'Rows: 0';
                filtersBadge.textContent = 'No filters applied';
                return;
            }

            statusBox.innerHTML = `<span class="text-primary fw-bold">Loading report...</span>`;
            reportBody.innerHTML = `<tr><td colspan="46" class="text-center">Loading...</td></tr>`;

            try {
                const response = await fetch(`${API_URL}?date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`);
                const text = await response.text();

                let json;
                try {
                    json = JSON.parse(text);
                } catch (e) {
                    throw new Error('Invalid JSON returned by API: ' + text.substring(0, 300));
                }

                if (!json.ok) {
                    throw new Error(json.message || 'Failed to load report.');
                }

                const rows = json.data?.rows || [];
                renderRows(rows);

                rowsBadge.textContent = `Rows: ${rows.length}`;
                filtersBadge.textContent = `From ${dateFrom} To ${dateTo}`;

                statusBox.innerHTML = `<span class="text-success fw-bold">Report loaded successfully.</span>`;
                metaBox.innerHTML = `Showing records from <strong>${escapeHtml(json.data.date_from)}</strong> to <strong>${escapeHtml(json.data.date_to)}</strong> — <strong>${rows.length}</strong> row(s).`;

                tableSearch();
            } catch (error) {
                rowsBadge.textContent = 'Rows: 0';
                filtersBadge.textContent = 'No filters applied';
                statusBox.innerHTML = `<span class="text-danger fw-bold">${escapeHtml(error.message)}</span>`;
                metaBox.innerHTML = '';
                reportBody.innerHTML = `<tr><td colspan="46" class="text-center text-danger">${escapeHtml(error.message)}</td></tr>`;
            }
        }

        function tableSearch() {
            const filter = searchInput.value.toUpperCase();
            const table = document.getElementById("myTable");
            const tr = table.getElementsByTagName("tr");

            for (let i = 0; i < tr.length; i++) {
                const tds = tr[i].getElementsByTagName("td");
                if (tds.length > 0) {
                    let rowText = '';
                    for (let j = 0; j < tds.length; j++) {
                        rowText += ' ' + (tds[j].textContent || tds[j].innerText);
                    }
                    tr[i].style.display = rowText.toUpperCase().indexOf(filter) > -1 ? "" : "none";
                }
            }
        }

        loadBtn.addEventListener('click', loadReport);
        searchInput.addEventListener('keyup', tableSearch);

        if (reloadBtn) {
            reloadBtn.addEventListener('click', loadReport);
        }

        if (downloadPdfBtn) {
            downloadPdfBtn.addEventListener('click', () => {
                alert('PDF export endpoint is not connected yet.');
            });
        }

        if (downloadExcelBtn) {
            downloadExcelBtn.addEventListener('click', () => {
                alert('Excel export endpoint is not connected yet.');
            });
        }

        setDefaultDates();
        loadReport();
    </script>
</body>
</html>