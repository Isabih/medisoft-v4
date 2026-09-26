<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Debts Report</title>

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
    $debts = $apiRoot . 'cashier/analysis/';

    $debtsurl = $debts . 'debts_api.php';

    ?>
    <div class="container-fluid mt-3">

        <h5>Patients With Debts</h5>

        <table class="table table-bordered table-sm">

            <thead class="table-secondary">
                <tr>
                    <th>No</th>
                    <th>Code</th>
                    <th>Names</th>
                    <th>NID</th>
                    <th>Telephone</th>
                    <th>District</th>
                    <th>Sector</th>
                    <th>Cell</th>
                    <th>Village</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Debt</th>
                    <th>Payment Date</th>
                    <th>Pay</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody id="debtsBody"></tbody>

        </table>

    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        const DEBTS_API_URL = <?= json_encode($debtsurl); ?>;
    </script>

    <script src="js/manage_cashier_reports.js"></script>
</body>