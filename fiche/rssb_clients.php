<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('../link.php');

// Filters
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$client_id = $_GET['client_id'] ?? '';

// Base query
$where = "c.insurance = 'RSSB'";
if (!empty($client_id)) {
    $where .= " AND o.client_id = '$client_id'";
}
if (!empty($from) && !empty($to)) {
    $where .= " AND o.date BETWEEN '$from' AND '$to'";
}

// Main query
$query = "
   SELECT o.client_id, c.beneficiary, c.adherent, c.tel, o.date, SUM(o.quantity * o.unityp) as total 
   FROM orders o 
   INNER JOIN patients c ON o.client_id = c.patient_id 
   WHERE c.insurance_id = 6 AND o.insured = 1 
   GROUP BY o.client_id, o.date 
   ORDER BY o.date DESC
";

$results = mysqli_query($link, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>RSSB Clients Orders</title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
    font-size: 14px;
    padding: 20px;
}

.page-title {
    font-weight: 600;
    margin-bottom: 20px;
    color: #2c3e50;
}

.card-modern {
    border: none;
    border-radius: 14px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
    padding: 20px;
    background: #fff;
}

.table th, .table td {
    vertical-align: middle;
    border: 1px solid #dee2e6 !important; /* adds vertical + horizontal lines */
}

.table thead th {
    background-color: #f8f9fa;
}

.btn-darkblue {
    background-color: #0b3d91;
    color: #fff;
}

.btn-darkblue:hover {
    background-color: #082c6c;
    color: #fff;
}
</style>
</head>

<body>

<div class="container">

    <div class="text-center mb-4">
        <h3 class="page-title"> RSSB Clients – Orders Overview</h3>
    </div>

    <div class="card-modern mb-4">

        <!-- FILTER FORM -->
        <form method="GET" class="row g-3 align-items-end">

            <div class="col-md-3">
                <label class="form-label">From</label>
                <input type="date" name="from" value="<?= $from ?>" class="form-control">
            </div>

            <div class="col-md-3">
                <label class="form-label">To</label>
                <input type="date" name="to" value="<?= $to ?>" class="form-control">
            </div>

            <div class="col-md-3">
                <label class="form-label">Client ID</label>
                <input type="text" name="client_id" value="<?= $client_id ?>" class="form-control">
            </div>

            <div class="col-md-3">
                <button type="submit" class="btn btn-darkblue w-100">Filter</button>
            </div>

        </form>

    </div>

    <!-- RESULTS TABLE -->
    <div class="card-modern">

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Client ID</th>
                        <th>Beneficiary</th>
                        <th>Adherent</th>
                        <th>Phone</th>
                        <th>Total Cost (RWF)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($results) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($results)): ?>
                            <tr>
                                <td><?= $row['date'] ?></td>
                                <td><?= $row['client_id'] ?></td>
                                <td><?= $row['beneficiary'] ?></td>
                                <td><?= $row['adherent'] ?></td>
                                <td><?= $row['tel'] ?></td>
                                <td><?= number_format($row['total'], 2) ?></td>
                                <td>
                                    <a href="fishe-rssb.php?client_id=<?= $row['client_id'] ?>&date=<?= $row['date'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        Print Invoice
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">No results found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</div>

</body>
</html>