<?php
session_start();
require_once 'link2.php';
$database = new Database();
$pdo = $database->connect();

/* AUTH CHECK */
if (empty($_SESSION['valid_user']) || empty($_SESSION['name'])) {
    header("Location: login.php");
    exit;
}

$usr = $_SESSION['name'];
// App root derived from the request instead of hardcoded, so this still
// resolves after the app is moved to a different vhost/directory.
$base_url = $apiBaseUrl . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/app/api/historic/';

/* CLIENT ID */
$code = $_GET['client_id'] ?? null;
if (!$code) die("Client ID missing");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Patient - Historic</title>

    <!-- Bootstrap 5 -->
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="assets/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="assets/css/buttons.dataTables.min.css">

    <!-- Icons (optional) -->
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">

    <style>
        body {
            background-image: url('img/31.jpg');
            background-size: cover;
            background-attachment: fixed;
            font-family: Arial, sans-serif;
        }

        /* ==========================
   GENERAL TABLE STYLING
========================== */

        #historic {
            background-color: #ffffff;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        #historic thead th {
            background-color: #ffffff;
            color: #2c3e50;
            text-align: center;
            font-weight: 600;
            border-bottom: 2px solid #27AE60;
            white-space: nowrap;
        }

        #historic tbody td {
            padding: 6px 10px;
            vertical-align: top;
        }

        #historic tbody tr {
            border-bottom: 1px solid #f0f0f0;
        }

        #historic tbody tr:hover {
            background-color: #F8F9F9;
        }

        /* ==========================
   VITALS COLORING
========================== */

        .critical {
            color: #C0392B;
            font-weight: bold;
            background: #FDEDEC;
            padding: 2px 6px;
            border-radius: 3px;
        }

        .abnormal {
            color: #E67E22;
            font-weight: bold;
        }

        .normal {
            color: #2c3e50;
        }

        /* ==========================
   SEARCH BOX STYLING
========================== */

        .dataTables_wrapper .dataTables_filter {
            text-align: right;
        }

        .dataTables_wrapper .dataTables_filter label {
            font-weight: 600;
            color: #2c3e50;
        }

        .dataTables_wrapper .dataTables_filter input {
            margin-left: 8px;
            border-radius: 20px;
            border: 1px solid #27AE60;
            padding: 6px 14px;
            outline: none;
            transition: 0.3s;
        }

        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #2ECC71;
            box-shadow: 0 0 6px rgba(46, 204, 113, 0.5);
        }

        /* ==========================
   PAGINATION (PREV / NEXT)
========================== */

        .dataTables_wrapper .dataTables_paginate {
            padding-top: 8px;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            padding: 4px 12px;
            margin: 2px;
            border-radius: 4px;
            border: 1px solid #27AE60 !important;
            background: #ffffff !important;
            color: #27AE60 !important;
            font-weight: 600;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #27AE60 !important;
            color: #ffffff !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #27AE60 !important;
            color: #ffffff !important;
            border: 1px solid #27AE60 !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
            color: #aaa !important;
            border-color: #ddd !important;
            cursor: not-allowed;
        }

        /* ==========================
   "SHOWING X TO Y OF Z"
========================== */

        .dataTables_wrapper .dataTables_info {
            font-weight: 600;
            color: #2c3e50;
            padding-top: 8px;
        }

        /* ==========================
   EXPORT BUTTON
========================== */

        .btn-success {
            background-color: #27AE60 !important;
            border-color: #27AE60 !important;
            color: #ffffff !important;
            border-radius: 5px;
            padding: 6px 14px;
            font-weight: bold;
        }

        .btn-success:hover {
            background-color: #2ECC71 !important;
        }
    </style>
</head>

<body>
    <div class="container-fluid py-4 m-3 bg-light rounded w-100 " style="height: 100vh; overflow-y: hidden;">
        <div class="row">
            <div class="col-md-12">

                <h2 class="text-center fw-bold text-dark mb-4" style="text-shadow:1px 1px 3px #ccc;">
                    Patient History
                </h2>

                <table id="historic" class="table table-striped">
                    <thead>
                        <tr>
                            <th>DATES</th>
                            <th>SIGNES VITAUX</th>
                            <th>AGE</th>
                            <th>SEX</th>
                            <th>SERVICE</th>
                            <th>CONSULTATION</th>
                            <th>DIAGNOSIS</th>
                            <th>SECOND DIAGNOSIS</th>
                            <th>PLAINT</th>
                            <th>LAB EXAMS & RESULTS</th>
                            <th>MEDICINES</th>
                            <th>CONSUMMABLES</th>
                            <th>MEDICAL ACTS</th>
                            <th>MEDICAL HISTORY</th>
                            <th>USER</th>
                            <th>HOSPITALISATION</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <!-- jQuery first -->
    <script src="assets/js/jquery-3.7.1.min.js"></script>

    <!-- Bootstrap JS -->
    <script src="assets/js/bootstrap.bundle.min.js"></script>

    <!-- DataTables JS -->
    <script src="assets/js/jquery.dataTables.min.js"></script>
    <script src="assets/js/dataTables.buttons.min.js"></script>
    <script src="assets/js/jszip.min.js"></script>
    <script src="assets/js/buttons.html5.min.js"></script>

    <script>
        $(document).ready(function() {
            const baseUrl = "<?= $base_url ?>";

            $('#historic').DataTable({
                ajax: {
                    url: baseUrl + 'historic.php',
                    data: {
                        client_id: <?= (int)$code ?>
                    },
                    dataSrc: 'data',
                    error: function(xhr) {
                        console.error("AJAX Error:", xhr.responseText);
                    },
                    complete: function(json) {
                        console.log("API Response:", json.responseJSON);
                    }
                },
                columns: [{
                        data: 'date'
                    },
                    {
                        data: 'vitals',
                        render: function(v) {
                            if (!v) return '';
                            return v.map(x => {
                                let cls = x.status === 'critical' ? 'critical' :
                                    x.status === 'abnormal' ? 'abnormal' : 'normal';
                                return `<div class="${cls}"><b>${x.label}:</b> ${x.value}</div>`;
                            }).join('');
                        }
                    },
                    {
                        data: 'age'
                    },
                    {
                        data: 'sex'
                    },
                    {
                        data: 'service'
                    },
                    {
                        data: 'consultation'
                    },
                    {
                        data: 'diagnosis'
                    },
                    {
                        data: 'secondDiagnosis'
                    },
                    {
                        data: 'plaint'
                    },
                    
                    {
                        data: 'labs',
                    },
                    {
                        data: 'medicines'
                    },
                    {
                        data: 'consumables'
                    },
                    {
                        data: 'acts'
                    },
                    {
                        data: 'history'
                    },
                    {
                        data: 'user'
                    },
                    {
                        data: 'hospitalisation'
                    }
                ],
                scrollX: true,
                order: [
                    [0, 'desc']
                ],
                pageLength: 25,
                dom: "<'row mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-end'Bf>>" +
                    "<'row'<'col-sm-12'tr>>" +
                    "<'row mt-2'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Export Excel',
                    className: 'btn btn-success',
                    title: 'Patient History - <?= htmlspecialchars($code) ?>',
                    exportOptions: {
                        columns: ':visible'
                    }
                }]
            });
        });
    </script>
</body>

</html>