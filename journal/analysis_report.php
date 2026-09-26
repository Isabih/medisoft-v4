<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Analysis Report</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

    <?php

    $serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    $apiBaseUrl = $isHttps . '://' . $serverName;

    // App root = one directory above this script (journal/ is a direct child
    // of the install root), derived from the request instead of hardcoded so
    // this keeps working after a move to a different vhost/directory.
    $appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
    $apiRoot = $apiBaseUrl . $appRoot . '/app/api/';
    $cashierAnalysisBase = $apiRoot . 'cashier/analysis/';

    $analysisreporturl = $cashierAnalysisBase . 'analysis_report_api.php';

    ?>

    <div class="container-fluid">

        <h4 class="mb-4">Cashier Analysis Report</h4>

        <div class="card mb-4">
            <div class="card-body">

                <div class="row g-3 align-items-end">

                    <div class="col-md-3">
                        <label>Date</label>
                        <input type="date" id="analysisDate" class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label>Search Patient</label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Search beneficiary">
                    </div>

                    <div class="col-md-2">
                        <button class="btn btn-primary w-100" id="loadBtn">
                            Load
                        </button>
                    </div>

                </div>

            </div>
        </div>


        <div class="card shadow-sm">

            <div class="card-body">

                <div class="table-responsive">

                    <div class="container-fluid">

                        <h5 class="mb-3">
                            NOT PAID ITEMS OF THE
                            <span id="analysisDateLabel" class="text-danger fw-bold"></span>
                        </h5>

                        <table class="table table-bordered table-sm">

                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Code</th>
                                    <th>Beneficiary</th>
                                    <th>Insurance</th>
                                    <th>Items</th>
                                    <th>User</th>
                                    <th class="text-end">
                                        TOTAL TO BE PAID<br>(TM + not insured items)
                                    </th>
                                    <th>Clear</th>
                                </tr>
                            </thead>

                            <tbody id="analysisTable"></tbody>

                        </table>

                        <h5>
                            MANQUANT (LOSS):
                            <span id="lossTotal" class="text-danger fw-bold"></span>
                        </h5>

                    </div>

                    <script>
                        const USER_ACC = "<?= $_SESSION['acc'] ?? '' ?>";
                        const USER_TITU = "<?= $_SESSION['titu'] ?? '' ?>";
                        const USER_ADM = "<?= $_SESSION['adm'] ?? '' ?>";
                    </script>

                </div>

            </div>

        </div>

    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        const ANALYSIS_REPORT_URL = <?= json_encode($analysisreporturl); ?>;
    </script>

    <script src="js/manage_cashier_reports.js"></script>

</body>

</html>