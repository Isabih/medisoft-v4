<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Client Services</title>

<!-- Bootstrap CSS -->
<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">

<!-- DataTables CSS -->
<link href="bootstrap/css/jquery.dataTables.min.css" rel="stylesheet">

<style>
body {
    padding: 20px;
    background-color: #f4f6f9;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* Modern button */
.button {
    border: none;
    border-radius: 5px;
    background-color: #096;
    color: #fff;
    font-size: 16px;
    padding: 8px 18px;
    cursor: pointer;
    transition: all 0.3s ease;
}
.button:hover {
    background-color: #0b8;
}

/* Inputs and selects */
input, select {
    border: 1px solid #069;
    height: 35px;
    padding: 5px 10px;
    font-size: 16px;
    border-radius: 4px;
}

/* Modern table */
#serviceTable {
    width: 100% !important;
    border-collapse: collapse;
}
#serviceTable thead th {
    background: linear-gradient(90deg, #6fb1fc, #aad5ff);
    color: #000;
    text-align: center;
    font-weight: bold;
}
#serviceTable tbody tr:nth-child(even) {
    background-color: #e6f9e6;
}
#serviceTable tbody tr:nth-child(odd) {
    background-color: #ffffff;
}
#serviceTable tbody tr:hover {
    background-color: #ffe599;
}
#serviceTable td, #serviceTable th {
    padding: 8px;
    vertical-align: middle;
    font-size: 14px;
}

/* Record badge */
.badge-record {
    background-color: #28a745;
    color: #fff;
    font-size: 12px;
    padding: 4px 6px;
    border-radius: 4px;
    text-decoration: none;
}
</style>
</head>
<body>

<h3>Client Services Report</h3>

<!-- Filter Form -->
<form id="filterForm" class="mb-3" action="client_servicesx.php" method="POST" target="_blank">
    <div class="row g-2 align-items-center">
      service
        <div class="col-auto">
            <select class="form-control" name="service" required>
                <option value="">Select Service...</option>
                <option value="1">OPD ADULTS</option>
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
        <div class="col-auto">
          From
            <input type="date" name="p1" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="col-auto">
          TO
            <input type="date" name="p2" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="col-auto">
            <button type="submit" class="button">OK</button>
        </div>
<div class="col-auto">
    <button type="button" class="button" id="exportExcel" style="background-color:#28a745;">Export Excel</button>
</div>
    </div>
</form>

<!-- Data Table -->
<div class="table-responsive">
<table id="serviceTable" class="table table-striped table-bordered display">
    <thead>
        <tr>
            <th>No</th>
            <th>CLIENT ID</th>
            <th>BENEFICIARY</th>
            <th>DISTRICT</th>
            <th>SECTOR</th>
            <th>CELL</th>
            <th>VILLAGE</th>
            <th>SEX</th>
            <th>D.O.B</th>
            <th>AGE</th>
            <th>Z/HZ/HD</th>
            <th>OUTCOME</th>
            <th>INSURANCE</th>
            <th>DATE</th>
            <th>SERVICE</th>
            <th>TEMPERATURE</th>
            <th>COMPLAINTS</th>
            <th>DIAGNOSTICS</th>
            <th>MEDICINES</th>
            <th>EXAMS</th>
            <th>ACTS</th>
            <th>HISTORY OF FEVER</th>
            <th>New/Old Case</th>
            <th>CONSULTANT</th>
            <th>RECORDS</th>
        </tr>
    </thead>
    <tbody>
        <!-- Data will be loaded here dynamically via PHP or JS -->
    </tbody>
</table>
</div>
<script>
const API_URL = 'http://localhost/hie/medisoft/app/api/reports/client_servicesx_api.php';

function flattenField(field) {
    if (!field) return '';

    // If it's an array
    if (Array.isArray(field)) {
        return field.map(item => {
            if (typeof item === 'object') {
                if (item.description && item.quantity) {
                    return `- ${item.description} (${item.quantity})`;
                }
                return `- ${Object.values(item).join(' ')}`;
            }
            return `- ${item}`;
        }).join('<br>'); // 👈 new line in HTML
    }

    // If it's a string like "a, b, c"
    if (typeof field === 'string') {
        return field
            .split(',')
            .map(item => `- ${item.trim()}`)
            .join('<br>'); // 👈 new line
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

function fetchData() {
    const service = document.querySelector('select[name="service"]').value;
    const p1 = document.querySelector('input[name="p1"]').value;
    const p2 = document.querySelector('input[name="p2"]').value;

    fetch(`${API_URL}?service=${service}&p1=${p1}&p2=${p2}`)
        .then(res => res.json())
        .then(data => {
            const tbody = document.querySelector('#serviceTable tbody');
            tbody.innerHTML = ''; // Clear previous rows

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
                    <td><a href="${row.records}" target="_blank"><span class="badge badge-success" style="height:15px;padding-top:1px;">RECORDS</span></a></td>
                `;
                tbody.appendChild(tr);
            });
        })
        .catch(err => console.error('Error fetching data:', err));
}

// Load data on form submit
document.querySelector('#filterForm').addEventListener('submit', e => {
    e.preventDefault();  // keep fetch
    fetchData();          // fetch table data
    // open the blank page with form submission
    const form = e.target;
    const formData = new FormData(form);
    const params = new URLSearchParams(formData).toString();
    window.open(`${form.action}?${params}`, '_blank');
});

// Export Excel button
document.getElementById('exportExcel').addEventListener('click', () => {
    const table = document.getElementById('serviceTable');
    const wb = XLSX.utils.table_to_book(table, { sheet: "Sheet1" });
    XLSX.writeFile(wb, "Client_Services_Report.xlsx");
});
// Initial load
fetchData();
</script>
<script src="js/jquery-3.6.0.min.js"></script>
<script src="bootstrap/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function() {
    $('#serviceTable').DataTable({
        scrollX: true,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
    });
});
</script>

</body>
</html>