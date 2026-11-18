<?php
/**
 * validate_payment_consistency.php
 * Testing and validation tool to ensure payment status consistency
 * Place this file in your app root directory
 */

session_start();
if (!isset($_SESSION['valid_user'])) {
    die("Access denied. Please log in.");
}

require_once __DIR__ . '/link.php';
require_once __DIR__ . '/link2.php';
require_once __DIR__ . '/app/models/PaymentStatusModel.php';

$db = new Database();
$conn = $db->connect();
$model = new PaymentStatusModel($conn);

// Get test date from URL or use today
$test_date = $_GET['date'] ?? date('Y-m-d');
$run_test = isset($_GET['run_test']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status Validation Tool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .status-paid { background-color: #d4edda; }
        .status-partial { background-color: #fff3cd; }
        .status-not-paid { background-color: #f8d7da; }
        .category-1 { border-left: 4px solid #007bff; }
        .category-2 { border-left: 4px solid #28a745; }
        .category-3 { border-left: 4px solid #ffc107; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h1 class="mb-4">Payment Status Validation Tool</h1>
        
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Select Date to Test</h5>
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label for="date" class="form-label">Test Date:</label>
                        <input type="date" class="form-control" id="date" name="date" value="<?= $test_date ?>">
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <button type="submit" name="run_test" class="btn btn-primary">Run Validation Test</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($run_test): ?>
            
            <?php
            // Run consistency check
            $report = $model->verifyPaymentConsistency($test_date);
            $clients = $model->getPaymentStatusByDate($test_date);
            ?>

            <!-- Summary Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-white bg-primary">
                        <div class="card-body">
                            <h5 class="card-title">Total Clients</h5>
                            <h2><?= $report['total_checked'] ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <h5 class="card-title">Paid</h5>
                            <h2><?= $report['paid_count'] ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-warning">
                        <div class="card-body">
                            <h5 class="card-title">Partial</h5>
                            <h2><?= $report['partial_count'] ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-danger">
                        <div class="card-body">
                            <h5 class="card-title">Not Paid</h5>
                            <h2><?= $report['not_paid_count'] ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Category Breakdown -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Category Breakdown</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Category 1 (Cash Only):</strong>
                            <h4><?= $report['category_breakdown']['category_1'] ?></h4>
                        </div>
                        <div class="col-md-3">
                            <strong>Category 2 (Partial Insurance):</strong>
                            <h4><?= $report['category_breakdown']['category_2'] ?></h4>
                        </div>
                        <div class="col-md-3">
                            <strong>Category 3 (Full Insurance):</strong>
                            <h4><?= $report['category_breakdown']['category_3'] ?></h4>
                        </div>
                        <div class="col-md-3">
                            <strong>Undefined:</strong>
                            <h4><?= $report['category_breakdown']['undefined'] ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Issues Found -->
            <?php if (!empty($report['issues'])): ?>
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Issues Found (<?= count($report['issues']) ?>)</h5>
                    <ul>
                        <?php foreach ($report['issues'] as $issue): ?>
                            <li>
                                <strong>Client ID <?= $issue['client_id'] ?>:</strong> 
                                <?= $issue['issue'] ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <div class="alert alert-success">
                    <h5><i class="bi bi-check-circle"></i> No Issues Found!</h5>
                    <p>All payment statuses are consistent and calculated correctly.</p>
                </div>
            <?php endif; ?>

            <!-- Detailed Client List -->
            <div class="card">
                <div class="card-header">
                    <h5>Detailed Client Payment Status</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Client ID</th>
                                    <th>Beneficiary</th>
                                    <th>UPID</th>
                                    <th>Category</th>
                                    <th>Service</th>
                                    <th>Total Amount</th>
                                    <th>Paid</th>
                                    <th>Insurance</th>
                                    <th>Balance</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clients as $index => $client): 
                                    $status_class = '';
                                    switch ($client['payment_status']) {
                                        case 'Paid':
                                            $status_class = 'status-paid';
                                            break;
                                        case 'Partial':
                                            $status_class = 'status-partial';
                                            break;
                                        case 'Not Paid':
                                            $status_class = 'status-not-paid';
                                            break;
                                    }
                                    
                                    $category_class = 'category-' . ($client['category'] ?? '1');
                                ?>
                                <tr class="<?= $status_class ?> <?= $category_class ?>">
                                    <td><?= $index + 1 ?></td>
                                    <td><?= $client['client_id'] ?></td>
                                    <td><?= htmlspecialchars($client['beneficiary']) ?></td>
                                    <td><?= htmlspecialchars($client['upid']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $client['category'] == 1 ? 'primary' : ($client['category'] == 2 ? 'success' : 'warning') ?>">
                                            Cat <?= $client['category'] ?? 'N/A' ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($client['service']) ?></td>
                                    <td><?= number_format($client['total_amount'], 2) ?></td>
                                    <td><?= number_format($client['paid_amount'], 2) ?></td>
                                    <td><?= number_format($client['insurance_amount'], 2) ?></td>
                                    <td><?= number_format($client['balance'], 2) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $client['payment_status'] == 'Paid' ? 'success' : ($client['payment_status'] == 'Partial' ? 'warning' : 'danger') ?>">
                                            <?= $client['payment_status'] ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Export Options -->
            <div class="mt-4 mb-5">
                <h5>Export Options</h5>
                <div class="btn-group" role="group">
                    <a href="?date=<?= $test_date ?>&run_test=1&export=csv" class="btn btn-outline-primary">
                        Export to CSV
                    </a>
                    <a href="?date=<?= $test_date ?>&run_test=1&export=json" class="btn btn-outline-secondary">
                        Export to JSON
                    </a>
                    <button onclick="window.print()" class="btn btn-outline-info">
                        Print Report
                    </button>
                </div>
            </div>

        <?php endif; ?>

        <!-- Documentation Section -->
        <div class="card mt-4">
            <div class="card-header bg-info text-white">
                <h5>How to Use This Tool</h5>
            </div>
            <div class="card-body">
                <h6>Purpose:</h6>
                <p>This tool validates that payment statuses are calculated correctly and consistently across all modules.</p>
                
                <h6>Category Logic:</h6>
                <ul>
                    <li><strong>Category 1 (Blue border):</strong> Cash-only patients. Status is "Paid" only if actual payment received.</li>
                    <li><strong>Category 2 (Green border):</strong> Partially insured. Insurance coverage counts toward "Paid" status.</li>
                    <li><strong>Category 3 (Yellow border):</strong> Fully insured. Insurance coverage counts toward "Paid" status.</li>
                </ul>

                <h6>Color Coding:</h6>
                <ul>
                    <li><span class="badge bg-success">Paid</span> - Fully settled (cash or insurance)</li>
                    <li><span class="badge bg-warning">Partial</span> - Some payment received but balance remains</li>
                    <li><span class="badge bg-danger">Not Paid</span> - No payment received</li>
                </ul>

                <h6>What to Check:</h6>
                <ol>
                    <li>Category 2 & 3 patients with insurance should appear in the list</li>
                    <li>Payment status should match what's shown in "Get New Services" tab</li>
                    <li>Insurance covered amounts should be reflected in the status</li>
                    <li>No issues should appear in the issues section</li>
                </ol>
            </div>
        </div>

        <div class="mt-4 mb-5">
            <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Handle exports
if (isset($_GET['export']) && $run_test) {
    $export_format = $_GET['export'];
    $clients = $model->getPaymentStatusByDate($test_date);
    
    if ($export_format == 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="payment_status_' . $test_date . '.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Client ID', 'Beneficiary', 'UPID', 'Category', 'Service', 'Total', 'Paid', 'Insurance', 'Balance', 'Status']);
        
        foreach ($clients as $client) {
            fputcsv($output, [
                $client['client_id'],
                $client['beneficiary'],
                $client['upid'],
                $client['category'],
                $client['service'],
                $client['total_amount'],
                $client['paid_amount'],
                $client['insurance_amount'],
                $client['balance'],
                $client['payment_status']
            ]);
        }
        
        fclose($output);
        exit;
    }
    
    if ($export_format == 'json') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="payment_status_' . $test_date . '.json"');
        echo json_encode($clients, JSON_PRETTY_PRINT);
        exit;
    }
}
?>