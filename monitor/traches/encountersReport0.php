<?php
include '../link.php';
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
      3 => 'Processing'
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
          <th>Type</th>
          <th>UPID</th>
          <th>Client ID</th>
          <th>Item ID</th>
          <th>Date</th>
          <th>Time</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $query = "SELECT * FROM encounters WHERE rhie_status = 4 ORDER BY time ASC LIMIT 20";
        $result = mysqli_query($link, $query);
        while ($row = mysqli_fetch_assoc($result)) {
          echo "<tr>
            <td>" . htmlspecialchars($row['type']) . "</td>
            <td>" . htmlspecialchars($row['upid']) . "</td>
            <td>" . $row['client_id'] . "</td>
            <td>" . $row['item_id'] . "</td>
            <td>" . $row['date'] . "</td>
            <td>" . $row['time'] . "</td>
            <td>" . $statusNames[$row['rhie_status']] . "</td>
          </tr>";
        }
        ?>
      </tbody>
    </table>
    <table class="table table-bordered table-striped" id="encounterTable">
      <thead class="table-dark">
        <tr>
          <th>Type</th>
          <th>Total</th>
          <th>Uploaded</th>
          <th>Processing</th>
          <th>Not Uploaded</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>Consultation</td>
          <td><?php echo tot($link,'consultation')?></td>
          <td><?php echo uploaded($link,'consultation')?></td>
          <td><?php echo processing($link,'consultation')?></td>
          <td><?php echo notuploaded($link,'consultation')?></td>
        </tr>
        <tr>
          <td>Plaint</td>
          <td><?php echo tot($link,'observationpaint')?></td>
          <td><?php echo uploaded($link,'observationpaint')?></td>
          <td><?php echo processing($link,'observationpaint')?></td>
          <td><?php echo notuploaded($link,'observationpaint')?></td>
        </tr>
        <tr>
          <td>Diagnostics</td>
          <td><?php echo tot($link,'diagnostic')?></td>
          <td><?php echo uploaded($link,'diagnostic')?></td>
          <td><?php echo processing($link,'diagnostic')?></td>
          <td><?php echo notuploaded($link,'diagnostic')?></td>
        </tr>
        <tr>
          <td>Encounter Med</td>
          <td><?php echo tot($link,'encountermed')?></td>
          <td><?php echo uploaded($link,'encountermed')?></td>
          <td><?php echo processing($link,'encountermed')?></td>
          <td><?php echo notuploaded($link,'encountermed')?></td>
        </tr>
        <tr>
          <td>Med</td>
          <td><?php echo tot($link,'medication')?></td>
          <td><?php echo uploaded($link,'medication')?></td>
          <td><?php echo processing($link,'medication')?></td>
          <td><?php echo notuploaded($link,'medication')?></td>
        </tr>
        <tr>
          <td>Encounter Vital</td>
          <td><?php echo tot($link,'encountervital')?></td>
          <td><?php echo uploaded($link,'encountervital')?></td>
          <td><?php echo processing($link,'encountervital')?></td>
          <td><?php echo notuploaded($link,'encountervital')?></td>
        </tr>
        <tr>
          <td>Vital</td>
          <td><?php echo tot($link,'observationvital')?></td>
          <td><?php echo uploaded($link,'observationvital')?></td>
          <td><?php echo processing($link,'observationvital')?></td>
          <td><?php echo notuploaded($link,'observationvital')?></td>
        </tr>
        <tr>
          <td>Encounter Lab</td>
          <td><?php echo tot($link,'encounterlabo')?></td>
          <td><?php echo uploaded($link,'encounterlabo')?></td>
          <td><?php echo processing($link,'encounterlabo')?></td>
          <td><?php echo notuploaded($link,'encounterlabo')?></td>
        </tr>
        <tr>
          <td>Lab Test</td>
          <td><?php echo tot($link,'observationlabo')?></td>
          <td><?php echo uploaded($link,'observationlabo')?></td>
          <td><?php echo processing($link,'observationlabo')?></td>
          <td><?php echo notuploaded($link,'observationlabo')?></td>
        </tr>
      </tbody>
    </table>
  </div>
  <?php 
    function tot($link,$ty){
      $statusQuery = "SELECT COUNT(*) as count FROM encounters WHERE type ='$ty'";
      $statusResult = mysqli_query($link, $statusQuery);
      while ($row = mysqli_fetch_assoc($statusResult)) {
        return $row['count'];
      }
    }
    function uploaded($link,$ty){
      $statusQuery = "SELECT COUNT(*) as count FROM encounters WHERE type ='$ty' AND rhie_status = 1";
      $statusResult = mysqli_query($link, $statusQuery);
      while ($row = mysqli_fetch_assoc($statusResult)) {
        return $row['count'];
      }
    }
    function notuploaded($link,$ty){
      $statusQuery = "SELECT COUNT(*) as count FROM encounters WHERE type ='$ty' AND rhie_status = 2";
      $statusResult = mysqli_query($link, $statusQuery);
      while ($row = mysqli_fetch_assoc($statusResult)) {
        return $row['count'];
      }
    }
    function processing($link,$ty){
      $statusQuery = "SELECT COUNT(*) as count FROM encounters WHERE type ='$ty' AND rhie_status = 3";
      $statusResult = mysqli_query($link, $statusQuery);
      while ($row = mysqli_fetch_assoc($statusResult)) {
        return $row['count'];
      }
    }
  ?>
  <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
</body>

</html>