<?php
error_reporting(E_ERROR | E_PARSE);
include(__DIR__ . '/link.php');
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>MEDICAMENTS</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
    font-size: 15px;
}

.card {
    border: none;
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.08);
}

.table {
    font-size: 14px;
}

.table thead {
    background: #f8f9fa;
}

.badge-printed {
    background-color: #0d6efd;
}

.badge-notprinted {
    background-color: #dc3545;
}

.btn-darkblue {
    background-color: #0b3d91;
    color: white;
}

.btn-darkblue:hover {
    background-color: #082c6c;
    color: white;
}
</style>
</head>

<body>

<div class="container py-4">

    <!-- SEARCH -->
    <div class="card p-3 mb-4">
        <h5 class="mb-3">Find a Form</h5>
        <form method="post" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="client" class="form-control" placeholder="Enter Client ID">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-darkblue w-100">
                    Search
                </button>
            </div>
        </form>
    </div>

    <!-- TABLE -->
    <div class="card p-3">
        <h6 class="mb-3">Results</h6>

        <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Client ID</th>
                    <th>Voucher #</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Print</th>
                </tr>
            </thead>
            <tbody>

<?php
$j = 1;

if (isset($_POST['client']) && !empty($_POST['client'])) {

    $client = mysqli_real_escape_string($link, $_POST['client']);

    $query = "SELECT 
                orders.voucher_no,
                orders.client_id,
                patients.beneficiary,
                MAX(orders.date) AS date,
                MAX(orders.printed) AS printed
              FROM orders
              JOIN patients ON patients.patient_id = orders.client_id
              WHERE orders.client_id = '$client'
              GROUP BY orders.voucher_no
              ORDER BY orders.voucher_no DESC";

} else {

    $today = date('Y-m-d');

    $query = "SELECT 
                orders.voucher_no,
                orders.client_id,
                patients.beneficiary,
                MAX(orders.date) AS date,
                MAX(orders.printed) AS printed
              FROM orders
              JOIN patients ON patients.patient_id = orders.client_id
              WHERE orders.date = '$today'
              AND orders.voucher_no != 0
              GROUP BY orders.voucher_no
              ORDER BY orders.voucher_no DESC";
}

$result = mysqli_query($link, $query);

if (mysqli_num_rows($result) > 0) {

    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
?>

<tr>
    <td><?= $j++; ?></td>
    <td><?= $row['client_id']; ?></td>
    <td><?= $row['voucher_no']; ?></td>
    <td><?= strtoupper($row['beneficiary']); ?></td>
    <td>
        <?php if ($row['printed'] == 0) { ?>
            <span class="badge badge-notprinted">Not Printed</span>
        <?php } else { ?>
            <span class="badge badge-printed">Printed</span>
        <?php } ?>
    </td>
    <td>
        <a href="form_copy.php?date=<?= $row['date'] ?>&client_id=<?= $row['client_id'] ?>&vn=<?= $row['voucher_no'] ?>" 
           target="_blank" 
           class="btn btn-sm btn-outline-primary">
           Print
        </a>
    </td>
</tr>

<?php 
    }

} else {
    echo '<tr><td colspan="6" class="text-center text-muted">No records found</td></tr>';
}
?>

            </tbody>
        </table>
        </div>

    </div>

</div>

</body>
</html>