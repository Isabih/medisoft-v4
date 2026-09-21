<?php
session_start();
require_once __DIR__ . '/../link.php';

$RMS_CONSUMPTION_API_URL = 'https://example-rms.test/api/pharmacy-consumption';
$RMS_CONSUMPTION_API_KEY = 'dummy-rms-api-key-123456789';
$RMS_FACILITY_ID = '1660';
$RMS_FACILITY_NAME = 'Kibungo Health Centre';
$RMS_SUBMITTED_BY = 'Admin User';
$RMS_REPORTING_PERIOD_START = '2026-08-01';
$RMS_REPORTING_PERIOD_END = '2026-08-07';

$messages = [];
$startDate = trim((string)($_POST['start_date'] ?? $RMS_REPORTING_PERIOD_START));
$endDate = trim((string)($_POST['end_date'] ?? $RMS_REPORTING_PERIOD_END));
$facilityId = trim((string)($_POST['facility_id'] ?? $RMS_FACILITY_ID));
$facilityName = trim((string)($_POST['facility_name'] ?? $RMS_FACILITY_NAME));
$submittedBy = trim((string)($_POST['submitted_by'] ?? $RMS_SUBMITTED_BY));

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Send Pharmacy Levels</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css" />
    <style>
    body {
        background: #f4f8fb;
        padding: 40px;
    }

    .panel {
        max-width: 1220px;
        margin: 0 auto;
        background: white;
        border-radius: 12px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
        padding: 24px;
    }

    .code {
        background: #f5f5f5;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 12px;
        font-family: monospace;
        white-space: pre-wrap;
    }
    </style>
</head>

