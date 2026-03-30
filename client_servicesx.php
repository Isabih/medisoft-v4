<?php
session_start();
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Client Services Report</title>

    <!-- Bootstrap -->
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">

    <!-- DataTable -->
    <link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet">

    <style>
        body { padding: 15px; }
        table { font-size: 13px; }
        th { white-space: nowrap; }
    </style>
</head>

<body>

<!-- ================= FORM ================= -->
<form id="reportForm" method="GET" target="_blank">
    <table class="table table-bordered">
        <tr>
            <td>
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
            </td>

          
            <td>From</td>
            <td><input type="date" name="p1" class="form-control" value="<?= $p1 ?>" required></td>

            <td>To</td>
            <td><input type="date" name="p2" class="form-control" value="<?= $p2 ?>" required></td>

            <td>
                <button type="submit" class="btn btn-success">Load</button>
                <button type="button" onclick="exportExcel()" class="btn btn-primary">Export Excel</button>
            </td>
        </tr>
    </table>
</form>

<!-- ================= TABLE ================= -->
<div style="overflow:auto;">
<table id="reportTable" class="table table-bordered table-striped">
    <thead class="table-dark">
         </tr>
        <tr bgcolor="#0f0e0e">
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

<!-- ================= JS ================= -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<script>
let table;

document.getElementById("reportForm").addEventListener("submit", function(e){
    e.preventDefault();

    const formData = new FormData(this);

    fetch("http://localhost/hie/medisoft/app/api/reports/client_servicesx_api.php?" + new URLSearchParams(formData))
    .then(res => res.json())
    .then(res => {

        let data = res.data || res;

        if(table){
            table.destroy();
        }

        let tbody = document.querySelector("#reportTable tbody");
        tbody.innerHTML = "";

        data.forEach((row, index) => {
    let tr = `<tr>
        <td>${index + 1}</td>
        <td>${row.client_id ?? ''}</td>
        <td>${row.beneficiary ?? ''}</td>
        <td>${row.district ?? ''}</td>
        <td>${row.sector_name ?? ''}</td>
        <td>${row.cell_name ?? ''}</td>
        <td>${row.village_name ?? ''}</td>
        <td>${row.sex ?? ''}</td>
        <td>${row.dob ?? ''}</td>
        <td>${row.age ?? ''}</td>
        <td>${row.department_aff ?? ''}</td>
        <td>${(row.outcome || []).join('<br>')}</td>
        <td>${row.insurance ?? ''}</td>
        <td>${row.date ?? ''}</td>
        <td>${row.service_name ?? ''}</td>
        <td>${(row.temperature || []).join('<br>')}</td>
        <td>${(row.complaints || []).join('<br>')}</td>
        <td>${(row.diagnostics || []).join('<br>')}</td>
        <td>${(row.medicines || []).join('<br>')}</td>
        <td>${(row.exams || []).join('<br>')}</td>
        <td>${(row.acts || []).join('<br>')}</td>
        <td>${(row.history_fever || []).join('<br>')}</td>
        <td>${row.new_old_case ?? ''}</td>
        <td>${(row.consultants || []).join('<br>')}</td>
        <td><a href="histor.php?client=${row.client_id}" target="_blank">
            <span class="badge badge-success" style="height:15px;padding-top:1px;">RECORDS</span>
        </a></td>
    </tr>`;
    tbody.innerHTML += tr;
});

        // DataTable (NO pagination)
        table = $('#reportTable').DataTable({
            paging: false,
            searching: true,
            ordering: true,
            info: true
        });

    })
    .catch(err => {
        alert("Error loading data");
        console.error(err);
    });
});


/* ================= EXPORT EXCEL ================= */
function exportExcel() {
    let table = document.getElementById("reportTable");
    let html = table.outerHTML;

    let url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
    let a = document.createElement('a');
    a.href = url;
    a.download = 'client_services_report.xls';
    a.click();
}
</script>

</body>
</html>