<?php
// Include necessary files
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/reports/LabReportController.php';
require_once __DIR__ . '/../../models/reports/LabReportModel.php';

// instantiate PDO-backed model (link2.php provides Database)
$pdo = (new Database())->connect();
$labModel = new LabReportModel($pdo);

// fetch exams list
$tests = $labModel->getExams();

// ensure $choice is defined
$choice = $choice ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Lab Report</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<style>
    body {
         background-color: #A7E4E9,#65E5EE;

}
    .card { border-radius: 10px; }
    .table th { background: #678EF7; color: white; }
</style>
</head>

<body>

<div class="container-fluid mt-4">

    <div class="card shadow p-4">
        <!-- FILTER -->
        <div class="row g-3">

            <div class="col-md-4">
                <label>Lab Test</label>
                <select id="item_id" class="form-select">
                    <option value="">Loading tests...</option>
                    <?php
                    // $tests is an array returned by LabReportModel::getExams()
                    foreach ($tests as $row) {
                        $selected = ($choice == $row['act_id']) ? 'selected' : '';
                        echo "<option value='{$row['act_id']}' $selected>{$row['act']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="col-md-3">
                <label>From</label>
                <input type="date" id="date_from" class="form-control">
            </div>

            <div class="col-md-3">
                <label>To</label>
                <input type="date" id="date_to" class="form-control">
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button id="loadReport" class="btn btn-primary w-100">Load</button>
            </div>
        </div>

        <div id="reportHeader" class="text-center mb-3"></div>

        <!-- TABLE -->
        <div class="table-responsive">
            <table class="table table-bordered" id="reportTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Client ID</th>
                        <th>DOB</th>
                        <th>Age</th>
                        <th>Sex</th>
                        <th>Result</th>
                        <th>Result Time</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

    </div>
</div>

<script>
const API_URL = "../../api/reports/lab_report_api.php";

/* ================= LOAD REPORT ================= */
$("#loadReport").click(function() {

    let exam_id = $("#item_id").val(); // 👈 comes from dropdown
    let date_from = $("#date_from").val();
    let date_to = $("#date_to").val();

    if (!exam_id) {
        alert("Please select a test");
        return;
    }

    $.ajax({
        url: API_URL,
        method: "POST",
        data: { exam_id, date_from, date_to },
        dataType: 'json',
        success: function(response) {

            if (!response.success) {
                alert(response.message);
                return;
            }

            let rows = "";

            response.data.forEach(row => {

                let sex = (row.sex == 1) ? "Male" :
                          (row.sex == 2) ? "Female" : row.sex;

                rows += `
                    <tr>
                        <td>${row.no}</td>
                        <td>${row.beneficiary}</td>
                        <td>${row.client_id}</td>
                        <td>${row.dob}</td>
                        <td>${row.age_years}</td>
                        <td>${sex}</td>
                        <td>${row.result}</td>
                        <td>${row.result_time}</td>
                    </tr>
                `;
            });

            $("#reportTable tbody").html(rows);

            // HEADER
            let meta = response.meta;

            $("#reportHeader").html(`
                <h5>${meta.test_name.toUpperCase()} REPORT</h5>
                <small>${meta.date_from} → ${meta.date_to}</small><br>
                <b>${meta.district} DISTRICT</b><br>
                <b>${meta.facility}</b>
            `);
        }
    });

});

/* ================= INIT ================= */
$(document).ready(function() {

    let today = new Date().toISOString().split('T')[0];
    $("#date_from").val(today);
    $("#date_to").val(today);

    // loadTests(); // 👈 important
});
</script>

</body>
</html>