<body>
    <div class="panel">
        <h3 class="mb-4">Send Pharmacy Consumption Data</h3>

        <form method="POST">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Reporting Start</label>
                    <input class="form-control" type="date" name="start_date"
                        value="<?php echo htmlspecialchars($startDate); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Reporting End</label>
                    <input class="form-control" type="date" name="end_date"
                        value="<?php echo htmlspecialchars($endDate); ?>" required>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Facility ID</label>
                    <input class="form-control" type="text" name="facility_id"
                        value="<?php echo htmlspecialchars($facilityId); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Facility Name</label>
                    <input class="form-control" type="text" name="facility_name"
                        value="<?php echo htmlspecialchars($facilityName); ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Submitted By</label>
                <input class="form-control" type="text" name="submitted_by"
                    value="<?php echo htmlspecialchars($submittedBy); ?>" required>
            </div>

            <button type="submit" class="btn btn-primary">Trigger export</button>
        </form>

        <div class="mt-4">
            <h5>Output</h5>
            <div id="output" class="code"></div>
        </div>

        <div class="mt-4">
            <h5>Items in selected range</h5>
            <div id="itemsList" class="code">No items loaded.</div>
        </div>

        <script>
        (function() {
            const form = document.querySelector('form');
            const output = document.getElementById('output');

            const TOKEN_VALIDITY_MS = 9 * 60 * 60 * 1000; // mirror login page expiry

            function getStoredToken() {
                const token = localStorage.getItem('jwt_token');
                const expiry = localStorage.getItem('jwt_token_expiry');
                if (!token || !expiry) return null;
                if (Date.now() > parseInt(expiry)) return null;
                return token;
            }

            function redirectToLogin() {
                window.location.href = 'pharmacy_auth.php';
            }

            // Current cached items
            let currentItems = [];

            function renderItems(items) {
                currentItems = items || [];
                const container = document.getElementById('itemsList');
                if (!currentItems.length) {
                    container.textContent = 'No items found for the selected range.';
                    return;
                }

                // const table = ['<table style="width:100%; border-collapse:collapse">', '<thead><tr>' + ['Line',
                //         'External Code', 'NPC', 'Material', 'Description', 'UoM', 'Opening', 'Received',
                //         'Consumed', 'Adjust', 'Loss', 'Closing', 'Batch', 'Expiry'
                //     ].map(h => '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd">' + h +
                //         '</th>').join('') +
                //     '</tr></thead><tbody>'
                // ];
                const table = ['<table style="width:100%; border-collapse:collapse">', '<thead><tr>' + ['Line',
                        'External Code', 'NPC', 'Material', 'Description', 'UoM', 'Opening', 'Received',
                        'Consumed', 'Closing'
                    ].map(h => '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd">' + h +
                        '</th>').join('') +
                    '</tr></thead><tbody>'
                ];

                currentItems.forEach(it => {
                    table.push('<tr>' + [
                        it.lineId,
                        it.externalItemCode,
                        it.npcCode,
                        it.materialCode,
                        it.itemDescription,
                        it.unitOfMeasure,
                        it.openingBalance,
                        it.quantityReceived,
                        it.quantityConsumed,
                        //it.adjustments,
                        //it.losses,
                        it.closingBalance,
                        //it.batchNumber,
                        //it.expiryDate
                    ].map(v => '<td style="padding:6px;border-bottom:1px solid #f0f0f0">' + (v ===
                        null ? '' : v) + '</td>').join('') + '</tr>');
                });

                table.push('</tbody></table>');
                container.innerHTML = table.join('');
            }

            function fetchItemsForRange(start, end, facilityId) {
                const url =
                    `api_fetch_pharmacy_items.php?start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}&facility_id=${encodeURIComponent(facilityId)}`;
                const itemsContainer = document.getElementById('itemsList');
                itemsContainer.textContent = 'Loading items...';
                fetch(url, {
                        credentials: 'same-origin'
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.items && Array.isArray(data.items)) {
                            renderItems(data.items);
                        } else {
                            itemsContainer.textContent = 'No items returned.';
                        }
                    }).catch(err => {
                        itemsContainer.textContent = 'Failed to load items: ' + err;
                    });
            }

            // auto-fetch when date inputs change
            document.querySelector('input[name="start_date"]').addEventListener('change', function() {
                const start = this.value;
                const end = document.querySelector('input[name="end_date"]').value;
                const facilityId = document.querySelector('input[name="facility_id"]').value;
                if (start && end) fetchItemsForRange(start, end, facilityId);
            });
            document.querySelector('input[name="end_date"]').addEventListener('change', function() {
                const end = this.value;
                const start = document.querySelector('input[name="start_date"]').value;
                const facilityId = document.querySelector('input[name="facility_id"]').value;
                if (start && end) fetchItemsForRange(start, end, facilityId);
            });

            // fetch initial range on load
            window.addEventListener('load', function() {
                const start = document.querySelector('input[name="start_date"]').value;
                const end = document.querySelector('input[name="end_date"]').value;
                const facilityId = document.querySelector('input[name="facility_id"]').value;
                if (start && end) fetchItemsForRange(start, end, facilityId);
            });

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                output.textContent = 'Submitting...';

                const token = getStoredToken();
                if (!token) {
                    output.textContent = 'No valid authentication token found — redirecting to login...';
                    setTimeout(redirectToLogin, 900);
                    return;
                }

                const formData = new FormData(form);
                const start = formData.get('start_date');
                const end = formData.get('end_date');
                const facility_id = formData.get('facility_id');
                const facility_name = formData.get('facility_name');
                const submitted_by = formData.get('submitted_by');

                // Build RMS payload with the required fields
                const submissionId =
                    `MEDISOFT-${start.replace(/-/g,'')}-${Date.now().toString().slice(-6)}`;
                const submittedAt = new Date().toISOString();

                const payload = {
                    submissionId: submissionId,
                    sourceSystem: 'MEDISOFT',
                    facilityId: facility_id,
                    // facilityName: facility_name,
                    reportingPeriodStart: start,
                    reportingPeriodEnd: end,
                    // submittedAt: submittedAt,
                    // submittedBy: submitted_by,
                    items: currentItems
                };

                t = JSON.parse(token);
                fetch('api_send_pharmacy_levels_proxy.php ', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'Authorization': 'Bearer ' + t.token
                        },
                        body: JSON.stringify(payload)
                    })
                    .then(async resp => {
                        if (resp.status === 401) {
                            // console.log(t.token);
                            output.textContent =
                                'Authentication required or token expired. Redirecting to login...';
                            // clear local token
                            localStorage.removeItem('jwt_token');
                            localStorage.removeItem(
                                'jwt_token_expiry');
                            setTimeout(redirectToLogin, 900);
                            return;
                        }

                        const text = await resp.text().catch(() => null);
                        try {
                            const json = JSON.parse(text);
                            output.textContent = JSON.stringify(json, null, 2);
                        } catch (err) {
                            output.textContent = text || ('Unexpected response: ' + resp
                                .status);
                        }
                    })
                    .catch(err => {
                        output.textContent = 'Network error: ' + err.message;
                    });
            });
        })();
        </script>
    </div>
</body>

</html>