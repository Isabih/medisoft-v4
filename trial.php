<?php
// Database connection (update these with your credentials)
$host = '127.0.0.1';
$db   = 'remera_23';
$user = 'root';
$pass = 'raymond1';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // Define date range (adjust or get from user input)
    $start_date = '2025-08-29';
    $end_date = '2025-08-29';

    // Run the SQL query
    $stmt = $pdo->prepare("
        SELECT
            c.client_id,
            c.date,
            c.token_start,
            c.token_end,
            s.service,
            p.beneficiary,
            p.age AS birth_date,
            up.upid
        FROM clientts c
        INNER JOIN patients p ON p.patient_id = c.client_id
        LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
        LEFT JOIN services s ON s.id = c.service_id
        WHERE c.date BETWEEN :start AND :end AND c.token_end IS NULL
        ORDER BY c.date DESC
    ");
    $stmt->execute(['start' => $start_date, 'end' => $end_date]);
    $results = $stmt->fetchAll();

} catch (\PDOException $e) {
    echo "Database connection failed: " . $e->getMessage();
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Clients and Patients</title>
    <style>
        body { font-family: Arial; margin: 40px; }
        input[type="text"] { margin-bottom: 20px; padding: 10px; width: 300px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: 10px; border: 1px solid #ccc; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>

<h2>Client and Patient Data</h2>

<input type="text" id="searchInput" onkeyup="searchTable()" placeholder="Search for anything...">

<table id="dataTable">
    <thead>
        <tr>
            <th>No</th>
            <th>Client ID</th>
            <th>Date</th>
            <th>Token Start</th>
            <th>Token End</th>
            <th>Service</th>
            <th>Beneficiary</th>
            <th>Birth Date</th>
            <th>UPID</th>
        </tr>
    </thead>
    <tbody>
    <?php if (count($results) > 0): ?>
        <?php $i = 1; foreach ($results as $row): ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= htmlspecialchars($row['client_id']) ?></td>
                <td><?= htmlspecialchars($row['date']) ?></td>
                <td><?= htmlspecialchars($row['token_start']) ?></td>
                <td><?= htmlspecialchars($row['token_end']) ?></td>
                <td><?= htmlspecialchars($row['service']) ?></td>
                <td><?= htmlspecialchars($row['beneficiary']) ?></td>
                <td><?= htmlspecialchars($row['birth_date']) ?></td>
                <td><?= htmlspecialchars($row['upid']) ?></td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="9">No data found for the selected range.</td></tr>
    <?php endif; ?>
</tbody>

</table>

<script>
// Search/filter function
function searchTable() {
    let input = document.getElementById("searchInput").value.toLowerCase();
    let rows = document.querySelectorAll("#dataTable tbody tr");
    rows.forEach(row => {
        let text = row.innerText.toLowerCase();
        row.style.display = text.includes(input) ? "" : "none";
    });
}
</script>

</body>
</html>
