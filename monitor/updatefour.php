<?php
include __DIR__ . '/../link.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Encounters</title>
  <meta http-equiv="refresh" content="3">

  <link href="../bootstrap/css/bootstrap.min.css" rel="stylesheet">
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
      4 => 'Encounter Up'
    ];
    $statusIcons = [
      0 => 'bi-clock-history',
      1 => 'bi-check-circle-fill',
      2 => 'bi-exclamation-circle-fill',
      4 => 'bi-x-circle-fill'
    ];
    $statusColors = [
      0 => 'bg-secondary',
      1 => 'bg-success',
      2 => 'bg-danger',
      4 => 'bg-warning'
    ];

    $statusQuery = "SELECT rhie_status, COUNT(*) as count FROM encounters WHERE type NOT IN('encounter') GROUP BY rhie_status";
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
          <th>Encounter ID</th>
          <th>Type</th>
          <th>UPID</th>
          <th>Client ID</th>
          <th>Item ID</th>
          <th>Date</th>
          <th>Time</th>
          <th>Status</th>
          <th>Good?</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $maxRetries = 3;
        $retryCount = 0;
        $query = "SELECT * FROM encounters WHERE rhie_status = 4 ORDER BY time ASC LIMIT 20";
        $result1 = mysqli_query($link, $query);
        while ($row = mysqli_fetch_assoc($result1)) {
          $client_id = $row['client_id'];
          $encount_main_id = htmlspecialchars($row['encount_id']);
          $type = htmlspecialchars($row['type']);
          $query = "SELECT COUNT(*) AS total FROM encounters WHERE client_id = :client_id AND type = :type AND rhie_status = 2";
          $stmt = $dbh->prepare($query);
          $stmt->execute([':client_id' => $client_id, ':type' => $type]);
          $result = $stmt->fetch(PDO::FETCH_ASSOC);
          $total = $result['total'] ?? 0; // Default to 0 if NULL          
          $stmt->closeCursor();

          echo "<tr>";
          echo "<td>" . htmlspecialchars($row['encount_id']) . "</td>";
          echo "<td>" . htmlspecialchars($row['type']) . "</td>";
          echo "<td>" . htmlspecialchars($row['upid']) . "</td>";
          echo "<td>" . $row['client_id'] . "</td>";
          echo "<td>" . $row['item_id'] . "</td>";
          echo "<td>" . $row['date'] . "</td>";
          echo "<td>" . $row['time'] . "</td>";
          echo "<td>" . $statusNames[$row['rhie_status']] . "</td>";
          echo "<td>";
          while ($retryCount < $maxRetries) {
            try {
              if ($result['total'] == 0) {
                // Update encounters table 
                $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :encount_id AND type = :type AND rhie_status = 4";
                $stmt = $dbh->prepare($updateEncounter);
                $stmt->execute([':encount_id' => $encount_main_id, ':type' => $type]);
                echo "Good!";
              } else {
                echo "Client ID" . $client_id . "does not meet" . $result['total']  . "the specified criteria.";
              }
              break; // Exit loop if successful

            } catch (PDOException $e) {
              if ($e->getCode() == '40001') { // Deadlock error
                $retryCount++;
                sleep(1); // Wait before retrying
              } else {
                die("Database error: " . $e->getMessage());
              }
            }
          }
          echo "</td></tr>";
        }
        ?>
      </tbody>
    </table>
  </div>

  <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
</body>

</html>