<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Paid Item Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <style>
        .print-header,
        .print-signature {
            display: none;
        }

        @media print {

            body * {
                visibility: hidden;
            }

            #printArea,
            #printArea * {
                visibility: visible;
            }

            #printArea {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }

            .print-header,
            .print-signature {
                display: block;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>

</head>

<body class="bg-light">
    <?php

    $serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    $apiBaseUrl = $isHttps . '://' . $serverName;

    // Base API root — derived from the request instead of hardcoded
    // (journal/ is a direct child of the install root), so it still
    // resolves after a move.
    $appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
    $apiRoot = $apiBaseUrl . $appRoot . '/app/api/';

    // Cashier Analysis Base
    $cashierAnalysisBase = $apiRoot . 'cashier/analysis/';

    // Final endpoint
    $apiPaidItemReportUrl = $cashierAnalysisBase . 'paid_item_report_api.php';

    // echo '<script>const API_PAID_ITEM_REPORT_URL = "' . $apiPaidItemReportUrl . '";</script>';
    ?>
    <div class="container-fluid">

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

            <div class="col-md-3">
                <div class="card shadow-sm border-success">
                    <div class="card-body text-center">
                        <h6>Total en Caisse</h6>
                        <h4 class="text-success" id="totalCaisse">0 RWF</h4>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm border-danger">
                    <div class="card-body text-center">
                        <h6>Total Debt</h6>
                        <h4 class="text-danger" id="totalDebt">0 RWF</h4>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm border-primary">
                    <div class="card-body text-center">
                        <h6>Global Total</h6>
                        <h4 class="text-primary" id="globalTotal">0 RWF</h4>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm border-warning">
                    <div class="card-body text-center">
                        <h6>Total Items</h6>
                        <h4 class="text-warning" id="totalItems">0</h4>
                    </div>
                </div>
            </div>

        </div>

        <!-- Details Table -->
        <hr class="my-4">

        <div class="row">

            <!-- LEFT SIDE : Income Details -->
            <div class="col-md-8">
                <div id="printArea">
                    <!-- PRINT-ONLY HEADER -->
                    <div class="print-header text-center mb-4">
                        <img src="../img/header.jpg" class="img-fluid mb-2" style="max-height:80px;">

                        <h6>REPUBLIC OF RWANDA</h6>
                        <h6>MINISTRY OF HEALTH</h6>
                        <h6 id="printDistrict"></h6>
                        <h6 id="printHc"></h6>
                        <h5 class="mt-3">INCOME DETAILS</h5>
                        <h6 id="printRange"></h6>
                    </div>
                    <div class="card shadow-sm">
                        <div class="card-header bg-light d-flex justify-content-between">
                            <strong>Income Details</strong>
                            <button class="btn btn-sm btn-outline-primary no-print" onclick="printIncomeDetails()">
                                Print
                            </button>
                        </div>

                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Item</th>
                                            <th>Qty</th>
                                            <th>Total (RWF)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="incomeDetailsTable"></tbody>
                                </table>
                            </div>
                            <div class="print-signature row text-center mt-5">
                                <div class="col-md-4">
                                    Cashier<br><br>
                                    ______________________
                                </div>
                                <div class="col-md-4">
                                    Accountant<br><br>
                                    ______________________
                                </div>
                                <div class="col-md-4">
                                    Director<br><br>
                                    ______________________
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- RIGHT SIDE : Data Collection (Monthly Placeholder) -->
            <div class="col-md-4">

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <strong>Data Collection (Monthly)</strong>
                    </div>
                    <div class="card-body">

                        <form action="../new-cashier.php" method="POST" target="_blank">

                            <div class="row g-3 align-items-end">

                                <div class="col-md-8">
                                    <label class="form-label">Select Month</label>
                                    <select name="period" id="periodSelect" class="form-select" required>
                                        <option value="">Loading months...</option>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-primary w-100">
                                        Open
                                    </button>
                                </div>

                            </div>

                        </form>

                    </div>
                </div>

            </div>

        </div>

    </div>

    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const API_PAID_ITEM_REPORT_URL = <?= json_encode($apiPaidItemReportUrl); ?>;
    </script>
    <script src="js/manage_cashier_reports.js"></script>

</body>

</html>
<script>
    function printIncomeDetails() {
        window.print();
    }
</script>