<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Paid Item Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <?php

    $serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    $apiBaseUrl = $isHttps . '://' . $serverName;

    // Base API root — derived from the request instead of hardcoded
    // (cashier/analysis/ is two levels under the install root), so it still
    // resolves after a move.
    $appRoot = rtrim(dirname(dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
    $apiRoot = $apiBaseUrl . $appRoot . '/app/api/';

    // Cashier Analysis Base
    $cashierAnalysisBase = $apiRoot . 'cashier/analysis/';

    // Final endpoint
    $apiPaidItemReportUrl = $cashierAnalysisBase . 'paid_item_report_api.php';

    // echo '<script>const API_PAID_ITEM_REPORT_URL = "' . $apiPaidItemReportUrl . '";</script>';
    ?>
    <div class="container py-4">

        <h4 class="mb-4">Paid Item Report</h4>

        <!-- Date Filter -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label>From</label>
                        <input type="date" id="fromDate" class="form-control">

                    </div>
                    <div class="col-md-3">
                        <label>To</label>
                        <input type="date" id="toDate" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-primary w-100" id="filterBtn">
                            Filter
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Selected Range -->
        <div class="mb-3">
            <h6 id="selectedRange" class="text-muted"></h6>
        </div>

        <!-- Summary Cards -->
        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="card shadow-sm border-success">
                    <div class="card-body text-center">
                        <h6>Total en Caisse</h6>
                        <h4 class="text-success" id="totalCaisse">0 RWF</h4>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm border-danger">
                    <div class="card-body text-center">
                        <h6>Total Debt</h6>
                        <h4 class="text-danger" id="totalDebt">0 RWF</h4>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm border-primary">
                    <div class="card-body text-center">
                        <h6>Global Total</h6>
                        <h4 class="text-primary" id="globalTotal">0 RWF</h4>
                    </div>
                </div>
            </div>

        </div>

        <!-- Details Table -->
        <!-- <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Type</th>
                                <th>Item</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody id="reportTable">
                            <tr>
                                <td colspan="5" class="text-center">No data</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div> -->

    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const API_PAID_ITEM_REPORT_URL = <?= json_encode($apiPaidItemReportUrl); ?>;
    </script>
    <script src="js/paid_item_report.js"></script>

</body>

</html>