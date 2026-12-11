<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Client Services</title>

<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="bootstrap/css/jquery.dataTables.min.css" rel="stylesheet">

<style>
body {
    padding: 15px;
    background-color: #f4f6f9;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* FULL WIDTH CONTAINER */
.container-fluid.page-wrap {
    width: 100%;
    max-width: 100%;
}

/* CARD WIDER */
.report-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
    width: 100%;
    max-width: 100%;
    margin: 10px auto;
    overflow: hidden;
}

/* HEADER */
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

/* FORM AREA */
.toolbar {
    padding: 18px;
}

.label-text {
    font-size: .85rem;
    font-weight: 600;
    margin-bottom: 5px;
    color: #333;
}

/* BUTTON */
.button {
    border: none;
    border-radius: 5px;
    background-color: #096;
    color: #fff;
    font-size: 15px;
    padding: 8px 14px;
    cursor: pointer;
    transition: 0.3s;
}
.button:hover {
    background-color: #0b8;
}

/* INPUTS */
input, select {
    border: 1px solid #7aa7c7;
    height: 38px;
    padding: 5px 10px;
    font-size: 14px;
    border-radius: 5px;
    width: 100%;
}

/* TABLE */
#serviceTable {
    width: 100% !important;
    border-collapse: collapse;
    font-size: 13px;
}

/* HEADER - NEUTRAL BLUE (NO STRONG COLOR) */
#serviceTable thead th {
    background: #e9f2fb;       /* soft neutral blue */
    color: #1f2d3d;
    font-weight: 700;
    text-align: center;

    border-top: 2px solid #4a6fa5;
    border-bottom: 2px solid #4a6fa5;
    border-left: 1px solid #b8c7d9;
    border-right: 1px solid #b8c7d9;
}

/* BODY BORDERS (STRONG THIN LINES) */
#serviceTable td {
    border: 1px solid #c7d3df;
    padding: 6px;
    vertical-align: middle;
}

/* ROW STRIPES */
#serviceTable tbody tr:nth-child(even) {
    background: #f7fbff;
}

#serviceTable tbody tr:hover {
    background: #fff7cc;
}

/* RESPONSIVE */
.table-responsive {
    padding: 10px;
    overflow-x: auto;
}

