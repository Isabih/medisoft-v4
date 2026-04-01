<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Services</title>
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .button {
            border: hidden;
            border-radius: 4px;
            background-color: #096;
            color: #fff;
            padding: 10px;
            font-size: 16px;
            cursor: pointer;
        }
        .button:hover { opacity: 0.8; }
        input, select { border: 1px solid #069; height: 32px; padding-left: 10px; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 5px; text-align: left; }
        th { background-color: #AAD5FF; }
    </style>
</head>
<body class="p-3">

<h3>Client Services Report</h3>
<form id="filterForm" class="mb-3">
    <div class="row g-2">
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
            <input type="date" name="p1" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="col-auto">
            <input type="date" name="p2" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="col-auto">
            <button type="submit" class="button">Filter</button>
        </div>
    </div>
</form>

<table id="serviceTable">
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
        <!-- Data rows will go here -->
    </tbody>
</table>

<script>
const API_URL = 'http://localhost/hie/medisoft/app/api/reports/client_servicesx_api.php';

function fetchData() {
    const service = document.querySelector('select[name="service"]').value;
    const p1 = document.querySelector('input[name="p1"]').value;
    const p2 = document.querySelector('input[name="p2"]').value;

    fetch(`${API_URL}?service=${service}&p1=${p1}&p2=${p2}`)
    .then(res => res.json())
    .then(data => {
        const tbody = document.querySelector('#serviceTable tbody');
        tbody.innerHTML = ''; // clear previous rows

        if (!data.data || data.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="25">No data found</td></tr>';
            return;
        }

        data.data.forEach((row, index) => {
            const age = row.dob ? new Date().getFullYear() - new Date(row.dob).getFullYear() : '';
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
                <td>${age}</td>
                <td>${row.zone || ''}</td>
                <td>${Array.isArray(row.outcome) ? row.outcome.join(', ') : row.outcome}</td>
                <td>${row.insurance}</td>
                <td>${row.date}</td>
                <td>${row.service}</td>
                <td>${Array.isArray(row.temperature) ? row.temperature.join(', ') : row.temperature}</td>
                <td>${Array.isArray(row.complaints) ? row.complaints.join(', ') : row.complaints}</td>
                <td>${Array.isArray(row.diagnostics) ? row.diagnostics.join(', ') : row.diagnostics}</td>
                <td>${Array.isArray(row.medicines) ? row.medicines.join(', ') : row.medicines}</td>
                <td>${Array.isArray(row.exams) ? row.exams.join(', ') : row.exams}</td>
                <td>${Array.isArray(row.acts) ? row.acts.join(', ') : row.acts}</td>
                <td>${Array.isArray(row.fever) ? row.fever.join(', ') : row.fever}</td>
                <td>${Array.isArray(row.case) ? row.case.join(', ') : row.case}</td>
                <td>${Array.isArray(row.consultant) ? row.consultant.join(', ') : row.consultant}</td>
                <td><a href="${row.records}" target="_blank">View</a></td>
            `;
            tbody.appendChild(tr);
        });
    })
    .catch(err => console.error('Error fetching data:', err));
}

// Load data on form submit
document.querySelector('#filterForm').addEventListener('submit', e => {
    e.preventDefault();
    fetchData();
});

// Initial load
fetchData();
</script>

</body>
</html>