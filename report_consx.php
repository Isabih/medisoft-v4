<?php 
session_start();

if (!isset($_SESSION['valid_user'])) {
    header("Location: login.php");
    exit;
}

$user = $_GET['user'] ?? '';
$p1 = $_GET['p1'] ?? '';
$p2 = $_GET['p2'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<title>Diagnostic Report - Medisoft HIS</title>

<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="bootstrap/css/jquery.dataTables.min.css" rel="stylesheet">

<!-- ✅ DataTables Buttons CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">

<style>
body { background: #f8f9fa; }

.modern-container { padding: 20px; }

.filter-card, .table-container {
    background: white;
    border-radius: 16px;
    padding: 1.5rem;
    box-shadow: 0 4px 16px rgba(0,0,0,0.1);
    margin-bottom: 2rem;
}

.modern-btn {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    border-radius: 12px;
    padding: 0.7rem 1.5rem;
    border: none;
}

.table-container {
    height: 70vh;
    overflow: auto;
}

table {
    min-width: 2000px;
}

/* ✅ HEADER COLOR */
#reportTable thead th {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    position: sticky;
    top: 0;
}
</style>
</head>

<body>

<div class="modern-container">

<!-- FILTER -->
<div class="filter-card">
    <form method="GET" target="_blank">

        <div class="row g-3">

            <div class="col-md-3">
                <label>Healthcare Provider</label>
                <select id="userSelect" name="user" class="form-control"></select>
            </div>

            <div class="col-md-3">
                <label>From Date</label>
                <input type="date" name="p1" class="form-control" value="<?= $p1 ?: date('Y-m-d') ?>">
            </div>

            <div class="col-md-3">
                <label>To Date</label>
                <input type="date" name="p2" class="form-control" value="<?= $p2 ?: date('Y-m-d') ?>">
            </div>

            <div class="col-md-3 d-flex align-items-end">
                <button class="modern-btn w-100">Generate Report</button>
            </div>

        </div>
    </form>
</div>

<?php if ($user && $p1 && $p2): ?>



<h5>Report from <b><?= $p1 ?></b> to <b><?= $p2 ?></b></h5>

<table id="reportTable" class="table table-bordered table-sm">
<thead>
<tr>
<th>No</th>
<th>Client ID</th>
<th>Beneficiary</th>
<th>District</th>
<th>Sector</th>
<th>Cell</th>
<th>Village</th>
<th>Sex</th>
<th>DOB</th>
<th>Age</th>
<th>Dept</th>
<th>Outcome</th>
<th>Insurance</th>
<th>Date</th>
<th>Service</th>
<th>Temp</th>
<th>Complaint</th>
<th>Diagnosis</th>
<th>Medicine</th>
<th>Exams</th>
<th>Acts</th>
<th>Fever</th>
<th>Case</th>
</tr>
</thead>
<tbody></tbody>
</table>

</div>

<?php endif; ?>



<!-- JS -->
<script src="js/jquery-3.6.0.min.js"></script>
<script src="js/jquery.dataTables.min.js"></script>

<!-- ✅ Buttons JS -->
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

<script>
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
const API_URL = "app/api/reports/report_consx_api.php";

// Load users
fetch(API_URL + "?action=getUsers")
.then(res => res.json())
.then(data => {
    let select = document.getElementById("userSelect");

    data.forEach(user => {
        let opt = document.createElement("option");
        opt.value = user.user;
        opt.textContent = user.fullname;

        if (user.user == "<?= $user ?>") opt.selected = true;

        if (!"<?= $user ?>" && user.fullname.toLowerCase().includes("medisoft admin")) {
            opt.selected = true;
        }

        select.appendChild(opt);
    });
});

<?php if ($user && $p1 && $p2): ?>

fetch(`${API_URL}?action=getReport&user=<?= $user ?>&p1=<?= $p1 ?>&p2=<?= $p2 ?>`)
.then(res => res.json())
.then(data => {

    let tbody = document.querySelector("#reportTable tbody");
    let i = 0;

    data.forEach(row => {
        i++;

        tbody.innerHTML += `
        <tr>
            <td>${i}</td>
            <td>${row.client_id}</td>
            <td>${row.beneficiary}</td>
            <td>${row.district || ''}</td>
            <td>${row.sector || ''}</td>
            <td>${row.cell || ''}</td>
            <td>${row.village || ''}</td>
            <td>${row.sex}</td>
            <td>${row.dob}</td>
            <td>${row.age}</td>
            <td>${row.department}</td>
            <td>${row.outcome || ''}</td>
            <td>${row.insurance}</td>
            <td>${row.date}</td>
            <td>${row.service}</td>
            <td>${row.temperature || ''}</td>
            <td>${flattenField(row.complaints) || ''}</td>
            <td>${flattenField(row.diagnosis) || ''}</td>
            <td>${flattenField(row.medicines) || ''}</td>
            <td>${flattenField(row.labs) || ''}</td>
            <td>${flattenField(row.acts) || ''}</td>
            <td>${row.fever_history || ''}</td>
            <td>${row.case_type || ''}</td>
        </tr>`;
    });

    $('#reportTable').DataTable({
       
    
        scrollCollapse: true,
        paging: false,

        dom: 'Bfrtip',   // ✅ enables buttons

        buttons: [
            'excelHtml5',
            'pdfHtml5',
            'print'
        ]
    });

});

<?php endif; ?>

</script>

</body>
</html>