/* 10 Dec 2026: header and rows in one table, so they always line up */
#serviceTable {
    min-width: 2400px;
}
#serviceTable thead th {
    vertical-align: middle;
    padding: 8px 18px 8px 6px;
    white-space: nowrap;
}
#serviceTable td {
    min-width: 60px;
}
.dataTables_wrapper .dataTables_length,
.dataTables_wrapper .dataTables_filter {
    margin-bottom: 8px;
}
.button {
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>
</head>

<body>

<div class="container-fluid page-wrap">

<div class="report-card">

    <div class="report-header">
        <h3 class="report-title">Client Services Report</h3>
    </div>

    <!-- FILTER FORM -->
    <form id="filterForm" action="client_servicesx.php" method="GET" target="_blank">
        <div class="toolbar">
           <div class="row g-3 align-items-end">

    <!-- Service -->
    <div class="col-lg-3 col-md-6">
        <label class="label-text">Services</label>
        <select name="service" required>
             <option value="">Select Service...</option>
            <option value="1">OPD ADULTS</option>
            <!-- <option  value="7">OPD KIDS</option> -->
            <option value="2">CPN</option>
            <option value="3">OPTHALMOLOGY</option>
            <option value="4">PF</option>
            <option value="5">MATERNITY</option>
            <option value="6">ARV</option>
            <option value="8">SURGERY</option>
            <option value="9">DENTISTRY</option>
            <option value="10">NCDs</option>
            <option value="11">MENTAL HEALTH</option>
            <option value="12">BABYL</option>
            <option value="13">EMERGENCY</option>
            <option value="14">ECHOGRAPHY</option>
            <option value="15">PHYSIOTHERAPY</option>
        </select>
    </div>

    <!-- Date From -->
    <div class="col-lg-2 col-md-6">
        <label class="label-text">Date From</label>
        <input type="date" name="p1" value="<?= htmlspecialchars(preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['p1'] ?? '') ? $_GET['p1'] : date('Y-m-d')) ?>" required>
    </div>

    <!-- Date To -->
    <div class="col-lg-2 col-md-6">
        <label class="label-text">Date To</label>
        <input type="date" name="p2" value="<?= htmlspecialchars(preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['p2'] ?? '') ? $_GET['p2'] : date('Y-m-d')) ?>" required>
    </div>

<!-- Buttons (OK + Excel) -->
<div class="col-lg-5 col-md-12 d-flex align-items-end" style="gap:20px;">

    <button type="submit"
            class="button flex-fill">
        OK
    </button>

    <button type="button"
            class="button flex-fill"
            id="exportExcel"
            style="background-color:#28a745; white-space:nowrap;">
        Export Excel
    </button>

</div>
</div>

            </div>
        </div>
    </form>

    <!-- TABLE -->
    <div class="table-responsive">
        <table id="serviceTable" class="table table-bordered">
            <thead>
                <tr>
                     <th>No</th>
          <th>&nbsp;CLIENT ID</th>
          <th>&nbsp;BENEFICIARY</th>
          <th>&nbsp;DISTRICT</th>
          <th>&nbsp;SECTOR</th>
          <th>&nbsp;CELL</th>
          <th>&nbsp;VILLAGE</th>
          <th>&nbsp;SEX</th>
          <th>&nbsp;D.O.B</th>
          <th>&nbsp;AGE</th>
          <th>&nbsp;Z/HZ/HD</th>
          <th>&nbsp;Résultats <br> outcome <br> [A,H,R,C,D]</th>
          <th>&nbsp;INSURANCE</th>
          <th>&nbsp;DATE</th>
          <th>&nbsp;SERVICE</th>
          <th>&nbsp;TEMPERATURE</th>
          <th>&nbsp;COMPLAINTS</th>
          <th style="text-align:center;">&nbsp;DIAGNOSTICS</th>
          <th>&nbsp;MEDICINES</th>
          <th>&nbsp;EXAMS</th>
          <th>&nbsp;ACTS</th>
          <th>&nbsp;HISTORY <br> OF <br> FEVER</th>
          <th>&nbsp;New/Old Case</th>
          <th>&nbsp;CONSULTANT</th>
          <th>&nbsp;RECORDS</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

</div>
</div>



<script>
// const API_URL = 'http://localhost/hie/medisoft/app/api/reports/client_servicesx_api.php';
const API_URL = './app/api/reports/client_servicesx_api.php';

function getFilters() {
    const urlParams = new URLSearchParams(window.location.search);
    return {
        service: urlParams.get('service') || '',
        p1: urlParams.get('p1') || '',
        p2: urlParams.get('p2') || ''
    };
}

function flattenField(field) {
    if (!field) return '';

    if (Array.isArray(field)) {
        return field.map(item => {
            if (typeof item === 'object') {
                if (item.description && item.quantity) {
                    return `- ${item.description} (${item.quantity})`;
                }
                return `- ${Object.values(item).join(' ')}`;
            }
            return `- ${item}`;
        }).join('<br>');
    }

    if (typeof field === 'string') {
        return field.split(',')
            .map(item => `- ${item.trim()}`)
            .join('<br>');
    }

    return field;
}

function calculateAge(dob) {
    if (!dob) return '';
    const birthDate = new Date(dob);
    const diffMs = Date.now() - birthDate.getTime();
    const ageDate = new Date(diffMs);
    return Math.abs(ageDate.getUTCFullYear() - 1970);
}

let csRows = [];          // 7 Dec 2026: the rows on screen, for Export Excel
let csLoaded = null;      // the filters those rows belong to

function fetchData() {
    const f = getFilters();
    if (!f.service || !f.p1 || !f.p2) return;

    fetch(`${API_URL}?service=${encodeURIComponent(f.service)}&p1=${encodeURIComponent(f.p1)}&p2=${encodeURIComponent(f.p2)}`)
        .then(res => res.json())
        .then(data => {
            if (window.jQuery && $.fn.DataTable && $.fn.DataTable.isDataTable('#serviceTable')) $('#serviceTable').DataTable().destroy();
            const tbody = document.querySelector('#serviceTable tbody');
            tbody.innerHTML = '';
            csRows = (data && data.data) || [];
            csLoaded = f;

            if (!data.data || data.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="25">No data found</td></tr>';
                return;
            }

            data.data.forEach((row, index) => {
                const tr = document.createElement('tr');

                tr.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${row.client_id}</td>
                    <td>${row.beneficiary}</td>
                    <td>${row.district}</td>
                    <td>${row.sector}</td>
                    <td>${row.cell}</td>
                    <td>${row.village}</td>
                    <td>${row.sex}</td>
                    <td>${row.dob || ''}</td>
                    <td>${calculateAge(row.dob)}</td>
                    <td>${row.zone || ''}</td>
                    <td>${flattenField(row.outcome)}</td>
                    <td>${row.insurance}</td>
                    <td>${row.date}</td>
                    <td>${row.service}</td>
                    <td>${flattenField(row.temperature)}</td>
                    <td>${flattenField(row.complaints)}</td>
                    <td>${flattenField(row.diagnostics)}</td>
                    <td>${flattenField(row.medicines)}</td>
                    <td>${flattenField(row.exams)}</td>
                    <td>${flattenField(row.acts)}</td>
                    <td>${flattenField(row.fever)}</td>
                    <td>${flattenField(row.case)}</td>
                    <td>${flattenField(row.consultant)}</td>
                    <td><a href="#" class="rec-link" data-client="${row.client_id}">
                        <span class="badge badge-success">RECORDS</span>
                    </a></td>
                `;
                tbody.appendChild(tr);
            });
            initTable();   // 7 Dec 2026: build the search / paging once the rows are there (it was built on an empty table)
        })
        .catch(err => console.error(err));
}

function initTable() {
    if (!window.jQuery || !$.fn.DataTable) return;
    if ($.fn.DataTable.isDataTable('#serviceTable')) $('#serviceTable').DataTable().destroy();
    /* 10 Dec 2026: no scrollX - it copied the header into a second table without this page's header style, so the
       column titles no longer lined up with the rows. The table now scrolls sideways inside .table-responsive. */
    $('#serviceTable').DataTable({ autoWidth: false, pageLength: 25, lengthMenu: [10, 25, 50, 100] });
}

/* 7 Dec 2026: Export Excel - the button had no action. It now downloads the report for the service and dates
   chosen in the form (the rows already on screen when they match, otherwise it reads them first), one line per
   visit with every column of the table; lists (complaints, diagnoses, medicines ...) go in one cell, separated by ";".
   CSV with BOM: opens in Excel with accents intact; numbers starting with 0 keep their 0. */
function plain(field) {
    if (field == null || field === '') return '';
    if (Array.isArray(field)) return field.map(it => {
        if (it && typeof it === 'object') return (it.description && it.quantity) ? `${it.description} (${it.quantity})` : Object.values(it).join(' ');
        return String(it);
    }).join('; ');
    if (typeof field === 'object') return Object.values(field).join(' ');
    return String(field).split(',').map(x => x.trim()).filter(Boolean).join('; ');
}
function csvCell(v) {
    v = v == null ? '' : String(v).replace(/<br\s*\/?>/gi, '; ').replace(/<[^>]+>/g, '').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim();
    if (/^0\d+$/.test(v)) v = '="' + v + '"';
    return '"' + v.replace(/"/g, '""') + '"';
}
function downloadCsv(rows, f) {
    const svcSel = document.querySelector('#filterForm select[name="service"]');
    const opt = svcSel ? [...svcSel.options].find(o => o.value === String(f.service)) : null;
    const svcName = opt ? opt.text.trim() : ('Service ' + f.service);
    const head = ['No', 'CLIENT ID', 'BENEFICIARY', 'DISTRICT', 'SECTOR', 'CELL', 'VILLAGE', 'SEX', 'D.O.B', 'AGE', 'Z/HZ/HD',
        'Resultats outcome [A,H,R,C,D]', 'INSURANCE', 'DATE', 'SERVICE', 'TEMPERATURE', 'COMPLAINTS', 'DIAGNOSTICS', 'MEDICINES',
        'EXAMS', 'ACTS', 'HISTORY OF FEVER', 'New/Old Case', 'CONSULTANT'];
    const lines = [[`Client Services Report - ${svcName} - ${f.p1} to ${f.p2}`], [], head];
    rows.forEach((r, i) => lines.push([i + 1, r.client_id, r.beneficiary, r.district, r.sector, r.cell, r.village, r.sex, r.dob || '',
        calculateAge(r.dob), r.zone || '', plain(r.outcome), r.insurance, r.date, r.service, plain(r.temperature), plain(r.complaints),
        plain(r.diagnostics), plain(r.medicines), plain(r.exams), plain(r.acts), plain(r.fever), plain(r.case), plain(r.consultant)]));
    const csv = '\uFEFF' + lines.map(l => l.map(csvCell).join(',')).join('\r\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    a.download = `Client_services_${svcName.replace(/[^A-Za-z0-9]+/g, '_')}_${f.p1}_${f.p2}.csv`;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}
document.getElementById('exportExcel').addEventListener('click', function () {
    const form = document.getElementById('filterForm');
    const f = { service: form.service.value, p1: form.p1.value, p2: form.p2.value };
    if (!f.service || !f.p1 || !f.p2) { alert('Choose a service and the dates first.'); return; }
    if (csLoaded && csLoaded.service === f.service && csLoaded.p1 === f.p1 && csLoaded.p2 === f.p2) {
        if (!csRows.length) { alert('No data for this service and period.'); return; }
        downloadCsv(csRows, f);
        return;
    }
    const btn = this, label = btn.textContent;
    btn.disabled = true; btn.textContent = 'Preparing...';
    fetch(`${API_URL}?service=${encodeURIComponent(f.service)}&p1=${encodeURIComponent(f.p1)}&p2=${encodeURIComponent(f.p2)}`)
        .then(res => res.json())
        .then(data => {
            const rows = (data && data.data) || [];
            if (!rows.length) { alert('No data for this service and period.'); return; }
            downloadCsv(rows, f);
        })
        .catch(() => alert('The report could not be read. Please try again.'))
        .finally(() => { btn.disabled = false; btn.textContent = label; });
});

/* 10 Dec 2026: RECORDS pointed to histor.php, which does not exist. It now opens the client's record
   (Records -> Client record, clientsx.php reads client_id by POST) in a new tab. */
document.querySelector('#serviceTable tbody').addEventListener('click', function (e) {
    const a = e.target.closest('.rec-link');
    if (!a) return;
    e.preventDefault();
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'clientsx.php';
    form.target = '_blank';
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'client_id';
    input.value = a.dataset.client;
    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
    form.remove();
});

/* IMPORTANT FIX:
   - Only OPEN new page
   - Do NOT load data here
*/
document.querySelector('#filterForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const params = new URLSearchParams(formData).toString();

    // open NEW page (report page)
    window.open(`client_servicesx.php?${params}`, '_blank');
});

/* Auto-load ONLY when page opens with params (it was loaded twice) */
window.addEventListener('load', () => {
    const f = getFilters();
    const sel = document.querySelector('#filterForm select[name="service"]');
    if (sel && f.service) sel.value = f.service;
    if (f.service && f.p1 && f.p2) {
        fetchData();
    }
});
</script>

<script src="js/jquery-3.6.0.min.js"></script>
<script src="js/jquery.dataTables.min.js"></script>

<script>
$(document).ready(function() {
    if (!getFilters().service) initTable();   // empty page: the table still gets its search / paging
});
</script>

</body>
</html>
