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
   SELECT o.client_id, c.beneficiary, c.adherent, c.tel, o.date, SUM(o.quantity * o.unityp) as total FROM orders o INNER JOIN patients c ON o.client_id = c.patient_id WHERE c.insurance_id = 6 AND o.insured = 1 GROUP BY o.client_id, o.date ORDER BY o.date DESC
";
// echo $query;

$results = mysqli_query($link, $query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>RSSB Clients Orders</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        input, select { padding: 5px; margin: 5px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #aaa; padding: 8px; text-align: left; }
        th { background: #f0f0f0; }
    </style>
</head>
<body>

<h2>🔎 RSSB Clients – Orders Overview</h2>

<form method="GET">
    <label>From: <input type="date" name="from" value="<?= $from ?>"></label>
    <label>To: <input type="date" name="to" value="<?= $to ?>"></label>
    <label>Client ID: <input type="text" name="client_id" value="<?= $client_id ?>"></label>
    <button type="submit">🔍 Filter</button>
</form>

<table>
    <tr>
        <th>Date</th>
        <th>Client ID</th>
        <th>Beneficiary</th>
        <th>Adherent</th>
        <th>Phone</th>
        <th>Total Cost (RWF)</th>
        <th>Action</th>
    </tr>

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
    <a href="fishe-rssb.php?client_id=<?= $row['client_id'] ?>&date=<?= $row['date'] ?>" target="_blank">🧾 Print Invoice</a>
</td>

            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr><td colspan="7">No results found.</td></tr>
    <?php endif; ?>
</table>

</body>
</html>
