<?php
session_start();
if (empty($_SESSION['name'])) {
    header('Location: ../login.php');
    exit;
}
$fromDefault = date('Y-m-d');
$toDefault = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transfers Dashboard — Medisoft</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/transfers-dashboard.css">
</head>
<body class="td-page">
<div class="container-fluid px-3 px-lg-4">
    <div class="td-shell">
        <header class="td-header no-print">
            <div>
                <h1 class="td-title"><i class="bi bi-arrow-left-right me-2"></i>Transfers Dashboard</h1>
                <p class="td-subtitle">View referrals, normal transfers, and counter-referrals with date filters</p>
            </div>
            <div class="td-actions">
                <a href="../applications1x.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-grid"></i> Services
                </a>
                <a href="../rhie-local/upload-manager.php" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-cloud-upload"></i> HIE Upload Manager
                </a>
                <a href="transfer_metrics.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-bar-chart-line"></i> View Metrics
                </a>
            </div>
        </header>

        <div class="td-cards no-print">
            <div class="td-card" style="--card-accent:#0b5ed7">
                <div class="td-card-label">Total Transfers</div>
                <div class="td-card-value" id="cardTotal">0</div>
            </div>
            <div class="td-card" style="--card-accent:#0b5ed7">
                <div class="td-card-label">Referrals</div>
                <div class="td-card-value" id="cardReferral">0</div>
            </div>
            <div class="td-card" style="--card-accent:#198754">
                <div class="td-card-label">Normal Transfer</div>
                <div class="td-card-value" id="cardNormal">0</div>
            </div>
            <div class="td-card" style="--card-accent:#6f42c1">
                <div class="td-card-label">Counter Referral</div>
                <div class="td-card-value" id="cardCounter">0</div>
            </div>
            <div class="td-card" style="--card-accent:#0f5132">
                <div class="td-card-label">Completed</div>
                <div class="td-card-value" id="cardCompleted">0</div>
            </div>
            <div class="td-card" style="--card-accent:#856404">
                <div class="td-card-label">Referral Pending</div>
                <div class="td-card-value" id="cardPending">0</div>
            </div>
            <div class="td-card" style="--card-accent:#842029">
                <div class="td-card-label">Cancelled</div>
                <div class="td-card-value" id="cardCancelled">0</div>
            </div>
            <div class="td-card" style="--card-accent:#198754">
                <div class="td-card-label">RHIE Uploaded</div>
                <div class="td-card-value" id="cardRhieUploaded">0</div>
            </div>
            <div class="td-card" style="--card-accent:#d39e00">
                <div class="td-card-label">RHIE Pending</div>
                <div class="td-card-value" id="cardRhiePending">0</div>
            </div>
            <div class="td-card" style="--card-accent:#dc3545">
                <div class="td-card-label">RHIE Error</div>
                <div class="td-card-value" id="cardRhieError">0</div>
            </div>
            <div class="td-card" style="--card-accent:#6c757d">
                <div class="td-card-label">Not Queued</div>
                <div class="td-card-value" id="cardRhieNotQueued">0</div>
            </div>
            <div class="td-card" style="--card-accent:#fd7e14">
                <div class="td-card-label">Missing Transfer ID</div>
                <div class="td-card-value" id="cardMissingId">0</div>
            </div>
            <div class="td-card" style="--card-accent:#fd7e14">
                <div class="td-card-label">With Transport</div>
                <div class="td-card-value" id="cardTransport">0</div>
            </div>
        </div>

        <div class="td-filters no-print">
            <div>
                <label for="filterFrom">From</label>
                <input type="date" id="filterFrom" class="form-control form-control-sm" value="<?= htmlspecialchars($fromDefault) ?>">
            </div>
            <div>
                <label for="filterTo">To</label>
                <input type="date" id="filterTo" class="form-control form-control-sm" value="<?= htmlspecialchars($toDefault) ?>">
            </div>
            <div>
                <label for="filterType">Transfer Type</label>
                <select id="filterType" class="form-select form-select-sm">
                    <option value="">All types</option>
                    <option value="2">Referral</option>
                    <option value="1">Normal Transfer</option>
                    <option value="3">Counter Referral</option>
                </select>
            </div>
            <div>
                <label for="filterStatus">Referral Status</label>
                <select id="filterStatus" class="form-select form-select-sm">
                    <option value="">All statuses</option>
                    <option value="1">Pending</option>
                    <option value="2">Completed</option>
                    <option value="3">Cancelled</option>
                </select>
            </div>
            <div>
                <label for="filterRhieStatus">RHIE Status</label>
                <select id="filterRhieStatus" class="form-select form-select-sm">
                    <option value="">All RHIE</option>
                    <option value="1">Uploaded</option>
                    <option value="2">Pending</option>
                    <option value="3">Error</option>
                    <option value="-1">Not queued</option>
                </select>
            </div>
            <div>
                <label for="filterUpid">Search UPID</label>
                <input type="text" id="filterUpid" class="form-control form-control-sm" placeholder="e.g. 123456-1234-1234">
            </div>
            <div>
                <button type="button" id="applyFiltersBtn" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel"></i> Apply
                </button>
            </div>
            <div>
                <button type="button" id="collectAllMissingBtn" class="btn btn-warning btn-sm">
                    <i class="bi bi-collection"></i> Collect all missing IDs
                    <span class="badge text-bg-dark ms-1" id="missingIdCount">0</span>
                </button>
            </div>
        </div>
        <div id="collectAllStatus" class="alert d-none no-print py-2" role="status"></div>

        <div id="transfersLoading" class="text-center py-3 d-none no-print">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        <div class="td-table-wrap">
            <table class="table table-hover td-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Transfer ID</th>
                        <th>Patient</th>
                        <th>UPID</th>
                        <th>Type</th>
                        <th>Referral Status</th>
                        <th>HIE Status</th>
                        <th>Destination</th>
                        <th>Provider</th>
                        <th class="no-print">Action</th>
                    </tr>
                </thead>
                <tbody id="transfersTableBody"></tbody>
            </table>
            <div id="transfersEmpty" class="td-empty d-none">
                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                No transfers found for the selected range.
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="transferDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-file-medical me-2"></i>Transfer Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="transferDetailBody"></div>
            <div class="modal-footer no-print">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>window.TRANSFER_DASHBOARD_BASE = "api/";</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/transfers-dashboard.js"></script>
</body>
</html>
