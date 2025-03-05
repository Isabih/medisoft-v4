<?php
$servername = "localhost";  // Change to your DB server
$username = "root";         // Change to your DB username
$password = "raymond1";             // Change to your DB password
$dbname = "gihogwenew";  // Change to your DB name

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$upid = isset($_POST['upid']) ? $_POST['upid'] : '';

// Handle the form submission for updating rhie_status
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_rhie_status'])) {
    $encount_id = $_POST['encount_id'];
    $new_status = $_POST['rhie_status'];
    $time = date('Y-m-d H:i:s');

    $update_sql = "UPDATE encounters SET rhie_status = ?,rhie_uploaded_at = ? WHERE encount_id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("iss", $new_status, $encount_id, $time);
    $stmt->execute();
}

// Fetch encounters based on UPID
$sql = "SELECT * FROM encounters WHERE type IN ('encountermed', 'medication') AND upid LIKE ?";
$stmt = $conn->prepare($sql);
$searchTerm = "%" . $upid . "%";
$stmt->bind_param("s", $searchTerm);
$stmt->execute();
$result = $stmt->get_result();

// Fetch filtered records where medication = 1 OR encountermed = 4
$filtered_sql = "SELECT * FROM encounters WHERE (type = 'medication' AND rhie_status = 1) OR (type = 'encountermed' AND rhie_status = 4)";
$filtered_result = $conn->query($filtered_sql);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Encounters</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container mt-4">
        <h2 class="mb-3">Search and Update Encounters</h2>

        <!-- Search Form -->
        <form method="POST" class="mb-4">
            <div class="mb-3">
                <label for="upid" class="form-label">Enter UPID:</label>
                <input type="text" name="upid" class="form-control" value="<?= htmlspecialchars($upid) ?>" required>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <!-- Results Table -->
        <h4>Results:</h4>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Encounter ID</th>
                    <th>Type</th>
                    <th>UPID</th>
                    <th>Client ID</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>RHIE Status</th>
                    <th>Update</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['encount_id'] ?></td>
                        <td><?= $row['type'] ?></td>
                        <td><?= $row['upid'] ?></td>
                        <td><?= $row['client_id'] ?></td>
                        <td><?= $row['date'] ?></td>
                        <td><?= $row['time'] ?></td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="encount_id" value="<?= $row['encount_id'] ?>">
                                <input type="number" name="rhie_status" value="<?= $row['rhie_status'] ?>" class="form-control" required>
                                <button type="submit" name="update_rhie_status" class="btn btn-sm btn-success mt-1">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Filtered Data -->
        <h4>Filtered Results (Medication = 1 OR EncounterMed = 4):</h4>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Encounter ID</th>
                    <th>Type</th>
                    <th>UPID</th>
                    <th>Client ID</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>RHIE Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $filtered_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['encount_id'] ?></td>
                        <td><?= $row['type'] ?></td>
                        <td><?= $row['upid'] ?></td>
                        <td><?= $row['client_id'] ?></td>
                        <td><?= $row['date'] ?></td>
                        <td><?= $row['time'] ?></td>
                        <td><?= $row['rhie_status'] ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>