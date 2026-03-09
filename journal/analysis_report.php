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

    $apiRoot = $apiBaseUrl . '/hie/medisoft/app/api/';
    $cashierAnalysisBase = $apiRoot . 'cashier/analysis/';

    $analysisreporturl = $cashierAnalysisBase . 'analysis_report_api.php';

    ?>

    <div class="container py-4">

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

                    <table class="table table-bordered table-sm align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>No</th>
                                <th>Code</th>
                                <th>Beneficiary</th>
                                <th>Insurance</th>
                                <th>Items</th>
                                <th class="text-end">
                                    TOTAL TO BE PAID<br>
                                    (TM + not insured items)
                                </th>
                                <th>Clear</th>
                            </tr>

                        </thead>

                        <tbody id="analysisTable">

                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    Select a date to load data
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        <h5 class="mt-3">
            MANQUANT (LOSSes):
            <span class="text-danger fw-bold" id="lossTotal">0 RWF</span>
        </h5>

    </div>


    <script>
        const ANALYSIS_REPORT_URL = <?= json_encode($analysisreporturl); ?>;

        const USER_ACC = <?= json_encode($_SESSION['acc'] ?? '') ?>;
        const USER_TITU = <?= json_encode($_SESSION['titu'] ?? '') ?>;
        const USER_ADM = <?= json_encode($_SESSION['adm'] ?? '') ?>;
    </script>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="js/manage_cashier_reports.js"></script>

</body>

</html>