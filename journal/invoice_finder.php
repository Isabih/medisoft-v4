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

    // App root derived from the request instead of hardcoded (journal/ is a
    // direct child of the install root), so it still resolves after a move.
    $appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
    $apiRoot = $apiBaseUrl . $appRoot . '/app/api/';
    $invoicefinderBase = $apiRoot . 'cashier/analysis/';

    $invoicefinderurl = $invoicefinderBase . 'invoice_finder_api.php';

    ?>

    <div class="container-fluid">

        <div class="row">

            <!-- FIND RECEIPT -->
            <div class="col-md-4">

                <h5>Find Invoice</h5>

                <div class="input-group mb-3">
                    <input type="text" id="receiptSearch" class="form-control">
                    <button class="btn btn-primary" onclick="findReceipt()">Search</button>
                </div>
                <div id="receiptHeader" class="mb-3 fw-bold"></div>

                <table class="table table-bordered table-striped table-sm">
                    <thead class="table-secondary">
                        <tr>
                            <th>NO.</th>
                            <th>Item description</th>
                            <th>Quantity</th>
                            <th>U. Price</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody id="receiptSearchResult"></tbody>
                </table>

                <div id="receiptActions" class="mt-2"></div>

                <div id="receiptForms"></div>

            </div>


            <!-- PRINTED RECEIPTS -->
            <div class="col-md-8">

                <h5>Receipts Printed</h5>

                <div class="input-group mb-3">
                    <input type="date" id="receiptDate" class="form-control" value="<?= date('Y-m-d') ?>">
                    <button class="btn btn-success" onclick="loadReceipts()">Load</button>
                </div>

                <table class="table table-bordered table-sm">

                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Names</th>
                            <th>Code</th>
                            <th>Receipt</th>
                            <th>Insurance</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Date</th>
                            <th>User</th>
                        </tr>
                    </thead>

                    <tbody id="receiptsBody"></tbody>

                </table>

                <div id="pagination"></div>

            </div>

        </div>

    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        const INVOICE_FINDER_URL = <?= json_encode($invoicefinderurl); ?>;
    </script>

    <script src="js/manage_cashier_reports.js"></script>
</body>