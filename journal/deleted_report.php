<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Deleted Items Report</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <?php
    session_start();
    if (!$_SESSION['valid_user']) {
        header("Location: ../login.php");
        exit;
    }

    $serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    $apiBaseUrl = $isHttps . '://' . $serverName;
    // App root derived from the request instead of hardcoded (journal/ is a
    // direct child of the install root), so it still resolves after a move.
    $appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
    $apiRoot = $apiBaseUrl . $appRoot . '/app/api/';
    $deletedApi = $apiRoot . 'cashier/analysis/deleted_report_api.php';
    ?>

</head>

<body class="bg-light">

    <div class="container-fluid modern-reports-container">

        <div class="card shadow-sm">

            <div class="card-header bg-danger text-white">
                <h5 class="mb-0">Deleted Items Report</h5>
            </div>

            <div class="card-body">

                <div class="row g-3 align-items-end">

                    <div class="col-md-3">

                        <label class="form-label">Date</label>

                        <input type="date" id="reportDate" class="form-control" value="<?= date('Y-m-d') ?>">

                    </div>

                    <div class="col-md-2">

                        <button class="btn btn-primary w-100" onclick="loadDeleted()">
                            Load
                        </button>

                    </div>

                    <div class="col-md-2">

                        <button class="btn btn-success w-100 no-print" onclick="printDeleted()">
                            Print
                        </button>

                    </div>

                </div>

                <hr>

                <div id="reportArea"></div>

            </div>

        </div>

    </div>

    <script>
    const DELETED_API = "<?= $deletedApi ?>";

    function formatMoney(v) {
        return Number(v || 0).toLocaleString();
    }

    async function loadDeleted() {

        const date = document.getElementById("reportDate").value;

        if (!date) {
            alert("Select date");
            return;
        }

        document.getElementById("reportArea").innerHTML =
            `<div class="text-center p-5">
        <div class="spinner-border text-primary"></div>
        <div>Loading...</div>
    </div>`;

        try {

            const res = await fetch(`${DELETED_API}?action=list&p1=${date}`);
            const data = await res.json();

            if (!data.ok) {
                alert(data.error || "Failed");
                return;
            }

            renderDeleted(data);

        } catch (err) {
            console.error(err);
            document.getElementById("reportArea").innerHTML =
                `<div class="alert alert-danger">Failed to load report</div>`;
        }
    }

    function renderDeleted(response) {

        const rows = response.data.rows || [];
        const total = response.data.total_to_be_paid || 0;
        const date = response.data.filters.p1;

        let html = `

<h5 class="fw-bold mb-3">
Deleted Items Report (${date})
</h5>

<table class="table table-bordered table-sm">

<thead class="table-secondary">

<tr>
<th>#</th>
<th>Code</th>
<th>Patient</th>
<th>Insurance</th>
<th>Item</th>
<th>Type</th>
<th>Total</th>
<th>To Pay</th>
<th>Reason</th>
<th>status</th>
<th>User</th>
<th>Date & Time</th>
</tr>

</thead>

<tbody>
`;

        rows.forEach((r, i) => {

            html += `

<tr>

<td>${i+1}</td>

<td>${r.code}</td>

<td>${r.beneficiary}</td>

<td>${r.insurance ?? ''}</td>

<td>${r.item_name}</td>

<td>${r.type}</td>

<td>${formatMoney(r.row_total)}</td>

<td>${formatMoney(r.total_to_be_paid)}</td>

<td>${r.reason ?? ''}</td>
<td>
  <span class="badge ${r.status === 'Canceled Receipt' ? 'bg-danger' : 'bg-warning'}">
    ${r.status ?? ''}
  </span>
</td>

<td>${r.user ?? ''}</td>
<td>${r.action_date ?? ''}</td>

</tr>
`;

        });

        html += `

</tbody>

</table>

<div class="mt-3">

<strong>Total To Be Paid:</strong>
${formatMoney(total)} FRW

</div>
`;

        document.getElementById("reportArea").innerHTML = html;

    }

    function printDeleted() {

        const content = document.getElementById("reportArea").innerHTML;

        const win = window.open("", "", "width=900,height=700");

        win.document.write(`

<html>

<head>

<title>Deleted Report</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
font-size:13px;
}

.no-print{
display:none;
}

</style>

</head>

<body>

${content}

<script>
window.print();
window.close();
<\/script>

</body>

</html>

`);

        win.document.close();

    }
    </script>

</body>

</html>