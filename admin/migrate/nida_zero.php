<?php
require_once '../../link2.php'; // Ensure this path is correct

// Initialize database connection
$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
    echo json_encode(["status" => "error", "message" => "Database connection error"]);
    exit;
}

// Query to get counts based on conditions
$queries = [
    "total_records" => "SELECT COUNT(*) AS count FROM clients",
    "nida_0" => "SELECT COUNT(*) AS count FROM clients WHERE nida = '0'",
    "nida_less_16" => "SELECT COUNT(*) AS count FROM clients WHERE LENGTH(nida) < 16 AND nida <> '0'",
    "nida_more_16" => "SELECT COUNT(*) AS count FROM clients WHERE LENGTH(nida) > 16",
    "nida_16" => "SELECT COUNT(*) AS count FROM clients WHERE LENGTH(nida) = 16",
    "duplicate_nida" => "SELECT COUNT(*) AS count FROM (SELECT nida FROM clients GROUP BY nida HAVING COUNT(nida) > 1) AS duplicates",
    "nida_start_pt" => "SELECT COUNT(*) AS count FROM clients WHERE nida LIKE 'PT%'",
    "nida_numeric_16" => "SELECT COUNT(*) AS count FROM clients WHERE LENGTH(nida) = 16 AND nida REGEXP '^[0-9]{16}$'"
];

$counts = [];
foreach ($queries as $key => $sql) {
    $stmt = $pdo->query($sql);
    $counts[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
}

// Fetch clients with NIDA = 0
$query_clients = "SELECT client_id, nida, beneficiary, 
                         TIMESTAMPDIFF(YEAR, age, CURDATE()) AS age, 
                         insurance, insurance_code, famille 
                  FROM clients WHERE nida = '0' ORDER BY beneficiary ASC";
$stmt_clients = $pdo->query($query_clients);
$clients = $stmt_clients->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NIDA Statistics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        body {
            margin: 0;
            padding: 0;
            background-image: url('../../img/31.jpg');
            background-size: cover;
            background-attachment: fixed;
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
        }
    </style>
</head>

<body>
    <div class="container mt-5">
        <!-- Header Card: Total Clients -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card text-white bg-success shadow">
                    <div class="card-body text-center">
                        <h4 class="card-title">Total Clients</h4>
                        <p class="card-text display-3"><?php echo $counts["total_records"]; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cards for NIDA Conditions -->
        <div class="row bg-light p-3 rounded shadow mb-4">
            <?php
            $cards = [
                "NIDA = 0" => "nida_0",
                "NIDA < 16 chars" => "nida_less_16",
                "NIDA > 16 chars" => "nida_more_16",
                "NIDA = 16 chars" => "nida_16",
                "Duplicate NIDA" => "duplicate_nida",
                "NIDA starts with PT" => "nida_start_pt",
                "NIDA 16-digit numeric" => "nida_numeric_16"
            ];

            foreach ($cards as $title => $key) {
                echo '<div class="col-md-4 mb-3">
                        <div class="card text-white bg-primary shadow">
                            <div class="card-body text-center">
                                <h5 class="card-title">' . $title . '</h5>
                                <p class="card-text display-4">' . $counts[$key] . '</p>
                            </div>
                        </div>
                      </div>';
            }
            ?>
        </div>

        <!-- Table for Clients with NIDA = 0 -->
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow">
                    <div class="card-body">
                        <h5 class="card-title text-center">Clients with NIDA = 0</h5>
                        <input type="text" id="searchInput" class="form-control mb-3" placeholder="Search...">
                        <div class="table-responsive">
                            <table id="nidaTable" class="table table-striped">
                                <thead>
                                    <tr>
                                        <th onclick="sortTable(0)">CODE</th>
                                        <th onclick="sortTable(1)">NIDA</th>
                                        <th onclick="sortTable(2)">Beneficiary</th>
                                        <th onclick="sortTable(3)">Age</th>
                                        <th onclick="sortTable(4)">Insurance</th>
                                        <th onclick="sortTable(5)">Insurance Code</th>
                                        <th onclick="sortTable(6)">Famille</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($clients as $client): ?>
                                        <tr>
                                            <td><?php echo $client['client_id']; ?></td>
                                            <td><?php echo $client['nida']; ?></td>
                                            <td><?php echo $client['beneficiary']; ?></td>
                                            <td><?php echo $client['age']; ?></td>
                                            <td><?php echo $client['insurance']; ?></td>
                                            <td><?php echo $client['insurance_code']; ?></td>
                                            <td><?php echo $client['famille']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Live search function
        $(document).ready(function () {
            $("#searchInput").on("keyup", function () {
                var value = $(this).val().toLowerCase();
                $("#nidaTable tbody tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });

        // Sort table columns
        function sortTable(columnIndex) {
            var table = document.getElementById("nidaTable");
            var rows = Array.from(table.rows).slice(1);
            var sortedRows = rows.sort((a, b) => {
                var aText = a.cells[columnIndex].textContent.trim();
                var bText = b.cells[columnIndex].textContent.trim();
                return aText.localeCompare(bText, undefined, { numeric: true });
            });

            sortedRows.forEach(row => table.appendChild(row));
        }
    </script>
</body>
</html>
