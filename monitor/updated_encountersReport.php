<?php
include __DIR__ . '/link.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Encounters</title>
  <meta http-equiv="refresh" content="1">

  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    $(document).ready(function() {
      $("#searchInput, #statusFilter, #typeFilter, #dateFilter").on("input change", function() {
        var searchText = $("#searchInput").val().toLowerCase();
        var statusFilter = $("#statusFilter").val();
        var typeFilter = $("#typeFilter").val();
        var dateFilter = $("#dateFilter").val();

        $("#encounterTable tbody tr").filter(function() {
          var typeMatch = typeFilter === "" || $(this).find("td:nth-child(1)").text().toLowerCase().includes(typeFilter.toLowerCase());
          var upidMatch = searchText === "" || $(this).find("td:nth-child(2)").text().toLowerCase().includes(searchText);
          var statusMatch = statusFilter === "" || $(this).find("td:nth-child(6)").text().includes(statusFilter);
          var dateMatch = dateFilter === "" || $(this).find("td:nth-child(5)").text().includes(dateFilter);
          $(this).toggle(typeMatch && upidMatch && statusMatch && dateMatch);
        });
      });
    });
  </script>
</head>

<body class="container mt-4">
  <h2 class="text-center mb-4">Encounters Dashboard</h2>

  <div class="row">
    <?php
    $statusNames = [
      0 => 'Old Data',
      1 => 'Uploaded',
      2 => 'Not Uploaded',
      3 => 'Error'
    ];
    $statusIcons = [
      0 => 'bi-clock-history',
      1 => 'bi-check-circle-fill',
      2 => 'bi-exclamation-circle-fill',
      3 => 'bi-x-circle-fill'
    ];
    $statusColors = [
      0 => 'bg-secondary',
      1 => 'bg-success',
      2 => 'bg-danger',
      3 => 'bg-warning'
    ];

    $statusQuery = "SELECT rhie_status, COUNT(*) as count FROM encounters GROUP BY rhie_status";
    $statusResult = mysqli_query($link, $statusQuery);
    while ($row = mysqli_fetch_assoc($statusResult)) {
      $status = $row['rhie_status'];
      echo "<div class='col-md-3'>
                    <div class='card text-white {$statusColors[$status]} mb-3'>
                        <div class='card-body text-center'>
                            <h5 class='card-title'><i class='bi {$statusIcons[$status]}'></i> {$statusNames[$status]}</h5>
                            <p class='card-text'>Total: " . $row['count'] . "</p>
                        </div>
                    </div>
                  </div>";
    }
    ?>
  </div>

  <div class="row mb-3">
    <div class="col-md-4">
      <label for="searchInput" class="form-label">Search by UPID</label>
      <input type="text" class="form-control" id="searchInput" placeholder="Type to search...">
    </div>
    <div class="col-md-4">
      <label for="typeFilter" class="form-label">Type</label>
      <select class="form-select" id="typeFilter">
        <option value="">All</option>
        <?php
        $typeQuery = "SELECT DISTINCT type FROM encounters";
        $typeResult = mysqli_query($link, $typeQuery);
        while ($typeRow = mysqli_fetch_assoc($typeResult)) {
          echo "<option value='" . htmlspecialchars($typeRow['type']) . "'>" . htmlspecialchars($typeRow['type']) . "</option>";
        }
        ?>
      </select>
    </div>
    <div class="col-md-4">
      <label for="statusFilter" class="form-label">Status</label>
      <select class="form-select" id="statusFilter">
        <option value="">All</option>
        <?php
        foreach ($statusNames as $key => $name) {
          echo "<option value='$name'>$name</option>";
        }
        ?>
      </select>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-bordered table-striped" id="encounterTable">
      <thead class="table-dark">
        <tr>
          <th>Type</th>
          <th>UPID</th>
          <th>Client ID</th>
          <th>Item ID</th>
          <th>Date</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $query = "SELECT * FROM encounters ORDER BY date DESC LIMIT 20";
        $result = mysqli_query($link, $query);
        while ($row = mysqli_fetch_assoc($result)) {
          echo "<tr>
                            <td>" . htmlspecialchars($row['type']) . "</td>
                            <td>" . htmlspecialchars($row['upid']) . "</td>
                            <td>" . $row['client_id'] . "</td>
                            <td>" . $row['item_id'] . "</td>
                            <td>" . $row['date'] . "</td>
                            <td>" . $statusNames[$row['rhie_status']] . "</td>
                          </tr>";
        }
        ?>
      </tbody>
    </table>
  </div>

  <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
</body>

</html>

<?php
// Database connection (adjust credentials as needed)
$pdo = new PDO("mysql:host=YOUR_HOST;dbname=YOUR_DB;charset=utf8mb4", "YOUR_USER", "YOUR_PASSWORD");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Fetch the last uploaded encounter
$query = "
    SELECT type, date, rhie_uploaded_at 
    FROM encounters 
    WHERE rhie_status = 1 
    ORDER BY rhie_uploaded_at DESC 
    LIMIT 1";

$stmt = $pdo->prepare($query);
$stmt->execute();
$lastEncounter = $stmt->fetch(PDO::FETCH_ASSOC);

if ($lastEncounter) {
  echo '<div class="card">';
  echo '<div class="card-body">';
  echo '<h5 class="card-title">Last Uploaded Encounter</h5>';
  echo '<p><strong>Type:</strong> ' . htmlspecialchars($lastEncounter["type"]) . '</p>';
  echo '<p><strong>Date:</strong> ' . htmlspecialchars($lastEncounter["date"]) . '</p>';
  echo '<p><strong>Uploaded At:</strong> ' . htmlspecialchars($lastEncounter["rhie_uploaded_at"]) . '</p>';
  echo '</div>';
  echo '</div>';
} else {
  echo '<p>No uploaded encounters found.</p>';
}
?>