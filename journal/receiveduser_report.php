<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Received Clients Report</title>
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
    $receivedApi = $apiRoot . 'cashier/analysis/receiveduser_report_api.php';
    ?>
</head>

<body class="bg-light">

    <div class="container-fluid modern-reports-container">

        <div class="card shadow">
            <div class="card-header bg-primary text-white" id="reportTitle">
                Received Patients and Caisse
            </div>

            <div class="card-body">

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label">User</label>
                        <select id="userSelect" class="form-select">
                            <option value="">Loading users...</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Date</label>
                        <input type="date" id="dateFilter" class="form-control">
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button id="loadBtn" class="btn btn-success w-100">Load Report</button>
                    </div>
                </div>

                <div class="row">
                    <!-- Patient table md-8 -->
                    <div class="col-md-8">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="table-secondary">
                                    <tr>
                                        <th>#</th>
                                        <th>Client ID</th>
                                        <th>Names</th>
                                        <th>Age</th>
                                        <th>Service</th>
                                        <th>Date</th>
                                        <th>Amount Paid</th>
                                    </tr>
                                </thead>
                                <tbody id="patientBody">
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">Select a user to load data</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Summary table md-4 -->
                    <div class="col-md-4">
                        <div class="card shadow-sm mb-3">
                            <div class="card-header bg-secondary text-white">Summary</div>
                            <div class="card-body">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Total Patients</th>
                                            <th>Total Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody id="summaryBody">
                                        <tr>
                                            <td colspan="2" class="text-center text-muted">Waiting for data...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>

    <script>
    const RECEIVED_USER = "<?= $receivedApi ?>";

    // Set default date to today
    document.getElementById('dateFilter').valueAsDate = new Date();

    // Load users
    function loadUsers() {
        fetch(RECEIVED_USER + "?mode=users")
            .then(r => r.json())
            .then(res => {
                if (!res.ok) return;
                const select = document.getElementById("userSelect");
                select.innerHTML = '<option value="">Select User</option>';
                res.data.users.forEach(u => {
                    select.innerHTML += `<option value="${u.id}">${u.fullname}</option>`;
                });
            });
    }

    // Load report
    function loadReport() {
        const userId = document.getElementById("userSelect").value;
        const date = document.getElementById("dateFilter").value;
        if (!userId) {
            alert("Please select a user");
            return;
        }

        fetch(`${RECEIVED_USER}?user_id=${userId}&date=${date}`)
            .then(r => r.json())
            .then(res => {
                const patientBody = document.getElementById("patientBody");
                const summaryBody = document.getElementById("summaryBody");

                // Update title with user name
                const selectedUser = document.getElementById("userSelect");
                const userName = selectedUser.options[selectedUser.selectedIndex].text;
                document.getElementById("reportTitle").innerText = `Received Patients and Caisse by "${userName}"`;

                if (!res.ok || !res.data || !res.data.clients) {
                    patientBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">No data</td></tr>`;
                    summaryBody.innerHTML =
                        `<tr><td colspan="2" class="text-center text-danger">No summary</td></tr>`;
                    return;
                }

                const clientsData = res.data.clients;
                const rows = clientsData.rows || [];
                const summary = clientsData.summary || {
                    total_clients: 0,
                    total_amount: 0
                };

                // Patients table
                if (rows.length === 0) {
                    patientBody.innerHTML =
                        `<tr><td colspan="7" class="text-center text-muted">No records found</td></tr>`;
                } else {
                    let html = "";
                    let totalAmount = 0;
                    rows.forEach((r, i) => {
                        html += `
                <tr>
                    <td>${i+1}</td>
                    <td>${r.client_id}</td>
                    <td>${r.names}</td>
                    <td>${r.age}</td>
                    <td><span class="badge bg-info text-dark">${r.service}</span></td>
                    <td>${r.date}</td>
                    <td>${r.amount_paid.toLocaleString()} RWF</td>
                </tr>`;
                        totalAmount += Number(r.amount_paid);
                    });

                    // Add total row at bottom
                    html += `
            <tr class="table-secondary fw-bold">
                <td colspan="6" class="text-end">Total</td>
                <td>${totalAmount.toLocaleString()} RWF</td>
            </tr>`;
                    patientBody.innerHTML = html;
                }

                // Summary table
                summaryBody.innerHTML = `<tr>
            <td>${summary.total_clients}</td>
            <td>${summary.total_amount.toLocaleString()} RWF</td>
        </tr>`;
            });
    }

    document.getElementById("loadBtn").addEventListener("click", loadReport);

    // Init
    loadUsers();
    </script>

</body>

</html>