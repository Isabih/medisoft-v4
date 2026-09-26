<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Cashier Reports</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <?php
    session_start();
    if (!$_SESSION['valid_user']) {
        header("Location: ../login.php");
        exit;
    }

    // $serverName = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // $apiUrl = "http://$serverName/hie/medisoft/app/api/cashier/analysis/souchefacture_report_api.php";
    $serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    $apiBaseUrl = $isHttps . '://' . $serverName;

    // App root derived from the request instead of hardcoded (journal/ is a
    // direct child of the install root), so it still resolves after a move.
    $appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
    $apiRoot = $apiBaseUrl . $appRoot . '/app/api/';
    $souchesBase = $apiRoot . 'cashier/analysis/';

    // $souchesurl = $souchesBase . 'souchelereve_report_api.php';
    $facturesApi = $souchesBase . 'souchefacture_report_api.php';
    $releveApi   = $souchesBase . 'souchelereve_report_api.php';

    ?>

</head>

<body class="bg-light">

    <div class="container-fluid modern-reports-container">

        <div class="card shadow-sm">

            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Les copies des factures par jour</h5>
            </div>

            <div class="card-body">

                <div class="row g-3 align-items-end">

                    <div class="col-md-4">

                        <label class="form-label">Type de rapport</label>

                        <select class="form-select" id="reportType">

                            <option value="souche">COPIES DES FACTURES</option>
                            <option value="tableau">RELEVE DE CAISSE</option>

                        </select>

                    </div>

                    <div class="col-md-3">

                        <label class="form-label">Date</label>

                        <input type="date" class="form-control" id="reportDate" value="<?= date('Y-m-d') ?>">

                    </div>

                    <div class="col-md-2">

                        <button class="btn btn-primary w-100" onclick="loadReport()">
                            OK
                        </button>

                    </div>

                </div>

                <hr>

                <div id="reportArea"></div>

            </div>

        </div>

    </div>


    <script>
    const RELEVE_API = "<?= $releveApi ?>";
    const FACTURES_API = "<?= $facturesApi ?>";

    function formatMoney(v) {
        return Number(v || 0).toLocaleString();
    }

    function showLoading() {
        document.getElementById("reportArea").innerHTML =
            `<div class="text-center p-5">
        <div class="spinner-border text-primary"></div>
        <div class="mt-2">Loading report...</div>
     </div>`;
    }

    async function loadReport() {

        const type = document.getElementById("reportType").value;
        const date = document.getElementById("reportDate").value;

        if (!date) {
            alert("Please select a date");
            return;
        }

        showLoading();

        try {

            if (type === "tableau") {
                const data = await fetchData(`${RELEVE_API}?p1=${date}`);
                renderReleve(data);
            } else if (type === "souche") {
                const data = await fetchData(`${FACTURES_API}?p1=${date}`);
                renderFactures(data);
            }

        } catch (err) {
            console.error(err);
            document.getElementById("reportArea").innerHTML =
                `<div class="alert alert-danger">Failed to load report.</div>`;
        }
    }

    async function fetchData(url) {

        const res = await fetch(url);
        const data = await res.json();

        if (!data.ok) {
            throw new Error(data.message || "Server error");
        }

        return data;
    }

    function renderReleve(response) {

        const rows = response.data.rows || [];
        const totals = response.data.totals || {};
        const address = response.data.address || {};
        const date = response.data.date || "";

        let html = `

<div class="d-flex justify-content-between align-items-center mb-3">

<h5 class="fw-bold">
RELEVE DE CAISSE DU ${date}
</h5>

<button class="btn btn-success btn-sm" onclick="printReport()">
Print
</button>

</div>

<div id="printArea">

<div class="print-header text-center mb-3 d-none">
<strong>REPUBLIC OF RWANDA</strong><br>
	<img src="../img/header.JPG" /><br />

MINISTRY OF HEALTH<br>
${(address.district || "").toUpperCase()} DISTRICT<br>
${(address.hc || "").toUpperCase()}<br>
</div>

<table class="table table-bordered table-sm">

<thead class="table-secondary">
<tr>
<th>#</th>
<th>Client Code</th>
<th>Client Name</th>
<th>Receipt</th>
<th>Insurance</th>
<th>Items</th>
<th>Total</th>
<th>Payment Method</th>
<th>Receptionist</th>

</tr>
</thead>

<tbody>
`;

        rows.forEach(r => {
            // console.log(r);

            let items = "";

            if (Array.isArray(r.items)) {
                r.items.forEach(i => {
                    items += `${i.text}<br>`;
                });
            }

            html += `
<tr>

<td>${r.no}</td>

<td>${r.client_id || ""}</td>
<td>${r.client_name || ""}</td>

<td>${r.receipt_id || ""}</td>

<td>${r.insurance || ""}</td>

<td>${items}</td>

<td>${formatMoney(r.total)}</td>
<td>
    ${
        r.payment_method === "IREMBO"
        ? `
            <span class="badge bg-success">
                IREMBO
            </span>
            <br>
            <small class="text-muted">
                ${r.irembo_invoice || ""}
            </small>
          `
        : `
            <span class="badge bg-primary">
                CASH
            </span>
          `
    }
</td>

<td>${r.receptionist || ""}</td>



</tr>
`;
        });

        html += `
</tbody>
</table>

<div class="mt-4 p-3 border rounded bg-light">

<div><strong>Total factures payées:</strong> ${formatMoney(totals.gtot)} RWF</div>

<div><strong>Total dettes payées:</strong> ${formatMoney(totals.total_paid)} RWF</div>

<div><strong>Total dettes restantes:</strong> ${formatMoney(totals.total_reste)} RWF</div>

<hr>

<div><strong>Total en caisse:</strong> ${formatMoney(totals.total_en_caisse)} RWF</div>

<div><strong>Total général:</strong> ${formatMoney(totals.total_general)} RWF</div>

</div>

<div class="print-footer mt-5 d-none">

<div class="row text-center">

<div class="col-md-4">
Nom, Prénom et Signature du Caissier<br><br>
............................................................<br>
............................................................
</div>

<div class="col-md-4">
Nom, Prénom et Signature du Comptable<br><br>
............................................................<br>
............................................................
</div>

<div class="col-md-4">
Nom, Prénom et Signature du Titulaire<br><br>
............................................................<br>
............................................................
</div>

</div>

</div>

</div>
`;

        document.getElementById("reportArea").innerHTML = html;
    }



    function renderFactures(response) {

        const receipts = response?.data?.receipts || [];
        const date = response?.data?.filters?.p1 || "";
        const address = response?.data?.address || {};

        let html = `
                <div class="d-flex justify-content-between align-items-center mb-3">

                <h5 class="fw-bold">
                COPIES DES FACTURES DU ${date}
                </h5>

                <button class="btn btn-success btn-sm no-print" onclick="printFactures()">
                    Print
                    </button>

                </div>
                `;

        receipts.forEach((r, index) => {

            const lines = (r.lines || []).map(l => l.text).join("<br>");

            html += `
        <div class="d-flex justify-content-center">

            <div style="
                width:260px;
                font-size:13px;
                font-family:monospace;
                text-align:center;
                line-height:1.4;
            ">

                *****<em>COPY</em>*****<br><br>

                REPUBLIC OF RWANDA<br>
                MINISTRY OF HEALTH<br>
                ${(address.district || "").toUpperCase()} DISTRICT<br>
                ${(address.hc || "").toUpperCase()} HC<br>

                -------------------------------------<br>

                RECEIPT #: ${r.receipt_id}<br>

                -------------------------------------<br>

                CLIENT(#:${r.client_id})<br>

                -------------------------------------<br>

                <div style="text-align:left; padding-left:10px">
                    ${lines}
                </div>

                <br>

                <strong>TOTAL: ${Number(r.grand_total || 0).toLocaleString()} FRW</strong><br>

                -------------------------------------<br>

                Date: ${r.date}<br>

                -------------------------------------<br>

                By: ${r.by || ""}

            </div>

        </div>
        `;

            // separator between receipts
            if (index < receipts.length - 1) {
                html += `<hr class="my-4">`;
            }

        });

        document.getElementById("reportArea").innerHTML = html;
    }

    function printFactures() {

        const content = document.getElementById("reportArea").innerHTML;

        const win = window.open("", "", "width=900,height=700");

        win.document.write(`
    <html>
    <head>
    <title>Copies Factures</title>

    <style>

    body{
        font-family: monospace;
        font-size:13px;
        text-align:center;
    }

    hr{
        margin:30px 0;
    }

    /* hide print buttons */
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

    function printReport() {

        const content = document.getElementById("printArea").innerHTML;

        const win = window.open('', '', 'width=900,height=700');

        if (!win) {
            alert("Please allow popups to print.");
            return;
        }

        win.document.write(`

<html>

<head>
<title>Releve de Caisse</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
font-size:13px;
}

.print-header,
.print-footer{
display:none;
}

@media print{

.print-header,
.print-footer{
display:block !important;
}

button{
display:none;
}

}

table{
width:100%;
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