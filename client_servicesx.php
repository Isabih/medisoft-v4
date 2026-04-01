<?php
session_start();
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

// Session timeout
$idletime = 900;
if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
        header("Location: logout.php");
        exit;
    }
}
$_SESSION['timeout'] = time();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Services</title>

    <!-- CSS -->
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="bootstrap/css/jquery.dataTables.min.css" rel="stylesheet">
    <link href="dist/css/style.min.css" rel="stylesheet">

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

        .button:hover {
            opacity: 0.8;
        }

        input,
        select {
            border: 1px solid #069;
            height: 32px;
            padding-left: 10px;
            font-size: 16px;
        }
    </style>

    <!-- JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="bootstrap/js/jquery.dataTables.min.js"></script>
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

    <table id="serviceTable" class="display table table-bordered" style="width:100%">
        <thead>
            <tr bgcolor="#AAD5FF">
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
            <!-- Data populated dynamically -->
        </tbody>
    </table>

   <script>
$(document).ready(function () {

    // Initialize DataTable
    var table = $('#serviceTable').DataTable({
        processing: true,
        serverSide: false,
        ajax: {
            url: 'http://localhost/hie/medisoft/app/api/reports/client_servicesx_api.php',
            type: 'GET', // <-- Use GET instead of POST
            data: function (d) {
                return {
                    service: $('select[name="service"]').val(),
                    p1: $('input[name="p1"]').val(),
                    p2: $('input[name="p2"]').val()
                };
            },
            dataSrc: function (json) {
                if (json.error) {
                    alert(json.error);
                    return [];
                }
                return json.data || [];
            }
        },
        columns: [
            { data: 'no' },
            { data: 'client_id' },
            { data: 'beneficiary' },
            { data: 'district' },
            { data: 'sector' },
            { data: 'cell' },
            { data: 'village' },
            { data: 'sex' },
            { data: 'dob' },
            { data: 'age' },
            { data: 'zhzd' },
            { data: 'outcome' },
            { data: 'insurance' },
            { data: 'date' },
            { data: 'service_name' },
            { data: 'temperature' },
            { data: 'complaints' },
            { data: 'diagnostics' },
            { data: 'medicines' },
            { data: 'exams' },
            { data: 'acts' },
            { data: 'history_fever' },
            { data: 'new_old_case' },
            { data: 'consultant' },
            { data: 'records' }
        ],
        pageLength: 25,
        scrollX: true
    });

    // Reload table on form submit
    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        table.ajax.reload();
    });
});
</script>

</body>
</html>